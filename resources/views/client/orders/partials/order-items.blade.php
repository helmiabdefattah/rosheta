{{--
    What is in an order and how to reach the provider — shown under the
    provider name on both the phone card and the desktop row.
    Expects: $order (with lines.medicine, pharmacy, laboratory).
--}}
@php
    $isAr = app()->getLocale() === 'ar';
    $provider = $order->laboratory_id ? $order->laboratory : $order->pharmacy;
    $units = $isAr ? ['box' => 'علبة', 'strip' => 'شريط', 'strips' => 'شريط', 'tablet' => 'قرص', 'capsule' => 'كبسولة', 'bottle' => 'زجاجة', 'pack' => 'عبوة', 'piece' => 'قطعة', 'tube' => 'أنبوبة', 'vial' => 'فيال', 'ampoule' => 'أمبول', 'sachet' => 'كيس'] : [];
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
            {{ $isAr ? 'المحتويات' : 'Items' }} ({{ $lines->count() }})
            <i class="bi bi-chevron-down text-[10px] transition group-open:rotate-180"></i>
        </summary>
        <ul class="mt-2 space-y-1 rounded-lg bg-gray-50 p-2 text-xs text-gray-700">
            @foreach($lines as $line)
                <li class="flex items-start justify-between gap-3">
                    <span class="min-w-0"><bdi>{{ $line->medicine->name ?? ($isAr ? 'تحليل / أشعة' : 'Test / scan') }}</bdi></span>
                    <span class="shrink-0 whitespace-nowrap text-gray-500">
                        {{ $line->quantity }} {{ $units[$line->unit] ?? $line->unit }} × {{ number_format((float) $line->price, 2) }}
                    </span>
                </li>
            @endforeach
        </ul>
    </details>
@endif
