<?php

namespace App\Http\Controllers;

use App\Models\Offer;
use App\Models\Order;
use App\Models\OrderLine;
use App\Models\Pharmacy;
use App\Models\Review;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

/** Sales, answered offers, best sellers and patient ratings for a period, with a CSV of the orders. */
class PharmacyReportController extends Controller
{
    public function index(Request $request)
    {
        $pharmacy = Pharmacy::find(Auth::user()->pharmacy_id);
        abort_unless($pharmacy, 403);
        $request->validate(['from' => 'nullable|date', 'to' => 'nullable|date|after_or_equal:from']);

        $to = Carbon::parse($request->input('to') ?: 'today')->endOfDay();
        $from = Carbon::parse($request->input('from') ?: $to->copy()->subDays(29))->startOfDay();
        $orders = fn () => Order::where('pharmacy_id', $pharmacy->id)->whereBetween('created_at', [$from, $to]);

        if ($request->boolean('export')) {
            return $this->csv($orders(), $from, $to);
        }

        $delivered = $orders()->where('status', 'delivered');
        $offers = Offer::where('pharmacy_id', $pharmacy->id)->whereBetween('created_at', [$from, $to])
            ->selectRaw("count(*) as sent, coalesce(sum(status in ('accepted', 'cancelled')), 0) as won")->first();
        $reviews = Review::where('reviewable_type', Pharmacy::class)->where('reviewable_id', $pharmacy->id);

        return view('pharmacies.reports.index', [
            'from' => $from,
            'to' => $to,
            'sales' => (float) (clone $delivered)->sum('total_price'),
            'deliveredCount' => (clone $delivered)->count(),
            'cancelledCount' => $orders()->where('status', 'cancelled')->count(),
            'offersSent' => (int) $offers->sent,
            'offersWon' => (int) $offers->won,
            'topMedicines' => OrderLine::whereIn('order_id', (clone $delivered)->select('id'))->whereNotNull('medicine_id')
                ->with('medicine')->groupBy('medicine_id')
                ->select('medicine_id', DB::raw('count(distinct order_id) as orders'), DB::raw('sum(price * quantity) as sales'))
                ->orderByDesc('sales')->limit(10)->get(),
            'rating' => (clone $reviews)->avg('rating'),
            'ratingCount' => (clone $reviews)->count(),
            'reviews' => $reviews->with('client')->latest()->limit(10)->get(),
        ]);
    }

    private function csv($orders, Carbon $from, Carbon $to)
    {
        $ar = app()->getLocale() === 'ar';

        return response()->streamDownload(function () use ($orders, $ar) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\u{FEFF}"); // Excel needs it to read Arabic
            fputcsv($out, $ar
                ? ['رقم الطلب', 'التاريخ', 'العميل', 'الحالة', 'الإجمالي', 'التوصيل', 'مدفوع', 'المندوب']
                : ['Order', 'Date', 'Patient', 'Status', 'Total', 'Delivery fee', 'Paid', 'Delivery person'], escape: '');
            foreach ($orders->with(['request.client', 'offer', 'deliveryUser'])->lazyById(500) as $order) {
                fputcsv($out, [
                    $order->id, $order->created_at->format('Y-m-d H:i'), $this->cell($order->request?->client?->name),
                    $order->status_label, $order->total_price, $order->offer?->visit_price ?? 0,
                    $order->payed ? ($ar ? 'نعم' : 'Yes') : ($ar ? 'لا' : 'No'), $this->cell($order->deliveryUser?->name),
                ], escape: '');
            }
            fclose($out);
        }, "orders-{$from->toDateString()}-{$to->toDateString()}.csv", ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    /** A name starting with = + - @ would run as a formula in Excel. */
    private function cell(?string $text): string
    {
        return preg_match('/^[=+\-@\t\r]/', (string) $text) ? "'".$text : (string) $text;
    }
}
