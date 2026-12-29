@extends('delivery.layout')

@section('content')
@php
	$ar = app()->getLocale() === 'ar';
	$cur = $ar ? 'ج.م' : 'EGP';
	$tabs = [
		'available' => $ar ? 'متاحة' : 'Available',
		'mine' => $ar ? 'معي' : 'Mine',
		'cash' => $ar ? 'مبالغ' : 'Cash',
		'history' => $ar ? 'السابقة' : 'Past',
	];
@endphp

<nav class="grid grid-cols-4 gap-1 bg-white rounded-xl border border-slate-200 p-1 mb-4">
	@foreach($tabs as $key => $label)
		<a href="{{ route('delivery.orders.index', ['tab' => $key]) }}" @if($tab === $key) aria-current="page" @endif
		   class="flex flex-wrap items-center justify-center gap-1 min-h-[2.75rem] rounded-lg text-sm font-bold {{ $tab === $key ? 'bg-primary text-white' : 'text-slate-600 hover:bg-slate-50' }}">
			{{ $label }}
			@if($counts[$key] ?? 0)<span class="px-1.5 rounded-full text-xs {{ $tab === $key ? 'bg-white/25' : 'bg-slate-200 text-slate-700' }}">{{ $counts[$key] }}</span>@endif
		</a>
	@endforeach
</nav>

@if($tab === 'cash' && $cashTotal > 0)
	<div class="bg-amber-50 border border-amber-200 rounded-xl p-4 mb-4">
		<p class="text-sm text-amber-900">{{ $ar ? 'مبالغ معك يجب تسليمها للصيدليات' : 'Cash you must hand to pharmacies' }}</p>
		<p class="text-2xl font-extrabold text-amber-900">{{ number_format($cashTotal, 2) }} {{ $cur }}</p>
		<p class="text-xs text-amber-800 mt-1">{{ $ar ? 'يختفي الطلب من هنا عندما تؤكد الصيدلية استلام المبلغ.' : 'An order leaves this list once the pharmacy confirms it received the cash.' }}</p>
	</div>
@endif

