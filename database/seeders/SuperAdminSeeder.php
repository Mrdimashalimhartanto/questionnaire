<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Role;
use Spatie\Permission\Models\Permission;

class SuperAdminSeeder extends Seeder
{
    public function run(): void
    {
        $user = User::where('email', 'lisawidiyanti@testing.com')->first();

        if ($user) {
            $role = Role::firstOrCreate(['name' => 'super_admin']);
            $permission = Permission::firstOrCreate(['name' => 'access_filament']);
            $role->givePermissionTo($permission);
            $user->assignRole($role);
        }
    }
}
