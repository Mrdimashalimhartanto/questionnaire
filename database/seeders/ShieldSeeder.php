<?php

namespace Database\Seeders;

use BezhanSalleh\FilamentShield\Facades\FilamentShield;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Artisan;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class ShieldSeeder extends Seeder
{
    /**
     * Bootstrap Filament Shield: roles, permissions, policies, and super_admin role.
     *
     * Run after migrate:
     *   php artisan db:seed --class=ShieldSeeder
     */
    public function run(): void
    {
        $registrar = app(PermissionRegistrar::class);
        $registrar->forgetCachedPermissions();

        $this->call(RoleSeeder::class);

        $exitCode = Artisan::call('shield:generate', [
            '--all' => true,
            '--panel' => 'admin',
            '--ignore-existing-policies' => true,
            '--no-interaction' => true,
        ]);

        if ($exitCode !== 0) {
            $this->command?->error('shield:generate failed.');

            return;
        }

        FilamentShield::createRole();

        $superAdminRole = Role::findByName(
            config('filament-shield.super_admin.name', 'super_admin'),
            'web'
        );

        $permissions = Permission::query()
            ->where('guard_name', 'web')
            ->get();

        $superAdminRole->syncPermissions($permissions);

        $registrar->forgetCachedPermissions();

        $this->command?->info("Shield permissions generated ({$permissions->count()} permissions).");
        $this->command?->info('Assign super admin: php artisan shield:super-admin --user=1 --panel=admin');
    }
}
