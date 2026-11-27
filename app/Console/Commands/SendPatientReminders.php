<?php

namespace App\Console\Commands;

use App\Console\Commands\Concerns\RunsOnEveryDatabase;
use App\Models\PatientReminder;
use Illuminate\Console\Command;

/**
 * Delivers the reminders doctors scheduled for their patients once they fall
 * due. Scheduled every five minutes (routes/console.php).
 */
class SendPatientReminders extends Command
{
    use RunsOnEveryDatabase;

    protected $signature = 'clinic:send-patient-reminders';

    protected $description = 'Send due doctor-scheduled reminders to patients through the app';

    public function handle(): int
    {
        $this->onEveryDatabase(function (string $connection) {
            $sent = 0;

            PatientReminder::query()
                ->whereNull('sent_at')
                ->whereNull('cancelled_at')
                ->where('send_at', '<=', now())
                ->with(['client', 'clinic', 'doctor'])
                ->chunkById(100, function ($reminders) use (&$sent) {
                    foreach ($reminders as $reminder) {
                        try {
                            if ($reminder->deliver()) {
                                $sent++;
                            }
                        } catch (\Throwable $e) {
                            report($e);
                        }
                    }
                });

            $this->info("[{$connection}] reminders sent: {$sent}");
        });

        return self::SUCCESS;
    }
}
