<?php

declare(strict_types=1);
use Illuminate\Contracts\Console\Kernel;
use Symfony\Component\Console\Output\BufferedOutput;

/*
 * One-time, file-session installer for shared hosting.
 * It intentionally does not bootstrap Laravel until DB migration is requested.
 */
$applicationRoot = dirname(__DIR__);
$frameworkPath = $applicationRoot.'/storage/framework';
$sessionPath = $frameworkPath.'/install-sessions';
$statePath = $frameworkPath.'/installation-state.json';
$tokenPath = $frameworkPath.'/install-token';
$guardPath = $frameworkPath.'/install-guard.lock';
$permanentLockPath = $frameworkPath.'/installed.lock';

foreach ([$frameworkPath, $sessionPath] as $directory) {
    if (! is_dir($directory) && ! @mkdir($directory, 0700, true) && ! is_dir($directory)) {
        http_response_code(503);
        exit('نصب‌گر در حال حاضر در دسترس نیست.');
    }
    @chmod($directory, 0700);
}
if (! is_writable($frameworkPath) || ! is_writable($sessionPath)) {
    http_response_code(503);
    exit('فضای خصوصی نصب قابل نوشتن نیست.');
}

ini_set('session.save_path', $sessionPath);
ini_set('session.use_strict_mode', '1');
ini_set('session.use_only_cookies', '1');
ini_set('session.use_trans_sid', '0');
session_name('touba_install');
$isHttps = (! empty($_SERVER['HTTPS']) && strtolower((string) $_SERVER['HTTPS']) !== 'off')
    || (string) ($_SERVER['SERVER_PORT'] ?? '') === '443';
session_set_cookie_params([
    'lifetime' => 0,
    'path' => '/',
    'secure' => $isHttps,
    'httponly' => true,
    'samesite' => 'Strict',
]);
session_start();
if (! isset($_SESSION['csrf'])) {
    $_SESSION['csrf'] = bin2hex(random_bytes(32));
}

header('Content-Type: text/html; charset=UTF-8');
header('Cache-Control: no-store, private, max-age=0');
header('Pragma: no-cache');
header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: DENY');
header('Referrer-Policy: no-referrer');
header("Content-Security-Policy: default-src 'none'; style-src 'unsafe-inline'; form-action 'self'; base-uri 'none'; frame-ancestors 'none'");

