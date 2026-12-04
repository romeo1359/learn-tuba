# وضعیت اجرا — آکادمی نان و کیک طوبا

آخرین به‌روزرسانی: ۱۴۰۵/۰۹/۱۳

## Phase 2.7 — نتیجهٔ اجرای محلی (2026-12-04)

### تکمیل‌شده در این نشست

- صفحهٔ «یکپارچه‌سازی‌های بیرونی» به پنل مدیریت و زیر مجوز `system.manage` افزوده شد؛ مدیر سامانه شرح SpotPlayer، پیامک پنل‌چی/Max SMS و زرین‌پال را می‌بیند و مدیر محتوا پاسخ 403 می‌گیرد.
- صفحه فقط مرجع فنی و وضعیت بررسی است؛ هیچ credential، فراخوانی زنده، ارسال پیامک پولی یا تراکنش در آن فعال نیست. تطبیق مستندات `docs.panelchi.com` با سرویس KPanel تأیید نشد و در رابط نیز به‌عنوان نامطمئن نشان داده می‌شود.
- مستندات پشتیبان‌گیری/بازیابی و راهنمای فارسی نصب و محدودیت‌های Cron به‌روز شد. اسکریپت بسته‌بندی و verifier برای چیدمان ZIP شامل `touba_app/` و `public_html/` تغییر کرد.
- ابزار محلی backup/restore، فقط روی دیتابیس دقیق disposable `touba_phase2_test` و host `127.0.0.1`، schema/داده/هویت مدیر/کپی تنظیمات و فایل‌های خصوصی را آزمایش کرد و snapshot اصلی را بازگرداند. مجوز ساخت دیتابیس آزمایشی دوم وجود نداشت؛ بنابراین ابزار دیتابیس دیگری نساخت.

### راستی‌آزمایی واقعی

- `php artisan test --env=testing`: موفق، ۳۲ تست و ۲۳۴ assertion روی MySQL محلی؛ شامل کنترل مجوز صفحهٔ یکپارچه‌سازی.
- `php tools/verify_backup_restore.php`: موفق؛ snapshot اولیهٔ دیتابیس پس از آزمون بازگردانده شد.
- `php tools/verify_installer.php releases/touba-0.3.0-rc1.zip`: موفق؛ نصب و قفل دائمی واقعی بستهٔ RC1 روی محیط disposable بررسی شد؛ این نتیجه جای RC2 را نمی‌گیرد.
- `composer validate --no-check-publish` و `composer check-platform-reqs --lock`: موفق روی PHP CLI 8.4.8.
- `git diff --check`: موفق؛ فقط هشدار استاندارد تبدیل line ending در سه فایل CRLF.
- اسکن کامل Git: ۷ commit و ۱۵۵ blob یکتا، بدون فایل ممنوع یا credential شناخته‌شده. اسکن index پیش از commit نیز ۱۳ مسیر stage‌شده را بدون هشدار گذراند.
- `composer audit --locked`: نتیجهٔ امنیتی قابل‌اتکا در دسترس نیست؛ اتصال Packagist/advisory timeout شد.
- اجرای مجدد `npm run build` تولید assetهای Vite را با موفقیت انجام داد؛ manifest واقعی است.
- اجرای رسمی `tools/build-release.ps1 -Version 0.3.0-rc2` و verifier وابسته به PowerShell در این نشست به‌علت hang شدن PowerShell قابل اتمام نبود. RC2 تولید یا تأیید نشده و ZIP دست‌ساز جایگزین نشده است.

### یافته‌ها و کارهای باز

