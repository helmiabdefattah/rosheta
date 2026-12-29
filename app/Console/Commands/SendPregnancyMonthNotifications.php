<?php

namespace App\Console\Commands;

use App\Console\Commands\Concerns\RunsOnEveryDatabase;
use App\Models\PregnancyRecord;
use App\Notifications\PregnancyMonthNotification;
use App\Support\PregnancyCalculator;
use Illuminate\Console\Command;

/**
 * Tells each followed patient when her pregnancy enters a new month, with that
 * month's advice. Runs daily (routes/console.php); last_month_notified makes it
 * send each month once, and a record with no baseline yet is only baselined —
 * a patient is told when the NEXT month starts, not about the one she is in.
 */
class SendPregnancyMonthNotifications extends Command
{
    use RunsOnEveryDatabase;

    protected $signature = 'pregnancy:month-notifications';

    protected $description = 'Notify patients when their pregnancy enters a new month';

    /** Past this age (≈ 43 weeks) the pregnancy has almost certainly ended. */
    private const MAX_GA_DAYS = 301;

    public function handle(): int
    {
        $this->onEveryDatabase(function (string $connection) {
            $sent = 0;

            PregnancyRecord::query()
                ->where('is_active', true)
                ->where('notify_monthly', true)
                ->with('client')
                ->chunkById(200, function ($records) use (&$sent) {
                    foreach ($records as $record) {
                        $ga = $record->gestationalAgeDays();
                        if ($ga === null || $ga > self::MAX_GA_DAYS || ! $record->client) {
                            continue;
                        }

                        $month = PregnancyCalculator::monthForDays($ga);

                        if ($record->last_month_notified === null) {
                            $record->forceFill(['last_month_notified' => $month])->save();

                            continue;
                        }
                        if ($month <= (int) $record->last_month_notified) {
                            continue;
                        }

                        // Marked first, so a re-run the same day cannot send it twice.
                        $record->forceFill(['last_month_notified' => $month])->save();

                        try {
                            $record->client->notify(new PregnancyMonthNotification(
                                $month,
                                $ga,
                                $record->expectedDeliveryDate()?->toDateString(),
                            ));
                            $sent++;
                        } catch (\Throwable $e) {
                            report($e);
                        }
                    }
                });

            $this->info("[{$connection}] month notifications sent: {$sent}");
        });

        return self::SUCCESS;
    }
}
