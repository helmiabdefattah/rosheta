@extends('pharmacies.layouts.dashboard')

@php
	$l = app()->getLocale() === 'ar';
	$fields = [
		['name', 'text', $l ? 'الاسم' : 'Name', true],
		['email', 'email', $l ? 'البريد الإلكتروني (لتسجيل الدخول)' : 'Email (used to sign in)', true],
		['phone_number', 'tel', $l ? 'رقم الهاتف' : 'Phone', false],
	];
	$input = 'w-full px-3 py-2.5 border border-gray-300 rounded-lg text-sm focus:ring-2 focus:ring-primary focus:border-primary';
@endphp

@section('title', $l ? 'موظفو الصيدلية' : 'Pharmacy staff')
@section('page-title', $l ? 'الموظفون' : 'Staff')

@section('content')
<p class="text-sm text-slate-600 mb-4">{{ $l ? 'كل موظف يدخل بحسابه، ويرى الطلبات والعروض وتصله الإشعارات.' : 'Each person signs in with their own account, sees requests and offers, and gets notifications.' }}</p>
@if($errors->any())
	<div class="mb-4 bg-red-50 border border-red-200 text-red-800 p-3 rounded-xl text-sm" role="alert">@foreach($errors->all() as $error)<p>{{ $error }}</p>@endforeach</div>
@endif

<div class="grid gap-4 lg:grid-cols-2 items-start">
	<div class="bg-white rounded-2xl shadow-sm border border-slate-100 divide-y divide-slate-100">
		@foreach($staff as $member)
			<details class="p-4">
				<summary class="cursor-pointer">
					<strong><bdi>{{ $member->name }}</bdi></strong>
					@if($member->id === auth()->id())<span class="text-xs text-slate-500">({{ $l ? 'أنت' : 'you' }})</span>@endif
					<span class="block text-xs text-slate-500 break-all"><bdi>{{ $member->email }}</bdi></span>
				</summary>
				<form method="POST" action="{{ route('pharmacies.staff.update', $member) }}" class="mt-3 space-y-3">
					@csrf
					@method('PUT')
					@foreach($fields as [$name, $type, $label, $required])
						<label class="block text-sm">{{ $label }}<input type="{{ $type }}" name="{{ $name }}" value="{{ $member->$name }}" @required($required) class="{{ $input }}"></label>
					@endforeach
					<label class="block text-sm">{{ $l ? 'كلمة مرور جديدة (اتركها فارغة لعدم التغيير)' : 'New password (leave blank to keep)' }}<input type="password" name="password" minlength="8" autocomplete="new-password" class="{{ $input }}"></label>
					<button type="submit" class="px-4 py-2.5 bg-primary text-white rounded-lg text-sm font-medium">{{ $l ? 'حفظ' : 'Save' }}</button>
				</form>
				@if($member->id !== auth()->id())
					<form method="POST" action="{{ route('pharmacies.staff.destroy', $member) }}" class="mt-2" onsubmit="return confirm(@js($l ? 'حذف هذا المستخدم؟ لن يستطيع الدخول بعدها.' : 'Remove this user? They will no longer be able to sign in.'));">
						@csrf
						@method('DELETE')
						<button type="submit" class="py-2 text-sm font-medium text-red-600">{{ $l ? 'حذف المستخدم' : 'Remove user' }}</button>
					</form>
				@endif
			</details>
		@endforeach
	</div>
	<form method="POST" action="{{ route('pharmacies.staff.store') }}" class="bg-white rounded-2xl shadow-sm border border-slate-100 p-4 sm:p-6 space-y-3">
		@csrf
		<h3 class="font-bold text-slate-900">{{ $l ? 'إضافة موظف' : 'Add a person' }}</h3>
		@foreach($fields as [$name, $type, $label, $required])
			<label class="block text-sm">{{ $label }}<input type="{{ $type }}" name="{{ $name }}" value="{{ old($name) }}" @required($required) class="{{ $input }}"></label>
		@endforeach
		<label class="block text-sm">{{ $l ? 'كلمة المرور (٨ أحرف على الأقل)' : 'Password (at least 8 characters)' }}<input type="password" name="password" minlength="8" required autocomplete="new-password" class="{{ $input }}"></label>
		<button type="submit" class="w-full px-4 py-3 bg-green-600 text-white rounded-lg text-sm font-bold hover:bg-green-700">{{ $l ? 'إضافة' : 'Add' }}</button>
	</form>
</div>
@endsection
