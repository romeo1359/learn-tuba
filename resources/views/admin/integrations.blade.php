@extends('layouts.admin')

@section('title', 'یکپارچه‌سازی‌ها | مدیریت آکادمی طوبا')

@section('content')
<header>
    <p class="text-sm font-bold text-honey">فقط مدیر سامانه</p>
    <h1 class="mt-2 text-3xl font-bold text-cocoa">یکپارچه‌سازی‌های بیرونی</h1>
    <p class="mt-3 max-w-3xl text-sm leading-7 text-ink/70">راهنمای فنی سرویس‌های پیشنهادی و وضعیت بررسی آن‌ها. هنوز هیچ اتصال، کلید یا تراکنش زنده‌ای در این صفحه فعال نیست.</p>
</header>

<div class="mt-7 grid gap-5 lg:grid-cols-2">
    <section class="rounded-2xl border border-cocoa/10 bg-white p-5 sm:p-6" aria-labelledby="spotplayer-title">
        <div class="flex flex-wrap items-start justify-between gap-3"><h2 id="spotplayer-title" class="text-xl font-bold text-cocoa">SpotPlayer</h2><span class="rounded-full bg-amber-50 px-3 py-1 text-xs font-bold text-amber-900">اتصال تنظیم نشده</span></div>
        <p class="mt-4 text-sm leading-7 text-ink/75">مستندات API سرویس، ساخت و ویرایش لایسنس را از سرور فروشگاه با درخواست JSON و هدر محرمانهٔ <code dir="ltr">$API</code> توضیح می‌دهد. پاسخ ساخت، شناسه و کلید لایسنس دارد؛ این اطلاعات باید پس از خرید موفق در سمت سرور به سفارش متصل شوند.</p>
        <ul class="mt-3 list-inside list-disc space-y-2 text-sm text-ink/75"><li>کلید API فقط در سمت سرور نگه‌داری شود؛ آن را داخل Blade، جاوااسکریپت یا مرورگر هنرجو نگذارید.</li><li>در مثال‌های مستندات، خاموش‌کردن بررسی TLS دیده می‌شود؛ این تنظیم ناامن است و نباید در پیاده‌سازی استفاده شود.</li><li>برای اتصال واقعی، شناسه دوره‌های SpotPlayer و سیاست ساخت/تمدید/لغو لایسنس لازم است.</li></ul>
        <a class="mt-5 inline-flex min-h-11 items-center rounded-xl border border-cocoa/20 px-4 font-semibold text-cocoa hover:bg-rose/20" href="https://spotplayer.ir/help/api" target="_blank" rel="noopener noreferrer">مستندات رسمی SpotPlayer</a>
    </section>

    <section class="rounded-2xl border border-cocoa/10 bg-white p-5 sm:p-6" aria-labelledby="sms-title">
        <div class="flex flex-wrap items-start justify-between gap-3"><h2 id="sms-title" class="text-xl font-bold text-cocoa">Max SMS / پنل‌چی</h2><span class="rounded-full bg-amber-50 px-3 py-1 text-xs font-bold text-amber-900">نیازمند تأیید سرویس</span></div>
        <p class="mt-4 text-sm leading-7 text-ink/75">نشانی مستنداتی که ارسال شد از این محیط قابل‌خواندن نبود. جست‌وجوی وب به مستندات KPanel/IPPanel Edge رسید، اما نام تجاری و مالکیت آن با «Max SMS / پنل‌چی» تأیید نشده است؛ قرارداد endpoint یا روش احراز هویت را حدس نمی‌زنیم.</p>
        <ul class="mt-3 list-inside list-disc space-y-2 text-sm text-ink/75"><li>در مستندات فعلی کاپنل، API key سمت سرور است و ارسال پیامک از اعتبار پنل هزینه دارد.</li><li>درخواست پذیرفته‌شده به‌معنی تحویل قطعی پیام نیست؛ شناسه و وضعیت ارسال باید جداگانه پیگیری شود.</li><li>برای راه‌اندازی OTP، پنل دقیق، API key، خط/الگوی تأییدشده و اجازهٔ ارسال کد ورود را از مالک حساب تأیید کنید.</li></ul>
        <a class="mt-5 inline-flex min-h-11 items-center rounded-xl border border-cocoa/20 px-4 font-semibold text-cocoa hover:bg-rose/20" href="https://docs.panelchi.com/" target="_blank" rel="noopener noreferrer">نشانی مستندات ارسالی</a>
        <a class="mt-3 inline-flex min-h-11 items-center rounded-xl px-4 font-semibold text-cocoa underline" href="https://kpanel.ir/lab/" target="_blank" rel="noopener noreferrer">مستندات قابل‌دسترسی KPanel Edge (تطبیق‌نیافته)</a>
    </section>

    <section class="rounded-2xl border border-cocoa/10 bg-white p-5 sm:p-6" aria-labelledby="zarinpal-title">
        <div class="flex flex-wrap items-start justify-between gap-3"><h2 id="zarinpal-title" class="text-xl font-bold text-cocoa">زرین‌پال</h2><span class="rounded-full bg-amber-50 px-3 py-1 text-xs font-bold text-amber-900">اتصال تنظیم نشده</span></div>
        <p class="mt-4 text-sm leading-7 text-ink/75">مستندات رسمی و نمونهٔ PHP رسمی زرین‌پال به API پرداخت REST نسخهٔ ۴ اشاره دارند. اتصال پرداخت باید ابتدا سفارش و مبلغ immutable را ثبت کند، سپس درخواست authority بسازد و در callback پرداخت را از سمت سرور verify کند.</p>
        <ul class="mt-3 list-inside list-disc space-y-2 text-sm text-ink/75"><li>مدل مالی پروژه مبلغ را به عدد صحیح ریال ذخیره می‌کند؛ واحد ارسال به gateway و شیوهٔ نمایش باید با قرارداد جاری حساب پذیرنده تطبیق داده شود.</li><li>callback مرورگر به‌تنهایی پرداخت را اثبات نمی‌کند؛ تحویل فقط بعد از verify سرور و ثبت idempotent نتیجه مجاز است.</li><li>برای فعال‌سازی، Merchant ID تأییدشده، دامنهٔ callback ثبت‌شده و دسترسی sandbox لازم است. هیچ درخواست پرداخت یا verify از این صفحه اجرا نمی‌شود.</li></ul>
        <a class="mt-5 inline-flex min-h-11 items-center rounded-xl border border-cocoa/20 px-4 font-semibold text-cocoa hover:bg-rose/20" href="https://www.zarinpal.com/docs/" target="_blank" rel="noopener noreferrer">مستندات زرین‌پال</a>
        <a class="mt-3 inline-flex min-h-11 items-center rounded-xl px-4 font-semibold text-cocoa underline" href="https://github.com/ZarinPal-Lab/Zarinpal-RestAPI-Sample-php" target="_blank" rel="noopener noreferrer">نمونهٔ رسمی API زرین‌پال</a>
    </section>

    <aside class="rounded-2xl border border-amber-300 bg-amber-50 p-5 sm:p-6"><h2 class="font-bold text-amber-950">پیش از واردکردن هر کلید</h2><p class="mt-3 text-sm leading-7 text-amber-950">فعلاً فیلد ذخیرهٔ credential یا دکمهٔ «تست اتصال» وجود ندارد، چون هیچ کلید/حسابی به پروژه داده نشده و آزمون زنده می‌تواند پیامک پولی بفرستد یا درخواست مالی بسازد. پس از تأیید مالک حساب و قرارداد هر API، ذخیرهٔ secrets رمزگذاری‌شده و اتصال آزمایشی محدود باید جداگانه پیاده‌سازی شود.</p></aside>
</div>
@endsection
