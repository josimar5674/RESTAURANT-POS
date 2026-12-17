<?php

use Illuminate\Database\Migrations\Migration;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

return new class extends Migration {
    public function up(): void
    {
        $permission = Permission::firstOrCreate([
            'name' => 'pos.pre_account.split', 'guard_name' => 'web',
        ]);
        Role::where('guard_name', 'web')->whereIn('name', ['Administrador', 'Propietario'])
            ->each(fn ($role) => $role->givePermissionTo($permission));
        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    public function down(): void
    {
        Permission::where('guard_name', 'web')->where('name', 'pos.pre_account.split')->delete();
        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
};
