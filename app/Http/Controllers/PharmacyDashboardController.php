<?php

namespace App\Http\Controllers;

use App\Models\ClientRequest;
use App\Models\Offer;
use App\Models\Order;
use App\Models\Pharmacy;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class PharmacyDashboardController extends Controller
{
	public function index(Request $request)
	{
		$user = Auth::user();
		$pharmacy = null;
		if ($user && $user->pharmacy_id) {
			$pharmacy = Pharmacy::with('user')->find($user->pharmacy_id);
		}

		if (!$pharmacy) {
			return redirect()->route('admin.dashboard')
				->with(
					'error',
					app()->getLocale() === 'ar'
						? 'أنت غير مرتبط بأي صيدلية.'
						: 'You are not associated with any pharmacy.'
				);
		}

		$orders = fn () => Order::where('pharmacy_id', $pharmacy->id);

		$stats = [
			'pending_requests' => ClientRequest::openToPharmacy($pharmacy->id)->count(),
			'pending_offers' => Offer::where('pharmacy_id', $pharmacy->id)->where('status', 'pending')->count(),
			'active_orders' => $orders()->whereIn('status', ['preparing', 'delivering'])->count(),
			'cash_with_delivery' => (float) $orders()->whereNotNull('cash_collected_at')->whereNull('cash_settled_at')->sum('total_price'),
		];

		$recentRequests = ClientRequest::openToPharmacy($pharmacy->id)
			->with([
				'client',
				'address.area.city.governorate',
				'lines' => function ($q) {
					$q->where('item_type', 'medicine')->with('medicine');
				},
			])
			->orderBy('created_at', 'desc')
			->limit(5)
			->get()
			->each(fn ($r) => $r->maskForPharmacy());

		return view('pharmacies.dashboard', compact('pharmacy', 'stats', 'recentRequests'));
	}

	/** Closed for the night or too busy: stop new-request notifications until switched back on. */
	public function togglePause()
	{
		$pharmacy = Pharmacy::findOrFail(Auth::user()->pharmacy_id ?? 0);
		$pharmacy->update(['paused_at' => $pharmacy->paused_at ? null : now()]);

		return redirect()->route('pharmacies.dashboard');
	}
}


