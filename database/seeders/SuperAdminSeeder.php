<?php

namespace Database\Seeders;

use App\Models\Permission;
use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Role;

class SuperAdminSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $user = User::where('email', 'lisawidiyanti@testing.com')->first();

        if ($user) {
            // Buat role super_admin kalau belum ada
            $role = Role::firstOrCreate(['name' => 'super_admin']);

            // Buat permission 'access_filament' kalau belum ada
            $permission = Permission::firstOrCreate(['name' => 'access_filament']);

            // Assign permission ke role
            $role->givePermissionTo($permission);

            // Assign role ke user
            $user->assignRole($role);
        }
    }
}
