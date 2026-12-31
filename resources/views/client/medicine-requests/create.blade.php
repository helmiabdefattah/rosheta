@extends('client.layouts.dashboard')

@section('title', app()->getLocale() === 'ar' ? ' طلب أدوية' : ' Medicine Request')
@section('page-title', app()->getLocale() === 'ar' ? ' طلب أدوية' : ' Medicine Request')
@section('page-description', app()->getLocale() === 'ar' ? 'ارفع صور الروشتة أو أضف ملاحظات لطلب الأدوية' : 'Upload prescription images or add notes to request medicines')

@section('content')
<div class="max-w-4xl mx-auto">
	<form method="POST" action="{{ route('client.test-requests.store', 'medicine') }}" enctype="multipart/form-data" id="medicineRequestForm">
		@csrf

		@php
			$pharmacy = null;
			if(request()->has('pharmacy_id')) {
				$pharmacy = \App\Models\Pharmacy::where('id', request('pharmacy_id'))
					->where('is_active', true)
					->with(['area.city.governorate'])
					->first();
			}
		@endphp

		@if($pharmacy)
			<!-- Selected Pharmacy Info (Read-only) -->
			<div class="bg-green-50 border border-green-200 rounded-lg p-6 mb-6">
				<h3 class="text-lg font-semibold text-green-900 mb-4">
					{{ app()->getLocale() === 'ar' ? 'الصيدلية المحددة' : 'Selected Pharmacy' }}
				</h3>
				<div class="grid grid-cols-1 md:grid-cols-2 gap-4">
					<div>
						<label class="block text-sm font-medium text-green-800 mb-1">
							{{ app()->getLocale() === 'ar' ? 'اسم الصيدلية' : 'Pharmacy Name' }}
						</label>
						<p class="text-green-900 font-semibold">{{ $pharmacy->name }}</p>
					</div>
					@if($pharmacy->phone)
						<div>
							<label class="block text-sm font-medium text-green-800 mb-1">
								{{ app()->getLocale() === 'ar' ? 'الهاتف' : 'Phone' }}
							</label>
							<p class="text-green-900">{{ $pharmacy->phone }}</p>
						</div>
					@endif
					@if($pharmacy->area)
						<div>
							<label class="block text-sm font-medium text-green-800 mb-1">
								{{ app()->getLocale() === 'ar' ? 'الموقع' : 'Location' }}
							</label>
							<p class="text-green-900">
								{{ app()->getLocale() === 'ar' ? $pharmacy->area->name_ar : $pharmacy->area->name }}
								@if($pharmacy->area->city)
									, {{ app()->getLocale() === 'ar' ? $pharmacy->area->city->name_ar : $pharmacy->area->city->name }}
								@endif
							</p>
						</div>
					@endif
					@if($pharmacy->address)
						<div>
							<label class="block text-sm font-medium text-green-800 mb-1">
								{{ app()->getLocale() === 'ar' ? 'العنوان' : 'Address' }}
							</label>
							<p class="text-green-900">{{ $pharmacy->address }}</p>
						</div>
					@endif
				</div>
				<input type="hidden" name="pharmacy_id" value="{{ $pharmacy->id }}">
			</div>
		@endif

		<!-- Address Selection -->
		<div class="bg-white rounded-lg shadow-sm border border-gray-200 p-6 mb-6">
			<label for="client_address_id" class="block text-sm font-medium text-gray-700 mb-2">
				{{ app()->getLocale() === 'ar' ? 'اختر عنوان التوصيل' : 'Select Delivery Address' }}
				<span class="text-red-500">*</span>
			</label>
			@php $addresses = $addresses ?? (Auth::guard('client')->user()?->addresses()->with(['city','area'])->orderByDesc('id')->get()); @endphp
			@if(empty($addresses) || $addresses->isEmpty())
				<div class="mb-4 p-4 bg-orange-50 border border-orange-200 rounded-lg">
					<p class="text-sm text-orange-800 mb-3">
						{{ app()->getLocale() === 'ar' ? 'لا توجد عناوين. يرجى إضافة عنوان جديد أولاً.' : 'No addresses found. Please add a new address first.' }}
					</p>
					<a href="{{ route('client.addresses.create') }}" target="_blank" class="inline-flex items-center px-4 py-2 bg-green-600 text-white rounded-lg hover:bg-green-700 transition duration-200 text-sm font-medium">
						<i class="bi bi-plus-circle me-2"></i>
						{{ app()->getLocale() === 'ar' ? 'إضافة عنوان جديد' : 'Add New Address' }}
					</a>
				</div>
			@else
				<select
					id="client_address_id"
					name="client_address_id"
					class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary focus:border-primary mb-3"
					required
				>
					<option value="">{{ app()->getLocale() === 'ar' ? 'اختر عنوانًا' : 'Select an address' }}</option>
					@foreach($addresses as $address)
						<option value="{{ $address->id }}" @selected(old('client_address_id', $addresses->count() === 1 ? $address->id : null) == $address->id)>
							{{ ($address->city->name ?? '') . ', ' . ($address->area->name ?? '') . ' - ' . ($address->address ?? '') }}
						</option>
					@endforeach
				</select>
				<div class="text-sm text-gray-600">
					<a href="{{ route('client.addresses.create') }}" target="_blank" class="text-primary hover:underline inline-flex items-center gap-1">
						<i class="bi bi-plus-circle"></i>
						{{ app()->getLocale() === 'ar' ? 'إضافة عنوان جديد' : 'Add New Address' }}
					</a>
				</div>
			@endif
			@error('client_address_id')
				<p class="mt-1 text-sm text-red-600">{{ $message }}</p>
			@enderror
		</div>

		<!-- Medical Conditions -->
		<div class="bg-white rounded-lg shadow-sm border border-gray-200 p-6 mb-6">
			<h3 class="text-lg font-semibold text-gray-800 mb-4">
				{{ app()->getLocale() === 'ar' ? 'الحالات الطبية' : 'Medical Conditions' }}
			</h3>
			<div class="grid grid-cols-2 md:grid-cols-4 gap-4">
				<label class="flex items-center gap-2 cursor-pointer">
					<input type="checkbox" name="pregnant" value="1" class="w-4 h-4 text-primary border-gray-300 rounded focus:ring-primary">
					<span class="text-sm text-gray-700">{{ app()->getLocale() === 'ar' ? 'حامل' : 'Pregnant' }}</span>
				</label>
				<label class="flex items-center gap-2 cursor-pointer">
					<input type="checkbox" name="diabetic" value="1" class="w-4 h-4 text-primary border-gray-300 rounded focus:ring-primary">
					<span class="text-sm text-gray-700">{{ app()->getLocale() === 'ar' ? 'مريض سكر' : 'Diabetic' }}</span>
				</label>
				<label class="flex items-center gap-2 cursor-pointer">
					<input type="checkbox" name="heart_patient" value="1" class="w-4 h-4 text-primary border-gray-300 rounded focus:ring-primary">
					<span class="text-sm text-gray-700">{{ app()->getLocale() === 'ar' ? 'مريض قلب' : 'Heart Patient' }}</span>
				</label>
				<label class="flex items-center gap-2 cursor-pointer">
					<input type="checkbox" name="high_blood_pressure" value="1" class="w-4 h-4 text-primary border-gray-300 rounded focus:ring-primary">
					<span class="text-sm text-gray-700">{{ app()->getLocale() === 'ar' ? 'مريض  ضغط' : 'High Blood Pressure' }}</span>
				</label>
			</div>
		</div>

		<!-- Notes -->
		<div class="bg-white rounded-lg shadow-sm border border-gray-200 p-6 mb-6">
			<label for="note" class="block text-sm font-medium text-gray-700 mb-2">
				{{ app()->getLocale() === 'ar' ? 'ملاحظات إضافية' : 'Additional Notes' }}
				<span class="text-gray-500 text-xs">({{ app()->getLocale() === 'ar' ? 'اختياري' : 'Optional' }})</span>
			</label>
			<textarea
				id="note"
				name="note"
				rows="3"
				class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary focus:border-primary"
				placeholder="{{ app()->getLocale() === 'ar' ? 'أضف أي ملاحظات إضافية...' : 'Add any additional notes...' }}"
			>{{ old('note') }}</textarea>
		</div>

		<!-- Prescription Images -->
		<div class="bg-white rounded-lg shadow-sm border border-gray-200 p-6 mb-6">
			<h3 class="text-lg font-semibold text-gray-800 mb-4">
				{{ app()->getLocale() === 'ar' ? 'صور الروشتة الطبية' : 'Prescription Images' }}
				<span class="text-gray-500 text-sm font-normal">({{ app()->getLocale() === 'ar' ? 'اختياري' : 'Optional' }})</span>
			</h3>
			<p class="text-sm text-gray-600 mb-4">
				{{ app()->getLocale() === 'ar'
                    ? 'ارفع صور الروشتة الطبية ليسهل على الصيدليات تجهيز الأدوية بدقة'
                    : 'Upload prescription images to help pharmacies prepare medicines accurately' }}
			</p>
			<x-photo-upload id="images" name="images[]" multiple />
			@error('images.*')
			<p class="mt-1 text-sm text-red-600">{{ $message }}</p>
			@enderror
		</div>

		<!-- OR Separator -->
		<div class="flex items-center gap-4 mb-6">
			<div class="flex-1 border-t border-gray-300"></div>
			<span class="text-gray-500 font-semibold">{{ app()->getLocale() === 'ar' ? 'أو' : 'OR' }}</span>
			<div class="flex-1 border-t border-gray-300"></div>
		</div>

		@include('client.medicine-requests.partials.medicine-picker')

		<!-- Submit -->
		<div class="flex items-center justify-end gap-4">
			<a href="{{ route('client.dashboard') }}" class="px-6 py-3 text-gray-700 bg-white border border-gray-300 rounded-lg hover:bg-gray-50 transition duration-200">
				{{ app()->getLocale() === 'ar' ? 'إلغاء' : 'Cancel' }}
			</a>
			<button
				type="submit"
				class="px-6 py-3 bg-green-600 text-white rounded-lg hover:bg-green-700 transition duration-200 font-medium"
			>
				<i class="bi bi-send me-2"></i>
				{{ app()->getLocale() === 'ar' ? 'إرسال الطلب' : 'Submit Request' }}
			</button>
		</div>
		<input type="hidden" name="type" value="medicine">
	</form>
</div>
@endsection
