{{-- Take a photo or choose files, with previews. Large photos are shrunk before upload (public/js/photo-upload.js). --}}
@props(['id', 'name', 'accept' => 'image/*', 'maxMb' => 5])
@php($ar = app()->getLocale() === 'ar')
@php($pdf = str_contains($accept, 'pdf'))
@php($button = 'relative flex flex-col items-center justify-center gap-1.5 min-h-[5.5rem] p-3 rounded-xl border-2 text-sm font-semibold text-center cursor-pointer transition-colors focus-within:ring-2 focus-within:ring-teal-600 focus-within:ring-offset-2')
<div data-photo-upload data-max-mb="{{ $maxMb }}"
     data-remove="{{ $ar ? 'حذف' : 'Remove' }}"
     data-too-big="{{ $ar ? "الملف أكبر من {$maxMb} ميجابايت:" : "File is larger than {$maxMb} MB:" }}"
     data-too-many="{{ $ar ? 'يمكنك إرفاق 20 صورة كحد أقصى.' : 'You can attach up to 20 photos.' }}">
    <div class="grid grid-cols-2 gap-3">
        {{-- capture opens the camera directly; phones often offer only the gallery without it. --}}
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
</div>
@once
    @push('scripts')
        <script src="{{ asset('js/photo-upload.js') }}?v=1"></script>
    @endpush
@endonce
