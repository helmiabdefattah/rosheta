<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Offer extends Model
{
    use HasFactory;

    // Request type constants
    const TYPE_TEST = 'test';
    const TYPE_RADIOLOGY = 'radiology';
    const TYPE_MEDICINE = 'medicine';

    protected $fillable = [
        'client_request_id',
        'pharmacy_id',
        'laboratory_id', // إضافة لحفظ المعمل للفحوصات الطبية
        'user_id',
        'status',
        'vendor_status',
        'total_price',
        'visit_price',
        'request_type', // 'medicine' أو 'test'
        'insurance_supported',
        'note', // from the pharmacy to the patient
        'delivery_minutes',
    ];

    protected $casts = [
        'total_price' => 'decimal:2',
        'visit_price' => 'decimal:2',
        'insurance_supported' => 'boolean',
    ];

    /** @return array<int, string> minutes => label, for the offer form */
    public static function deliveryTimes(): array
    {
        return app()->getLocale() === 'ar'
            ? [30 => 'خلال نصف ساعة', 60 => 'خلال ساعة', 120 => 'خلال ساعتين', 240 => 'خلال ٤ ساعات', 1440 => 'خلال يوم']
            : [30 => 'Within 30 minutes', 60 => 'Within an hour', 120 => 'Within 2 hours', 240 => 'Within 4 hours', 1440 => 'Within a day'];
    }

    // Relationship with client request
    public function request()
    {
        return $this->belongsTo(ClientRequest::class, 'client_request_id');
    }

    // Pharmacy relationship (for medicine offers)
    public function pharmacy()
    {
        return $this->belongsTo(Pharmacy::class);
    }

    // Laboratory relationship (for test offers)
    public function laboratory()
    {
        return $this->belongsTo(Laboratory::class);
    }

    // User who created the offer
    public function user()
    {
        return $this->belongsTo(User::class);
    }

    // Offer lines (for medicines)
    public function medicineLines()
    {
        return $this->hasMany(OfferLine::class);
    }

    // Offer lines (for medical tests)
    public function testLines()
    {
        return $this->hasMany(OfferLine::class);
    }

    // Dynamic relationship to get appropriate lines based on type
    public function lines()
    {
        return $this->request_type == 'test'
            ? $this->testLines()
            : $this->medicineLines();
    }

    // Helper method to get all lines with relationships
    public function getLinesWithDetails()
    {
        if ($this->request_type == 'test') {
            return $this->testLines()->with('medicalTest')->get();
        }
        return $this->medicineLines()->with('medicine')->get();
    }

    // Helper to get the provider (pharmacy or laboratory)
    public function getProviderAttribute()
    {
        if ($this->laboratory_id !== null) {
            return $this->laboratory;
        }
        return $this->pharmacy;
    }

    // Helper to get the provider name
    public function getProviderNameAttribute()
    {
        if ($this->laboratory_id !== null) {
            return $this->laboratory->name ?? 'N/A';
        }
        return $this->pharmacy->name ?? 'N/A';
    }

    // Helper to get the provider ID
    public function getProviderIdAttribute()
    {
        if ($this->laboratory_id !== null) {
            return $this->laboratory_id;
        }
        return $this->pharmacy_id;
    }

    public const HIDE_PHARMACY_SETTING = 'offers.hide_pharmacy';

    /**
     * When the admin chose to hide pharmacies in offers, the patient sees neither
     * the name nor the contacts until an offer is accepted. Call this on every
     * offer before showing or sending it to a patient; do not save it afterwards.
     */
    public function maskForPatient(): static
    {
        if ($this->pharmacy_id && ! in_array($this->status, ['accepted', 'cancelled'], true)
            && Setting::getBool(self::HIDE_PHARMACY_SETTING)) {
            $this->pharmacy_id = null;
            // The rating stays: it helps choosing and names nobody.
            $rating = array_intersect_key($this->pharmacy?->getAttributes() ?? [], ['reviews_avg_rating' => 1, 'reviews_count' => 1]);
            $this->setRelation('pharmacy', (new Pharmacy)->forceFill(['name' => app()->getLocale() === 'ar' ? 'صيدلية' : 'Pharmacy'] + $rating));
            $this->note = self::withoutPhones($this->note);
            foreach ($this->lines as $line) {
                foreach (['dose', 'frequency', 'duration', 'advice', 'conflicts'] as $field) {
                    $line->$field = self::withoutPhones($line->$field);
                }
            }
        }

        return $this;
    }

    /** A phone number typed in a message would undo the hiding. */
    public static function withoutPhones(?string $text): ?string
    {
        return $text ? preg_replace('/\+?[\d٠-٩][\d٠-٩\s\-]{6,}/u', '***', $text) : null;
    }

    /** Active staff of the pharmacy / lab behind this offer; whoever made it when there is none. */
    public function providerUsers()
    {
        $users = User::where('is_active', true)
            ->when($this->laboratory_id,
                fn ($q) => $q->where('laboratory_id', $this->laboratory_id),
                fn ($q) => $q->where('pharmacy_id', $this->pharmacy_id))
            ->get();

        return $users->isNotEmpty() ? $users : collect([$this->user])->filter();
    }

    /** Offer statuses in the current language, as the pharmacy reads them. */
    public function getStatusLabelAttribute(): string
    {
        $labels = app()->getLocale() === 'ar'
            ? ['pending' => 'بانتظار رد المريض', 'accepted' => 'مقبول', 'rejected' => 'لم يتم اختياره', 'withdrawn' => 'مسحوب', 'cancelled' => 'ملغي', 'expired' => 'منتهي']
            : ['pending' => 'Awaiting patient', 'accepted' => 'Accepted', 'rejected' => 'Not chosen', 'withdrawn' => 'Withdrawn', 'cancelled' => 'Cancelled', 'expired' => 'Expired'];

        return $labels[$this->status] ?? ucfirst((string) $this->status);
    }

    // Scope for medicine offers
    public function scopeMedicineOffers($query)
    {
        return $query->where('request_type', 'medicine');
    }

    // Scope for test offers
    public function scopeTestOffers($query)
    {
        return $query->where('request_type', 'test');
    }

    // Status helpers
    public function isPending()
    {
        return $this->status == 'pending';
    }

    public function isAccepted()
    {
        return $this->status == 'accepted';
    }

    public function isRejected()
    {
        return $this->status == 'rejected';
    }

    // Type helpers
    public function isMedicineOffer()
    {
        return $this->request_type == 'medicine';
    }

    public function isTestOffer()
    {
        return $this->request_type == 'test';
    }

    // Get request type label
    public function getTypeLabelAttribute()
    {
        return $this->request_type == 'test' ? 'Medical Test' : 'Medicine';
    }

    // Get status badge class
    public function getStatusBadgeClassAttribute()
    {
        return match($this->status) {
            'pending' => 'badge bg-warning',
            'accepted' => 'badge bg-success',
            'rejected' => 'badge bg-danger',
            default => 'badge bg-secondary',
        };
    }

    // Get type badge class
    public function getTypeBadgeClassAttribute()
    {
        return $this->request_type == 'test'
            ? 'badge bg-info'
            : 'badge bg-primary';
    }

    // Get appropriate provider ID based on type
    public function getProviderId()
    {
        return $this->request_type == 'test'
            ? $this->laboratory_id
            : $this->pharmacy_id;
    }

    // Set appropriate provider based on type
    public function setProviderId($id)
    {
        if ($this->request_type == 'test') {
            $this->laboratory_id = $id;
        } else {
            $this->pharmacy_id = $id;
        }
    }

    // Attachments relationship (polymorphic)
    public function attachments()
    {
        return $this->morphMany(Attachment::class, 'attachable');
    }

    /**
     * Accepted lab / radiology results for a patient, with their result files —
     * the same data shown to the patient at client/test-results. Shared by the
     * clinic screens (examine + patient profile).
     */
    public static function labResultsForClient(int $clientId)
    {
        return static::query()
            ->where('status', 'accepted')
            ->whereIn('request_type', ['test', 'radiology'])
            ->whereHas('request', fn ($q) => $q->where('client_id', $clientId))
            ->with(['laboratory', 'attachments', 'testLines.medicalTest', 'request'])
            ->latest()
            ->get();
    }
}
