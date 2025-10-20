<?php

namespace App\Providers\Filament;

use App\Filament\Broker\Pages\Auth\BrokerRegisterPage;
use App\Models\Broker;
use Devonab\FilamentEasyFooter\EasyFooterPlugin;
use Filament\Http\Middleware\Authenticate;
use Filament\Http\Middleware\AuthenticateSession;
use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
use Filament\Navigation\NavigationGroup;
use Filament\Pages;
use Filament\Panel;
use Filament\PanelProvider;
use Filament\Support\Colors\Color;
use Filament\Widgets;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Http\Middleware\VerifyCsrfToken;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\Support\HtmlString;
use Illuminate\View\Middleware\ShareErrorsFromSession;
use Swis\Filament\Backgrounds\FilamentBackgroundsPlugin;

class BrokerPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return $panel
            ->id('broker')
            ->path('broker')
            ->colors([
                'primary' => Color::Green,
            ])
            ->login()
            ->brandName('Ciputra Life - Broker')
            ->registration(BrokerRegisterPage::class)
            ->profile()
            ->authGuard('broker')
            ->sidebarCollapsibleOnDesktop()
            ->sidebarWidth('20rem')
            ->discoverResources(in: app_path('Filament/Broker/Resources'), for: 'App\\Filament\\Broker\\Resources')
            ->discoverPages(in: app_path('Filament/Broker/Pages'), for: 'App\\Filament\\Broker\\Pages')
            ->pages([
                Pages\Dashboard::class,
            ])
            ->discoverWidgets(in: app_path('Filament/Broker/Widgets'), for: 'App\\Filament\\Broker\\Widgets')
            ->widgets([
                Widgets\AccountWidget::class,
                Widgets\FilamentInfoWidget::class,
            ])
            ->middleware([
                EncryptCookies::class,
                AddQueuedCookiesToResponse::class,
                StartSession::class,
                AuthenticateSession::class,
                ShareErrorsFromSession::class,
                VerifyCsrfToken::class,
                SubstituteBindings::class,
                DisableBladeIconComponents::class,
                DispatchServingFilamentEvent::class,
            ])
            ->navigationGroups([
                NavigationGroup::make()
                    ->label('Questionnaire Broker')
                    ->icon('heroicon-o-pencil')
                    ->collapsible(false),
            ])

            ->authMiddleware([
                Authenticate::class,
            ])
            // ->databaseNotifications()
            ->plugins([
                // \BezhanSalleh\FilamentShield\FilamentShieldPlugin::make(),
                FilamentBackgroundsPlugin::make()
                    ->remember(600),
                EasyFooterPlugin::make()
                    ->footerEnabled()
                    ->withFooterPosition('footer')
                    ->withSentence('FACINSURANCE - ASURANSI CIPUTRA INDONESIA')
                    ->withSentence(new HtmlString('<img src="https://static.cdnlogo.com/logos/l/23/laravel.svg" style="margin-right:.5rem;" alt="Laravel Logo" width="20" height="20"> FACINSURANCE - ASURANSI CIPUTRA INDONESIA')),
            ])
        ;
    }
}
