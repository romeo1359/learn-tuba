<?php

declare(strict_types=1);

// Destructive operations are constrained to the dedicated local disposable DB.
if (PHP_SAPI !== 'cli') {
    fwrite(STDERR, "CLI only.\n");
    exit(2);
}
$root = dirname(__DIR__);
$settings = parse_ini_file($root.'/.env.testing', false, INI_SCANNER_RAW);
if (! is_array($settings) || ($settings['DB_HOST'] ?? null) !== '127.0.0.1' || ($settings['DB_DATABASE'] ?? null) !== 'touba_phase2_test') {
    fwrite(STDERR, "Refusing to run outside the exact disposable local MySQL database.\n");
    exit(2);
}
$dsn = 'mysql:host='.$settings['DB_HOST'].';port='.$settings['DB_PORT'].';dbname='.$settings['DB_DATABASE'].';charset=utf8mb4';
$db = new PDO($dsn, $settings['DB_USERNAME'], $settings['DB_PASSWORD'], [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC]);
$temp = sys_get_temp_dir().DIRECTORY_SEPARATOR.'touba-backup-restore-'.bin2hex(random_bytes(10));
if (! mkdir($temp, 0700)) {
    throw new RuntimeException('Cannot create private temporary backup directory.');
}
$privateRoot = $root.'/storage/app/private';
$fixture = 'backup-restore-check-'.bin2hex(random_bytes(6));
$adminPhone = '+9899'.random_int(10000000, 99999999);
$appKey = (string) ($settings['APP_KEY'] ?? '');
$envCopy = $temp.'/.env.testing';
$privatePaths = [$privateRoot.'/'.$fixture.'/educational-material.txt', $privateRoot.'/'.$fixture.'/student-upload.txt'];
$restore = static function (array $snapshot) use ($db): void {
    $db->exec('SET FOREIGN_KEY_CHECKS=0');
    $existing = $db->query('SELECT TABLE_NAME FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE()')->fetchAll(PDO::FETCH_COLUMN);
    foreach ($existing as $name) {
        if (preg_match('/^[A-Za-z0-9_]+$/', (string) $name) !== 1) {
            throw new RuntimeException('Unexpected table identifier in test database.');
        }
        $db->exec('DROP TABLE `'.$name.'`');
    }
    $pending = $snapshot['schema'];
    while ($pending !== []) {
        $deferred = [];
        $progress = false;
        foreach ($pending as $table => $ddl) {
            try {
                $db->exec($ddl);
                $progress = true;
            } catch (PDOException $error) {
                if (! str_contains(strtolower($error->getMessage()), 'foreign key')) {
                    throw $error;
                }
                $deferred[$table] = $ddl;
            }
        }
        if (! $progress) {
            throw new RuntimeException('Could not restore schema dependency order.');
        }
        $pending = $deferred;
    }
    foreach ($snapshot['rows'] as $table => $rows) {
        foreach ($rows as $row) {
            if ($row === []) {
                continue;
            }
            $columns = array_keys($row);
            foreach ($columns as $column) {
                if (preg_match('/^[A-Za-z0-9_]+$/', (string) $column) !== 1) {
                    throw new RuntimeException('Unexpected column identifier in test database.');
                }
            }
            $sql = 'INSERT INTO `'.$table.'` ('.implode(',', array_map(static fn ($c) => '`'.$c.'`', $columns)).') VALUES ('.implode(',', array_fill(0, count($columns), '?')).')';
            $statement = $db->prepare($sql);
            $statement->execute(array_values($row));
        }
    }
    $db->exec('SET FOREIGN_KEY_CHECKS=1');
};
$snapshot = static function () use ($db): array {
    $tables = $db->query('SELECT TABLE_NAME FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_TYPE = \'BASE TABLE\' ORDER BY TABLE_NAME')->fetchAll(PDO::FETCH_COLUMN);
    $schema = [];
    $rows = [];
    foreach ($tables as $table) {
        $quoted = '`'.str_replace('`', '``', (string) $table).'`';
        $create = $db->query('SHOW CREATE TABLE '.$quoted)->fetch(PDO::FETCH_NUM);
        $schema[$table] = $create[1];
        $rows[$table] = $db->query('SELECT * FROM '.$quoted)->fetchAll();
    }
    return ['schema' => $schema, 'rows' => $rows];
};
$baseline = null;
try {
    $baseline = $snapshot();
    if (! isset($baseline['schema']['users'], $baseline['schema']['migrations'])) {
        throw new RuntimeException('Testing database is not migrated.');
    }
    // Include a representative administrator account and relationship in the snapshot.
    $db->exec("INSERT INTO roles (slug,name,created_at,updated_at) VALUES ('backup-restore-verification','Restore verification',NOW(),NOW()) ON DUPLICATE KEY UPDATE name=VALUES(name)");
    $roleId = (int) $db->query("SELECT id FROM roles WHERE slug='backup-restore-verification'")->fetchColumn();
    $insertUser = $db->prepare('INSERT INTO users (phone,name,password,totp_secret,recovery_codes,totp_enabled_at,totp_last_used_step,auth_version,is_active,created_at,updated_at) VALUES (?, ?, ?, ?, ?, NOW(), 123456, 1, 1, NOW(), NOW())');
    $insertUser->execute([$adminPhone, 'Backup Restore Verification Admin', password_hash(bin2hex(random_bytes(24)), PASSWORD_DEFAULT), 'encrypted-test-secret', json_encode(['one-time-hash'], JSON_THROW_ON_ERROR)]);
    $adminId = (int) $db->lastInsertId();
    $attach = $db->prepare('INSERT INTO role_user (role_id,user_id,assigned_by,created_at) VALUES (?,?,NULL,NOW())');
    $attach->execute([$roleId, $adminId]);
    foreach ($privatePaths as $path) {
        if (! is_dir(dirname($path)) && ! mkdir(dirname($path), 0700, true)) {
            throw new RuntimeException('Cannot create private file fixture.');
        }
        file_put_contents($path, 'Touba private backup fixture '.basename($path), LOCK_EX);
    }
    if (! copy($root.'/.env.testing', $envCopy)) {
        throw new RuntimeException('Cannot preserve test environment configuration.');
    }
    $withFixture = $snapshot();
    $payload = ['database' => $settings['DB_DATABASE'], 'application_key_sha256' => hash('sha256', $appKey), 'schema' => $withFixture['schema'], 'rows' => $withFixture['rows']];
    $backupPath = $temp.'/database-backup.json';
    file_put_contents($backupPath, json_encode($payload, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE), LOCK_EX);
    $decoded = json_decode((string) file_get_contents($backupPath), true, flags: JSON_THROW_ON_ERROR);
    $restore($decoded);
    $afterRestore = $snapshot();
    if ($afterRestore !== $withFixture) {
        throw new RuntimeException('Database schema or records differ after restore.');
    }
    $adminExists = $db->prepare('SELECT COUNT(*) FROM users u JOIN role_user ru ON ru.user_id=u.id JOIN roles r ON r.id=ru.role_id WHERE u.phone=? AND r.slug=?');
    $adminExists->execute([$adminPhone, 'backup-restore-verification']);
    if ((int) $adminExists->fetchColumn() !== 1) {
        throw new RuntimeException('Administrator identity did not survive restore.');
    }
    if (hash('sha256', (string) file_get_contents($envCopy)) !== hash_file('sha256', $root.'/.env.testing') || ! hash_equals(hash('sha256', $appKey), (string) $decoded['application_key_sha256'])) {
        throw new RuntimeException('Environment configuration or application key preservation failed.');
    }
    foreach ($privatePaths as $path) {
        if (! is_file($path) || ! str_contains((string) file_get_contents($path), 'Touba private backup fixture')) {
            throw new RuntimeException('Private educational/student file was not preserved.');
        }
    }
    echo 'Disposable MySQL backup/restore passed: schema, records, administrator identity, APP_KEY/environment copy, private educational file and student upload. Database restored to its pre-test snapshot afterward.'.PHP_EOL;
} catch (Throwable $error) {
    fwrite(STDERR, 'Backup/restore verification failed: '.$error->getMessage().PHP_EOL);
    if (is_array($baseline)) {
        try { $restore($baseline); } catch (Throwable) { fwrite(STDERR, "Pre-test database snapshot recovery also failed; database state requires manual inspection.\n"); }
    }
    exit(1);
} finally {
    foreach ($privatePaths as $path) { if (is_file($path)) { @unlink($path); } }
    @rmdir(dirname($privatePaths[0]));
    @unlink($envCopy);
    @unlink($temp.'/database-backup.json');
    @rmdir($temp);
}
