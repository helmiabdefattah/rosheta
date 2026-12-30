{{--
    What is in an order and how to reach the provider — shown under the
    provider name on both the phone card and the desktop row. Also who delivers
    it, why it was cancelled, and the cancel button.
    Expects: $order (with lines.medicine, pharmacy, laboratory).
--}}
@php
    $isAr = app()->getLocale() === 'ar';
    $provider = $order->laboratory_id ? $order->laboratory : $order->pharmacy;
    $lines = $order->lines ?? collect();
@endphp
@if($provider && $provider->phone)
    <a href="tel:{{ $provider->phone }}" class="inline-flex items-center gap-1 mt-1 text-xs text-primary hover:underline" dir="ltr">
        <i class="bi bi-telephone"></i> {{ $provider->phone }}
    </a>
@endif
@if($lines->isNotEmpty())
    <details class="mt-2 group">
        <summary class="cursor-pointer select-none text-xs font-medium text-gray-600 hover:text-primary list-none">
            <i class="bi bi-list-ul"></i>
            {{ $lines->contains(fn ($line) => $line->hasDirections()) ? ($isAr ? 'الأصناف وطريقة الاستخدام' : 'Items and how to take them') : ($isAr ? 'المحتويات' : 'Items') }} ({{ $lines->count() }})
            <i class="bi bi-chevron-down text-[10px] transition group-open:rotate-180"></i>
        </summary>
        <ul class="mt-2 space-y-1 rounded-lg bg-gray-50 p-2 text-xs text-gray-700">
            @foreach($lines as $line)
                <li class="flex items-start justify-between gap-3">
                    <span class="min-w-0"><bdi>{{ $line->medicine->name ?? ($isAr ? 'تحليل / أشعة' : 'Test / scan') }}</bdi>@include('partials.medicine-directions')</span>
                    <span class="shrink-0 whitespace-nowrap text-gray-500">
                        {{ $line->quantity }} {{ \App\Models\OrderLine::unitLabel($line->unit) }} × {{ number_format((float) $line->price, 2) }}
                    </span>
                </li>
            @endforeach
            @if((float) $order->offer?->visit_price > 0)
                <li class="flex justify-between gap-3 border-t border-gray-200 pt-1">
                    <span>{{ $order->laboratory_id ? ($isAr ? 'الزيارة المنزلية' : 'Home visit') : ($isAr ? 'التوصيل' : 'Delivery') }}</span>
                    <span class="text-gray-500">{{ number_format((float) $order->offer->visit_price, 2) }}</span>
                </li>
            @endif
        </ul>
    </details>
@endif
@if($order->deliveryUser && in_array($order->status, ['preparing', 'delivering'], true))
    <div class="mt-2 rounded-lg bg-blue-50 p-2 text-xs text-blue-900">
        <i class="bi bi-truck"></i> {{ $isAr ? 'المندوب:' : 'Delivery person:' }} <bdi>{{ $order->deliveryUser->name }}</bdi>
        @if($order->deliveryUser->phone_number)
            · <a href="tel:{{ $order->deliveryUser->phone_number }}" class="font-semibold underline" dir="ltr">{{ $order->deliveryUser->phone_number }}</a>
        @endif
    </div>
@endif
@if($order->delivery_problem && $order->status === 'delivering')
    <div class="mt-2 rounded-lg bg-amber-50 p-2 text-xs text-amber-900">{{ $isAr ? 'تعذّر التسليم' : 'Could not be handed over' }}: <bdi>{{ $order->delivery_problem }}</bdi>. {{ $isAr ? 'اتصل بالمندوب أو الصيدلية.' : 'Call the delivery person or the pharmacy.' }}</div>
@endif
@if($order->status === 'cancelled')
    <div class="mt-2 rounded-lg bg-red-50 p-2 text-xs text-red-800">
        {{ $order->cancelled_by === 'pharmacy' ? ($isAr ? 'ألغته الصيدلية.' : 'Cancelled by the pharmacy.') : ($isAr ? 'ألغيته أنت.' : 'You cancelled it.') }}
        @if($order->cancel_reason) <bdi>{{ $order->cancel_reason }}</bdi> @endif
        @if($order->payed) <strong class="block">{{ $isAr ? 'دفعت ثمن هذا الطلب. اتصل بالصيدلية لاسترداد المبلغ.' : 'You paid for this order. Call the pharmacy to get your money back.' }}</strong> @endif
        @if($order->cancelled_by === 'pharmacy' && $order->request?->status === 'pending')
            <a href="{{ route('client.requests.pharmacy-lab.show', $order->client_request_id) }}" class="block font-semibold underline mt-1">{{ $isAr ? 'طلبك مفتوح لعروض الصيدليات الأخرى' : 'Your request is open to other pharmacies' }}</a>
        @endif
    </div>
@endif
@if($order->cancellableBy('client'))
    <form method="POST" action="{{ route('client.orders.cancel', $order) }}" class="mt-2" onsubmit="return confirm(@js($isAr ? 'إلغاء هذا الطلب؟' : 'Cancel this order?'));">
        @csrf
        @method('PUT')
        <button type="submit" class="text-xs font-medium text-red-600 hover:underline py-1">
            <i class="bi bi-x-circle"></i> {{ $isAr ? 'إلغاء الطلب' : 'Cancel order' }}
        </button>
    </form>
@endif
