<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Order;
use Illuminate\Http\Request;

class OrderController extends Controller
{
    public function index(Request $request)
    {
        $query = Order::with(['request.client', 'pharmacy', 'laboratory', 'deliveryUser'])
            ->orderByDesc('id');

        if ($request->filled('search')) {
            $term = '%' . $request->string('search') . '%';
            $query->where(function ($q) use ($term) {
                $q->where('id', 'like', $term)
                    ->orWhere('status', 'like', $term)
                    ->orWhere('client_request_id', 'like', $term)
                    ->orWhereHas('request.client', function ($q) use ($term) {
                        $q->where('name', 'like', $term);
                    })
                    ->orWhereHas('pharmacy', function ($q) use ($term) {
                        $q->where('name', 'like', $term);
                    })
                    ->orWhereHas('laboratory', function ($q) use ($term) {
                        $q->where('name', 'like', $term);
                    });
            });
        }

        // Cash delivery people still hold.
        if ($request->boolean('cash')) {
            $query->whereNotNull('cash_collected_at')->whereNull('cash_settled_at');
        }

        $orders = $query->paginate(15)->withQueryString();

        return view('admin.orders.index', compact('orders'));
    }

    public function show(Order $order)
    {
        $order->load(['request.client', 'request.address.area', 'request.address.city', 'pharmacy', 'laboratory', 'offer', 'deliveryUser', 'lines.medicine', 'lines.medicalTest']);
        return view('admin.orders.show', compact('order'));
    }

    public function destroy(Order $order)
    {
        if ($order->pharmacy_id && (in_array($order->status, ['preparing', 'delivering'], true) || $order->cashIsOutstanding())) {
            return redirect()->route('admin.orders.index')->with('error', app()->getLocale() === 'ar'
                ? 'لا يمكن حذف طلب لم يكتمل أو لم يُسدَّد مبلغه للصيدلية.'
                : 'This order is not finished, or its cash is still with the delivery person.');
        }

        $order->delete();

        return redirect()->route('admin.orders.index')
            ->with('success', app()->getLocale() === 'ar' ? 'تم حذف الطلب بنجاح' : 'Order deleted successfully');
    }
}