- مستندات SpotPlayer می‌گوید ساخت/ویرایش لایسنس server-side با API محرمانه انجام شود؛ مثال غیرفعال‌سازی اعتبارسنجی TLS ناامن است و نباید در پیاده‌سازی تکرار شود.
- محتوای مستندات PanelChi از محیط خوانده نشد و ارتباط KPanel با نام Max SMS تأیید نشده؛ endpoint/authentication حدس زده نشده است.
- نمونهٔ رسمی Zarinpal REST v4 نشان می‌دهد callback باید با verify سرور تأیید شود؛ واحد مبلغ و جزئیات حساب پذیرنده باید پیش از اتصال با شرایط جاری پذیرنده تطبیق داده شود.
- PHP 8.3 و DirectAdmin واقعی در دسترس نبودند؛ Cron و دو layout میزبانی در محیط زنده تأیید نشده‌اند. Composer audit نیز به‌علت شبکه نامشخص است.
- وضعیت Git: بررسی remote پیش از push نشان داد `origin/main` در `bc45bd4488e2a46ced56180296bc837e59ddfc7c` بود. commit صفحه و مستندات API با شناسهٔ `8b8593a5fe2e44b54df8373d4113c24c6a46a5f7` بدون force به `origin/main` push شد.
- تغییرات محلی builder و verifier بسته‌بندی هنوز commit/push نشده‌اند چون اجرای PowerShell متوقف می‌شود و RC2 قابل راستی‌آزمایی نیست. دو فایل دستور کار محلی `skill/TOUBA — PHASE 2.7.md` و `skill/TOUBA — PHASE 3A + PHASE 2.6.md` نیز عمداً خارج از commit نگه داشته شدند.

### منابع بررسی API

- SpotPlayer: https://spotplayer.ir/help/api
- مستندات ارسالی پیامک: https://docs.panelchi.com/ (از محیط قابل بازیابی نبود)
- مرجع مقایسه‌ای KPanel که تطبیق آن تأیید نشده: https://kpanel.ir/lab/
- نمونهٔ رسمی ZarinPal: https://github.com/ZarinPal-Lab/Zarinpal-RestAPI-Sample-php

گام بعد: رفع مشکل اجرای PowerShell، اجرای builder رسمی RC2، راستی‌آزمایی ZIP در هر دو layout و سپس تکمیل تست نصب از artifact؛ تا آن زمان انتشار RC2/production تأیید نیست.

## Phase 2.6 و Phase 3A — نتیجهٔ اجرای محلی (2026-12-04)

### پیاده‌سازی

- هویت مدیر، role/permission و محدودیت escalation، ورود همراه رمز و TOTP اجباری در نخستین دسترسی، recovery code یک‌بارمصرف و audit log پیاده شد.
- نصب‌گر standalone فارسی در `public/install.php` اضافه شد: توکن خصوصی، CSRF، rate limit، قفل هم‌زمانی، recovery نصب متوقف‌شده، بررسی PHP/MySQL/مسیر، تولید APP_KEY، مدیر اولیه، migration افزایشی، seed تکرارپذیر و قفل دائمی.
- dashboard سلامت مدیر، database queue/scheduler، private disk و تحویل asset آموزشی با authorization اضافه شد.
- `tools/verify_installer.php` نصب یک ZIP استخراج‌شده را بدون Composer یا Node سمت میزبان بررسی می‌کند. فقط روی `127.0.0.1` و دیتابیس دقیق disposable `touba_phase2_test` عمل می‌کند و پیش از آزمون همان schema مجاز را خالی می‌کند.
- در build release معلوم شد cache توسعه می‌تواند provider متعلق به dev dependency را به بستهٔ production منتقل کند و storage/log ممکن است از workspace وارد ZIP شود. `tools/build-release.ps1` برای حذف این دو منبع آلودگی اصلاح شد.

### راستی‌آزمایی واقعی

