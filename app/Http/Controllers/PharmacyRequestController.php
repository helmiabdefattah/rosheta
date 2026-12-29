<?php

namespace App\Http\Controllers;

use App\Models\ClientRequest;
use App\Models\Pharmacy;
use App\Models\Setting;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class PharmacyRequestController extends Controller
{
	public function index(Request $request)
	{
		$user = Auth::user();
		$pharmacy = Pharmacy::find($user->pharmacy_id);
		if (!$pharmacy) {
			return redirect()->route('admin.dashboard')->with('error', __('You are not associated with any pharmacy.'));
		}
		$q = ClientRequest::openToPharmacy($pharmacy->id)
			->with(['client', 'address.area.city.governorate', 'lines.medicine'])
			// Requests sent to this pharmacy only come first.
			->orderByRaw('model_id IS NULL')
			->orderByDesc('created_at');

		// Always show pending requests only for pharmacy view
		if ($request->filled('search')) {
			$term = $request->string('search');
			$q->where(function ($qb) use ($term) {
				$qb->where('id', 'like', "%{$term}%");
				if (Setting::getBool(ClientRequest::HIDE_PATIENT_SETTING)) {
					return; // searching by phone would give it away
				}
				$qb->orWhereHas('client', function ($qq) use ($term) {
						$qq->where('name', 'like', "%{$term}%")
						   ->orWhere('phone_number', 'like', "%{$term}%");
					});
			});
		}

		$requests = $q->paginate(15)->withQueryString();
		$requests->each(fn ($r) => $r->maskForPharmacy());
		return view('pharmacies.requests.index', compact('requests', 'pharmacy'));
	}
}


