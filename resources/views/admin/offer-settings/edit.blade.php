@extends('admin.layouts.admin')

@php($ar = app()->getLocale() === 'ar')

@section('title', $ar ? 'إعدادات العروض' : 'Offer Settings')
@section('page-title', $ar ? 'إعدادات العروض' : 'Offer Settings')
@section('page-description', $ar ? 'ما يراه كل طرف عن الآخر قبل قبول العرض' : 'What each side sees of the other before an offer is accepted')

@section('content')
@if(session('success'))
    <div class="bg-green-50 border border-green-200 rounded-lg p-4 mb-6">
        <p class="text-sm text-green-800">{{ session('success') }}</p>
    </div>
@endif

<div class="bg-white rounded-2xl shadow-sm border border-slate-100 max-w-2xl">
    <form method="POST" action="{{ route('admin.offer-settings.update') }}" class="p-6 space-y-6">
        @csrf
        @method('PUT')

        <label class="flex items-start gap-3 cursor-pointer">
            <input type="checkbox" name="hide_pharmacy" value="1" @checked($hidePharmacy)
                   class="mt-1 h-5 w-5 text-primary focus:ring-primary border-gray-300 rounded">
            <span>
                <span class="block text-sm font-bold text-slate-900">{{ $ar ? 'إخفاء اسم الصيدلية وبيانات الاتصال في العروض' : 'Hide pharmacy name and contacts in offers' }}</span>
                <span class="block text-xs text-slate-500 mt-1 leading-relaxed">
                    {{ $ar
                        ? 'يقارن المريض بين الأسعار دون أن يعرف الصيدلية، ويظهر له الاسم ورقم الهاتف بعد قبول العرض. يشمل ذلك الموقع والتطبيق والإشعارات.'
                        : 'Patients compare prices without knowing the pharmacy. Its name and phone appear once they accept the offer. Applies to the website, the app and notifications.' }}
                </span>
            </span>
        </label>

        <label class="flex items-start gap-3 cursor-pointer">
            <input type="checkbox" name="hide_patient" value="1" @checked($hidePatient)
                   class="mt-1 h-5 w-5 text-primary focus:ring-primary border-gray-300 rounded">
            <span>
                <span class="block text-sm font-bold text-slate-900">{{ $ar ? 'إخفاء هاتف المريض وعنوانه التفصيلي عن مقدمي الخدمة' : 'Hide the patient\'s phone and street from providers' }}</span>
                <span class="block text-xs text-slate-500 mt-1 leading-relaxed">
                    {{ $ar
                        ? 'ترى الصيدليات والمعامل والممرضون المنطقة فقط قبل قبول العرض، ثم يظهر الهاتف والعنوان لمن قُبل عرضه. وترى العيادة الهاتف بعد تأكيد الحجز.'
                        : 'Before an offer is accepted, pharmacies, labs and home nurses see only the area. The one whose offer is accepted then sees the phone and address. Clinics see the phone once they confirm the booking.' }}
                </span>
            </span>
        </label>

        <label class="flex items-start gap-3 cursor-pointer">
            <input type="checkbox" name="delivery_only" value="1" @checked($deliveryOnly)
                   class="mt-1 h-5 w-5 text-primary focus:ring-primary border-gray-300 rounded">
            <span>
                <span class="block text-sm font-bold text-slate-900">{{ $ar ? 'إظهار هاتف المريض وعنوانه للمندوب فقط' : 'Show the patient\'s phone and street only to the delivery person' }}</span>
                <span class="block text-xs text-slate-500 mt-1 leading-relaxed">
                    {{ $ar
                        ? 'لا تراهما الصيدلية حتى بعد قبول عرضها، ولا في الفاتورة. يراهما المندوب بعد أن يأخذ الطلب. لا تفعّله إذا كانت الصيدليات توصّل بنفسها. المعامل تراهما بعد قبول عرضها.'
                        : 'The pharmacy never sees them, even after its offer is accepted or on the invoice. The delivery person sees them after taking the order. Leave it off if pharmacies deliver by themselves. Labs still see them after their offer is accepted.' }}
                </span>
            </span>
        </label>

        <button type="submit" class="px-6 py-2.5 bg-primary text-white rounded-lg font-bold text-sm hover:bg-blue-700 transition-colors">
            {{ $ar ? 'حفظ' : 'Save' }}
        </button>
    </form>
</div>
@endsection
