<?php

namespace App\Models;

use App\Notifications\PatientReminderNotification;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A reminder a doctor scheduled for a patient, delivered through the app.
 * See the create migration.
 */
class PatientReminder extends Model
{
    protected $fillable = [
        'client_id', 'doctor_id', 'clinic_id', 'category',
        'message_ar', 'message_en', 'send_at', 'sent_at', 'cancelled_at',
    ];

    protected $casts = [
        'send_at' => 'datetime',
        'sent_at' => 'datetime',
        'cancelled_at' => 'datetime',
    ];

    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class);
    }

    public function doctor(): BelongsTo
    {
        return $this->belongsTo(Doctor::class);
    }

    public function clinic(): BelongsTo
    {
        return $this->belongsTo(Clinic::class);
    }

    public function isPending(): bool
    {
        return $this->sent_at === null && $this->cancelled_at === null;
    }

    /**
     * Push it to the patient (app notification + in-app inbox) and mark it sent.
     * Marked first, so an overlapping run can never deliver it twice.
     */
    public function deliver(): bool
    {
        if (! $this->isPending() || ! $this->client) {
            return false;
        }

        $this->forceFill(['sent_at' => now()])->save();

        $title = config('pregnancy.reminder_title');
        $this->client->notify(new PatientReminderNotification(
            $title['ar'],
            $title['en'],
            $this->message_ar,
            $this->message_en,
            $this->clinic?->name,
            $this->doctor?->name,
        ));

        return true;
    }
}
