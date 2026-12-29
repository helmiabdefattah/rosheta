@php
    $ar = app()->getLocale() === 'ar';
    $t = fn (string $arText, string $enText) => $ar ? $arText : $enText;

    // One page for every audience. Every role signs in through the same form
    // (POST /login works out the account type and sends each to its own
    // dashboard); the picker only changes the wording, the patient's phone-code
    // option and where "create an account" leads.
    $roles = [
        'patient' => [
            'icon' => '🧑', 'label' => $t('مريض', 'Patient'),
            'hint' => $t('اطلب أدويتك وتحاليلك واحجز مع طبيبك، وتابع عروضك وطلباتك.', 'Order medicines and tests, book your doctor, follow your offers and orders.'),
            'field' => $t('رقم الهاتف أو البريد الإلكتروني', 'Phone number or email'),
            'register' => [[route('register'), $t('أنشئ حساب مريض', 'Create a patient account')]],
        ],
        'pharmacy' => [
            'icon' => '💊', 'label' => $t('صيدلية', 'Pharmacy'),
            'hint' => $t('استقبل الروشتات وقدّم عروضك وتابع طلبات التوصيل.', 'Receive prescriptions, send offers and manage deliveries.'),
            'field' => $t('البريد الإلكتروني أو رقم الهاتف', 'Email or phone number'),
            'register' => [[route('service-provider.register.create', 'pharmacy'), $t('سجّل صيدليتك', 'Register your pharmacy')]],
        ],
        'lab' => [
            'icon' => '🧪', 'label' => $t('معمل / أشعة', 'Lab / Radiology'),
            'hint' => $t('استقبل طلبات التحاليل والأشعة وارفع النتائج للمرضى.', 'Receive test and scan requests and upload results for patients.'),
            'field' => $t('البريد الإلكتروني أو رقم الهاتف', 'Email or phone number'),
            'register' => [
                [route('service-provider.register.create', 'laboratory'), $t('سجّل معمل تحاليل', 'Register a lab')],
                [route('service-provider.register.create', 'radiology'), $t('سجّل مركز أشعة', 'Register a radiology centre')],
            ],
        ],
        'doctor' => [
            'icon' => '🩺', 'label' => $t('طبيب / عيادة', 'Doctor / Clinic'),
            'hint' => $t('الأطباء والمساعدون وموظفو العيادة — كلٌّ بحسابه. حساب المساعد ينشئه الطبيب.', 'Doctors, assistants and clinic staff — each with their own account. Assistants use the account their doctor created.'),
            'field' => $t('البريد الإلكتروني أو رقم الهاتف', 'Email or phone number'),
            'register' => [[route('service-provider.register.create', 'doctor'), $t('سجّل كطبيب', 'Register as a doctor')]],
        ],
        'nurse' => [
            'icon' => '👩‍⚕️', 'label' => $t('تمريض', 'Nurse'),
            'hint' => $t('استقبل طلبات التمريض المنزلي وقدّم عروضك وتابع زياراتك.', 'Receive home-nursing requests, send offers and manage your visits.'),
            'field' => $t('البريد الإلكتروني أو رقم الهاتف', 'Email or phone number'),
            'register' => [[route('service-provider.register.create', 'nurse'), $t('سجّل كممرض/ة', 'Register as a nurse')]],
        ],
    ];

    // No sign-up link for a kind of provider an administrator has hidden.
    foreach (['pharmacy' => ['pharmacy'], 'lab' => ['laboratory', 'radiology'], 'doctor' => ['doctor'], 'nurse' => ['nurse']] as $key => $types) {
        $roles[$key]['register'] = array_values(array_filter($roles[$key]['register'], fn ($i) => ! \App\Support\ServiceAvailability::isHidden($types[$i]), ARRAY_FILTER_USE_KEY));
    }

    $initialRole = array_key_exists((string) request('as'), $roles) ? request('as') : (old('role') ?: 'patient');
    if (! array_key_exists($initialRole, $roles)) {
        $initialRole = 'patient';
    }
