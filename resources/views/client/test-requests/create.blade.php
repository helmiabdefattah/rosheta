@extends('client.layouts.dashboard')
@php
    $isTest = $type === 'test';
@endphp

@section('title', app()->getLocale() === 'ar'
    ? ($isTest ? ' طلب تحاليل' : ' طلب أشعة')
    : ($isTest ? ' Test Request' : ' radiology request')
)

@section('page-title', app()->getLocale() === 'ar'
    ? ($isTest ? ' طلب تحاليل طبية' : ' طلب أشعة')
    : ($isTest ? ' Medical Test Request' : ' radiology request')
)

@section('page-description', app()->getLocale() === 'ar'
    ? ($isTest ? 'أضف فحوصات طبية أو ارفع صور الروشتة' : 'أضف فحوصات أشعة أو ارفع صور الطلب')
    : ($isTest ? 'Add medical tests or upload prescription images' : 'Add radiology tests or upload request images')
)

@section('page-description', app()->getLocale() === 'ar' ? 'أضف فحوصات طبية أو ارفع صور الروشتة' : 'Add medical tests or upload prescription images')

@section('content')
<div class="max-w-4xl mx-auto">
    <form method="POST" action="{{ route('client.test-requests.store', $type) }}" enctype="multipart/form-data" id="testRequestForm">
        @csrf

        @if(isset($laboratory) && $laboratory)
            <!-- Selected Laboratory Info (Read-only) -->
            <div class="bg-blue-50 border border-blue-200 rounded-lg p-6 mb-6">
                <h3 class="text-lg font-semibold text-blue-900 mb-4">
                    {{ app()->getLocale() === 'ar' ? 'المختبر المحدد' : 'Selected Laboratory' }}
                </h3>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-sm font-medium text-blue-800 mb-1">
                            {{ app()->getLocale() === 'ar' ? 'اسم المختبر' : 'Laboratory Name' }}
                        </label>
                        <p class="text-blue-900 font-semibold">{{ $laboratory->name }}</p>
                    </div>
                    @if($laboratory->phone)
                        <div>
                            <label class="block text-sm font-medium text-blue-800 mb-1">
                                {{ app()->getLocale() === 'ar' ? 'الهاتف' : 'Phone' }}
                            </label>
                            <p class="text-blue-900">{{ $laboratory->phone }}</p>
                        </div>
                    @endif
                    @if($laboratory->area)
                        <div>
                            <label class="block text-sm font-medium text-blue-800 mb-1">
                                {{ app()->getLocale() === 'ar' ? 'الموقع' : 'Location' }}
                            </label>
                            <p class="text-blue-900">
                                {{ app()->getLocale() === 'ar' ? $laboratory->area->name_ar : $laboratory->area->name }}
                                @if($laboratory->area->city)
                                    , {{ app()->getLocale() === 'ar' ? $laboratory->area->city->name_ar : $laboratory->area->city->name }}
                                @endif
                            </p>
                        </div>
                    @endif
                    @if($laboratory->address)
                        <div>
                            <label class="block text-sm font-medium text-blue-800 mb-1">
                                {{ app()->getLocale() === 'ar' ? 'العنوان' : 'Address' }}
                            </label>
                            <p class="text-blue-900">{{ $laboratory->address }}</p>
                        </div>
                    @endif
                </div>
                <input type="hidden" name="laboratory_id" value="{{ $laboratory->id }}">
            </div>
        @endif

        <!-- Home Visit Option -->
        @if($type == 'test')
        <div class="bg-white rounded-lg shadow-sm border border-gray-200 p-6 mb-6">
            <div class="flex items-center gap-3">
                <input
                    type="checkbox"
                    id="requires_home_visit"
                    name="requires_home_visit"
                    value="1"
                    class="w-5 h-5 text-primary border-gray-300 rounded focus:ring-primary"
                >
                <label for="requires_home_visit" class="text-lg font-semibold text-gray-800 cursor-pointer">
                    {{ app()->getLocale() === 'ar' ? 'أحتاج إلى زيارة منزلية لإجراء التحاليل' : 'I need a home visit for the tests' }}
                </label>
            </div>
            <p class="text-sm text-gray-600 mt-2 ms-8">
                {{ app()->getLocale() === 'ar'
                    ? 'سيتم طلب عنوان التوصيل في حالة اختيار زيارة منزلية'
                    : 'Delivery address will be required if home visit is selected' }}
            </p>
        </div>
        @endif
        <!-- Address Selection (conditional) -->
        <div id="addressSection" class="bg-white rounded-lg shadow-sm border border-gray-200 p-6 mb-6" style="display: none;">
            <label for="client_address_id" class="block text-sm font-medium text-gray-700 mb-2">
                {{ app()->getLocale() === 'ar' ? 'اختر عنوان التوصيل' : 'Select Delivery Address' }}
                <span class="text-red-500">*</span>
            </label>
            @if($addresses->isEmpty())
                <div class="mb-4 p-4 bg-orange-50 border border-orange-200 rounded-lg">
                    <p class="text-sm text-orange-800 mb-3">
                        {{ app()->getLocale() === 'ar'
                            ? 'لا توجد عناوين. يرجى إضافة عنوان جديد أولاً.'
                            : 'No addresses found. Please add a new address first.' }}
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
                >
                    <option value="">{{ app()->getLocale() === 'ar' ? 'اختر عنوانًا' : 'Select an address' }}</option>
                    @foreach($addresses as $address)
                        <option value="{{ $address->id }}">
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

        <!-- Insurance Company -->
        <div class="bg-white rounded-lg shadow-sm border border-gray-200 p-6 mb-6">
            <label for="insurance_company" class="block text-sm font-medium text-gray-700 mb-2">
                {{ app()->getLocale() === 'ar' ? 'شركة التأمين' : 'Insurance Company' }}
                <span class="text-gray-500 text-xs">({{ app()->getLocale() === 'ar' ? 'اختياري' : 'Optional' }})</span>
            </label>
            <div class="space-y-2">
                @php
                    $client = Auth::guard('client')->user();
                @endphp
                @if($client->insuranceCompany)
                    <div class="mb-2 p-3 bg-gray-50 rounded-lg border border-gray-200">
                        <p class="text-sm text-gray-700">
                            <span class="font-medium">{{ app()->getLocale() === 'ar' ? 'الحالية:' : 'Current:' }}</span>
                            {{ app()->getLocale() === 'ar'
                                ? ($client->insuranceCompany->name_ar ?? $client->insuranceCompany->name)
                                : $client->insuranceCompany->name }}
                        </p>
                    </div>
                @endif
                <select
                    id="insurance_company_id"
                    name="insurance_company_id"
                    class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary focus:border-primary transition duration-200 outline-none"
                >
                    <option value="">{{ app()->getLocale() === 'ar' ? 'استخدام الحالية' : 'Use Current' }}</option>
                    @foreach($insuranceCompanies ?? [] as $company)
                        <option value="{{ $company->id }}" {{ old('insurance_company_id') == $company->id ? 'selected' : '' }}>
                            {{ app()->getLocale() === 'ar' ? ($company->name_ar ?? $company->name) : $company->name }}
                        </option>
                    @endforeach
                    <option value="new">{{ app()->getLocale() === 'ar' ? '+ إضافة شركة جديدة' : '+ Add New Company' }}</option>
                </select>
                <div id="new_insurance_company_container" style="display: none;">
                    <input
                        type="text"
                        id="insurance_company_name"
                        name="insurance_company_name"
                        value="{{ old('insurance_company_name') }}"
                        class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary focus:border-primary transition duration-200 outline-none mt-2"
                        placeholder="{{ app()->getLocale() === 'ar' ? 'أدخل اسم شركة التأمين' : 'Enter insurance company name' }}"
                    >
                </div>
            </div>
            <p class="mt-1 text-xs text-gray-500">
                {{ app()->getLocale() === 'ar'
                    ? 'إذا لم تختر شركة تأمين، سيتم استخدام شركة التأمين الحالية الخاصة بك'
                    : 'If you don\'t select an insurance company, your current insurance company will be used' }}
            </p>
            @error('insurance_company_id')
                <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
            @enderror
            @error('insurance_company_name')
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
                    <input
                        type="checkbox"
                        name="pregnant"
                        value="1"
                        class="w-4 h-4 text-primary border-gray-300 rounded focus:ring-primary"
                    >
                    <span class="text-sm text-gray-700">{{ app()->getLocale() === 'ar' ? 'حامل' : 'Pregnant' }}</span>
                </label>
                <label class="flex items-center gap-2 cursor-pointer">
                    <input
                        type="checkbox"
                        name="diabetic"
                        value="1"
                        class="w-4 h-4 text-primary border-gray-300 rounded focus:ring-primary"
                    >
                    <span class="text-sm text-gray-700">{{ app()->getLocale() === 'ar' ? 'مريض سكر' : 'Diabetic' }}</span>
                </label>
                <label class="flex items-center gap-2 cursor-pointer">
                    <input
                        type="checkbox"
                        name="heart_patient"
                        value="1"
                        class="w-4 h-4 text-primary border-gray-300 rounded focus:ring-primary"
                    >
                    <span class="text-sm text-gray-700">{{ app()->getLocale() === 'ar' ? 'مريض قلب' : 'Heart Patient' }}</span>
                </label>
                <label class="flex items-center gap-2 cursor-pointer">
                    <input
                        type="checkbox"
                        name="high_blood_pressure"
                        value="1"
                        class="w-4 h-4 text-primary border-gray-300 rounded focus:ring-primary"
                    >
                    <span class="text-sm text-gray-700">{{ app()->getLocale() === 'ar' ? 'مريض  ضغط' : 'High Blood Pressure' }}</span>
                </label>
            </div>
        </div>

        <!-- Note Field -->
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
                    ? 'رفع صور الروشتة الطبية (اختياري إذا أضفت التحاليل يدويًا)'
                    : 'Upload prescription images (optional if you add tests manually)' }}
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

        @include('client.test-requests.partials.test-picker')

        <!-- Error Message -->
        @error('tests')
            <div class="bg-red-50 border border-red-200 rounded-lg p-4 mb-6">
                <p class="text-sm text-red-800">{{ $message }}</p>
            </div>
        @enderror
        @error('error')
            <div class="bg-red-50 border border-red-200 rounded-lg p-4 mb-6">
                <p class="text-sm text-red-800">{{ $message }}</p>
            </div>
        @enderror

        <!-- Submit Button -->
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
        <input type="hidden" name="type" value="{{ $type }}">

    </form>
