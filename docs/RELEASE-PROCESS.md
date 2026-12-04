# فرایند ساخت انتشار

انتشار production فقط از checkout تمیز و پس از audit موفق، آزمون‌های مصوب و build دارایی‌های frontend انجام می‌شود. در این repository هنوز دارایی build وجود ندارد و Composer audit در شبکه قبلی پاسخ نداده است؛ بنابراین ZIP قابل استقرار ساخته نشده است.

## قواعد بسته

- شناسه نسخه ثابت، commit منبع و زمان build در manifest ثبت شود.
- `composer install --no-dev --prefer-dist --optimize-autoloader --no-interaction` روی کپی staging مستقل انجام شود؛ هیچ `.env` یا cache محلی وارد staging نشود.
- فایل‌های `vendor` و دارایی build باید در ZIP باشند تا هاست Composer/Node نخواهد.
- حذف Git، تست‌ها، node_modules، secrets، لاگ، دیتابیس محلی، cache پیکربندی و فایل‌های آپلودشده الزامی است.
- ZIP پس از ساخت با SHA-256 ثبت و روی یک نصب آزمایشی بدون Composer و Node بررسی شود.

اسکریپت `tools/build-release.ps1` بسته‌بندی را پیاده می‌کند، اما خروجی آن به‌تنهایی تأیید production محسوب نمی‌شود. ابتدا الزامات بالا و آزمون‌های واقعی deployment باید پاس شوند.

## نتیجهٔ ساخت محلی (release candidate)

در این workspace، build واقعی `npm run build` تولید `public/build/manifest.json` و فونت‌های Vazirmatn محلی را تأیید کرد. `tools/build-release.ps1` وابستگی‌های production را با Composer از lock نصب و check-platform-reqs را اجرا می‌کند. بستهٔ ساخته‌شده release candidate برای smoke test است؛ چون نصب‌گر وجود ندارد و Composer audit به endpoint امنیتی متصل نشد، برای نصب production تأیید نشده است.

برای بررسی ZIP و boot آزمایشی بدون Composer/Node از `tools/verify-release.ps1 -Archive <zip>` استفاده می‌شود. اسکریپت hash و فهرست ZIP را بررسی، سپس بسته را استخراج و با PHP تنها روی PATH و `.env.testing` موقتِ دیتابیس MySQL آزمایشی اجرا می‌کند. این کار نصب‌گر را آزمایش نمی‌کند.
