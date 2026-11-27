<?php

namespace App\Models;

use App\Support\PregnancyCalculator;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * A woman's current pregnancy. The dating is set once; gestational age, month
 * and the expected delivery date are computed from it for any date (through
 * PregnancyCalculator), so the file always shows today's figures. See the
 * create migration for the two dating methods.
 */
class PregnancyRecord extends Model
{
    /** A full-term pregnancy, in days (40 weeks), for the EDD. */
    public const TERM_DAYS = PregnancyCalculator::TERM_DAYS;

    protected $fillable = [
        'client_id', 'doctor_id', 'dating_method',
        'lmp_date', 'cycle_length_days', 'ga_assessed_on', 'ga_weeks', 'ga_days', 'conception',
        'gravida', 'para', 'abortions', 'living_children', 'previous_cesareans',
        'height_cm', 'pre_pregnancy_weight_kg', 'blood_group', 'risk_factors', 'notes',
        'notify_monthly', 'is_active', 'outcome', 'ended_at',
    ];

    protected $casts = [
        'lmp_date' => 'date',
        'ga_assessed_on' => 'date',
        'ended_at' => 'date',
        'is_active' => 'boolean',
        'notify_monthly' => 'boolean',
        'height_cm' => 'float',
        'pre_pregnancy_weight_kg' => 'float',
    ];

    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class);
    }

    public function doctor(): BelongsTo
    {
        return $this->belongsTo(Doctor::class);
    }

    /**
     * The dating anchor: [date, gestational age in days on that date], or null
     * when no dating is set.
     *
     * @return array{0: Carbon, 1: int}|null
     */
    public function anchor(): ?array
    {
        if ($this->dating_method === 'manual') {
            return $this->ga_assessed_on
                ? PregnancyCalculator::anchorFromScan($this->ga_assessed_on, (int) $this->ga_weeks * 7 + (int) $this->ga_days)
                : null;
        }

        return $this->lmp_date
            ? PregnancyCalculator::anchorFromLmp($this->lmp_date, $this->cycle_length_days ? (int) $this->cycle_length_days : null)
            : null;
    }

    /** The date the doctor entered the dating from: the LMP, or the reference (scan) date. */
    public function referenceDate(): ?Carbon
    {
        $date = $this->dating_method === 'manual' ? $this->ga_assessed_on : $this->lmp_date;

        return $date?->copy()->startOfDay();
    }

    public function anchorDate(): ?Carbon
    {
        return $this->anchor()[0] ?? null;
    }

    public function anchorGaDays(): int
    {
        return $this->anchor()[1] ?? 0;
    }

    /** Gestational age in days on a date (today by default); null without dating. */
    public function gestationalAgeDays(Carbon|string|null $on = null): ?int
    {
        $anchor = $this->anchor();
        if (! $anchor) {
            return null;
        }

        return PregnancyCalculator::gaDaysOn($anchor[0], $anchor[1], $on ? Carbon::parse($on) : null);
    }

    public function expectedDeliveryDate(): ?Carbon
    {
        $anchor = $this->anchor();

        return $anchor ? PregnancyCalculator::edd($anchor[0], $anchor[1]) : null;
    }

    /** Today's full picture (age, month, trimester, EDD, milestones), or null. */
    public function summary(?Carbon $today = null): ?array
    {
        $anchor = $this->anchor();

        return $anchor ? PregnancyCalculator::summary($anchor[0], $anchor[1], $today) : null;
    }

    public function currentMonth(): ?int
    {
        $ga = $this->gestationalAgeDays();

        return $ga === null ? null : PregnancyCalculator::monthForDays($ga);
    }

    /** Body-mass index before pregnancy, from height and weight. */
    public function bmi(): ?float
    {
        if (! $this->height_cm || ! $this->pre_pregnancy_weight_kg) {
            return null;
        }

        $m = $this->height_cm / 100;

        return round($this->pre_pregnancy_weight_kg / ($m * $m), 1);
    }
}