function toubaEscape(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

final class ToubaInstallSafeError extends RuntimeException {}

function toubaLoadState(string $path): array
{
    if (! is_file($path)) {
        return [];
    }
    $data = json_decode((string) file_get_contents($path), true);

    return is_array($data) ? $data : [];
}

function toubaSaveState(string $path, array $state): void
{
    $temporary = $path.'.'.bin2hex(random_bytes(6)).'.tmp';
    file_put_contents($temporary, json_encode($state, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR), LOCK_EX);
    @chmod($temporary, 0600);
    if (! @rename($temporary, $path)) {
        @unlink($temporary);
        throw new ToubaInstallSafeError('Unable to persist installer state.');
    }
    @chmod($path, 0600);
}

function toubaWriteEnv(string $path, array $values, bool $create = false): void
{
    $current = '';
    if ($create) {
        $handle = @fopen($path, 'x');
        if (! $handle) {
            throw new ToubaInstallSafeError('Environment file already exists.');
        }
        $current = '# TOUBA_INSTALL_TOKEN_SHA256='.$_SESSION['install_token_hash']."\n# TOUBA_INSTALL_PENDING=1\n";
        fwrite($handle, $current);
        fclose($handle);
    } elseif (is_file($path)) {
        $current = (string) file_get_contents($path);
    }

    foreach ($values as $key => $value) {
        $escaped = str_replace(['\\', '"', '$'], ['\\\\', '\\"', '\\$'], (string) $value);
        $entry = $key.'="'.$escaped.'"';
        $pattern = '/^'.preg_quote($key, '/').'=.*/m';
        if (preg_match($pattern, $current)) {
            $current = (string) preg_replace($pattern, $entry, $current, 1);
        } else {
            $current .= rtrim($current) === '' ? '' : "\n";
            $current .= $entry."\n";
        }
    }

    $temporary = $path.'.installing';
    if (file_put_contents($temporary, $current, LOCK_EX) === false) {
        throw new ToubaInstallSafeError('Unable to write environment file.');
    }
    @chmod($temporary, 0600);
    if (! @rename($temporary, $path)) {
        @unlink($temporary);
        throw new ToubaInstallSafeError('Unable to replace environment file safely.');
    }
    @chmod($path, 0600);
}

function toubaMobile(string $input): string
{
    $input = strtr($input, ['۰' => '0', '۱' => '1', '۲' => '2', '۳' => '3', '۴' => '4', '۵' => '5', '۶' => '6', '۷' => '7', '۸' => '8', '۹' => '9', '٠' => '0', '١' => '1', '٢' => '2', '٣' => '3', '٤' => '4', '٥' => '5', '٦' => '6', '٧' => '7', '٨' => '8', '٩' => '9']);
    $number = preg_replace('/[\s()\-\.]/u', '', $input) ?? '';
    $number = ltrim($number, '+');
    if (str_starts_with($number, '0098')) {
        $number = substr($number, 2);
    }
    if (preg_match('/^0?9\d{9}$/', $number) === 1) {
        $number = '98'.ltrim($number, '0');
    }
    if (preg_match('/^989\d{9}$/', $number) !== 1) {
        throw new InvalidArgumentException('شمارهٔ همراه ایران معتبر نیست.');
    }

    return '+'.$number;
}

function toubaRunLaravel(string $root, string $command, array $arguments = []): int
{
    require_once $root.'/vendor/autoload.php';
    $app = require $root.'/bootstrap/app.php';
    $kernel = $app->make(Kernel::class);
    $kernel->bootstrap();

    return $kernel->call($command, $arguments, new BufferedOutput);
}

function toubaPage(int $step, string $error = '', array $data = []): never
{
    $titles = [
        1 => 'خوش‌آمدید و توکن نصب', 2 => 'پیش‌نیازهای میزبانی', 3 => 'ساختار امن پوشه‌ها', 4 => 'اتصال پایگاه داده',
        5 => 'تنظیمات وب‌سایت', 6 => 'ساخت مدیر ارشد', 7 => 'کلید رمزنگاری', 8 => 'مهاجرت‌های امن',
        9 => 'نقش‌ها و مدیر اولیه', 10 => 'پیکربندی تولید', 11 => 'بررسی نهایی', 12 => 'قفل نصب', 13 => 'بازیابی نصب', 14 => 'نصب کامل',
    ];
    $title = $titles[$step] ?? $titles[1];
    $csrf = toubaEscape((string) $_SESSION['csrf']);
    $errorHtml = $error !== '' ? '<div class="error" role="alert">'.toubaEscape($error).'</div>' : '';
    $stepHtml = '<ol class="steps">';
    foreach (array_slice($titles, 0, 13, true) as $number => $label) {
        $stepHtml .= '<li'.($number === $step ? ' aria-current="step"' : '').'>'.toubaEscape((string) $number).'. '.toubaEscape($label).'</li>';
    }
    $stepHtml .= '</ol>';
    $content = '';

    switch ($step) {
        case 1:
            $content = '<p>این راهنمای نصب یک‌بارمصرف است و پیش از راه‌اندازی Laravel از نشست فایل خصوصی استفاده می‌کند.</p><p>پیش از شروع، فایل token خصوصی را طبق راهنمای نصب در مسیر <code>storage/framework/install-token</code> بارگذاری کنید. فایل توکن داخل ZIP نیست.</p><form method="post"><input type="hidden" name="csrf" value="'.$csrf.'"><input type="hidden" name="action" value="authorize"><label>توکن نصب<input name="token" type="password" autocomplete="one-time-code" required minlength="64" maxlength="128" dir="ltr"></label><button>شروع نصب</button></form>';
            break;
        case 2:
            $checks = $data['checks'] ?? [];
            $rows = '';
            foreach ($checks as $label => $ok) {
                $rows .= '<li>'.toubaEscape($label).' — '.($ok ? '<strong class="ok">آماده</strong>' : '<strong class="bad">نیازمند اصلاح</strong>').'</li>';
            }
            $content = '<ul class="checks">'.$rows.'</ul><p>نسخهٔ PHP وب و افزونه‌ها همین‌جا بررسی می‌شوند؛ هیچ مقدار تنظیمات یا secret نمایش داده نمی‌شود.</p><form method="post"><input type="hidden" name="csrf" value="'.$csrf.'"><input type="hidden" name="action" value="next"><button>ادامه</button></form>';
            break;
        case 3:
            $content = '<p>ریشهٔ برنامه باید بیرون document root باشد. فقط front controller و دارایی‌های عمومی در ریشهٔ وب قرار می‌گیرند.</p><ul><li>storage خصوصی بیرون document root</li><li>vendor و فایل .env بیرون document root</li><li>مسیرهای storage و cache قابل نوشتن</li></ul><form method="post"><input type="hidden" name="csrf" value="'.$csrf.'"><input type="hidden" name="action" value="layout"><button>ساختار امن را تأیید کن</button></form>';
            break;
        case 4:
            $content = '<p>اتصال MySQL را وارد کنید. گذرواژه فقط در فایل خصوصی .env ذخیره می‌شود و در نشست، URL یا گزارش‌ها نوشته نمی‌شود.</p><form method="post"><input type="hidden" name="csrf" value="'.$csrf.'"><input type="hidden" name="action" value="database"><label>میزبان<input name="host" required maxlength="190" value="'.toubaEscape((string) ($data['host'] ?? 'localhost')).'" dir="ltr"></label><div class="grid"><label>درگاه<input name="port" inputmode="numeric" required value="'.toubaEscape((string) ($data['port'] ?? '3306')).'" dir="ltr"></label><label>نام پایگاه داده<input name="database" required maxlength="64" value="'.toubaEscape((string) ($data['database'] ?? '')).'" dir="ltr"></label></div><label>نام کاربری<input name="username" required maxlength="64" value="'.toubaEscape((string) ($data['username'] ?? '')).'" dir="ltr"></label><label>گذرواژه<input name="password" type="password" autocomplete="new-password" required maxlength="255" dir="ltr"></label><button>بررسی اتصال و ذخیرهٔ امن</button></form>';
            break;
        case 5:
            $content = '<p>نام آکادمی و نشانی HTTPS را تنظیم کنید.</p><form method="post"><input type="hidden" name="csrf" value="'.$csrf.'"><input type="hidden" name="action" value="settings"><label>نام وب‌سایت<input name="app_name" required maxlength="120" value="'.toubaEscape((string) ($data['app_name'] ?? 'آکادمی نان و کیک طوبا')).'"></label><label>نشانی اصلی وب‌سایت<input name="app_url" type="url" required maxlength="255" placeholder="https://example.com" value="'.toubaEscape((string) ($data['app_url'] ?? '')).'" dir="ltr"></label><button>ذخیرهٔ تنظیمات</button></form>';
            break;
        case 6:
            $content = '<p>حساب مدیر اولیه بدون رمز پیش‌فرض ساخته می‌شود. از گذرواژهٔ یکتا با حداقل ۱۴ نویسه استفاده کنید. فقط hash رمز در وضعیت خصوصی نصب نگه‌داری می‌شود.</p><form method="post"><input type="hidden" name="csrf" value="'.$csrf.'"><input type="hidden" name="action" value="administrator"><label>نام مدیر<input name="name" required maxlength="160" autocomplete="name"></label><label>شمارهٔ همراه<input name="phone" required maxlength="32" autocomplete="tel" dir="ltr"></label><label>گذرواژه<input name="password" type="password" minlength="14" maxlength="72" autocomplete="new-password" required dir="ltr"></label><label>تکرار گذرواژه<input name="password_confirmation" type="password" minlength="14" maxlength="72" autocomplete="new-password" required dir="ltr"></label><button>ثبت مدیر اولیه</button></form>';
            break;
        case 7:
            $content = '<p>کلید تصادفی ۳۲ بایتی با مولد رمزنگاری PHP ساخته و فقط در .env خصوصی ذخیره می‌شود.</p><form method="post"><input type="hidden" name="csrf" value="'.$csrf.'"><input type="hidden" name="action" value="key"><button>ساخت کلید و ادامه</button></form>';
            break;
        case 8:
            $content = '<p>فقط migrationهای عادی Laravel اجرا می‌شوند. هیچ migrate:fresh، rollback یا حذف داده‌ای در این نصب‌گر وجود ندارد. پایگاه دادهٔ جدید باید خالی باشد.</p><form method="post"><input type="hidden" name="csrf" value="'.$csrf.'"><input type="hidden" name="action" value="migrate"><button>اجرای migrationهای افزایشی</button></form>';
            break;
        case 9:
            $content = '<p>نقش‌ها و مجوزهای اولیه به‌صورت تکرارپذیر ساخته می‌شوند و مدیر اولیه به نقش مدیر ارشد متصل می‌شود.</p><form method="post"><input type="hidden" name="csrf" value="'.$csrf.'"><input type="hidden" name="action" value="seed"><button>ساخت نقش‌ها و حساب مدیر</button></form>';
            break;
        case 10:
            $content = '<p>پیکربندی تولید با APP_DEBUG خاموش، نشست امن و صف database ثبت می‌شود. این تنظیمات در فایل خصوصی .env ذخیره خواهند شد.</p><form method="post"><input type="hidden" name="csrf" value="'.$csrf.'"><input type="hidden" name="action" value="production"><button>ثبت پیکربندی امن</button></form>';
            break;
        case 11:
            $content = '<p>اتصال دیتابیس، کلید برنامه، مدیر ارشد و نقش‌های اولیه بررسی می‌شوند. خطاها بدون نمایش SQL یا تنظیمات حساس گزارش می‌شوند.</p><form method="post"><input type="hidden" name="csrf" value="'.$csrf.'"><input type="hidden" name="action" value="verify"><button>بررسی نصب</button></form>';
            break;
        case 12:
            $content = '<p>با ثبت قفل دائمی، نصب عمومی بسته می‌شود و فایل token و وضعیت موقت حذف می‌شوند. بعد از آن ورود مدیر با گذرواژه و راه‌اندازی TOTP انجام می‌شود.</p><form method="post"><input type="hidden" name="csrf" value="'.$csrf.'"><input type="hidden" name="action" value="finish"><button>قفل دائمی و پایان نصب</button></form>';
            break;
        case 14:
            $content = '<p class="ok">نصب با موفقیت قفل شد. توکن نصب حذف شده است.</p><a class="button" href="/admin/login">رفتن به ورود مدیر</a>';
            break;
        default:
            $content = '<p>مرحلهٔ نصب موجود نیست. توکن را دوباره وارد کنید تا نصب نیمه‌تمام بازیابی شود.</p><a class="button" href="/install.php">بازگشت</a>';
    }

    echo '<!doctype html><html lang="fa" dir="rtl"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><meta name="robots" content="noindex,nofollow"><title>'.toubaEscape($title).' | نصب آکادمی طوبا</title><style>
        :root{color-scheme:light;--cream:#fff8ef;--cocoa:#573529;--rose:#f2d5d6;--honey:#b88945;--ink:#30221e}*{box-sizing:border-box}body{margin:0;background:var(--cream);color:var(--ink);font-family:Tahoma,Arial,sans-serif;line-height:1.9}main{width:min(100% - 28px,840px);margin:24px auto}.panel{background:#fff;border:1px solid #57352920;border-radius:24px;padding:24px;box-shadow:0 12px 40px #5735290c}h1{font-size:clamp(1.45rem,6vw,2.1rem);color:var(--cocoa);margin:.2em 0}.brand{color:var(--honey);font-weight:bold;font-size:.9rem}.steps{display:flex;gap:8px;overflow:auto;list-style:none;padding:0 0 12px;border-bottom:1px solid #57352920;font-size:.72rem;white-space:nowrap}.steps li{padding:5px 9px;border-radius:99px;background:#fff8ef}.steps [aria-current=step]{background:var(--cocoa);color:white}p{color:#594a45}label{display:block;font-weight:bold;font-size:.9rem;margin:14px 0}input{display:block;width:100%;min-height:48px;margin-top:6px;border:1px solid #57352940;border-radius:12px;padding:10px 12px;background:var(--cream);font:inherit}input:focus-visible,button:focus-visible,a:focus-visible{outline:3px solid var(--honey);outline-offset:3px}.grid{display:grid;grid-template-columns:1fr 2fr;gap:12px}button,.button{display:inline-flex;align-items:center;justify-content:center;min-height:48px;padding:10px 18px;border:0;border-radius:12px;background:var(--cocoa);color:white;font:inherit;font-weight:bold;text-decoration:none;cursor:pointer;margin-top:16px}.error{padding:12px 14px;background:#fff0ee;border:1px solid #c33;border-radius:12px;color:#74231c;margin:14px 0}.checks{padding-inline-start:22px}.ok{color:#17643a}.bad{color:#9e211c}code{direction:ltr;unicode-bidi:isolate;overflow-wrap:anywhere}@media(min-width:720px){main{margin:54px auto}.panel{padding:36px}.steps{font-size:.8rem}}
        </style></head><body><main><article class="panel"><p class="brand">آکادمی نان و کیک طوبا · نصب امن</p>'.$stepHtml.'<h1>'.toubaEscape($title).'</h1>'.$errorHtml.$content.'</article></main></body></html>';
    exit;
}

if (is_file($permanentLockPath)) {
    @unlink($tokenPath);
    @unlink($statePath);
    @unlink($frameworkPath.'/install-attempts.json');
    $envPath = $applicationRoot.'/.env';
    if (is_file($envPath)) {
        $contents = (string) file_get_contents($envPath);
        $contents = preg_replace('/^# TOUBA_INSTALL_(?:TOKEN_SHA256=.*|PENDING=1)\R/m', '', $contents) ?? $contents;
        file_put_contents($envPath, $contents, LOCK_EX);
        @chmod($envPath, 0600);
    }
    http_response_code(410);
    toubaPage(14);
}

$environment = getenv('APP_ENV') ?: 'production';
if ($environment === 'production' && ! $isHttps) {
    http_response_code(400);
    toubaPage(1, 'برای نصب production ابتدا HTTPS را فعال کنید.');
}

$appReal = realpath($applicationRoot);
$documentRoot = isset($_SERVER['DOCUMENT_ROOT']) ? realpath((string) $_SERVER['DOCUMENT_ROOT']) : false;
if (! $appReal || ! $documentRoot || $appReal === $documentRoot || str_starts_with(strtolower($appReal.DIRECTORY_SEPARATOR), strtolower(rtrim($documentRoot, DIRECTORY_SEPARATOR).DIRECTORY_SEPARATOR))) {
    http_response_code(400);
    toubaPage(1, 'ریشهٔ برنامه باید بیرون از document root باشد.');
}

$guard = @fopen($guardPath, 'c+');
if (! $guard || ! flock($guard, LOCK_EX | LOCK_NB)) {
    http_response_code(409);
    toubaPage(1, 'درخواست دیگری در حال اجرای نصب است؛ چند لحظه بعد دوباره تلاش کنید.');
}
@chmod($guardPath, 0600);
$state = toubaLoadState($statePath);
$error = '';
$step = max(1, min(13, (int) ($_SESSION['install_step'] ?? 1)));

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $submittedCsrf = (string) ($_POST['csrf'] ?? '');
    if (! hash_equals((string) $_SESSION['csrf'], $submittedCsrf)) {
        http_response_code(419);
        toubaPage($step, 'نشست فرم معتبر نیست؛ صفحه را تازه‌سازی کنید.');
    }
    $action = (string) ($_POST['action'] ?? '');
    try {
        if ($action === 'authorize') {
            if (! toubaRateAllowed($frameworkPath, (string) ($_SERVER['REMOTE_ADDR'] ?? 'unknown'), is_file($tokenPath) ? hash_file('sha256', $tokenPath) : $appReal)) {
                http_response_code(429);
                toubaPage($step, 'تعداد تلاش‌ها بیش از حد بوده است؛ کمی بعد دوباره تلاش کنید.');
            }
            $provided = trim((string) ($_POST['token'] ?? ''));
            if (is_file($tokenPath)) {
                @chmod($tokenPath, 0600);
            }
            $stored = is_file($tokenPath) ? trim((string) file_get_contents($tokenPath)) : '';
            if (preg_match('/^[a-fA-F0-9]{64}$/', $stored) !== 1 || ! hash_equals($stored, $provided)) {
                throw new ToubaInstallSafeError('توکن نصب معتبر نیست یا فایل خصوصی آن بارگذاری نشده است.');
            }
            $tokenHash = hash('sha256', $stored);
            if (! session_regenerate_id(true)) {
                throw new ToubaInstallSafeError('نشست نصب امن ایجاد نشد؛ دوباره تلاش کنید.');
            }
            $ownerHash = hash_hmac('sha256', session_id(), $tokenHash);
            $lastSeen = (int) ($state['updated_at'] ?? 0);
            if ($state && ! hash_equals((string) ($state['token_hash'] ?? ''), $tokenHash)) {
                throw new ToubaInstallSafeError('وضعیت نصب موجود با توکن ارائه‌شده هم‌خوانی ندارد.');
            }
            if ($state && ! hash_equals((string) ($state['owner_hash'] ?? ''), $ownerHash) && time() - $lastSeen < 1800) {
                throw new ToubaInstallSafeError('نصب دیگری فعال است؛ برای بازیابی پس از وقفهٔ ۳۰ دقیقه‌ای دوباره تلاش کنید.');
            }
            $state = array_merge($state, ['token_hash' => $tokenHash, 'owner_hash' => $ownerHash, 'updated_at' => time(), 'step' => max(2, (int) ($state['step'] ?? 2))]);
            toubaSaveState($statePath, $state);
            $_SESSION['install_token_hash'] = $tokenHash;
            $_SESSION['install_authorized'] = true;
            $_SESSION['install_step'] = $state['step'];
            $step = $state['step'];
        } else {
            if (empty($_SESSION['install_authorized']) || ! $state || ! hash_equals((string) ($state['owner_hash'] ?? ''), hash_hmac('sha256', session_id(), (string) $_SESSION['install_token_hash']))) {
                throw new ToubaInstallSafeError('نشست نصب معتبر نیست؛ با توکن خصوصی دوباره وارد شوید.');
            }
            $step = max(1, min(13, (int) ($state['step'] ?? 1)));
            switch ($action) {
                case 'next':
                    $checks = toubaRequirements($applicationRoot, $frameworkPath);
                    if (in_array(false, $checks, true)) {
                        throw new ToubaInstallSafeError('همهٔ پیش‌نیازهای PHP، افزونه‌ها و مسیرها باید آماده باشند.');
                    }
                    $state['step'] = 3;
                    break;
                case 'layout':
                    $doc = realpath((string) $_SERVER['DOCUMENT_ROOT']);
                    if (! $doc || str_starts_with(strtolower(realpath($applicationRoot).DIRECTORY_SEPARATOR), strtolower(rtrim($doc, DIRECTORY_SEPARATOR).DIRECTORY_SEPARATOR))) {
                        throw new ToubaInstallSafeError('برنامه، storage، vendor و .env باید بیرون document root باشند.');
                    }
                    $state['step'] = 4;
                    break;
                case 'database':
                    $host = trim((string) ($_POST['host'] ?? ''));
                    $port = trim((string) ($_POST['port'] ?? ''));
                    $database = trim((string) ($_POST['database'] ?? ''));
                    $username = trim((string) ($_POST['username'] ?? ''));
                    $password = (string) ($_POST['password'] ?? '');
                    if ($host === '' || strlen($host) > 190 || preg_match('/^[A-Za-z0-9._:-]+$/', $host) !== 1 || preg_match('/^\d{2,5}$/', $port) !== 1 || (int) $port > 65535 || preg_match('/^[A-Za-z0-9_]{1,64}$/', $database) !== 1 || $username === '' || strlen($username) > 64 || strlen($password) > 255) {
                        throw new ToubaInstallSafeError('مشخصات اتصال پایگاه داده معتبر نیست.');
                    }
                    $pdo = new PDO("mysql:host=$host;port=$port;dbname=$database;charset=utf8mb4", $username, $password, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_TIMEOUT => 5]);
                    $version = (string) $pdo->query('SELECT VERSION()')->fetchColumn();
                    if (! str_contains(strtolower($version), 'mariadb') && version_compare(preg_replace('/[^0-9.].*/', '', $version), '8.0.0', '<')) {
                        throw new ToubaInstallSafeError('نسخهٔ MySQL باید 8.0 یا بالاتر باشد.');
                    }
                    $tables = (int) $pdo->query('SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE()')->fetchColumn();
                    $envPath = $applicationRoot.'/.env';
                    $envContents = is_file($envPath) ? (string) file_get_contents($envPath) : '';
                    $ownedEnv = str_contains($envContents, '# TOUBA_INSTALL_TOKEN_SHA256='.(string) $_SESSION['install_token_hash']);
                    if ($tables > 0 && ! ($ownedEnv && isset($state['migration_started']))) {
                        throw new ToubaInstallSafeError('پایگاه داده خالی نیست؛ نصب‌گر برای جلوگیری از تغییر دادهٔ موجود متوقف شد.');
                    }
                    if (is_file($envPath) && ! $ownedEnv) {
                        throw new ToubaInstallSafeError('فایل .env موجود است و نصب‌گر آن را بازنویسی نمی‌کند.');
                    }
                    toubaWriteEnv($envPath, [
                        'APP_NAME' => 'آکادمی نان و کیک طوبا', 'APP_ENV' => 'production', 'APP_DEBUG' => 'false',
                        'APP_URL' => 'https://localhost', 'APP_LOCALE' => 'fa', 'APP_FALLBACK_LOCALE' => 'fa',
                        'APP_TIMEZONE' => 'UTC', 'APP_KEY' => '', 'DB_CONNECTION' => 'mysql', 'DB_HOST' => $host,
                        'DB_PORT' => $port, 'DB_DATABASE' => $database, 'DB_USERNAME' => $username, 'DB_PASSWORD' => $password,
                        'DB_CHARSET' => 'utf8mb4', 'DB_COLLATION' => 'utf8mb4_unicode_ci', 'SESSION_DRIVER' => 'file',
                        'SESSION_SECURE_COOKIE' => 'true', 'SESSION_HTTP_ONLY' => 'true', 'SESSION_SAME_SITE' => 'lax',
                        'CACHE_STORE' => 'file', 'QUEUE_CONNECTION' => 'database',
                    ], ! is_file($envPath));
                    $state['db_hint'] = ['host' => $host, 'port' => $port, 'database' => $database, 'username' => $username];
                    $state['step'] = 5;
                    $state['db_checked'] = true;
                    break;
                case 'settings':
                    $name = trim((string) ($_POST['app_name'] ?? ''));
                    $url = trim((string) ($_POST['app_url'] ?? ''));
                    if ($name === '' || mb_strlen($name) > 120 || filter_var($url, FILTER_VALIDATE_URL) === false || parse_url($url, PHP_URL_SCHEME) !== 'https' || parse_url($url, PHP_URL_USER) !== null) {
                        throw new ToubaInstallSafeError('نام وب‌سایت یا نشانی HTTPS معتبر نیست.');
                    }
                    toubaWriteEnv($applicationRoot.'/.env', ['APP_NAME' => $name, 'APP_URL' => rtrim($url, '/')]);
                    $state['site_name'] = $name;
                    $state['step'] = 6;
                    break;
                case 'administrator':
                    $name = trim((string) ($_POST['name'] ?? ''));
                    $phone = toubaMobile((string) ($_POST['phone'] ?? ''));
                    $password = (string) ($_POST['password'] ?? '');
                    $confirmation = (string) ($_POST['password_confirmation'] ?? '');
                    if ($name === '' || mb_strlen($name) > 160 || strlen($password) < 14 || strlen($password) > 72 || ! hash_equals($password, $confirmation)) {
                        throw new ToubaInstallSafeError('نام یا گذرواژه شرایط امنیتی لازم را ندارد.');
                    }
                    $state['admin'] = ['name' => $name, 'phone' => $phone, 'password_hash' => password_hash($password, PASSWORD_BCRYPT, ['cost' => 12])];
                    $state['step'] = 7;
                    break;
                case 'key':
                    $key = 'base64:'.base64_encode(random_bytes(32));
                    toubaWriteEnv($applicationRoot.'/.env', ['APP_KEY' => $key]);
                    $state['step'] = 8;
                    $state['key_ready'] = true;
                    break;
                case 'migrate':
                    if (empty($state['db_checked']) || empty($state['key_ready']) || ! isset($state['admin'])) {
                        throw new ToubaInstallSafeError('پیش‌نیازهای نصب کامل نیستند.');
                    }
                    $state['migration_started'] = true;
                    toubaSaveState($statePath, $state);
                    $code = toubaRunLaravel($applicationRoot, 'migrate', ['--force' => true, '--no-interaction' => true]);
                    if ($code !== 0) {
                        throw new ToubaInstallSafeError('اجرای migration کامل نشد. بررسی اتصال و ادامهٔ نصب را دوباره انجام دهید.');
                    }
                    $state['step'] = 9;
                    break;
                case 'seed':
                    if (empty($state['migration_started']) || ! isset($state['admin'])) {
                        throw new ToubaInstallSafeError('ابتدا migrationهای برنامه را اجرا کنید.');
                    }
                    $code = toubaRunLaravel($applicationRoot, 'db:seed', ['--class' => 'Database\\Seeders\\IdentityRolesSeeder', '--force' => true, '--no-interaction' => true]);
                    if ($code !== 0) {
                        throw new ToubaInstallSafeError('ساخت نقش‌ها کامل نشد. این مرحله را دوباره اجرا کنید.');
                    }
                    $code = toubaRunLaravel($applicationRoot, 'touba:install-admin', ['--phone' => $state['admin']['phone'], '--name' => $state['admin']['name'], '--password-hash' => $state['admin']['password_hash']]);
                    if ($code !== 0) {
                        throw new ToubaInstallSafeError('ساخت حساب مدیر کامل نشد. این مرحله را دوباره اجرا کنید.');
                    }
                    $state['admin'] = ['phone' => $state['admin']['phone']];
                    $state['step'] = 10;
                    break;
                case 'production':
                    toubaWriteEnv($applicationRoot.'/.env', [
                        'APP_DEBUG' => 'false', 'SESSION_DRIVER' => 'database', 'SESSION_SECURE_COOKIE' => 'true',
                        'SESSION_HTTP_ONLY' => 'true', 'SESSION_SAME_SITE' => 'lax', 'CACHE_STORE' => 'database',
                        'QUEUE_CONNECTION' => 'database', 'LOG_LEVEL' => 'warning',
                    ]);
                    $state['step'] = 11;
                    break;
                case 'verify':
                    $code = toubaRunLaravel($applicationRoot, 'touba:verify-installation', ['--phone' => (string) ($state['admin']['phone'] ?? '')]);
                    if ($code !== 0) {
                        throw new ToubaInstallSafeError('یکی از بررسی‌های نهایی ناموفق بود. اطلاعات حساس نمایش داده نمی‌شوند.');
                    }
                    $state['verified'] = true;
                    $state['step'] = 12;
                    break;
                case 'finish':
                    if (empty($state['verified'])) {
                        throw new ToubaInstallSafeError('تا موفقیت بررسی نهایی، نصب قفل نمی‌شود.');
                    }
                    $lock = @fopen($permanentLockPath, 'x');
                    if (! $lock) {
                        throw new ToubaInstallSafeError('قفل نصب قبلاً ثبت شده است.');
                    }
                    fwrite($lock, json_encode(['installed_at_utc' => gmdate('c'), 'version' => '0.3.0-rc1'], JSON_UNESCAPED_SLASHES));
                    fclose($lock);
                    @chmod($permanentLockPath, 0600);
                    @unlink($tokenPath);
                    @unlink($statePath);
                    @unlink($frameworkPath.'/install-attempts.json');
                    @unlink($frameworkPath.'/install-attempts.json.lock');
                    $envPath = $applicationRoot.'/.env';
                    if (is_file($envPath)) {
                        $contents = (string) file_get_contents($envPath);
                        $contents = preg_replace('/^# TOUBA_INSTALL_(?:TOKEN_SHA256=.*|PENDING=1)\R/m', '', $contents) ?? $contents;
                        file_put_contents($envPath, $contents, LOCK_EX);
                        @chmod($envPath, 0600);
                    }
                    $_SESSION = [];
                    session_regenerate_id(true);
                    $_SESSION['csrf'] = bin2hex(random_bytes(32));
                    $_SESSION['install_step'] = 14;
                    $step = 14;
                    break;
                default:
                    throw new ToubaInstallSafeError('درخواست نصب معتبر نیست.');
            }
            if ($action !== 'finish') {
                $state['updated_at'] = time();
                toubaSaveState($statePath, $state);
                $_SESSION['install_step'] = $state['step'];
                $step = $state['step'];
            }
        }
    } catch (Throwable $exception) {
        // Never persist or render driver messages, SQL, tokens, credentials or submitted values.
        $error = $exception instanceof InvalidArgumentException || $exception instanceof ToubaInstallSafeError
            ? $exception->getMessage()
            : 'مرحلهٔ نصب کامل نشد؛ اتصال و دسترسی مسیرها را بررسی کنید و دوباره تلاش کنید.';
        $step = max(1, min(13, (int) ($_SESSION['install_step'] ?? $state['step'] ?? 1)));
    }
}

