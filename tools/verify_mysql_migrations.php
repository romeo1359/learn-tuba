<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

putenv('APP_ENV=testing');
$_ENV['APP_ENV'] = 'testing';
$_SERVER['APP_ENV'] = 'testing';

require dirname(__DIR__).'/vendor/autoload.php';
$app = require dirname(__DIR__).'/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

if (! app()->environment('testing')
    || DB::connection()->getDriverName() !== 'mysql'
    || DB::connection()->getDatabaseName() !== 'touba_phase2_test'
    || config('database.connections.mysql.host') !== '127.0.0.1') {
    fwrite(STDERR, "Refusing destructive migration verification outside the isolated MySQL test database.\n");
    exit(2);
}

$migrationCount = count(glob(dirname(__DIR__).'/database/migrations/*.php'));
$commands = [
    ['migrate:fresh', ['--force' => true]],
    ['migrate:rollback', ['--step' => $migrationCount, '--force' => true]],
    ['migrate', ['--force' => true]],
    ['migrate', ['--force' => true]],
];

foreach ($commands as [$command, $arguments]) {
    $exitCode = Artisan::call($command, $arguments);
    echo $command.' '.json_encode($arguments, JSON_UNESCAPED_SLASHES).': exit '.$exitCode."\n";
    echo Artisan::output();

    if ($exitCode !== 0) {
        exit($exitCode);
    }
}

if (! Schema::hasTable('users') || ! Schema::hasTable('outbox_messages') || ! Schema::hasTable('amount_reservations')) {
    fwrite(STDERR, "Expected foundation tables are missing after repeat migration.\n");
    exit(3);
}

$tables = DB::select(
    'SELECT TABLE_NAME, ENGINE, TABLE_COLLATION FROM information_schema.TABLES WHERE TABLE_SCHEMA = ?',
    ['touba_phase2_test'],
);

foreach ($tables as $table) {
    if ($table->ENGINE !== 'InnoDB' || ! str_starts_with($table->TABLE_COLLATION, 'utf8mb4_')) {
        fwrite(STDERR, 'Unexpected engine/collation on '.$table->TABLE_NAME.".\n");
        exit(4);
    }
}

echo 'MYSQL_SCHEMA_TABLES='.count($tables)."\nMYSQL_SCHEMA_CHECK=passed\n";
