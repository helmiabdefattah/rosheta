<?php

namespace App\Models\Concerns;

/** How to take a medicine: the same fields on the pharmacy's offer line and the order line copied from it. */
trait HasMedicineDirections
{
    public const DIRECTIONS = ['dose', 'frequency', 'duration', 'start_after_days', 'advice', 'conflicts'];

    /** Days offered in the pharmacy's form; 0 = now. */
    public const START_DAYS = [0, 1, 2, 3, 4, 5, 6, 7, 10, 14, 21, 30];

    public function initializeHasMedicineDirections(): void
    {
        $this->mergeFillable(self::DIRECTIONS);
        $this->mergeCasts(['start_after_days' => 'integer']);
    }

    public function hasDirections(): bool
    {
        return collect($this->only(self::DIRECTIONS))->contains(fn ($value) => filled($value));
    }

    public static function startLabel(int $days): string
    {
        if (app()->getLocale() !== 'ar') {
            return $days === 0 ? 'Start now' : "Start {$days} ".($days === 1 ? 'day' : 'days').' after you receive it';
        }

        return $days === 0 ? 'ابدأ الآن' : 'ابدأ بعد '.match (true) {
            $days === 1 => 'يوم',
            $days === 2 => 'يومين',
            $days <= 10 => "{$days} أيام",
            default => "{$days} يومًا",
        }.' من الاستلام';
    }
}
