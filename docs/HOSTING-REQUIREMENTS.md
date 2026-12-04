# نیازمندی‌های هاست — آکادمی طوبا

این سند معیار پذیرش است، نه تأیید هاست فعلی. هیچ DirectAdmin زنده‌ای برای این مرحله ارائه نشده است.

## الزامات

- PHP وب و CLI نسخه 8.3 یا بالاترِ سازگار با lockfile؛ افزونه‌های موردنیاز Laravel و `composer check-platform-reqs`، به‌ویژه `pdo_mysql`, `mbstring`, `openssl`, `fileinfo`, `tokenizer`, `xml`, `ctype`, `json`, `curl` و `bcmath` در صورت نیاز کد.
- MySQL 8 با InnoDB و `utf8mb4`، امکان ساخت database/user مجزا و دسترسی محدود همان کاربر.
- HTTPS فعال، فضای میزبانی مطابق پلن (نیاز اعلامی محصول 20 GB)، فضای کافی برای نسخه فعلی، نسخه جدید و backup.
- دسترسی File Manager و امکان نگهداری سورس، `.env`، `vendor`، لاگ و فایل خصوصی بیرون document root. تنها `public/` در دسترس HTTP قرار گیرد.
- Cron Jobs اختیاری برای کارهای زمان‌بندی‌شده؛ مسیر دقیق PHP CLI، محدودیت زمان و نحوه جلوگیری از اجرای هم‌پوشان باید از میزبان گرفته شود.
- ارسال HTTPS خروجی برای سرویس‌های مجاز؛ جزئیات سرویس‌ها تا دریافت قرارداد واقعی تنظیم نمی‌شوند.

## آزمون پذیرش روی هاست

نسخه PHP وب/CLI و افزونه‌ها را با `phpinfo` عمومی نسنجید؛ از پنل/پشتیبانی هاست یا یک اسکریپت موقت محدود و حذف‌شونده استفاده کنید. سپس بسته واقعی را در staging نصب کنید، دسترسی HTTP به `.env`, `vendor`, `storage` و سورس را رد کنید، migration و backup/restore را با داده آزمایشی بررسی و گزارش را ثبت کنید. تا آن زمان وضعیت هاست «تأییدنشده» است.

## شبیه‌سازی دو layout محلی

برای Mode B، `tools/prepare-mode-b.ps1` فقط front controller واگذارکننده و assetهای build را در یک public_html خالی می‌سازد؛ مسیر برنامه باید بیرون public_html باشد. برنامه از مسیر واقعی خود boot می‌شود و Vite manifest را از `app/public/build` می‌خواند، درحالی‌که URLهای `/build/...` از public_html پاسخ می‌گیرند. اسکریپت فایل موجود را بازنویسی نمی‌کند.

`tools/verify-deployment-layouts.ps1` هر دو layout را با PHP built-in server شبیه‌سازی می‌کند. این آزمون، HTTPS/Apache DirectAdmin و تنظیم واقعی مسیرهای home را اثبات نمی‌کند.

برای Cron هاست، پس از migration و تنظیم cache database، فرمان زمان‌بندی‌شده `php artisan schedule:run` را هر دقیقه اجرا کنید. زمان اجرای واقعی PHP CLI و syntax مسیر Cron را از ارائه‌دهنده بگیرید. برنامه worker پایدار لازم ندارد؛ worker زمان‌بندی‌شده حداکثر ۱۰۰ job یا ۴۵ ثانیه اجرا می‌شود و lock یک‌دقیقه‌ای overlap را مهار می‌کند.
