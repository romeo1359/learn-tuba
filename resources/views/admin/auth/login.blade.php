@extends('layouts.admin-guest')

@section('title', 'ورود مدیران | آکادمی طوبا')

@section('content')
<section class="mx-auto flex min-h-[75svh] max-w-lg items-center px-4 py-10 sm:px-6">
    <div class="w-full rounded-3xl border border-cocoa/10 bg-white p-6 shadow-sm sm:p-9">
        <p class="text-sm font-bold text-honey">ورود امن</p>
        <h1 class="mt-2 text-2xl font-bold text-cocoa">پنل مدیریت آکادمی</h1>
        <p class="mt-3 text-sm leading-7 text-ink/70">شمارهٔ همراه و گذرواژهٔ مدیر را وارد کنید. پس از آن، کد عامل دوم درخواست می‌شود.</p>
        @if ($errors->any())<div role="alert" class="mt-5 rounded-2xl border border-red-200 bg-red-50 p-4 text-sm text-red-900">{{ $errors->first() }}</div>@endif
        <form method="post" action="{{ route('admin.login.store') }}" class="mt-6 space-y-5">
            @csrf
            <div><label for="phone" class="mb-2 block text-sm font-semibold">شمارهٔ همراه</label><input id="phone" name="phone" type="tel" inputmode="tel" autocomplete="username" required maxlength="32" value="{{ old('phone') }}" class="min-h-12 w-full rounded-xl border border-cocoa/20 bg-cream px-4 text-left" dir="ltr" aria-describedby="phone-hint"><p id="phone-hint" class="mt-2 text-xs text-ink/60">مانند ۰۹۱۲۱۲۳۴۵۶۷</p></div>
            <div><label for="password" class="mb-2 block text-sm font-semibold">گذرواژه</label><input id="password" name="password" type="password" autocomplete="current-password" required maxlength="255" class="min-h-12 w-full rounded-xl border border-cocoa/20 bg-cream px-4" dir="ltr"></div>
            <button type="submit" class="min-h-12 w-full rounded-xl bg-cocoa px-5 font-bold text-white transition hover:bg-cocoa/90">ادامه</button>
        </form>
        <p class="mt-6 text-xs leading-6 text-ink/55">حساب مدیر فقط در نصب امن ساخته می‌شود؛ حساب یا گذرواژهٔ پیش‌فرضی وجود ندارد.</p>
    </div>
</section>
@endsection
