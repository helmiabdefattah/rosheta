<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * The structured findings of one obstetric ultrasound. Anchored to the patient;
 * see the create migration. Lengths in millimetres.
 */
class PregnancyUltrasound extends Model
{
    protected $fillable = [
        'client_id', 'appointment_id', 'doctor_id',
        'scan_date', 'scan_type', 'ga_days', 'ga_by_scan_days',
        'fetus_count', 'fetal_heart_rate',
        'crl_mm', 'bpd_mm', 'hc_mm', 'ac_mm', 'fl_mm', 'nt_mm',
        'efw_g', 'afi_cm', 'placenta_location', 'placenta_grade',
        'presentation', 'fetal_sex', 'cervical_length_mm', 'findings',
    ];

    protected $casts = [
        'scan_date' => 'date',
        'crl_mm' => 'float',
        'bpd_mm' => 'float',
        'hc_mm' => 'float',
        'ac_mm' => 'float',
        'fl_mm' => 'float',
        'nt_mm' => 'float',
        'afi_cm' => 'float',
        'cervical_length_mm' => 'float',
    ];

    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class);
    }

    public function doctor(): BelongsTo
    {
        return $this->belongsTo(Doctor::class);
    }

    public function appointment(): BelongsTo
    {
        return $this->belongsTo(Appointment::class);
    }
}
