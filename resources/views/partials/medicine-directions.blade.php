{{-- How to take one medicine, as the pharmacy wrote it. Also printed on the invoice, so it reads without styles. Expects: $line --}}
@if($line->hasDirections())
    @php $isAr = app()->getLocale() === 'ar'; @endphp
    <div class="mt-1 whitespace-normal text-xs text-slate-700">
        @if($line->dose || $line->frequency || $line->duration)
            <div><strong>{{ $isAr ? 'الجرعة' : 'Dose' }}:</strong>
                @foreach(array_filter([$line->dose, $line->frequency, $line->duration]) as $part)<bdi>{{ $part }}</bdi>@if(! $loop->last) · @endif @endforeach
            </div>
        @endif
        @if($line->start_after_days !== null)
            <div>{{ $line::startLabel($line->start_after_days) }}</div>
        @endif
        @if($line->advice)
            <div><strong>{{ $isAr ? 'نصيحة' : 'Advice' }}:</strong> <bdi>{{ $line->advice }}</bdi></div>
        @endif
        @if($line->conflicts)
            <div class="font-semibold text-red-700"><strong>⚠ {{ $isAr ? 'تنبيه' : 'Warning' }}:</strong> <bdi>{{ $line->conflicts }}</bdi></div>
        @endif
    </div>
@endif
