<?php

namespace App\Filament\Pages\Auth;

use App\Models\User;
use BezhanSalleh\FilamentShield\Facades\FilamentShield;
use Filament\Pages\Auth\Register as BaseRegister;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\ValidationException;

class AdminRegisterPage extends BaseRegister
{
    protected function handleRegistration(array $data): Model
    {
        $superAdminRole = config('filament-shield.super_admin.name', 'super_admin');

        if (User::role($superAdminRole)->exists()) {
            throw ValidationException::withMessages([
                'email' => 'Registrasi admin ditutup. Hubungi super admin yang ada.',
            ]);
        }

        /** @var User $user */
        $user = User::create($data);
        $user->assignRole(FilamentShield::createRole());

        return $user;
    }
}