- `php artisan test --env=testing`: موفق، ۳۰ تست و ۲۲۴ assertion روی MySQL محلی با PDO MySQL.
- `php tools/verify_mysql_migrations.php`: موفق؛ fresh، rollback هشت migration، اجرای دوباره، بدون تغییر بودن تکرار و ۳۲ جدول InnoDB/utf8mb4.
- `php tools/verify_installer.php releases/touba-0.3.0-rc1.zip`: موفق؛ hash و مسیرهای ممنوع، CSRF، token اشتباه، MySQL credentials اشتباه با پیام redacted، محدودیت هم‌زمانی، بازیابی، retry migration، مدیر اولیه، config تولید و جلوگیری از نصب تکراری.
- `composer validate --no-check-publish`: موفق. `composer check-platform-reqs --no-dev`: موفق روی PHP CLI 8.4.8؛ `pdo_mysql` فعال است.
- `npm run build`: موفق؛ manifest واقعی Vite و asset/font محلی. آزمون layoutهای Mode A و B با PHP web server در اجرای قبلی همین workspace موفق بود؛ درخواست private path رد شد.
- `composer audit --locked`: exit 100؛ Packagist metadata و endpoint advisory timeout دادند، بنابراین audit امنیتی آنلاین نامشخص است.
- برای ZIP از staging معادل محلی و Windows `tar` استفاده شد؛ خود `tools/build-release.ps1` در این نشست قابل اجرا/راستی‌آزمایی نبود. خروجی نهایی با harness نصب واقعی بالا بررسی شده است.

### Release candidate و محدودیت

- مسیر release candidate: `releases/touba-0.3.0-rc1.zip`؛ اندازه و SHA-256 نهایی در کنار artifact ثبت می‌شود.
- روی DirectAdmin واقعی، PHP 8.3، Cron واقعی، HTTPS و backup/restore آزمایش نشده؛ نسخه برای production تأیید نیست.
- Phase 3B آغاز نشده است. کد منبع در commitهای `f86c72a` و `6e00d4b` به `origin/main` push شد؛ ZIP و checksum محلی و خارج از Git هستند.

## Phase 2 — بنیاد تولید و MySQL

### انجام‌شده

- وابستگی‌های Composer نصب و `composer.lock` برای Laravel 13 تولید شد.
- Composer روی PHP 8.3.0 resolve می‌کند تا lockfile به بسته‌های PHP 8.4-only وابسته نشود؛ Symfony 7.4 در lockfile است.
- `.env.example` برای فارسی/MySQL تنظیم و `.env.testing` به `.gitignore` افزوده شد. credential تست فقط در فایل محلی ignoreشده است و نباید commit شود.
- سرویس MySQL واقعی محلی: 8.0.31؛ InnoDB و `utf8mb4`. افزونه PDO MySQL فعال است.
- schema مجزای `touba_phase2_test` و کاربر محدود به همان schema ساخته شد.
- هفت migration: کاربران و نشست، cache، jobs، RBAC/OTP/consent، کاتالوگ، سفارش/دسترسی، پرداخت/audit/outbox.
- فیلدهای مالی عدد صحیح unsigned با نام `_rial` و comment واحد ریال ایران (IRR) هستند.
- تست‌های MySQL واقعی برای engine/collation، نوع و واحد پول، یکتایی تلفن، FK/یکتایی رابطه محصول-جلسه و یکتایی مبلغ رزرو مقصد افزوده شد.
- اسکریپت `tools/verify_mysql_migrations.php` فقط در `APP_ENV=testing`، host محلی و دیتابیس دقیق `touba_phase2_test` مجاز به اجرای reset/rollback است.

### راستی‌آزمایی اجراشده

