# چک‌لیست امنیت انتشار

- [ ] `composer validate`, `composer audit --locked`, `composer check-platform-reqs` با خروجی ثبت‌شده
- [ ] secret scan؛ `.env*` (جز `.env.example`)، کلیدها، dump، log و cache محیطی در بسته/مخزن نیستند
- [ ] Composer production و assetها در محیط build آماده شده‌اند؛ ZIP دارای manifest و SHA-256 است
- [ ] فقط public directory در document root؛ `.env`, `vendor`, storage خصوصی و source از HTTP غیرقابل‌دسترسی‌اند
- [ ] HTTPS، APP_DEBUG خاموش، APP_KEY یکتا، مجوز فایل حداقلی و session امن
- [ ] نصب‌کننده توکن تصادفی یک‌بارمصرف، CSRF، محدودیت تلاش، قفل هم‌زمانی و قفل نهایی دارد
- [ ] مدیر اولیه بدون رمز پیش‌فرض و بدون تصاحب غیرمجاز ساخته می‌شود
- [ ] backup و بازیابی، حفظ `.env` و آپلودها و update روی staging واقعی آزموده شده‌اند
- [ ] Cron محدود و بدون هم‌پوشانی است؛ endpoint عمومی اجرای فرمان وجود ندارد
- [ ] فایل آموزشی خصوصی فقط پس از authorization تحویل می‌شود؛ upload نوع/اندازه/پسوند را بررسی می‌کند
- [ ] گزارش نهایی تفکیک می‌کند کدام موارد روی DirectAdmin واقعی آزموده شده‌اند

موارد انجام‌نشده در وضعیت فعلی: audit آنلاین نیازمند اتصال پایدار، installer و release بسته‌شده وجود ندارند، و DirectAdmin در دسترس نیست.

## وضعیت فاز در workspace فعلی

Frontend واقعی فارسی/RTL و Mobile First، assetهای Vite با فونت محلی، layout mode B و شبیه‌سازی mode A/B اضافه شدند. صف database و اجرای محدود از Laravel scheduler نیز پیکربندی شد. جزئیات نتایج و hash بستهٔ release candidate در `docs/STATUS.md` است.

محدودیت‌های باز: نصب‌کننده، provision امن administrator، health dashboard محدود به مدیر و authorization برای دانلود فایل خصوصی به احراز هویت/نقش‌های اجرایی وابسته‌اند که هنوز وجود ندارند. این‌ها عمداً با endpoint عمومی یا credential پیش‌فرض دور زده نشده‌اند.
