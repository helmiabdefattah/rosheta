{{-- Shown only when nobody can sign in for this pharmacy or lab. Needs $provider and $type (pharmacies|laboratories). --}}
@if(! ($provider->users_count ?? $provider->users()->count()))
    <span class="flex flex-wrap items-center gap-2 mt-1">
        <span class="inline-flex px-2 py-0.5 text-xs font-semibold rounded-full bg-amber-100 text-amber-800"
              title="{{ app()->getLocale() === 'ar' ? 'لا تصله إشعارات الطلبات ولا يمكنه إرسال عروض' : 'Gets no request notifications and cannot send offers' }}">{{ app()->getLocale() === 'ar' ? 'بدون حساب دخول' : 'No login' }}</span>
        <a href="{{ route('admin.providers.account.create', [$type, $provider]) }}" class="text-xs font-semibold text-primary underline">{{ app()->getLocale() === 'ar' ? 'إضافة حساب' : 'Add login' }}</a>
    </span>
@endif
