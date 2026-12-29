<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class Client extends Authenticatable
{
    use Concerns\OwnsDeviceTokens;
    use HasFactory, HasApiTokens, Notifiable;

    protected $fillable = [
        'name', 'phone_number', 'email', 'password', 'avatar', 'governorate_id', 'city_id',
        'insurance_company_id', 'fcm_token_web', 'fcm_token_mobile', 'notification_sound',
        // Clinic (design) system patient profile fields.
        'gender', 'dob', 'national_id', 'blood_type', 'address',
        'allergies', 'chronic_diseases', 'medical_history',
    ];

    protected $hidden = ['password', 'remember_token'];

    protected function casts(): array
    {
        return [
            'password' => 'hashed',
            'dob' => 'date',
            'allergies' => 'array',
            'chronic_diseases' => 'array',
        ];
    }

    /** Age in whole years, computed from date of birth. */
    public function getAgeAttribute(): ?int
    {
        return $this->dob ? \Carbon\Carbon::parse($this->dob)->age : null;
    }

    /**
     * Normalize a value into a clean list of strings (allergies / chronic
     * diseases). Accepts an array or a string split on newlines/commas; trims,
     * drops blanks, de-duplicates. Returns null when empty.
     */
    public static function toList($value): ?array
    {
        $items = is_array($value) ? $value : preg_split('/\r\n|\r|\n|,/', (string) $value);

        $list = collect($items)
            ->map(fn ($i) => trim((string) $i))
            ->filter()
            ->unique()
            ->values()
            ->all();

        return $list ?: null;
    }

    /** Clinic diagnoses recorded for this patient. */
    public function diagnoses(): HasMany
    {
        return $this->hasMany(Diagnosis::class);
    }

    /** Clinic prescriptions issued to this patient. */
    public function prescriptions(): HasMany
    {
        return $this->hasMany(Prescription::class);
    }

    /** Patient files (polymorphic attachments). */
    public function attachments(): MorphMany
    {
        return $this->morphMany(Attachment::class, 'attachable');
    }

    /** Chat threads this patient has with doctors. */
    public function conversations(): HasMany
    {
        return $this->hasMany(Conversation::class);
    }

    /** Lab / radiology test results recorded for this patient. */
    public function patientTests(): HasMany
    {
        return $this->hasMany(PatientTest::class);
    }

    public function addresses()
    {
        return $this->hasMany(ClientAddress::class);
    }

    public function requests()
    {
        return $this->hasMany(ClientRequest::class);
    }
    public function governorate()
    {
        return $this->belongsTo(Governorate::class);
    }

    public function city()
    {
        return $this->belongsTo(City::class);
    }

    public function insuranceCompany()
    {
        return $this->belongsTo(InsuranceCompany::class);
    }

    public function feedbacks()
    {
        return $this->hasMany(Feedback::class);
    }

    public function quotes()
    {
        return $this->hasMany(Quote::class);
    }

    public function appointments(): HasMany
    {
        return $this->hasMany(Appointment::class);
    }

    /**
     * Delete the account. A patient with past requests is made anonymous instead:
     * pharmacies keep their sales records, without the person, their addresses,
     * notes or prescription photos.
     *
     * @return bool false while a pharmacy order or a nurse visit is still on its way
     */
    public function erase(): bool
    {
        $requestIds = $this->requests()->pluck('id');
        if (Order::whereIn('client_request_id', $requestIds)->whereNotNull('pharmacy_id')
            ->whereIn('status', ['preparing', 'delivering'])->exists()
            || HomeNurseRequest::where('client_id', $this->id)->whereIn('status', ['scheduled', 'in_progress'])->exists()) {
            return false;
        }

        $photos = $this->requests()->toBase()->pluck('images')
            ->flatMap(fn ($json) => json_decode($json ?? '[]', true) ?: [])
            ->map(fn ($name) => 'requests/'.basename($name))->all();
        $avatar = $this->avatar;

        DB::transaction(function () use ($requestIds) {
            $this->tokens()->delete();
            $this->notifications()->delete();

            if ($requestIds->isEmpty()) {
                $this->addresses()->delete();
                $this->delete();

                return;
            }

            Offer::whereIn('client_request_id', $requestIds)->where('status', 'pending')->update(['status' => 'expired']);
            $this->requests()->where('status', 'pending')->update(['status' => 'cancelled']);
            $this->requests()->toBase()->update(['images' => '[]', 'note' => null]);
            $this->addresses()->toBase()->update(['address' => '—', 'location' => null]);

            // Everything about the person, except what a sales record needs.
            $this->forceFill(array_fill_keys([
                'email', 'avatar', 'gender', 'dob', 'national_id', 'blood_type', 'address', 'allergies',
                'chronic_diseases', 'medical_history', 'fcm_token_web', 'fcm_token_mobile', 'remember_token',
            ], null) + [
                'name' => 'حساب محذوف',
                'phone_number' => 'deleted-'.$this->id,
                'password' => Str::random(40),
            ])->save();
        });

        Storage::disk('public')->delete(array_filter([...$photos, $avatar]));

        return true;
    }

    protected static function booted(): void
    {
        static::created(function (self $client) {
            // Award welcome points (once)
            \App\Models\BonusPoint::awardUnique(
                clientId: (int) $client->id,
                sourceType: 'welcome',
                sourceId: 0,
                points: 50
            );
        });
    }
}
