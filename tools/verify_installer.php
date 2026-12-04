<?php

declare(strict_types=1);

if (PHP_SAPI !== 'cli' || $argc < 2) {
    fwrite(STDERR, "Usage: php tools/verify_installer.php <release.zip>\n");
    exit(2);
}
if (! extension_loaded('curl') || ! function_exists('proc_open')) {
    fwrite(STDERR, "Local installer verification requires PHP cURL and proc_open.\n");
    exit(2);
}

$archive = realpath($argv[1]);
$root = dirname(__DIR__);
$envPath = $root.'/.env.testing';
if (! $archive || ! is_file($archive) || ! is_file($envPath)) {
    fwrite(STDERR, "A release archive and the local MySQL testing configuration are required.\n");
    exit(2);
}
$checksumFile = $archive.'.sha256';
$checksumContents = is_file($checksumFile) ? trim((string) file_get_contents($checksumFile)) : '';
if (preg_match('/^([a-f0-9]{64})\s+([^\s]+)$/i', $checksumContents, $checksumMatch) !== 1
    || ! hash_equals(strtolower($checksumMatch[1]), hash_file('sha256', $archive))
    || basename($archive) !== $checksumMatch[2]) {
    fwrite(STDERR, "The release SHA-256 sidecar is missing or invalid.\n");
    exit(2);
}
$databaseSettings = parse_ini_file($envPath, false, INI_SCANNER_RAW);
if (! is_array($databaseSettings)
    || ($databaseSettings['DB_DATABASE'] ?? null) !== 'touba_phase2_test'
    || ($databaseSettings['DB_HOST'] ?? null) !== '127.0.0.1') {
    fwrite(STDERR, "Refusing to use anything except the dedicated disposable local MySQL test database.\n");
    exit(2);
}
$testDatabase = new PDO(
    'mysql:host='.$databaseSettings['DB_HOST'].';port='.$databaseSettings['DB_PORT'].';dbname='.$databaseSettings['DB_DATABASE'].';charset=utf8mb4',
    $databaseSettings['DB_USERNAME'],
    $databaseSettings['DB_PASSWORD'],
    [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION],
);
$testDatabase->exec('SET FOREIGN_KEY_CHECKS=0');
$tables = $testDatabase->query('SELECT TABLE_NAME FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE()')->fetchAll(PDO::FETCH_COLUMN);
foreach ($tables as $table) {
    if (preg_match('/^[A-Za-z0-9_]+$/', (string) $table) !== 1) {
        throw new RuntimeException('Unexpected table identifier in the disposable MySQL test database.');
    }
    $testDatabase->exec('DROP TABLE `'.$table.'`');
}
$testDatabase->exec('SET FOREIGN_KEY_CHECKS=1');
$testDatabase = null;

$tempRoot = sys_get_temp_dir().DIRECTORY_SEPARATOR.'touba-installer-check-'.bin2hex(random_bytes(12));
if (! mkdir($tempRoot, 0700) && ! is_dir($tempRoot)) {
    throw new RuntimeException('Unable to create a disposable verification directory.');
}
$server = null;
$cookieFiles = [];
$verificationFailed = false;
$cleanup = static function () use (&$tempRoot, &$server, &$cookieFiles): void {
    if (is_resource($server)) {
        @proc_terminate($server);
        @proc_close($server);
    }
    foreach ($cookieFiles as $cookieFile) {
        @unlink($cookieFile);
    }
    $resolved = realpath($tempRoot);
    $tempParent = realpath(sys_get_temp_dir());
    if ($resolved && $tempParent && str_starts_with($resolved.DIRECTORY_SEPARATOR, rtrim($tempParent, DIRECTORY_SEPARATOR).DIRECTORY_SEPARATOR)
        && str_starts_with(basename($resolved), 'touba-installer-check-')) {
        $iterator = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator($resolved, FilesystemIterator::SKIP_DOTS),
            RecursiveIteratorIterator::CHILD_FIRST,
        );
        foreach ($iterator as $item) {
            $item->isDir() ? @rmdir($item->getPathname()) : @unlink($item->getPathname());
        }
        @rmdir($resolved);
    }
};
register_shutdown_function($cleanup);

