<?php

namespace App\Providers\Filament;

use App\Filament\Auth\Login;
use App\Filament\Pages\Dashboard;
use Filament\Http\Middleware\Authenticate;
use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
use Filament\Panel;
use Filament\PanelProvider;
use Filament\FontProviders\BunnyFontProvider;
use Filament\Support\Colors\Color;
use Filament\Support\Enums\Width;
use Filament\Support\Facades\FilamentView;
use Filament\View\PanelsRenderHook;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\Support\Facades\Blade;
use Illuminate\View\Middleware\ShareErrorsFromSession;

class AdminPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return $panel
            ->default()
            ->id('admin')
            ->path('admin')
            ->brandName('سامانه مدیریت رسانه‌های خبری')
            ->brandLogo(null)
            ->login(Login::class)
            ->passwordReset()
            ->favicon(null)
            ->font('Vazirmatn', 'https://fonts.bunny.net/css?family=vazirmatn:300,400,500,600,700,800', BunnyFontProvider::class)
            ->colors([
                'primary' => Color::hex('#168de0'),
                'info' => Color::hex('#22b8c7'),
                'warning' => Color::hex('#e5bd70'),
                'gray' => Color::Slate,
            ])
            // Full-bleed content; 40px left/right gutters come from pluto-dashboard.css.
            ->maxContentWidth(Width::Full)
            // Intentionally NOT discovering Filament/Pages/Auth — auth pages must
            // only be registered via ->login() or they collide with the login route.
            // Keep Login at App\Filament\Auth\Login (not under Pages/) for Runflare.
            ->discoverResources(in: app_path('Filament/Resources'), for: 'App\\Filament\\Resources')
            ->discoverPages(in: app_path('Filament/Pages'), for: 'App\\Filament\\Pages')
            ->pages([
                Dashboard::class,
            ])
            ->discoverWidgets(in: app_path('Filament/Widgets'), for: 'App\\Filament\\Widgets')
            ->widgets([])
            ->databaseNotifications()
            ->middleware([
                EncryptCookies::class,
                AddQueuedCookiesToResponse::class,
                StartSession::class,
                // AuthenticateSession intentionally omitted — caused login bounce on Runflare.
                ShareErrorsFromSession::class,
                PreventRequestForgery::class,
                SubstituteBindings::class,
                DisableBladeIconComponents::class,
                DispatchServingFilamentEvent::class,
            ])
            ->authMiddleware([
                Authenticate::class,
            ]);
    }

    public function boot(): void
    {
        FilamentView::registerRenderHook(
            PanelsRenderHook::HEAD_END,
            fn (): string => Blade::render(
                '<link rel="stylesheet" href="{{ asset(\'css/pluto-dashboard.css\') }}?v={{ @filemtime(public_path(\'css/pluto-dashboard.css\')) ?: 1 }}">'
                .'<script defer src="{{ asset(\'js/pluto-jalali-picker.js\') }}?v={{ @filemtime(public_path(\'js/pluto-jalali-picker.js\')) ?: 1 }}"></script>'
            ),
        );
    }
}
