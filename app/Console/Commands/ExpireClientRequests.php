<?php

namespace App\Console\Commands;

use App\Models\ClientRequest;
use App\Notifications\RequestExpiredNotification;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class ExpireClientRequests extends Command
{
    protected $signature = 'requests:expire';

    protected $description = 'Close medicine requests that stayed open too long, with their unanswered offers';

    public function handle(): int
    {
        $cutoff = now()->subDays((int) config('app.request_expiry_days'));
        $expired = 0;

        // updated_at, not created_at: a request that opened again starts over.
        ClientRequest::where('type', 'medicine')->where('status', 'pending')->where('updated_at', '<', $cutoff)
            ->with('client')->chunkById(200, function ($requests) use ($cutoff, &$expired) {
                foreach ($requests as $request) {
                    $lastTouched = $request->updated_at;
                    $closed = DB::transaction(function () use ($request) {
                        // Same lock as accepting an offer, so the two cannot both win.
                        $locked = ClientRequest::lockForUpdate()->find($request->id);
                        if ($locked?->status !== 'pending') {
                            return false;
                        }
                        $locked->offers()->where('status', 'pending')->update(['status' => 'expired']);

                        return $locked->update(['status' => 'expired']);
                    });
                    $expired += (int) $closed;

                    // The first run closes years of old requests; only recent ones are news.
                    if ($closed && $lastTouched->gte($cutoff->copy()->subDays(2))) {
                        rescue(fn () => $request->client?->notify(new RequestExpiredNotification($request)));
                    }
                }
            });

        $this->info("Expired {$expired} requests.");

        return self::SUCCESS;
    }
}
