{{-- One order button. Expects: $order, $route, $label, $class; optional $status, $confirm. --}}
<form method="POST" action="{{ route('pharmacies.orders.'.$route, $order) }}" @isset($confirm) onsubmit="return confirm(@js($confirm));" @endisset>
	@csrf
	@method('PUT')
	@isset($status)<input type="hidden" name="status" value="{{ $status }}">@endisset
	<button type="submit" class="w-full px-3 py-2 rounded text-xs font-medium whitespace-normal {{ $class }}">{{ $label }}</button>
</form>
