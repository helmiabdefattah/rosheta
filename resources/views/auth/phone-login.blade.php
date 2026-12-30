@php $ar = app()->getLocale() === 'ar'; @endphp
<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}" dir="{{ $ar ? 'rtl' : 'ltr' }}">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $ar ? 'الدخول برقم الهاتف' : 'Sign in with your phone' }} - Mostashfa-on</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Cairo:wght@400;600;700;800&family=Plus+Jakarta+Sans:wght@400;600;700;800&display=swap" rel="stylesheet">
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = { theme: { extend: { fontFamily: { sans: ["{{ $ar ? 'Cairo' : 'Plus Jakarta Sans' }}", 'sans-serif'] } } } }
    </script>
    <link rel="stylesheet" href="{{ asset('css/theme.css') }}?v=7">
</head>
<body class="min-h-screen bg-gradient-to-br from-indigo-50 via-sky-50 to-cyan-50 flex items-center justify-center py-12 px-4 font-sans">

    <div class="fixed top-6 {{ $ar ? 'left-6' : 'right-6' }}">
        <a href="{{ route('locale', $ar ? 'en' : 'ar') }}" class="px-4 py-2 rounded-xl bg-white/80 shadow text-sm font-semibold text-slate-700">
            {{ $ar ? 'English' : 'العربية' }}
        </a>
    </div>

    <div class="w-full max-w-md bg-white/90 backdrop-blur rounded-3xl shadow-xl border border-white p-8">
        <div class="flex flex-col items-center gap-3 mb-6">
            <img src="{{ url('/images/mo-logo.png') }}" alt="Mostashfa-on" class="w-20 h-20 rounded-2xl ring-2 ring-sky-200 shadow-md object-contain">
            <h1 class="text-2xl font-black text-slate-900">{{ $ar ? 'الدخول برقم الهاتف' : 'Sign in with your phone' }}</h1>
            <p class="text-sm text-slate-500 text-center">
                {{ $ar ? 'بدون كلمة مرور — سنرسل لك رمزًا. إن لم يكن لديك حساب سننشئه لك.' : 'No password needed — we text you a code. No account yet? We create one for you.' }}
            </p>
        </div>

        @if (session('status'))
            <div class="mb-4 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-800 px-4 py-3 text-sm">{{ session('status') }}</div>
        @endif
        @if (session('dev_code'))
            {{-- Testing only: shown when there is no SMS provider and never in production. --}}
            <div class="mb-4 rounded-xl bg-amber-50 border border-amber-300 text-amber-900 px-4 py-3 text-sm">
                🧪 {{ $ar ? 'وضع التجربة — الرمز:' : 'Test mode — your code:' }}
                <span class="font-mono font-bold text-lg tracking-widest" data-dev-code>{{ session('dev_code') }}</span>
            </div>
        @endif

        @if (! $pending)
            {{-- Step 1: the phone number --}}
            <form method="POST" action="{{ route('login.phone.send') }}" class="space-y-5">
                @csrf
                <div>
                    <label for="phone" class="block text-sm font-semibold text-gray-700 mb-2">{{ $ar ? 'رقم الموبايل' : 'Mobile number' }}</label>
                    <input id="phone" type="tel" name="phone" value="{{ old('phone') }}" required autofocus inputmode="tel" autocomplete="tel" dir="ltr"
                           placeholder="01012345678"
                           class="w-full px-4 py-3 border border-gray-300 rounded-xl text-lg tracking-wide focus:ring-2 focus:ring-sky-500 focus:border-sky-500 outline-none">
                    @error('phone')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
                </div>
                <button class="w-full py-3.5 rounded-xl shadow-lg text-sm font-bold text-white bg-gradient-to-r from-sky-500 via-sky-600 to-cyan-500 hover:from-sky-600 hover:to-cyan-600">
                    {{ $ar ? 'أرسل الرمز' : 'Send me a code' }}
                </button>
            </form>
        @else
            {{-- Step 2: the code (and a name, for a new account) --}}
            <form method="POST" action="{{ route('login.phone.verify') }}" class="space-y-5">
                @csrf
                <p class="text-sm text-slate-600 text-center">
                    {{ $ar ? 'أدخل الرمز المرسل إلى' : 'Enter the code sent to' }}
                    <span class="font-semibold" dir="ltr">{{ $pending['phone'] }}</span>
                </p>
                <div>
                    <label for="code" class="block text-sm font-semibold text-gray-700 mb-2">{{ $ar ? 'رمز التحقق' : 'Code' }}</label>
                    <input id="code" type="text" name="code" required autofocus inputmode="numeric" autocomplete="one-time-code" maxlength="{{ config('otp.length', 6) }}" dir="ltr"
                           class="w-full px-4 py-3 border border-gray-300 rounded-xl text-center text-2xl font-mono tracking-[0.5em] focus:ring-2 focus:ring-sky-500 focus:border-sky-500 outline-none">
                    @error('code')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
                </div>
                @if ($pending['is_new'])
                    <div>
                        <label for="name" class="block text-sm font-semibold text-gray-700 mb-2">
                            {{ $ar ? 'اسمك' : 'Your name' }} <span class="text-gray-400 font-normal">({{ $ar ? 'اختياري' : 'optional' }})</span>
                        </label>
                        <input id="name" type="text" name="name" value="{{ old('name') }}" maxlength="255" autocomplete="name"
                               class="w-full px-4 py-3 border border-gray-300 rounded-xl focus:ring-2 focus:ring-sky-500 focus:border-sky-500 outline-none">
                        <p class="mt-1 text-xs text-gray-400">{{ $ar ? 'حساب جديد — يمكنك إكمال بياناتك لاحقًا.' : 'New account — you can complete your details later.' }}</p>
                    </div>
                @endif
                <button class="w-full py-3.5 rounded-xl shadow-lg text-sm font-bold text-white bg-gradient-to-r from-sky-500 via-sky-600 to-cyan-500 hover:from-sky-600 hover:to-cyan-600">
                    {{ $pending['is_new'] ? ($ar ? 'إنشاء الحساب والدخول' : 'Create account & sign in') : ($ar ? 'دخول' : 'Sign in') }}
                </button>
            </form>
            <div class="mt-4 flex items-center justify-between text-sm">
                <form method="POST" action="{{ route('login.phone.send') }}">
                    @csrf
                    <input type="hidden" name="phone" value="{{ $pending['phone'] }}">
                    <button class="text-sky-600 hover:underline">{{ $ar ? 'أعد إرسال الرمز' : 'Resend code' }}</button>
                </form>
                <form method="POST" action="{{ route('login.phone.reset') }}">
                    @csrf
                    <button class="text-slate-500 hover:underline">{{ $ar ? 'رقم آخر' : 'Use another number' }}</button>
                </form>
            </div>
        @endif

        <p class="mt-6 text-center text-sm text-gray-500">
            <a href="{{ route('login') }}" class="font-semibold text-sky-600 hover:underline">{{ $ar ? 'الدخول بالبريد وكلمة المرور' : 'Sign in with email & password' }}</a>
        </p>
    </div>
</body>
</html>