try {
    $extract = proc_open(['tar', '-xf', $archive, '-C', $tempRoot], [0 => ['file', 'NUL', 'r'], 1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $extractPipes);
    if (! is_resource($extract)) {
        throw new RuntimeException('Could not launch local archive extraction.');
    }
    $extractOutput = stream_get_contents($extractPipes[1]);
    $extractError = stream_get_contents($extractPipes[2]);
    fclose($extractPipes[1]);
    fclose($extractPipes[2]);
    if (proc_close($extract) !== 0) {
        throw new RuntimeException('Release extraction failed: '.trim($extractError.$extractOutput));
    }

    $forbiddenFiles = [];
    $archiveFiles = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($tempRoot, FilesystemIterator::SKIP_DOTS));
    foreach ($archiveFiles as $archiveFile) {
        $relative = str_replace('\\', '/', substr($archiveFile->getPathname(), strlen($tempRoot) + 1));
        if (preg_match('~^(?:node_modules|tests|\.git|vendor/bin)(/|$)|(^|/)\.env\.(?!example(?:$|/))|(^|/)(?:[^/]+\.(?:sql|sqlite\d*|pem|key|crt|log)|\.phpunit\.result\.cache)$~i', $relative) === 1
            || $relative === '.env') {
            $forbiddenFiles[] = $relative;
        }
    }
    if ($forbiddenFiles !== []) {
        throw new RuntimeException('Release archive contains a forbidden development or private path: '.implode(', ', $forbiddenFiles));
    }

    $applicationRoot = is_dir($tempRoot.'/touba_app') ? $tempRoot.'/touba_app' : $tempRoot;
    foreach (['vendor/autoload.php', 'public/install.php', 'public/build/manifest.json', 'bootstrap/app.php'] as $required) {
        if (! is_file($applicationRoot.'/'.$required)) {
            throw new RuntimeException('Extracted release is missing a required path.');
        }
    }
    if (is_file($applicationRoot.'/.env') || is_file($applicationRoot.'/storage/framework/installed.lock')) {
        throw new RuntimeException('The release archive unexpectedly contains runtime installation state.');
    }
    foreach (['storage/app/private', 'storage/framework', 'storage/logs', 'bootstrap/cache'] as $directory) {
        if (! is_dir($applicationRoot.'/'.$directory) && ! mkdir($applicationRoot.'/'.$directory, 0700, true) && ! is_dir($applicationRoot.'/'.$directory)) {
            throw new RuntimeException('A writable runtime directory could not be prepared.');
        }
    }

    $token = bin2hex(random_bytes(32));
    file_put_contents($applicationRoot.'/storage/framework/install-token', $token, LOCK_EX);
    @chmod($applicationRoot.'/storage/framework/install-token', 0600);

    $socket = stream_socket_server('tcp://127.0.0.1:0', $errno, $error);
    if (! $socket) {
        throw new RuntimeException('A local test port could not be allocated.');
    }
    $address = stream_socket_get_name($socket, false);
    fclose($socket);
    $port = (int) substr((string) strrchr((string) $address, ':'), 1);
    $serverEnv = getenv();
    // A non-production local-test label permits HTTP in PHP's TLS-less built-in server;
    // it still exercises the release's generated .env (not the repository .env.testing).
    $serverEnv['APP_ENV'] = 'staging';
    $serverEnv['PATH'] = dirname(PHP_BINARY).';'.(getenv('SystemRoot') ?: 'C:\\Windows').'\\System32';
    $documentRoot = is_dir($tempRoot.'/public_html') ? $tempRoot.'/public_html' : $applicationRoot.'/public';
    $server = proc_open(
        [PHP_BINARY, '-S', '127.0.0.1:'.$port, '-t', $documentRoot],
        [0 => ['file', 'NUL', 'r'], 1 => ['file', $tempRoot.'/server.stdout.log', 'a'], 2 => ['file', $tempRoot.'/server.stderr.log', 'a']],
        $serverPipes,
        $applicationRoot,
        $serverEnv,
        ['bypass_shell' => true],
    );
    if (! is_resource($server)) {
        throw new RuntimeException('The local PHP server could not start.');
    }

    $base = 'http://127.0.0.1:'.$port;
    $newBrowser = static function () use (&$cookieFiles, $tempRoot): array {
        $cookie = $tempRoot.'/browser-'.bin2hex(random_bytes(5)).'.cookies';
        touch($cookie);
        $cookieFiles[] = $cookie;

        return [$cookie, null];
    };
    $request = static function (array $browser, string $method = 'GET', array $fields = []) use ($base): array {
        [$cookieFile, $unused] = $browser;
        $handle = curl_init($base.'/install.php');
        curl_setopt_array($handle, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_FOLLOWLOCATION => false,
            CURLOPT_PROXY => '',
            CURLOPT_CONNECTTIMEOUT => 3,
            CURLOPT_TIMEOUT => 150,
            CURLOPT_COOKIEFILE => $cookieFile,
            CURLOPT_COOKIEJAR => $cookieFile,
            CURLOPT_USERAGENT => 'Touba-Local-Installer-Verification/1.0',
        ]);
        if ($method === 'POST') {
            curl_setopt($handle, CURLOPT_POST, true);
            curl_setopt($handle, CURLOPT_POSTFIELDS, http_build_query($fields));
        }
        $body = curl_exec($handle);
        $status = (int) curl_getinfo($handle, CURLINFO_RESPONSE_CODE);
        $error = curl_error($handle);
        curl_close($handle);
        if (! is_string($body)) {
            throw new RuntimeException('The local installer HTTP request failed: '.$error);
        }

        return [$status, $body];
    };
    $csrf = static function (string $html): string {
        if (preg_match('/name="csrf" value="([a-f0-9]{64})"/', $html, $match) !== 1) {
            throw new RuntimeException('The installer did not render a CSRF token.');
        }

        return $match[1];
    };
    $post = static function (array $browser, string $html, array $fields) use ($request, $csrf): array {
        $fields['csrf'] = $csrf($html);

        return $request($browser, 'POST', $fields);
    };
    $expectStep = static function (array $response, string $label): string {
        [$status, $html] = $response;
        $heading = preg_match('/<h1>(.*?)<\/h1>/s', $html, $match) === 1
            ? html_entity_decode(strip_tags($match[1]), ENT_QUOTES | ENT_HTML5, 'UTF-8')
            : '';
        $alert = preg_match('/<div class="error"[^>]*>(.*?)<\/div>/s', $html, $match) === 1
            ? html_entity_decode(strip_tags($match[1]), ENT_QUOTES | ENT_HTML5, 'UTF-8')
            : '';
        if ($status !== 200 || (! str_contains($heading, $label) && ! str_contains($alert, $label))) {
            $diagnostic = preg_replace('/\s+/', ' ', strip_tags($html)) ?? '';
            throw new RuntimeException('Installer did not reach expected step: '.$label.' (HTTP '.$status.', current heading '.$heading.', alert '.$alert.'): '.substr($diagnostic, 0, 360));
        }

        return $html;
    };

    $browser = $newBrowser();
    $page = $expectStep($request($browser), 'خوش‌آمدید و توکن نصب');
    if (! str_contains($page, 'name="token"')) {
        throw new RuntimeException('The standalone installer did not render token authorization.');
    }
    [$csrfStatus] = $request($browser, 'POST', ['csrf' => 'invalid-csrf', 'action' => 'authorize', 'token' => $token]);
    if ($csrfStatus !== 419) {
        throw new RuntimeException('The standalone installer did not reject an invalid CSRF token.');
    }
    $page = $expectStep($post($browser, $page, ['action' => 'authorize', 'token' => str_repeat('0', 64)]), 'توکن نصب معتبر نیست');
    $page = $expectStep($post($browser, $page, ['action' => 'authorize', 'token' => $token]), 'پیش‌نیازهای میزبانی');
    if (str_contains($page, 'class="bad"')) {
        throw new RuntimeException('The local PHP runtime is missing a required installer dependency.');
    }
    $page = $expectStep($post($browser, $page, ['action' => 'next']), 'ساختار امن پوشه‌ها');
    $page = $expectStep($post($browser, $page, ['action' => 'layout']), 'اتصال پایگاه داده');

    $concurrentBrowser = $newBrowser();
    $concurrentPage = $request($concurrentBrowser);
    $concurrentPage = $expectStep($post($concurrentBrowser, $concurrentPage[1], ['action' => 'authorize', 'token' => $token]), 'نصب دیگری فعال است');

    $db = [
        'host' => $databaseSettings['DB_HOST'], 'port' => $databaseSettings['DB_PORT'],
        'database' => $databaseSettings['DB_DATABASE'], 'username' => $databaseSettings['DB_USERNAME'],
        'password' => 'invalid-install-test-password', 'action' => 'database',
    ];
    $invalidDb = $post($browser, $page, $db);
    if ($invalidDb[0] !== 200 || ! str_contains($invalidDb[1], 'مرحلهٔ نصب کامل نشد') || str_contains($invalidDb[1], $databaseSettings['DB_PASSWORD'])) {
        throw new RuntimeException('Invalid database credentials were not handled with redacted output.');
    }
    $db['password'] = $databaseSettings['DB_PASSWORD'];
    $page = $expectStep($post($browser, $invalidDb[1], $db), 'تنظیمات وب‌سایت');
    $page = $expectStep($post($browser, $page, ['action' => 'settings', 'app_name' => 'Touba Installer Integration', 'app_url' => 'https://touba.example.test']), 'ساخت مدیر ارشد');
    $adminPassword = base64_encode(random_bytes(32));
    $page = $expectStep($post($browser, $page, ['action' => 'administrator', 'name' => 'Test Initial Admin', 'phone' => '09125550123', 'password' => $adminPassword, 'password_confirmation' => $adminPassword]), 'کلید رمزنگاری');

    $statePath = $applicationRoot.'/storage/framework/installation-state.json';
    $state = json_decode((string) file_get_contents($statePath), true, flags: JSON_THROW_ON_ERROR);
    $state['updated_at'] = time() - 1801;
    file_put_contents($statePath, json_encode($state, JSON_THROW_ON_ERROR), LOCK_EX);
    @chmod($statePath, 0600);
    $concurrentPage = $expectStep($post($concurrentBrowser, $concurrentPage, ['action' => 'authorize', 'token' => $token]), 'کلید رمزنگاری');
    $browser = $concurrentBrowser;

    $page = $expectStep($post($browser, $concurrentPage, ['action' => 'key']), 'مهاجرت‌های امن');
    $page = $expectStep($post($browser, $page, ['action' => 'migrate']), 'نقش‌ها و مدیر اولیه');
    $page = $expectStep($post($browser, $page, ['action' => 'migrate']), 'نقش‌ها و مدیر اولیه');
    $page = $expectStep($post($browser, $page, ['action' => 'seed']), 'پیکربندی تولید');
    $page = $expectStep($post($browser, $page, ['action' => 'production']), 'بررسی نهایی');
    $page = $expectStep($post($browser, $page, ['action' => 'verify']), 'قفل نصب');
    $page = $expectStep($post($browser, $page, ['action' => 'finish']), 'نصب کامل');
    if (! str_contains($page, 'نصب با موفقیت قفل شد')) {
        throw new RuntimeException('Permanent installation completion message is missing.');
    }

    if (! is_file($applicationRoot.'/storage/framework/installed.lock')
        || is_file($applicationRoot.'/storage/framework/install-token')
        || is_file($applicationRoot.'/storage/framework/installation-state.json')) {
        throw new RuntimeException('The one-time token, intermediate state and permanent lock were not handled correctly.');
    }
    $environment = (string) file_get_contents($applicationRoot.'/.env');
    foreach (['APP_DEBUG="false"', 'SESSION_DRIVER="database"', 'SESSION_SECURE_COOKIE="true"', 'CACHE_STORE="database"', 'QUEUE_CONNECTION="database"'] as $setting) {
        if (! str_contains($environment, $setting)) {
            throw new RuntimeException('The installer did not persist the required production settings.');
        }
    }
    if (str_contains($environment, 'TOUBA_INSTALL_TOKEN_SHA256') || str_contains($environment, 'TOUBA_INSTALL_PENDING')) {
        throw new RuntimeException('Temporary installer metadata remained in the production environment file.');
    }
    [$repeatStatus] = $request($browser);
    if ($repeatStatus !== 410) {
        throw new RuntimeException('A repeated installation request was not permanently rejected.');
    }

    echo "Extracted release installer: token, CSRF, MySQL credentials, concurrency, interrupted recovery, migration retry, initial administrator, production config and permanent lock passed.\n";
} catch (Throwable $exception) {
    fwrite(STDERR, "Installer verification failed: ".$exception->getMessage()."\n");
    $verificationFailed = true;
} finally {
    $cleanup();
}

if ($verificationFailed) {
    exit(1);
}