- `composer install --no-interaction --prefer-dist`: خروج 0؛ ۱۰۸ بسته از lockfile نصب و package discovery موفق شد.
- `composer validate --no-check-publish`: موفق.
- `composer check-platform-reqs --lock`: موفق روی PHP 8.4.8 CLI؛ PDO MySQL جداگانه با اتصال واقعی تأیید شد.
- `composer audit --locked`: اجرا شد اما نتیجه نداد؛ API امنیتی Packagist پس از timeout پاسخ نداد. وضعیت آسیب‌پذیری‌ها نامعلوم است.
- `php artisan test`: موفق؛ ۸ آزمون و ۱۰۸ assertion، شامل آزمون‌های یکپارچگی روی MySQL 8.0.31.
- `php tools/verify_mysql_migrations.php`: موفق؛ migrate:fresh، rollback هر ۷ migration، migrate مجدد و اجرای بی‌تغییر بعدی؛ ۳۲ جدول بررسی‌شده InnoDB/utf8mb4 بودند.
- `php -l` روی migrationها و ابزار verification: موفق.
- lock اولیه Symfony 8.2 را انتخاب می‌کرد و با PHP 8.3 ناسازگار بود. خطا کشف و lockfile به Symfony 7.4 بازحل شد؛ `symfony/console` قفل‌شده حداقل PHP 8.2 می‌خواهد.
- داده‌های تأیید نشده فقط در دیتابیس تست مجزا ایجاد/پاک‌سازی شدند؛ هیچ دیتابیس production یا سرویس زنده‌ای لمس نشد.

### محدودیت‌ها و یافته‌های امنیتی

- Packagist metadata و endpoint audit ناپایدارند؛ نصب lockfile موفق شد اما `composer audit` را باید با شبکه سالم تکرار کرد.
- workspace از قبل Git نبود؛ برای درخواست صریح کاربر Git محلی initialize شد و commit `63286e7` فقط شامل `.gitignore`, `composer.json`, `composer.lock` است. هیچ فایل `.env` در commit نیست. بقیه تغییرات فاز در workspace باقی مانده‌اند.
- هاست DirectAdmin هنوز در دسترس بررسی نیست؛ PHP وب/CLI، MySQL آن، extensions، جداسازی document root، Cron، HTTPS خروجی، منابع و backup/restore نامعلوم‌اند.
- حساب تست کم‌اختیار و محدود به schema تست است؛ هیچ رمز در خروجی ثبت نشده و `.env.testing` ignore می‌شود.
- حساب بانکی فعال یا اطلاعات بانکی/SMS/SpotPlayer/دامنه وارد نشده است.
- رزرو مبلغ مقصد یکتا می‌ماند تا پس از پنجره قرنطینه از جدول reservation آزاد شود؛ منطق چرخه عمر و قفل همزمانی در فاز پرداخت پیاده‌سازی خواهد شد.
- برنامه هنوز محصول کامل یا آماده انتشار نیست. هیچ ادعای تأیید audit امنیتی یا سازگاری هاست نشده است.

## فایل‌های فاز

- `composer.json`, `composer.lock`, `.gitignore`, `.env.example`, `phpunit.xml`, `config/database.php`
- `database/migrations/*`
- `tests/Feature/MySqlFoundationSchemaTest.php`
- `tools/verify_mysql_migrations.php`
- `docs/ARCHITECTURE.md`, `docs/DECISIONS.md`, `docs/DEPLOYMENT.md`, `docs/ARCHITECTURE-CHECKLIST.md`

## گام بعد

Phase 3: هویت و RBAC اجرایی — نرمال‌سازی شماره ایرانی، OTP امن با digest keyed/expiry/مصرف اتمی/rate limit، سیاست‌های دسترسی سمت سرور و آزمون‌های privilege boundary روی MySQL. قبل از فاز انتشار، `composer audit --locked` و ماتریس واقعی هاست باید تکمیل شوند.

## Phase 2.5 — زیرساخت استقرار هاست اشتراکی (بخش محلی)

### انجام‌شده در این برش
- الزامات دائمی DirectAdmin، خارج بودن سورس و اسرار از document root، نصب بدون Composer/Node روی هاست، Cron محدود، حفظ backup و حدود rollback به `skill/AGENTS.md` افزوده شد.
- راهنمای نیازمندی هاست، فرایند انتشار، نصب DirectAdmin فارسی، update/restore فارسی و checklist امنیت ایجاد شد.
- `tools/build-release.ps1` برای staging جداگانه، نصب Composer production در محیط build، حذف `.env*`/داده storage/cache/Git/test، افزودن template و دایرکتوری‌های runtime، manifest نسخه و SHA-256 نوشته شد. اگر assetهای frontend حاضر نباشند build را رد می‌کند؛ فایل‌ها را overwrite نمی‌کند.

