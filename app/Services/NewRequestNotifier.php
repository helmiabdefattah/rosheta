<?php

namespace App\Services;

use App\Models\ClientRequest;
use App\Models\Laboratory;
use App\Models\Pharmacy;
use App\Models\User;
use App\Notifications\ClientRequestChangedNotification;
use App\Notifications\NewClientRequestNotification;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Notification as Notifications;

/**
 * Tells pharmacies and labs about an open request, new or edited — shared by the
 * website, the app API and re-opened requests. A request sent to one pharmacy reaches only
 * that pharmacy. Otherwise pharmacies in the patient's city are told (and those
 * with no area set); when the city has none, every active pharmacy is.
 * The requests page always lists every open request, near or far.
 */
class NewRequestNotifier
{
    public static function pharmacies(ClientRequest $request, ?int $exceptPharmacyId = null): void
    {
        self::send($request, fn () => self::pharmacyStaff($request)->where('pharmacy_id', '!=', $exceptPharmacyId),
            new NewClientRequestNotification($request));
    }

    public static function labs(ClientRequest $request): void
    {
        self::send($request, fn () => self::labStaff($request), new NewClientRequestNotification($request));
    }

    /**
     * The patient edited an open request. Everyone who was told about it, and can still
     * offer, is sent back to it; providers with a waiting offer are told about their offer.
     */
    public static function edited(ClientRequest $request): void
    {
        $offers = $request->offers()->whereIn('status', ['pending', 'accepted', 'cancelled'])->get();
        foreach ($offers->where('status', 'pending') as $offer) {
            self::send($request, fn () => $offer->providerUsers(), new ClientRequestChangedNotification($offer));
        }

        // Saving again and again must not ring every pharmacy's phone each time.
        if (! Cache::add("request-edited:{$request->id}", true, now()->addMinutes(5))) {
            return;
        }
        [$staff, $column] = $request->type === 'medicine'
            ? [fn () => self::pharmacyStaff($request), 'pharmacy_id']
            : [fn () => self::labStaff($request), 'laboratory_id'];
        self::send($request, fn () => $staff()->whereNotIn($column, $offers->pluck($column)->filter()->all()),
            new ClientRequestChangedNotification($request));
    }

    /** A failed notification never undoes what the patient saved. */
    private static function send(ClientRequest $request, \Closure $staff, Notification $notification): void
    {
        try {
            Notifications::send($staff(), $notification);
        } catch (\Throwable $e) {
            Log::error('Failed to notify providers of a request', ['request_id' => $request->id, 'error' => $e->getMessage()]);
        }
    }

    private static function pharmacyStaff(ClientRequest $request): Collection
    {
        $staff = User::where('is_active', true)
            ->whereHas('pharmacy', fn ($q) => $q->where('is_active', true))
            ->with('pharmacy.area')
            ->get();

        if ($request->model_type === Pharmacy::class && $request->model_id) {
            return $staff->where('pharmacy_id', $request->model_id);
        }

        // A paused pharmacy hears only about requests sent to it by name.
        $staff = $staff->whereNull('pharmacy.paused_at');
        if ($cityId = $request->address?->city_id ?? $request->address?->area?->city_id) {
            if ($staff->contains(fn ($u) => (int) $u->pharmacy->area?->city_id === (int) $cityId)) {
                $staff = $staff->filter(fn ($u) => ! $u->pharmacy->area
                    || (int) $u->pharmacy->area->city_id === (int) $cityId);
            }
        }

        return $staff;
    }

    /** The lab the request was sent to, or every active lab that does this kind of test. */
    private static function labStaff(ClientRequest $request): Collection
    {
        return User::where('is_active', true)
            ->whereHas('laboratory', fn ($q) => $q->where('is_active', true)
                ->when($request->model_type === Laboratory::class && $request->model_id,
                    fn ($lab) => $lab->whereKey($request->model_id),
                    fn ($lab) => $lab->whereIn('type', ['both', $request->type])))
            ->get();
    }
}
