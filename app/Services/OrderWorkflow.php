<?php

namespace App\Services;

use App\Models\BonusPoint;
use App\Models\Offer;
use App\Models\Order;
use App\Models\User;
use App\Notifications\DeliveryProblemNotification;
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
 * other pharmacies can offer — unless it was the patient who could not be
 * reached or refused it (orders.delivery_problem). A paid order stays marked paid
 * after cancelling until the pharmacy says it gave the money back.
 *
 * Delivery people (users.is_delivery) take orders themselves, collect them from
 * the pharmacy, deliver, take the cash and bring it back to the pharmacy. A
 * pharmacy that delivers on its own simply never has one assigned.
 */
class OrderWorkflow
{
    /** Delivery people who can take this order: those working in its city, or everywhere. */
    private function couriersFor(Order $order)
    {
        $cityId = $order->pharmacy?->area?->city_id;

        return User::where('is_delivery', true)->where('is_active', true)
            ->when($cityId, fn ($q) => $q->where(fn ($c) => $c->whereNull('city_id')->orWhere('city_id', $cityId)))
            ->get();
    }

    /** Tell the delivery people an order is waiting to be taken. */
    public function offerToDelivery(Order $order): void
    {
        if (! Order::awaitingDelivery()->whereKey($order->id)->exists()) {
            return;
        }

        $this->safely($order, fn () => Notification::send(
            $this->couriersFor($order),
            new DeliveryUpdateNotification($order, DeliveryUpdateNotification::AVAILABLE)
        ));
    }

    /** @return bool false when somebody else was faster, or the order moved on */
    public function assignDelivery(Order $order, User $courier): bool
    {
        $taken = DB::transaction(function () use ($order, $courier) {
            $free = Order::awaitingDelivery()->inCourierCity($courier)->lockForUpdate()->find($order->id);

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
            ->update(['delivery_user_id' => null, 'delivery_assigned_at' => null, 'delivery_reminded_at' => null]);
        $order->refresh();

        if ($released) {
            $update = new DeliveryUpdateNotification($order, DeliveryUpdateNotification::RELEASED);
            $this->notifyPharmacy($order, $update);
            $this->safely($order, fn () => $courier?->notify($update));
            $this->offerToDelivery($order);
        }

        return $released;
    }

    /** Packed and waiting: the delivery person need not come before this. */
    public function markReady(Order $order): bool
    {
        $ready = (bool) Order::whereKey($order->id)->where('status', 'preparing')->whereNull('ready_at')
            ->update(['ready_at' => now()]);
        $order->refresh();

        if ($ready) {
            $this->safely($order, fn () => $order->deliveryUser?->notify(
                new DeliveryUpdateNotification($order, DeliveryUpdateNotification::READY)));
        }

        return $ready;
    }

    /** The patient was away or refused it. The order stays with the delivery person, who may try again. */
    public function reportProblem(Order $order, User $courier, string $problem): bool
    {
        $reported = (bool) Order::whereKey($order->id)->where('status', 'delivering')
            ->where('delivery_user_id', $courier->id)->update(['delivery_problem' => $problem]);
        $order->refresh();

        if ($reported) {
            $this->notifyPharmacy($order, new DeliveryUpdateNotification($order, DeliveryUpdateNotification::PROBLEM));
            $this->notifyClient($order, new DeliveryProblemNotification($order));
        }

        return $reported;
    }

    /** The medicines are back at the pharmacy after a failed delivery: send them out again. */
    public function takeBack(Order $order): bool
    {
        $back = (bool) Order::whereKey($order->id)->where('status', 'delivering')->whereNotNull('delivery_problem')
            ->update(['status' => 'preparing', 'ready_at' => now(), 'delivery_problem' => null,
                'delivery_user_id' => null, 'delivery_assigned_at' => null, 'delivery_reminded_at' => null]);
        $order->refresh();

        if ($back) {
            $this->offerToDelivery($order);
        }

        return $back;
    }

    /** Nobody took the order for a while: call the delivery people again and warn the pharmacy. */
    public function remindDelivery(Order $order): void
    {
        $order->update(['delivery_reminded_at' => now()]);
        if ($this->couriersFor($order)->isEmpty()) {
            return; // this pharmacy delivers on its own
        }
        $this->offerToDelivery($order);
        $this->notifyPharmacy($order, new DeliveryUpdateNotification($order, DeliveryUpdateNotification::UNTAKEN));
    }

    /** The delivery person still holds this order's cash. */
    public function remindCash(Order $order): void
    {
        $order->update(['cash_reminded_at' => now()]);
        $this->safely($order, fn () => $order->deliveryUser?->notify(
            new DeliveryUpdateNotification($order, DeliveryUpdateNotification::CASH_DUE)));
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

            return $locked->update(['status' => $status, 'delivery_problem' => null]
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
            $this->tellCourierWhatToCollect($order);
        }

        return $paid;
    }

    /** Undo a mistaken "paid", or record that a cancelled order was refunded. */
    public function markUnpaid(Order $order): bool
    {
        $undone = DB::transaction(function () use ($order) {
            $locked = Order::lockForUpdate()->findOrFail($order->id);
            if (! $locked->canBeUnpaid()) {
                return false;
            }
            BonusPoint::where('source_type', 'order')->where('source_id', $locked->id)->where('used', false)->delete();

            return $locked->update(['payed' => false]);
        });
        $order->refresh();

        if ($undone) {
            $this->tellCourierWhatToCollect($order);
        }

        return $undone;
    }

    private function tellCourierWhatToCollect(Order $order): void
    {
        if (in_array($order->status, ['preparing', 'delivering'], true)) {
            $this->safely($order, fn () => $order->deliveryUser?->notify(
                new DeliveryUpdateNotification($order, DeliveryUpdateNotification::PAYMENT)));
        }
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

            $reopen = $by === 'pharmacy' && ! $locked->delivery_problem;
            // A request sent to one pharmacy only has nobody left to offer on it, so
            // it opens to every pharmacy when that one cancels.
            $locked->request->update($reopen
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
            if ($order->request->status === 'pending') {
                NewRequestNotifier::pharmacies($order->request, $order->pharmacy_id);
            }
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
