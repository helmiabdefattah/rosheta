<?php

namespace App\Notifications;

/**
 * Sent automatically when a followed pregnancy enters a new month: which month,
 * the gestational age, and that month's advice (config/pregnancy.php).
 */
class PregnancyMonthNotification extends BaseNotification
{
    protected bool $sendPush = true;
    protected bool $storeInDatabase = true;

    public function __construct(
        public int $month,
        public int $gaDays,
        public ?string $edd = null,
    ) {
    }

    protected function getTitleAr(): string
    {
        return $this->text('month_title', 'ar');
    }

    protected function getTitleEn(): string
    {
        return $this->text('month_title', 'en');
    }

    protected function getMessageAr(): string
    {
        return $this->message('ar');
    }

    protected function getMessageEn(): string
    {
        return $this->message('en');
    }

    protected function getFcmData(): array
    {
        return [
            'type' => 'pregnancy_month',
            'month' => (string) $this->month,
            'edd' => (string) $this->edd,
        ];
    }

    protected function getNotificationData(): array
    {
        return [
            'type' => 'pregnancy_month',
            'month' => $this->month,
            'ga_days' => $this->gaDays,
            'edd' => $this->edd,
        ];
    }

    private function message(string $lang): string
    {
        $tip = config("pregnancy.month_tips.{$this->month}.{$lang}", '');

        return trim($this->text('month_intro', $lang).' '.$tip);
    }

    private function text(string $key, string $lang): string
    {
        return strtr((string) config("pregnancy.{$key}.{$lang}"), [
            ':month' => (string) $this->month,
            ':weeks' => (string) intdiv($this->gaDays, 7),
            ':days' => (string) ($this->gaDays % 7),
        ]);
    }
}
