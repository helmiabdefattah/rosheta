{{-- The last requests on the home page, one line each; the details are one tap away. --}}
@if($recentRequests->isNotEmpty())
<div>
	<div class="flex items-center justify-between gap-3 mb-3">
		<p class="text-base font-bold text-slate-900">{{ $isAr ? 'الطلبات الأخيرة' : 'Recent requests' }}</p>
		<a href="{{ route('client.requests.index') }}" class="inline-flex items-center px-3 py-2 rounded-lg text-sm font-semibold text-primary hover:bg-primary/5">{{ $isAr ? 'عرض الكل' : 'View all' }}</a>
	</div>
	<ul class="space-y-3">
		@foreach($recentRequests as $request)
			@php
				$items = $request->lines->map(fn ($line) => $line->item_type === 'medicine'
					? ($isAr ? ($line->medicine?->arabic ?: $line->medicine?->name) : $line->medicine?->name)
					: ($isAr ? ($line->medicalTest?->test_name_ar ?: $line->medicalTest?->test_name_en) : ($line->medicalTest?->test_name_en ?: $line->medicalTest?->test_name_ar)))->filter();
				$statusClass = match ($request->status) {
					'pending' => 'bg-amber-100 text-amber-900',
					'approved', 'accepted', 'confirmed', 'completed' => 'bg-emerald-100 text-emerald-900',
					'rejected' => 'bg-red-100 text-red-900',
					default => 'bg-gray-100 text-gray-800',
				};
			@endphp
			<li>
				<a href="{{ route('client.requests.pharmacy-lab.show', $request) }}" class="block bg-white rounded-xl p-4">
					<span class="flex flex-wrap items-center gap-2 text-sm">
						<span class="font-bold text-slate-900">#{{ $request->id }}</span>
						<span class="text-slate-700">{{ ['medicine' => $isAr ? 'أدوية' : 'Medicine', 'test' => $isAr ? 'تحاليل' : 'Tests', 'radiology' => $isAr ? 'أشعة' : 'Radiology'][$request->type] ?? $request->type }}</span>
						<span class="px-2 py-0.5 rounded-md text-xs font-semibold {{ $statusClass }}">{{ $request->status_label }}</span>
						<span class="ms-auto text-xs text-slate-500">{{ $request->created_at->diffForHumans() }}</span>
					</span>
					<span class="block mt-1 text-sm text-slate-600 truncate"><bdi>{{ $items->isNotEmpty() ? $items->implode($isAr ? '، ' : ', ') : ($isAr ? 'صورة روشتة' : 'Prescription photo') }}</bdi></span>
				</a>
			</li>
		@endforeach
	</ul>
</div>
@endif
