{{-- Goes inside the list's search form, so it works together with the search. --}}
<label class="inline-flex items-center gap-2 py-2 text-sm text-slate-700 cursor-pointer whitespace-nowrap">
    <input type="checkbox" name="no_login" value="1" @checked(request()->boolean('no_login')) onchange="this.form.submit()"
           class="w-4 h-4 rounded border-slate-300 text-primary focus:ring-primary">
    {{ app()->getLocale() === 'ar' ? 'بدون حساب دخول فقط' : 'No login only' }}
</label>
