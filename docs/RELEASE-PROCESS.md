# فرایند ساخت انتشار

انتشار production فقط از checkout تمیز و پس از audit موفق، آزمون‌های مصوب و build دارایی‌های frontend انجام می‌شود. نسخهٔ `0.3.0-rc1` در این workspace با vendor production و assetهای محلی بسته‌بندی و روی MySQL محلی نصب آزمایشی شده است؛ audit آنلاین timeout شده و آزمون DirectAdmin واقعی انجام نشده است، بنابراین این ZIP release candidate است و production-ready نیست.

## قواعد بسته

- شناسه نسخه ثابت، commit منبع و زمان build در manifest ثبت شود.
- `composer install --no-dev --prefer-dist --optimize-autoloader --no-interaction` روی کپی staging مستقل انجام شود؛ هیچ `.env` یا cache محلی وارد staging نشود.
- فایل‌های `vendor` و دارایی build باید در ZIP باشند تا هاست Composer/Node نخواهد.
- حذف Git، تست‌ها، node_modules، secrets، لاگ، دیتابیس محلی، cache پیکربندی و فایل‌های آپلودشده الزامی است.
- ZIP پس از ساخت با SHA-256 ثبت و روی یک نصب آزمایشی بدون Composer و Node بررسی شود.

اسکریپت `tools/build-release.ps1` بسته‌بندی را پیاده می‌کند، اما خروجی آن به‌تنهایی تأیید production محسوب نمی‌شود. ابتدا الزامات بالا و آزمون‌های واقعی deployment باید پاس شوند.

## نتیجهٔ ساخت محلی (release candidate)

در این workspace، build واقعی `npm run build` تولید `public/build/manifest.json` و فونت‌های Vazirmatn محلی را تأیید کرد. وابستگی‌های production از composer.lock نصب و `check-platform-reqs --no-dev` با موفقیت روی PHP 8.4.8 اجرا شد. هنگام ساخت مشخص شد bootstrap cache توسعه می‌تواند provider متعلق به dev dependency را وارد release کند و storage/logs از workspace کپی شود؛ `tools/build-release.ps1` برای پاک‌سازی هر دو مورد اصلاح شد. نصب‌گر و تست استخراج‌شدهٔ MySQL نیز پیاده و اجرا شدند. به‌علت محدودیت اجرای PowerShell این اجرا از staging معادل محلی و ZIP ابزار tar ویندوز استفاده کرد؛ اجرای نهایی خود اسکریپت PowerShell در این محیط تأیید نشده است.

برای بررسی نصب ZIP از `php tools/verify_installer.php releases/touba-0.3.0-rc1.zip` استفاده می‌شود. ابزار checksum و الگوهای ممنوع بسته را بررسی می‌کند، آن را استخراج می‌کند و بدون Composer/Node نصب کامل را روی دیتابیس disposable محلی `touba_phase2_test` انجام می‌دهد. ابزار پیش از آزمون فقط همین schema محلی را پاک می‌کند. نتیجهٔ موفق محلی جایگزین smoke test روی DirectAdmin نیست.