</div>
@endsection

@push('scripts')
<script>
    (function($) {
        'use strict';

        const locale = '{{ app()->getLocale() }}';
        const isArabic = locale === 'ar';

        // Wait for DOM to be ready
        $(document).ready(function() {
                    // Toggle address section based on home visit checkbox
            $('#requires_home_visit').on('change', function() {
                if ($(this).is(':checked')) {
                    $('#addressSection').slideDown();
                    const addressSelect = $('#client_address_id');
                    if (addressSelect.length) {
                        addressSelect.prop('required', true);
                    }
                } else {
                    $('#addressSection').slideUp();
                    const addressSelect = $('#client_address_id');
                    if (addressSelect.length) {
                        addressSelect.prop('required', false);
                    }
                }
            });

            // Reload page when returning from address creation (if address was added)
            window.addEventListener('focus', function() {
                // Check if we're returning from address creation
                if (sessionStorage.getItem('addressAdded') === 'true') {
                    sessionStorage.removeItem('addressAdded');
                    location.reload();
                }
            });

            // Mark when user clicks to add address
            $(document).on('click', 'a[href*="addresses/create"]', function() {
                sessionStorage.setItem('addressAdded', 'true');
            });

            // Handle insurance company selection
            $('#insurance_company_id').on('change', function() {
                const container = $('#new_insurance_company_container');
                const nameInput = $('#insurance_company_name');

                if ($(this).val() === 'new') {
                    container.slideDown();
                    nameInput.prop('required', false);
                    $(this).val(''); // Clear the select value
                } else {
                    container.slideUp();
                    nameInput.val('').prop('required', false);
                }
            });

            // Initialize insurance company field if old input exists
            @if(old('insurance_company_name'))
                $('#insurance_company_id').val('new').trigger('change');
            @endif

            // Form validation
            $('#testRequestForm').on('submit', function(e) {
                if ($('#requires_home_visit').is(':checked')) {
                    const addressSelect = $('#client_address_id');
                    if (addressSelect.length && !addressSelect.val()) {
                        e.preventDefault();

                        alert(isArabic
                            ? 'الرجاء اختيار عنوان التوصيل'
                            : 'Please select a delivery address'
                        );

                        return false;
                    }
                }
            });
        });
    })(jQuery);
</script>
@endpush

