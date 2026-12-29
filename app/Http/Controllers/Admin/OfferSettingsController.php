<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Offer;
use App\Models\Setting;
use Illuminate\Http\Request;

/** Whether patients see which pharmacy made an offer before accepting it. */
class OfferSettingsController extends Controller
{
    public function edit()
    {
        return view('admin.offer-settings.edit', ['hidePharmacy' => Setting::getBool(Offer::HIDE_PHARMACY_SETTING)]);
    }

    public function update(Request $request)
    {
        $request->validate(['hide_pharmacy' => 'nullable|boolean']);
        Setting::put(Offer::HIDE_PHARMACY_SETTING, $request->boolean('hide_pharmacy') ? '1' : '0');

        return redirect()->route('admin.offer-settings.edit')
            ->with('success', app()->getLocale() === 'ar' ? 'تم حفظ إعدادات العروض' : 'Offer settings saved');
    }
}
