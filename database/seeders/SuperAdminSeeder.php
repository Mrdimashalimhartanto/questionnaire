<?php

namespace Database\Seeders;

use App\Models\User;
use BezhanSalleh\FilamentShield\Facades\FilamentShield;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class SuperAdminSeeder extends Seeder
{
    public function run(): void
    {
        $superAdminEmails = [
            'lisawidiyanti@testing.com',
            'yolandasafitri@example.com',
            'dimas@testing.com',
        ];

        $role = FilamentShield::createRole();

        foreach ($superAdminEmails as $email) {
            $user = User::firstOrCreate(
                ['email' => $email],
                [
                    'name' => 'Super Admin',
                    'password' => Hash::make('password123'),
                ]
            );

            if (! $user->hasRole($role)) {
                $user->assignRole($role);
            }
        }
    }
}
