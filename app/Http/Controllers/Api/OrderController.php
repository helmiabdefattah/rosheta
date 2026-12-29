<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Offer;
use App\Models\Order;
use App\Services\OfferAcceptance;
use App\Services\OfferAcceptanceException;
use Illuminate\Http\Request;

class OrderController extends Controller
{
    /**
     * The patient accepts or rejects an offer from the app.
     * Accepting goes through OfferAcceptance (shared with the website).
     */
    public function handleOffer(Request $request, OfferAcceptance $acceptance)
    {
        $request->validate([
            'offer_id' => 'required|exists:offers,id',
            'action' => 'required|in:accepted,rejected',
            'payment_method' => 'nullable|string|max:30',
        ]);

        $offer = Offer::with('request')->findOrFail($request->offer_id);

        if ($request->action === 'rejected') {
            if ((int) $offer->request->client_id !== (int) auth()->id()) {
                return response()->json(['message' => 'Unauthorized'], 403);
            }
            if ($offer->status !== 'pending') {
                return response()->json(['message' => 'Only pending offers can be rejected.'], 422);
            }
            $offer->update(['status' => 'rejected']);
            OfferAcceptance::notifyNotChosen($offer, \App\Notifications\OfferNotChosenNotification::REASON_DECLINED);

            return response()->json(['message' => 'Offer rejected.', 'offer_id' => $offer->id]);
        }

        try {
            $order = $acceptance->accept($offer, $request->user(), $request->payment_method ?: 'cash');
        } catch (OfferAcceptanceException $e) {
            return response()->json(['message' => $e->userMessage(), 'reason' => $e->reason], $e->status);
        }

        return response()->json([
            'message' => 'Order created successfully.',
            'order' => $order,
        ]);
    }

    public function trackOrder($orderId)
    {
        $order = Order::with([
            'pharmacy:id,name',
            'offer:id,total_price',
            'lines.medicine:id,name,img',
        ])
            ->where('id', $orderId)
            // The patient owns the order through its request (orders.user_id is the provider).
            ->whereHas('request', fn ($q) => $q->where('client_id', auth()->id()))
            ->first();

        if (!$order) {
            return response()->json([
                'message' => 'Order not found or unauthorized.'
            ], 404);
        }

        return response()->json([
            'order_id' => $order->id,
            'status'   => $order->status,
            'payment_method' => $order->payment_method,
            'payed' => $order->payed,
            'total_price' => $order->total_price,

            // Pharmacy Info
            'pharmacy' => [
                'name' => $order->pharmacy->name ?? null,

            ],

            // Order Lines
            'items' => $order->lines->map(function ($line) {
                return [
                    'medicine_id' => $line->medicine_id,
                    'medicine_name' => $line->medicine->name ?? null,
                    'medicine_img' => $line->medicine->img ?? null,
                    'quantity' => $line->quantity,
                    'unit' => $line->unit,
                    'price' => $line->price,
                ];
            }),
        ]);
    }

}