### راستی‌آزمایی واقعی
- `php artisan test`: موفق، 8 تست و 108 assertion روی MySQL محلی واقعی (PHP CLI 8.4.8، PDO MySQL فعال).
- `composer validate --no-check-publish`: موفق.
- `composer check-platform-reqs --lock`: موفق روی PHP 8.4.8؛ PHP 8.3 واقعی در دسترس نبود.
- parse اسکریپت PowerShell: موفق.
- اجرای gate بسته‌سازی: با وضعیت مورد انتظار رد شد، چون `public/build/manifest.json` و دارایی‌های کامپایل‌شده وجود ندارند؛ ZIP ساخته نشد.
- `composer audit --locked`: ناموفق با exit 1؛ Packagist و API امنیتی timeout شدند. وضعیت آسیب‌پذیری‌ها نامعلوم است، نه پاک.

### محدودیت‌ها و موانع
- نصب‌گر وب امن، Mode B خارج از public_html با مسیر bootstrap سازگار، queue/cron اجرایی، صفحه سلامت، بسته release و آزمون نصب ZIP پیاده/تأیید نشده‌اند.
- هیچ DirectAdmin واقعی، PHP 8.3 واقعی، staging وب یا مسیر Cron برای آزمایش ارائه نشده است؛ سازگاری هاست تأییدشده نیست.
- `docs/PRD-fa.md` در ریشه موجود نیست؛ PRD موجود در `skill/PRD-fa.md` قرار دارد. هیچ رفتار محصولی خارج از زیرساخت فاز افزوده نشد.
- Git remote تنظیم نیست؛ این برش commit یا push نشده و هیچ عملیات راه‌دور/زنده انجام نشده است.

### گام بعد
رفع دسترسی شبکه برای `composer audit`, آماده‌سازی build محلی معتبر با assetها و آزمون ZIP نصب‌شده؛ سپس طراحی و پیاده‌سازی نصب‌گر مقاوم در برابر تصاحب اولیه، روی دیتابیس disposable و محیط staging. فاز 3 شروع نشده است.

## Phase 2.5 — پیاده‌سازی ادامه‌یافته (2026-12-04)

### پیاده‌سازی تکمیل‌شده در این برش
- Frontend واقعی Blade/Vite/Tailwind 4/Alpine اضافه شد: صفحهٔ خانهٔ فارسی RTL، layout مشترک، header/footer و button component، ناوبری موبایل و design tokenهای طوبا. Fontsource Vazirmatn به شکل dependency محلی اضافه شد؛ هیچ CDN فونتی در صفحه نیست.
- `npm install` و `npm run build` واقعاً اجرا شدند. `public/build/manifest.json` و CSS/JS/hashدار و فایل‌های فونت ساخته شدند؛ manifest دستی نیست.
- Mode B با `tools/prepare-mode-b.ps1` برای public_html خالی پیاده شد: فقط front controller delegate و public assets کپی می‌شود؛ برنامه/vendor/storage بیرون public_html می‌مانند. `tools/verify-deployment-layouts.ps1` هر دو layout را با PHP built-in server شبیه‌سازی کرد؛ صفحه و CSS در هر دو HTTP 200 و probeهای `.env`, `vendor` و `storage` رد شدند.
- Queue از database backend استفاده می‌کند. Scheduler در هر دقیقه worker محدود (حداکثر 100 job/45 ثانیه، 3 تلاش، timeout سی‌ثانیه) و heartbeat یک‌هفته‌ای را با overlap lock اجرا می‌کند. `php artisan schedule:list` با APP_ENV=testing و MySQL آن‌ها را نشان داد.
- `tools/build-release.ps1` از checkout با composer.lock، 78 dependency production را install کرد، optimized autoloader/package discovery را ساخت، platform requirements را روی PHP 8.4.8 بررسی کرد، و ZIP versioned با manifest/checksum تولید کرد.
- `tools/verify-release.ps1` checksum و فهرست را سنجید و ZIP را در temp استخراج کرد. با PATH محدود به PHP و Windows System32 (بدون Composer/Node) smoke HTTP موفق بود. فایل‌های خصوصی HTTP قابل‌دسترسی نبودند.
- `.gitignore` اکنون `.env.*` را به‌جز `.env.example` و `.laravel-staging` را پوشش می‌دهد. Pattern scan روی فایل‌های source قابل commit موردی پیدا نکرد.

