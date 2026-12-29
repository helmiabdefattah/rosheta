<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Setting;
use App\Support\ServiceAvailability;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** Which kinds of provider are active, coming soon or hidden for patients. */
class ServiceSettingsController extends Controller
{
    public function edit()
    {
        return view('admin.service-settings.edit');
    }

    public function update(Request $request)
    {
        $rules = [];
        foreach (array_keys(ServiceAvailability::SERVICES) as $service) {
            $rules["services.$service"] = ['required', Rule::in(ServiceAvailability::STATUSES)];
        }
        foreach ($request->validate($rules)['services'] as $service => $status) {
            Setting::put(ServiceAvailability::settingKey($service), $status);
        }

        return redirect()->route('admin.service-settings.edit')
            ->with('success', app()->getLocale() === 'ar' ? 'تم حفظ حالة الخدمات' : 'Service settings saved');
    }
}
