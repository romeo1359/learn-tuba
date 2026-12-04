<?php

namespace App\Domain\Identity;

use App\Models\Role;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class RoleAssignmentService
{
    public function __construct(private readonly AuditLogger $audit) {}

    public function assign(User $actor, User $target, Role $role): void
    {
        if (! $actor->can('roles.manage') || $actor->is($target)) {
            throw new AuthorizationException('Role assignment is not permitted.');
        }
        if (($role->slug === 'super-administrator' || $role->permissions()->whereIn('slug', ['roles.manage', 'system.manage'])->exists()) && ! $actor->hasRole('super-administrator')) {
            throw new AuthorizationException('Only a super administrator may grant elevated roles.');
        }

        DB::transaction(function () use ($actor, $target, $role): void {
            $lockedTarget = User::query()->lockForUpdate()->findOrFail($target->id);
            $lockedTarget->roles()->syncWithoutDetaching([$role->id => ['assigned_by' => $actor->id]]);
            $this->audit->record('identity.role.assigned', $actor->id, $lockedTarget, ['role' => $role->slug]);
        });
    }

    public function revoke(User $actor, User $target, Role $role): void
    {
        if (! $actor->can('roles.manage') || $actor->is($target)) {
            throw new AuthorizationException('Role changes are not permitted.');
        }
        if ($role->slug === 'super-administrator' && ! $actor->hasRole('super-administrator')) {
            throw new AuthorizationException('Only a super administrator may revoke the elevated role.');
        }

        DB::transaction(function () use ($actor, $target, $role): void {
            User::query()->lockForUpdate()->findOrFail($target->id);
            if ($role->slug === 'super-administrator' && $target->is_active) {
                $remaining = User::query()->where('is_active', true)
                    ->whereHas('roles', fn ($query) => $query->where('roles.id', $role->id))
                    ->whereKeyNot($target->id)->lockForUpdate()->count();
                if ($remaining < 1) {
                    throw ValidationException::withMessages(['role' => 'آخرین مدیر ارشد فعال را نمی‌توان حذف کرد.']);
                }
            }
            $target->roles()->detach($role->id);
            $this->audit->record('identity.role.revoked', $actor->id, $target, ['role' => $role->slug]);
        });
    }
}