### نتایج آزمون
- `npm run build`: موفق؛ Vite 7.3.8، manifest موجود، Vazirmatn self-hosted.
- `php artisan test`: موفق؛ 9 تست، 114 assertion، شامل MySQL واقعی با PDO MySQL.
- `tools/verify-deployment-layouts.ps1`: Mode A و Mode B هر دو موفق؛ homepage/assets 200 و private probes رد شدند.
- `tools/verify-release.ps1 -Archive releases/touba-0.2.0-phase25-rc2.zip`: موفق؛ ZIP extracted boot smoke بدون Composer/Node. این آزمون نصب اولیه نیست.
- `composer validate --no-check-publish`: موفق؛ `composer check-platform-reqs --no-dev` در staging موفق روی PHP 8.4.8. PHP 8.3 واقعی موجود نیست.
- PowerShell parse و `git diff --check`: موفق.
- `composer audit --locked`: exit 1 به‌دلیل timeout در Packagist metadata و security advisories؛ نتیجهٔ آسیب‌پذیری نامعلوم.

### بستهٔ محلی
- Path: `releases/touba-0.2.0-phase25-rc2.zip`
- Size: 8,885,880 bytes
- SHA-256: `84dcc2fb6ae08be51474f51ecf630752f7debdd632bacf5d3a810143795d0203`
- وضعیت: release candidate آزمایشی؛ برای نصب production تأیید نشده است.

### کارهای باز/مسدود
- نصب‌گر secure wizard و تست unauthorized/interrupted/repeated install هنوز وجود ندارند. مدل user فعلی با schema users هم‌خوان نیست و احراز هویت/نقش مدیریتی اجرایی وجود ندارد؛ administrator creation و health dashboard امن بدون شروع Phase 3 قابل پیاده‌سازی نیستند.
- Private file authorization/delivery و dashboard failed-jobs نیازمند auth/policies است. Queue/heartbeat تنظیم شده اما job-domain semantics و cron واقعی هاست آزموده نشده‌اند.
- DirectAdmin واقعی، PHP 8.3، HTTPS، web/CLI configuration و cron host ارائه نشده؛ دو layout فقط local simulation شده‌اند.
- Remote GitHub بدون refs قابل دریافت مشاهده شد و `origin` محلی تنظیم شد. Push نیازمند مجوز صریح است و انجام نشد.
- Phase 3 آغاز نشده است.

### بستهٔ نهایی commit شده
- Release: `releases/touba-0.2.0-phase25-rc3.zip` (8,889,165 bytes)
- SHA-256: `aabd17fb366c76c470849a1df6c1d791f309f8eb6a1b0cb9f854c8a44366563a`
- Manifest منبع را commit `647ee96` ثبت می‌کند. ZIP با `tools/verify-release.ps1` از نظر hash/محتوا بررسی و در محیط استخراج‌شده بدون Composer/Node با PHP و MySQL آزمایشی smoke-test شد.
- commit محلی منبع: `647ee96 Build Touba shared-hosting foundation`. Commit گزارش نهایی انتشار پس از این سطرها جدا ثبت می‌شود. هیچ push انجام نشد.
