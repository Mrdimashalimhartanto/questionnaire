<?php

namespace App\Providers\Filament;

use App\Http\Middleware\OnlySuperAdmin;
use Carbon\Carbon;
use Devonab\FilamentEasyFooter\EasyFooterPlugin;
use Filament\FontProviders\GoogleFontProvider;
use Filament\Http\Middleware\Authenticate;
use Filament\Http\Middleware\AuthenticateSession;
use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
use Filament\Navigation\MenuItem;
use Filament\Navigation\NavigationGroup;
use Filament\Pages;
use Filament\Panel;
use Filament\PanelProvider;
use Filament\Support\Colors\Color;
use Filament\View\PanelsRenderHook;
use Filament\Widgets;
use Hardikkhorasiya09\ChangePassword\ChangePasswordPlugin;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Http\Middleware\VerifyCsrfToken;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\Support\HtmlString;
use Illuminate\View\Middleware\ShareErrorsFromSession;
use JeffersonGoncalves\Filament\WhatsappWidget\WhatsappWidgetPlugin;
use Niladam\FilamentAutoLogout\AutoLogoutPlugin;
use Saasykit\FilamentOops\FilamentOops;
use Saasykit\FilamentOops\FilamentOopsPlugin;
use Sabberworm\CSS\Settings;
use Swis\Filament\Backgrounds\FilamentBackgroundsPlugin;

class AdminPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return $panel
            ->default()
            ->id('admin')
            ->path('admin')
            ->authGuard('web')
            ->brandName('FACINSURANCE')
            ->brandLogo(asset('assets/images/logo.png'))
            ->brandLogoHeight('3rem')
            ->viteTheme('resources/css/filament/admin/theme.css')
            ->login()
            ->profile(isSimple: false)
            ->font('Poppins', provider: GoogleFontProvider::class)
            ->registration()
            ->colors([
                'primary' => Color::hex("#0C8160"),
            ])
            ->sidebarCollapsibleOnDesktop()
            ->sidebarWidth('20rem')
            ->discoverResources(in: app_path('Filament/Resources'), for: 'App\\Filament\\Resources')
            ->discoverPages(in: app_path('Filament/Pages'), for: 'App\\Filament\\Pages')
            ->discoverClusters(in: app_path('Filament/Clusters'), for: 'App\\Filament\\Clusters')
            ->pages([
                Pages\Dashboard::class,
            ])
            ->discoverWidgets(in: app_path('Filament/Widgets'), for: 'App\\Filament\\Widgets')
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
                OnlySuperAdmin::class,
            ])
            ->navigationGroups([
                NavigationGroup::make()
                    ->label('Questionnaire')
                    ->icon('heroicon-s-book-open')
            ])
            ->plugins([
                \BezhanSalleh\FilamentShield\FilamentShieldPlugin::make(),
                EasyFooterPlugin::make()
                    ->footerEnabled()
                    ->withFooterPosition('footer')
                    ->withSentence('FACINSURANCE - ASURANSI CIPUTRA INDONESIA')
                    ->withSentence(new HtmlString('<img src="https://static.cdnlogo.com/logos/l/23/laravel.svg" style="margin-right:.5rem;" alt="Laravel Logo" width="20" height="20"> FACINSURANCE - ASURANSI CIPUTRA INDONESIA')),
                FilamentBackgroundsPlugin::make()
                    ->remember(600),
                ChangePasswordPlugin::make(),
                WhatsappWidgetPlugin::make(),
                AutoLogoutPlugin::make()
                    ->color(Color::Emerald)
                    ->logoutAfter(Carbon::SECONDS_PER_MINUTE * 5)
                    ->timeleftText('Oh no. Kicking you in...')
                    ->timeleftText('')
                ,
                FilamentOopsPlugin::make()
                    ->addEnvironment('local', 'Development', '#008000'),


            ])
            ->authMiddleware([
                Authenticate::class,
            ])
            // plugin database notification
            ->databaseNotifications()
            // ->renderHook(
            //         // PanelsRenderHook::BODY_END,
            //     PanelsRenderHook::FOOTER,
            //     fn() => view('footer')

            // )
        ;
    }
}
