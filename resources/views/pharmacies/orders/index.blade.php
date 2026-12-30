@extends('pharmacies.layouts.dashboard')

@section('title', app()->getLocale() === 'ar' ? 'طلبات الصيدلية' : 'Pharmacy Orders')
@section('page-title', app()->getLocale() === 'ar' ? 'إدارة الطلبات' : 'Manage Orders')

@section('content')
@php $l = app()->getLocale() === 'ar'; @endphp
<div class="bg-white rounded-2xl shadow-sm border border-slate-100 overflow-hidden mb-6">
	<div class="p-4 sm:p-6 border-b flex flex-col gap-4 lg:flex-row lg:items-center lg:justify-between">
		<h3 class="text-lg font-semibold text-slate-900 shrink-0">{{ $l ? 'طلبات الصيدلية' : 'Pharmacy Orders' }}</h3>
		<div class="stack-toolbar-mobile flex flex-col w-full lg:w-auto lg:items-center gap-3">
			<form method="GET" action="{{ route('pharmacies.orders.index') }}" class="flex flex-col sm:flex-row flex-wrap items-stretch sm:items-center gap-2 w-full">
				<input type="search" name="search" value="{{ request('search') }}" aria-label="{{ $l ? 'بحث' : 'Search' }}" placeholder="{{ $l ? 'رقم الطلب أو اسم العميل أو هاتفه' : 'Order, patient name or phone' }}" class="px-3 py-2 border border-gray-300 rounded-lg text-sm focus:ring-2 focus:ring-primary focus:border-primary w-full sm:w-56 min-w-0">
				<select name="status" aria-label="{{ app()->getLocale() === 'ar' ? 'حالة الطلب' : 'Order status' }}" class="px-3 py-2 border border-gray-300 rounded-lg text-sm focus:ring-2 focus:ring-primary focus:border-primary w-full sm:w-auto min-w-0">
					<option value="">{{ $l ? 'جميع الحالات' : 'All Statuses' }}</option>
					@foreach(\App\Models\Order::statusLabels() as $value => $label)
						<option value="{{ $value }}" @selected(request('status') === $value)>{{ $label }}</option>
					@endforeach
				</select>
				<select name="paid" aria-label="{{ app()->getLocale() === 'ar' ? 'حالة الدفع' : 'Payment' }}" class="px-3 py-2 border border-gray-300 rounded-lg text-sm focus:ring-2 focus:ring-primary focus:border-primary w-full sm:w-auto min-w-0">
					<option value="">{{ $l ? 'جميع الطلبات' : 'All Orders' }}</option>
					<option value="1" {{ request('paid') === '1' ? 'selected' : '' }}>
						{{ $l ? 'مدفوع' : 'Paid' }}
					</option>
					<option value="0" {{ request('paid') === '0' ? 'selected' : '' }}>
						{{ $l ? 'غير مدفوع' : 'Unpaid' }}
					</option>
				</select>
				@if(request()->has('status') || request()->has('paid') || request()->has('search') || request()->has('cash'))
					<a href="{{ route('pharmacies.orders.index') }}" class="px-3 py-2 text-sm text-gray-600 hover:text-gray-800 text-center sm:text-start">
						{{ $l ? 'إعادة تعيين' : 'Reset' }}
					</a>
				@endif
				<button type="submit" class="px-4 py-2 bg-green-600 text-white rounded-lg hover:bg-green-700 text-sm font-medium w-full sm:w-auto">
					{{ $l ? 'تصفية' : 'Filter' }}
				</button>
			</form>
		</div>
	</div>
	<div class="p-0">
		@if($orders->count())
			<div class="overflow-x-auto lg:overflow-x-visible p-2 sm:p-0">
				<table class="min-w-full divide-y divide-gray-200 stack-table-mobile">
					<thead class="bg-gray-50">
						<tr>
							<th class="px-6 py-3 text-start text-xs font-medium text-gray-500 uppercase tracking-wider">{{ $l ? 'رقم الطلب' : 'Order ID' }}</th>
							<th class="px-6 py-3 text-start text-xs font-medium text-gray-500 uppercase tracking-wider">{{ $l ? 'العميل' : 'Client' }}</th>
							<th class="px-6 py-3 text-start text-xs font-medium text-gray-500 uppercase tracking-wider">{{ $l ? 'الإجمالي' : 'Total Price' }}</th>
							<th class="px-6 py-3 text-start text-xs font-medium text-gray-500 uppercase tracking-wider">{{ $l ? 'الحالة' : 'Status' }}</th>
							<th class="px-6 py-3 text-start text-xs font-medium text-gray-500 uppercase tracking-wider">{{ $l ? 'الدفع' : 'Payment' }}</th>
							<th class="px-6 py-3 text-start text-xs font-medium text-gray-500 uppercase tracking-wider">{{ $l ? 'تاريخ الإنشاء' : 'Created At' }}</th>
							<th class="px-6 py-3 text-start text-xs font-medium text-gray-500 uppercase tracking-wider">{{ $l ? 'الإجراءات' : 'Actions' }}</th>
						</tr>
					</thead>
					<tbody class="bg-white divide-y divide-gray-200">
						@foreach($orders as $order)
							<tr class="hover:bg-gray-50">
								<td class="px-6 py-4 whitespace-nowrap" data-label="{{ $l ? 'رقم الطلب' : 'Order ID' }}">
									<span class="text-sm font-semibold text-slate-800">#{{ $order->id }}</span>
								</td>
								<td class="px-6 py-4 whitespace-nowrap" data-label="{{ $l ? 'العميل' : 'Client' }}">
									@php
										$client = $order->request?->client;
										$address = $order->request?->address;
										$addressText = $address ? collect([$address->address, $address->area?->name, $address->city?->name])->filter()->implode(', ') : null;
									@endphp
									<div class="whitespace-normal">
										<div class="text-sm text-slate-800">{{ $client?->name ?? '—' }}</div>
										@if($client?->phone_number)
											<a href="tel:{{ $client->phone_number }}" class="block text-xs text-primary hover:underline" dir="ltr">📞 {{ $client->phone_number }}</a>
										@endif
										@if(\App\Models\ClientRequest::deliveryOnly())
											<div class="text-xs text-slate-500">{{ $l ? 'الهاتف والعنوان لدى المندوب فقط' : 'Only the delivery person has the phone and address' }}</div>
										@endif
										@if($addressText)
											<div class="text-xs text-slate-500 mt-0.5 max-w-[16rem]">📍 <bdi>{{ $addressText }}</bdi></div>
										@endif
										@foreach(array_filter([
											$order->request?->pregnant ? ($l ? 'حامل' : 'Pregnant') : null,
											$order->request?->diabetic ? ($l ? 'سكر' : 'Diabetic') : null,
											$order->request?->heart_patient ? ($l ? 'قلب' : 'Heart') : null,
											$order->request?->high_blood_pressure ? ($l ? 'ضغط' : 'Blood pressure') : null,
										]) as $flag)
											<span class="inline-block px-1.5 py-0.5 mt-1 text-[11px] rounded bg-red-50 text-red-700">{{ $flag }}</span>
										@endforeach
										@if($order->request?->note)
											<div class="text-xs text-slate-500 mt-1 italic max-w-[16rem]">“<bdi>{{ $order->request->note }}</bdi>”</div>
										@endif
									</div>
								</td>
								<td class="px-6 py-4 whitespace-nowrap" data-label="{{ $l ? 'الإجمالي' : 'Total Price' }}">
									<div class="whitespace-normal">
										<span class="text-sm font-semibold text-slate-800">{{ number_format($order->total_price ?? 0, 2) }} {{ $l ? 'ج.م' : 'EGP' }}</span>
										@if($order->lines->isNotEmpty())
											<details class="mt-1 group">
												<summary class="cursor-pointer text-xs text-slate-500 hover:text-primary list-none">{{ $l ? 'المحتويات' : 'Items' }} ({{ $order->lines->count() }}) ▾</summary>
												<ul class="mt-1 space-y-0.5 text-xs text-slate-700">
													@foreach($order->lines as $line)
														<li><bdi>{{ $line->medicine->name ?? '—' }}</bdi> — {{ $line->quantity }} {{ \App\Models\OrderLine::unitLabel($line->unit) }} × {{ number_format((float) $line->price, 2) }}</li>
													@endforeach
													@if((float) $order->offer?->visit_price > 0)
														<li>{{ $l ? 'التوصيل' : 'Delivery' }} — {{ number_format((float) $order->offer->visit_price, 2) }}</li>
													@endif
												</ul>
											</details>
										@endif
									</div>
								</td>
								<td class="px-6 py-4 whitespace-nowrap" data-label="{{ $l ? 'الحالة' : 'Status' }}">
									<div><span class="inline-flex w-auto px-2 py-1 text-xs font-semibold rounded-full {{ $order->status_class }}">
										{{ $order->status_label }}
									</span>
									@if($order->status === 'preparing' && $order->ready_at)
										<div class="text-xs text-teal-700 mt-1">✓ {{ $l ? 'جاهز للاستلام' : 'Ready to collect' }}</div>
									@endif
									@if($order->delivery_problem)
										<div class="text-xs text-red-700 mt-1 whitespace-normal max-w-[14rem]">⚠ {{ $l ? 'تعذّر التوصيل' : 'Delivery failed' }}: <bdi>{{ $order->delivery_problem }}</bdi></div>
									@endif
									@if($order->status === 'cancelled')
										<div class="text-xs text-red-700 mt-1 whitespace-normal max-w-[14rem]">
											{{ $order->cancelled_by === 'pharmacy' ? ($l ? 'ألغته الصيدلية' : 'Cancelled by you') : ($l ? 'ألغاه المريض' : 'Cancelled by the patient') }}@if($order->cancel_reason): <bdi>{{ $order->cancel_reason }}</bdi>@endif
										</div>
									@endif
									@if($order->deliveryUser)
										<div class="text-xs text-slate-600 mt-1 whitespace-normal">🛵 <bdi>{{ $order->deliveryUser->name }}</bdi>
											@if($order->deliveryUser->phone_number)<a href="tel:{{ $order->deliveryUser->phone_number }}" class="text-primary underline" dir="ltr">{{ $order->deliveryUser->phone_number }}</a>@endif
										</div>
									@endif</div>
								</td>
								<td class="px-6 py-4 whitespace-nowrap" data-label="{{ $l ? 'الدفع' : 'Payment' }}">
									@if($order->payed)
										<span class="inline-flex w-auto px-2 py-1 text-xs font-semibold rounded-full bg-green-100 text-green-800">
											{{ $l ? 'مدفوع' : 'Paid' }}
										</span>
									@else
										<span class="inline-flex w-auto px-2 py-1 text-xs font-semibold rounded-full bg-yellow-100 text-yellow-800">
											{{ $l ? 'غير مدفوع' : 'Unpaid' }}
										</span>
									@endif
								</td>
								<td class="px-6 py-4 whitespace-nowrap" data-label="{{ $l ? 'تاريخ الإنشاء' : 'Created At' }}">
									<span class="text-sm text-slate-600">{{ $order->created_at->format('Y-m-d H:i') }}</span>
								</td>
								<td class="px-6 py-4 whitespace-nowrap stack-td-actions" data-label="{{ $l ? 'الإجراءات' : 'Actions' }}">
									<div class="flex flex-col gap-2 w-full lg:w-44">
										{{-- Only the steps that come next; nothing goes backwards. --}}
										@if($order->status === 'preparing' && !$order->ready_at)
											@include('pharmacies.orders.action', ['route' => 'ready', 'class' => 'bg-teal-600 text-white hover:bg-teal-700', 'label' => $l ? 'الطلب جاهز' : 'Ready to collect'])
										@endif
										@if($order->status === 'preparing')
											@include('pharmacies.orders.action', ['route' => 'update-status', 'status' => 'delivering', 'class' => 'bg-blue-600 text-white hover:bg-blue-700', 'label' => $order->deliveryUser ? ($l ? 'استلمه المندوب' : 'Courier collected it') : ($l ? 'خرج للتوصيل' : 'Out for delivery')])
											@unless($order->deliveryUser)
												@include('pharmacies.orders.action', ['route' => 'update-status', 'status' => 'delivered', 'class' => 'border border-gray-300 text-slate-700 hover:bg-gray-50', 'label' => $l ? 'استلمه المريض من الصيدلية' : 'Picked up by patient', 'confirm' => $l ? 'تأكيد أن المريض استلم الطلب؟' : 'Confirm the patient has the order?'])
											@endunless
										@elseif($order->status === 'delivering')
											@include('pharmacies.orders.action', ['route' => 'update-status', 'status' => 'delivered', 'class' => 'bg-blue-600 text-white hover:bg-blue-700', 'label' => $l ? 'تم التوصيل' : 'Delivered', 'confirm' => $l ? 'تأكيد أن المريض استلم الطلب؟' : 'Confirm the patient has the order?'])
										@endif
										@if($order->status === 'delivering' && $order->delivery_problem)
											@include('pharmacies.orders.action', ['route' => 'take-back', 'class' => 'bg-amber-500 text-white hover:bg-amber-600', 'label' => $l ? 'عادت الأدوية، أرسلها مرة أخرى' : 'Medicines are back, send again', 'confirm' => $l ? 'هل عادت الأدوية إلى الصيدلية؟' : 'Are the medicines back at the pharmacy?'])
										@endif
										@if($order->cashIsOutstanding())
											@include('pharmacies.orders.action', ['route' => 'settle-cash', 'class' => 'bg-amber-500 text-white hover:bg-amber-600', 'label' => ($l ? 'استلمت من المندوب ' : 'Received from courier ').number_format((float) $order->total_price, 2), 'confirm' => $l ? 'تأكيد استلام المبلغ من المندوب؟' : 'Confirm you received the cash from the delivery person?'])
										@endif
										@if(!$order->payed && $order->status !== 'cancelled')
											@include('pharmacies.orders.action', ['route' => 'mark-paid', 'class' => 'bg-green-600 text-white hover:bg-green-700', 'label' => $l ? 'تحديد كمدفوع' : 'Mark Paid', 'confirm' => $l ? 'تأكيد أن المريض دفع للصيدلية مباشرة؟' : 'Confirm the patient paid the pharmacy directly?'])
										@endif
										@if($order->canBeUnpaid())
											@include('pharmacies.orders.action', ['route' => 'mark-unpaid', 'class' => 'border border-gray-300 text-slate-700 hover:bg-gray-50', 'label' => $order->status === 'cancelled' ? ($l ? 'أعدت المبلغ للمريض' : 'Money returned to patient') : ($l ? 'تراجع عن الدفع' : 'Undo paid'), 'confirm' => $order->status === 'cancelled' ? ($l ? 'تأكيد إعادة المبلغ للمريض؟' : 'Confirm you returned the money?') : ($l ? 'تحديد الطلب كغير مدفوع؟' : 'Mark this order as not paid?')])
										@endif
										@if($order->status !== 'cancelled')
											<a href="{{ route('pharmacies.orders.invoice', $order) }}" class="w-full px-3 py-2 rounded text-xs font-medium text-center border border-gray-300 text-slate-700 hover:bg-gray-50">🖨 {{ $l ? 'فاتورة' : 'Invoice' }}</a>
										@endif
										@if($order->status === 'preparing' && $order->deliveryUser)
											@include('pharmacies.orders.action', ['route' => 'release-delivery', 'class' => 'border border-gray-300 text-slate-700 hover:bg-gray-50', 'label' => $l ? 'طلب مندوب آخر' : 'Ask for another courier', 'confirm' => $l ? 'إعادة الطلب لقائمة المندوبين؟' : 'Send this order back to all delivery people?'])
										@endif
										@if($order->cancellableBy('pharmacy'))
											<details class="whitespace-normal">
												<summary class="cursor-pointer px-3 py-2 text-xs font-medium text-red-600 text-center">{{ $l ? 'إلغاء الطلب' : 'Cancel order' }}</summary>
												<form method="POST" action="{{ route('pharmacies.orders.cancel', $order) }}" class="mt-1 space-y-2">
													@csrf
													@method('PUT')
													<textarea name="reason" rows="2" required maxlength="500" aria-label="{{ $l ? 'سبب الإلغاء' : 'Reason' }}" placeholder="{{ $l ? 'السبب (يصل إلى المريض)' : 'Reason (the patient sees it)' }}" class="w-full border border-gray-300 rounded p-2 text-xs"></textarea>
													<button type="submit" class="w-full px-3 py-2 rounded text-xs bg-red-600 text-white hover:bg-red-700">{{ $l ? 'تأكيد الإلغاء' : 'Confirm cancellation' }}</button>
												</form>
											</details>
										@endif
									</div>
								</td>
							</tr>
						@endforeach
					</tbody>
				</table>
			</div>
			<div class="p-4 border-t">
				{{ $orders->links() }}
			</div>
		@else
			<div class="p-8 text-center text-slate-500">
				{{ $l ? 'لا توجد طلبات' : 'No orders found.' }}
			</div>
		@endif
	</div>
</div>
@endsection
