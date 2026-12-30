<!DOCTYPE html>
@php
	$l = app()->getLocale() === 'ar';
	$cur = $l ? 'ج.م' : 'EGP';
	$address = $order->request?->address;
	$place = fn (...$parts) => collect($parts)->filter()->implode('، ');
@endphp
<html lang="{{ app()->getLocale() }}" dir="{{ $l ? 'rtl' : 'ltr' }}">
<head>
	<meta charset="utf-8">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<title>{{ $l ? 'فاتورة طلب' : 'Invoice, order' }} #{{ $order->id }}</title>
	<style>
		body { font: 14px/1.6 Cairo, Tahoma, Arial, sans-serif; color: #111; max-width: 640px; margin: 0 auto; padding: 16px; }
		h1 { font-size: 20px; margin: 0; } p { margin: 2px 0; }
		section { border-top: 1px solid #bbb; padding: 10px 0; }
		table { width: 100%; border-collapse: collapse; } th, td { padding: 6px 4px; border-bottom: 1px solid #ddd; text-align: start; vertical-align: top; }
		td:last-child, th:last-child { text-align: end; white-space: nowrap; }
		.total { font-size: 18px; font-weight: 700; }
		.bar { display: flex; gap: 8px; margin-bottom: 16px; }
		.bar > * { flex: 1; padding: 12px; font: inherit; font-weight: 700; text-align: center; border: 1px solid #999; border-radius: 8px; background: #fff; color: #111; text-decoration: none; cursor: pointer; }
		@media print { .bar { display: none; } body { padding: 0; } }
	</style>
</head>
<body>
	<div class="bar">
		<button type="button" onclick="window.print()">{{ $l ? 'طباعة' : 'Print' }}</button>
		<a href="{{ route('pharmacies.orders.index') }}">{{ $l ? 'رجوع' : 'Back' }}</a>
	</div>
	<h1><bdi>{{ $order->pharmacy->name }}</bdi></h1>
	<p><bdi>{{ $place($order->pharmacy->address, $order->pharmacy->area?->name, $order->pharmacy->area?->city?->name) }}</bdi></p>
	@if($order->pharmacy->phone)<p dir="ltr" style="text-align:{{ $l ? 'right' : 'left' }}">{{ $order->pharmacy->phone }}</p>@endif
	<section>
		<p><strong>{{ $l ? 'طلب' : 'Order' }} #{{ $order->id }}</strong> — {{ $order->created_at->format('Y-m-d H:i') }}</p>
		<p>{{ $l ? 'المريض' : 'Patient' }}: <strong><bdi>{{ $order->request?->client?->name }}</bdi></strong> <bdi dir="ltr">{{ $order->request?->client?->phone_number }}</bdi></p>
		@if($address)<p>{{ $l ? 'العنوان' : 'Address' }}: <bdi>{{ $place($address->address, $address->area?->name, $address->city?->name) }}</bdi></p>@endif
	</section>
	<table>
		<thead><tr><th>{{ $l ? 'الصنف' : 'Item' }}</th><th>{{ $l ? 'الكمية' : 'Quantity' }}</th><th>{{ $l ? 'السعر' : 'Price' }}</th><th>{{ $l ? 'الإجمالي' : 'Total' }}</th></tr></thead>
		<tbody>
			@foreach($order->lines as $line)
				<tr><td><bdi>{{ $line->medicine->name ?? '—' }}</bdi>@include('partials.medicine-directions')</td><td>{{ $line->quantity }} {{ \App\Models\OrderLine::unitLabel($line->unit) }}</td><td>{{ number_format((float) $line->price, 2) }}</td><td>{{ number_format($line->price * $line->quantity, 2) }}</td></tr>
			@endforeach
			@if((float) $order->offer?->visit_price > 0)
				<tr><td colspan="3">{{ $l ? 'التوصيل' : 'Delivery' }}</td><td>{{ number_format((float) $order->offer->visit_price, 2) }}</td></tr>
			@endif
			<tr class="total"><td colspan="3">{{ $l ? 'الإجمالي' : 'Total' }}</td><td>{{ number_format((float) $order->total_price, 2) }} {{ $cur }}</td></tr>
		</tbody>
	</table>
	<p class="total">{{ $order->payed ? ($l ? 'مدفوع' : 'PAID') : ($l ? 'الدفع نقدًا عند الاستلام' : 'CASH ON DELIVERY') }}</p>
</body>
</html>
