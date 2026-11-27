{{--
    Reminders to the patient through the app (push + in-app inbox). Included by
    pregnancy-record.blade.php and uses its variables ($t, $preg, $anchor,
    $reminders, $actingDoctorId, $isAr, $appointment).

    "At pregnancy week N" resolves to 10:00 on the day the pregnancy reaches N
    weeks; that date is shown live from the stored dating anchor.
--}}
@php
    $presetTexts = collect(config('pregnancy.reminder_presets', []))
        ->map(fn ($p) => $isAr ? $p['ar'] : $p['en']);
    $when = old('when', 'date');
@endphp

<section id="pregnancy-reminders" class="card p-4 sm:p-5">
    <h2 class="text-base font-semibold text-slate-900 mb-1">🔔 {{ $t('reminders_title') }}</h2>
    <p class="text-xs text-slate-500 mb-4">{{ $t('reminders_hint') }}</p>

    <form method="POST" action="{{ route('practice.doctor.pregnancy.reminders.store', $appointment) }}" class="space-y-3" data-reminder-form
          data-anchor="{{ $anchor ? $anchor[0]->toDateString() : '' }}" data-anchor-ga="{{ $anchor[1] ?? 0 }}"
          data-week-label="{{ $t('week_on', ['w' => ':w', 'date' => ':date']) }}">
        @csrf
        <div>
            <label for="rem-preset" class="block text-xs text-slate-500 mb-1">{{ $t('preset') }}</label>
            <select name="preset" id="rem-preset" class="w-full border rounded-lg px-3 py-2 text-sm" data-preset>
                <option value="">{{ $t('preset_none') }}</option>
                @foreach ($presetTexts as $key => $text)
                    <option value="{{ $key }}" data-text="{{ $text }}" @selected(old('preset') === $key)>{{ \Illuminate\Support\Str::limit($text, 70) }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label for="rem-message" class="block text-xs text-slate-500 mb-1">{{ $t('message') }}</label>
            <textarea name="message" id="rem-message" rows="2" required maxlength="1000"
                      class="w-full border rounded-lg px-3 py-2 text-sm">{{ old('message') }}</textarea>
            @error('message')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
        </div>

        <div>
            <span class="block text-xs text-slate-500 mb-1">{{ $t('when') }}</span>
            <div class="flex flex-wrap items-center gap-2">
                <label class="flex items-center gap-2 text-sm border border-slate-200 rounded-lg px-3 py-2 cursor-pointer has-[:checked]:border-pink-400 has-[:checked]:bg-pink-50">
                    <input type="radio" name="when" value="now" @checked($when === 'now') data-when> {{ $t('when_now') }}
                </label>
                <label class="flex items-center gap-2 text-sm border border-slate-200 rounded-lg px-3 py-2 cursor-pointer has-[:checked]:border-pink-400 has-[:checked]:bg-pink-50">
                    <input type="radio" name="when" value="date" @checked($when === 'date') data-when> {{ $t('when_date') }}
                    <input type="date" name="send_date" min="{{ now()->format('Y-m-d') }}" value="{{ old('send_date', now()->addMonth()->format('Y-m-d')) }}"
                           class="border rounded px-2 py-1 text-sm" data-when-input="date">
                </label>
                <label class="flex items-center gap-2 text-sm border border-slate-200 rounded-lg px-3 py-2 cursor-pointer has-[:checked]:border-pink-400 has-[:checked]:bg-pink-50 {{ $anchor ? '' : 'opacity-50' }}">
                    <input type="radio" name="when" value="week" @checked($when === 'week') @disabled(! $anchor) data-when> {{ $t('when_week') }}
                    <input type="number" name="send_week" min="1" max="42" value="{{ old('send_week') }}" placeholder="24" inputmode="numeric" @disabled(! $anchor)
                           class="w-16 border rounded px-2 py-1 text-sm" data-when-input="week">
                </label>
            </div>
            <p class="text-[11px] text-slate-400 mt-1" data-week-preview>{{ $anchor ? $t('week_hint') : $t('reminder_needs_dating') }}</p>
            @error('send_date')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
            @error('send_week')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
        </div>

        <button class="btn btn-primary btn-sm">{{ $t('send_reminder') }}</button>
    </form>

    <div class="mt-5 border-t border-slate-100 pt-4">
        @if ($reminders->isEmpty())
            <p class="text-sm text-slate-400">{{ $t('no_reminders') }}</p>
        @else
            <ul class="space-y-2 text-sm">
                @foreach ($reminders as $r)
                    @php
                        $state = $r->cancelled_at ? 'cancelled' : ($r->sent_at ? 'sent' : 'pending');
                        $tone = ['pending' => 'bg-amber-100 text-amber-800', 'sent' => 'bg-emerald-100 text-emerald-700', 'cancelled' => 'bg-slate-100 text-slate-500'][$state];
                    @endphp
                    <li class="flex items-start justify-between gap-2 border border-slate-100 rounded-lg px-3 py-2 {{ $state === 'cancelled' ? 'opacity-60' : '' }}">
                        <div class="min-w-0">
                            <div class="flex flex-wrap items-center gap-2 text-xs">
                                <span class="px-2 py-0.5 rounded-full {{ $tone }}">{{ $t('reminder_state_'.$state) }}</span>
                                <span class="text-slate-500">{{ ($r->sent_at ?? $r->send_at)->format('Y-m-d H:i') }}</span>
                            </div>
                            <p class="text-slate-800 mt-1 whitespace-pre-line">{{ $isAr ? $r->message_ar : $r->message_en }}</p>
                        </div>
                        @if ($state === 'pending' && (int) $r->doctor_id === (int) $actingDoctorId)
                            <form method="POST" action="{{ route('practice.doctor.pregnancy.reminders.cancel', [$appointment, $r]) }}"
                                  onsubmit="return confirm('{{ $t('reminder_cancel_confirm') }}')">
                                @csrf @method('DELETE')
                                <button class="btn btn-danger btn-sm shrink-0">{{ $t('cancel') }}</button>
                            </form>
                        @endif
                    </li>
                @endforeach
            </ul>
        @endif
    </div>
</section>

@push('scripts')
<script>
    (function () {
        var form = document.querySelector('[data-reminder-form]');
        if (!form) return;
        var preset = form.querySelector('[data-preset]');
        var message = form.querySelector('[name="message"]');
        var preview = form.querySelector('[data-week-preview]');
        var weekInput = form.querySelector('[data-when-input="week"]');

        // A preset fills the message box; the doctor may still edit it.
        preset.addEventListener('change', function () {
            var opt = preset.options[preset.selectedIndex];
            if (opt && opt.dataset.text) message.value = opt.dataset.text;
        });

        // Typing in a date/week field picks that option.
        form.querySelectorAll('[data-when-input]').forEach(function (input) {
            input.addEventListener('focus', function () {
                var radio = form.querySelector('[data-when][value="' + input.dataset.whenInput + '"]');
                if (radio && !radio.disabled) radio.checked = true;
            });
        });

        // The calendar date a pregnancy week falls on, from the dating anchor.
        var anchor = form.dataset.anchor;
        if (anchor && weekInput) {
            var p = anchor.split('-');
            var base = Date.UTC(+p[0], +p[1] - 1, +p[2]);
            var anchorGa = parseInt(form.dataset.anchorGa, 10) || 0;
            weekInput.addEventListener('input', function () {
                var w = parseInt(weekInput.value, 10);
                if (isNaN(w) || w < 1) return;
                var d = new Date(base + (w * 7 - anchorGa) * 86400000).toISOString().slice(0, 10);
                preview.textContent = form.dataset.weekLabel.replace(':w', w).replace(':date', d);
            });
        }
    })();
</script>
@endpush
