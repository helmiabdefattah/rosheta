<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ClientRequest;
use App\Models\Offer;
use App\Models\Setting;
use Illuminate\Http\Request;

/** What patients and pharmacies see of each other before an offer is accepted. */
class OfferSettingsController extends Controller
{
    public function edit()
    {
        return view('admin.offer-settings.edit', [
            'hidePharmacy' => Setting::getBool(Offer::HIDE_PHARMACY_SETTING),
            'hidePatient' => Setting::getBool(ClientRequest::HIDE_PATIENT_SETTING),
        ]);
    }

    public function update(Request $request)
    {
        $request->validate(['hide_pharmacy' => 'nullable|boolean', 'hide_patient' => 'nullable|boolean']);
        Setting::put(Offer::HIDE_PHARMACY_SETTING, $request->boolean('hide_pharmacy') ? '1' : '0');
        Setting::put(ClientRequest::HIDE_PATIENT_SETTING, $request->boolean('hide_patient') ? '1' : '0');

        return redirect()->route('admin.offer-settings.edit')
            ->with('success', app()->getLocale() === 'ar' ? 'تم حفظ إعدادات العروض' : 'Offer settings saved');
    }
}
