# Touba repository instructions
Read docs/PRD-fa.md and docs/STATUS.md (if present) before changes. MEGA-PROMPT.md specifies the initial implementation scope. Use $touba-engineering for implementation, review, security, migrations, UI and release work. Preserve Persian RTL/Mobile First and Laravel/PHP/MySQL/DirectAdmin constraints. Communicate in Persian; code identifiers in English. Never invent integration endpoints or test results. No live SMS, payment, deployment, secrets, destructive actions or production migrations without explicit approval. Keep private files outside web root; server-side authorization, transactional money and idempotency mandatory. Record decisions, tests and blockers in docs/STATUS.md after each slice. Do not commit secrets. Verify actual environment before claiming compatibility. Do not treat scaffolding as a finished product.

## الزامات دائمی DirectAdmin

- انتشار روی هاست بدون SSH باید به صورت ZIP شامل وابستگی‌های production و دارایی‌های از پیش ساخته‌شده باشد؛ اجرای Composer، Node، npm یا Docker روی هاست الزامی نیست.
- کل برنامه، `.env`، `vendor`، لاگ‌ها و storage خصوصی باید بیرون `public_html` بمانند. فقط front controller و دارایی‌های عمومی در ریشه وب باشند.
- Redis، worker دائمی، Supervisor و systemd پیش‌نیاز نیستند. پردازش زمان‌بندی‌شده باید محدود، قابل‌تکرار و مناسب Cron هاست باشد.
- نصب اولیه باید یک‌بارمصرف و مبتنی بر توکن خصوصی تصادفی باشد؛ پس از تأیید کامل نصب قفل شود. رمز مدیر پیش‌فرض ممنوع است.
- نسخه‌های انتشار باید نسخه‌دار باشند، manifest و SHA-256 داشته باشند و هیچ secret، cache محیطی، لاگ یا داده محلی در ZIP نباشد.
- پیش از به‌روزرسانی، نسخه پشتیبان پایگاه داده تهیه شود. `.env` و بارگذاری کاربران حفظ شوند. مهاجرت برگشت‌ناپذیر را نمی‌توان با rollback کد جبران کرد.
- سازگاری واقعی فقط پس از آزمون بسته روی PHP/افزونه‌ها و DirectAdmin واقعی قابل ادعاست؛ شبیه‌سازی جای آن را نمی‌گیرد.
