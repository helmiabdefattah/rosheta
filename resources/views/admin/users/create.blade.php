@extends('admin.layouts.admin')

@section('title', app()->getLocale() === 'ar' ? 'إضافة مستخدم' : 'Create User')
@section('page-title', app()->getLocale() === 'ar' ? 'إضافة مستخدم جديد' : 'Create New User')
@section('page-description', app()->getLocale() === 'ar' ? 'أدخل تفاصيل المستخدم الجديد أدناه' : 'Enter the details of the new user below')

@section('content')
<div class="max-w-4xl mx-auto">
    <form action="{{ route('admin.users.store') }}" method="POST">
        @csrf

        <x-admin.ui.form-card :title="app()->getLocale() === 'ar' ? 'معلومات المستخدم' : 'User Information'">
            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                <!-- Name -->
                <div>
                     <x-admin.ui.label for="name" required>{{ app()->getLocale() === 'ar' ? 'الاسم' : 'Name' }}</x-admin.ui.label>
                     <x-admin.ui.input name="name" :value="old('name')" required placeholder="e.g. John Doe" />
                </div>

                <!-- Email -->
                <div>
                    <x-admin.ui.label for="email" required>{{ app()->getLocale() === 'ar' ? 'البريد الإلكتروني' : 'Email' }}</x-admin.ui.label>
                    <x-admin.ui.input type="email" name="email" :value="old('email')" required placeholder="john@example.com" />
                </div>

                <!-- Phone -->
                <div>
                    <x-admin.ui.label for="phone_number">{{ app()->getLocale() === 'ar' ? 'رقم الهاتف' : 'Phone' }}</x-admin.ui.label>
                    <x-admin.ui.input type="tel" name="phone_number" :value="old('phone_number')" placeholder="01xxxxxxxxx" />
                </div>

                <!-- Role -->
                <div class="flex items-center">
                    <label class="flex items-start gap-3 cursor-pointer">
                        <input type="checkbox" name="is_delivery" value="1" {{ old('is_delivery') ? 'checked' : '' }} class="mt-1 w-4 h-4 text-primary border-slate-300 rounded focus:ring-primary">
                        <span class="text-sm">
                            <span class="block font-medium text-slate-800">{{ app()->getLocale() === 'ar' ? 'مندوب توصيل' : 'Delivery person' }}</span>
                            <span class="block text-xs text-slate-500">{{ app()->getLocale() === 'ar' ? 'يرى طلبات التوصيل فقط (رقم الهاتف مطلوب). بدون هذا الاختيار يصبح المستخدم مشرفًا بكامل الصلاحيات.' : 'Sees deliveries only (phone required). Left unchecked, the user becomes an administrator with full access.' }}</span>
                        </span>
                    </label>
                </div>

                    <div>
                        <label for="city_id" class="block text-sm font-medium text-slate-700 mb-2">{{ app()->getLocale() === 'ar' ? 'مدينة عمل المندوب' : 'City the delivery person works in' }}</label>
                        <select name="city_id" id="city_id" class="w-full px-4 py-2 border border-slate-300 rounded-lg focus:ring-2 focus:ring-primary focus:border-transparent">
                            <option value="">{{ app()->getLocale() === 'ar' ? 'كل المدن' : 'All cities' }}</option>
                            @foreach($cities as $id => $name)
                                <option value="{{ $id }}" @selected((string) old('city_id', '') === (string) $id)>{{ $name }}</option>
                            @endforeach
                        </select>
                    </div>

                <!-- Password -->
                <div>
                    <x-admin.ui.label for="password" required>{{ app()->getLocale() === 'ar' ? 'كلمة المرور' : 'Password' }}</x-admin.ui.label>
                    <x-admin.ui.input type="password" name="password" required placeholder="••••••••" />
                </div>

                <!-- Confirm Password -->
                <div>
                    <x-admin.ui.label for="password_confirmation" required>{{ app()->getLocale() === 'ar' ? 'تأكيد كلمة المرور' : 'Confirm Password' }}</x-admin.ui.label>
                    <x-admin.ui.input type="password" name="password_confirmation" required placeholder="••••••••" />
                </div>
            </div>
        </x-admin.ui.form-card>

        <div class="mt-8 flex items-center justify-end gap-3">
             <a href="{{ route('admin.users.index') }}" class="px-5 py-2.5 text-sm font-medium text-slate-600 bg-white border border-slate-300 rounded-xl hover:bg-slate-50 transition-all">
                {{ app()->getLocale() === 'ar' ? 'إلغاء' : 'Cancel' }}
            </a>
            <x-admin.ui.button type="submit">
                {{ app()->getLocale() === 'ar' ? 'حفظ المستخدم' : 'Save User' }}
            </x-admin.ui.button>
        </div>
    </form>
</div>
@endsection
