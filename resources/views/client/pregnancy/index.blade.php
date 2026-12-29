@extends('client.layouts.dashboard')

@php
    $isAr = app()->getLocale() === 'ar';
    $ga = fn (?int $d) => $d === null ? '—' : ($isAr ? intdiv($d, 7).' أسبوع و '.($d % 7).' يوم' : intdiv($d, 7).'w '.($d % 7).'d');
    $mm = fn ($v) => $v === null ? '—' : rtrim(rtrim(number_format((float) $v, 1, '.', ''), '0'), '.');
    $milestoneNames = $isAr
        ? ['nt_scan' => 'فحص الشفافية القفوية', 'anomaly_scan' => 'السونار التفصيلي', 'glucose_test' => 'تحليل سكر الحمل', 'third_trimester' => 'بداية الثلث الأخير', 'full_term' => 'اكتمال الحمل (37 أسبوع)']
        : ['nt_scan' => 'Nuchal translucency scan', 'anomaly_scan' => 'Anomaly scan', 'glucose_test' => 'Glucose test', 'third_trimester' => 'Third trimester begins', 'full_term' => 'Full term (37 weeks)'];
    $trimesterNames = $isAr ? [1 => 'الثلث الأول', 2 => 'الثلث الثاني', 3 => 'الثلث الأخير'] : [1 => 'First trimester', 2 => 'Second trimester', 3 => 'Third trimester'];
@endphp

@section('title', $isAr ? 'حملي' : 'My pregnancy')
@section('page-title', $isAr ? 'حملي' : 'My pregnancy')
@section('page-description', $isAr ? 'عمر الحمل اليوم، موعد الولادة المتوقع، ونتائج متابعتك مع طبيبك' : 'Your pregnancy today, your due date, and your follow-up with your doctor')

