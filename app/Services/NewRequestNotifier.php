<?php

namespace App\Services;

use App\Models\ClientRequest;
use App\Models\Pharmacy;
use App\Models\User;
use App\Notifications\NewClientRequestNotification;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Notification;

/**
 * Tells pharmacies about an open medicine request — shared by the website, the
 * app API and re-opened requests. A request sent to one pharmacy reaches only
 * that pharmacy. Otherwise pharmacies in the patient's city are told (and those
 * with no area set); when the city has none, every active pharmacy is.
 * The requests page always lists every open request, near or far.
 */
class NewRequestNotifier
{
    public static function pharmacies(ClientRequest $request, ?int $exceptPharmacyId = null): void
    {
        try {
            $staff = User::where('is_active', true)
                ->whereHas('pharmacy', fn ($q) => $q->where('is_active', true))
                ->when($exceptPharmacyId, fn ($q) => $q->where('pharmacy_id', '!=', $exceptPharmacyId))
                ->with('pharmacy.area')
                ->get();

            if ($request->model_type === Pharmacy::class && $request->model_id) {
                $staff = $staff->where('pharmacy_id', $request->model_id);
            } else {
                // A paused pharmacy hears only about requests sent to it by name.
                $staff = $staff->whereNull('pharmacy.paused_at');
                if ($cityId = $request->address?->city_id ?? $request->address?->area?->city_id) {
                    if ($staff->contains(fn ($u) => (int) $u->pharmacy->area?->city_id === (int) $cityId)) {
                        $staff = $staff->filter(fn ($u) => ! $u->pharmacy->area
                            || (int) $u->pharmacy->area->city_id === (int) $cityId);
                    }
                }
            }

            Notification::send($staff, new NewClientRequestNotification($request));
        } catch (\Throwable $e) {
            Log::error('Failed to notify pharmacies of a request', ['request_id' => $request->id, 'error' => $e->getMessage()]);
        }
    }
}
