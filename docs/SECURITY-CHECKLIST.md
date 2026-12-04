# چک‌لیست امنیت انتشار

- [x] `composer validate` و `composer check-platform-reqs --no-dev` موفق؛ `composer audit --locked` به‌علت timeout نامشخص است
- [x] بستهٔ release شامل `.env.example` است و verifier در ZIP `.env`, database dumps, keys, logs و development roots را رد می‌کند
- [x] Composer production و assetهای محلی build شده‌اند؛ ZIP دارای manifest و SHA-256 است
- [x] دو layout شبیه‌سازی شده؛ فایل‌های خصوصی HTTP رد شدند. DirectAdmin واقعی هنوز تأیید نشده است
- [x] نصب‌گر HTTPS را برای production الزام می‌کند، debug را خاموش می‌کند، APP_KEY تصادفی می‌سازد و session secure تنظیم می‌کند
- [x] نصب‌گر token خصوصی، CSRF، rate limit، قفل نصب هم‌زمان و دائمی و recovery دارد؛ ZIP از استخراج تست شده است
- [x] مدیر اولیه بدون رمز پیش‌فرض ساخته می‌شود و TOTP در اولین ورود اجباری است
- [ ] backup و restore، حفظ `.env` و آپلودها و update هنوز روی staging واقعی تمرین نشده‌اند
- [x] Cron محدود و بدون هم‌پوشانی پیکربندی شده؛ endpoint عمومی اجرای فرمان وجود ندارد
- [x] فایل آموزشی خصوصی فقط پس از authorization تحویل می‌شود؛ تست traversal و entitlement اجرا شده است
- [x] این گزارش local simulation را از آزمون واقعی DirectAdmin جدا می‌کند

موارد باز: audit آنلاین به شبکهٔ پایدار نیاز دارد؛ DirectAdmin، PHP 8.3 واقعی، backup/restore و Cron واقعی هنوز آزموده نشده‌اند. Release `0.3.0-rc1` آزمایشی است و برای production مجاز نیست.

## وضعیت فاز در workspace فعلی

Frontend فارسی/RTL و Mobile First، assetهای Vite با فونت محلی، layout mode B و شبیه‌سازی mode A/B، صف database، اجرای محدود scheduler، هویت مدیر/TOTP/RBAC، health dashboard و تحویل امن فایل خصوصی پیاده‌سازی شده‌اند. جزئیات نتایج و hash بستهٔ release candidate در `docs/STATUS.md` است.

محدودیت‌های باز: checkout پاک و اجرای script PowerShell release در محیط فعلی، audit آنلاین، PHP 8.3 واقعی و آزمون زندهٔ DirectAdmin. هیچ مسیر عمومی Artisan یا credential مدیر پیش‌فرض ایجاد نشده است.
