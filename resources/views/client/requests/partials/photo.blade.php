{{-- One request photo; tap to open it full size. Expects: $image (url), $number --}}
@php $photoLabel = (app()->getLocale() === 'ar' ? 'صورة ' : 'Photo ').$number; @endphp
<a href="{{ $image }}" target="_blank" rel="noopener" class="flex items-center justify-center aspect-square rounded-lg border border-gray-200 bg-gray-50 overflow-hidden text-center text-xs text-gray-600">
	<img src="{{ $image }}" alt="{{ $photoLabel }}" class="w-full h-full object-cover"
		onerror="this.replaceWith(@js(app()->getLocale() === 'ar' ? 'الصورة غير متاحة' : 'Photo not available'))">
</a>
