{{--
    Ultrasound findings log for the pregnancy follow-up. Included by
    pregnancy-record.blade.php and uses its variables ($t, $preg, $ultrasounds,
    $fmtGa, $num, $label, $actingDoctorId, $presentations, $appointment).

    Estimated fetal weight and age-by-scan are computed live from what is typed
    (the same formulas as App\Support\FetalBiometry) and saved when left blank.
--}}
<section id="pregnancy-ultrasound" class="card p-4 sm:p-5">
    <div class="flex items-center justify-between gap-2 mb-1">
        <h2 class="text-base font-semibold text-slate-900">🩻 {{ $t('us_title') }}</h2>
        <span class="text-xs px-2 py-0.5 rounded-full bg-slate-100 text-slate-600">{{ $ultrasounds->count() }}</span>
    </div>
    <p class="text-xs text-slate-500 mb-4">{{ $t('us_hint') }}</p>

    <form method="POST" action="{{ route('practice.doctor.pregnancy.ultrasounds.store', $appointment) }}" class="space-y-3" data-us-form
          data-ga-format="{{ $t('ga_weeks_days', ['w' => ':w', 'd' => ':d']) }}"
          data-label-efw="{{ $t('efw') }}" data-label-ga="{{ $t('ga_by_scan') }}" data-label-estimate="{{ $t('estimate') }}"
          data-unit-g="{{ $t('unit_g') }}">
        @csrf
        <div class="grid grid-cols-2 sm:grid-cols-4 gap-3">
            <div>
                <label for="us-date" class="block text-xs text-slate-500 mb-1">{{ $t('scan_date') }}</label>
                <input type="date" name="scan_date" id="us-date" required value="{{ old('scan_date', now()->format('Y-m-d')) }}" max="{{ now()->format('Y-m-d') }}"
                       class="w-full border rounded-lg px-3 py-2 text-sm">
                @error('scan_date')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
            </div>
            <div>
                <label for="us-type" class="block text-xs text-slate-500 mb-1">{{ $t('scan_type') }}</label>
                <select name="scan_type" id="us-type" class="w-full border rounded-lg px-3 py-2 text-sm">
                    <option value="">—</option>
                    @foreach ((array) $t('scan_types') as $value => $text)
                        <option value="{{ $value }}" @selected(old('scan_type') === $value)>{{ $text }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label for="us-count" class="block text-xs text-slate-500 mb-1">{{ $t('fetus_count') }}</label>
                <input type="number" min="1" max="6" name="fetus_count" id="us-count" value="{{ old('fetus_count') }}" inputmode="numeric"
                       class="w-full border rounded-lg px-3 py-2 text-sm">
            </div>
            <div>
                <label for="us-fhr" class="block text-xs text-slate-500 mb-1">{{ $t('fetal_heart_rate') }}</label>
                <input type="number" min="0" max="300" name="fetal_heart_rate" id="us-fhr" value="{{ old('fetal_heart_rate') }}" inputmode="numeric"
                       class="w-full border rounded-lg px-3 py-2 text-sm">
            </div>
        </div>

        <h3 class="text-xs font-semibold uppercase tracking-wide text-slate-400 pt-1">{{ $t('biometry') }}</h3>
        <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-6 gap-3">
            @foreach (['crl_mm' => 'crl', 'bpd_mm' => 'bpd', 'hc_mm' => 'hc', 'ac_mm' => 'ac', 'fl_mm' => 'fl', 'nt_mm' => 'nt'] as $name => $key)
                <div>
                    <label for="us-{{ $key }}" class="block text-xs text-slate-500 mb-1">{{ $t($key) }}</label>
                    <input type="number" step="any" min="0" name="{{ $name }}" id="us-{{ $key }}" value="{{ old($name) }}" inputmode="decimal" data-bio="{{ $key }}"
                           class="w-full border rounded-lg px-3 py-2 text-sm">
                    @error($name)<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
                </div>
            @endforeach
        </div>

        <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-6 gap-3">
            <div>
                <label for="us-efw" class="block text-xs text-slate-500 mb-1">{{ $t('efw') }}</label>
                <input type="number" min="0" max="9000" name="efw_g" id="us-efw" value="{{ old('efw_g') }}" placeholder="{{ $t('auto') }}" inputmode="numeric"
                       class="w-full border rounded-lg px-3 py-2 text-sm">
            </div>
            <div>
                <label for="us-afi" class="block text-xs text-slate-500 mb-1">{{ $t('afi') }}</label>
                <input type="number" step="any" min="0" max="60" name="afi_cm" id="us-afi" value="{{ old('afi_cm') }}" inputmode="decimal"
                       class="w-full border rounded-lg px-3 py-2 text-sm">
            </div>
            <div>
                <label for="us-placenta" class="block text-xs text-slate-500 mb-1">{{ $t('placenta_location') }}</label>
                <input type="text" name="placenta_location" id="us-placenta" list="us-placenta-list" autocomplete="off" value="{{ old('placenta_location') }}"
                       class="w-full border rounded-lg px-3 py-2 text-sm">
                <datalist id="us-placenta-list">
                    @foreach ((array) $t('placenta_locations') as $pl)<option value="{{ $pl }}"></option>@endforeach
                </datalist>
            </div>
            <div>
                <label for="us-grade" class="block text-xs text-slate-500 mb-1">{{ $t('placenta_grade') }}</label>
                <select name="placenta_grade" id="us-grade" class="w-full border rounded-lg px-3 py-2 text-sm">
                    <option value="">—</option>
                    @foreach (['0', 'I', 'II', 'III'] as $g)
                        <option value="{{ $g }}" @selected(old('placenta_grade') === $g)>{{ $g }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label for="us-presentation" class="block text-xs text-slate-500 mb-1">{{ $t('presentation') }}</label>
                <input type="text" name="presentation" id="us-presentation" list="pv-presentations" autocomplete="off" value="{{ old('presentation') }}"
                       class="w-full border rounded-lg px-3 py-2 text-sm">
            </div>
            <div>
                <label for="us-sex" class="block text-xs text-slate-500 mb-1">{{ $t('fetal_sex') }}</label>
                <select name="fetal_sex" id="us-sex" class="w-full border rounded-lg px-3 py-2 text-sm">
                    <option value="">—</option>
                    @foreach ((array) $t('sexes') as $value => $text)
                        <option value="{{ $value }}" @selected(old('fetal_sex') === $value)>{{ $text }}</option>
                    @endforeach
                </select>
            </div>
        </div>

        <div class="grid grid-cols-2 sm:grid-cols-4 gap-3">
            <div>
                <label for="us-cervix" class="block text-xs text-slate-500 mb-1">{{ $t('cervical_length') }}</label>
                <input type="number" step="any" min="0" max="80" name="cervical_length_mm" id="us-cervix" value="{{ old('cervical_length_mm') }}" inputmode="decimal"
                       class="w-full border rounded-lg px-3 py-2 text-sm">
            </div>
            <div>
                <label for="us-ga-w" class="block text-xs text-slate-500 mb-1">{{ $t('ga_by_scan') }} — {{ $t('ga_weeks') }}</label>
                <input type="number" min="0" max="45" name="ga_scan_weeks" id="us-ga-w" value="{{ old('ga_scan_weeks') }}" placeholder="{{ $t('auto') }}" inputmode="numeric"
                       class="w-full border rounded-lg px-3 py-2 text-sm">
            </div>
            <div>
                <label for="us-ga-d" class="block text-xs text-slate-500 mb-1">{{ $t('ga_extra_days') }}</label>
                <input type="number" min="0" max="6" name="ga_scan_days" id="us-ga-d" value="{{ old('ga_scan_days') }}" inputmode="numeric"
                       class="w-full border rounded-lg px-3 py-2 text-sm">
            </div>
        </div>

        <div>
            <label for="us-findings" class="block text-xs text-slate-500 mb-1">{{ $t('findings') }}</label>
            <textarea name="findings" id="us-findings" rows="2" class="w-full border rounded-lg px-3 py-2 text-sm">{{ old('findings') }}</textarea>
        </div>

        {{-- Live estimates from the biometry typed so far. --}}
        <div data-us-preview class="hidden text-sm rounded-lg bg-indigo-50 border border-indigo-200 text-indigo-800 px-3 py-2"></div>

        <div class="flex flex-wrap items-center justify-between gap-3">
            <label class="flex items-center gap-2 text-sm text-slate-700">
                <input type="checkbox" name="date_from_scan" value="1" class="rounded"> {{ $t('date_from_scan') }}
            </label>
            <button class="btn btn-primary">{{ $t('save_us') }}</button>
        </div>
    </form>

    {{-- Every scan, newest first, so measurements read scan to scan. --}}
    <div class="mt-5 border-t border-slate-100 pt-4">
        @if ($ultrasounds->isEmpty())
            <p class="text-sm text-slate-400">{{ $t('no_us') }}</p>
        @else
            <div class="overflow-x-auto">
                <table class="w-full text-sm">
                    <thead>
                        <tr class="text-[11px] text-slate-400">
                            @foreach (['date', 'ga_by_dates', 'ga_by_scan', 'crl_short', 'bpd_short', 'hc_short', 'ac_short', 'fl_short', 'efw_short', 'fhr_short', 'afi_short'] as $h)
                                <th class="text-start font-medium py-1 pe-2 whitespace-nowrap">{{ $t($h) }}</th>
                            @endforeach
                            <th></th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach ($ultrasounds as $us)
                            <tr>
                                <td class="py-1.5 pe-2 whitespace-nowrap">
                                    <div class="text-slate-700">{{ $us->scan_date->format('Y-m-d') }}</div>
                                    @if ($us->scan_type)<div class="text-[11px] text-slate-400">{{ $label('scan_types', $us->scan_type) }}</div>@endif
                                </td>
                                <td class="py-1.5 pe-2 whitespace-nowrap">{{ $fmtGa($us->ga_days) }}</td>
                                <td class="py-1.5 pe-2 whitespace-nowrap font-medium text-indigo-700">{{ $fmtGa($us->ga_by_scan_days) }}</td>
                                <td class="py-1.5 pe-2">{{ $num($us->crl_mm) }}</td>
                                <td class="py-1.5 pe-2">{{ $num($us->bpd_mm) }}</td>
                                <td class="py-1.5 pe-2">{{ $num($us->hc_mm) }}</td>
                                <td class="py-1.5 pe-2">{{ $num($us->ac_mm) }}</td>
                                <td class="py-1.5 pe-2">{{ $num($us->fl_mm) }}</td>
                                <td class="py-1.5 pe-2">{{ $us->efw_g ? $us->efw_g.' '.$t('unit_g') : '—' }}</td>
                                <td class="py-1.5 pe-2">{{ $us->fetal_heart_rate ?: '—' }}</td>
                                <td class="py-1.5 pe-2">{{ $num($us->afi_cm) }}</td>
                                <td class="py-1.5 text-end">
                                    @if ((int) $us->doctor_id === (int) $actingDoctorId)
                                        <form method="POST" action="{{ route('practice.doctor.pregnancy.ultrasounds.destroy', [$appointment, $us]) }}"
                                              onsubmit="return confirm('{{ $t('us_remove_confirm') }}')">
                                            @csrf @method('DELETE')
                                            <button class="btn btn-danger btn-sm" aria-label="{{ __('app.common.remove') }}">✕</button>
                                        </form>
                                    @endif
                                </td>
                            </tr>
                            @php
                                $extras = array_filter([
                                    $us->nt_mm ? $t('nt_short').' '.$num($us->nt_mm, $t('unit_mm')) : null,
                                    $us->fetus_count && $us->fetus_count > 1 ? $t('fetus_count').': '.$us->fetus_count : null,
                                    $us->placenta_location ? $t('placenta_location').': '.$us->placenta_location.($us->placenta_grade ? ' ('.$us->placenta_grade.')' : '') : null,
                                    $us->presentation ? $t('presentation').': '.$us->presentation : null,
                                    $us->fetal_sex ? $t('fetal_sex').': '.$label('sexes', $us->fetal_sex) : null,
                                    $us->cervical_length_mm ? $t('cervical_length').': '.$num($us->cervical_length_mm) : null,
                                    $us->findings,
                                    $us->doctor?->name,
                                ]);
                            @endphp
                            @if ($extras)
                                <tr><td colspan="12" class="pb-2 text-xs text-slate-500">{{ implode(' · ', $extras) }}</td></tr>
                            @endif
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>
</section>

@push('scripts')
<script>
    // Live estimates for the ultrasound form — keep in step with App\Support\FetalBiometry.
    (function () {
        var form = document.querySelector('[data-us-form]');
        if (!form) return;
        var preview = form.querySelector('[data-us-preview]');
        var gaFormat = form.dataset.gaFormat || ':w / :d';

        function val(key) {
            var el = form.querySelector('[data-bio="' + key + '"]');
            var v = el ? parseFloat(el.value) : NaN;
            return isNaN(v) || v <= 0 ? null : v;
        }
        function efw(hc, ac, fl) {
            if (!hc || !ac || !fl) return null;
            hc /= 10; ac /= 10; fl /= 10;
            return Math.round(Math.pow(10, 1.326 - 0.00326 * ac * fl + 0.0107 * hc + 0.0438 * ac + 0.158 * fl));
        }
        function gaDays(crl, bpd, hc, ac, fl) {
            if (crl && crl >= 5 && crl <= 90) return Math.round(8.052 * Math.sqrt(crl) + 23.73);
            var w = [], x;
            if (bpd) { x = bpd / 10; w.push(9.54 + 1.482 * x + 0.1676 * x * x); }
            if (hc) { x = hc / 10; w.push(8.8 + 0.55 * x + 0.00028 * x * x * x); }
            if (ac) { x = ac / 10; w.push(8.14 + 0.753 * x + 0.0036 * x * x); }
            if (fl) { x = fl / 10; w.push(10.35 + 2.46 * x + 0.17 * x * x); }
            if (!w.length) return null;
            return Math.round(w.reduce(function (a, b) { return a + b; }, 0) / w.length * 7);
        }
        function render() {
            var crl = val('crl'), bpd = val('bpd'), hc = val('hc'), ac = val('ac'), fl = val('fl');
            var parts = [];
            var g = gaDays(crl, bpd, hc, ac, fl);
            if (g !== null) parts.push(form.dataset.labelGa + ': ' + gaFormat.replace(':w', Math.floor(g / 7)).replace(':d', g % 7));
            var w = efw(hc, ac, fl);
            if (w !== null) parts.push(form.dataset.labelEfw + ': ' + w + ' ' + form.dataset.unitG);
            if (!parts.length) { preview.classList.add('hidden'); return; }
            preview.classList.remove('hidden');
            preview.textContent = form.dataset.labelEstimate + ' · ' + parts.join(' · ');
        }
        form.querySelectorAll('[data-bio]').forEach(function (el) { el.addEventListener('input', render); });
        render();
    })();
</script>
@endpush
