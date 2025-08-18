<?php

namespace App\Filament\Broker\Pages\Auth;

use App\Models\Broker;
use Filament\Facades\Filament;
use Filament\Forms\Form;
use Filament\Forms\Components\TextInput;
use Filament\Pages\Auth\Register as BaseRegister;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;
use Illuminate\Support\Str;

class BrokerRegisterPage extends BaseRegister
{
    // Pakai blade kustom ini:
    protected static string $view = 'filament.broker.pages.auth.register';

    protected function getModel(): string
    {
        return Broker::class;
    }

    public function form(Form $form): Form
    {
        return $form->schema([
            TextInput::make('broker_name')
                ->label('Broker Name')
                ->required()
                ->maxLength(100),

            TextInput::make('email')
                ->email()
                ->unique(Broker::class, 'email') // cek di tabel brokers
                ->required(),

            TextInput::make('password')
                ->password()
                ->rule(Password::min(8))
                ->required(),

            TextInput::make('password_confirmation')
                ->password()
                ->same('password')
                ->required(),
        ])->statePath('data');
    }

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $data['password'] = Hash::make($data['password']);
        $data['api_key'] = Str::random(32);
        $data['secret_key'] = Str::random(64);
        return $data;
    }

    protected function afterCreate($record)
    {
        Auth::guard('broker')->login($record);
    }

    protected function getRedirectUrl(): string
    {
        // Redirect ke home panel broker
        return Filament::getPanel('broker')->getUrl();
    }
}
