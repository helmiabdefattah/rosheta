@extends('admin.layouts.admin')

@php
    $l = app()->getLocale() === 'ar';
    $address = $order->request?->address;
    $rows = [
        [$l ? 'الحالة' : 'Status', $order->status_label],
        [$l ? 'العميل' : 'Client', $order->request?->client?->name],
        [$l ? 'هاتف العميل' : 'Client phone', $order->request?->client?->phone_number],
        [$l ? 'العنوان' : 'Address', collect([$address?->address, $address?->area?->name, $address?->city?->name])->filter()->implode('، ')],
        [$l ? 'الصيدلية / المعمل' : 'Pharmacy / Lab', $order->pharmacy->name ?? $order->laboratory->name ?? null],
        [$l ? 'التاريخ' : 'Date', $order->created_at?->format('Y-m-d H:i')],
        [$l ? 'جاهز للاستلام منذ' : 'Ready since', $order->ready_at?->format('Y-m-d H:i')],
        [$l ? 'المندوب' : 'Delivery person', $order->deliveryUser ? trim($order->deliveryUser->name.' '.$order->deliveryUser->phone_number) : null],
        [$l ? 'مشكلة التوصيل' : 'Delivery problem', $order->delivery_problem],
        [$l ? 'الدفع' : 'Payment', $order->payed ? ($l ? 'مدفوع' : 'Paid') : ($l ? 'غير مدفوع' : 'Not paid')],
        [$l ? 'استلم المندوب المبلغ' : 'Cash collected', $order->cash_collected_at?->format('Y-m-d H:i')],
        [$l ? 'استلمت الصيدلية المبلغ' : 'Cash handed to pharmacy', $order->cashIsOutstanding() ? ($l ? 'لم يُسلَّم بعد' : 'Not yet') : $order->cash_settled_at?->format('Y-m-d H:i')],
        [$l ? 'سبب الإلغاء' : 'Cancelled', $order->status === 'cancelled' ? trim(($order->cancelled_by === 'pharmacy' ? ($l ? 'الصيدلية' : 'by the pharmacy') : ($l ? 'المريض' : 'by the patient')).': '.$order->cancel_reason, ': ') : null],
    ];
@endphp

@section('title', ($l ? 'طلب' : 'Order').' #'.$order->id)
@section('page-title', ($l ? 'طلب' : 'Order').' #'.$order->id)

@section('content')
<div class="grid gap-6 lg:grid-cols-2">
    <dl class="bg-white rounded-2xl shadow-sm border border-slate-100 p-6 divide-y divide-slate-100 text-sm">
        @foreach($rows as [$label, $value])
            @if(filled($value))
                <div class="flex justify-between gap-4 py-2.5"><dt class="text-slate-500 shrink-0">{{ $label }}</dt><dd class="text-slate-900 font-medium text-end"><bdi>{{ $value }}</bdi></dd></div>
            @endif
        @endforeach
    </dl>
    <div class="bg-white rounded-2xl shadow-sm border border-slate-100 p-6 text-sm">
        <h3 class="font-bold text-slate-900 mb-3">{{ $l ? 'المحتويات' : 'Items' }}</h3>
        <ul class="divide-y divide-slate-100">
            @foreach($order->lines as $line)
                <li class="flex justify-between gap-4 py-2.5"><bdi>{{ $line->medicine->name ?? $line->medicalTest?->test_name_ar ?? $line->medicalTest?->test_name_en ?? '—' }}</bdi><span class="shrink-0">{{ $line->quantity }} × {{ number_format((float) $line->price, 2) }}</span></li>
            @endforeach
            @if((float) $order->offer?->visit_price > 0)
                <li class="flex justify-between py-2.5"><span>{{ $l ? 'التوصيل / الزيارة' : 'Delivery / visit' }}</span><span>{{ number_format((float) $order->offer->visit_price, 2) }}</span></li>
            @endif
            <li class="flex justify-between py-2.5 font-bold"><span>{{ $l ? 'الإجمالي' : 'Total' }}</span><span>{{ number_format((float) $order->total_price, 2) }} {{ $l ? 'ج.م' : 'EGP' }}</span></li>
        </ul>
    </div>
</div>
<a href="{{ route('admin.orders.index') }}" class="inline-block mt-6 px-4 py-2 bg-slate-100 text-slate-700 rounded-lg text-sm">{{ $l ? 'رجوع' : 'Back' }}</a>
@endsection
