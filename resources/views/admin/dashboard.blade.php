@extends('layouts.admin')

@section('title', 'پیشخوان مدیریت | آکادمی طوبا')

@section('content')
<div class="flex flex-col justify-between gap-4 sm:flex-row sm:items-end"><div><p class="text-sm font-bold text-honey">مدیریت آکادمی</p><h1 class="mt-2 text-3xl font-bold text-cocoa">خوش آمدید</h1><p class="mt-2 text-sm text-ink/65">نسخهٔ برنامه: <span dir="ltr">{{ $version }}</span></p></div><a href="{{ route('admin.health') }}" class="inline-flex min-h-11 items-center justify-center rounded-xl border border-cocoa/20 bg-white px-4 font-semibold text-cocoa">بررسی سلامت سامانه</a></div>
<section aria-labelledby="status-heading" class="mt-8"><h2 id="status-heading" class="text-lg font-bold text-cocoa">وضعیت زیرساخت</h2><dl class="mt-4 grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
    <div class="rounded-2xl border border-cocoa/10 bg-white p-5"><dt class="text-sm text-ink/65">پایگاه داده</dt><dd class="mt-2 font-bold {{ $health['database'] ? 'text-green-800' : 'text-red-800' }}">{{ $health['database'] ? 'در دسترس' : 'نامشخص' }}</dd></div>
    <div class="rounded-2xl border border-cocoa/10 bg-white p-5"><dt class="text-sm text-ink/65">ضربان Cron</dt><dd class="mt-2 font-bold text-cocoa">{{ $health['cron'] ? 'فعال' : 'دریافت نشده' }}</dd></div>
    <div class="rounded-2xl border border-cocoa/10 bg-white p-5"><dt class="text-sm text-ink/65">کارهای ناموفق</dt><dd class="mt-2 font-bold text-cocoa">{{ $health['failedJobs'] ?? 'نامشخص' }}</dd></div>
    <div class="rounded-2xl border border-cocoa/10 bg-white p-5"><dt class="text-sm text-ink/65">نصب</dt><dd class="mt-2 font-bold text-cocoa">{{ $health['installation'] ? 'قفل نصب ثبت شده' : 'نیازمند بررسی' }}</dd></div>
</dl></section>
<section class="mt-8 rounded-3xl bg-cocoa p-6 text-white sm:p-8"><h2 class="text-xl font-bold">پایهٔ مدیریت آماده است</h2><p class="mt-3 max-w-2xl text-sm leading-7 text-white/75">این برش، هویت مدیر، عامل دوم و مرزهای مجوز را فراهم می‌کند. ابزارهای کاتالوگ، سفارش و محتوا در مراحل بعدی پیاده می‌شوند.</p></section>
@endsection
