<?php

namespace App\Policies;

use App\Models\LessonAsset;
use App\Models\User;

class LessonAssetPolicy
{
    public function download(?User $user, LessonAsset $asset): bool
    {
        if ($user?->is_active && $user->can('admin.access')) {
            return (bool) $user->totp_enabled_at && $user->can('private_files.view');
        }

        if ($asset->is_preview) {
            return $asset->lesson()->where('status', 'published')->exists();
        }

        return $user?->is_active === true && $user->entitlements()
            ->where('lesson_id', $asset->lesson_id)
            ->whereNull('revoked_at')->exists();
    }
}
