@extends('layouts.admin-guest')

@section('title', 'تأیید دومرحله‌ای | آکادمی طوبا')

@section('content')
<section class="mx-auto flex min-h-[75svh] max-w-lg items-center px-4 py-10 sm:px-6">
    <div class="w-full rounded-3xl border border-cocoa/10 bg-white p-6 shadow-sm sm:p-9">
        <p class="text-sm font-bold text-honey">مرحلهٔ دوم ورود</p><h1 class="mt-2 text-2xl font-bold text-cocoa">کد تأیید را وارد کنید</h1>
        <p class="mt-3 text-sm leading-7 text-ink/70">کد شش‌رقمی برنامهٔ تأیید هویت یا یکی از کدهای بازیابی را وارد کنید.</p>
        @if ($errors->any())<div role="alert" class="mt-5 rounded-2xl border border-red-200 bg-red-50 p-4 text-sm text-red-900">{{ $errors->first() }}</div>@endif
        <form method="post" action="{{ route('admin.two-factor.verify') }}" class="mt-6 space-y-5">@csrf
            <div><label for="code" class="mb-2 block text-sm font-semibold">کد یک‌بارمصرف یا بازیابی</label><input id="code" name="code" inputmode="numeric" autocomplete="one-time-code" required maxlength="32" class="min-h-12 w-full rounded-xl border border-cocoa/20 bg-cream px-4 text-center text-xl tracking-[.25em]" dir="ltr"></div>
            <button class="min-h-12 w-full rounded-xl bg-cocoa px-5 font-bold text-white">تأیید و ورود</button>
        </form>
    </div>
</section>
@endsection
