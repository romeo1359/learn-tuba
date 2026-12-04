# راهنمای نصب DirectAdmin — وضعیت فعلی

نصب‌گر وب در `public/install.php` و بستهٔ `0.3.0-rc1` پیاده‌سازی شده و روی MySQL محلی آزمایش شده است. این راهنما برای آماده‌سازی نصب است؛ DirectAdmin واقعی هنوز تأیید نشده و این release برای production مجاز نیست.

1. ابتدا از ارائه‌دهنده، PHP وب/CLI و افزونه‌ها، MySQL 8، HTTPS، فضای دیسک و مسیر Cron را دریافت کنید.
2. document root را روی `public/` قرار دهید و کل سورس، `.env`، `vendor`، storage خصوصی و log را بیرون `public_html` نگه دارید.
3. انتشار فقط از ZIP نسخه‌دار و دارای SHA-256 انجام می‌شود؛ نصب وابستگی روی هاست پشتیبانی نمی‌شود.
4. پایگاه داده و کاربر مجزا بسازید و دسترسی کاربر را محدود کنید. اطلاعات اتصال فقط در `.env` خارج web root قرار گیرد.
5. قبل از قراردادن public، یک توکن تصادفی ۳۲ بایتی hex در محیط امن بسازید و فقط فایل یک‌خطی آن را در `storage/framework/install-token` خصوصی قرار دهید. توکن در ZIP نیست. سپس `install.php` را فقط از HTTPS اجرا کنید؛ نصب‌گر PHP و افزونه‌ها را می‌سنجد، اتصال MySQL را بررسی می‌کند، مدیر اولیه را می‌سازد و migrationهای عادی را اجرا می‌کند.
6. پس از پیام تکمیل، حذف token و ایجاد `storage/framework/installed.lock` را تأیید کنید. فایل lock را نگه دارید و `install.php` را عمومی باقی بگذارید؛ درخواست‌های تکراری باید رد شوند.
7. پیش از هر به‌روزرسانی backup بگیرید و روی staging بازیابی را تمرین کنید.

سازگاری این پروژه با DirectAdmin هنوز تأیید نشده است. برای معیارهای آزمون، `HOSTING-REQUIREMENTS.md` را ببینید.

## Mode B و assetها

برنامه در پوشه‌ای مانند `touba_app` بیرون `public_html` باقی می‌ماند. پس از استخراج برنامه و build assets، اسکریپت `tools/prepare-mode-b.ps1 -ApplicationPath <path> -PublicHtmlPath <empty-path>` فایل‌های public را به `public_html` کپی می‌کند و `index.php` و `install.php` واگذارکننده را می‌سازد. assetهای `/build/...` در هر دو سمت اپلیکیشن/وب کپی می‌شوند: Laravel manifest را از مسیر اپ می‌خواند و وب‌سرور فایل را از public_html تحویل می‌دهد.

آزمون محلی هر دو layout: `tools/verify-deployment-layouts.ps1`. این آزمون جای آزمون واقعی DirectAdmin را نمی‌گیرد. migration دستی روی هاست انجام ندهید؛ نصب‌گر فقط پس از دریافت token خصوصی و اتصال به دیتابیس خالی اجرا شود.
