<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class ReportsPermissionsSeeder extends Seeder
{
    public function run(): void
    {
        app()[PermissionRegistrar::class]->forgetCachedPermissions();

        foreach (['reports.view', 'reports.export'] as $permissionName) {
            Permission::firstOrCreate([
                'name' => $permissionName,
                'guard_name' => 'web',
            ]);
        }

        $owner = Role::firstOrCreate([
            'name' => 'Propietario',
            'guard_name' => 'web',
        ]);
        $owner->syncPermissions(
            Permission::query()->where('guard_name', 'web')->get(),
        );

        $admin = Role::query()
            ->where('name', 'Administrador')
            ->where('guard_name', 'web')
            ->first();
        $admin?->givePermissionTo(['reports.view', 'reports.export']);

        app()[PermissionRegistrar::class]->forgetCachedPermissions();
    }
}
