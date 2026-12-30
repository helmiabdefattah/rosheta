{{-- What the patient asked for, so the pharmacy can decide without opening the request. --}}
@php
	$medicines = $request->lines->where('item_type', 'medicine')->filter(fn ($line) => $line->medicine);
	$isAr = app()->getLocale() === 'ar';
@endphp
@if($medicines->isEmpty())
	<span class="text-sm text-slate-600">{{ $isAr ? 'صورة روشتة' : 'Prescription photo' }}</span>
@else
	<ul class="space-y-0.5 text-sm text-slate-800">
		@foreach($medicines->take(3) as $line)
			<li><bdi>{{ $line->medicine->name }}</bdi> <span class="text-xs text-slate-600 whitespace-nowrap">× {{ $line->quantity }} {{ \App\Models\OrderLine::unitLabel($line->unit) }}</span></li>
		@endforeach
		@if($medicines->count() > 3)
			<li class="text-xs text-slate-600">{{ $isAr ? 'و'.($medicines->count() - 3).' أخرى' : '+'.($medicines->count() - 3).' more' }}</li>
		@endif
	</ul>
@endif
