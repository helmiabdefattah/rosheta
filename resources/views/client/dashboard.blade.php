@extends('client.layouts.dashboard')

@section('title', app()->getLocale() === 'ar' ? 'الرئيسية' : 'Home')

@section('page-title', app()->getLocale() === 'ar' ? 'الرئيسية' : 'Home')
@section('page-description', app()->getLocale() === 'ar' ? 'ابحث، احجز، وتتبع طلباتك' : 'Search, book, and track your requests')

@section('header-actions')
    <button type="button"
            onclick="var m=document.getElementById('quick-attach-modal'); m.classList.remove('hidden'); m.classList.add('flex');"
            class="text-sm bg-teal-600 hover:bg-teal-700 text-white px-3 py-1.5 rounded-lg whitespace-nowrap">
        📎 {{ app()->getLocale() === 'ar' ? 'إرفاق ملف' : 'Attach file' }}
    </button>
@endsection

@push('styles')
<link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />
<style>
    .select2-container--default .select2-selection--single {
        height: 38px;
        border: 1px solid #d1d5db;
        border-radius: 0.375rem;
    }
    .select2-container--default .select2-selection--single .select2-selection__rendered {
        line-height: 38px;
        padding-left: 12px;
        padding-right: 20px;
    }
    .select2-container--default .select2-selection--single .select2-selection__arrow {
        height: 36px;
        right: 8px;
    }
    .select2-container--default.select2-container--focus .select2-selection--single {
        border-color: #3b82f6;
        outline: 0;
        box-shadow: 0 0 0 3px rgba(59, 130, 246, 0.1);
    }
    [dir="rtl"] .select2-container--default .select2-selection--single .select2-selection__rendered {
        padding-right: 12px;
        padding-left: 20px;
    }
    [dir="rtl"] .select2-container--default .select2-selection--single .select2-selection__arrow {
        left: 8px;
        right: auto;
    }
    #serviceProviderMap {
        height: 500px;
        width: 100%;
        border-radius: 0.5rem;
        border: 1px solid #e5e7eb;
    }
    .filter-toggle {
        cursor: pointer;
        user-select: none;
    }
    .filter-content {
        transition: max-height 0.3s ease-out;
        overflow: hidden;
    }
    .filter-content.collapsed {
        max-height: 0;
    }
    .filter-content.expanded {
        max-height: 1000px;
    }
</style>
@endpush

@section('content')
<div class="max-w-7xl mx-auto">

        @include('client.partials.dashboard-landing')


        @php $isAr = app()->getLocale() === 'ar'; @endphp

        {{-- Quick attach modal --}}
        <div id="quick-attach-modal"
             class="{{ $errors->has('file') ? 'flex' : 'hidden' }} fixed inset-0 z-50 items-center justify-center bg-slate-900/50 p-4">
            <div class="bg-white rounded-2xl shadow-xl w-full max-w-md">
                <div class="flex items-center justify-between px-5 py-3 border-b border-slate-100">
                    <h2 class="font-semibold text-slate-800">📎 {{ $isAr ? 'إرفاق ملف' : 'Attach file' }}</h2>
                    <button type="button"
                            onclick="var m=document.getElementById('quick-attach-modal'); m.classList.add('hidden'); m.classList.remove('flex');"
                            class="text-slate-400 hover:text-slate-600 text-xl leading-none">&times;</button>
                </div>
                <form method="POST" action="{{ route('client.attachments.store') }}" enctype="multipart/form-data" class="p-5 space-y-3">
                    @csrf
                    <input type="text" name="title" value="{{ old('title') }}"
                           placeholder="{{ $isAr ? 'عنوان (اختياري)' : 'Title (optional)' }}"
                           class="w-full border rounded px-2 py-1.5 text-sm">

                    @if ($clinicAppointments->count())
                        <select name="appointment_id" class="w-full border rounded px-2 py-1.5 text-sm">
                            <option value="">{{ $isAr ? 'لكل مواعيدي (ملف عام)' : 'For all my visits (general file)' }}</option>
                            @foreach ($clinicAppointments as $appt)
                                <option value="{{ $appt->id }}" @selected(old('appointment_id') == $appt->id)>
                                    {{ $appt->clinic->name ?? ($isAr ? 'العيادة' : 'Clinic') }}
                                    — {{ optional($appt->scheduled_at)->translatedFormat('d M Y • H:i') }}
                                </option>
                            @endforeach
                        </select>
                    @endif

                    <x-photo-upload id="quick-attach-file" name="file" accept="image/*,application/pdf" :max-mb="10" required />
                    <p class="text-[11px] text-slate-400">
                        {{ $isAr ? 'صور أو PDF حتى 10 ميجابايت' : 'Images or PDF, up to 10 MB' }}
                    </p>

                    <div class="flex items-center justify-between gap-2 pt-1">
                        <a href="{{ route('client.profile.edit') }}" class="text-xs text-teal-700 hover:underline">
                            {{ $isAr ? 'إدارة كل ملفاتي' : 'Manage all my files' }}
                        </a>
                        <button class="bg-teal-600 hover:bg-teal-700 text-white text-sm font-medium px-4 py-2 rounded-lg">{{ $isAr ? 'رفع' : 'Upload' }}</button>
                    </div>
                </form>
            </div>
        </div>
