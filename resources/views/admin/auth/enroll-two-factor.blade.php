@extends('layouts.admin-guest')

@section('title', 'فعال‌سازی عامل دوم | آکادمی طوبا')

@section('content')
<section class="mx-auto flex min-h-[75svh] max-w-xl items-center px-4 py-10 sm:px-6">
    <div class="w-full rounded-3xl border border-cocoa/10 bg-white p-6 shadow-sm sm:p-9">
        <p class="text-sm font-bold text-honey">راه‌اندازی اولیهٔ امنیت</p><h1 class="mt-2 text-2xl font-bold text-cocoa">عامل دوم را فعال کنید</h1>
        <p class="mt-3 text-sm leading-7 text-ink/70">این کلید را در برنامهٔ سازگار با TOTP ثبت کنید. برای حفظ محرمانگی، کلید فقط در این نشست نمایش داده می‌شود و به سرویس بیرونی ارسال نمی‌شود.</p>
        <div class="mt-5 rounded-2xl bg-cream p-4"><p class="text-xs font-semibold text-ink/60">کلید دستی</p><code class="mt-2 block break-all text-left text-lg font-bold tracking-widest text-cocoa" dir="ltr">{{ $secret }}</code></div>
        @if ($errors->any())<div role="alert" class="mt-5 rounded-2xl border border-red-200 bg-red-50 p-4 text-sm text-red-900">{{ $errors->first() }}</div>@endif
        <form method="post" action="{{ route('admin.two-factor.enroll.store') }}" class="mt-6 space-y-5">@csrf
            <div><label for="code" class="mb-2 block text-sm font-semibold">کد شش‌رقمی برنامه</label><input id="code" name="code" inputmode="numeric" autocomplete="one-time-code" required pattern="[0-9]{6}" maxlength="6" class="min-h-12 w-full rounded-xl border border-cocoa/20 bg-cream px-4 text-center text-xl tracking-[.25em]" dir="ltr"></div>
            <button class="min-h-12 w-full rounded-xl bg-cocoa px-5 font-bold text-white">فعال‌سازی و ورود</button>
        </form>
    </div>
</section>
@endsection
