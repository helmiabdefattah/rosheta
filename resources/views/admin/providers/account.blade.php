@extends('admin.layouts.admin')

@php
    $l = app()->getLocale() === 'ar';
@endphp

@section('title', $l ? 'إضافة حساب دخول' : 'Add login account')
@section('page-title', $l ? 'إضافة حساب دخول' : 'Add login account')
@section('page-description', $provider->name)

@section('content')
<div class="max-w-2xl mx-auto">
    <form action="{{ route('admin.providers.account.store', [$type, $provider]) }}" method="POST">
        @csrf
        <x-admin.ui.form-card
            :title="$l ? 'بيانات الحساب الجديد' : 'New account'"
            :description="$l
                ? 'بعد الإنشاء يستطيع صاحب الحساب الدخول واستقبال إشعارات الطلبات وإرسال العروض. احتفظ بكلمة المرور الآن، فلن تظهر مرة أخرى.'
                : 'The owner can then sign in, get request notifications and send offers. Keep the password now: it is not shown again.'">
            <div class="space-y-6">
                <div>
                    <x-admin.ui.label for="account_name" required>{{ $l ? 'اسم صاحب الحساب' : 'Account name' }}</x-admin.ui.label>
                    <x-admin.ui.input name="account_name" :value="old('account_name', $provider->name)" required />
                </div>
                <div>
                    <x-admin.ui.label for="account_email" required>{{ $l ? 'البريد الإلكتروني' : 'Email' }}</x-admin.ui.label>
                    <x-admin.ui.input type="email" name="account_email" :value="old('account_email', $provider->email)" autocomplete="off" required />
                </div>
                <div>
                    <x-admin.ui.label for="account_phone" required>{{ $l ? 'رقم الهاتف' : 'Phone' }}</x-admin.ui.label>
                    <x-admin.ui.input name="account_phone" :value="old('account_phone', $provider->phone)" placeholder="01xxxxxxxxx" autocomplete="off" required />
                </div>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <x-admin.ui.label for="password" required>{{ $l ? 'كلمة المرور' : 'Password' }}</x-admin.ui.label>
                        <x-admin.ui.input type="password" name="password" autocomplete="new-password" required />
                    </div>
                    <div>
                        <x-admin.ui.label for="password_confirmation" required>{{ $l ? 'تأكيد كلمة المرور' : 'Confirm password' }}</x-admin.ui.label>
                        <x-admin.ui.input type="password" name="password_confirmation" autocomplete="new-password" required />
                    </div>
                </div>
                @unless($provider->is_active)
                    <p class="text-sm text-amber-700">{{ $l ? 'الحالة الآن غير نشط، لذلك لن يعمل الحساب حتى يتم التفعيل.' : 'This provider is inactive, so the login will not work until it is activated.' }}</p>
                @endunless
            </div>
        </x-admin.ui.form-card>
        <div class="mt-8 flex items-center justify-end gap-3">
            <a href="{{ route("admin.$type.index") }}" class="px-5 py-2.5 text-sm font-medium text-slate-600 bg-white border border-slate-300 rounded-xl hover:bg-slate-50">{{ $l ? 'إلغاء' : 'Cancel' }}</a>
            <x-admin.ui.button type="submit">{{ $l ? 'إنشاء الحساب' : 'Create account' }}</x-admin.ui.button>
        </div>
    </form>
</div>
@endsection