<div class="space-y-4">
	@forelse($orders as $order)
		@php
			$pharmacy = $order->pharmacy;
			$address = $order->request?->address;
			$carrying = $tab === 'mine';
			$pharmacyArea = collect([$pharmacy?->area?->name, $pharmacy?->area?->city?->name])->filter()->implode('، ');
			$area = collect([$address?->area?->name, $address?->city?->name])->filter()->implode('، ');
			$mapsUrl = fn ($query) => 'https://www.google.com/maps/search/?api=1&query='.urlencode($query);
			$pharmacyMap = $pharmacy?->lat && $pharmacy?->lng ? "{$pharmacy->lat},{$pharmacy->lng}" : trim("{$pharmacy?->address} {$pharmacyArea}");
		@endphp
		<article class="bg-white rounded-xl border border-slate-200 shadow-sm p-4">
			<div class="flex items-center justify-between gap-3 mb-3">
				<div>
					<h2 class="font-extrabold">{{ $ar ? 'طلب' : 'Order' }} #{{ $order->id }}</h2>
					<p class="text-xs text-slate-500">{{ $order->created_at->diffForHumans() }}</p>
				</div>
				<div class="text-end">
					<p class="font-extrabold text-lg">{{ number_format((float) $order->total_price, 2) }} {{ $cur }}</p>
					@if($carrying || $tab === 'available')
						<p class="text-xs font-bold {{ $order->payed ? 'text-green-700' : 'text-amber-700' }}">{{ $order->payed ? ($ar ? 'مدفوع: لا تحصّل شيئًا' : 'Paid: collect nothing') : ($ar ? 'حصّل نقدًا' : 'Collect in cash') }}</p>
					@else
						<span class="px-2 py-0.5 rounded-full text-xs font-bold {{ $order->status_class }}">{{ $order->status_label }}</span>
					@endif
				</div>
			</div>

			<div class="rounded-lg bg-slate-50 p-3 text-sm">
				<p class="text-xs font-bold text-slate-500 mb-1">{{ $tab === 'cash' ? ($ar ? 'سلّم المبلغ إلى' : 'Hand the cash to') : ($ar ? '١. الاستلام من' : '1. Collect from') }}</p>
				<p class="font-bold"><bdi>{{ $pharmacy->name ?? '—' }}</bdi>
					@if($order->status === 'preparing')
						<span class="ms-1 px-2 py-0.5 rounded-full text-xs {{ $order->ready_at ? 'bg-emerald-100 text-emerald-800' : 'bg-slate-200 text-slate-600' }}">{{ $order->ready_at ? ($ar ? 'جاهز' : 'Ready') : ($ar ? 'قيد التحضير' : 'Being prepared') }}</span>
					@endif
				</p>
				<p class="text-slate-600"><bdi>{{ collect([$pharmacy?->address, $pharmacyArea])->filter()->implode('، ') }}</bdi></p>
				@if($tab !== 'history')
					<div class="flex gap-2 mt-2">
						@if($pharmacy?->phone)<a href="tel:{{ $pharmacy->phone }}" class="flex-1 text-center py-2.5 rounded-lg bg-white border border-slate-200 font-bold">📞 {{ $ar ? 'اتصال' : 'Call' }}</a>@endif
						@if($pharmacyMap)<a href="{{ $mapsUrl($pharmacyMap) }}" target="_blank" rel="noopener" class="flex-1 text-center py-2.5 rounded-lg bg-white border border-slate-200 font-bold">📍 {{ $ar ? 'الخريطة' : 'Map' }}</a>@endif
					</div>
				@endif
			</div>

			@if($carrying)
				<div class="rounded-lg bg-teal-50 p-3 text-sm mt-2">
					<p class="text-xs font-bold text-slate-500 mb-1">{{ $ar ? '٢. التوصيل إلى' : '2. Deliver to' }}</p>
					<p class="font-bold"><bdi>{{ $order->request?->client?->name ?? '—' }}</bdi></p>
					<p class="text-slate-700"><bdi>{{ collect([$address?->address, $area])->filter()->implode('، ') }}</bdi></p>
					@if($order->request?->note)<p class="text-slate-500 italic mt-1">“<bdi>{{ $order->request->note }}</bdi>”</p>@endif
					<div class="flex gap-2 mt-2">
						@if($order->request?->client?->phone_number)<a href="tel:{{ $order->request->client->phone_number }}" class="flex-1 text-center py-2.5 rounded-lg bg-white border border-teal-200 font-bold">📞 <span dir="ltr">{{ $order->request->client->phone_number }}</span></a>@endif
						@if($address)<a href="{{ $mapsUrl(isset($address->location['lat'], $address->location['lng']) ? "{$address->location['lat']},{$address->location['lng']}" : "{$address->address} {$area}") }}" target="_blank" rel="noopener" class="flex-1 text-center py-2.5 rounded-lg bg-white border border-teal-200 font-bold">📍 {{ $ar ? 'الخريطة' : 'Map' }}</a>@endif
					</div>
				</div>
				<details class="mt-2 text-sm">
					<summary class="cursor-pointer py-2 text-slate-600 font-bold">{{ $ar ? 'المحتويات' : 'Items' }} ({{ $order->lines->count() }})</summary>
					<ul class="space-y-1 text-slate-700">
						@foreach($order->lines as $line)<li><bdi>{{ $line->medicine->name ?? '—' }}</bdi> — {{ $line->quantity }} {{ \App\Models\OrderLine::unitLabel($line->unit) }}</li>@endforeach
					</ul>
				</details>

				<form method="POST" action="{{ route('delivery.orders.update-status', $order) }}" class="mt-3"
					  onsubmit="return confirm(@js($order->status === 'preparing'
						? ($ar ? 'هل استلمت الطلب من الصيدلية؟' : 'Did you collect the order from the pharmacy?')
						: ($order->payed
							? ($ar ? 'هل استلم المريض الطلب؟' : 'Did the patient receive the order?')
							: ($ar ? 'هل سلّمت الطلب واستلمت '.number_format((float) $order->total_price, 2).' ج.م؟' : 'Did you hand over the order and take '.number_format((float) $order->total_price, 2).' EGP?'))));">
					@csrf
					@method('PUT')
					<input type="hidden" name="status" value="{{ $order->status === 'preparing' ? 'delivering' : 'delivered' }}">
					<button type="submit" class="w-full py-3.5 rounded-xl bg-primary text-white font-extrabold">
						{{ $order->status === 'preparing'
							? ($ar ? 'استلمت الطلب من الصيدلية' : 'I collected it from the pharmacy')
							: ($order->payed ? ($ar ? 'تم التوصيل' : 'Delivered') : ($ar ? 'تم التوصيل واستلام المبلغ' : 'Delivered and cash received')) }}
					</button>
				</form>
				@if($order->status === 'preparing')
					<form method="POST" action="{{ route('delivery.orders.release', $order) }}" class="mt-1" onsubmit="return confirm(@js($ar ? 'ترك هذا الطلب لمندوب آخر؟' : 'Leave this order to someone else?'));">
						@csrf
						@method('PUT')
						<button type="submit" class="w-full py-3 text-sm font-bold text-slate-500">{{ $ar ? 'لا أستطيع توصيله' : 'I cannot deliver this' }}</button>
					</form>
				@else
					@if($order->delivery_problem)
						<p class="mt-3 rounded-lg bg-amber-50 p-3 text-sm text-amber-900">{{ $ar ? 'أبلغت عن' : 'You reported' }}: <bdi>{{ $order->delivery_problem }}</bdi>. {{ $ar ? 'حاول مرة أخرى أو أعد الأدوية إلى الصيدلية.' : 'Try again, or take the medicines back to the pharmacy.' }}</p>
					@endif
					<details class="mt-1 text-sm">
						<summary class="cursor-pointer py-3 text-center font-bold text-slate-500">{{ $ar ? 'تعذّر التسليم' : 'Could not deliver' }}</summary>
						<form method="POST" action="{{ route('delivery.orders.problem', $order) }}" class="grid gap-2">
							@csrf
							@method('PUT')
							@foreach($ar ? ['المريض لا يرد', 'المريض غير موجود', 'العنوان غير صحيح', 'المريض رفض الطلب'] : ['The patient does not answer', 'The patient is not there', 'Wrong address', 'The patient refused the order'] as $problem)
								<button type="submit" name="problem" value="{{ $problem }}" class="py-3 rounded-lg border border-slate-300 font-bold text-slate-700">{{ $problem }}</button>
							@endforeach
						</form>
					</details>
				@endif
			@elseif($tab === 'available')
				<p class="text-sm mt-3"><span class="text-slate-500">{{ $ar ? 'التوصيل إلى:' : 'Deliver to:' }}</span> <strong><bdi>{{ $area ?: '—' }}</bdi></strong></p>
				<form method="POST" action="{{ route('delivery.orders.take', $order) }}" class="mt-3">
					@csrf
					@method('PUT')
					<button type="submit" class="w-full py-3.5 rounded-xl bg-primary text-white font-extrabold">{{ $ar ? 'سأوصّل هذا الطلب' : 'I will deliver this' }}</button>
				</form>
			@endif
		</article>
	@empty
		<div class="bg-white rounded-xl border border-dashed border-slate-300 p-10 text-center text-slate-500">
			{{ [
				'available' => $ar ? 'لا توجد طلبات متاحة الآن. سيصلك إشعار عند وصول طلب.' : 'No orders right now. You will be notified when one arrives.',
				'mine' => $ar ? 'لا توجد طلبات معك.' : 'You have no orders.',
				'cash' => $ar ? 'لا توجد مبالغ معك.' : 'You hold no cash.',
				'history' => $ar ? 'لا توجد طلبات سابقة.' : 'No past orders.',
			][$tab] }}
		</div>
	@endforelse
	{{ $orders->links() }}
</div>
@endsection

@if($tab === 'available')
	@push('scripts')
	<script>
		// Orders go to whoever is first, so keep this list fresh.
		const refresh = () => { if (!document.hidden) location.reload(); };
		setInterval(refresh, 30000);
		window.addEventListener('fcm-message', refresh);
	</script>
	@endpush
@endif