</div>

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
@if(app()->getLocale() === 'ar')
<script src="https://cdn.jsdelivr.net/npm/select2@4.0.13/dist/js/i18n/ar.min.js"></script>
@endif
<script>
    $(document).ready(function() {
        const isRTL = {{ app()->getLocale() === 'ar' ? 'true' : 'false' }};
        const isArabic = {{ app()->getLocale() === 'ar' ? 'true' : 'false' }};

        // Collapsible filter functionality
        const filterToggle = document.getElementById('filterToggle');
        const filterContent = document.getElementById('filterContent');
        const filterIcon = document.getElementById('filterIcon');
        let isExpanded = !!(filterContent && filterContent.classList.contains('expanded'));

        if (filterToggle && filterContent && filterIcon) {
            filterToggle.addEventListener('click', function() {
                isExpanded = !isExpanded;
                filterToggle.setAttribute('aria-expanded', isExpanded ? 'true' : 'false');
                if (isExpanded) {
                    filterContent.classList.remove('collapsed');
                    filterContent.classList.add('expanded');
                    filterIcon.classList.add('rotate-180');
                } else {
                    filterContent.classList.remove('expanded');
                    filterContent.classList.add('collapsed');
                    filterIcon.classList.remove('rotate-180');
                }
            });
        }

        // Initialize Select2
        $('#provider_type').select2({
            placeholder: isArabic ? 'اختر النوع' : 'Select Type',
            allowClear: false,
            width: '100%',
            language: isRTL ? 'ar' : 'en',
            dir: isRTL ? 'rtl' : 'ltr',
            minimumResultsForSearch: Infinity
        });

        $('#governorate_id').select2({
            placeholder: isArabic ? 'اختر المحافظة' : 'Select Governorate',
            allowClear: false,
            width: '100%',
            language: isRTL ? 'ar' : 'en',
            dir: isRTL ? 'rtl' : 'ltr'
        });

        $('#city_id').select2({
            placeholder: isArabic ? 'جميع المدن' : 'All Cities',
            allowClear: true,
            width: '100%',
            language: isRTL ? 'ar' : 'en',
            dir: isRTL ? 'rtl' : 'ltr'
        });

        $('#area_id').select2({
            placeholder: isArabic ? 'جميع المناطق' : 'All Areas',
            allowClear: true,
            width: '100%',
            language: isRTL ? 'ar' : 'en',
            dir: isRTL ? 'rtl' : 'ltr'
        });

        // Update cities when governorate changes
        $('#governorate_id').on('change', function() {
            const governorateId = $(this).val();
            const citySelect = $('#city_id');
            const areaSelect = $('#area_id');

            citySelect.select2('destroy');
            areaSelect.select2('destroy');

            citySelect.empty().append('<option value="">' + (isArabic ? 'جميع المدن' : 'All Cities') + '</option>');
            areaSelect.empty().append('<option value="">' + (isArabic ? 'جميع المناطق' : 'All Areas') + '</option>');

            if (governorateId) {
                fetch(`/api/cities?governorate_id=${governorateId}`)
                    .then(response => response.json())
                    .then(data => {
                        if (data.data) {
                            data.data.forEach(city => {
                                citySelect.append(new Option(
                                    isArabic ? (city.name_ar || city.name) : (city.name || city.name_ar),
                                    city.id,
                                    false,
                                    false
                                ));
                            });
                        }
                    })
                    .catch(error => console.error('Error:', error))
                    .finally(() => {
                        citySelect.select2({
                            placeholder: isArabic ? 'جميع المدن' : 'All Cities',
                            allowClear: true,
                            width: '100%',
                            language: isRTL ? 'ar' : 'en',
                            dir: isRTL ? 'rtl' : 'ltr'
                        });
                        areaSelect.select2({
                            placeholder: isArabic ? 'جميع المناطق' : 'All Areas',
                            allowClear: true,
                            width: '100%',
                            language: isRTL ? 'ar' : 'en',
                            dir: isRTL ? 'rtl' : 'ltr'
                        });
                    });
            } else {
                citySelect.select2({
                    placeholder: isArabic ? 'جميع المدن' : 'All Cities',
                    allowClear: true,
                    width: '100%',
                    language: isRTL ? 'ar' : 'en',
                    dir: isRTL ? 'rtl' : 'ltr'
                });
                areaSelect.select2({
                    placeholder: isArabic ? 'جميع المناطق' : 'All Areas',
                    allowClear: true,
                    width: '100%',
                    language: isRTL ? 'ar' : 'en',
                    dir: isRTL ? 'rtl' : 'ltr'
                });
            }
        });

        // Update areas when city changes
        $('#city_id').on('change', function() {
            const cityId = $(this).val();
            const areaSelect = $('#area_id');

            areaSelect.select2('destroy');
            areaSelect.empty().append('<option value="">' + (isArabic ? 'جميع المناطق' : 'All Areas') + '</option>');

            if (cityId) {
                fetch(`/api/areas?city_id=${cityId}`)
                    .then(response => response.json())
                    .then(data => {
                        if (data.data) {
                            data.data.forEach(area => {
                                areaSelect.append(new Option(
                                    isArabic ? (area.name_ar || area.name) : (area.name || area.name_ar),
                                    area.id,
                                    false,
                                    false
                                ));
                            });
                        }
                    })
                    .catch(error => console.error('Error:', error))
                    .finally(() => {
                        areaSelect.select2({
                            placeholder: isArabic ? 'جميع المناطق' : 'All Areas',
                            allowClear: true,
                            width: '100%',
                            language: isRTL ? 'ar' : 'en',
                            dir: isRTL ? 'rtl' : 'ltr'
                        });
                    });
            } else {
                areaSelect.select2({
                    placeholder: isArabic ? 'جميع المناطق' : 'All Areas',
                    allowClear: true,
                    width: '100%',
                    language: isRTL ? 'ar' : 'en',
                    dir: isRTL ? 'rtl' : 'ltr'
                });
            }
        });

        // Initialize map if markers exist
        @if(isset($markers) && count($markers) > 0)
        const mapCenter = {!! json_encode($mapCenter) !!};
        const markers = {!! json_encode($markers) !!};

        const map = L.map('serviceProviderMap').setView([mapCenter.lat, mapCenter.lng], 12);

        L.tileLayer('https://{s}.basemaps.cartocdn.com/rastertiles/voyager/{z}/{x}/{y}.png?key={{ config('services.carto.api_key') }}', {
            attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a> contributors &copy; <a href="https://carto.com/attributions">CARTO</a>',
            maxZoom: 19
        }).addTo(map);

        const mapMarkers = [];
        const iconColors = { laboratory: 'blue', pharmacy: 'green', clinic: '#0d9488', medical_center: '#6366f1' };
        markers.forEach(function(markerData) {
            const iconColor = iconColors[markerData.type] || 'gray';
            const customIcon = L.divIcon({
                className: 'custom-marker',
                html: `<div style="background-color: ${iconColor}; width: 20px; height: 20px; border-radius: 50%; border: 2px solid white; box-shadow: 0 2px 4px rgba(0,0,0,0.3);"></div>`,
                iconSize: [20, 20],
                iconAnchor: [10, 10]
            });

            let typeLabel = isArabic ? 'مختبر' : 'Laboratory';
            if (markerData.type === 'pharmacy') typeLabel = isArabic ? 'صيدلية' : 'Pharmacy';
            if (markerData.type === 'clinic') typeLabel = isArabic ? 'عيادة / طبيب' : 'Clinic / Doctor';
            if (markerData.type === 'medical_center') typeLabel = isArabic ? 'مركز طبي' : 'Medical Center';

            let popupContent = `
                <div style="min-width: 200px;">
                    <h4 style="font-weight: bold; margin-bottom: 5px;">${markerData.name}</h4>
                    <p style="margin: 2px 0; font-size: 12px;">${typeLabel}</p>
                    ${markerData.doctor_name ? `<p style="margin: 2px 0; font-size: 12px;">${markerData.doctor_name}</p>` : ''}
                    ${markerData.specialization ? `<p style="margin: 2px 0; font-size: 12px; color: #0d9488;">${markerData.specialization}</p>` : ''}
                    ${markerData.clinics_count ? `<p style="margin: 2px 0; font-size: 12px; color: #6366f1;">${markerData.clinics_count} ${isArabic ? 'عيادة' : 'clinics'}</p>` : ''}
                    ${markerData.phone ? `<p style="margin: 2px 0; font-size: 12px;">📞 ${markerData.phone}</p>` : ''}
                    ${markerData.address ? `<p style="margin: 2px 0; font-size: 12px;">📍 ${markerData.address}</p>` : ''}
                    ${markerData.book_url ? `<a href="${markerData.book_url}" style="display: inline-block; margin-top: 8px; padding: 4px 12px; background: #0d9488; color: white; border-radius: 6px; font-size: 12px; text-decoration: none;">${isArabic ? 'حجز موعد' : 'Book Appointment'}</a>` : ''}
                </div>
            `;

            const marker = L.marker([markerData.lat, markerData.lng], { icon: customIcon })
                .addTo(map)
                .bindPopup(popupContent);

            mapMarkers.push({ marker: marker, data: markerData });
        });

        // Fit map to show all markers
        if (markers.length > 0) {
            const group = new L.featureGroup(mapMarkers.map(m => m.marker));
            map.fitBounds(group.getBounds().pad(0.1));
        }

        // Highlight card when marker is clicked
        mapMarkers.forEach(function(item) {
            item.marker.on('click', function() {
                const card = document.querySelector(`[data-marker-id="${item.data.id}"]`);
                if (card) {
                    card.scrollIntoView({ behavior: 'smooth', block: 'center' });
                    card.style.border = '2px solid #3b82f6';
                    setTimeout(() => {
                        card.style.border = '';
                    }, 2000);
                }
            });
        });
        @endif
    });
</script>
@endpush
@endsection