@endphp
<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}" dir="{{ $ar ? 'rtl' : 'ltr' }}">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $t('تسجيل الدخول', 'Sign in') }} - Mostashfa-on</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Cairo:wght@300;400;500;600;700;800&family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">

    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    fontFamily: {
                        sans: ["{{ $ar ? 'Cairo' : 'Plus Jakarta Sans' }}", 'sans-serif'],
                    }
                }
            }
        }
    </script>
    <style>
        @keyframes blob {
            0%, 100% { transform: translate(0, 0) scale(1); }
            33% { transform: translate(30px, -50px) scale(1.1); }
            66% { transform: translate(-20px, 20px) scale(0.9); }
        }
        .blob { animation: blob 7s infinite; }
        .role-tab[aria-selected="true"] { background: #0284c7; color: #fff; border-color: #0284c7; box-shadow: 0 6px 16px -6px rgba(2, 132, 199, .6); }
    </style>
    <link rel="stylesheet" href="{{ asset('css/theme.css') }}?v=6">
</head>
<body class="min-h-screen bg-gradient-to-br from-indigo-50 via-sky-50 to-cyan-50 relative flex items-center justify-center py-12 px-4 font-sans">

    <!-- Language Toggle -->
    <div class="fixed top-6 {{ $ar ? 'left-6' : 'right-6' }} z-50">
        <a href="{{ route('locale', $ar ? 'en' : 'ar') }}"
           class="flex items-center gap-2 px-4 py-2 bg-white/80 backdrop-blur-md border border-sky-100 rounded-full shadow-sm text-sm font-semibold text-slate-700 hover:bg-white hover:shadow-md transition-all duration-300">
            <svg class="w-5 h-5 text-sky-500" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 5h12M9 3v2m1.048 9.5A18.022 18.022 0 016.412 9m6.088 9h7M11 21l5-10 5 10M12.751 5C11.783 10.77 8.07 15.61 3 18.129"/>
            </svg>
            <span>{{ $ar ? 'English' : 'العربية' }}</span>
        </a>
    </div>

    <div class="absolute inset-0 pointer-events-none overflow-hidden">
        <div class="blob bg-sky-300/25 w-[30rem] h-[30rem] rounded-full absolute -top-28 -left-28 blur-3xl"></div>
        <div class="blob bg-cyan-300/25 w-[30rem] h-[30rem] rounded-full absolute -bottom-28 -right-28 blur-3xl" style="animation-delay: 2s;"></div>
    </div>

    <div class="w-full max-w-lg relative z-10">
        <div class="bg-white/90 backdrop-blur-xl border border-sky-100 rounded-2xl shadow-xl p-6 sm:p-8" data-login>
            <div class="flex flex-col items-center justify-center gap-3 mb-6">
                <img src="{{ url('/images/mo-logo.png') }}" alt="Mostashfa-on" class="w-20 h-20 rounded-2xl ring-2 ring-sky-200 shadow-md object-contain">
                <div class="text-center leading-tight">
                    <div class="text-3xl font-black text-slate-900 tracking-tight">Mostashfa-on</div>
                    <div class="text-base font-medium text-slate-500 mt-1">{{ $t('مرحباً بك — من أنت؟', 'Welcome — who are you?') }}</div>
                </div>
            </div>

            @include('auth.partials.alerts')

            {{-- Who is signing in --}}
            <div class="grid grid-cols-3 sm:grid-cols-5 gap-2 mb-5" role="tablist" aria-label="{{ $t('نوع الحساب', 'Account type') }}">
                @foreach ($roles as $key => $role)
                    <button type="button" role="tab" data-role-tab="{{ $key }}" aria-selected="{{ $key === $initialRole ? 'true' : 'false' }}"
                            class="role-tab flex flex-col items-center gap-1 rounded-xl border border-slate-200 bg-white px-2 py-2.5 text-xs font-bold text-slate-700 hover:border-sky-300 transition">
                        <span class="text-xl leading-none" aria-hidden="true">{{ $role['icon'] }}</span>
                        <span class="leading-tight text-center">{{ $role['label'] }}</span>
                    </button>
                @endforeach
            </div>

            @foreach ($roles as $key => $role)
                <p class="mb-5 text-sm text-slate-500 text-center {{ $key === $initialRole ? '' : 'hidden' }}" data-role-show="{{ $key }}">{{ $role['hint'] }}</p>
            @endforeach

            {{-- Patients: the quickest way in — a code to their phone, no password. --}}
            <div class="{{ $initialRole === 'patient' ? '' : 'hidden' }}" data-role-show="patient">
                <a href="{{ route('login.phone') }}"
                   class="w-full flex justify-center items-center gap-2 py-3.5 px-4 rounded-xl shadow-lg text-sm font-bold text-white bg-gradient-to-r from-emerald-500 to-teal-500 hover:from-emerald-600 hover:to-teal-600 transition">
                    📱 {{ $t('ادخل برقم هاتفك — بدون كلمة مرور', 'Sign in with your phone — no password') }}
                </a>
                <p class="mt-2 text-xs text-center text-slate-400">{{ $t('ليس لديك حساب؟ سننشئه لك تلقائيًا.', 'No account yet? We create one for you.') }}</p>
                <div class="flex items-center gap-3 my-5 text-xs text-slate-400">
                    <span class="flex-1 h-px bg-slate-200"></span>{{ $t('أو بكلمة المرور', 'or with a password') }}<span class="flex-1 h-px bg-slate-200"></span>
                </div>
            </div>

            <form method="POST" action="{{ route('login') }}" class="space-y-5">
                @csrf
                <input type="hidden" name="role" value="{{ $initialRole }}" data-role-input>

                <div>
                    <label for="email" class="block text-sm font-semibold text-gray-700 mb-2">
                        @foreach ($roles as $key => $role)
                            <span class="{{ $key === $initialRole ? '' : 'hidden' }}" data-role-show="{{ $key }}">{{ $role['field'] }}</span>
                        @endforeach
                    </label>
                    <input id="email" type="text" name="email" value="{{ old('email') }}" required autocomplete="username"
                           class="w-full px-4 py-3 border border-gray-300 rounded-xl focus:ring-2 focus:ring-sky-500 focus:border-sky-500 transition duration-200 outline-none placeholder-gray-400"
                           placeholder="{{ $t('مثال: 01012345678 أو name@example.com', 'e.g. 01012345678 or name@example.com') }}">
                    @error('email')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
                </div>

                <div>
                    <label for="password" class="block text-sm font-semibold text-gray-700 mb-2">{{ $t('كلمة المرور', 'Password') }}</label>
                    <input id="password" type="password" name="password" required autocomplete="current-password"
                           class="w-full px-4 py-3 border border-gray-300 rounded-xl focus:ring-2 focus:ring-sky-500 focus:border-sky-500 transition duration-200 outline-none placeholder-gray-400"
                           placeholder="{{ $t('أدخل كلمة المرور', 'Enter your password') }}">
                    @error('password')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
                </div>

                <div class="flex items-center">
                    <input id="remember" name="remember" type="checkbox" class="h-4 w-4 text-sky-600 focus:ring-sky-500 border-gray-300 rounded cursor-pointer">
                    <label for="remember" class="ms-2 block text-sm text-gray-600 cursor-pointer select-none">{{ $t('تذكرني', 'Remember me') }}</label>
                </div>

                <button type="submit"
                        class="w-full flex justify-center py-3.5 px-4 border border-transparent rounded-xl shadow-lg text-sm font-bold text-white bg-gradient-to-r from-sky-500 via-sky-600 to-cyan-500 hover:from-sky-600 hover:to-cyan-600 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-sky-500 transition-all duration-300">
                    {{ $t('تسجيل الدخول', 'Sign in') }}
                </button>
            </form>

            {{-- Where a newcomer of this kind creates an account --}}
            <div class="mt-6 pt-5 border-t border-slate-100 text-center text-sm text-gray-600 space-y-2">
                @foreach ($roles as $key => $role)
                    <div class="{{ $key === $initialRole ? '' : 'hidden' }}" data-role-show="{{ $key }}">
                        @if ($role['register']){{ $t('جديد هنا؟', 'New here?') }}@endif
                        @foreach ($role['register'] as [$href, $text])
                            <a href="{{ $href }}" class="font-bold text-sky-600 hover:text-sky-500 underline decoration-sky-100 underline-offset-4 decoration-2 hover:decoration-sky-500">{{ $text }}</a>@if (! $loop->last) · @endif
                        @endforeach
                    </div>
                @endforeach
                <div>
                    <a href="{{ route('service-provider.register') }}" class="text-xs text-slate-400 hover:text-slate-600 underline underline-offset-4">
                        {{ $t('كل أنواع مقدمي الخدمة (بما فيها الجمعيات الخيرية)', 'All provider types (including charities)') }}
                    </a>
                </div>
            </div>
        </div>

        {{-- Developer mode only (APP_ENV=local): one-click admin sign-in. --}}
        @if (Route::has('dev.login-admin'))
            <form method="POST" action="{{ route('dev.login-admin') }}" class="mt-6">
                @csrf
                <button type="submit"
                        class="w-full py-3 px-4 rounded-xl border-2 border-dashed border-amber-400 bg-amber-50 text-sm font-bold text-amber-800 hover:bg-amber-100 transition-colors">
                    Login
                    <span class="block text-xs font-medium text-amber-600">{{ $t('دخول كمسؤول (وضع المطور)', 'as admin (developer mode)') }}</span>
                </button>
            </form>
        @endif

        {{-- Doctors can still try a full demo clinic, no signup (demo installations only). --}}
        @include('demo.start-card', ['wrapperClass' => 'mt-6'])

        {{-- Production: the sandbox lives on another deployment, so the invitation is a link out to it. --}}
        @include('demo.try-free', [
            'class' => 'mt-6 w-full py-3.5 px-4 rounded-xl shadow-lg text-sm font-bold text-white bg-gradient-to-r from-emerald-500 to-teal-500 hover:from-emerald-600 hover:to-teal-600 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-emerald-500 transition-all duration-300 transform hover:-translate-y-0.5 flex items-center justify-center gap-2',
        ])

        <div class="text-center text-xs text-slate-400 mt-8 font-medium">
            &copy; {{ date('Y') }} Mostashfa-on. {{ $t('جميع الحقوق محفوظة.', 'All rights reserved.') }}
        </div>
    </div>

    <script>
        // The role picker: shows the matching wording / options and remembers
        // the choice on this device. ?as=pharmacy (etc.) preselects a role.
        (function () {
            var root = document.querySelector('[data-login]');
            if (!root) return;
            var input = root.querySelector('[data-role-input]');
            var fromUrl = new URLSearchParams(location.search).get('as');

            function select(role) {
                root.querySelectorAll('[data-role-tab]').forEach(function (tab) {
                    tab.setAttribute('aria-selected', tab.dataset.roleTab === role ? 'true' : 'false');
                });
                root.querySelectorAll('[data-role-show]').forEach(function (el) {
                    el.classList.toggle('hidden', el.dataset.roleShow !== role);
                });
                if (input) input.value = role;
                try { localStorage.setItem('login-role', role); } catch (e) {}
            }

            root.querySelectorAll('[data-role-tab]').forEach(function (tab) {
                tab.addEventListener('click', function () { select(tab.dataset.roleTab); });
            });

            var saved = null;
            try { saved = localStorage.getItem('login-role'); } catch (e) {}
            var start = fromUrl || @json(old('role')) || saved;
            if (start && root.querySelector('[data-role-tab="' + start + '"]')) select(start);
        })();
    </script>
</body>
</html>
