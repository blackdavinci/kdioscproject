<?php

namespace App\Providers\Filament;

use App\Filament\App\Pages\Dashboard;
use App\Filament\App\Pages\Tenancy\EditOrganizationProfile;
use App\Http\Middleware\ApplyTenantState;
use App\Http\Middleware\EnsureAdminTwoFactor;
use App\Models\Organization;
use Filament\Actions\Action;
use Filament\Facades\Filament;
use Filament\FontProviders\LocalFontProvider;
use Filament\Http\Middleware\Authenticate;
use Filament\Http\Middleware\AuthenticateSession;
use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
use Filament\Navigation\NavigationGroup;
use Filament\Navigation\NavigationItem;
use Filament\Panel;
use Filament\PanelProvider;
use Filament\Support\Assets\Js;
use Filament\Support\Colors\Color;
use Filament\Support\Icons\Heroicon;
use Filament\View\PanelsRenderHook;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\Support\Facades\Vite;
use Illuminate\View\Middleware\ShareErrorsFromSession;
use Jeffgreco13\FilamentBreezy\BreezyCore;

class AppPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return $panel
            ->default()
            ->id('app')
            ->path('app')
            ->viteTheme('resources/css/filament/app/theme.css')
            ->login()
            // Direction « Tableau clair » : bleu sobre, gris ardoise, police Inter embarquée.
            ->colors([
                // Palette fixée à la main : la teinte 600 est le bleu #1B5BA8 de la maquette,
                // assez foncée pour porter un texte blanc (Color::hex la générait trop claire).
                'primary' => [
                    50 => 'oklch(0.97 0.014 257)',
                    100 => 'oklch(0.93 0.032 257)',
                    200 => 'oklch(0.87 0.06 257)',
                    300 => 'oklch(0.78 0.095 257)',
                    400 => 'oklch(0.66 0.13 257)',
                    500 => 'oklch(0.56 0.14 257)',
                    600 => 'oklch(0.47 0.137 257)',
                    700 => 'oklch(0.40 0.118 257)',
                    800 => 'oklch(0.34 0.097 257)',
                    900 => 'oklch(0.29 0.077 257)',
                    950 => 'oklch(0.21 0.055 257)',
                ],
                'gray' => Color::Slate,
            ])
            ->font('Inter Variable', provider: LocalFontProvider::class)
            ->sidebarCollapsibleOnDesktop()
            ->databaseNotifications()
            ->tenant(Organization::class, slugAttribute: 'slug')
            ->tenantProfile(EditOrganizationProfile::class)
            // Les paramètres sont dans le menu latéral (« Mon organisation ») : pas en double sous le nom.
            ->tenantMenuItems(['profile' => fn (Action $action): Action => $action->hidden()])
            ->tenantMiddleware([
                ApplyTenantState::class,
                EnsureAdminTwoFactor::class,
            ], isPersistent: true)
            ->plugins([
                // Mon profil + 2FA (proposée à tous, imposée aux admins via EnsureAdminTwoFactor, RG-09).
                BreezyCore::make()
                    ->myProfile(shouldRegisterUserMenu: true, hasAvatars: true, userMenuLabel: 'Mon profil')
                    ->enableTwoFactorAuthentication(),
            ])
            // Bouton « Réduire » en bas du menu, comme dans les consoles d'administration.
            ->renderHook(
                PanelsRenderHook::SIDEBAR_FOOTER,
                fn (): string => view('filament.app.sidebar-collapse')->render(),
            )
            // Bandeau persistant d'accès d'assistance (RG-14).
            ->renderHook(
                PanelsRenderHook::BODY_START,
                fn (): string => view('filament.app.assistance-banner')->render(),
            )
            ->brandName('KDI OSC')
            // Fiche de l'organisation en tête de la rubrique « Mon organisation » (CDC v2.5 §6.1).
            ->navigationItems([
                NavigationItem::make('Paramètres de l’organisation')
                    ->icon(Heroicon::OutlinedBuildingOffice2)
                    ->group('Mon organisation')
                    ->sort(1)
                    ->url(fn (): string => EditOrganizationProfile::getUrl())
                    ->isActiveWhen(fn (): bool => request()->routeIs(EditOrganizationProfile::getRouteName()))
                    ->visible(function (): bool {
                        $tenant = Filament::getTenant();

                        return $tenant instanceof Organization && EditOrganizationProfile::canView($tenant);
                    }),
            ])
            // Menu court, rangé par métier (direction « Tableau clair ») ; les réglages restent repliés.
            // Après création ou modification, retour à la fiche de lecture quand elle existe.
            ->resourceCreatePageRedirect('view')
            ->resourceEditPageRedirect('view')
            ->navigationGroups([
                NavigationGroup::make('Projets'),
                NavigationGroup::make('Activités'),
                NavigationGroup::make('Tâches'),
                NavigationGroup::make('Budget'),
                NavigationGroup::make('Rapports'),
                NavigationGroup::make('Mon organisation'),
                NavigationGroup::make('Réglages')->collapsed(),
            ])
            // Carte des interventions (RGA-11) : Leaflet bundlé, chargé à la demande.
            ->assets([
                Js::make('kdi-map', Vite::asset('resources/js/map.js')),
                Js::make('kdi-kanban', Vite::asset('resources/js/kanban.js')),
            ])
            ->discoverResources(in: app_path('Filament/App/Resources'), for: 'App\Filament\App\Resources')
            ->discoverPages(in: app_path('Filament/App/Pages'), for: 'App\Filament\App\Pages')
            ->pages([
                Dashboard::class,
            ])
            ->discoverWidgets(in: app_path('Filament/App/Widgets'), for: 'App\Filament\App\Widgets')
            ->middleware([
                EncryptCookies::class,
                AddQueuedCookiesToResponse::class,
                StartSession::class,
                AuthenticateSession::class,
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
}
