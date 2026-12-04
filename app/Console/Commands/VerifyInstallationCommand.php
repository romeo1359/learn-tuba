<?php

namespace App\Console\Commands;

use App\Domain\Identity\IranianMobile;
use App\Models\Role;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class VerifyInstallationCommand extends Command
{
    protected $signature = 'touba:verify-installation {--phone=}';

    protected $description = 'Check installation essentials without exposing credentials.';

    public function handle(): int
    {
        try {
            $phone = IranianMobile::normalize((string) $this->option('phone'));
            DB::connection()->select('select 1');
            $user = User::query()->where('phone', $phone)->where('is_active', true)->first();
            $role = Role::query()->where('slug', 'super-administrator')->first();
            $requiredTables = ['users', 'roles', 'permissions', 'role_user', 'permission_role', 'sessions', 'jobs', 'failed_jobs', 'cache'];
            $tablesReady = collect($requiredTables)->every(fn (string $table): bool => Schema::hasTable($table));
            $key = (string) config('app.key');
            $decodedKey = str_starts_with($key, 'base64:') ? base64_decode(substr($key, 7), true) : false;
            $configReady = $decodedKey !== false && strlen($decodedKey) === 32
                && config('app.debug') === false
                && config('session.driver') === 'database'
                && config('session.secure') === true
                && config('queue.default') === 'database';

            if (! $tablesReady || ! $user || ! $user->password || ! $role || ! $user->roles()->where('roles.id', $role->id)->exists() || ! $configReady) {
                $this->error('Installation verification failed.');

                return self::FAILURE;
            }
        } catch (\Throwable) {
            $this->error('Installation verification failed.');

            return self::FAILURE;
        }

        $this->info('Database, tables, administrator, roles and production configuration are verified.');

        return self::SUCCESS;
    }
}
