{{--
    Pregnancy follow-up for women's clinics, shown under the diagnosis:

      1. #pregnancy            — a banner recomputing TODAY's gestational age,
                                  month, trimester and EDD from the dating set
                                  once; then the dating / obstetric-history form.
      2. #pregnancy-fetal      — this visit's maternal + fetal data, and the
                                  follow-up history across visits.
      3. #pregnancy-ultrasound — the ultrasound findings log (pregnancy/_ultrasound).
      4. #pregnancy-reminders  — reminders sent to the patient through the app
                                  (pregnancy/_reminders).

    Self-contained like the other examination partials; it loads its own data.
    Expects: $appointment, $doctor.
--}}
@php
    $isWomens = \App\Support\WomensCare::forSpecialization($doctor->specialization);
@endphp

@if ($isWomens)
    @php
        $clientId = $appointment->client_id;
        $isAr = app()->getLocale() === 'ar';
        $t = fn (string $key, array $replace = []) => __('app.pregnancy.'.$key, $replace);

        $preg = \App\Models\PregnancyRecord::where('client_id', $clientId)->first();
        $summary = $preg?->summary();
        $anchor = $preg?->anchor();
        $visit = \App\Models\PregnancyVisit::where('appointment_id', $appointment->id)->first();
        $visits = \App\Models\PregnancyVisit::where('client_id', $clientId)
            ->orderByDesc('recorded_at')->orderByDesc('id')->limit(40)->get();
        $ultrasounds = \App\Models\PregnancyUltrasound::with('doctor')->where('client_id', $clientId)
            ->orderByDesc('scan_date')->orderByDesc('id')->get();
        $reminders = \App\Models\PatientReminder::where('client_id', $clientId)
            ->orderByRaw('sent_at is null and cancelled_at is null desc')->orderByDesc('send_at')->limit(30)->get();

        $actingDoctorId = $doctor->id;

        // Gestational age as "W weeks D days" from a day count.
        $fmtGa = fn (?int $days) => $days === null ? '—' : $t('ga_weeks_days', ['w' => intdiv($days, 7), 'd' => $days % 7]);
        $num = fn ($v, $unit = '') => ($v === null || $v === '') ? '—'
            : trim(rtrim(rtrim(number_format((float) $v, 2, '.', ''), '0'), '.').' '.$unit);
        // A stored option code shown through its label list, else as typed.
        $label = fn (string $list, $value) => $value === null || $value === '' ? '—' : (__('app.pregnancy.'.$list)[$value] ?? $value);

        // The next antenatal window still ahead of today.
        $nextMilestone = null;
        foreach ($summary['milestones'] ?? [] as $key => $window) {
            if (($window['to'] ?? $window['from']) >= now()->toDateString()) {
                $nextMilestone = [$key, $window];
                break;
            }
        }

        $isActive = ! $preg || $preg->is_active;
        $datingMethod = old('dating_method', $preg->dating_method ?? 'lmp');
        $notifyMonthly = old('notify_monthly', $preg ? (int) $preg->notify_monthly : 1);
        $presentations = array_filter((array) $t('presentations'));
        $levels = (array) $t('urine_levels');
    @endphp

    {{-- 1. The pregnancy: live figures + dating / obstetric history --}}
    <section id="pregnancy" class="card p-4 sm:p-5">
        <h2 class="text-base font-semibold text-slate-900 mb-3">🤰 {{ $t('section_title') }}</h2>

        @if ($preg && ! $preg->is_active)
            <div class="rounded-xl border border-slate-200 bg-slate-50 p-3 mb-4 text-sm text-slate-700">
                {{ $t('ended') }}: <span class="font-semibold">{{ $label('outcomes', $preg->outcome) }}</span>
                @if ($preg->ended_at) · {{ $preg->ended_at->format('Y-m-d') }} @endif
            </div>
        @elseif ($summary)
            {{-- Recomputed for today from the stored dating, every time the file opens. --}}
            <div class="rounded-xl border border-pink-200 bg-pink-50/70 p-4 mb-4">
                <div class="flex flex-wrap items-start justify-between gap-3">
                    <div>
                        <div class="text-xs text-pink-700/80">{{ $t('ga_today') }} · {{ now()->format('Y-m-d') }}</div>
                        <div class="text-2xl font-bold text-pink-800 leading-tight">{{ $fmtGa($summary['ga_days']) }}</div>
                        <div class="text-xs text-pink-700 mt-0.5">
                            {{ $t('month_label', ['m' => $summary['month']]) }} · {{ $t('trimester_'.$summary['trimester']) }}
                        </div>
                    </div>
                    <div class="text-sm text-slate-700 space-y-0.5 text-end">
                        <div>{{ $t('edd') }}: <span class="font-semibold text-slate-900">{{ $summary['edd'] }}</span>
                            <span class="text-xs text-slate-500">({{ $summary['days_to_edd'] < 0 ? $t('overdue') : $t('days_left', ['d' => $summary['days_to_edd']]) }})</span>
                        </div>
                        <div class="text-xs text-slate-500">
                            {{ $preg->dating_method === 'manual' ? $t('from_assessment') : $t('from_lmp') }}:
                            {{ $preg->referenceDate()?->format('Y-m-d') }}
                            @if ($preg->dating_method !== 'manual' && $preg->cycle_length_days && (int) $preg->cycle_length_days !== 28)
                                · {{ $t('cycle_length') }} {{ $preg->cycle_length_days }}
                            @endif
                        </div>
                        <div class="text-xs text-slate-500">{{ $t('conception_est') }}: {{ $summary['conception_date'] }}</div>
                    </div>
                </div>
                <div class="mt-3 h-2 rounded-full bg-pink-100 overflow-hidden" role="progressbar"
                     aria-valuenow="{{ $summary['progress'] }}" aria-valuemin="0" aria-valuemax="100">
                    <div class="h-full bg-pink-500" style="width: {{ $summary['progress'] }}%"></div>
                </div>
                <div class="mt-2 flex flex-wrap items-center gap-x-3 gap-y-1 text-xs text-slate-600">
                    <span>{{ $t('progress_label', ['p' => $summary['progress']]) }}</span>
                    @if ($nextMilestone)
                        <span>⏭ {{ $t('next_milestone') }}: <span class="font-medium text-slate-800">{{ $t('milestones')[$nextMilestone[0]] ?? $nextMilestone[0] }}</span>
                            ({{ $nextMilestone[1]['from'] }}@if ($nextMilestone[1]['to']) → {{ $nextMilestone[1]['to'] }}@endif)</span>
                    @endif
                    <span class="{{ $preg->notify_monthly ? 'text-emerald-700' : 'text-slate-400' }}">🔔 {{ $preg->notify_monthly ? $t('notify_on') : $t('notify_off') }}</span>
                </div>
                {{-- Facts worth seeing before anything else. --}}
                @if ($preg->bmi() || $preg->gravida !== null || $preg->previous_cesareans || $preg->risk_factors || $preg->conception)
                    <div class="mt-3 flex flex-wrap gap-1.5 text-xs">
                        @if ($preg->gravida !== null || $preg->para !== null)
                            <span class="px-2 py-0.5 rounded-full bg-white border border-pink-200 text-slate-700">
                                G{{ $preg->gravida ?? '–' }} P{{ $preg->para ?? '–' }} A{{ $preg->abortions ?? 0 }} L{{ $preg->living_children ?? '–' }}
                            </span>
                        @endif
                        @if ($preg->previous_cesareans)
                            <span class="px-2 py-0.5 rounded-full bg-amber-100 text-amber-800">{{ $t('previous_cesareans') }}: {{ $preg->previous_cesareans }}</span>
                        @endif
                        @if ($preg->conception && $preg->conception !== 'natural')
                            <span class="px-2 py-0.5 rounded-full bg-indigo-100 text-indigo-700">{{ $label('conceptions', $preg->conception) }}</span>
                        @endif
                        @if ($preg->bmi())
                            <span class="px-2 py-0.5 rounded-full bg-white border border-pink-200 text-slate-700">{{ $t('bmi') }}: {{ $preg->bmi() }}</span>
                        @endif
                        @if ($preg->risk_factors)
                            <span class="px-2 py-0.5 rounded-full bg-red-100 text-red-700 font-medium">⚠ {{ $preg->risk_factors }}</span>
                        @endif
                    </div>
                @endif
            </div>
        @else
            <p class="text-sm text-slate-500 mb-4">{{ $t('no_dating_hint') }}</p>
        @endif

        <form method="POST" action="{{ route('practice.doctor.pregnancy.record.store', $appointment) }}" class="space-y-4"
              data-pregnancy-dating
              data-ga-format="{{ $t('ga_weeks_days', ['w' => ':w', 'd' => ':d']) }}"
              data-label-today="{{ $t('ga_today') }}"
              data-label-edd="{{ $t('edd') }}"
              data-label-preview="{{ $t('preview') }}">
            @csrf

            <div class="flex flex-wrap gap-2">
                <label class="flex items-center gap-2 text-sm border border-slate-200 rounded-lg px-3 py-2 cursor-pointer has-[:checked]:border-pink-400 has-[:checked]:bg-pink-50">
                    <input type="radio" name="dating_method" value="lmp" @checked($datingMethod === 'lmp') data-method-radio> {{ $t('method_lmp') }}
                </label>
                <label class="flex items-center gap-2 text-sm border border-slate-200 rounded-lg px-3 py-2 cursor-pointer has-[:checked]:border-pink-400 has-[:checked]:bg-pink-50">
                    <input type="radio" name="dating_method" value="manual" @checked($datingMethod === 'manual') data-method-radio> {{ $t('method_manual') }}
                </label>
            </div>

            {{-- From the last menstrual period (corrected for cycle length) --}}
            <div data-method-panel="lmp" class="rounded-lg border border-slate-200 bg-slate-50/60 p-3">
                <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                    <div class="sm:col-span-2">
                        <label for="preg-lmp" class="block text-sm text-slate-500 mb-1">{{ $t('lmp_date') }}</label>
                        <input type="date" name="lmp_date" id="preg-lmp" value="{{ old('lmp_date', optional($preg?->lmp_date)->format('Y-m-d')) }}" max="{{ now()->format('Y-m-d') }}"
                               class="w-full border rounded-lg px-3 py-2 text-sm">
                        @error('lmp_date')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
                    </div>
                    <div>
                        <label for="preg-cycle" class="block text-sm text-slate-500 mb-1">{{ $t('cycle_length') }}</label>
                        <input type="number" min="20" max="45" name="cycle_length_days" id="preg-cycle" placeholder="28" inputmode="numeric"
                               value="{{ old('cycle_length_days', $preg?->cycle_length_days) }}" class="w-full border rounded-lg px-3 py-2 text-sm">
                        @error('cycle_length_days')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
                    </div>
                </div>
                <p class="text-[11px] text-slate-400 mt-1">{{ $t('lmp_hint') }} {{ $t('cycle_hint') }}</p>
            </div>

            {{-- A gestational age entered by hand as of a reference date --}}
            <div data-method-panel="manual" class="rounded-lg border border-slate-200 bg-slate-50/60 p-3">
                <p class="text-[11px] text-slate-400 mb-2">{{ $t('manual_hint') }}</p>
                <div class="grid grid-cols-2 sm:grid-cols-4 gap-3">
                    <div>
                        <label for="preg-ga-weeks" class="block text-sm text-slate-500 mb-1">{{ $t('ga_weeks') }}</label>
                        <input type="number" min="0" max="45" name="ga_weeks" id="preg-ga-weeks" value="{{ old('ga_weeks', $preg?->ga_weeks) }}" inputmode="numeric"
                               class="w-full border rounded-lg px-3 py-2 text-sm">
                        @error('ga_weeks')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
                    </div>
                    <div>
                        <label for="preg-ga-days" class="block text-sm text-slate-500 mb-1">{{ $t('ga_extra_days') }}</label>
                        <input type="number" min="0" max="6" name="ga_days" id="preg-ga-days" value="{{ old('ga_days', $preg?->ga_days) }}" inputmode="numeric"
                               class="w-full border rounded-lg px-3 py-2 text-sm">
                    </div>
                    <div class="col-span-2">
                        <label for="preg-assessed" class="block text-sm text-slate-500 mb-1">{{ $t('assessed_on') }}</label>
                        <input type="date" name="ga_assessed_on" id="preg-assessed" value="{{ old('ga_assessed_on', optional($preg?->ga_assessed_on)->format('Y-m-d')) }}" max="{{ now()->format('Y-m-d') }}"
                               class="w-full border rounded-lg px-3 py-2 text-sm">
                        @error('ga_assessed_on')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
                    </div>
                </div>
            </div>

            {{-- Live gestational age + EDD as the doctor types, before saving. --}}
            <div data-ga-preview class="hidden text-sm rounded-lg bg-pink-50 border border-pink-200 text-pink-800 px-3 py-2"></div>

            {{-- Obstetric history --}}
            <div>
                <h3 class="text-sm font-semibold text-slate-800 mb-2">{{ $t('history_title') }}</h3>
                <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-6 gap-3">
                    @foreach (['gravida', 'para', 'abortions', 'living_children', 'previous_cesareans'] as $f)
                        <div>
                            <label for="preg-{{ $f }}" class="block text-xs text-slate-500 mb-1">{{ $t($f) }}</label>
                            <input type="number" min="0" max="30" name="{{ $f }}" id="preg-{{ $f }}" value="{{ old($f, $preg?->{$f}) }}" inputmode="numeric"
                                   class="w-full border rounded-lg px-3 py-2 text-sm">
                        </div>
                    @endforeach
                    <div>
                        <label for="preg-blood" class="block text-xs text-slate-500 mb-1">{{ $t('blood_group') }}</label>
                        <input type="text" name="blood_group" id="preg-blood" value="{{ old('blood_group', $preg?->blood_group ?? $appointment->client->blood_type) }}" placeholder="O+"
                               class="w-full border rounded-lg px-3 py-2 text-sm">
                    </div>
                </div>
            </div>

            <div class="grid grid-cols-2 sm:grid-cols-3 gap-3">
                <div>
                    <label for="preg-conception" class="block text-xs text-slate-500 mb-1">{{ $t('conception_label') }}</label>
                    <select name="conception" id="preg-conception" class="w-full border rounded-lg px-3 py-2 text-sm">
                        <option value="">—</option>
                        @foreach ((array) $t('conceptions') as $value => $text)
                            <option value="{{ $value }}" @selected(old('conception', $preg?->conception) === $value)>{{ $text }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="preg-height" class="block text-xs text-slate-500 mb-1">{{ $t('height') }}</label>
                    <input type="number" step="any" min="100" max="220" name="height_cm" id="preg-height" value="{{ old('height_cm', $preg?->height_cm) }}" inputmode="decimal"
                           class="w-full border rounded-lg px-3 py-2 text-sm">
                </div>
                <div>
                    <label for="preg-preweight" class="block text-xs text-slate-500 mb-1">{{ $t('pre_weight') }}</label>
                    <input type="number" step="any" min="25" max="250" name="pre_pregnancy_weight_kg" id="preg-preweight" value="{{ old('pre_pregnancy_weight_kg', $preg?->pre_pregnancy_weight_kg) }}" inputmode="decimal"
                           class="w-full border rounded-lg px-3 py-2 text-sm">
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <div>
                    <label for="preg-risk" class="block text-xs text-slate-500 mb-1">{{ $t('risk_factors') }}</label>
                    <textarea name="risk_factors" id="preg-risk" rows="2" placeholder="{{ $t('risk_placeholder') }}"
                              class="w-full border rounded-lg px-3 py-2 text-sm">{{ old('risk_factors', $preg?->risk_factors) }}</textarea>
                </div>
                <div>
                    <label for="preg-notes" class="block text-xs text-slate-500 mb-1">{{ $t('notes') }}</label>
                    <textarea name="notes" id="preg-notes" rows="2" class="w-full border rounded-lg px-3 py-2 text-sm">{{ old('notes', $preg?->notes) }}</textarea>
                </div>
            </div>

            {{-- Notifications + follow-up status --}}
            <div class="rounded-lg border border-slate-200 p-3 space-y-3">
                <label class="flex items-center gap-2 text-sm text-slate-700">
                    <input type="hidden" name="notify_monthly" value="0">
                    <input type="checkbox" name="notify_monthly" value="1" @checked((int) $notifyMonthly === 1) class="rounded">
                    🔔 {{ $t('notify_monthly') }}
                </label>
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label for="preg-outcome" class="block text-xs text-slate-500 mb-1">{{ $t('status_title') }}</label>
                        <select name="outcome" id="preg-outcome" class="w-full border rounded-lg px-3 py-2 text-sm">
                            <option value="">{{ $t('outcome_ongoing') }}</option>
                            @foreach ((array) $t('outcomes') as $value => $text)
                                <option value="{{ $value }}" @selected(old('outcome', $preg?->outcome) === $value)>{{ $text }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label for="preg-ended" class="block text-xs text-slate-500 mb-1">{{ $t('ended_at') }}</label>
                        <input type="date" name="ended_at" id="preg-ended" value="{{ old('ended_at', optional($preg?->ended_at)->format('Y-m-d')) }}" max="{{ now()->format('Y-m-d') }}"
                               class="w-full border rounded-lg px-3 py-2 text-sm">
                    </div>
                </div>
            </div>

            <button class="btn btn-primary">{{ $t('save_dating') }}</button>
        </form>
    </section>

    {{-- 2. This visit's maternal + fetal data, then the history across visits --}}
    <section id="pregnancy-fetal" class="card p-4 sm:p-5">
        <h2 class="text-base font-semibold text-slate-900 mb-1">👶 {{ $t('fetal_title') }}</h2>
        <p class="text-xs text-slate-500 mb-4">{{ $t('fetal_hint') }}</p>

        <form method="POST" action="{{ route('practice.doctor.pregnancy.visit.store', $appointment) }}" class="space-y-3">
            @csrf
            <h3 class="text-xs font-semibold uppercase tracking-wide text-slate-400">{{ $t('mother') }}</h3>
            <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-6 gap-3">
                <div>
                    <label for="pv-bp" class="block text-xs text-slate-500 mb-1">{{ $t('blood_pressure') }}</label>
                    <input type="text" name="blood_pressure" id="pv-bp" value="{{ old('blood_pressure', $visit?->blood_pressure) }}" placeholder="120/80" dir="ltr"
                           class="w-full border rounded-lg px-3 py-2 text-sm">
                </div>
                <div>
                    <label for="pv-weight" class="block text-xs text-slate-500 mb-1">{{ $t('mother_weight') }}</label>
                    <input type="number" step="any" min="0" name="weight_kg" id="pv-weight" value="{{ old('weight_kg', $visit?->weight_kg) }}" inputmode="decimal"
                           class="w-full border rounded-lg px-3 py-2 text-sm">
                </div>
                <div>
                    <label for="pv-hb" class="block text-xs text-slate-500 mb-1">{{ $t('hemoglobin') }}</label>
                    <input type="number" step="any" min="2" max="25" name="hemoglobin" id="pv-hb" value="{{ old('hemoglobin', $visit?->hemoglobin) }}" inputmode="decimal"
                           class="w-full border rounded-lg px-3 py-2 text-sm">
                </div>
                @foreach (['urine_protein', 'urine_glucose'] as $f)
                    <div>
                        <label for="pv-{{ $f }}" class="block text-xs text-slate-500 mb-1">{{ $t($f) }}</label>
                        <select name="{{ $f }}" id="pv-{{ $f }}" class="w-full border rounded-lg px-3 py-2 text-sm">
                            <option value="">—</option>
                            @foreach ($levels as $value => $text)
                                <option value="{{ $value }}" @selected(old($f, $visit?->{$f}) === (string) $value)>{{ $text }}</option>
                            @endforeach
                        </select>
                    </div>
                @endforeach
                <div>
                    <label for="pv-edema" class="block text-xs text-slate-500 mb-1">{{ $t('edema') }}</label>
                    <select name="edema" id="pv-edema" class="w-full border rounded-lg px-3 py-2 text-sm">
                        <option value="">—</option>
                        @foreach ((array) $t('edema_levels') as $value => $text)
                            <option value="{{ $value }}" @selected(old('edema', $visit?->edema) === (string) $value)>{{ $text }}</option>
                        @endforeach
                    </select>
                </div>
            </div>

            <h3 class="text-xs font-semibold uppercase tracking-wide text-slate-400 pt-1">{{ $t('fetus') }}</h3>
            <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-6 gap-3">
                <div>
                    <label for="pv-sfh" class="block text-xs text-slate-500 mb-1">{{ $t('fundal_height') }}</label>
                    <input type="number" step="any" min="0" name="fundal_height_cm" id="pv-sfh" value="{{ old('fundal_height_cm', $visit?->fundal_height_cm) }}" inputmode="decimal"
                           class="w-full border rounded-lg px-3 py-2 text-sm">
                </div>
                <div>
                    <label for="pv-fhr" class="block text-xs text-slate-500 mb-1">{{ $t('fetal_heart_rate') }}</label>
                    <input type="number" min="0" max="300" name="fetal_heart_rate" id="pv-fhr" value="{{ old('fetal_heart_rate', $visit?->fetal_heart_rate) }}" inputmode="numeric"
                           class="w-full border rounded-lg px-3 py-2 text-sm">
                </div>
                <div>
                    <label for="pv-efw" class="block text-xs text-slate-500 mb-1">{{ $t('fetal_weight') }}</label>
                    <input type="number" min="0" max="9000" name="fetal_weight_g" id="pv-efw" value="{{ old('fetal_weight_g', $visit?->fetal_weight_g) }}" inputmode="numeric"
                           class="w-full border rounded-lg px-3 py-2 text-sm">
                </div>
                <div>
                    <label for="pv-count" class="block text-xs text-slate-500 mb-1">{{ $t('fetus_count') }}</label>
                    <input type="number" min="1" max="6" name="fetus_count" id="pv-count" value="{{ old('fetus_count', $visit?->fetus_count) }}" inputmode="numeric"
                           class="w-full border rounded-lg px-3 py-2 text-sm">
                </div>
                <div>
                    <label for="pv-presentation" class="block text-xs text-slate-500 mb-1">{{ $t('presentation') }}</label>
                    <input type="text" name="presentation" id="pv-presentation" list="pv-presentations" autocomplete="off"
                           value="{{ old('presentation', $visit?->presentation) }}" class="w-full border rounded-lg px-3 py-2 text-sm">
                    <datalist id="pv-presentations">
                        @foreach ($presentations as $pr)<option value="{{ $pr }}"></option>@endforeach
                    </datalist>
                </div>
                <div>
                    <label for="pv-movements" class="block text-xs text-slate-500 mb-1">{{ $t('fetal_movements') }}</label>
                    <select name="fetal_movements" id="pv-movements" class="w-full border rounded-lg px-3 py-2 text-sm">
                        <option value="">—</option>
                        @foreach ((array) $t('movement_levels') as $value => $text)
                            <option value="{{ $value }}" @selected(old('fetal_movements', $visit?->fetal_movements) === (string) $value)>{{ $text }}</option>
                        @endforeach
                    </select>
                </div>
            </div>
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                <div>
                    <label for="pv-complaints" class="block text-xs text-slate-500 mb-1">{{ $t('complaints') }}</label>
                    <textarea name="complaints" id="pv-complaints" rows="2" class="w-full border rounded-lg px-3 py-2 text-sm">{{ old('complaints', $visit?->complaints) }}</textarea>
                </div>
                <div>
                    <label for="pv-us" class="block text-xs text-slate-500 mb-1">{{ $t('ultrasound') }}</label>
                    <textarea name="ultrasound" id="pv-us" rows="2" class="w-full border rounded-lg px-3 py-2 text-sm">{{ old('ultrasound', $visit?->ultrasound) }}</textarea>
                </div>
                <div>
                    <label for="pv-notes" class="block text-xs text-slate-500 mb-1">{{ $t('notes') }}</label>
                    <textarea name="notes" id="pv-notes" rows="2" class="w-full border rounded-lg px-3 py-2 text-sm">{{ old('notes', $visit?->notes) }}</textarea>
                </div>
            </div>
            <button class="btn btn-primary">{{ $t('save_visit') }}</button>
        </form>

        {{-- Follow-up history across visits. --}}
        <div class="mt-5 border-t border-slate-100 pt-4">
            <h3 class="text-sm font-semibold text-slate-800 mb-2">{{ $t('history') }}</h3>
            @if ($visits->isEmpty())
                <p class="text-sm text-slate-400">{{ $t('no_visits') }}</p>
            @else
                <div class="overflow-x-auto">
                    <table class="w-full text-sm">
                        <thead>
                            <tr class="text-[11px] text-slate-400">
                                @foreach (['date', 'ga_short', 'bp_short', 'weight_short', 'hb_short', 'protein_short', 'sfh_short', 'fhr_short', 'efw_short'] as $h)
                                    <th class="text-start font-medium py-1 pe-2 whitespace-nowrap">{{ $t($h) }}</th>
                                @endforeach
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @foreach ($visits as $vz)
                                <tr class="{{ $visit && $vz->id === $visit->id ? 'bg-pink-50/50' : '' }}">
                                    <td class="py-1.5 pe-2 text-slate-500 whitespace-nowrap">{{ optional($vz->recorded_at ?? $vz->created_at)->format('Y-m-d') }}</td>
                                    <td class="py-1.5 pe-2 whitespace-nowrap">{{ $fmtGa($vz->ga_days) }}</td>
                                    <td class="py-1.5 pe-2 whitespace-nowrap" dir="ltr">{{ $vz->blood_pressure ?: '—' }}</td>
                                    <td class="py-1.5 pe-2">{{ $num($vz->weight_kg, $t('unit_kg')) }}</td>
                                    <td class="py-1.5 pe-2">{{ $num($vz->hemoglobin) }}</td>
                                    <td class="py-1.5 pe-2">{{ $label('urine_levels', $vz->urine_protein) }}</td>
                                    <td class="py-1.5 pe-2">{{ $num($vz->fundal_height_cm, $t('unit_cm')) }}</td>
                                    <td class="py-1.5 pe-2">{{ $vz->fetal_heart_rate ? $vz->fetal_heart_rate.' '.$t('unit_bpm') : '—' }}</td>
                                    <td class="py-1.5 pe-2">{{ $vz->fetal_weight_g ? $vz->fetal_weight_g.' '.$t('unit_g') : '—' }}</td>
                                </tr>
                                @php
                                    $extras = array_filter([
                                        $vz->fetal_movements ? $t('fetal_movements').': '.$label('movement_levels', $vz->fetal_movements) : null,
                                        $vz->edema ? $t('edema').': '.$label('edema_levels', $vz->edema) : null,
                                        $vz->complaints ? '🗣 '.$vz->complaints : null,
                                        $vz->ultrasound ? '🩻 '.$vz->ultrasound : null,
                                        $vz->notes,
                                    ]);
                                @endphp
                                @if ($extras)
                                    <tr><td colspan="9" class="pb-2 text-xs text-slate-500">{{ implode(' · ', $extras) }}</td></tr>
                                @endif
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>
    </section>

    @include('clinic.partials.pregnancy._ultrasound')
    @include('clinic.partials.pregnancy._reminders')

    @push('scripts')
    <script>
        // Dating form: show only the chosen method's fields (the other method's
        // inputs are disabled so they don't fail required_if on the server), and
        // compute gestational age + EDD live as the doctor types — the same
        // anchor maths as App\Support\PregnancyCalculator.
        (function () {
            var form = document.querySelector('[data-pregnancy-dating]');
            if (!form) return;

            var preview = form.querySelector('[data-ga-preview]');
            var gaFormat = form.dataset.gaFormat || ':w / :d';

            function parseDate(s) {
                var p = String(s || '').split('-');
                if (p.length !== 3) return null;
                var d = new Date(Date.UTC(+p[0], +p[1] - 1, +p[2]));
                return isNaN(d.getTime()) ? null : d;
            }
            function today() { var n = new Date(); return new Date(Date.UTC(n.getFullYear(), n.getMonth(), n.getDate())); }
            function addDays(d, n) { return new Date(d.getTime() + n * 86400000); }
            function iso(d) { return d.toISOString().slice(0, 10); }
            function gaText(days) { return gaFormat.replace(':w', Math.floor(days / 7)).replace(':d', days % 7); }
            function field(name) { return form.querySelector('[name="' + name + '"]'); }
            function method() { return (form.querySelector('[data-method-radio]:checked') || {}).value || 'lmp'; }

            function compute() {
                var anchor = null, anchorGa = 0;
                if (method() === 'manual') {
                    anchor = parseDate(field('ga_assessed_on').value);
                    var w = parseInt(field('ga_weeks').value, 10), d = parseInt(field('ga_days').value, 10);
                    if (isNaN(w)) return null;
                    anchorGa = w * 7 + (isNaN(d) ? 0 : d);
                } else {
                    anchor = parseDate(field('lmp_date').value);
                    var cycle = parseInt(field('cycle_length_days').value, 10);
                    if (anchor && !isNaN(cycle) && cycle >= 20 && cycle <= 45) anchor = addDays(anchor, cycle - 28);
                }
                if (!anchor) return null;
                var delta = Math.floor((today().getTime() - anchor.getTime()) / 86400000);
                return { ga: Math.max(0, anchorGa + delta), edd: addDays(anchor, 280 - anchorGa) };
            }
            function render() {
                var r = compute();
                if (!preview) return;
                if (!r) { preview.classList.add('hidden'); return; }
                preview.classList.remove('hidden');
                preview.textContent = form.dataset.labelPreview + ' · ' + form.dataset.labelToday + ': ' + gaText(r.ga)
                    + ' · ' + form.dataset.labelEdd + ': ' + iso(r.edd);
            }
            function sync() {
                var m = method();
                form.querySelectorAll('[data-method-panel]').forEach(function (panel) {
                    var on = panel.getAttribute('data-method-panel') === m;
                    panel.style.display = on ? '' : 'none';
                    panel.querySelectorAll('input').forEach(function (i) { i.disabled = !on; });
                });
                render();
            }
            form.querySelectorAll('[data-method-radio]').forEach(function (r) { r.addEventListener('change', sync); });
            ['lmp_date', 'cycle_length_days', 'ga_assessed_on', 'ga_weeks', 'ga_days'].forEach(function (n) {
                var el = field(n);
                if (el) el.addEventListener('input', render);
            });
            sync();
        })();
    </script>
    @endpush
@endif
