{{-- Take a photo or choose files, with previews. Large photos are shrunk before upload (public/js/photo-upload.js). --}}
@props(['id', 'name', 'accept' => 'image/*', 'maxMb' => 5])
@php($ar = app()->getLocale() === 'ar')
@php($pdf = str_contains($accept, 'pdf'))
@php($button = 'relative flex flex-col items-center justify-center gap-1.5 min-h-[5.5rem] p-3 rounded-xl border-2 text-sm font-semibold text-center cursor-pointer transition-colors focus-within:ring-2 focus-within:ring-teal-600 focus-within:ring-offset-2')
<div data-photo-upload data-max-mb="{{ $maxMb }}"
     data-remove="{{ $ar ? 'حذف' : 'Remove' }}"
     data-too-big="{{ $ar ? "الملف أكبر من {$maxMb} ميجابايت:" : "File is larger than {$maxMb} MB:" }}"
     data-no-camera="{{ $ar ? 'لم نجد كاميرا على هذا الجهاز. استخدم الزر الآخر لاختيار ملف.' : 'No camera was found on this device. Use the other button to choose a file.' }}"
     data-camera-blocked="{{ $ar ? 'الكاميرا غير مسموح بها. اسمح باستخدامها من إعدادات المتصفح أو التطبيق، أو استخدم الزر الآخر لاختيار ملف.' : 'The camera is not allowed. Allow it in the browser or app settings, or use the other button to choose a file.' }}"
     data-too-many="{{ $ar ? 'يمكنك إرفاق 20 صورة كحد أقصى.' : 'You can attach up to 20 photos.' }}">
    <div class="grid grid-cols-2 gap-3">
        {{-- The script opens the camera in the page. capture is for old phones only: PCs and some apps ignore it and show a file window. --}}
        <label class="{{ $button }} border-teal-600 bg-teal-600 text-white hover:bg-teal-700">
            <svg class="w-7 h-7" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M4 8a2 2 0 012-2h1.2a2 2 0 001.7-.95l.5-.8A2 2 0 0111.1 3.3h1.8a2 2 0 011.7.95l.5.8A2 2 0 0016.8 6H18a2 2 0 012 2v9a2 2 0 01-2 2H6a2 2 0 01-2-2V8z"/><circle cx="12" cy="12.5" r="3.5"/></svg>
            {{ $ar ? 'التقاط صورة' : 'Take photo' }}
            <input type="file" accept="image/*" capture="environment" class="sr-only" data-camera>
        </label>
        <label class="{{ $button }} border-dashed border-teal-300 bg-teal-50 text-teal-800 hover:bg-teal-100">
            <svg class="w-7 h-7" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><rect x="3.5" y="4.5" width="17" height="15" rx="2"/><circle cx="9" cy="10" r="1.6"/><path stroke-linecap="round" stroke-linejoin="round" d="M4 17l4.5-4 3 2.5L15.5 11l5 5"/></svg>
            {{ $pdf ? ($ar ? 'اختيار صورة أو PDF' : 'Choose image or PDF') : ($ar ? 'اختيار من المعرض' : 'Choose from gallery') }}
            <input type="file" id="{{ $id }}" name="{{ $name }}" accept="{{ $accept }}" class="sr-only" data-files {{ $attributes }}>
        </label>
    </div>
    <p data-error role="alert" class="hidden mt-2 text-sm text-red-600"></p>
    <div data-previews class="hidden mt-3 grid grid-cols-3 sm:grid-cols-5 gap-2"></div>
    <dialog data-camera-view aria-label="{{ $ar ? 'التقاط صورة' : 'Take photo' }}" class="m-0 p-0 w-screen h-[100dvh] max-w-none max-h-none bg-black text-white">
        <div class="flex flex-col h-full">
            <video autoplay playsinline muted class="flex-1 min-h-0 w-full object-contain"></video>
            <div class="grid grid-cols-3 items-center p-4">
                <button type="button" data-cancel class="justify-self-start min-h-[2.75rem] px-4 text-base font-semibold">{{ $ar ? 'إلغاء' : 'Cancel' }}</button>
                <button type="button" data-shoot disabled autofocus aria-label="{{ $ar ? 'التقاط' : 'Capture' }}" class="justify-self-center w-16 h-16 rounded-full bg-white border-4 border-slate-400 disabled:opacity-40 focus-visible:ring-4 focus-visible:ring-teal-400"></button>
            </div>
        </div>
    </dialog>
</div>
@once
    @push('scripts')
        <script src="{{ asset('js/photo-upload.js') }}?v=2"></script>
    @endpush
@endonce
