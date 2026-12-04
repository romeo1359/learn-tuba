# چک‌لیست معماری و ساخت

## Slice A — محیط و معماری
- [x] اسناد الزامی و مهارت گردش‌کار مطالعه شد.
- [x] وضعیت مخزن، runtimeها و افزونه‌های PHP بررسی شد.
- [x] اسناد معماری، تصمیم، استقرار و وضعیت ایجاد شد.
- [x] `composer.lock` تولید و dependencyها روی PHP 8.3 platform حل شد.
- [x] سرویس MySQL واقعی و نسخه آن بررسی شد.

## Slice B — bootstrap
- [x] Laravel 13 انتخاب و مستند شد.
- [x] bootstrap، `.env.example` و ignore محلی `.env.testing`.
- [x] lockfile و ساختار modular.
- [x] اتصال MySQL و migrationهای بنیانی اجرا شد.
- [x] آزمون‌های قیود با MySQL واقعی؛ بدون SQLite.
- [ ] توکن‌های UI RTL و shell پایه.

## Phase 2 — بنیاد تولید و MySQL
- [x] dependency install، composer validate و platform check.
- [ ] composer audit (مسدود: Packagist security advisory endpoint timeout).
- [x] migration، rollback، تکرار migration روی DB تست جداگانه.
- [x] آزمون‌های schema/unique/FK/واحد پول روی MySQL.
- [ ] اتصال و قواعد واقعی DirectAdmin (هنوز اطلاعات هاست ارائه نشده).

## دروازه انتشار
- [ ] هاست DirectAdmin واقعی: document root، PHP، MySQL، Cron، HTTPS، منابع.
- [ ] قرارداد SMS، SpotPlayer و بانک با آزمون واقعی مجاز.
- [ ] بازبینی امنیت، دسترسی‌ها، آزمون‌ها، ساخت asset و بسته انتشار.
