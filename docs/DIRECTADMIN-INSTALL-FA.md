# راهنمای نصب DirectAdmin — وضعیت فعلی

این پروژه هنوز نصب‌گر وب یا بسته انتشار production ندارد؛ این راهنما دستور نصب زنده نیست.

1. ابتدا از ارائه‌دهنده، PHP وب/CLI و افزونه‌ها، MySQL 8، HTTPS، فضای دیسک و مسیر Cron را دریافت کنید.
2. document root را روی `public/` قرار دهید و کل سورس، `.env`، `vendor`، storage خصوصی و log را بیرون `public_html` نگه دارید.
3. انتشار فقط از ZIP نسخه‌دار و دارای SHA-256 انجام می‌شود؛ نصب وابستگی روی هاست پشتیبانی نمی‌شود.
4. پایگاه داده و کاربر مجزا بسازید و دسترسی کاربر را محدود کنید. اطلاعات اتصال فقط در `.env` خارج web root قرار گیرد.
5. نصب را فقط پس از فراهم شدن نصب‌گر امن دارای توکن خصوصی انجام دهید. تا آن زمان migration/seed دستی روی هاست توصیه نمی‌شود.
6. پیش از هر به‌روزرسانی backup بگیرید و روی staging بازیابی را تمرین کنید.

سازگاری این پروژه با DirectAdmin هنوز تأیید نشده است. برای معیارهای آزمون، `HOSTING-REQUIREMENTS.md` را ببینید.

## Mode B و assetها

برنامه در پوشه‌ای مانند `touba_app` بیرون `public_html` باقی می‌ماند. پس از استخراج برنامه و build assets، اسکریپت `tools/prepare-mode-b.ps1 -ApplicationPath <path> -PublicHtmlPath <empty-path>` فایل‌های public را به `public_html` کپی می‌کند و `index.php` را می‌سازد که به `touba_app/public/index.php` واگذار می‌کند. assetهای `/build/...` در هر دو سمت اپلیکیشن/وب کپی می‌شوند: Laravel manifest را از مسیر اپ می‌خواند و وب‌سرور فایل را از public_html تحویل می‌دهد.

آزمون محلی هر دو layout: `tools/verify-deployment-layouts.ps1`. این آزمون جای آزمون واقعی DirectAdmin را نمی‌گیرد. نصب‌گر هنوز آماده نیست؛ migration دستی روی هاست پیشنهاد نمی‌شود.
