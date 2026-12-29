<?php

namespace App\Http\Controllers;

use App\Models\Offer;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class PharmacyOfferController extends Controller
{
	public function index(Request $request)
	{
		$pharmacyId = Auth::user()->pharmacy_id;
		if (!$pharmacyId) {
			return redirect()->route('admin.dashboard')->with('error', __('You are not associated with any pharmacy.'));
		}
		$offers = Offer::where('pharmacy_id', $pharmacyId)
			->where('request_type', 'medicine')
			->with(['request.client', 'lines.medicine'])
			->latest()
			->paginate(15);
		return view('pharmacies.offers.index', compact('offers'));
	}

	/** Take back an offer the patient has not answered, to fix a price or because stock ran out. */
	public function withdraw(Offer $offer)
	{
		$pharmacyId = Auth::user()->pharmacy_id;
		abort_unless($pharmacyId && (int) $offer->pharmacy_id === (int) $pharmacyId, 403);

		// Conditional update: the patient may be accepting it at this very moment.
		$withdrawn = Offer::whereKey($offer->id)->where('status', 'pending')->update(['status' => 'withdrawn']);
		$ar = app()->getLocale() === 'ar';

		return redirect()->route('pharmacies.offers.index')->with($withdrawn
			? ['success' => $ar ? 'تم سحب العرض. يمكنك إرسال عرض جديد على نفس الطلب.' : 'Offer withdrawn. You can send a new one on the same request.']
			: ['error' => $ar ? 'لا يمكن سحب هذا العرض بعد أن رد عليه المريض.' : 'The patient has already answered this offer.']);
	}

	public function accepted(Request $request)
	{
		$pharmacyId = Auth::user()->pharmacy_id;
		if (!$pharmacyId) {
			return redirect()->route('admin.dashboard')->with('error', __('You are not associated with any pharmacy.'));
		}
		$offers = Offer::where('pharmacy_id', $pharmacyId)
			->where('request_type', 'medicine')
			->where('status', 'accepted')
			->with(['request.client', 'lines.medicine'])
			->latest()
			->paginate(15);
		return view('pharmacies.offers.accepted', compact('offers'));
	}
}