if ((int) ($_SESSION['install_step'] ?? 0) === 14) {
    $step = 14;
} elseif (empty($_SESSION['install_authorized'])) {
    $step = 1;
} else {
    $step = max(1, min(13, (int) ($_SESSION['install_step'] ?? $state['step'] ?? 2)));
}

$data = [];
if ($step === 2) {
    $data['checks'] = toubaRequirements($applicationRoot, $frameworkPath);
} elseif ($step === 4 && isset($state['db_hint'])) {
    $data = $state['db_hint'];
} elseif ($step === 5 && isset($state['site_name'])) {
    $data = ['app_name' => $state['site_name']];
}
flock($guard, LOCK_UN);
fclose($guard);
toubaPage($step, $error, $data);

function toubaRequirements(string $root, string $framework): array
{
    $documentRoot = isset($_SERVER['DOCUMENT_ROOT']) ? realpath((string) $_SERVER['DOCUMENT_ROOT']) : false;
    $realRoot = realpath($root);
    $outsideDocumentRoot = $documentRoot && $realRoot && ! str_starts_with(strtolower($realRoot.DIRECTORY_SEPARATOR), strtolower(rtrim($documentRoot, DIRECTORY_SEPARATOR).DIRECTORY_SEPARATOR));
    $extensions = ['pdo_mysql', 'mbstring', 'openssl', 'fileinfo', 'tokenizer', 'xml', 'ctype', 'json', 'curl'];
    $checks = [
        'PHP 8.3 یا بالاتر' => version_compare(PHP_VERSION, '8.3.0', '>='),
        'فضای PDO MySQL' => extension_loaded('pdo_mysql'),
        'افزونه‌های Laravel و اتصال امن' => count(array_filter($extensions, 'extension_loaded')) === count($extensions),
        'vendor و bootstrap برنامه' => is_file($root.'/vendor/autoload.php') && is_file($root.'/bootstrap/app.php'),
        'storage/framework قابل نوشتن' => is_writable($framework),
        'storage برنامه قابل نوشتن' => is_dir($root.'/storage/app') && is_writable($root.'/storage/app'),
        'کش بوت قابل نوشتن' => is_dir($root.'/bootstrap/cache') && is_writable($root.'/bootstrap/cache'),
        'تنظیمات cache نشده‌اند' => ! is_file($root.'/bootstrap/cache/config.php'),
        'برنامه بیرون document root است' => (bool) $outsideDocumentRoot,
    ];

    return $checks;
}

function toubaRateAllowed(string $framework, string $ip, string $key): bool
{
    $path = $framework.'/install-attempts.json';
    $lock = fopen($path.'.lock', 'c+');
    if (! $lock || ! flock($lock, LOCK_EX)) {
        return false;
    }
    @chmod($path.'.lock', 0600);
    $hash = hash_hmac('sha256', $ip, $key);
    $records = is_file($path) ? json_decode((string) file_get_contents($path), true) : [];
    if (! is_array($records)) {
        $records = [];
    }
    $now = time();
    $records = array_filter($records, fn ($timestamps): bool => is_array($timestamps) && count(array_filter($timestamps, fn ($at): bool => is_int($at) && $now - $at < 600)) > 0);
    $timestamps = array_values(array_filter($records[$hash] ?? [], fn ($at): bool => is_int($at) && $now - $at < 600));
    $allowed = count($timestamps) < 10;
    $timestamps[] = $now;
    $records[$hash] = $timestamps;
    $tmp = $path.'.tmp';
    file_put_contents($tmp, json_encode($records), LOCK_EX);
    @chmod($tmp, 0600);
    @rename($tmp, $path);
    flock($lock, LOCK_UN);
    fclose($lock);

    return $allowed;
}
