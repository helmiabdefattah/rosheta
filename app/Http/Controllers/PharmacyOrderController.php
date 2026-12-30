<?php

namespace App\Http\Controllers;

use App\Models\ClientRequest;
use App\Models\Order;
use App\Models\Pharmacy;
use App\Services\OrderWorkflow;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class PharmacyOrderController extends Controller
{
	public function index(Request $request)
	{
		$user = Auth::user();
		$pharmacy = Pharmacy::find($user->pharmacy_id);
		
		if (!$pharmacy) {
			return redirect()->route('admin.dashboard')
				->with('error', app()->getLocale() === 'ar' 
					? 'أنت غير مرتبط بأي صيدلية.' 
					: 'You are not associated with any pharmacy.');
		}

		$query = Order::where('pharmacy_id', $pharmacy->id)
			->with(['request.client', 'request.address.area', 'request.address.city', 'offer', 'lines.medicine', 'deliveryUser'])
			->orderByDesc('created_at');

		// Filter by status if provided
		if ($request->filled('status')) {
			$query->where('status', $request->string('status'));
		}

		// Filter by payment status if provided
		if ($request->filled('paid')) {
			$query->where('payed', $request->boolean('paid'));
		}

		// Search by order ID or client name/phone
		if ($request->filled('search')) {
			$term = $request->string('search');
			$query->where(function ($q) use ($term) {
				$q->where('id', 'like', "%{$term}%")
					->orWhereHas('request.client', function ($qq) use ($term) {
						$qq->where('name', 'like', "%{$term}%");
						if (! ClientRequest::deliveryOnly()) { // finding it by phone would give it away
							$qq->orWhere('phone_number', 'like', "%{$term}%");
						}
					});
			});
		}

		if ($request->boolean('cash')) {
			$query->whereNotNull('cash_collected_at')->whereNull('cash_settled_at');
		}

		$orders = $query->paginate(15)->withQueryString();
		$orders->each(fn ($order) => $order->request?->maskForPharmacy());

		return view('pharmacies.orders.index', compact('orders', 'pharmacy'));
	}

	public function updateStatus(Request $request, Order $order, OrderWorkflow $workflow)
	{
		$this->authorizeOrder($order);
		$status = $request->validate(['status' => 'required|in:delivering,delivered'])['status'];

		return $this->back($workflow->advance($order, $status),
			'تم تحديث حالة الطلب.', 'Order status updated.');
	}

	public function markPaid(Order $order, OrderWorkflow $workflow)
	{
		$this->authorizeOrder($order);

		return $this->back($workflow->markPaid($order),
			'تم تحديد الطلب كمدفوع.', 'Order marked as paid.');
	}

	public function cancel(Request $request, Order $order, OrderWorkflow $workflow)
	{
		$this->authorizeOrder($order);
		$reason = $request->validate(['reason' => 'required|string|max:500'])['reason'];

		return $this->back($workflow->cancel($order, 'pharmacy', $reason),
			'تم إلغاء الطلب وإبلاغ المريض.', 'Order cancelled and the patient was told.');
	}

	public function markUnpaid(Order $order, OrderWorkflow $workflow)
	{
		$this->authorizeOrder($order);

		return $this->back($workflow->markUnpaid($order),
			'تم تحديث حالة الدفع.', 'Payment status updated.');
	}

	public function ready(Order $order, OrderWorkflow $workflow)
	{
		$this->authorizeOrder($order);

		return $this->back($workflow->markReady($order),
			'الطلب جاهز للاستلام.', 'The order is ready to collect.');
	}

	/** A failed delivery came back: offer it to delivery people again. */
	public function takeBack(Order $order, OrderWorkflow $workflow)
	{
		$this->authorizeOrder($order);

		return $this->back($workflow->takeBack($order),
			'عاد الطلب إليك وهو متاح للتوصيل مرة أخرى.', 'The order is back with you and open for delivery again.');
	}

	/** A page to print and put in the bag. */
	public function invoice(Order $order)
	{
		$this->authorizeOrder($order);
		$order->load(['pharmacy.area.city', 'request.client', 'request.address.area', 'request.address.city', 'offer', 'lines.medicine']);
		$order->request?->maskForPharmacy();

		return view('pharmacies.orders.invoice', compact('order'));
	}

	/** The delivery person brought back the patient's cash. */
	public function settleCash(Order $order, OrderWorkflow $workflow)
	{
		$this->authorizeOrder($order);

		return $this->back($workflow->settleCash($order),
			'تم تأكيد استلام المبلغ من المندوب.', 'Cash from the delivery person confirmed.');
	}

	/** The delivery person never came: let another one take the order. */
	public function releaseDelivery(Order $order, OrderWorkflow $workflow)
	{
		$this->authorizeOrder($order);

		return $this->back($workflow->releaseDelivery($order),
			'تمت إعادة الطلب إلى قائمة المندوبين.', 'The order is open to other delivery people again.');
	}

	private function authorizeOrder(Order $order): void
	{
		$pharmacyId = Auth::user()->pharmacy_id;
		abort_unless($pharmacyId && (int) $order->pharmacy_id === (int) $pharmacyId, 403);
	}

	private function back(bool $done, string $ar, string $en)
	{
		$isAr = app()->getLocale() === 'ar';

		return back(fallback: route('pharmacies.orders.index'))->with($done
			? ['success' => $isAr ? $ar : $en]
			: ['error' => $isAr ? 'تغيّرت حالة الطلب ولم يعد هذا الإجراء ممكنًا.' : 'The order has changed, so this is no longer possible.']);
	}
}
