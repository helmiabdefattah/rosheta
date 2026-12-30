{{-- Each provider sees the offer form inside its own panel (it used to show pharmacists the admin menu). --}}
@extends(auth()->user()?->laboratory_id ? 'laboratories.layouts.dashboard' : (auth()->user()?->pharmacy_id ? 'pharmacies.layouts.dashboard' : 'admin.layouts.admin'))

@section('title', app()->getLocale() === 'ar' ? 'إنشاء عرض' : 'Create Offer')
@section('page-title', app()->getLocale() === 'ar' ? 'تقديم عرض سعر' : 'Send a price offer')

@section('page-description', app()->getLocale() === 'ar' ? 'إنشاء عرض جديد للطلب' : 'Create a new offer for the request')

@push('styles')
    {{-- The RTL build in Arabic, so arrows, paddings and alignment mirror correctly. --}}
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap{{ app()->getLocale() === 'ar' ? '.rtl' : '' }}.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
    <style>
        /* Phones: each offer line becomes a labelled card instead of a squeezed
           7-column table row, so names, units and prices stay readable. */
        @media (max-width: 640px) {
            #offerLinesContainer table thead { display: none; }
            #offerLinesContainer table, #offerLinesContainer tbody { display: block; width: 100%; }
            #offerLinesContainer tr.offer-line, #offerLinesContainer tbody > tr {
                display: block; border: 1px solid #e2e8f0; border-radius: 12px; padding: 10px 12px;
                margin-bottom: 12px; background: #fff; box-shadow: 0 1px 2px rgba(15, 23, 42, .05);
            }
            #offerLinesContainer tbody > tr > td {
                display: flex; align-items: center; justify-content: space-between; gap: 12px;
                border: 0; padding: 6px 0; text-align: start !important; width: 100% !important;
            }
            #offerLinesContainer tbody > tr > td::before {
                content: attr(data-label); flex: 0 0 38%; font-size: 12px; font-weight: 600; color: #64748b;
            }
            #offerLinesContainer tbody > tr > td[data-label=""]::before { content: none; }
            #offerLinesContainer tbody > tr > td > * { flex: 1 1 auto; min-width: 0; }
            #offerLinesContainer tbody > tr > td .offer-price { font-weight: 700; font-size: 1rem; }
            #offerLinesContainer tbody > tr > td:last-child .btn { flex: 1; }
            /* The medicine name gets its own full-width row. */
            #offerLinesContainer tbody > tr > td:first-child { flex-wrap: wrap; }
            #offerLinesContainer tbody > tr > td:first-child::before { flex-basis: 100%; }
            #offerLinesContainer tbody > tr > td:first-child > * { flex-basis: 100%; }
        }
        /* A medicine line on phones: name on top, then quantity, unit and price side by side. */
        @media (max-width: 640px) {
            #offerLinesContainer tbody > tr.offer-line {
                display: grid; grid-template-columns: 4.5rem 1fr 1fr; gap: 6px 8px; position: relative; padding: 4px 12px 12px;
            }
            #offerLinesContainer tbody > tr.offer-line > td { display: block; padding: 0; }
            #offerLinesContainer tbody > tr.offer-line > td::before { display: block; }
            #offerLinesContainer tbody > tr.offer-line > td:first-child { grid-column: 1 / -1; }
            #offerLinesContainer tbody > tr.offer-line > td:first-child::before { line-height: 2.75rem; }
            #offerLinesContainer tbody > tr.offer-line > .line-form { display: none; }
            #offerLinesContainer tbody > tr.offer-line > .line-official { grid-column: 1 / -1; font-size: 13px; }
            #offerLinesContainer tbody > tr.offer-line > .line-official::before { display: inline; margin-inline-end: 6px; }
            /* The directions sit under their medicine as one card. */
            #offerLinesContainer tbody > tr.offer-line:has(+ .offer-directions) { margin-bottom: 0; border-bottom: 0; border-end-start-radius: 0; border-end-end-radius: 0; }
            #offerLinesContainer tbody > tr.offer-directions { border-top: 0; border-start-start-radius: 0; border-start-end-radius: 0; }
            #offerLinesContainer tbody > tr.offer-directions > td { display: block; }
            #offerLinesContainer tbody > tr.offer-line > td:last-child { position: absolute; top: 4px; inset-inline-end: 8px; width: auto !important; }
        }
        /* The total and the send button stay in view while pricing. */
        .offer-submit-bar {
            position: sticky; bottom: -1rem; z-index: 20; background: #fff; border: 1px solid #ccfbf1;
            border-radius: 12px; box-shadow: 0 -4px 16px rgba(15, 23, 42, .10); padding: 10px 14px;
        }
        /* A refused field scrolls clear of that bar. */
        #offerForm :is(input, select, textarea) { scroll-margin-block: 7rem; }
        summary.card-header { cursor: pointer; }
        .offer-directions summary { cursor: pointer; line-height: 2.75rem; font-weight: 600; color: #0f766e; }
        /* Medicine names (mostly English) take their own direction inside Arabic pages. */
        .select2-selection__rendered, .select2-results__option { unicode-bidi: plaintext; text-align: start; }
        :root {
            --primary: #0f766e;
            --primary-dark: #0f766e;
            --primary-light: #ccfbf1;
            --secondary: #ff4081;
            --success: #4caf50;
            --warning: #ff9800;
            --danger: #f44336;
            --gray-50: #fafafa;
            --gray-100: #f5f5f5;
            --gray-200: #eeeeee;
            --gray-300: #e0e0e0;
            --gray-400: #bdbdbd;
            --gray-500: #9e9e9e;
            --gray-600: #757575;
            --gray-700: #616161;
            --gray-800: #424242;
            --gray-900: #212121;
            --border-radius: 8px;
            --shadow-sm: 0 1px 2px 0 rgba(0, 0, 0, 0.05);
            --shadow: 0 1px 3px 0 rgba(0, 0, 0, 0.1), 0 1px 2px 0 rgba(0, 0, 0, 0.06);
            --shadow-md: 0 4px 6px -1px rgba(0, 0, 0, 0.1), 0 2px 4px -1px rgba(0, 0, 0, 0.06);
            --shadow-lg: 0 10px 15px -3px rgba(0, 0, 0, 0.1), 0 4px 6px -2px rgba(0, 0, 0, 0.05);
        }

        .text-muted {
            color: var(--gray-600) !important;
        }

        .card {
            border: none;
            border-radius: var(--border-radius);
            box-shadow: var(--shadow);
            transition: all 0.3s ease;
            background: white;
            overflow: hidden;
        }

        .card:hover {
            box-shadow: var(--shadow-md);
            transform: translateY(-2px);
        }

        .card-header {
            background: #0f766e;
            color: white;
            font-weight: 600;
            border: none;
            padding: 1rem 1.5rem;
        }

        .card-body {
            padding: 1.5rem;
        }

        .btn {
            border-radius: 6px;
            font-weight: 500;
            padding: 0.5rem 1rem;
            transition: all 0.2s ease;
            border: none;
            box-shadow: var(--shadow-sm);
        }

        .btn:hover {
            transform: translateY(-1px);
            box-shadow: var(--shadow);
        }

        .btn-primary {
            background: #0f766e;
            border-color: #0f766e;
        }

        .btn-primary:hover {
            background: #0f766e;
            border-color: #0f766e;
        }

        .btn-success {
            background: #15803d;
        }

        .btn-success:hover {
            background: linear-gradient(135deg, #388e3c 0%, #2e7d32 100%);
        }

        .btn-danger {
            background: linear-gradient(135deg, var(--danger) 0%, #d32f2f 100%);
        }

        .btn-danger:hover {
            background: linear-gradient(135deg, #d32f2f 0%, #c62828 100%);
        }

        .btn-secondary {
            background: var(--gray-600);
        }

        .btn-secondary:hover {
            background: linear-gradient(135deg, var(--gray-600) 0%, var(--gray-700) 100%);
        }

        .form-label {
            font-weight: 500;
            color: var(--gray-700);
            margin-bottom: 0.5rem;
        }

        .form-control, .form-select {
            border-radius: 6px;
            border: 1px solid var(--gray-300);
            padding: 0.5rem 0.75rem;
            transition: all 0.2s ease;
            box-shadow: var(--shadow-sm);
        }

        .form-control:focus, .form-select:focus {
            border-color: #0f766e;
            box-shadow: 0 0 0 3px rgba(13, 148, 136, 0.1);
        }

        .form-control[readonly] {
            background-color: var(--gray-100);
            color: var(--gray-600);
        }

        .table {
            border-radius: var(--border-radius);
            overflow: hidden;
            box-shadow: var(--shadow-sm);
        }

        .table thead th {
            background: #ccfbf1;
            color: #0f766e;
            font-weight: 600;
            border: none;
            padding: 0.75rem 1rem;
        }

        .table tbody tr {
            transition: all 0.2s ease;
        }

        .table tbody tr:hover {
            background-color: rgba(13, 148, 136, 0.05);
        }

        .table tbody td {
            padding: 0.75rem 1rem;
            border-color: var(--gray-200);
            vertical-align: middle;
        }

        .thumbnail-selected {
            border: 2px solid #0f766e !important;
            box-shadow: 0 0 0 2px #ccfbf1;
        }

        .image-container {
            position: relative;
            max-width: 100%;
            padding-top: 75%; /* 4:3 aspect */
            background: linear-gradient(135deg, var(--gray-100) 0%, var(--gray-200) 100%);
            border-radius: var(--border-radius);
            overflow: hidden;
            box-shadow: var(--shadow-sm);
        }

        .image-container img {
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            object-fit: contain;
        }

        .nav-arrow {
            position: absolute;
            top: 50%;
            transform: translateY(-50%);
            background: rgba(15, 118, 110, 0.9);
            color: #fff;
            border: none;
            padding: 0.75rem;
            border-radius: 50%;
            cursor: pointer;
            width: 40px;
            height: 40px;
            display: flex;
            align-items: center;
            justify-content: center;
            transition: all 0.2s ease;
            z-index: 10;
        }

        .nav-arrow:hover {
            background: #0f766e;
            transform: translateY(-50%) scale(1.1);
        }

        .nav-left { left: 1rem; }
        .nav-right { right: 1rem; }

        .img-thumbnail {
            border-radius: 6px;
            transition: all 0.2s ease;
            border: 2px solid var(--gray-300);
        }

        .img-thumbnail:hover {
            border-color: #ccfbf1;
            transform: scale(1.05);
        }

        .alert {
            border: none;
            border-radius: var(--border-radius);
            box-shadow: var(--shadow-sm);
        }

        .alert-danger {
            background: linear-gradient(135deg, #ffebee 0%, #ffcdd2 100%);
            color: var(--danger);
            border-left: 4px solid var(--danger);
        }

        .text-danger {
            color: var(--danger) !important;
        }

        .select2-container--default .select2-selection--single {
            border: 1px solid var(--gray-300);
            border-radius: 6px;
            height: 38px;
            box-shadow: var(--shadow-sm);
        }

        .select2-container--default .select2-selection--single:focus {
            border-color: #0f766e;
            box-shadow: 0 0 0 3px rgba(13, 148, 136, 0.1);
        }

        .select2-container--default .select2-selection--single .select2-selection__rendered {
            line-height: 36px;
            padding-left: 12px;
        }

        .select2-container--default .select2-selection--single .select2-selection__arrow {
            height: 36px;
        }

        .total-price-container {
            background: linear-gradient(135deg, var(--gray-50) 0%, var(--gray-100) 100%);
            border-radius: var(--border-radius);
            padding: 1rem 1.5rem;
        }

        #total_price {
            font-size: 1.35rem;
            font-weight: 700;
            color: #0f766e;
            background: transparent;
            border: none;
            width: 5.5rem;
        }

        .offer-line-card {
            background: linear-gradient(135deg, #f8f9fa 0%, #e9ecef 100%);
            border-radius: var(--border-radius);
            border-left: 4px solid #0f766e;
            transition: all 0.3s ease;
        }

        .offer-line-card:hover {
            background: linear-gradient(135deg, #e9ecef 0%, #dee2e6 100%);
            transform: translateX(5px);
        }

        /* Custom scrollbar */
        ::-webkit-scrollbar {
            width: 6px;
            height: 6px;
        }

        ::-webkit-scrollbar-track {
            background: var(--gray-100);
            border-radius: 3px;
        }

        ::-webkit-scrollbar-thumb {
            background: var(--gray-400);
            border-radius: 3px;
        }

        ::-webkit-scrollbar-thumb:hover {
            background: var(--gray-500);
        }

        /* Animation for cards appearing */
        @keyframes fadeInUp {
            from {
                opacity: 0;
                transform: translateY(20px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .card {
            animation: fadeInUp 0.5s ease;
        }

        /* Responsive adjustments */
        @media (max-width: 768px) {
            .card-body {
                padding: 1rem;
            }

            .btn {
                padding: 0.4rem 0.8rem;
                font-size: 0.9rem;
            }

            .nav-arrow {
                padding: 0.5rem;
                width: 35px;
                height: 35px;
            }
        }
        /* Add these styles to your existing CSS */
        .offer-line-row td {
            padding: 0.75rem 0.5rem;
            vertical-align: middle;
        }

        .offer-line-row .form-control,
        .offer-line-row .form-select {
            border-radius: 4px;
            font-size: 0.875rem;
        }

        .offer-line-row .btn-sm {
            padding: 0.25rem 0.5rem;
            font-size: 0.8rem;
        }

        .table-hover .offer-line-row:hover {
            background-color: rgba(13, 148, 136, 0.04) !important;
        }

        /* Ensure Select2 dropdowns look good in table */
        .select2-container--default .select2-selection--single {
            border: 1px solid #dee2e6;
            border-radius: 4px;
            height: 32px;
        }

        .select2-container--default .select2-selection--single .select2-selection__rendered {
            line-height: 30px;
            font-size: 0.875rem;
        }

        .select2-container--default .select2-selection--single .select2-selection__arrow {
            height: 30px;
        }

        /* Type indicator */
        .request-type-badge {
            font-size: 0.75rem;
            padding: 0.25rem 0.75rem;
            border-radius: 12px;
            font-weight: 600;
            text-transform: uppercase;
        }

        .request-type-medicine {
            background: linear-gradient(135deg, #4caf50 0%, #388e3c 100%);
            color: white;
        }

        .request-type-test {
            background: linear-gradient(135deg, #2196f3 0%, #1976d2 100%);
            color: white;
        }

        .readonly-field {
            background-color: var(--gray-100);
            color: var(--gray-600);
            padding: 0.5rem 0.75rem;
            border-radius: 6px;
            border: 1px solid var(--gray-300);
            min-height: 38px;
            display: flex;
            align-items: center;
        }

        /* Tab styling */
        .nav-tabs {
            border-bottom: 2px solid #dee2e6;
        }

        .nav-tabs .nav-link {
            border: none;
            border-bottom: 3px solid transparent;
            color: #6c757d;
            font-weight: 500;
            padding: 0.75rem 1.5rem;
        }

        .nav-tabs .nav-link:hover {
            border-color: #0f766e;
            color: #0f766e;
        }

        .nav-tabs .nav-link.active {
            color: #0f766e;
            background-color: transparent;
            border-color: #0f766e;
            border-bottom-color: #0f766e;
        }
    </style>
@endpush

@section('content')
    @php $isAr = app()->getLocale() === 'ar'; @endphp

    @if(session('error'))
        <div class="alert alert-danger">{{ session('error') }}</div>
    @endif

    <!-- Tabs Navigation (providers only have the form) -->
    @if(auth()->user()->is_admin)
    <ul class="nav nav-tabs mb-4" id="offersTab" role="tablist">
        <li class="nav-item" role="presentation">
            <button class="nav-link active" id="create-offer-tab" data-bs-toggle="tab" data-bs-target="#create-offer" type="button" role="tab" aria-controls="create-offer" aria-selected="true">
                {{ app()->getLocale() === 'ar' ? 'إنشاء عرض جديد' : 'Create New Offer' }}
            </button>
        </li>
            <li class="nav-item" role="presentation">
                <button class="nav-link" id="existing-offers-tab" data-bs-toggle="tab" data-bs-target="#existing-offers" type="button" role="tab" aria-controls="existing-offers" aria-selected="false">
                    {{ app()->getLocale() === 'ar' ? 'العروض الموجودة' : 'Existing Offers' }}
                    @if($existingOffers->count() > 0)
                        <span class="badge bg-primary ms-2">{{ $existingOffers->count() }}</span>
                    @endif
                </button>
            </li>
    </ul>
    @endif

    <!-- Tabs Content -->
    <div class="tab-content" id="offersTabContent">
        <!-- Create Offer Tab -->
        <div class="tab-pane fade show active" id="create-offer" role="tabpanel" aria-labelledby="create-offer-tab">
            <form id="offerForm" action="{{ route('offers.store') }}" method="POST">
                @csrf
                <input type="hidden" name="client_request_id" value="{{ $clientRequest->id }}">

                @if($clientRequest->type === 'medicine' && auth()->user()->pharmacy_id)
                    <input type="hidden" name="pharmacy_id" value="{{ auth()->user()->pharmacy_id }}">
                    <p class="mb-3 text-slate-700">
                        <strong>{{ $isAr ? 'طلب' : 'Request' }} #{{ $clientRequest->id }}</strong>
                        @foreach(array_filter([$clientRequest->client?->name, $clientRequest->address?->address, $clientRequest->address?->area?->name, $clientRequest->address?->city?->name]) as $part)
                            · <bdi>{{ $part }}</bdi>
                        @endforeach
                    </p>
                @else
                <!-- Offer Details Card -->
                <div class="card mb-4 {{ auth()->user()->is_admin || ($clientRequest->client_address_id != null || $clientRequest->insuranceCompany) ? '' : 'd-none' }}">
                    <div class="card-header d-flex justify-content-between align-items-center">
                        <span>{{ app()->getLocale() === 'ar' ? 'تفاصيل العرض' : 'Offer Details' }}</span>

                    </div>
                    <div class="card-body row g-3">
                        <!-- Client Request Display (Readonly) -->
                        <div class="col-md-6 ">
                            <div class="form-label">{{ app()->getLocale() === 'ar' ? 'طلب العميل' : 'Client Request' }}</div>
                            <div class="readonly-field">
                                <div class="d-flex justify-content-between align-items-center w-100">
                                <span>
                                    {{ $isAr ? 'طلب' : 'Request' }} #{{ $clientRequest->id }} - {{ $clientRequest->client->name ?? 'N/A' }}
                                </span>
                                    <span class="badge {{ in_array($clientRequest->type, ['test', 'radiology']) ? 'bg-info' : 'bg-success' }}">
                                    {{ ['test' => $isAr ? 'تحاليل' : 'Tests', 'radiology' => $isAr ? 'أشعة' : 'Radiology'][$clientRequest->type] ?? ($isAr ? 'أدوية' : 'Medicine') }}
                                </span>
                                </div>
                            </div>
                        </div>

                        <!-- Pharmacy/Laboratory Selection -->
                        <div class="col-md-6 ">
                            @if(in_array($clientRequest->type, ['test', 'radiology']))                            <!-- Laboratory Selection for Tests -->
                            <label for="laboratory_id" class="form-label">{{ app()->getLocale() === 'ar' ? 'المعمل' : 'Laboratory' }} <span class="text-danger">*</span></label>
                            @if(auth()->user()->laboratory_id)
                                <input type="hidden" name="laboratory_id" value="{{ auth()->user()->laboratory_id }}">
                                <div class="readonly-field">
                                    {{ auth()->user()->laboratory->name ?? 'N/A' }}
                                </div>
                            @else
                                <select name="laboratory_id" id="laboratory_id" class="form-select select2" required>
                                    <option value="">{{ app()->getLocale() === 'ar' ? 'اختر معمل' : 'Select a laboratory' }}</option>
                                    @foreach($laboratories as $id => $name)
                                        <option value="{{ $id }}" {{ old('laboratory_id') == $id ? 'selected' : '' }}>{{ $name }}</option>
                                    @endforeach
                                </select>
                            @endif
                            @error('laboratory_id')
                            <div class="text-danger small">{{ $message }}</div>
                            @enderror
                            @else
                                <!-- Pharmacy Selection for Medicines -->
                                <label for="pharmacy_id" class="form-label">{{ app()->getLocale() === 'ar' ? 'الصيدلية' : 'Pharmacy' }} <span class="text-danger">*</span></label>
                                @if(auth()->user()->pharmacy_id)
                                    <input type="hidden" name="pharmacy_id" value="{{ auth()->user()->pharmacy_id }}">
                                    <div class="readonly-field">
                                        {{ auth()->user()->pharmacy->name ?? 'N/A' }}
                                    </div>
                                @else
                                    <select name="pharmacy_id" id="pharmacy_id" class="form-select select2" required>
                                        <option value="">{{ app()->getLocale() === 'ar' ? 'اختر صيدلية' : 'Select a pharmacy' }}</option>
                                        @foreach($pharmacies as $id => $name)
                                            <option value="{{ $id }}" {{ old('pharmacy_id') == $id ? 'selected' : '' }}>{{ $name }}</option>
                                        @endforeach
                                    </select>
                                @endif
                                @error('pharmacy_id')
                                <div class="text-danger small">{{ $message }}</div>
                                @enderror
                            @endif
                        </div>

                        <!-- Client Insurance Company (Readonly) - Always show for test/radiology requests -->
                        @if(in_array($clientRequest->type, ['test', 'radiology']))
                            @php
                                $insuranceCompany = $clientRequest->insuranceCompany ?? $clientRequest->client->insuranceCompany ?? null;
                            @endphp
                            @if($insuranceCompany)
                                <div class="col-md-6">
                                    <div class="form-label">{{ app()->getLocale() === 'ar' ? 'شركة التأمين' : 'Insurance Company' }}</div>
                                    <div class="readonly-field">
                                        <div class="d-flex justify-content-between align-items-center w-100">
                                        <span>
                                            {{ app()->getLocale() === 'ar' ? ($insuranceCompany->name_ar ?? $insuranceCompany->name) : $insuranceCompany->name }}
                                        </span>
                                        </div>
                                    </div>
                                </div>
                                <!-- Insurance Supported Checkbox -->
                                <div class="col-md-6">
                                    <div class="form-label">{{ app()->getLocale() === 'ar' ? 'دعم التأمين' : 'Insurance Support' }}</div>
                                    <div class="form-check mt-2">
                                        <input
                                            class="form-check-input"
                                            type="checkbox"
                                            name="insurance_supported"
                                            id="insurance_supported"
                                            value="1"
                                            {{ old('insurance_supported') ? 'checked' : '' }}
                                        >
                                        <label class="form-check-label" for="insurance_supported">
                                            {{ app()->getLocale() === 'ar' ? 'نعم، نحن ندعم هذه الشركة' : 'Yes, we support this insurance company' }}
                                        </label>
                                    </div>
                                </div>
                            @endif
                        @endif

                            <!-- Client Address (Readonly) -->
                            <div class="col-md-6">
                                <div class="form-label">{{ app()->getLocale() === 'ar' ? 'عنوان العميل' : 'Client Address' }}</div>
                                <div class="readonly-field">
                                    <div class="d-flex flex-column w-100">
                                        <span>{{ $clientRequest->address?->address ?? (! $clientRequest->address ? 'N/A' : ($isAr ? 'العنوان التفصيلي يظهر بعد قبول العرض' : 'Street shown after acceptance')) }}</span>
                                        <small class="text-muted">
                                            {{ $clientRequest->address->city->name ?? '' }}
                                            @if(!empty($clientRequest->address->area))
                                                - {{ $clientRequest->address->area->name ?? '' }}
                                            @endif
                                        </small>
                                    </div>
                                </div>
                            </div>
                            <!-- Home Visit Options -->
                                                @if($clientRequest->client_address_id && $clientRequest->type != 'medicine')

                        <div class="col-md-6">
                                <div class="form-label">{{ app()->getLocale() === 'ar' ? 'زيارة منزلية' : 'Home Visit' }}</div>

                                <div class="form-check">
                                    <input
                                        class="form-check-input"
                                        type="radio"
                                        name="home_visit_type"
                                        id="no_home_visit"
                                        value="no_visit"
                                        checked="{{ $clientRequest->client_address_id == null ? 'checked' : '' }}"
                                    >
                                    <label class="form-check-label" for="no_home_visit">
                                        {{ app()->getLocale() === 'ar' ? 'المعمل لا يقدم زيارة منزلية' : 'Lab does not offer home visit' }}
                                    </label>
                                </div>

                                <div class="form-check mt-1">
                                    <input
                                        class="form-check-input"
                                        type="radio"
                                        name="home_visit_type"
                                        id="price"
                                        value="price"
                                    >
                                    <label class="form-check-label" for="price">
                                        {{ app()->getLocale() === 'ar' ? 'إضافة سعر' : 'Add price' }}
                                    </label>
                                </div>

                            </div>

                            <!-- Visit Price Input -->
                            <div class="col-md-6">
                                <label for="visit_price" class="form-label">
                                    {{ app()->getLocale() === 'ar' ? 'سعر الزيارة' : 'Visit Price' }}
                                </label>

                                <div class="input-group">
                                    <input
                                        type="number"
                                        min="0"
                                        step="0.01"
                                        class="form-control text-end"
                                        id="visit_price"
                                        name="visit_price"
                                        value="{{ old('visit_price', '0.00') }}"
                                        disabled
                                    >
                                    <span class="input-group-text">EGP</span>
                                </div>

                                @error('visit_price')
                                <div class="text-danger small">{{ $message }}</div>
                                @enderror
                            </div>
                                                @endif

                    </div>
                </div>
                @endif

                <!-- New visit scheduling fields - Only show for test/radiology with address -->
                @if($clientRequest->client_address_id && $clientRequest->type != 'medicine')
                    <div class="card mb-4">
                        <div class="card-header d-flex justify-content-between align-items-center">
                            <span>{{ app()->getLocale() === 'ar' ? 'جدولة الزيارة المنزلية' : 'Home Visit Scheduling' }}</span>
                        </div>
                        <div class="card-body row g-3">
                            <div class="col-md-4">
                                <label for="visit_period" class="form-label">
                                    {{ app()->getLocale() === 'ar' ? 'دورية الزيارة' : 'Visit Period' }}
                                </label>
                                <select name="visit_period" id="visit_period" class="form-select">
                                    <option value="">{{ app()->getLocale() === 'ar' ? 'اختر الدورية' : 'Select period' }}</option>
                                    <option value="daily" {{ old('visit_period') === 'daily' ? 'selected' : '' }}>
                                        {{ app()->getLocale() === 'ar' ? 'يوميًا' : 'Daily' }}
                                    </option>
                                    <option value="every_two_days" {{ old('visit_period') === 'every_two_days' ? 'selected' : '' }}>
                                        {{ app()->getLocale() === 'ar' ? 'كل يومين' : 'Every two days' }}
                                    </option>
                                    <option value="once_weekly" {{ old('visit_period') === 'once_weekly' ? 'selected' : '' }}>
                                        {{ app()->getLocale() === 'ar' ? 'مرة أسبوعيًا' : 'Once weekly' }}
                                    </option>
                                    <option value="twice_weekly" {{ old('visit_period') === 'twice_weekly' ? 'selected' : '' }}>
                                        {{ app()->getLocale() === 'ar' ? 'مرتان أسبوعيًا' : 'Twice weekly' }}
                                    </option>
                                </select>
                                @error('visit_period')
                                <div class="text-danger small">{{ $message }}</div>
                                @enderror
                            </div>
                            <div class="col-md-4">
                                <label for="visit_start_time" class="form-label">
                                    {{ app()->getLocale() === 'ar' ? 'وقت بدء الزيارة' : 'Visit Start Time' }}
                                </label>
                                <input
                                    type="time"
                                    id="visit_start_time"
                                    name="visit_start_time"
                                    class="form-control"
                                    value="{{ old('visit_start_time') }}"
                                >
                                @error('visit_start_time')
                                <div class="text-danger small">{{ $message }}</div>
                                @enderror
                            </div>
                            <div class="col-md-4">
                                <label for="visit_duration" class="form-label">
                                    {{ app()->getLocale() === 'ar' ? 'مدة الزيارة (ساعات)' : 'Visit Duration (hours)' }}
                                </label>
                                <div class="input-group">
                                    <input
                                        type="number"
                                        min="1"
                                        max="24"
                                        step="1"
                                        id="visit_duration"
                                        name="visit_duration"
                                        class="form-control text-end"
                                        value="{{ old('visit_duration') }}"
                                    >
                                    <span class="input-group-text">{{ app()->getLocale() === 'ar' ? 'ساعة' : 'hrs' }}</span>
                                </div>
                                @error('visit_duration')
                                <div class="text-danger small">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>
                    </div>
                @endif

                <!-- Request Images Card -->
                @if(!empty($clientRequest->images))
                    <div class="card mb-4">
                        <div class="card-header">{{ $isAr ? 'صور الروشتة' : 'Prescription photos' }}</div>
                        <div class="card-body">
                            <div class="image-container mb-3">
                                <button type="button" class="nav-arrow nav-left" id="prevImage" aria-label="{{ $isAr ? 'الصورة السابقة' : 'Previous photo' }}">&lt;</button>
                                <img id="currentImage"
                                     src="{{ Str::startsWith($clientRequest->images[0] ?? '', ['http://','https://'])
            ? $clientRequest->images[0]
            : 'http://' . $clientRequest->images[0] }}"
                                     alt="{{ $isAr ? 'صورة الروشتة' : 'Prescription photo' }}">
                                <button type="button" class="nav-arrow nav-right" id="nextImage" aria-label="{{ $isAr ? 'الصورة التالية' : 'Next photo' }}">&gt;</button>
                            </div>
                            <div class="d-flex gap-2 overflow-auto" id="thumbnails">
                                @foreach($clientRequest->images as $index => $image)
                                    <img
                                        src="{{ Str::startsWith($image, ['http://','https://']) ? $image : 'http://' . $image }}"
                                        class="img-thumbnail {{ $index == 0 ? 'thumbnail-selected' : '' }}"
                                        data-index="{{ $index }}"
                                        style="width:75px; cursor:pointer"
                                        alt="{{ $isAr ? 'صورة' : 'Photo' }} {{ $index + 1 }}"
                                    >
                                @endforeach

                            </div>
                            <div class="text-center mt-2" id="imageCounter">1 / {{ count($clientRequest->images) }}</div>
                        </div>
                    </div>
                @endif

                <!-- Client Request Lines Card -->
                @if($clientRequest->lines->count() > 0)
                    {{-- Closed: the offer already starts with these lines. --}}
                    <details class="card mb-4">
                        <summary class="card-header">{{ $isAr ? 'ما طلبه العميل' : 'What the client asked for' }} ({{ $clientRequest->lines->count() }})</summary>
                        <div class="card-body table-responsive">
                            <button type="button" class="btn btn-success btn-sm mb-3" id="addAllLinesBtn">{{ $isAr ? 'إرجاع كل ما طلبه العميل إلى العرض' : 'Put everything back in the offer' }}</button>
                            <table class="table table-bordered table-hover">
                                <thead class="table-light">
                                @if(in_array($clientRequest->type, ['test', 'radiology']))
                                    <tr>
                                        <th>{{ app()->getLocale() === 'ar' ? 'اسم التحليل (إنجليزي)' : 'Test Name (EN)' }}</th>
                                        <th>{{ app()->getLocale() === 'ar' ? 'اسم التحليل (عربي)' : 'Test Name (AR)' }}</th>
                                        <th>{{ app()->getLocale() === 'ar' ? 'الوصف' : 'Description' }}</th>
                                        <th>{{ app()->getLocale() === 'ar' ? 'الشروط' : 'Conditions' }}</th>
                                        <th>{{ app()->getLocale() === 'ar' ? 'الإجراءات' : 'Action' }}</th>
                                    </tr>
                                @else
                                    <tr>
                                        <th>{{ app()->getLocale() === 'ar' ? 'الدواء' : 'Medicine' }}</th>
                                        <th>{{ app()->getLocale() === 'ar' ? 'صيغة الدواء' : 'Dosage Form' }}</th>
                                        <th>{{ app()->getLocale() === 'ar' ? 'الكمية' : 'Quantity' }}</th>
                                        <th>{{ app()->getLocale() === 'ar' ? 'الوحدة' : 'Unit' }}</th>
                                        <th>{{ app()->getLocale() === 'ar' ? 'الإجراءات' : 'Action' }}</th>
                                    </tr>
                                @endif
                                </thead>
                                <tbody>
                                @foreach($clientRequest->lines as $line)
                                    @if(in_array($clientRequest->type, ['test', 'radiology']))
                                        <tr>
                                            <td>{{ $line->medicalTest->test_name_en ?? 'N/A' }}</td>
                                            <td>{{ $line->medicalTest->test_name_ar ?? 'N/A' }}</td>
                                            <td class="small">{{ Str::limit($line->medicalTest->test_description ?? '', 100) }}</td>
                                            <td class="small">{{ Str::limit($line->medicalTest->conditions ?? '', 100) }}</td>
                                            <td>
                                                <button type="button" class="btn btn-sm btn-primary add-line-btn"
                                                        data-type="{{ $clientRequest->type }}"
                                                        data-id="{{ $line->medical_test_id }}"
                                                        data-name-en="{{ $line->medicalTest->test_name_en ?? '' }}"
                                                        data-name-ar="{{ $line->medicalTest->test_name_ar ?? '' }}">
                                                    {{ app()->getLocale() === 'ar' ? 'إضافة إلى العرض' : 'Add to Offer' }}
                                                </button>
                                            </td>
                                        </tr>
                                    @else
                                        <tr>
                                            <td>{{ $line->medicine->name ?? 'N/A' }}</td>
                                            <td>{{ $line->medicine->dosage_form ?? 'N/A' }}</td>
                                            <td>{{ $line->quantity }}</td>
                                            <td>{{ \App\Models\OrderLine::unitLabel($line->unit) }}</td>
                                            <td>
                                                <button type="button" class="btn btn-sm btn-primary add-line-btn"
                                                        data-type="medicine"
                                                        data-id="{{ $line->medicine_id }}"
                                                        data-name="{{ $line->medicine->name ?? '' }}"
                                                        data-dosage="{{ $line->medicine->dosage_form ?? '' }}"
                                                        data-quantity="{{ $line->quantity }}"
                                                        data-unit="{{ $line->unit }}"
                                                        data-old-price="{{ $line->medicine->price ?? 0 }}">
                                                    {{ app()->getLocale() === 'ar' ? 'إضافة إلى العرض' : 'Add to Offer' }}
                                                </button>
                                            </td>
                                        </tr>
                                    @endif
                                @endforeach
                                </tbody>
                            </table>
                        </div>
                    </details>
                @endif

                <!-- Offer Lines Card -->
                <div class="card mb-4">
                    <div class="card-header d-flex justify-content-between align-items-center">
                <span id="offerLinesTitle">
                   {{ app()->getLocale() === 'ar' ? 'عناصر العرض' : 'Offer Items' }}

                </span>
                        <button type="button" class="btn btn-light btn-sm" id="addOfferLineBtn">{{ app()->getLocale() === 'ar' ? 'إضافة عنصر' : 'Add Line' }}</button>
                    </div>
                    @if($clientRequest->type === 'medicine' && $clientRequest->conditionLabels())
                        <div class="px-3 pt-3 fw-semibold text-danger">⚠ {{ $isAr ? 'حالة المريض' : 'Patient health' }}: {{ implode($isAr ? '، ' : ', ', $clientRequest->conditionLabels()) }}</div>
                    @endif
                    <div class="card-body" id="offerLinesContainer">
                        <div class="text-center text-muted" id="noOfferLinesMsg">{{ app()->getLocale() === 'ar' ? 'لا يوجد عناصر في العرض' : 'No offer lines added yet.' }}</div>
                    </div>
                </div>

                @if($clientRequest->type == 'medicine')
                    <div class="card mb-4">
                        <div class="card-header">{{ $isAr ? 'التوصيل والرسالة' : 'Delivery and message' }}</div>
                        <div class="card-body row g-3">
                            <div class="col-md-6">
                                <label for="visit_price" class="form-label">
                                    {{ app()->getLocale() === 'ar' ? 'سعر التوصيل' : 'Delivery fee' }} <span class="text-danger">*</span>
                                </label>

                                <div class="input-group">
                                    <input
                                        type="number"
                                        min="0"
                                        step="0.01"
                                        class="form-control text-end"
                                        id="visit_price"
                                        name="visit_price"
                                        value="{{ old('visit_price') }}"
                                        inputmode="decimal"
                                        required
                                        placeholder="{{ $isAr ? '0 = توصيل مجاني' : '0 = free delivery' }}"
                                    >
                                    <span class="input-group-text">{{ $isAr ? 'جنيه' : 'EGP' }}</span>
                                </div>

                                @error('visit_price')
                                <div class="text-danger small">{{ $message }}</div>
                                @enderror
                            </div>
                            <div class="col-md-6">
                                <label for="delivery_minutes" class="form-label">{{ app()->getLocale() === 'ar' ? 'وقت التوصيل المتوقع' : 'Expected delivery time' }}</label>
                                <select name="delivery_minutes" id="delivery_minutes" class="form-select">
                                    <option value="">{{ app()->getLocale() === 'ar' ? 'غير محدد' : 'Not specified' }}</option>
                                    @foreach(\App\Models\Offer::deliveryTimes() as $minutes => $label)
                                        <option value="{{ $minutes }}" @selected((string) old('delivery_minutes') === (string) $minutes)>{{ $label }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-12">
                                <label for="offer_note" class="form-label">{{ app()->getLocale() === 'ar' ? 'رسالة للمريض (اختياري)' : 'Message to the patient (optional)' }}</label>
                                <textarea name="note" id="offer_note" class="form-control" rows="2" maxlength="500" placeholder="{{ app()->getLocale() === 'ar' ? 'مثال: صنف غير متوفر، والبديل بنفس المادة الفعالة' : 'Example: one item is out of stock; the alternative has the same active ingredient' }}">{{ old('note') }}</textarea>
                                @error('note')
                                <div class="text-danger small">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>
                    </div>
                @endif

                <!-- Total and submit -->
                <div class="offer-submit-bar d-flex flex-wrap align-items-center justify-content-between gap-2">
                    <label for="total_price" class="d-flex align-items-center gap-2 mb-0">
                        <span>{{ $isAr ? 'الإجمالي' : 'Total' }}</span>
                        <input type="text" id="total_price" name="total_price" class="form-control fw-bold p-0" value="0.00" readonly>
                        <span>{{ $isAr ? 'جنيه' : 'EGP' }}</span>
                    </label>
                    <div class="d-flex align-items-center gap-2 ms-auto">
                        <a href="{{ url()->previous() }}" class="btn btn-link text-secondary shadow-none d-none d-sm-inline-block">{{ $isAr ? 'إلغاء' : 'Cancel' }}</a>
                        <button type="submit" class="btn btn-primary">{{ $isAr ? 'إرسال العرض' : 'Send offer' }}</button>
                    </div>
                </div>
            </form>
        </div>

        <!-- Existing Offers Tab -->
        <div class="tab-pane fade" id="existing-offers" role="tabpanel" aria-labelledby="existing-offers-tab">
            @if($existingOffers->count() > 0)
                <div class="card">
                    <div class="card-header">
                        <h5 class="mb-0">{{ app()->getLocale() === 'ar' ? 'العروض الموجودة للطلب' : 'Existing Offers for Request' }} #{{ $clientRequest->id }}</h5>
                    </div>
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table table-hover">
                                <thead>
                                <tr>
                                    <th>{{ app()->getLocale() === 'ar' ? 'رقم العرض' : 'Offer ID' }}</th>
                                    <th>{{ app()->getLocale() === 'ar' ? 'المزود' : 'Provider' }}</th>
                                    <th>{{ app()->getLocale() === 'ar' ? 'السعر الإجمالي' : 'Total Price' }}</th>
                                    <th>{{ app()->getLocale() === 'ar' ? 'الحالة' : 'Status' }}</th>
                                    <th>{{ app()->getLocale() === 'ar' ? 'تاريخ الإنشاء' : 'Created At' }}</th>
                                    <th>{{ app()->getLocale() === 'ar' ? 'الإجراءات' : 'Actions' }}</th>
                                </tr>
                                </thead>
                                <tbody>
                                @foreach($existingOffers as $offer)
                                    <tr>
                                        <td><strong>#{{ $offer->id }}</strong></td>
                                        <td>
                                            @if($offer->laboratory)
                                                <span class="badge bg-info">{{ $offer->laboratory->name }}</span>
                                            @elseif($offer->pharmacy)
                                                <span class="badge bg-success">{{ $offer->pharmacy->name }}</span>
                                            @else
                                                <span class="text-muted">N/A</span>
                                            @endif
                                        </td>
                                        <td><strong>{{ number_format($offer->total_price, 2) }} {{ app()->getLocale() === 'ar' ? 'جنيه' : 'EGP' }}</strong></td>
                                        <td>
                                            @php
                                                $statusColors = [
                                                    'pending' => 'bg-warning',
                                                    'accepted' => 'bg-success',
                                                    'rejected' => 'bg-danger',
                                                    'draft' => 'bg-secondary',
                                                ];
                                                $statusColor = $statusColors[$offer->status] ?? 'bg-secondary';
                                            @endphp
                                            <span class="badge {{ $statusColor }}">{{ ucfirst($offer->status) }}</span>
                                        </td>
                                        <td>{{ $offer->created_at->format('Y-m-d H:i') }}</td>
                                        <td>
                                            @php
                                                $offerData = [
                                                    'id' => $offer->id,
                                                    'provider' => $offer->laboratory->name ?? $offer->pharmacy->name ?? 'N/A',
                                                    'status' => $offer->status,
                                                    'total_price' => (float) $offer->total_price,
                                                    'created_at' => $offer->created_at->format('Y-m-d H:i'),
                                                    'request_type' => $offer->request_type,
                                                    'lines' => [],
                                                ];

                                                // Compute lines total
                                                $linesTotal = 0;

                                                if (in_array($offer->request_type, ['test', 'radiology'])) {
                                                    foreach ($offer->testLines as $line) {
                                                        $price = (float) ($line->price ?? 0);
                                                        $linesTotal += $price;

                                                        $offerData['lines'][] = [
                                                            'test_name_en' => $line->medicalTest->test_name_en ?? 'N/A',
                                                            'test_name_ar' => $line->medicalTest->test_name_ar ?? 'N/A',
                                                            'price' => $price,
                                                        ];
                                                    }
                                                } else { // medicines
                                                    foreach ($offer->medicineLines as $line) {
                                                        $quantity = (int) ($line->quantity ?? 1);
                                                        $price = (float) ($line->price ?? 0);
                                                        $linesTotal += $quantity * $price;

                                                        $offerData['lines'][] = [
                                                            'medicine_name' => $line->medicine->name ?? 'N/A',
                                                            'quantity' => $quantity,
                                                            'unit' => $line->unit ?? 'box',
                                                            'price' => $price,
                                                        ];
                                                    }
                                                }

                                                // Determine if the offer includes a home visit and calculate visit price
                                                $hasHomeVisit = optional($offer->request)->client_address_id ? true : false;
                                                $visitPrice = $hasHomeVisit ? max($offerData['total_price'] - $linesTotal, 0) : 0;

                                                $offerData['has_home_visit'] = $hasHomeVisit;
                                                $offerData['visit_price'] = $visitPrice;
                                            @endphp

                                            <button
                                                type="button"
                                                class="btn btn-sm btn-info view-offer-details"
                                                data-offer='{{ json_encode($offerData, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE) }}'
                                            >
                                                {{ app()->getLocale() === 'ar' ? 'عرض التفاصيل' : 'View Details' }}
                                            </button>
                                        </td>
                                    </tr>
                                @endforeach
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            @else
                <div class="card">
                    <div class="card-body text-center py-5">
                        <p class="text-muted mb-0">{{ app()->getLocale() === 'ar' ? 'لا توجد عروض موجودة لهذا الطلب' : 'No existing offers for this request' }}</p>
                    </div>
                </div>
            @endif
        </div>
    </div>

    <!-- Single Dynamic Modal for Offer Details -->
    <div class="modal fade" id="offerDetailsModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="offerModalTitle">{{ app()->getLocale() === 'ar' ? 'تفاصيل العرض' : 'Offer Details' }}</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body" id="offerModalBody">
                    <!-- Content will be generated by JavaScript -->
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">{{ app()->getLocale() === 'ar' ? 'إغلاق' : 'Close' }}</button>
                </div>
            </div>
        </div>
    </div>
@endsection

@php
    $offerUnits = app()->getLocale() === 'ar'
        ? ['box' => 'علبة', 'strip' => 'شريط', 'tablet' => 'قرص', 'capsule' => 'كبسولة', 'bottle' => 'زجاجة', 'pack' => 'عبوة', 'piece' => 'قطعة', 'tube' => 'أنبوبة', 'vial' => 'فيال', 'ampoule' => 'أمبول', 'sachet' => 'كيس']
        : ['box' => 'box', 'strip' => 'strip', 'tablet' => 'tablet', 'capsule' => 'capsule', 'bottle' => 'bottle', 'pack' => 'pack', 'piece' => 'piece', 'tube' => 'tube', 'vial' => 'vial', 'ampoule' => 'ampoule', 'sachet' => 'sachet'];
    $offerLabels = app()->getLocale() === 'ar'
        ? ['medicine' => 'الدواء', 'form' => 'الشكل', 'official' => 'السعر الرسمي', 'quantity' => 'الكمية', 'unit' => 'الوحدة', 'price' => 'سعرك (جنيه)', 'remove' => 'إزالة', 'selectMedicine' => 'ابحث عن دواء', 'test' => 'التحليل', 'testAr' => 'بالعربي']
        : ['medicine' => 'Medicine', 'form' => 'Form', 'official' => 'Official price', 'quantity' => 'Quantity', 'unit' => 'Unit', 'price' => 'Your price (EGP)', 'remove' => 'Remove', 'selectMedicine' => 'Search a medicine', 'test' => 'Test', 'testAr' => 'Arabic name'];
@endphp
@php
    $ar = app()->getLocale() === 'ar';
    // field => [label, example, max length]
    $directionFields = $ar ? [
        'dose' => ['الجرعة', 'مثال: قرص واحد', 100], 'frequency' => ['عدد المرات', 'مثال: كل 8 ساعات', 100], 'duration' => ['المدة', 'مثال: 7 أيام', 100],
        'advice' => ['ملاحظات ونصائح', 'مثال: بعد الأكل، واشرب ماءً كافيًا', 500], 'conflicts' => ['تعارضات وتحذيرات طبية', 'مثال: لا يؤخذ مع أدوية السيولة أو أثناء الحمل', 500],
    ] : [
        'dose' => ['Dose', 'e.g. 1 tablet', 100], 'frequency' => ['How often', 'e.g. every 8 hours', 100], 'duration' => ['For how long', 'e.g. 7 days', 100],
        'advice' => ['Notes and advice', 'e.g. after meals, with plenty of water', 500], 'conflicts' => ['Medical conflicts and warnings', 'e.g. not with blood thinners or in pregnancy', 500],
    ];
    $directionChoices = $ar ? [
        'dose' => ['نصف قرص', 'قرص واحد', 'قرصان', 'كبسولة واحدة', '5 مل', '10 مل', 'نقطة واحدة', 'نقطتان', 'طبقة رقيقة'],
        'frequency' => ['مرة يوميًا', 'مرتين يوميًا', '3 مرات يوميًا', 'كل 6 ساعات', 'كل 8 ساعات', 'كل 12 ساعة', 'قبل النوم', 'عند اللزوم'],
        'duration' => ['3 أيام', '5 أيام', '7 أيام', '10 أيام', '14 يومًا', 'شهر', 'علاج مستمر'],
    ] : [
        'dose' => ['1/2 tablet', '1 tablet', '2 tablets', '1 capsule', '5 ml', '10 ml', '1 drop', '2 drops', 'Thin layer'],
        'frequency' => ['Once a day', 'Twice a day', '3 times a day', 'Every 6 hours', 'Every 8 hours', 'Every 12 hours', 'At bedtime', 'When needed'],
        'duration' => ['3 days', '5 days', '7 days', '10 days', '14 days', '1 month', 'Long-term'],
    ];
    $startChoices = collect(\App\Models\OfferLine::START_DAYS)->map(fn ($d) => [$d, \App\Models\OfferLine::startLabel($d)]);
@endphp
@push('scripts')
    @foreach($directionChoices as $field => $choices)
        <datalist id="choices-{{ $field }}">@foreach($choices as $choice)<option value="{{ $choice }}">@endforeach</datalist>
    @endforeach
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>

    <script>
        const tests = {!! json_encode($tests ?? [], JSON_UNESCAPED_UNICODE) !!};
        const testPrices = {!! json_encode($testPrices ?? [], JSON_UNESCAPED_UNICODE) !!};
        const laboratoryId = {{ auth()->user()->laboratory_id ?? 'null' }};
        const requestType = "{{ $clientRequest->type ?? 'medicine' }}";
        const isMedicineRequest = requestType === 'medicine';
        const requestImages = {!! json_encode(
    collect($clientRequest->images ?? [])->map(function ($img) {
        return \Illuminate\Support\Str::startsWith($img, ['http://','https://'])
            ? $img
            : 'http://' . $img;
    })
) !!};
        const MEDICINE_SEARCH_URL = @json(route('medicines.search'));
        // Unit codes are stored; only the label is translated.
        const UNITS = @json($offerUnits);
        const L = @json($offerLabels);
        const DIRECTION_FIELDS = @json($directionFields);
        const START_CHOICES = @json($startChoices);
        const DIRECTIONS_TITLE = @json($ar ? 'طريقة الاستخدام والتحذيرات (اختياري)' : 'How to take it and warnings (optional)');
        const requestLines = {!! json_encode($linesData ?? [], JSON_UNESCAPED_UNICODE) !!};

        let offerLines = [...requestLines];
        let currentImageIndex = 0;

        $(document).ready(function() {
            $('.select2').select2({ width: '100%' });
            initImageCarousel();
            initOfferLines();
            $(document).on('input change', '#visit_price', updateTotal);

            // Only initialize visit price toggle for non-medicine requests with address
            if (!isMedicineRequest && {{ $clientRequest->client_address_id ? 'true' : 'false' }}) {
                initVisitPriceToggle();
            }

            $('#visit_price').on('input', updateTotal);

            // Add individual line
            $('.add-line-btn').click(function() {
                const type = $(this).data('type');
                if (type === 'test' || type === 'radiology') {
                    const testId = $(this).data('id');
                    addOfferLine({
                        medical_test_id: testId,
                        test_name_en: $(this).data('name-en'),
                        test_name_ar: $(this).data('name-ar'),
                        price: (laboratoryId && testPrices[testId]) ? testPrices[testId] : '',
                        dosage_form: 'test'
                    });
                } else {
                    addOfferLine({
                        medicine_id: $(this).data('id'),
                        medicine_name: $(this).data('name'),
                        dosage_form: $(this).data('dosage'),
                        quantity: $(this).data('quantity'),
                        unit: $(this).data('unit'),
                        old_price: $(this).data('old-price'),
                        price: ''
                    });
                }
            });

            // Put back the requested lines that were removed
            const itemId = (line) => String(line.medicine_id || line.medical_test_id || '');
            $('#addAllLinesBtn').click(() => requestLines
                .filter(line => !offerLines.some(o => itemId(o) === itemId(line)))
                .forEach(line => addOfferLine(line)));
            // Add empty line
            $('#addOfferLineBtn').click(() => addOfferLine());
            // Submit validation
            $('#offerForm').on('submit', e => {
                if (offerLines.length === 0) {
                    alert(@json(app()->getLocale() === 'ar' ? 'أضف عنصرًا واحدًا على الأقل إلى العرض.' : 'Please add at least one offer line before submitting.'));
                    e.preventDefault();
                }
            });
        });

        // ---------------- Image Carousel ----------------
        function initImageCarousel() {
            if (requestImages.length === 0) return;

            function updateImageDisplay() {
                $('#currentImage').attr('src', requestImages[currentImageIndex]);
                $('.img-thumbnail').removeClass('thumbnail-selected');
                $(`.img-thumbnail[data-index="${currentImageIndex}"]`).addClass('thumbnail-selected');
                $('#imageCounter').text(`${currentImageIndex + 1} / ${requestImages.length}`);
            }

            $('#prevImage').click(() => {
                currentImageIndex = (currentImageIndex - 1 + requestImages.length) % requestImages.length;
                updateImageDisplay();
            });
            $('#nextImage').click(() => {
                currentImageIndex = (currentImageIndex + 1) % requestImages.length;
                updateImageDisplay();
            });
            $('.img-thumbnail').click(function() {
                currentImageIndex = parseInt($(this).data('index'));
                updateImageDisplay();
            });

            updateImageDisplay();
        }

        // ---------------- Offer Lines ----------------
        function initOfferLines() {
            renderOfferLines();
        }

        function addOfferLine(line = null) {
            const defaultLine = (requestType === 'test' || requestType === 'radiology') ? {
                medical_test_id: '',
                test_name_en: '',
                test_name_ar: '',
                price: '',
                dosage_form: 'test'
            } : {
                medicine_id: '',
                medicine_name: '',
                dosage_form: '',
                quantity: 1,
                unit: 'box',
                old_price: '',
                price: ''
            };

            offerLines.push(line ? {...defaultLine, ...line} : defaultLine);
            renderOfferLines();
        }

        // Optional: dose, start day, advice and conflicts of one medicine.
        function directionsRow(line, i) {
            const grid = $('<div class="row g-2 pb-2">');
            const add = (field, width, label, input) => {
                const id = `line_${i}_${field}`;
                grid.append($(`<div class="${width}">`).append(
                    $('<label class="form-label small mb-1">').attr('for', id).text(label),
                    input.attr({ id, name: `offer_lines[${i}][${field}]` })
                        .val(line[field] ?? (field === 'start_after_days' ? 0 : ''))
                        .on('input change', e => { line[field] = e.target.value; })
                ));
            };
            Object.entries(DIRECTION_FIELDS).forEach(([field, [label, example, max]]) => {
                const long = max > 100;
                add(field, long ? 'col-md-6' : 'col-6 col-md-3', label,
                    $(long ? '<textarea class="form-control form-control-sm" rows="2" dir="auto">' : '<input type="text" class="form-control form-control-sm" dir="auto" autocomplete="off">')
                        .attr({ maxlength: max, placeholder: example, list: long ? null : `choices-${field}` }));
                if (field === 'duration') {
                    const start = $('<select class="form-select form-select-sm">');
                    START_CHOICES.forEach(([days, text]) => start.append(new Option(text, days)));
                    add('start_after_days', 'col-6 col-md-3', @json($ar ? 'بداية العلاج' : 'When to start'), start);
                }
            });
            const box = $('<details>').prop('open', !!line.directionsOpen)
                .on('toggle', e => { line.directionsOpen = e.target.open; })
                .append($('<summary>').text(DIRECTIONS_TITLE), grid);

            return $('<tr class="offer-directions">').append($('<td colspan="7" data-label="">').append(box));
        }

        function renderOfferLines() {
            const container = $('#offerLinesContainer').empty();
            const pendingSelects = [];
            if (offerLines.length === 0) {
                $('#noOfferLinesMsg').show();
                updateTotal();
                return;
            }

            $('#noOfferLinesMsg').hide();
            const table = $('<table class="table table-bordered table-hover align-middle">');
            const thead = $('<thead class="table-light">');
            const tbody = $('<tbody>');

            if (requestType === 'test' || requestType === 'radiology') {
                thead.html(`
            <tr>
                <th width="25%">Test Name (EN)</th>
                <th width="25%">Test Name (AR)</th>
                <th width="20%" class="text-center">Price (EGP)</th>
                <th width="15%" class="text-center">Actions</th>
            </tr>
        `);
                offerLines.forEach((line, i) => {
                    const row = $('<tr>');
                    // Test dropdown
                    const testSelect = $('<select class="form-select form-select-sm">')
                        .attr('name', `offer_lines[${i}][medical_test_id]`)
                        .attr('id', `test_select_${i}`)
                        .attr('aria-label', L.test || 'Test')
                        .append('<option value="">Select test</option>');
                    Object.entries(tests).forEach(([id, test]) => {
                        testSelect.append(`<option value="${id}" data-name-ar="${test.test_name_ar}">${test.test_name_en}</option>`);
                    });
                    testSelect.val(line.medical_test_id).on('change', function() {
                        const testId = $(this).val();
                        const selectedTest = tests[testId];
                        if (selectedTest) {
                            line.medical_test_id = testId;
                            line.test_name_en = selectedTest.test_name_en;
                            line.test_name_ar = selectedTest.test_name_ar;
                            line.price = (laboratoryId && testPrices[testId]) ? testPrices[testId] : '';
                        }
                        renderOfferLines();
                    });
                    row.append($('<td data-label="' + (L.test || 'Test') + '">').append(testSelect));
                    row.append($('<td data-label="' + (L.testAr || '') + '">').text(line.test_name_ar || '-'));
                    row.append($('<td class="text-center" data-label="' + L.price + '">').append(
                        $('<input type="number" min="0" step="0.01" inputmode="decimal" class="form-control form-control-sm offer-price">')
                            .attr('name', `offer_lines[${i}][price]`).attr('aria-label', L.price)
                            .val(line.price)
                            .on('input', function() { line.price = $(this).val(); updateTotal(); })
                    ));
                    row.append($('<td class="text-center" data-label="">').append($('<button type="button" class="btn btn-outline-danger btn-sm">{{ app()->getLocale() === 'ar' ? 'إزالة' : 'Remove' }}</button>')
                        .click(() => { offerLines.splice(i, 1); renderOfferLines(); })));

                    tbody.append(row);

                    pendingSelects.push(() => testSelect.select2({ width: '100%', dropdownParent: container }));
                });
            } else {
                thead.html(`
            <tr>
                <th width="25%">{{ app()->getLocale() === 'ar' ? 'الدواء' : 'Medicine' }}</th>
                <th width="12%" class="text-center">{{ app()->getLocale() === 'ar' ? 'صيغة الدواء' : 'Dosage Form' }}</th>
                <th width="10%" class="text-center">{{ app()->getLocale() === 'ar' ? 'السعر الرسمي' : 'Official price' }}</th>
                <th width="8%" class="text-center">{{ app()->getLocale() === 'ar' ? 'الكمية' : 'Quantity' }}</th>
                <th width="10%" class="text-center">{{ app()->getLocale() === 'ar' ? 'الوحدة' : 'Unit' }}</th>
                <th width="12%" class="text-center">{{ app()->getLocale() === 'ar' ? 'السعر' : 'Price' }} ({{ app()->getLocale() === 'ar' ? 'جنيه' : 'EGP' }})</th>
                <th width="15%" class="text-center">{{ app()->getLocale() === 'ar' ? 'الإجراءات' : 'Actions' }}</th>
            </tr>
        `);
                offerLines.forEach((line, i) => {
                    const row = $('<tr class="offer-line">');
                    // Medicines are searched live (the whole catalogue used to be
                    // rendered into every line's dropdown).
                    const medSelect = $('<select class="form-select form-select-sm" required>')
                        .attr('name', `offer_lines[${i}][medicine_id]`)
                        .attr('id', `medicine_select_${i}`)
                        .attr('aria-label', L.medicine);
                    if (line.medicine_id) {
                        medSelect.append(new Option(line.medicine_name || ('#' + line.medicine_id), line.medicine_id, true, true));
                    }
                    row.append($('<td data-label="' + L.medicine + '">').append(medSelect));
                    row.append($('<td class="text-center line-form" data-label="' + L.form + '">').text(line.dosage_form || '-'));
                    row.append($('<td class="text-center line-official" data-label="' + L.official + '">').text(line.old_price ? Number(line.old_price).toFixed(2) : '-'));
                    row.append($('<td class="text-center" data-label="' + L.quantity + '">').append(
                        $('<input type="number" min="1" inputmode="numeric" class="form-control form-control-sm">')
                            .attr('name', `offer_lines[${i}][quantity]`).attr('aria-label', L.quantity)
                            .val(line.quantity)
                            .on('input', function(e) { line.quantity = e.target.value; updateTotal(); })
                    ));
                    const unitSelect = $('<select class="form-select form-select-sm">').attr('name', `offer_lines[${i}][unit]`).attr('aria-label', L.unit);
                    Object.entries(UNITS).forEach(([code, label]) => unitSelect.append(new Option(label, code)));
                    if (line.unit && !UNITS[line.unit]) unitSelect.append(new Option(line.unit, line.unit));
                    unitSelect.val(line.unit || 'box').on('change', e => { line.unit = e.target.value; });
                    row.append($('<td class="text-center" data-label="' + L.unit + '">').append(unitSelect));
                    row.append($('<td class="text-center" data-label="' + L.price + '">').append(
                        $('<input type="number" min="0" step="0.01" inputmode="decimal" class="form-control form-control-sm offer-price" required>')
                            .attr('name', `offer_lines[${i}][price]`).attr('aria-label', L.price)
                            .val(line.price)
                            .on('input', e => { line.price = e.target.value; updateTotal(); })
                    ));
                    row.append($('<td class="text-center" data-label="">').append($('<button type="button" class="btn btn-outline-danger btn-sm">' + L.remove + '</button>').click(() => { offerLines.splice(i, 1); renderOfferLines(); })));
                    tbody.append(row, directionsRow(line, i));
                    // Set up once the table is in the page (looking it up by id
                    // before that found nothing, so select2 never attached).
                    pendingSelects.push(() => medSelect.select2({
                        width: '100%',
                        dropdownParent: container,
                        placeholder: L.selectMedicine,
                        minimumInputLength: 2,
                        // Each name takes its own direction (English names inside Arabic pages).
                        templateSelection: (m) => $('<span dir="auto"></span>').text(m.text),
                        templateResult: (m) => m.id ? $('<span dir="auto"></span>').text(m.text) : m.text,
                        ajax: {
                            url: MEDICINE_SEARCH_URL,
                            delay: 250,
                            data: (params) => ({ search: params.term, page: params.page || 1 }),
                            processResults: (res) => ({
                                results: (res.data || []).map(m => ({ id: m.id, text: m.text + (m.arabic ? ' - ' + m.arabic : ''), name: m.text, dosage_form: m.dosage_form, price: m.price })),
                                pagination: { more: !!res.next_page_url },
                            }),
                        },
                    }).on('select2:select', function (e) {
                        const m = e.params.data;
                        line.medicine_id = m.id;
                        line.medicine_name = m.name || m.text;
                        line.dosage_form = m.dosage_form || '';
                        line.old_price = m.price || '';
                        if (!line.price) line.price = m.price || '';
                        renderOfferLines();
                    }));
                });
            }

            table.append(thead, tbody);
            container.append(table);
            pendingSelects.forEach(fn => fn());
            updateTotal();
        }

        // ---------------- Total Calculation ----------------
        function updateTotal() {
            let total = offerLines.reduce((sum, line) => sum + (parseFloat(line.price) || 0) * (parseFloat(line.quantity) || 1), 0);

            // Delivery fee (pharmacy) / home-visit fee (lab) is part of what the patient pays.
            if ($('#visit_price').length && (isMedicineRequest || {{ $clientRequest->client_address_id ? 'true' : 'false' }})) {
                total += parseFloat($('#visit_price').val()) || 0;
            }

            $('#total_price').val(total.toFixed(2));
        }

        // ---------------- Visit Price Toggle ----------------
        function initVisitPriceToggle() {
            const visitPriceInput = $('#visit_price');
            const noVisit = $('#no_home_visit');
            const paidVisit = $('#price');

            function toggleVisitPrice() {
                if (paidVisit.is(':checked')) {
                    visitPriceInput.prop('disabled', false);
                } else {
                    visitPriceInput.val(0).prop('disabled', true);
                }
                updateTotal();
            }

            noVisit.add(paidVisit).change(toggleVisitPrice);
            toggleVisitPrice();
        }
    </script>
@endpush
