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
        $superAdminEmails = [
            'lisawidiyanti@testing.com',
            'yolandasafitri@example.com',
        ];

        $role = Role::firstOrCreate(['name' => 'super_admin']);
        $permission = Permission::firstOrCreate(['name' => 'access_filament']);
        $role->givePermissionTo($permission);

        foreach ($superAdminEmails as $email) {
            $user = User::firstOrCreate(
                ['email' => $email],
                [
                    'name' => 'Super Admin',
                    'password' => bcrypt('password123'), // ubah sesuai kebutuhan
                ]
            );

            $user->assignRole($role);
        }
    }
}
