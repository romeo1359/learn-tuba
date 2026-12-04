<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class DashboardController extends Controller
{
    public function index()
    {
        return view('admin.dashboard', [
            'version' => $this->version(),
            'health' => [
                'database' => $this->databaseReady(),
                'cron' => $this->cronHeartbeat(),
                'failedJobs' => $this->failedJobs(),
                'installation' => is_file(storage_path('framework/installed.lock')),
            ],
        ]);
    }

    public function health()
    {
        $directories = [
            'ذخیره‌سازی برنامه' => storage_path('app'),
            'گزارش‌ها' => storage_path('logs'),
            'کش بوت' => base_path('bootstrap/cache'),
        ];
        $writable = collect($directories)->map(fn (string $path): bool => is_dir($path) && is_writable($path))->all();
        $extensions = ['pdo_mysql', 'mbstring', 'openssl', 'fileinfo', 'tokenizer', 'xml', 'ctype', 'json', 'curl'];
        $extensionStatus = collect($extensions)->mapWithKeys(fn (string $extension): array => [$extension => extension_loaded($extension)])->all();
        $disk = disk_total_space(storage_path()) ?: 0;
        $free = disk_free_space(storage_path()) ?: 0;

        return view('admin.health', [
            'version' => $this->version(),
            'php' => PHP_VERSION,
            'extensions' => $extensionStatus,
            'directories' => $writable,
            'database' => $this->databaseReady(),
            'volumeUsedBytes' => max(0, $disk - $free),
            'cronAt' => Cache::get('touba:cron:last_heartbeat'),
            'queueCount' => $this->queueCount(),
            'failedJobs' => $this->failedJobs(),
            'installed' => is_file(storage_path('framework/installed.lock')),
            'warnings' => $this->configurationWarnings(),
        ]);
    }

    private function databaseReady(): bool
    {
        try {
            DB::connection()->select('select 1');

            return true;
        } catch (\Throwable) {
            return false;
        }
    }

    private function cronHeartbeat(): ?int
    {
        try {
            return Cache::get('touba:cron:last_heartbeat');
        } catch (\Throwable) {
            return null;
        }
    }

    private function queueCount(): ?int
    {
        try {
            return Schema::hasTable('jobs') ? DB::table('jobs')->count() : null;
        } catch (\Throwable) {
            return null;
        }
    }

    private function failedJobs(): ?int
    {
        try {
            return Schema::hasTable('failed_jobs') ? DB::table('failed_jobs')->count() : null;
        } catch (\Throwable) {
            return null;
        }
    }

    private function configurationWarnings(): array
    {
        $warnings = [];
        if (config('app.debug')) {
            $warnings[] = 'حالت اشکال‌زدایی در محیط برنامه فعال است.';
        }
        if (app()->environment('production') && ! request()->isSecure()) {
            $warnings[] = 'درخواست فعلی HTTPS نیست.';
        }
        if (config('session.driver') === 'array') {
            $warnings[] = 'ذخیره‌سازی نشست موقت است و نشست‌ها بین درخواست‌ها باقی نمی‌مانند.';
        }

        return $warnings;
    }

    private function version(): string
    {
        $manifest = base_path('RELEASE-MANIFEST.json');
        if (is_file($manifest)) {
            $data = json_decode((string) file_get_contents($manifest), true);
            if (is_array($data) && isset($data['version']) && is_string($data['version'])) {
                return $data['version'];
            }
        }

        return (string) config('app.version', 'development');
    }
}
