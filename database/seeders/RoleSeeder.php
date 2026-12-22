<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class RoleSeeder extends Seeder
{
    public function run(): void
    {
        $registry = app(PermissionRegistrar::class);
        $registry->forgetCachedPermissions();
        foreach (config('access') as $name => $permissions) {
            foreach ($permissions as $permission) {
                Permission::findOrCreate($permission, 'web');
            }
            Role::findOrCreate($name, 'web')->syncPermissions($permissions);
        }
        $registry->forgetCachedPermissions();
    }
}
