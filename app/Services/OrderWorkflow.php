<?php

namespace App\Services;

use App\Models\Offer;
use App\Models\Order;
use App\Models\User;
use App\Notifications\DeliveryUpdateNotification;
use App\Notifications\OrderCancelledNotification;
use App\Notifications\OrderPaidNotification;
use App\Notifications\OrderStatusUpdatedNotification;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Notification;

/**
 * The life of a pharmacy order after the offer is accepted:
 *   preparing → delivering → delivered (never backwards; pickup may skip
 *   delivering), or cancelled.
 *
 * The patient can cancel while it is being prepared: the request is closed.
 * The pharmacy can cancel until it is delivered: the request opens again so
 * other pharmacies can offer. A paid order cannot be cancelled here.
 *
 * Delivery people (users.is_delivery) take orders themselves, collect them from
 * the pharmacy, deliver, take the cash and bring it back to the pharmacy. A
 * pharmacy that delivers on its own simply never has one assigned.
 */
class OrderWorkflow
{
    /** Tell every delivery person an order is waiting to be taken. */
    public function offerToDelivery(Order $order): void
    {
        if (! Order::awaitingDelivery()->whereKey($order->id)->exists()) {
            return;
        }

        $this->safely($order, fn () => Notification::send(
            User::where('is_delivery', true)->where('is_active', true)->get(),
            new DeliveryUpdateNotification($order, DeliveryUpdateNotification::AVAILABLE)
        ));
    }

    /** @return bool false when somebody else was faster, or the order moved on */
    public function assignDelivery(Order $order, User $courier): bool
    {
        $taken = DB::transaction(function () use ($order, $courier) {
            $free = Order::awaitingDelivery()->lockForUpdate()->find($order->id);

            return $free && $free->update(['delivery_user_id' => $courier->id, 'delivery_assigned_at' => now()]);
        });
        $order->refresh();

        if ($taken) {
            $this->notifyPharmacy($order, new DeliveryUpdateNotification($order, DeliveryUpdateNotification::ASSIGNED));
        }

        return $taken;
    }

    /** Before pickup only: the order goes back to the list for other delivery people. */
    public function releaseDelivery(Order $order): bool
    {
        $courier = $order->deliveryUser;
        $released = (bool) Order::whereKey($order->id)->where('status', 'preparing')
            ->whereNotNull('delivery_user_id')->where('delivery_user_id', $order->delivery_user_id)
            ->update(['delivery_user_id' => null, 'delivery_assigned_at' => null]);
        $order->refresh();

        if ($released) {
            $update = new DeliveryUpdateNotification($order, DeliveryUpdateNotification::RELEASED);
            $this->notifyPharmacy($order, $update);
            $this->safely($order, fn () => $courier?->notify($update));
            $this->offerToDelivery($order);
        }

        return $released;
    }

    /** The pharmacy received the delivery person's cash. */
    public function settleCash(Order $order): bool
    {
        $settled = (bool) Order::whereKey($order->id)->whereNotNull('cash_collected_at')->whereNull('cash_settled_at')
            ->update(['cash_settled_at' => now()]);
        $order->refresh();

        if ($settled) {
            $this->safely($order, fn () => $order->deliveryUser?->notify(
                new DeliveryUpdateNotification($order, DeliveryUpdateNotification::SETTLED)));
        }

        return $settled;
    }

    private const NEXT = [
        'preparing' => ['delivering', 'delivered'],
        'delivering' => ['delivered'],
    ];

    /**
     * An unpaid order a delivery person carried was paid to them in cash at the
     * door: they owe it to the pharmacy until settleCash().
     *
     * @param  User|null  $courier  the delivery person making the change; null for the pharmacy
     * @return bool false when the order cannot move to that status, or left this delivery person
     */
    public function advance(Order $order, string $status, ?User $courier = null): bool
    {
        $old = null;
        $moved = DB::transaction(function () use ($order, $status, $courier, &$old) {
            $locked = Order::lockForUpdate()->findOrFail($order->id);
            $old = $locked->status;

            if (! in_array($status, self::NEXT[$old] ?? [], true)
                || ($courier && (int) $locked->delivery_user_id !== (int) $courier->id)) {
                return false;
            }

            return $locked->update(['status' => $status]
                + ($status === 'delivered' && $locked->delivery_user_id && ! $locked->payed
                    ? ['payed' => true, 'cash_collected_at' => now()] : []));
        });
        $order->refresh();

        if ($moved) {
            $this->notifyClient($order, new OrderStatusUpdatedNotification($order, $old, $status));
            if ($courier && $status === 'delivered') {
                $this->notifyPharmacy($order, new DeliveryUpdateNotification($order, DeliveryUpdateNotification::DELIVERED));
            }
        }

        return $moved;
    }

    /** @return bool false when the order is cancelled or already paid */
    public function markPaid(Order $order): bool
    {
        $paid = DB::transaction(function () use ($order) {
            $locked = Order::lockForUpdate()->findOrFail($order->id);

            return $locked->status !== 'cancelled' && ! $locked->payed && $locked->update(['payed' => true]);
        });
        $order->refresh();

        if ($paid) {
            $this->notifyClient($order, new OrderPaidNotification($order));
        }

        return $paid;
    }

    /**
     * @param  string  $by  'client' or 'pharmacy'
     * @return bool false when it is too late to cancel
     */
    public function cancel(Order $order, string $by, ?string $reason = null): bool
    {
        $cancelled = DB::transaction(function () use ($order, $by, $reason) {
            $locked = Order::lockForUpdate()->findOrFail($order->id);
            if (! $locked->cancellableBy($by)) {
                return false;
            }

            $locked->update(['status' => 'cancelled', 'cancelled_by' => $by, 'cancel_reason' => $reason]);
            Offer::whereKey($locked->offer_id)->update(['status' => 'cancelled']);

            // A request sent to one pharmacy only has nobody left to offer on it, so
            // it opens to every pharmacy when that one cancels.
            $locked->request->update($by === 'pharmacy'
                ? ['status' => 'pending', 'model_type' => null, 'model_id' => null]
                : ['status' => 'cancelled']);

            return true;
        });
        $order->refresh();

        if (! $cancelled) {
            return false;
        }

        if ($by === 'pharmacy') {
            $this->notifyClient($order, new OrderCancelledNotification($order));
            NewRequestNotifier::pharmacies($order->request, $order->pharmacy_id);
        } else {
            $this->notifyPharmacy($order, new OrderCancelledNotification($order));
        }
        $this->safely($order, fn () => $order->deliveryUser?->notify(
            new DeliveryUpdateNotification($order, DeliveryUpdateNotification::CANCELLED)));

        return true;
    }

    private function notifyPharmacy(Order $order, $notification): void
    {
        $this->safely($order, fn () => $order->offer && Notification::send($order->offer->providerUsers(), $notification));
    }

    private function notifyClient(Order $order, $notification): void
    {
        $this->safely($order, fn () => $order->request?->client?->notify($notification));
    }

    /** A failed push never undoes the change. */
    private function safely(Order $order, \Closure $send): void
    {
        try {
            $send();
        } catch (\Throwable $e) {
            Log::error('Failed to send order notification', ['order_id' => $order->id, 'error' => $e->getMessage()]);
        }
    }
}
