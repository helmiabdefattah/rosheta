@extends('nurse.layouts.dashboard')

@section('title', app()->getLocale() === 'ar' ? 'لوحة تحكم الممرض' : 'Nurse Dashboard')
@section('page-title', app()->getLocale() === 'ar' ? 'لوحة تحكم الممرض' : 'Nurse Dashboard')

@section('content')
    @php
        $nurse = auth()->user()->nurse;
    @endphp

    <!-- Quick action: Client nursing requests -->
    <div class="mb-6 relative overflow-hidden rounded-2xl bg-gradient-to-r from-teal-600 to-emerald-600 text-white shadow-lg shadow-teal-500/20">
        <span aria-hidden="true" class="pointer-events-none absolute -top-10 -end-10 h-40 w-40 rounded-full bg-white/10 blur-2xl"></span>
        <div class="relative p-6 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
            <div class="flex items-start gap-4">
                <div class="w-14 h-14 rounded-2xl bg-white/20 backdrop-blur-sm flex items-center justify-center text-white flex-shrink-0">
                    <svg class="w-7 h-7" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path>
                    </svg>
                </div>
                <div>
                    <h3 class="text-lg font-bold">
                        {{ app()->getLocale() === 'ar' ? 'طلبات التمريض المنزلي' : 'Client nursing requests' }}
                    </h3>
                    <p class="text-sm text-white/80 mt-0.5">
                        {{ app()->getLocale() === 'ar' ? 'اعرض طلبات العملاء وقدم عروضك عليها' : 'View client requests and make offers on them' }}
                    </p>
                </div>
            </div>
            <div class="flex flex-wrap gap-2">
                <a href="{{ route('nurse.requests.index') }}" class="inline-flex items-center gap-2 px-4 py-2.5 bg-white text-teal-700 rounded-lg hover:bg-teal-50 font-semibold text-sm transition-colors shadow-sm focus:outline-none focus-visible:ring-2 focus-visible:ring-white/60">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"></path><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"></path></svg>
                    {{ app()->getLocale() === 'ar' ? 'عرض الطلبات' : 'View requests' }}
                </a>
                <a href="{{ route('nurse.offers.create') }}" class="inline-flex items-center gap-2 px-4 py-2.5 bg-white/10 border border-white/40 text-white rounded-lg hover:bg-white/20 font-medium text-sm transition-colors focus:outline-none focus-visible:ring-2 focus-visible:ring-white/60">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6v6m0 0v6m0-6h6m-6 0H6"></path></svg>
                    {{ app()->getLocale() === 'ar' ? 'تقديم عرض' : 'Make offer' }}
                </a>
            </div>
        </div>
    </div>

    <!-- Tabs Navigation -->
    <div class="mb-6 border-b border-gray-200">
        <nav class="-mb-px flex space-x-8">
            <button id="profile-tab" data-tab="profile" class="tab-button py-2 px-1 border-b-2 border-primary text-sm font-medium text-primary">
                {{ app()->getLocale() === 'ar' ? 'الملف الشخصي' : 'Profile' }}
            </button>
            <button id="offers-tab" data-tab="offers" class="tab-button py-2 px-1 border-b-2 border-transparent text-sm font-medium text-gray-500 hover:text-gray-700">
                {{ app()->getLocale() === 'ar' ? 'العروض' : 'Offers' }}
            </button>
            <button id="visits-tab" data-tab="visits" class="tab-button py-2 px-1 border-b-2 border-transparent text-sm font-medium text-gray-500 hover:text-gray-700">
                {{ app()->getLocale() === 'ar' ? 'الزيارات' : 'Visits' }}
            </button>
        </nav>
    </div>

    <!-- Profile Tab Content -->
    <div id="profile-content" class="tab-content">
        <div class="bg-white rounded-lg shadow-sm border border-gray-200 overflow-hidden">
            <!-- Nurse Header -->
            <div class="px-6 py-4 bg-gray-50 border-b">
                <div class="flex items-center justify-between">
                    <div class="flex items-center space-x-4">
                        @if($nurse->user && $nurse->user->hasMedia('avatar'))
                            <img
                                src="{{ $nurse->user->getFirstMediaUrl('avatar', 'thumb') ?: $nurse->user->getFirstMediaUrl('avatar') }}"
                                alt="avatar"
                                class="h-16 w-16 rounded-full object-cover border-2 border-white shadow">
                        @else
                            <div class="h-16 w-16 rounded-full bg-gray-200 flex items-center justify-center text-xl font-bold text-gray-600 border-2 border-white shadow">
                                {{ strtoupper(mb_substr($nurse->user->name ?? 'N', 0, 1)) }}
                            </div>
                        @endif

                        <div>
                            <h2 class="text-xl font-semibold text-gray-800">{{ $nurse->user->name ?? '-' }}</h2>
                            <div class="flex items-center space-x-3 mt-1">
                                <span class="text-sm text-gray-600">{{ $nurse->user->phone_number ?? '-' }}</span>
                                <span class="text-sm text-gray-600">•</span>
                                <span class="text-sm text-gray-600">{{ $nurse->user->email ?? '-' }}</span>
                            </div>
                        </div>
                    </div>
                    <div class="flex items-center space-x-2">
                        @if($nurse->status === 'active')
                            <span class="px-3 py-1 text-sm font-semibold rounded-full bg-green-100 text-green-800">
                                {{ app()->getLocale() === 'ar' ? 'نشط' : 'Active' }}
                            </span>
                        @else
                            <span class="px-3 py-1 text-sm font-semibold rounded-full bg-red-100 text-red-800">
                                {{ app()->getLocale() === 'ar' ? 'غير نشط' : 'Inactive' }}
                            </span>
                        @endif
                        <a href="{{ route('nurses.edit', $nurse) }}" class="inline-flex items-center gap-1.5 px-3.5 py-1.5 bg-teal-600 text-white rounded-lg text-sm font-medium hover:bg-teal-700 transition-colors">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"></path></svg>
                            {{ app()->getLocale() === 'ar' ? 'تعديل' : 'Edit' }}
                        </a>
                    </div>
                </div>
            </div>

            <!-- Nurse Details -->
            <div class="p-6">
                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                    <!-- Basic Information -->
                    <div class="space-y-4">
                        <h3 class="text-lg font-medium text-gray-700 border-b pb-2">
                            {{ app()->getLocale() === 'ar' ? 'المعلومات الأساسية' : 'Basic Information' }}
                        </h3>

                        <div class="grid grid-cols-2 gap-4">
                            <div>
                                <p class="text-sm text-gray-500">{{ app()->getLocale() === 'ar' ? 'المؤهل' : 'Qualification' }}</p>
                                <p class="text-sm font-medium text-gray-800">{{ ucfirst(str_replace('_',' ',$nurse->qualification ?? '-')) }}</p>
                            </div>

                            <div>
                                <p class="text-sm text-gray-500">{{ app()->getLocale() === 'ar' ? 'الجنس' : 'Gender' }}</p>
                                <p class="text-sm font-medium text-gray-800">{{ $nurse->gender ? ucfirst($nurse->gender) : '-' }}</p>
                            </div>

                            <div>
                                <p class="text-sm text-gray-500">{{ app()->getLocale() === 'ar' ? 'تاريخ الميلاد' : 'Date of Birth' }}</p>
                                <p class="text-sm font-medium text-gray-800">{{ $nurse->date_of_birth ? $nurse->date_of_birth->format('Y-m-d') : '-' }}</p>
                            </div>

                            <div>
                                <p class="text-sm text-gray-500">{{ app()->getLocale() === 'ar' ? 'سنوات الخبرة' : 'Years of Experience' }}</p>
                                <p class="text-sm font-medium text-gray-800">{{ $nurse->years_of_experience ?? '-' }}</p>
                            </div>
                        </div>

                        <div>
                            <p class="text-sm text-gray-500">{{ app()->getLocale() === 'ar' ? 'المؤسسة التعليمية' : 'Education Institute' }}</p>
                            <p class="text-sm font-medium text-gray-800">{{ $nurse->education_place ?? '-' }}</p>
                        </div>

                        <div>
                            <p class="text-sm text-gray-500">{{ app()->getLocale() === 'ar' ? 'سنة التخرج' : 'Graduation Year' }}</p>
                            <p class="text-sm font-medium text-gray-800">{{ $nurse->graduation_year ?? '-' }}</p>
                        </div>

                        <div>
                            <p class="text-sm text-gray-500">{{ app()->getLocale() === 'ar' ? 'مكان العمل الحالي' : 'Current Workplace' }}</p>
                            <p class="text-sm font-medium text-gray-800">{{ $nurse->current_workplace ?? '-' }}</p>
                        </div>
                    </div>

                    <!-- Areas and Additional Info -->
                    <div class="space-y-4">
                        <!-- Areas -->
                        <div>
                            <h3 class="text-lg font-medium text-gray-700 border-b pb-2">
                                {{ app()->getLocale() === 'ar' ? 'المناطق التي يغطيها' : 'Coverage Areas' }}
                            </h3>
                            @php
                                $ids = is_array($nurse->area_ids) ? $nurse->area_ids : [];
                                $labels = collect($ids)->map(function($id) use ($areaMap) {
                                    $area = $areaMap[$id] ?? null;
                                    if (!$area) return null;
                                    $city = $area->city->name ?? '';
                                    $gov = $area->city->governorate->name ?? '';
                                    return trim($area->name . ($city ? ' - '.$city : '') . ($gov ? ' ('.$gov.')' : ''));
                                })->filter()->values();
                            @endphp
                            @if($labels->isEmpty())
                                <p class="text-sm text-gray-500 mt-2">{{ app()->getLocale() === 'ar' ? 'لا توجد مناطق محددة' : 'No areas specified' }}</p>
                            @else
                                <div class="flex flex-wrap gap-2 mt-2">
                                    @foreach($labels as $label)
                                        <span class="px-3 py-1 rounded-full bg-blue-100 text-blue-800 text-xs">{{ $label }}</span>
                                    @endforeach
                                </div>
                            @endif
                        </div>

                        <!-- Address -->
                        <div>
                            <h3 class="text-lg font-medium text-gray-700 border-b pb-2">
                                {{ app()->getLocale() === 'ar' ? 'العنوان' : 'Address' }}
                            </h3>
                            <p class="text-sm text-gray-800 mt-2">{{ $nurse->address ?? '-' }}</p>
                        </div>

                        <!-- Skills -->
                        @if($nurse->skills && is_array($nurse->skills) && count($nurse->skills) > 0)
                            <div>
                                <h3 class="text-lg font-medium text-gray-700 border-b pb-2">
                                    {{ app()->getLocale() === 'ar' ? 'المهارات' : 'Skills' }}
                                </h3>
                                <div class="flex flex-wrap gap-2 mt-2">
                                    @foreach($nurse->skills as $skill)
                                        <span class="px-3 py-1 rounded-full bg-green-100 text-green-800 text-xs">{{ $skill }}</span>
                                    @endforeach
                                </div>
                            </div>
                        @endif

                        <!-- Certifications -->
                        @if($nurse->certifications && is_array($nurse->certifications) && count($nurse->certifications) > 0)
                            <div>
                                <h3 class="text-lg font-medium text-gray-700 border-b pb-2">
                                    {{ app()->getLocale() === 'ar' ? 'الشهادات' : 'Certifications' }}
                                </h3>
                                <div class="flex flex-wrap gap-2 mt-2">
                                    @foreach($nurse->certifications as $certification)
                                        <span class="px-3 py-1 rounded-full bg-purple-100 text-purple-800 text-xs">{{ $certification }}</span>
                                    @endforeach
                                </div>
                            </div>
                        @endif
                    </div>
                </div>

                <!-- Notes -->
                @if($nurse->notes)
                    <div class="mt-6 pt-6 border-t">
                        <h3 class="text-lg font-medium text-gray-700 mb-2">
                            {{ app()->getLocale() === 'ar' ? 'ملاحظات إضافية' : 'Additional Notes' }}
                        </h3>
                        <p class="text-sm text-gray-600 bg-gray-50 p-4 rounded">{{ $nurse->notes }}</p>
                    </div>
                @endif
            </div>
        </div>
    </div>

    <!-- Offers Tab Content -->
    <div id="offers-content" class="tab-content hidden">
        <div class="bg-white rounded-lg shadow-sm border border-gray-200 overflow-x-auto">
            @if(!empty($offers) && $offers->count())

            <table class="min-w-full divide-y divide-gray-200">
                    <thead class="bg-gray-50">
                    <tr>
                        <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">#</th>
                        <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">{{ app()->getLocale() === 'ar' ? 'طلب التمريض المنزلي' : 'Home Nurse Request' }}</th>
                        <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">{{ app()->getLocale() === 'ar' ? 'السعر' : 'Price' }}</th>
                        <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">{{ app()->getLocale() === 'ar' ? 'الملاحظات' : 'Notes' }}</th>
                        <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">{{ app()->getLocale() === 'ar' ? 'الحالة' : 'Status' }}</th>
                        <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">{{ app()->getLocale() === 'ar' ? 'تاريخ الإنشاء' : 'Created At' }}</th>
                        <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">{{ app()->getLocale() === 'ar' ? 'إجراءات' : 'Actions' }}</th>
                    </tr>
                    </thead>
                    <tbody class="bg-white divide-y divide-gray-200">
                    @foreach($offers as $offer)
                        <tr>
                            <td class="px-4 py-3 text-sm text-gray-700">{{ $offer->id }}</td>
                            <td class="px-4 py-3 text-sm text-gray-700">
{{--                                <a href="{{ route('admin.home-nurse-requests.show', $offer->home_nurse_request_id) }}" class="text-blue-600 hover:underline">--}}
{{--                                    {{ app()->getLocale() === 'ar' ? 'طلب' : 'Request' }} #{{ $offer->home_nurse_request_id }}--}}
{{--                                </a>--}}
                                @if($offer->request && $offer->request->user)
                                    <p class="text-xs text-gray-500 mt-1">{{ $offer->request->user->name }}</p>
                                @endif
                            </td>
                            <td class="px-4 py-3 text-sm text-gray-700">{{ number_format($offer->price, 2) }}</td>
                            <td class="px-4 py-3 text-sm text-gray-700">
                                @if($offer->notes)
                                    <span class="truncate max-w-xs inline-block" title="{{ $offer->notes }}">
                                    {{ \Illuminate\Support\Str::limit($offer->notes, 30) }}
                                </span>
                                @else
                                    <span class="text-gray-400">-</span>
                                @endif
                            </td>
                            <td class="px-4 py-3 text-sm text-gray-700">
                                @if($offer->status === 'accepted')
                                    <span class="px-2 py-1 text-xs font-semibold rounded-full bg-green-100 text-green-800">{{ app()->getLocale() === 'ar' ? 'مقبول' : 'Accepted' }}</span>
                                @elseif($offer->status === 'rejected')
                                    <span class="px-2 py-1 text-xs font-semibold rounded-full bg-red-100 text-red-800">{{ app()->getLocale() === 'ar' ? 'مرفوض' : 'Rejected' }}</span>
                                @elseif($offer->status === 'pending')
                                    <span class="px-2 py-1 text-xs font-semibold rounded-full bg-yellow-100 text-yellow-800">{{ app()->getLocale() === 'ar' ? 'قيد الانتظار' : 'Pending' }}</span>
                                @elseif($offer->status === 'cancelled')
                                    <span class="px-2 py-1 text-xs font-semibold rounded-full bg-gray-100 text-gray-800">{{ app()->getLocale() === 'ar' ? 'ملغى' : 'Cancelled' }}</span>
                                @else
                                    <span class="px-2 py-1 text-xs font-semibold rounded-full bg-gray-100 text-gray-800">{{ ucfirst($offer->status) }}</span>
                                @endif
                            </td>
                            <td class="px-4 py-3 text-sm text-gray-700">{{ $offer->created_at->format('Y-m-d H:i') }}</td>
                            <td class="px-4 py-3 text-sm">
{{--                                <a href="{{ route('admin.nurse-offers.show', $offer) }}" class="px-3 py-1 bg-gray-200 text-slate-800 rounded-md text-xs">--}}
{{--                                    {{ app()->getLocale() === 'ar' ? 'عرض' : 'View' }}--}}
{{--                                </a>--}}
                            </td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>

                <div class="px-4 py-3 border-t">
                    {{ $offers->links() }}
                </div>
            @else
                <div class="px-6 py-12 text-center">
                    <div class="text-gray-400 mb-2">
                        <svg class="w-16 h-16 mx-auto" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"></path>
                        </svg>
                    </div>
                    <h3 class="text-lg font-medium text-gray-700 mb-1">
                        {{ app()->getLocale() === 'ar' ? 'لا توجد عروض' : 'No Offers Found' }}
                    </h3>
                    <p class="text-sm text-gray-500">
                        {{ app()->getLocale() === 'ar' ? 'لم يقم هذا الممرض بتقديم أي عروض بعد.' : 'This nurse has not made any offers yet.' }}
                    </p>
                </div>
            @endif
        </div>
    </div>

    <!-- Visits Tab Content -->
    <div id="visits-content" class="tab-content hidden">
        <div class="bg-white rounded-lg shadow-sm border border-gray-200 overflow-x-auto">
                @if(!empty($visits) && $visits->count())

                <table class="min-w-full divide-y divide-gray-200">
                    <thead class="bg-gray-50">
                    <tr>
                        <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">#</th>
                        <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">{{ app()->getLocale() === 'ar' ? 'طلب التمريض المنزلي' : 'Home Nurse Request' }}</th>
                        <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">{{ app()->getLocale() === 'ar' ? 'تاريخ الزيارة' : 'Visit Date' }}</th>
                        <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">{{ app()->getLocale() === 'ar' ? 'ملاحظات الزيارة' : 'Visit Notes' }}</th>
                        <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">{{ app()->getLocale() === 'ar' ? 'حالة الزيارة' : 'Visit Status' }}</th>
                        <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">{{ app()->getLocale() === 'ar' ? 'المدفوع' : 'Paid' }}</th>
                        <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">{{ app()->getLocale() === 'ar' ? 'إجراءات' : 'Actions' }}</th>
                    </tr>
                    </thead>
                    <tbody class="bg-white divide-y divide-gray-200">
                    @foreach($visits as $visit)
                        <tr>
                            <td class="px-4 py-3 text-sm text-gray-700">{{ $visit->id }}</td>
                            <td class="px-4 py-3 text-sm text-gray-700">
                                <span class="text-xs text-gray-500 ml-1">
                                    {{ app()->getLocale() === 'ar' ? 'طلب' : 'Request' }} #{{ $visit->home_nurse_request_id }}
                                </span>
                                <span class="text-s text-dark-1000 ml-1">- {{ $visit->request?->client?->name ?? $visit->request?->user?->name ?? '-' }}</span>
                                {{-- Visits exist only after the patient accepted this nurse. --}}
                                @if($visit->request?->client?->phone_number)
                                    <a href="tel:{{ $visit->request->client->phone_number }}" class="block text-xs text-blue-600 hover:underline" dir="ltr">{{ $visit->request->client->phone_number }}</a>
                                @endif
                                @if($place = $visit->request?->address)
                                    <div class="text-xs text-gray-500">📍 <bdi>{{ collect([$place->address, $place->area?->name, $place->area?->city?->name])->filter()->implode(', ') }}</bdi></div>
                                @endif
                            </td>
                            <td class="px-4 py-3 text-sm text-gray-700">
                                @if($visit->visit_datetime)
                                    <div class="font-medium">{{ $visit->visit_datetime->format('Y-m-d') }}</div>
                                    <div class="text-xs text-gray-500">
                                        {{ $visit->offer?->visit_start_time ? \Illuminate\Support\Str::limit($visit->offer->visit_start_time, 5, '') : $visit->visit_datetime->format('H:i') }}
                                        @if(!empty($visit->offer?->visit_duration))
                                            ({{ $visit->offer->visit_duration }}h)
                                        @endif
                                    </div>
                                @else
                                    <span class="text-gray-400">
                                        {{ $visit->offer?->visit_start_time ?? $visit->request?->visit_time ?? '-' }}
                                        @if(!empty($visit->offer?->visit_duration))
                                            ({{ $visit->offer->visit_duration }}h)
                                        @endif
                                    </span>
                                @endif
                            </td>
                            <td class="px-4 py-3 text-sm text-gray-700">
                                @if($visit->notes)
                                    <span class="truncate max-w-xs inline-block" title="{{ $visit->notes }}">
                                    {{ \Illuminate\Support\Str::limit($visit->notes, 30) }}
                                </span>
                                @else
                                    <span class="text-gray-400">-</span>
                                @endif
                            </td>
                            <td class="px-4 py-3 text-sm text-gray-700">
                                @if($visit->status === 'completed')
                                    <span class="px-2 py-1 text-xs font-semibold rounded-full bg-green-100 text-green-800">{{ app()->getLocale() === 'ar' ? 'مكتمل' : 'Completed' }}</span>
                                @elseif($visit->status === 'scheduled')
                                    <span class="px-2 py-1 text-xs font-semibold rounded-full bg-blue-100 text-blue-800">{{ app()->getLocale() === 'ar' ? 'مجدول' : 'Scheduled' }}</span>
                                @elseif($visit->status === 'cancelled')
                                    <span class="px-2 py-1 text-xs font-semibold rounded-full bg-red-100 text-red-800">{{ app()->getLocale() === 'ar' ? 'ملغى' : 'Cancelled' }}</span>
                                @elseif($visit->status === 'pending')
                                    <span class="px-2 py-1 text-xs font-semibold rounded-full bg-yellow-100 text-yellow-800">{{ app()->getLocale() === 'ar' ? 'قيد الانتظار' : 'Pending' }}</span>
                                @else
                                    <span class="px-2 py-1 text-xs font-semibold rounded-full bg-gray-100 text-gray-800">{{ ucfirst($visit->status) }}</span>
                                @endif
                            </td>
                            <td class="px-4 py-3 text-sm text-gray-700">
                                @if($visit->paid)
                                    <span class="px-2 py-1 text-xs font-semibold rounded-full bg-green-100 text-green-800">{{ app()->getLocale() === 'ar' ? 'مدفوع' : 'Paid' }}</span>
                                @else
                                    <span class="px-2 py-1 text-xs font-semibold rounded-full bg-yellow-100 text-yellow-800">{{ app()->getLocale() === 'ar' ? 'غير مدفوع' : 'Unpaid' }}</span>
                                @endif
                            </td>
                            <td class="px-4 py-3 text-sm space-x-2">
                                <!-- Update Status -->
                                <form method="POST" action="{{ route('nurse.visits.update-status', $visit) }}" class="inline-block">
                                    @csrf
                                    @method('PUT')
                                    <select name="status" class="border rounded px-2 py-1 text-xs">
                                        <option value="scheduled" @selected($visit->status==='scheduled')>{{ app()->getLocale() === 'ar' ? 'مجدول' : 'Scheduled' }}</option>
                                        <option value="completed" @selected($visit->status==='completed')>{{ app()->getLocale() === 'ar' ? 'مكتمل' : 'Completed' }}</option>
                                        <option value="missed" @selected($visit->status==='missed')>{{ app()->getLocale() === 'ar' ? 'فاتت' : 'Missed' }}</option>
                                        <option value="cancelled" @selected($visit->status==='cancelled')>{{ app()->getLocale() === 'ar' ? 'ملغى' : 'Cancelled' }}</option>
                                    </select>
                                    <button type="submit" class="ml-1 px-2 py-1 bg-blue-600 text-white rounded text-xs">{{ app()->getLocale() === 'ar' ? 'تحديث' : 'Update' }}</button>
                                </form>

                                <!-- Toggle Paid -->
                                <form method="POST" action="{{ route('nurse.visits.toggle-paid', $visit) }}" class="inline-block">
                                    @csrf
                                    @method('PUT')
                                    <input type="hidden" name="paid" value="{{ $visit->paid ? 0 : 1 }}">
                                    <button type="submit" class="px-2 py-1 {{ $visit->paid ? 'bg-gray-600' : 'bg-green-600' }} text-white rounded text-xs">
                                        {{ $visit->paid ? (app()->getLocale() === 'ar' ? 'تحديد كغير مدفوع' : 'Mark Unpaid') : (app()->getLocale() === 'ar' ? 'تحديد كمدفوع' : 'Mark Paid') }}
                                    </button>
                                </form>
                            </td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>

                <div class="px-4 py-3 border-t">
                    {{ $visits->links() }}
                </div>
            @else
                <div class="px-6 py-12 text-center">
                    <div class="text-gray-400 mb-2">
                        <svg class="w-16 h-16 mx-auto" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"></path>
                        </svg>
                    </div>
                    <h3 class="text-lg font-medium text-gray-700 mb-1">
                        {{ app()->getLocale() === 'ar' ? 'لا توجد زيارات' : 'No Visits Found' }}
                    </h3>
                    <p class="text-sm text-gray-500">
                        {{ app()->getLocale() === 'ar' ? 'لم يقم هذا الممرض بأي زيارات بعد.' : 'This nurse has not made any visits yet.' }}
                    </p>
                </div>
            @endif
        </div>
    </div>

    @push('scripts')
        <script>
            document.addEventListener('DOMContentLoaded', function() {
                const tabs = document.querySelectorAll('.tab-button');
                const tabContents = document.querySelectorAll('.tab-content');

                function activateTab(tabName) {
                    // Update URL hash
                    window.location.hash = tabName;

                    // Update active tab button
                    tabs.forEach(tab => {
                        if (tab.dataset.tab === tabName) {
                            tab.classList.remove('border-transparent', 'text-gray-500');
                            tab.classList.add('border-primary', 'text-primary');
                        } else {
                            tab.classList.remove('border-primary', 'text-primary');
                            tab.classList.add('border-transparent', 'text-gray-500');
                        }
                    });

                    // Show active tab content
                    tabContents.forEach(content => {
                        if (content.id === tabName + '-content') {
                            content.classList.remove('hidden');
                        } else {
                            content.classList.add('hidden');
                        }
                    });
                }

                // Initialize from URL hash or default to controller-provided tab (profile by default)
                const initialTab = window.location.hash.substring(1) || '{{ $initialTab ?? 'profile' }}';
                activateTab(initialTab);

                // Add click event listeners
                tabs.forEach(tab => {
                    tab.addEventListener('click', () => {
                        activateTab(tab.dataset.tab);
                    });
                });
            });
        </script>
        <style>
            .tab-button {
                transition: all 0.2s ease-in-out;
                cursor: pointer;
            }

            .tab-button:hover:not(.border-primary) {
                border-color: #d1d5db;
                color: #374151;
            }
        </style>
    @endpush
@endsection
