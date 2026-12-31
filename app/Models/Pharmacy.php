<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Pharmacy extends Model
{
    use HasFactory;

    protected static function booted(): void
    {
        static::saved(function (Pharmacy $pharmacy) {
            // Not on every save: that would switch staff the admin turned off back on.
            if ($pharmacy->wasRecentlyCreated || $pharmacy->wasChanged(['is_active', 'user_id'])) {
                $pharmacy->syncLinkedUsersActiveState();
            }
        });
        // Its staff must not stay signed in as accounts with no pharmacy.
        static::deleting(fn (Pharmacy $pharmacy) => User::where('pharmacy_id', $pharmacy->id)->update(['is_active' => false]));
    }

    /**
     * Keep pharmacy owner login (users.is_active) aligned with pharmacy visibility flag.
     */
    public function syncLinkedUsersActiveState(): void
    {
        $active = (bool) $this->is_active;
        $ids = collect([$this->user_id])
            ->merge(User::where('pharmacy_id', $this->id)->pluck('id'))
            ->filter()
            ->unique()
            ->values();

        if ($ids->isEmpty()) {
            return;
        }

        User::whereIn('id', $ids)->update(['is_active' => $active]);
    }

    protected $fillable = [
        'user_id',
        'area_id',
        'name',
        'phone',
        'email',
        'address',
        'location',
        'lat',
        'lng',
        'license_number',
        'pharmacist_name',
        'pharmacist_license',
        'opening_time',
        'closing_time',
        'is_active',
        'paused_at', // the pharmacy asked for no new-request notifications
        'notes',
    ];

    protected $casts = [
        'lat' => 'decimal:8',
        'lng' => 'decimal:8',
        'is_active' => 'boolean',
        'paused_at' => 'datetime',
    ];

    /**
     * Get the user that owns the pharmacy.
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** Everyone who may sign in for the pharmacy, the owner included. */
    public function users(): HasMany
    {
        return $this->hasMany(User::class);
    }

    /**
     * Get the area that the pharmacy belongs to.
     */
    public function area(): BelongsTo
    {
        return $this->belongsTo(Area::class);
    }

	public function reviews()
	{
		return $this->morphMany(Review::class, 'reviewable');
	}

	public function quotes()
	{
		return $this->morphMany(Quote::class, 'model');
	}
}
