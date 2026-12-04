<?php

namespace App\Console\Commands;

use App\Domain\Identity\IranianMobile;
use App\Models\Role;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class InstallAdminCommand extends Command
{
    protected $signature = 'touba:install-admin {--phone=} {--name=} {--password-hash=}';

    protected $description = 'Create or resume the one-time initial administrator provisioning.';

    public function handle(): int
    {
        try {
            $phone = IranianMobile::normalize((string) $this->option('phone'));
        } catch (InvalidArgumentException) {
            $this->error('Administrator provisioning could not be verified.');

            return self::FAILURE;
        }
        $name = trim((string) $this->option('name'));
        $passwordHash = (string) $this->option('password-hash');
        if ($name === '' || mb_strlen($name) > 160 || ! preg_match('~^\$2y\$12\$[./A-Za-z0-9]{53}$~', $passwordHash)) {
            $this->error('Administrator provisioning could not be verified.');

            return self::FAILURE;
        }

        try {
            DB::transaction(function () use ($phone, $name, $passwordHash): void {
                $role = Role::query()->where('slug', 'super-administrator')->lockForUpdate()->firstOrFail();
                $user = User::query()->where('phone', $phone)->lockForUpdate()->first();
                if ($user) {
                    if (! $user->is_active || ! hash_equals((string) $user->password, $passwordHash) || ! $user->roles()->where('roles.id', $role->id)->exists()) {
                        throw new \RuntimeException('The initial admin record differs from the resumable setup state.');
                    }

                    return;
                }

                $user = User::query()->create([
                    'phone' => $phone,
                    'name' => $name,
                    'password' => $passwordHash,
                    'is_active' => true,
                ]);
                $user->roles()->attach($role->id, ['assigned_by' => null]);
                DB::table('audit_logs')->insert([
                    'actor_user_id' => $user->id,
                    'event' => 'installer.initial_admin.created',
                    'subject_type' => User::class,
                    'subject_id' => (string) $user->id,
                    'metadata' => json_encode(['role' => 'super-administrator']),
                    'occurred_at' => now(),
                ]);
            });
        } catch (\Throwable) {
            $this->error('Administrator provisioning could not be completed.');

            return self::FAILURE;
        }

        $this->info('Initial administrator provisioned.');

        return self::SUCCESS;
    }
}
