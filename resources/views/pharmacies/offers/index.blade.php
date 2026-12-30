@extends('pharmacies.layouts.dashboard')

@section('title', app()->getLocale() === 'ar' ? 'عروض الصيدلية' : 'Pharmacy Offers')
@section('page-title', app()->getLocale() === 'ar' ? 'عروضي' : 'My Offers')

@section('content')
@php $l = app()->getLocale() === 'ar'; @endphp
<div class="bg-white rounded-2xl shadow-sm border border-slate-100 overflow-hidden">
	<div class="p-4 sm:p-6 border-b">
		<h3 class="text-lg font-semibold text-slate-900">{{ $l ? 'العروض المرسلة' : 'Sent Offers' }}</h3>
	</div>
	<div class="p-0">
		@if($offers->count())
			<div class="overflow-x-auto lg:overflow-x-visible p-2 sm:p-0">
			<table class="min-w-full divide-y divide-gray-200 stack-table-mobile">
				<thead class="bg-gray-50">
				<tr>
					<th class="px-6 py-3 text-start text-xs font-medium text-gray-500 uppercase">{{ $l ? 'الطلب' : 'Request' }}</th>
					<th class="px-6 py-3 text-start text-xs font-medium text-gray-500 uppercase">{{ $l ? 'العميل' : 'Client' }}</th>
					<th class="px-6 py-3 text-start text-xs font-medium text-gray-500 uppercase">{{ $l ? 'الإجمالي' : 'Total' }}</th>
					<th class="px-6 py-3 text-start text-xs font-medium text-gray-500 uppercase">{{ $l ? 'الحالة' : 'Status' }}</th>
				</tr>
				</thead>
				<tbody class="bg-white divide-y divide-gray-200">
				@foreach($offers as $offer)
					<tr>
						<td class="px-6 py-3 text-sm text-slate-800" data-label="{{ $l ? 'الطلب' : 'Request' }}">#{{ $offer->client_request_id }}</td>
						<td class="px-6 py-3 text-sm text-slate-700" data-label="{{ $l ? 'العميل' : 'Client' }}">{{ $offer->request?->client?->name ?? 'N/A' }}</td>
						<td class="px-6 py-3 text-sm font-semibold" data-label="{{ $l ? 'الإجمالي' : 'Total' }}"><div>{{ number_format($offer->total_price, 2) }}
							<details class="text-xs font-normal text-slate-600">
								<summary class="cursor-pointer py-1">{{ $l ? 'المحتويات' : 'Items' }} ({{ $offer->lines->count() }}) ▾</summary>
								@foreach($offer->lines as $line)
									<div><bdi>{{ $line->medicine->name ?? '—' }}</bdi> — {{ $line->quantity }} {{ \App\Models\OrderLine::unitLabel($line->unit) }} × {{ number_format((float) $line->price, 2) }}@include('partials.medicine-directions')</div>
								@endforeach
							</details></div></td>
						<td class="px-6 py-3" data-label="{{ $l ? 'الحالة' : 'Status' }}">
							<span class="px-2 py-1 text-xs rounded-full {{ ['pending' => 'bg-amber-100 text-amber-800', 'accepted' => 'bg-green-100 text-green-800', 'cancelled' => 'bg-red-100 text-red-800'][$offer->status] ?? 'bg-slate-100 text-slate-800' }}">{{ $offer->status_label }}</span>
							@if($offer->status === 'pending')
								<form method="POST" action="{{ route('pharmacies.offers.withdraw', $offer) }}" class="inline-block ms-2" onsubmit="return confirm(@js($l ? 'سحب هذا العرض؟ يمكنك إرسال عرض جديد بعدها.' : 'Withdraw this offer? You can send a new one afterwards.'));">
									@csrf
									@method('PUT')
									<button type="submit" class="px-3 py-2 text-xs font-medium text-red-600 hover:underline">{{ $l ? 'سحب العرض' : 'Withdraw' }}</button>
								</form>
							@endif
						</td>
					</tr>
				@endforeach
				</tbody>
			</table>
			</div>
			<div class="p-4 border-t">
				{{ $offers->links() }}
			</div>
		@else
			<div class="p-8 text-center text-slate-500">
				{{ $l ? 'لا توجد عروض' : 'No offers found.' }}
			</div>
		@endif
	</div>
</div>
@endsection