@section('content')
<div class="max-w-5xl mx-auto space-y-6">

    {{-- The pregnancy her doctor is following, recomputed for today. --}}
    @if ($summary)
        <div class="bg-white rounded-xl shadow-sm border border-pink-200 overflow-hidden">
            <div class="p-6 bg-gradient-to-br from-pink-50 to-white">
                <div class="flex flex-wrap items-start justify-between gap-4">
                    <div>
                        <p class="text-sm text-pink-700">{{ $isAr ? 'عمر الحمل اليوم' : 'You are' }} · {{ now()->format('Y-m-d') }}</p>
                        <p class="text-3xl font-bold text-pink-800 mt-1">{{ $ga($summary['ga_days']) }}</p>
                        <p class="text-sm text-pink-700 mt-1">
                            {{ $isAr ? 'الشهر '.$summary['month'] : 'Month '.$summary['month'] }} · {{ $trimesterNames[$summary['trimester']] }}
                        </p>
                    </div>
                    <div class="text-{{ $isAr ? 'left' : 'right' }}">
                        <p class="text-sm text-slate-500">{{ $isAr ? 'موعد الولادة المتوقع' : 'Expected due date' }}</p>
                        <p class="text-2xl font-bold text-slate-900">{{ $summary['edd'] }}</p>
                        <p class="text-sm text-slate-500">
                            @if ($summary['days_to_edd'] >= 0)
                                {{ $isAr ? 'متبقي '.$summary['days_to_edd'].' يوم' : $summary['days_to_edd'].' days to go' }}
                            @else
                                {{ $isAr ? 'تجاوزتِ الموعد المتوقع' : 'Past the expected date' }}
                            @endif
                        </p>
                    </div>
                </div>
                <div class="mt-5 h-3 rounded-full bg-pink-100 overflow-hidden">
                    <div class="h-full bg-pink-500 rounded-full" style="width: {{ $summary['progress'] }}%"></div>
                </div>
                <p class="text-xs text-slate-500 mt-2">
                    {{ $isAr ? $summary['progress'].'% من مدة الحمل' : $summary['progress'].'% of the way to term' }}
                    · {{ $isAr ? 'حسب تاريخ الحمل الذي حدده طبيبك' : 'as dated by your doctor' }}
                    ({{ $record->dating_method === 'manual' ? ($isAr ? 'من السونار' : 'from a scan') : ($isAr ? 'من آخر دورة' : 'from your last period') }}:
                    {{ $record->referenceDate()?->format('Y-m-d') }})
                </p>
            </div>
            <div class="p-6 border-t border-pink-100">
                <h3 class="text-sm font-bold text-slate-800 mb-3">{{ $isAr ? 'مواعيد مهمة في حملك' : 'Key dates in your pregnancy' }}</h3>
                <ul class="grid grid-cols-1 sm:grid-cols-2 gap-2 text-sm">
                    @foreach ($summary['milestones'] as $key => $window)
                        @php $past = ($window['to'] ?? $window['from']) < now()->toDateString(); @endphp
                        <li class="flex items-center justify-between gap-2 rounded-lg border px-3 py-2 {{ $past ? 'border-slate-100 text-slate-400' : 'border-pink-100 text-slate-700' }}">
                            <span>{{ $past ? '✔' : '📅' }} {{ $milestoneNames[$key] }}</span>
                            <span class="font-mono text-xs">{{ $window['from'] }}@if ($window['to']) → {{ $window['to'] }}@endif</span>
                        </li>
                    @endforeach
                </ul>
            </div>
        </div>
    @elseif ($record && ! $record->is_active)
        <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-6 text-slate-600">
            {{ $isAr ? 'انتهت متابعة الحمل لدى طبيبك.' : 'Your doctor has closed this pregnancy follow-up.' }}
            @if ($record->ended_at) · {{ $record->ended_at->format('Y-m-d') }} @endif
        </div>
    @else
        <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-6 text-slate-600">
            {{ $isAr
                ? 'لم يبدأ طبيبك ملف متابعة حمل لكِ بعد. يمكنكِ حساب موعد الولادة المتوقع بنفسك من الحاسبة بالأسفل.'
                : 'Your doctor has not started a pregnancy file for you yet. You can work out your due date yourself with the calculator below.' }}
        </div>
    @endif

    {{-- Due-date calculator: the same methods (and maths) doctors use. --}}
    <div class="bg-white rounded-xl shadow-sm border border-gray-200 overflow-hidden" id="due-date-calculator">
        <div class="p-6 border-b border-gray-100 bg-gray-50/50">
            <h3 class="text-lg font-bold text-slate-800">🧮 {{ $isAr ? 'حاسبة موعد الولادة' : 'Due date calculator' }}</h3>
            <p class="text-sm text-slate-500 mt-1">{{ $isAr ? 'اختاري طريقة الحساب وأدخلي التاريخ — النتيجة تقديرية، ويحدد طبيبك الموعد بدقة.' : 'Pick a method and enter the date — the result is an estimate; your doctor confirms it.' }}</p>
        </div>
        <div class="p-6 space-y-4">
            <div class="flex flex-wrap gap-2" role="radiogroup">
                @foreach ([
                    'lmp' => $isAr ? 'آخر دورة شهرية' : 'Last period',
                    'scan' => $isAr ? 'من السونار' : 'From a scan',
                    'conception' => $isAr ? 'تاريخ الإخصاب' : 'Conception date',
                    'ivf' => $isAr ? 'أطفال أنابيب (نقل الأجنة)' : 'IVF transfer',
                ] as $value => $text)
                    <label class="flex items-center gap-2 text-sm border border-gray-200 rounded-lg px-3 py-2 cursor-pointer has-[:checked]:border-pink-400 has-[:checked]:bg-pink-50">
                        <input type="radio" name="calc_method" value="{{ $value }}" @checked($value === 'lmp') data-calc-method> {{ $text }}
                    </label>
                @endforeach
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                <div>
                    <label for="calc-date" class="block text-sm text-slate-600 mb-1" data-calc-date-label
                           data-lmp="{{ $isAr ? 'أول يوم في آخر دورة' : 'First day of last period' }}"
                           data-scan="{{ $isAr ? 'تاريخ السونار' : 'Scan date' }}"
                           data-conception="{{ $isAr ? 'تاريخ الإخصاب' : 'Conception date' }}"
                           data-ivf="{{ $isAr ? 'تاريخ نقل الأجنة' : 'Transfer date' }}">{{ $isAr ? 'أول يوم في آخر دورة' : 'First day of last period' }}</label>
                    <input type="date" id="calc-date" max="{{ now()->format('Y-m-d') }}" class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm">
                </div>
                <div data-calc-only="lmp">
                    <label for="calc-cycle" class="block text-sm text-slate-600 mb-1">{{ $isAr ? 'طول الدورة (يوم)' : 'Cycle length (days)' }}</label>
                    <input type="number" id="calc-cycle" min="20" max="45" value="28" inputmode="numeric" class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm">
                </div>
                <div data-calc-only="scan" class="hidden">
                    <label class="block text-sm text-slate-600 mb-1">{{ $isAr ? 'عمر الحمل في السونار' : 'Age on the scan' }}</label>
                    <div class="flex gap-2">
                        <input type="number" id="calc-weeks" min="0" max="45" placeholder="{{ $isAr ? 'أسابيع' : 'weeks' }}" inputmode="numeric" class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm">
                        <input type="number" id="calc-days" min="0" max="6" placeholder="{{ $isAr ? 'أيام' : 'days' }}" inputmode="numeric" class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm">
                    </div>
                </div>
                <div data-calc-only="ivf" class="hidden">
                    <label for="calc-embryo" class="block text-sm text-slate-600 mb-1">{{ $isAr ? 'عمر الجنين عند النقل' : 'Embryo age at transfer' }}</label>
                    <select id="calc-embryo" class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm">
                        <option value="5">{{ $isAr ? 'اليوم الخامس (بلاستوسيست)' : 'Day 5 (blastocyst)' }}</option>
                        <option value="3">{{ $isAr ? 'اليوم الثالث' : 'Day 3' }}</option>
                    </select>
                </div>
            </div>

            <div id="calc-result" class="hidden rounded-xl border border-pink-200 bg-pink-50/60 p-5">
                <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 text-center">
                    <div>
                        <p class="text-xs text-slate-500">{{ $isAr ? 'موعد الولادة المتوقع' : 'Expected due date' }}</p>
                        <p class="text-2xl font-bold text-pink-800" data-out="edd"></p>
                    </div>
                    <div>
                        <p class="text-xs text-slate-500">{{ $isAr ? 'عمر الحمل اليوم' : 'Pregnancy today' }}</p>
                        <p class="text-xl font-bold text-slate-900" data-out="ga"></p>
                        <p class="text-xs text-slate-500" data-out="month"></p>
                    </div>
                    <div>
                        <p class="text-xs text-slate-500">{{ $isAr ? 'الإخصاب التقديري' : 'Estimated conception' }}</p>
                        <p class="text-xl font-bold text-slate-900" data-out="conception"></p>
                        <p class="text-xs text-slate-500" data-out="left"></p>
                    </div>
                </div>
                <ul class="mt-4 grid grid-cols-1 sm:grid-cols-2 gap-2 text-sm" data-out="milestones"></ul>
            </div>
        </div>
    </div>

    {{-- Her scans, as her doctor recorded them. --}}
    @if ($ultrasounds->isNotEmpty())
        <div class="bg-white rounded-xl shadow-sm border border-gray-200 overflow-hidden">
            <div class="p-6 border-b border-gray-100 bg-gray-50/50">
                <h3 class="text-lg font-bold text-slate-800">🩻 {{ $isAr ? 'نتائج السونار' : 'My ultrasound results' }}</h3>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-sm text-{{ $isAr ? 'right' : 'left' }}">
                    <thead class="text-xs text-gray-500 bg-gray-50 border-b border-gray-100">
                        <tr>
                            <th class="px-4 py-3">{{ $isAr ? 'التاريخ' : 'Date' }}</th>
                            <th class="px-4 py-3">{{ $isAr ? 'عمر الحمل' : 'Age' }}</th>
                            <th class="px-4 py-3">{{ $isAr ? 'محيط الرأس' : 'Head (HC)' }}</th>
                            <th class="px-4 py-3">{{ $isAr ? 'قطر الرأس' : 'BPD' }}</th>
                            <th class="px-4 py-3">{{ $isAr ? 'عظمة الفخذ' : 'Femur (FL)' }}</th>
                            <th class="px-4 py-3">{{ $isAr ? 'محيط البطن' : 'Abdomen (AC)' }}</th>
                            <th class="px-4 py-3">{{ $isAr ? 'الوزن المقدّر' : 'Est. weight' }}</th>
                            <th class="px-4 py-3">{{ $isAr ? 'النبض' : 'Heartbeat' }}</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        @foreach ($ultrasounds as $us)
                            <tr>
                                <td class="px-4 py-3 whitespace-nowrap">{{ $us->scan_date->format('Y-m-d') }}</td>
                                <td class="px-4 py-3 whitespace-nowrap">{{ $ga($us->ga_by_scan_days ?? $us->ga_days) }}</td>
                                <td class="px-4 py-3">{{ $mm($us->hc_mm) }}</td>
                                <td class="px-4 py-3">{{ $mm($us->bpd_mm) }}</td>
                                <td class="px-4 py-3">{{ $mm($us->fl_mm) }}</td>
                                <td class="px-4 py-3">{{ $mm($us->ac_mm) }}</td>
                                <td class="px-4 py-3 whitespace-nowrap">{{ $us->efw_g ? $us->efw_g.($isAr ? ' جم' : ' g') : '—' }}</td>
                                <td class="px-4 py-3">{{ $us->fetal_heart_rate ?: '—' }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <p class="px-6 py-3 text-xs text-slate-400">{{ $isAr ? 'القياسات بالمليمتر.' : 'Measurements in millimetres.' }}</p>
        </div>
    @endif

    {{-- Her check-ups. --}}
    @if ($visits->isNotEmpty())
        <div class="bg-white rounded-xl shadow-sm border border-gray-200 overflow-hidden">
            <div class="p-6 border-b border-gray-100 bg-gray-50/50">
                <h3 class="text-lg font-bold text-slate-800">🩺 {{ $isAr ? 'زيارات المتابعة' : 'My check-ups' }}</h3>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-sm text-{{ $isAr ? 'right' : 'left' }}">
                    <thead class="text-xs text-gray-500 bg-gray-50 border-b border-gray-100">
                        <tr>
                            <th class="px-4 py-3">{{ $isAr ? 'التاريخ' : 'Date' }}</th>
                            <th class="px-4 py-3">{{ $isAr ? 'عمر الحمل' : 'Age' }}</th>
                            <th class="px-4 py-3">{{ $isAr ? 'الضغط' : 'Blood pressure' }}</th>
                            <th class="px-4 py-3">{{ $isAr ? 'الوزن' : 'Weight' }}</th>
                            <th class="px-4 py-3">{{ $isAr ? 'نبض الجنين' : 'Baby heartbeat' }}</th>
                            <th class="px-4 py-3">{{ $isAr ? 'وزن الجنين' : 'Baby weight' }}</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        @foreach ($visits as $v)
                            <tr>
                                <td class="px-4 py-3 whitespace-nowrap">{{ optional($v->recorded_at ?? $v->created_at)->format('Y-m-d') }}</td>
                                <td class="px-4 py-3 whitespace-nowrap">{{ $ga($v->ga_days) }}</td>
                                <td class="px-4 py-3" dir="ltr">{{ $v->blood_pressure ?: '—' }}</td>
                                <td class="px-4 py-3">{{ $v->weight_kg ? $mm($v->weight_kg).($isAr ? ' كجم' : ' kg') : '—' }}</td>
                                <td class="px-4 py-3">{{ $v->fetal_heart_rate ?: '—' }}</td>
                                <td class="px-4 py-3">{{ $v->fetal_weight_g ? $v->fetal_weight_g.($isAr ? ' جم' : ' g') : '—' }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    @endif
</div>

<script>
    // Same anchor maths as App\Support\PregnancyCalculator.
    (function () {
        var root = document.getElementById('due-date-calculator');
        if (!root) return;
        var isAr = @json($isAr);
        var milestoneNames = @json($milestoneNames);
        var trimesterNames = @json($trimesterNames);
        var dateInput = root.querySelector('#calc-date');
        var dateLabel = root.querySelector('[data-calc-date-label]');
        var result = root.querySelector('#calc-result');
        var DAY = 86400000;

        function parse(s) {
            var p = String(s || '').split('-');
            if (p.length !== 3) return null;
            var d = Date.UTC(+p[0], +p[1] - 1, +p[2]);
            return isNaN(d) ? null : d;
        }
        function iso(ms) { return new Date(ms).toISOString().slice(0, 10); }
        function today() { var n = new Date(); return Date.UTC(n.getFullYear(), n.getMonth(), n.getDate()); }
        function gaText(d) { return isAr ? Math.floor(d / 7) + ' أسبوع و ' + (d % 7) + ' يوم' : Math.floor(d / 7) + 'w ' + (d % 7) + 'd'; }
        function method() { return (root.querySelector('[data-calc-method]:checked') || {}).value || 'lmp'; }

        function anchor() {
            var m = method(), d = parse(dateInput.value);
            if (d === null) return null;
            if (m === 'lmp') {
                var c = parseInt(root.querySelector('#calc-cycle').value, 10);
                return [d + ((c >= 20 && c <= 45 ? c : 28) - 28) * DAY, 0];
            }
            if (m === 'scan') {
                var w = parseInt(root.querySelector('#calc-weeks').value, 10);
                var dd = parseInt(root.querySelector('#calc-days').value, 10);
                if (isNaN(w)) return null;
                return [d, w * 7 + (isNaN(dd) ? 0 : dd)];
            }
            if (m === 'conception') return [d, 14];
            return [d, 14 + parseInt(root.querySelector('#calc-embryo').value, 10)];
        }

        function render() {
            var a = anchor();
            if (!a) { result.classList.add('hidden'); return; }
            var at = function (days) { return a[0] + (days - a[1]) * DAY; };
            var ga = Math.max(0, a[1] + Math.floor((today() - a[0]) / DAY));
            var edd = at(280);
            var left = Math.round((edd - today()) / DAY);
            var month = Math.max(1, Math.min(10, Math.floor(ga / 30) + 1));
            var tri = Math.floor(ga / 7) < 14 ? 1 : (Math.floor(ga / 7) < 28 ? 2 : 3);

            result.querySelector('[data-out="edd"]').textContent = iso(edd);
            result.querySelector('[data-out="ga"]').textContent = gaText(ga);
            result.querySelector('[data-out="month"]').textContent = (isAr ? 'الشهر ' : 'Month ') + month + ' · ' + trimesterNames[tri];
            result.querySelector('[data-out="conception"]').textContent = iso(at(14));
            result.querySelector('[data-out="left"]').textContent = left >= 0
                ? (isAr ? 'متبقي ' + left + ' يوم' : left + ' days to go')
                : (isAr ? 'تجاوز الموعد' : 'past the due date');

            var windows = {
                nt_scan: [11 * 7, 13 * 7 + 6], anomaly_scan: [18 * 7, 22 * 7],
                glucose_test: [24 * 7, 28 * 7], third_trimester: [28 * 7, null], full_term: [37 * 7, null]
            };
            var list = result.querySelector('[data-out="milestones"]');
            list.innerHTML = '';
            Object.keys(windows).forEach(function (k) {
                var w = windows[k];
                var li = document.createElement('li');
                li.className = 'flex items-center justify-between gap-2 rounded-lg border border-pink-100 bg-white px-3 py-2';
                var name = document.createElement('span');
                name.textContent = '📅 ' + milestoneNames[k];
                var when = document.createElement('span');
                when.className = 'font-mono text-xs';
                when.textContent = iso(at(w[0])) + (w[1] ? ' → ' + iso(at(w[1])) : '');
                li.appendChild(name);
                li.appendChild(when);
                list.appendChild(li);
            });
            result.classList.remove('hidden');
        }

        function sync() {
            var m = method();
            root.querySelectorAll('[data-calc-only]').forEach(function (el) {
                el.classList.toggle('hidden', el.getAttribute('data-calc-only') !== m);
            });
            dateLabel.textContent = dateLabel.getAttribute('data-' + m);
            render();
        }

        root.querySelectorAll('[data-calc-method]').forEach(function (r) { r.addEventListener('change', sync); });
        root.querySelectorAll('input, select').forEach(function (el) { el.addEventListener('input', render); el.addEventListener('change', render); });
        sync();
    })();
</script>
@endsection
