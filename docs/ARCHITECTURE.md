# معماری پایه

## هدف

سامانه فارسی و راست‌چین آکادمی نان و کیک طوبا برای یک مدرس؛ شامل فروشگاه عمومی، پنل هنرجو و پنل مدیریت. معماری محصول طبق `skill/PRD-fa.md` یک modular monolith است.

## پشته هدف

- Laravel 13 و PHP 8.3+؛ `composer.json`, `config.platform.php` و lockfile حداقل PHP 8.3 را هدف می‌گیرند. محیط محلی فعلی PHP 8.4.8 است.
- MySQL/InnoDB با `utf8mb4` برای محیط هدف؛ قفل‌گذاری و آزمون هم‌زمانی باید با MySQL واقعی انجام شود.
- Blade، Tailwind CSS، Alpine.js و Vite؛ دارایی build در انتشار همراه پروژه خواهد بود تا Node روی هاست لازم نباشد.
- ماژول‌های دامنه: Identity، Catalog، Learning، Orders، Payments، Marketing، Support، Content، Seo، Settings و Analytics.

## مرزهای امنیتی و استقرار

- فقط پوشه `public/` و front controller باید وب‌دسترس باشد. فایل‌های `.env`، کد برنامه، `vendor`، لاگ و فایل خصوصی باید خارج document root باشند.
- هر دسترسی به محتوای خریداری‌شده در سرور مجوزسنجی می‌شود؛ `noindex` جایگزین احراز هویت نیست.
- مبلغ‌ها عدد صحیح ریال‌اند؛ زمان در UTC ذخیره می‌شود.
- پیامک، پخش ویدئو و تأیید بانکی تا دریافت قرارداد/دسترسی معتبر، adapter غیرفعال دارند؛ رفتار واقعی جعل نمی‌شود.
- استقرار DirectAdmin تا مشاهده‌ی document root امن، PHP CLI/Cron، افزونه‌ها، MySQL و محدودیت‌های واقعی هاست مسدود است.

## مدل مفهومی اولیه

زیرساخت اجرایی در هفت migration فعلی: کاربران/نشست، OTP/RBAC/رضایت، دسته و دوره و جلسه و فایل، محصول و snapshot سفارش و دسترسی، حساب مقصد/قصد پرداخت/رزرو مبلغ/گردش بانکی/match، audit و outbox، به‌علاوه cache/jobs استاندارد Laravel. همه جداول InnoDB و اتصال MySQL از نوع `utf8mb4`. قیود کلیدی شامل تلفن و slug یکتا، روابط foreign key، اقلام تکرارنشدنی، مبلغ رزرو یکتا برای مقصد در طول quarantine، شناسه تراکنش بانکی یکتا برای مقصد و استفاده یکتای هر تراکنش/قصد است. آزمون واقعی MySQL در `tests/Feature/MySqlFoundationSchemaTest.php` است.

تمام ستون‌های مالی با پسوند `_rial` عدد صحیح (unsigned integer/bigint) و comment صریح ریال ایران (IRR) هستند؛ هیچ مبلغی float یا تومان ذخیره نمی‌شود. تومان فقط لایه نمایش آینده است.

## مرز ماژول‌ها

کنترلرهای HTTP نازک و اعتبارسنجی‌شده؛ قواعد کاربردی در سرویس‌های دامنه؛ مجوزها در Policy؛ ارتباط خارجی در adapterهای مستقل؛ فایل private خارج public؛ عملیات مالی، مصرف OTP و اعطای دسترسی در مرز تراکنش و با ثبت audit/outbox.

## محدودیت شناخت فعلی

سازگاری مستقیم هاست DirectAdmin هنوز اثبات نشده است: نسخه PHP/MySQL/افزونه‌ها، document root، Cron CLI، HTTPS خروجی و محدودیت منابع ارائه نشده‌اند. برای جلوگیری از انتخاب بسته ناسازگار، Composer با `config.platform.php=8.3.0` resolve می‌کند؛ lockfile باید فقط بسته‌های قابل اجرا روی baseline را داشته باشد. بهینه‌سازی autoloader در تنظیم محلی غیرفعال است چون optimize در این Windows workspace معطل ماند؛ build انتشار باید جداگانه بررسی و در صورت امکان `composer dump-autoload --optimize` اجرا شود.
