@extends('admin.layouts.admin')

@section('title', 'Edit User')
@section('page-title', app()->getLocale() === 'ar' ? 'تعديل مستخدم' : 'Edit User')

@section('content')
<div class="bg-white rounded-lg shadow p-6 max-w-3xl">
    <form action="{{ route('admin.users.update', $user) }}" method="POST">
        @csrf
        @method('PUT')

        <div class="space-y-6">
            <div>
                <h3 class="text-lg font-semibold text-slate-900 mb-4">{{ app()->getLocale() === 'ar' ? 'معلومات المستخدم' : 'User Information' }}</h3>
                
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <label for="name" class="block text-sm font-medium text-slate-700 mb-2">
                            {{ app()->getLocale() === 'ar' ? 'الاسم' : 'Name' }} <span class="text-red-500">*</span>
                        </label>
                        <input type="text" name="name" id="name" value="{{ old('name', $user->name) }}" required
                            class="w-full px-4 py-2 border border-slate-300 rounded-lg focus:ring-2 focus:ring-primary focus:border-transparent">
                        @error('name')
                            <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="email" class="block text-sm font-medium text-slate-700 mb-2">
                            {{ app()->getLocale() === 'ar' ? 'البريد الإلكتروني' : 'Email' }} <span class="text-red-500">*</span>
                        </label>
                        <input type="email" name="email" id="email" value="{{ old('email', $user->email) }}" required
                            class="w-full px-4 py-2 border border-slate-300 rounded-lg focus:ring-2 focus:ring-primary focus:border-transparent">
                        @error('email')
                            <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                        @enderror
                    </div>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mt-4">
                    <div>
                        <label for="phone_number" class="block text-sm font-medium text-slate-700 mb-2">
                            {{ app()->getLocale() === 'ar' ? 'رقم الهاتف' : 'Phone' }} @if($user->is_delivery)<span class="text-red-500">*</span>@endif
                        </label>
                        <input type="tel" name="phone_number" id="phone_number" value="{{ old('phone_number', $user->phone_number) }}" @required($user->is_delivery)
                            class="w-full px-4 py-2 border border-slate-300 rounded-lg focus:ring-2 focus:ring-primary focus:border-transparent">
                        @error('phone_number')
                            <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                        @enderror
                    </div>
                    @if($user->is_delivery)
                    <div>
                        <label for="city_id" class="block text-sm font-medium text-slate-700 mb-2">{{ app()->getLocale() === 'ar' ? 'مدينة عمل المندوب' : 'City the delivery person works in' }}</label>
                        <select name="city_id" id="city_id" class="w-full px-4 py-2 border border-slate-300 rounded-lg focus:ring-2 focus:ring-primary focus:border-transparent">
                            <option value="">{{ app()->getLocale() === 'ar' ? 'كل المدن' : 'All cities' }}</option>
                            @foreach($cities as $id => $name)
                                <option value="{{ $id }}" @selected((string) old('city_id', $user->city_id) === (string) $id)>{{ $name }}</option>
                            @endforeach
                        </select>
                    </div>
                        <label class="flex items-center gap-3 cursor-pointer md:mt-7">
                            <input type="checkbox" name="is_active" value="1" {{ old('is_active', $user->is_active) ? 'checked' : '' }} class="w-4 h-4 text-primary border-slate-300 rounded focus:ring-primary">
                            <span class="text-sm font-medium text-slate-700">{{ app()->getLocale() === 'ar' ? 'حساب المندوب مفعّل' : 'Delivery account is active' }}</span>
                        </label>
                    @endif
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mt-4">
                    <div>
                        <label for="password" class="block text-sm font-medium text-slate-700 mb-2">
                            {{ app()->getLocale() === 'ar' ? 'كلمة المرور' : 'Password' }} ({{ app()->getLocale() === 'ar' ? 'اتركه فارغاً للاحتفاظ بالكلمة الحالية' : 'Leave blank to keep current' }})
                        </label>
                        <input type="password" name="password" id="password"
                            class="w-full px-4 py-2 border border-slate-300 rounded-lg focus:ring-2 focus:ring-primary focus:border-transparent">
                        @error('password')
                            <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="password_confirmation" class="block text-sm font-medium text-slate-700 mb-2">
                            {{ app()->getLocale() === 'ar' ? 'تأكيد كلمة المرور' : 'Confirm Password' }}
                        </label>
                        <input type="password" name="password_confirmation" id="password_confirmation"
                            class="w-full px-4 py-2 border border-slate-300 rounded-lg focus:ring-2 focus:ring-primary focus:border-transparent">
                    </div>
                </div>
                <div class="mt-4 py-4 border-t border-slate-100">
                    <label class="flex items-center gap-3 cursor-pointer group">
                        <input type="checkbox" name="notification_sound" value="1" {{ old('notification_sound', $user->notification_sound) ? 'checked' : '' }} 
                            class="w-4 h-4 text-primary border-slate-300 rounded focus:ring-primary">
                        <span class="text-sm font-medium text-slate-700 group-hover:text-primary transition-colors">
                            {{ app()->getLocale() === 'ar' ? 'تفعيل صوت الإشعارات' : 'Enable Notification Sound' }}
                        </span>
                    </label>
                </div>
            </div>
        </div>

        <div class="mt-6 flex items-center justify-end gap-4">
            <a href="{{ route('admin.users.index') }}" class="px-4 py-2 text-slate-700 bg-slate-100 rounded-lg hover:bg-slate-200 transition-colors">
                {{ app()->getLocale() === 'ar' ? 'إلغاء' : 'Cancel' }}
            </a>
            <button type="submit" class="px-4 py-2 bg-green-600 text-white rounded-lg hover:bg-green-700 transition-colors">
                {{ app()->getLocale() === 'ar' ? 'حفظ التغييرات' : 'Save Changes' }}
            </button>
        </div>
    </form>
</div>
@endsection

