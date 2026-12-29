<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Order extends Model
{
    use HasFactory;

    protected $fillable = [
        'client_request_id',
        'pharmacy_id',
        'laboratory_id', // إضافة لحفظ المعمل للفحوصات الطبية

        'user_id',
        'offer_id',
        'status', // preparing, delivering, delivered, cancelled
        'cancelled_by', // client, pharmacy
        'cancel_reason',
        'delivery_user_id',
        'delivery_assigned_at',
        'cash_collected_at',
        'cash_settled_at',
        'ready_at',
        'delivery_problem',
        'delivery_reminded_at',
        'cash_reminded_at',
        'payment_method',
        'payed',
        'total_price',
    ];

    protected $casts = [
        'payed' => 'boolean',
        'delivery_assigned_at' => 'datetime',
        'cash_collected_at' => 'datetime',
        'cash_settled_at' => 'datetime',
        'ready_at' => 'datetime',
        'total_price' => 'decimal:2',
    ];

    protected static function booted(): void
    {
        static::updated(function (self $order) {
            // When an order becomes paid, award points equal to total_price (integer points)
            if ($order->isDirty('payed') && (bool)$order->payed === true) {
                $clientId = (int) ($order->request?->client_id ?? 0);
                $points = (int) round((float) $order->total_price);
                if ($clientId > 0 && $points > 0) {
                    \App\Models\BonusPoint::awardUnique(
                        clientId: $clientId,
                        sourceType: 'order',
                        sourceId: (int) $order->id,
                        points: $points
                    );
                }
            }
        });
    }

    public function request()
    {
        return $this->belongsTo(ClientRequest::class, 'client_request_id');
    }

    public function pharmacy()
    {
        return $this->belongsTo(Pharmacy::class);
    }

    public function laboratory()
    {
        return $this->belongsTo(Laboratory::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function offer()
    {
        return $this->belongsTo(Offer::class);
    }

    /** The delivery person who took this order, if any. */
    public function deliveryUser()
    {
        return $this->belongsTo(User::class, 'delivery_user_id');
    }

    /** Orders a delivery person can still take: unassigned, being prepared, with somewhere to go. */
    public function scopeAwaitingDelivery($query)
    {
        return $query->whereNotNull('pharmacy_id')
            ->where('status', 'preparing')
            ->whereNull('delivery_user_id')
            ->whereHas('request', fn ($q) => $q->whereNotNull('client_address_id'));
    }

    /** Orders of pharmacies in this delivery person's city; those with no area set are everyone's. */
    public function scopeInCourierCity($query, User $courier)
    {
        return $query->when($courier->city_id, fn ($q, $cityId) => $q->whereHas('pharmacy', fn ($p) => $p
            ->whereNull('area_id')->orWhereHas('area', fn ($a) => $a->where('city_id', $cityId))));
    }

    /** What a delivery person still has to finish: orders to deliver or cash to hand over. */
    public function scopeOpenForCourier($query, User $courier)
    {
        return $query->where('delivery_user_id', $courier->id)->where(fn ($q) => $q
            ->whereIn('status', ['preparing', 'delivering'])
            ->orWhere(fn ($cash) => $cash->whereNotNull('cash_collected_at')->whereNull('cash_settled_at')));
    }

    /**
     * Lab orders follow the offer's vendor_status and are not cancelled here. Only
     * the pharmacy can cancel a paid order: it has the money to give back.
     */
    public function cancellableBy(string $by): bool
    {
        return $this->pharmacy_id !== null && ($by === 'pharmacy' || ! $this->payed)
            && in_array($this->status, $by === 'pharmacy' ? ['preparing', 'delivering'] : ['preparing'], true);
    }

    /** The delivery person holds this order's cash until the pharmacy confirms it. */
    public function cashIsOutstanding(): bool
    {
        return $this->cash_collected_at !== null && $this->cash_settled_at === null;
    }

    /** A mis-tap, or a refund: possible unless a delivery person took the cash. */
    public function canBeUnpaid(): bool
    {
        return $this->pharmacy_id !== null && $this->payed && $this->cash_collected_at === null;
    }

    /** @return array<string, string> status => label in the current language */
    public static function statusLabels(): array
    {
        return app()->getLocale() === 'ar'
            ? ['preparing' => 'قيد التحضير', 'delivering' => 'قيد التوصيل', 'delivered' => 'تم التوصيل', 'cancelled' => 'ملغي']
            : ['preparing' => 'Preparing', 'delivering' => 'Delivering', 'delivered' => 'Delivered', 'cancelled' => 'Cancelled'];
    }

    public function getStatusLabelAttribute(): string
    {
        return self::statusLabels()[$this->status] ?? ucfirst((string) $this->status);
    }

    public function getStatusClassAttribute(): string
    {
        return [
            'preparing' => 'bg-yellow-100 text-yellow-800',
            'delivering' => 'bg-blue-100 text-blue-800',
            'delivered' => 'bg-green-100 text-green-800',
            'cancelled' => 'bg-red-100 text-red-800',
        ][$this->status] ?? 'bg-gray-100 text-gray-800';
    }

    public function lines()
    {
        return $this->hasMany(OrderLine::class);
    }
}



















