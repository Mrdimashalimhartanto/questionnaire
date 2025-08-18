{{-- resources/views/filament/broker/pages/auth/register.blade.php --}}
{{-- Versi tanpa komponen "auth-card" agar kompatibel di semua setup --}}

<x-filament-panels::page.simple>
    <div class="mx-auto w-full max-w-md">
        <h2 class="text-xl font-semibold mb-1">{{ __('Create broker account') }}</h2>
        <p class="text-sm text-gray-600 mb-6">
            {{ __('Fill the form below to create your account.') }}
        </p>

        <form wire:submit.prevent="register" class="space-y-6">
            {{-- Fields dari BrokerRegisterPage::form() --}}
            {{ $this->form }}

            <x-filament::button type="submit" class="w-full">
                {{ __('Create account') }}
            </x-filament::button>
        </form>

        <div class="mt-4 text-center">
            <x-filament::link :href="route('filament.broker.auth.login')">
                {{ __('Back to sign in') }}
            </x-filament::link>
        </div>
    </div>
</x-filament-panels::page.simple>
