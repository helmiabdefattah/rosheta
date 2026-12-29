<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\User;
use App\Services\OrderWorkflow;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/**
 * The delivery person's pages. The patient's name, phone and street are shown
 * only for orders they are carrying now — not while an order is still open to
 * everyone, and not after it is delivered.
 */
class DeliveryController extends Controller
{
    public function index(Request $request)
    {
        $courier = $this->courier();
        $mine = fn () => Order::where('delivery_user_id', $courier->id);
        $tabs = [
            'available' => Order::awaitingDelivery()->inCourierCity($courier)->oldest(),
            'mine' => $mine()->whereIn('status', ['preparing', 'delivering'])->oldest('delivery_assigned_at'),
            'cash' => $mine()->whereNotNull('cash_collected_at')->whereNull('cash_settled_at')->oldest('cash_collected_at'),
            'history' => $mine()->whereIn('status', ['delivered', 'cancelled'])->latest('updated_at'),
        ];
        $counts = collect($tabs)->except('history')->map(fn ($query) => (clone $query)->count());

        $tab = $request->query('tab');
        if (! isset($tabs[$tab])) {
            $tab = $counts['mine'] ? 'mine' : 'available';
        }

        return view('delivery.orders', [
            'orders' => $tabs[$tab]->with([
                'pharmacy.area.city', 'offer', 'lines.medicine', 'request.client', 'request.address.area', 'request.address.city',
            ])->paginate(15)->withQueryString(),
            'tab' => $tab,
            'counts' => $counts,
            'cashTotal' => (float) $tabs['cash']->sum('total_price'),
        ]);
    }

    public function take(Order $order, OrderWorkflow $workflow)
    {
        return $workflow->assignDelivery($order, $this->courier())
            ? $this->done('mine', 'الطلب معك الآن. توجّه إلى الصيدلية لاستلامه.', 'The order is yours. Go to the pharmacy to collect it.')
            : $this->failed('available', 'سبقك مندوب آخر أو لم يعد الطلب متاحًا.', 'Someone else took this order, or it is no longer available.');
    }

    public function release(Order $order, OrderWorkflow $workflow)
    {
        $this->authorizeOrder($order);

        return $workflow->releaseDelivery($order)
            ? $this->done('available', 'تركت الطلب لمندوب آخر.', 'The order is open to other delivery people again.')
            : $this->failed('mine', 'لا يمكن ترك الطلب بعد استلامه من الصيدلية.', 'You cannot leave an order you have already collected.');
    }

    public function updateStatus(Request $request, Order $order, OrderWorkflow $workflow)
    {
        $this->authorizeOrder($order);
        $status = $request->validate(['status' => 'required|in:delivering,delivered'])['status'];

        if (! $workflow->advance($order, $status, $this->courier())) {
            return $this->failed('mine', 'تغيّرت حالة الطلب. راجع القائمة.', 'The order has changed. Check the list.');
        }

        return match (true) {
            $status === 'delivering' => $this->done('mine', 'تم استلام الطلب من الصيدلية. وصّله إلى المريض.', 'Collected from the pharmacy. Take it to the patient.'),
            $order->cashIsOutstanding() => $this->done('cash', 'تم التوصيل. سلّم المبلغ إلى الصيدلية.', 'Delivered. Now hand the cash to the pharmacy.'),
            default => $this->done('mine', 'تم التوصيل.', 'Delivered.'),
        };
    }

    public function problem(Request $request, Order $order, OrderWorkflow $workflow)
    {
        $this->authorizeOrder($order);
        $problem = $request->validate(['problem' => 'required|string|max:500'])['problem'];

        return $workflow->reportProblem($order, $this->courier(), $problem)
            ? $this->done('mine', 'أبلغنا الصيدلية والمريض. حاول مرة أخرى أو أعد الأدوية إلى الصيدلية.', 'The pharmacy and the patient were told. Try again, or take the medicines back to the pharmacy.')
            : $this->failed('mine', 'تغيّرت حالة الطلب. راجع القائمة.', 'The order has changed. Check the list.');
    }

    private function courier(): User
    {
        abort_unless(Auth::user()->is_delivery, 403);

        return Auth::user();
    }

    private function authorizeOrder(Order $order): void
    {
        abort_unless((int) $order->delivery_user_id === (int) $this->courier()->id, 403);
    }

    private function done(string $tab, string $ar, string $en, string $key = 'success')
    {
        return redirect()->route('delivery.orders.index', ['tab' => $tab])
            ->with($key, app()->getLocale() === 'ar' ? $ar : $en);
    }

    private function failed(string $tab, string $ar, string $en)
    {
        return $this->done($tab, $ar, $en, 'error');
    }
}
