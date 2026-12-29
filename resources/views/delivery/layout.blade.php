<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}" dir="{{ app()->getLocale() === 'ar' ? 'rtl' : 'ltr' }}">
@php($ar = app()->getLocale() === 'ar')
<head>
	<meta charset="utf-8">
	<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
	<meta name="csrf-token" content="{{ csrf_token() }}">
	<title>@yield('title', $ar ? 'التوصيل' : 'Delivery')</title>
	<link rel="preconnect" href="https://fonts.googleapis.com">
	<link href="https://fonts.googleapis.com/css2?family=Cairo:wght@400;600;700;800&family=Plus+Jakarta+Sans:wght@400;600;700;800&display=swap" rel="stylesheet">
	<script src="https://cdn.tailwindcss.com"></script>
	<script>
		tailwind.config = { theme: { extend: {
			fontFamily: { sans: ["{{ $ar ? 'Cairo' : 'Plus Jakarta Sans' }}", 'sans-serif'] },
			colors: { primary: '#0d9488' },
		} } }
	</script>
	<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
	<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/toastr.js/2.1.4/toastr.min.css">
	<script src="https://cdnjs.cloudflare.com/ajax/libs/toastr.js/2.1.4/toastr.min.js"></script>
	<script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js"></script>
	<script>
		window.UserConfig = { notificationSound: {{ auth()->user()->notification_sound ? 'true' : 'false' }} };
	</script>
	@stack('styles')
	<link rel="stylesheet" href="{{ asset('css/theme.css') }}?v=6">
</head>
{{-- Made for a phone in one hand: one column, big buttons, no side menu. --}}
<body class="bg-gray-100 text-slate-800 font-sans antialiased">
	<header class="sticky top-0 z-40 bg-white border-b border-slate-200">
		<div class="max-w-2xl mx-auto px-4 h-16 flex items-center gap-2">
			<a href="{{ route('delivery.orders.index') }}" class="flex items-center gap-2 me-auto min-w-0">
				<img src="/images/full-logo.png" alt="Mostashfa-on" class="h-10 w-auto">
				<span class="font-bold truncate">{{ $ar ? 'التوصيل' : 'Delivery' }}</span>
			</a>
			<x-notification-dropdown />
			<div class="relative" x-data="{ open: false }">
				<button @click="open = !open" type="button" class="w-11 h-11 rounded-full bg-primary/10 text-primary font-bold" aria-label="{{ $ar ? 'حسابي' : 'My account' }}">{{ mb_substr(auth()->user()->name, 0, 1) }}</button>
				<div x-show="open" @click.away="open = false" style="display:none" class="absolute end-0 mt-2 w-48 bg-white rounded-xl shadow-xl border border-slate-100 py-2 text-sm">
					<p class="px-4 py-2 font-bold border-b border-slate-100"><bdi>{{ auth()->user()->name }}</bdi></p>
					<a href="{{ route('user.profile.edit') }}" class="block px-4 py-3 hover:bg-slate-50">{{ $ar ? 'ملفي الشخصي' : 'My profile' }}</a>
					<a href="{{ route('locale', $ar ? 'en' : 'ar') }}" class="block px-4 py-3 hover:bg-slate-50">{{ $ar ? 'English' : 'العربية' }}</a>
					<form method="POST" action="{{ route('logout') }}">
						@csrf
						<button type="submit" class="w-full text-start px-4 py-3 text-red-600 hover:bg-red-50">{{ $ar ? 'تسجيل الخروج' : 'Log out' }}</button>
					</form>
				</div>
			</div>
		</div>
	</header>
	<main class="max-w-2xl mx-auto p-4" style="padding-bottom: calc(1rem + env(safe-area-inset-bottom, 0px));">
		@if(session('success'))
			<div class="mb-4 bg-emerald-50 border border-emerald-200 text-emerald-800 p-3 rounded-xl text-sm" role="status">{{ session('success') }}</div>
		@endif
		@if(session('error'))
			<div class="mb-4 bg-red-50 border border-red-200 text-red-800 p-3 rounded-xl text-sm" role="alert">{{ session('error') }}</div>
		@endif
		@yield('content')
	</main>
    <!-- Firebase SDK -->
    @if(config('services.fcm.api_key'))
    <script src="https://www.gstatic.com/firebasejs/10.7.1/firebase-app-compat.js"></script>
    <script src="https://www.gstatic.com/firebasejs/10.7.1/firebase-messaging-compat.js"></script>
    <script>
        const firebaseConfig = {
            apiKey: "{{ config('services.fcm.api_key', '') }}",
            authDomain: "{{ config('services.fcm.auth_domain', '') }}",
            projectId: "{{ config('services.fcm.project_id', '') }}",
            storageBucket: "{{ config('services.fcm.storage_bucket', '') }}",
            messagingSenderId: "{{ config('services.fcm.messaging_sender_id', '') }}",
            appId: "{{ config('services.fcm.app_id', '') }}"
        };
        
        try {
            firebase.initializeApp(firebaseConfig);
            window.firebase = firebase;
            window.firebaseConfig = firebaseConfig;
            window.FCM_VAPID_KEY = "{{ config('services.fcm.vapid_key', '') }}";
            
            if ('serviceWorker' in navigator) {
                navigator.serviceWorker.ready.then(registration => {
                    registration.active?.postMessage({
                        type: 'FIREBASE_CONFIG',
                        config: firebaseConfig
                    });
                });
            }
        } catch (error) {
            console.error('FCM: Error initializing Firebase SDK:', error);
        }
    </script>
    <script src="{{ asset('js/fcm-token-manager.js') }}?v=1.0.4"></script>
    @endif
    
    <!-- Notification Manager -->
    <script src="{{ asset('js/notification-manager.js') }}?v=1.0.3"></script>
    <script>
        toastr.options = {
            "closeButton": true,
            "debug": false,
            "newestOnTop": true,
            "progressBar": true,
            "positionClass": "toast-top-right",
            "preventDuplicates": false,
            "timeOut": "5000",
            "showEasing": "swing",
            "hideEasing": "linear",
            "showMethod": "fadeIn",
            "hideMethod": "fadeOut"
        };
        @if(app()->getLocale() === 'ar')
        toastr.options.rtl = true;
        @endif
    </script>

@stack('scripts')
</body>
</html>
