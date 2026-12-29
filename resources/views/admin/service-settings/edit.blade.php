@extends('admin.layouts.admin')

@php
    $ar = app()->getLocale() === 'ar';
    $statuses = [
        'active' => $ar ? 'مفعّلة' : 'Active',
        'coming_soon' => $ar ? 'قريبًا' : 'Coming soon',
        'hidden' => $ar ? 'مخفية' : 'Hidden',
    ];
@endphp

@section('title', $ar ? 'حالة الخدمات' : 'Services')
@section('page-title', $ar ? 'حالة الخدمات' : 'Services')
@section('page-description', $ar ? 'الخدمات التي يراها المرضى ويطلبونها' : 'What patients can see and request')

@section('content')
<div class="bg-white rounded-2xl shadow-sm border border-slate-100 max-w-2xl">
    <form method="POST" action="{{ route('admin.service-settings.update') }}" class="p-6 space-y-6">
        @csrf
        @method('PUT')

        <ul class="text-xs text-slate-500 leading-relaxed space-y-1">
            <li><strong>{{ $statuses['active'] }}:</strong> {{ $ar ? 'تظهر للمرضى ويمكن طلبها.' : 'Patients see it and can request it.' }}</li>
            <li><strong>{{ $statuses['coming_soon'] }}:</strong> {{ $ar ? 'تظهر بعلامة «قريبًا» ولا يمكن طلبها، ويمكن لمقدمي الخدمة التسجيل.' : 'Shown with a "Coming soon" badge and cannot be requested. Providers can sign up.' }}</li>
            <li><strong>{{ $statuses['hidden'] }}:</strong> {{ $ar ? 'لا تظهر للمرضى، والتسجيل لهذا النوع مغلق.' : 'Patients do not see it, and sign-up for this type is closed.' }}</li>
            <li>{{ $ar ? 'الطلبات القائمة وحسابات مقدمي الخدمة الحالية تستمر في العمل دائمًا.' : 'Existing requests and provider accounts always keep working.' }}</li>
        </ul>

        @foreach(array_keys(\App\Support\ServiceAvailability::SERVICES) as $service)
            @php($current = old("services.$service", \App\Support\ServiceAvailability::status($service)))
            <fieldset class="border-t border-slate-100 pt-4">
                <legend class="float-start text-sm font-bold text-slate-900 mb-2">{{ \App\Support\ServiceAvailability::label($service) }}</legend>
                <div class="clear-both flex flex-wrap gap-x-6 gap-y-2">
                    @foreach($statuses as $value => $label)
                        <label class="flex items-center gap-2 text-sm text-slate-700 cursor-pointer py-1">
                            <input type="radio" name="services[{{ $service }}]" value="{{ $value }}" @checked($current === $value) required
                                   class="h-4 w-4 text-primary focus:ring-primary border-gray-300">
                            {{ $label }}
                        </label>
                    @endforeach
                </div>
                @error("services.$service")<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
            </fieldset>
        @endforeach

        <button type="submit" class="px-6 py-2.5 bg-primary text-white rounded-lg font-bold text-sm hover:bg-blue-700 transition-colors">
            {{ $ar ? 'حفظ' : 'Save' }}
        </button>
    </form>
</div>
@endsection
