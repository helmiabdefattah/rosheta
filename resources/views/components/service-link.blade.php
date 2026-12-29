{{-- A link to a service: a plain link, a "coming soon" label, or nothing (see ServiceAvailability). --}}
@props(['service', 'href', 'inline' => false])
@php($status = \App\Support\ServiceAvailability::status($service))
@if($status === 'active')
<a href="{{ $href }}" {{ $attributes }}>{{ $slot }}</a>
@elseif($status === 'coming_soon')
<span {{ $attributes->class('relative cursor-not-allowed')->merge(['aria-disabled' => 'true']) }}>{{ $slot }}<span class="{{ $inline ? '' : 'absolute top-1 end-1' }} px-1.5 rounded-full bg-amber-400 text-slate-900 text-[10px] font-bold leading-4">{{ app()->getLocale() === 'ar' ? 'قريبًا' : 'Soon' }}</span></span>
@endif
