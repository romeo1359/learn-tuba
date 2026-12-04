<?php

namespace Database\Seeders;

use App\Models\Permission;
use App\Models\Role;
use Illuminate\Database\Seeder;

class IdentityRolesSeeder extends Seeder
{
    public function run(): void
    {
        $permissions = [
            'admin.access' => 'دسترسی به مدیریت',
            'dashboard.view' => 'مشاهدهٔ پیشخوان',
            'health.view' => 'مشاهدهٔ سلامت سامانه',
            'users.manage' => 'مدیریت کاربران',
            'roles.manage' => 'مدیریت نقش‌ها',
            'security.manage' => 'مدیریت امنیت',
            'system.manage' => 'مدیریت تنظیمات سامانه',
            'content.manage' => 'مدیریت محتوا',
            'seo.manage' => 'مدیریت سئو',
            'private_files.view' => 'دسترسی به فایل خصوصی',
        ];
        $records = [];
        foreach ($permissions as $slug => $name) {
            $records[$slug] = Permission::query()->updateOrCreate(['slug' => $slug], ['name' => $name]);
        }

        $all = array_keys($permissions);
        $roles = [
            'super-administrator' => ['مدیر ارشد', $all],
            'administrator' => ['مدیر', ['admin.access', 'dashboard.view', 'health.view', 'users.manage', 'content.manage', 'seo.manage', 'private_files.view']],
            'content-manager' => ['مدیر محتوا', ['admin.access', 'dashboard.view', 'content.manage', 'private_files.view']],
            'seo-manager' => ['مدیر سئو', ['admin.access', 'dashboard.view', 'seo.manage']],
            'student' => ['هنرجو', []],
        ];

        foreach ($roles as $slug => [$name, $allowed]) {
            $role = Role::query()->updateOrCreate(['slug' => $slug], ['name' => $name]);
            $role->permissions()->sync(collect($allowed)->map(fn (string $permission) => $records[$permission]->id)->all());
        }
    }
}
