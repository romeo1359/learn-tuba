<!DOCTYPE html>
<html lang="fa" dir="rtl">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#fff8ef">
    <meta name="description" content="آموزش قدم‌به‌قدم نان و شیرینی در آکادمی طوبا؛ از تجربه‌ی اول تا مهارت حرفه‌ای.">
    <title>@yield('title', 'آکادمی نان و کیک طوبا')</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen antialiased">
    <a href="#main" class="sr-only focus:not-sr-only focus:fixed focus:right-4 focus:top-4 focus:z-50 focus:rounded-xl focus:bg-white focus:px-4 focus:py-3">رفتن به محتوای اصلی</a>
    <x-site-header />
    <main id="main">@yield('content')</main>
    <x-site-footer />
</body>
</html>
