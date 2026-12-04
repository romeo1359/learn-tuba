<!doctype html>
<html lang="fa" dir="rtl">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex,nofollow">
    <meta name="theme-color" content="#fff8ef">
    <title>@yield('title', 'مدیریت آکادمی طوبا')</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-cream text-ink antialiased">
    <a href="#admin-main" class="sr-only focus:not-sr-only focus:fixed focus:right-4 focus:top-4 focus:z-50 focus:rounded-xl focus:bg-white focus:px-4 focus:py-3">رفتن به محتوای اصلی</a>
    <header class="border-b border-cocoa/10 bg-white/80">
        <div class="mx-auto flex max-w-7xl items-center justify-between gap-4 px-4 py-4 sm:px-6 lg:px-8">
            <a href="{{ route('admin.dashboard') }}" class="font-bold text-cocoa">آکادمی طوبا <span class="font-normal text-ink/60">/ مدیریت</span></a>
            <nav aria-label="ناوبری مدیریت" class="flex items-center gap-3 text-sm">
                <a class="font-semibold text-cocoa hover:underline" href="{{ route('admin.dashboard') }}">پیشخوان</a>
                @can('health.view')<a class="font-semibold text-cocoa hover:underline" href="{{ route('admin.health') }}">سلامت سامانه</a>@endcan
                @can('system.manage')<a class="font-semibold text-cocoa hover:underline" href="{{ route('admin.integrations') }}">یکپارچه‌سازی‌ها</a>@endcan
                <form method="post" action="{{ route('admin.logout') }}">@csrf<button class="rounded-xl border border-cocoa/20 px-3 py-2 font-semibold text-cocoa hover:bg-rose/30">خروج</button></form>
            </nav>
        </div>
    </header>
    <main id="admin-main" class="mx-auto max-w-7xl px-4 py-8 sm:px-6 sm:py-10 lg:px-8">@yield('content')</main>
</body>
</html>
