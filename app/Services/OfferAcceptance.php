<?php

namespace App\Services;

use App\Models\Client;
use App\Models\Offer;
use App\Models\Order;
use App\Models\OrderLine;
use App\Notifications\OfferAcceptedNotification;
use App\Notifications\OfferNotChosenNotification;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Notification;

/**
 * A patient accepting a pharmacy's or lab's offer — the one place this happens,
 * shared by the website (ClientOfferController) and the app API
 * (Api\OrderController) so the two can never drift apart again.
 *
 * Inside one transaction, with the offer and its request locked so two quick
 * taps (or two offers accepted at once) cannot both win:
 *   - the offer must belong to the patient and still be pending;
 *   - the offer is accepted, every other offer on the request rejected, and the
 *     request confirmed;
 *   - an Order is created with its lines copied from the offer.
 *
 * orders.user_id is a foreign key to staff users: it holds the provider's user
 * (who made the offer). The patient is reached through the request.
 * The winning provider, and every provider whose pending offer was closed,
 * are notified only after the transaction commits.
 */
class OfferAcceptance
{
    public function accept(Offer $offer, Client $client, string $paymentMethod = 'cash'): Order
    {
        $closedOfferIds = [];

        $order = DB::transaction(function () use ($offer, $client, $paymentMethod, &$closedOfferIds) {
            $offer = Offer::with('lines')->lockForUpdate()->findOrFail($offer->id);
            $request = $offer->request()->lockForUpdate()->firstOrFail();

            if ((int) $request->client_id !== (int) $client->id) {
                throw new OfferAcceptanceException('not_yours', 403);
            }
            if ($offer->status !== 'pending') {
                throw new OfferAcceptanceException('not_pending', 422);
            }
            if ($offer->pharmacy_id && ! $offer->pharmacy?->is_active) {
                throw new OfferAcceptanceException('provider_inactive', 422);
            }
            if (Offer::where('client_request_id', $request->id)->where('status', 'accepted')->exists()) {
                throw new OfferAcceptanceException('already_accepted', 422);
            }

            $offer->update(['status' => 'accepted']);

            $closedOfferIds = Offer::where('client_request_id', $request->id)
                ->where('id', '!=', $offer->id)
                ->where('status', 'pending')
                ->pluck('id')
                ->all();

            if ($closedOfferIds) {
                Offer::whereIn('id', $closedOfferIds)->update(['status' => 'rejected']);
            }

            $request->update(['status' => 'confirmed']);

            $order = Order::create([
                'client_request_id' => $request->id,
                'pharmacy_id' => $offer->pharmacy_id,
                'laboratory_id' => $offer->laboratory_id,
                'user_id' => $offer->user_id,
                'offer_id' => $offer->id,
                'status' => 'preparing',
                'payment_method' => $paymentMethod,
                'payed' => false,
                'total_price' => $offer->total_price,
            ]);

            $isLab = $offer->laboratory_id !== null;
            foreach ($offer->lines as $line) {
                OrderLine::create([
                    'order_id' => $order->id,
                    'medicine_id' => $line->medicine_id,
                    'medical_test_id' => $line->medical_test_id,
                    'quantity' => $line->quantity ?: 1,
                    // order_lines.unit is NOT NULL; offer lines may leave it empty.
                    'unit' => $line->unit ?: ($isLab ? 'test' : 'box'),
                    'price' => $line->price,
                ] + $line->only(OrderLine::DIRECTIONS));
            }

            return $order;
        });

        $this->notifyProvider($offer->fresh(['request.client', 'pharmacy', 'laboratory', 'user']));

        foreach (Offer::with('user')->whereIn('id', $closedOfferIds)->get() as $closed) {
            self::notifyNotChosen($closed, OfferNotChosenNotification::REASON_OTHER_CHOSEN);
        }

        if ($order->pharmacy_id) {
            app(OrderWorkflow::class)->offerToDelivery($order);
        }

        return $order->load('lines.medicine');
    }

    /** Tell the pharmacy / lab their offer won. A failed push never undoes the order. */
    private function notifyProvider(Offer $offer): void
    {
        try {
            Notification::send($offer->providerUsers(), new OfferAcceptedNotification($offer));
        } catch (\Throwable $e) {
            Log::error('Failed to dispatch OfferAcceptedNotification', [
                'offer_id' => $offer->id,
                'error' => $e->getMessage(),
            ]);
        }
    }

    /**
     * Tell a pharmacy / lab its offer was not chosen. Used here for the offers
     * closed by an acceptance, and by the web and app "decline offer" actions.
     * A failed push never undoes anything.
     */
    public static function notifyNotChosen(Offer $offer, string $reason): void
    {
        try {
            Notification::send($offer->providerUsers(), new OfferNotChosenNotification($offer, $reason));
        } catch (\Throwable $e) {
            Log::error('Failed to dispatch OfferNotChosenNotification', [
                'offer_id' => $offer->id,
                'error' => $e->getMessage(),
            ]);
        }
    }
}
