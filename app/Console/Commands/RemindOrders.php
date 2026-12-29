<?php

namespace App\Console\Commands;

use App\Models\ClientRequest;
use App\Models\Order;
use App\Notifications\OffersWaitingNotification;
use App\Services\OrderWorkflow;
use Illuminate\Console\Command;

/**
 * One reminder for each thing that got stuck: an order no delivery person took,
 * cash still out after a day, offers the patient has not answered. The upper time
 * limits keep the first run from digging up old records.
 */
class RemindOrders extends Command
{
    protected $signature = 'orders:remind';

    protected $description = 'Remind delivery people, pharmacies and patients of orders and offers that are waiting';

    public function handle(OrderWorkflow $workflow): int
    {
        Order::awaitingDelivery()->whereNull('delivery_reminded_at')
            ->whereBetween('updated_at', [now()->subDay(), now()->subMinutes(30)])
            ->get()->each(fn ($order) => $workflow->remindDelivery($order));

        Order::whereNotNull('cash_collected_at')->whereNull('cash_settled_at')->whereNull('cash_reminded_at')
            ->where('cash_collected_at', '<', now()->subDay())
            ->get()->each(fn ($order) => $workflow->remindCash($order));

        ClientRequest::where('type', 'medicine')->where('status', 'pending')->whereNull('offers_reminded_at')
            ->whereHas('offers', fn ($q) => $q->where('status', 'pending')
                ->whereBetween('created_at', [now()->subDays(3), now()->subHours(3)]))
            ->withCount(['offers as waiting' => fn ($q) => $q->where('status', 'pending')])
            ->with('client')->get()
            ->each(function ($request) {
                // Not through the model: updated_at decides when the request expires.
                ClientRequest::whereKey($request->id)->toBase()->update(['offers_reminded_at' => now()]);
                rescue(fn () => $request->client?->notify(new OffersWaitingNotification($request, $request->waiting)));
            });

        return self::SUCCESS;
    }
}
