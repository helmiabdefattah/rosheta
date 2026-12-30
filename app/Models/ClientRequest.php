<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class ClientRequest extends Model
{
    use HasFactory;

    protected $fillable = [
        'client_id',
        'client_address_id',
        'insurance_company_id',
        'pregnant',
        'diabetic',
        'heart_patient',
        'high_blood_pressure',
        'note',
        'status',
        'type', // 'medicine' or 'test'
        'model_type', // 'App\Models\Laboratory' or 'App\Models\Pharmacy'
        'model_id', // ID of the Laboratory or Pharmacy
        'images',
    ];

    protected $casts = [
        'pregnant' => 'boolean',
        'diabetic' => 'boolean',
        'heart_patient' => 'boolean',
        'high_blood_pressure' => 'boolean',
        'images' => 'array',
    ];

    // Relationships
    public function client()
    {
        return $this->belongsTo(Client::class);
    }



    public function address()
    {
        return $this->belongsTo(ClientAddress::class, 'client_address_id');
    }

    public function insuranceCompany()
    {
        return $this->belongsTo(InsuranceCompany::class);
    }

    // العلاقة مع جميع الخطوط (استخدام جدول واحد)
    public function lines()
    {
        return $this->hasMany(ClientRequestLine::class);
    }

    // علاقة المساعدة للأدوية (للتوافق مع الكود الحالي)
    public function medicineLines()
    {
        return $this->lines()->medicineItems();
    }

    // علاقة المساعدة للفحوصات (للتوافق مع الكود الحالي)
    public function testLines()
    {
        return $this->hasMany(ClientRequestLine::class,'client_request_id');
    }

    // Relationship with offers
    public function offers()
    {
        return $this->hasMany(Offer::class);
    }

    // Polymorphic relationship to Laboratory or Pharmacy
    public function provider()
    {
        return $this->morphTo('model');
    }

    // Get all lines with their relationships loaded
    public function getLinesWithDetails()
    {
        return $this->lines()->with(['medicine', 'medicalTest'])->get();
    }

    /** Open medicine requests this pharmacy can still offer on. */
    public function scopeOpenToPharmacy($query, int $pharmacyId)
    {
        return $query->where('type', 'medicine')
            ->where('status', 'pending')
            ->where(fn ($q) => $q
                ->where(fn ($own) => $own->where('model_type', Pharmacy::class)->where('model_id', $pharmacyId))
                ->orWhere(fn ($all) => $all->whereNull('model_type')->whereNull('model_id')))
            // Declined or withdrawn offers may be replaced by a better one.
            ->whereDoesntHave('offers', fn ($q) => $q->where('pharmacy_id', $pharmacyId)
                ->whereIn('status', ['pending', 'accepted', 'cancelled']));
    }

    public const HIDE_PATIENT_SETTING = 'offers.hide_patient';
    public const DELIVERY_ONLY_SETTING = 'offers.patient_delivery_only';

    /** Hidden before acceptance: on unless an admin turns it off. */
    public static function hidesPatient(): bool
    {
        return self::deliveryOnly() || Setting::getBool(self::HIDE_PATIENT_SETTING, true);
    }

    /** Hidden from the pharmacy after acceptance too: only the delivery person sees them. */
    public static function deliveryOnly(): bool
    {
        return Setting::getBool(self::DELIVERY_ONLY_SETTING);
    }

    /** What the patient ticked about their health, in the reader's language. @return list<string> */
    public function conditionLabels(): array
    {
        $ar = app()->getLocale() === 'ar';

        return array_values(array_filter([
            $this->pregnant ? ($ar ? 'حامل' : 'Pregnant') : null,
            $this->diabetic ? ($ar ? 'سكر' : 'Diabetic') : null,
            $this->heart_patient ? ($ar ? 'قلب' : 'Heart') : null,
            $this->high_blood_pressure ? ($ar ? 'ضغط' : 'Blood pressure') : null,
        ]));
    }

    /**
     * Pharmacies see the patient's area but not their phone or street until one
     * of them wins the request, or never (see deliveryOnly). For display only.
     */
    public function maskForPharmacy(): static
    {
        if (self::deliveryOnly() || ($this->status === 'pending' && self::hidesPatient())) {
            $this->hideContact();
        }

        return $this;
    }

    /**
     * The same for a lab that has not won this request, whatever its status: labs also
     * list requests another lab won. The winner always sees them: labs visit homes themselves.
     */
    public function maskForLaboratory(): static
    {
        if (self::hidesPatient()) {
            $this->hideContact();
        }

        return $this;
    }

    private function hideContact(): void
    {
        $this->client?->setAttribute('phone_number', null);
        $this->address?->setAttribute('address', null)->setAttribute('location', null);
        $this->note = Offer::withoutPhones($this->note);
    }

    /**
     * Requests hold health data: only admins, and providers the request was open
     * or sent to, or who already offered on it.
     */
    public function visibleToStaff(User $user): bool
    {
        if ($user->is_admin) {
            return true;
        }

        [$column, $providerId, $class] = $user->pharmacy_id
            ? ['pharmacy_id', $user->pharmacy_id, Pharmacy::class]
            : ['laboratory_id', $user->laboratory_id, Laboratory::class];

        if (! $providerId || ($this->type === 'medicine') !== ($column === 'pharmacy_id')) {
            return false;
        }

        return $this->offers()->where($column, $providerId)->exists()
            || ($this->status === 'pending' && ($this->model_id === null
                || ($this->model_type === $class && (int) $this->model_id === (int) $providerId)));
    }

    public function getStatusLabelAttribute(): string
    {
        $labels = app()->getLocale() === 'ar'
            ? ['pending' => 'بانتظار العروض', 'confirmed' => 'تم التأكيد', 'completed' => 'مكتمل', 'approved' => 'مقبول', 'accepted' => 'مقبول', 'rejected' => 'مرفوض', 'cancelled' => 'ملغي', 'expired' => 'منتهي']
            : ['pending' => 'Waiting for offers', 'expired' => 'Expired'];

        return $labels[$this->status] ?? ucfirst((string) $this->status);
    }

    // Accessor for images
    public function getImagesAttribute($value)
    {
        $images = json_decode($value, true) ?? [];

        return collect($images)->map(function ($image) {

            // If already full URL → return as is
            if (Str::startsWith($image, ['http://', 'https://'])) {
                return $image;
            }

            // If already contains storage path
            if (Str::contains($image, 'storage/')) {
                return url($image);
            }

            // Otherwise assume it's a filename
            return Storage::disk('public')->url("requests/{$image}");

        })->toArray();
    }


    public function setImagesAttribute($value)
    {
        if (is_array($value)) {
            $filenames = array_map(function($path) {
                return basename($path);
            }, $value);

            $this->attributes['images'] = json_encode($filenames);
        } else {
            $this->attributes['images'] = json_encode($value);
        }
    }

    // Helper methods
    public function isMedicineRequest()
    {
        return $this->type == 'medicine';
    }

    public function isTestRequest()
    {
        return $this->type == 'test';
    }

    // Get request type label
    public function getTypeLabelAttribute()
    {
        return $this->type == 'medicine' ?   'Medicines':'Medical Tests' ;
    }

    // Get request lines for API
    public function getRequestLinesForApi()
    {
        return $this->lines->map(function($line) {
            if ($line->item_type == 'test'||$line->item_type == 'radiology') {
                return [
                    'medical_test_id' => $line->medical_test_id,
                    'test_name_en' => $line->medicalTest->test_name_en ?? null,
                    'test_name_ar' => $line->medicalTest->test_name_ar ?? null,
                    'test_description' => $line->medicalTest->test_description ?? null,
                    'conditions' => $line->medicalTest->conditions ?? null,
                    'notes' => $line->notes,
                ];
            } else {
                return [
                    'medicine_id' => $line->medicine_id,
                    'medicine_name' => $line->medicine->name ?? null,
                    'dosage_form' => $line->medicine->dosage_form ?? null,
                    'quantity' => $line->quantity,
                    'unit' => $line->unit,
                    'old_price' => $line->medicine->price ?? null,
                    'notes' => $line->notes,
                ];
            }
        });
    }

    // Get lines based on request type (for backward compatibility)
    public function getLinesByType()
    {
        if ($this->type == 'test'||$this->type == 'radiology') {
            return $this->lines()->testItems()->with('medicalTest')->get();
        } else {
            return $this->lines()->medicineItems()->with('medicine')->get();
        }
    }
}
