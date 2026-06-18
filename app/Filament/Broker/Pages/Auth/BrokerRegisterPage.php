<?php

namespace App\Filament\Broker\Pages\Auth;

use App\Models\Broker;
use Filament\Facades\Filament;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Form;
use Filament\Pages\Auth\Register as BaseRegister;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;
use Spatie\Permission\Models\Role;

class BrokerRegisterPage extends BaseRegister
{
    protected static string $view = 'filament.broker.pages.auth.register';

    public function form(Form $form): Form
    {
        return $form->schema([
            TextInput::make('broker_name')
                ->label('Broker Name')
                ->required()
                ->maxLength(100),

            TextInput::make('email')
                ->email()
                ->unique(Broker::class, 'email')
                ->required(),

            TextInput::make('password')
                ->password()
                ->rule(Password::min(8))
                ->required(),

            TextInput::make('passwordConfirmation')
                ->label('Confirm Password')
                ->password()
                ->same('password')
                ->required()
                ->dehydrated(false),
        ])->statePath('data');
    }

    protected function mutateFormDataBeforeRegister(array $data): array
    {
        $data['password'] = Hash::make($data['password']);
        $data['api_key'] = Str::random(32);
        $data['secret_key'] = Str::random(64);

        unset($data['passwordConfirmation']);

        return $data;
    }

    protected function handleRegistration(array $data): Model
    {
        /** @var Broker $broker */
        $broker = Broker::create($data);

        $role = Role::firstOrCreate(['name' => 'broker', 'guard_name' => 'broker']);
        $broker->assignRole($role);

        return $broker;
    }

    protected function getRedirectUrl(): string
    {
        return Filament::getPanel('broker')->getUrl();
    }
}
