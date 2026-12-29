@extends('pharmacies.layouts.dashboard')

@php
	$l = app()->getLocale() === 'ar';
	$cur = $l ? 'ج.م' : 'EGP';
	$range = ['from' => $from->toDateString(), 'to' => $to->toDateString()];
	$cards = [
		[$l ? 'المبيعات المسلَّمة' : 'Delivered sales', number_format($sales, 2).' '.$cur],
		[$l ? 'طلبات مسلَّمة' : 'Orders delivered', $deliveredCount],
		[$l ? 'متوسط الطلب' : 'Average order', $deliveredCount ? number_format($sales / $deliveredCount, 2).' '.$cur : '—'],
		[$l ? 'طلبات ملغاة' : 'Orders cancelled', $cancelledCount],
		[$l ? 'عروض اختارها المرضى' : 'Offers patients chose', $offersSent ? "{$offersWon} / {$offersSent} (".round($offersWon / $offersSent * 100).'%)' : '—'],
		[$l ? 'تقييم المرضى' : 'Patient rating', $ratingCount ? '★ '.number_format((float) $rating, 1)." ({$ratingCount})" : '—'],
	];
	$input = 'px-3 py-2 border border-gray-300 rounded-lg text-sm w-full';
@endphp

@section('title', $l ? 'تقارير الصيدلية' : 'Pharmacy reports')
@section('page-title', $l ? 'التقارير والتقييمات' : 'Reports & Ratings')

@section('content')
<form method="GET" class="bg-white rounded-2xl shadow-sm border border-slate-100 p-4 mb-4 grid grid-cols-2 lg:flex lg:items-end gap-3">
	<label class="text-sm">{{ $l ? 'من' : 'From' }}<input type="date" name="from" value="{{ $range['from'] }}" class="{{ $input }}"></label>
	<label class="text-sm">{{ $l ? 'إلى' : 'To' }}<input type="date" name="to" value="{{ $range['to'] }}" class="{{ $input }}"></label>
	<button type="submit" class="px-4 py-2 bg-green-600 text-white rounded-lg text-sm font-medium">{{ $l ? 'عرض' : 'Show' }}</button>
	<a href="{{ route('pharmacies.reports.index', $range + ['export' => 1]) }}" class="px-4 py-2 border border-slate-300 rounded-lg text-sm font-medium text-center">{{ $l ? 'تنزيل Excel (CSV)' : 'Download for Excel (CSV)' }}</a>
	@if($errors->any())<p class="col-span-2 text-sm text-red-600">{{ $errors->first() }}</p>@endif
</form>

<div class="grid grid-cols-2 lg:grid-cols-3 gap-3 mb-4">
	@foreach($cards as [$label, $value])
		<div class="bg-white rounded-xl shadow-sm border border-slate-100 p-4">
			<p class="text-sm text-slate-600">{{ $label }}</p>
			<p class="mt-1 text-lg sm:text-2xl font-bold text-slate-800">{{ $value }}</p>
		</div>
	@endforeach
</div>

<div class="grid gap-4 lg:grid-cols-2 items-start">
	<section class="bg-white rounded-2xl shadow-sm border border-slate-100 p-4 sm:p-6">
		<h3 class="font-bold text-slate-900 mb-2">{{ $l ? 'أكثر الأدوية مبيعًا' : 'Best-selling medicines' }}</h3>
		@forelse($topMedicines as $line)
			<div class="flex justify-between gap-4 py-2 border-b border-slate-100 text-sm"><bdi>{{ $line->medicine->name ?? '—' }}</bdi><span class="shrink-0 text-end">{{ number_format((float) $line->sales, 2) }} {{ $cur }}<span class="block text-xs text-slate-500">{{ $line->orders }} {{ $l ? 'طلب' : 'orders' }}</span></span></div>
		@empty
			<p class="text-sm text-slate-500">{{ $l ? 'لا توجد طلبات مسلَّمة في هذه الفترة.' : 'No delivered orders in this period.' }}</p>
		@endforelse
	</section>
	<section class="bg-white rounded-2xl shadow-sm border border-slate-100 p-4 sm:p-6">
		<h3 class="font-bold text-slate-900 mb-2">{{ $l ? 'آخر التقييمات' : 'Latest reviews' }}</h3>
		@forelse($reviews as $review)
			<div class="py-2 border-b border-slate-100 text-sm">
				<p><span class="text-amber-500" aria-label="{{ $review->rating }}/5">{{ str_repeat('★', (int) $review->rating) }}</span> <bdi>{{ $review->client->name ?? '—' }}</bdi> <span class="text-xs text-slate-500">{{ $review->created_at?->format('Y-m-d') }}</span></p>
				@if($review->comment)<p class="text-slate-600"><bdi>{{ $review->comment }}</bdi></p>@endif
			</div>
		@empty
			<p class="text-sm text-slate-500">{{ $l ? 'لا توجد تقييمات بعد.' : 'No reviews yet.' }}</p>
		@endforelse
	</section>
</div>
@endsection
