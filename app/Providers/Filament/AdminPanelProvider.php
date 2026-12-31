<?php

namespace App\Providers\Filament;

use App\Filament\Pages\HomeDashboard;
use App\Filament\Support\MaskanAvatarProvider;
use App\Filament\Widgets\DashboardWelcomeWidget;
use App\Filament\Widgets\PendingApprovalsWidget;
use App\Filament\Widgets\PlatformGrowthChart;
use App\Filament\Widgets\PropertiesBreakdownChart;
use App\Filament\Widgets\UsersOverviewWidget;
use App\Http\Middleware\SetFilamentLocale;
use Filament\Enums\ThemeMode;
use Filament\Http\Middleware\Authenticate;
use Filament\Http\Middleware\AuthenticateSession;
use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
use Filament\Navigation\NavigationGroup;
use Filament\Panel;
use Filament\PanelProvider;
use Filament\Support\Enums\MaxWidth;
use Filament\Tables\Actions\Action as TableAction;
use Filament\Tables\Table;
use Filament\View\PanelsRenderHook;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Http\Middleware\VerifyCsrfToken;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\View\Middleware\ShareErrorsFromSession;

class AdminPanelProvider extends PanelProvider
{
    public function boot(): void
    {
        Table::configureUsing(function (Table $table): void {
            $table
                ->striped()
                ->filtersTriggerAction(
                    fn (TableAction $action): TableAction => $action->extraAttributes(
                        fn (): array => ['data-active-filters' => (string) $table->getActiveFiltersCount()],
                        merge: true,
                    ),
                );
        });
    }

    public function panel(Panel $panel): Panel
    {
        return $panel
            ->default()
            ->id('admin')
            ->path('admin')
            ->login()
            ->brandName('MASKAN')
            ->brandLogo(fn () => view('filament.brand-logo'))
            ->brandLogoHeight('2.25rem')
            ->font('IBM Plex Sans Arabic')
            ->defaultAvatarProvider(MaskanAvatarProvider::class)
            ->maxContentWidth(MaxWidth::Full)
            ->sidebarCollapsibleOnDesktop()
            ->globalSearchKeyBindings(['command+k', 'ctrl+k'])
            ->darkMode(true)
            ->defaultThemeMode(ThemeMode::Light)
            // Official Realstat Figma AppColors palettes (full 50–950 ramps for WCAG contrast)
            ->colors([
                'primary' => [
                    50 => '#EFF6FF',
                    100 => '#EFF4FF',
                    200 => '#DCE9FF',
                    300 => '#B4C5FF',
                    400 => '#7B93CA',
                    500 => '#2563EB',
                    600 => '#004AC6',
                    700 => '#003EA8',
                    800 => '#1A3A87',
                    900 => '#00174B',
                    950 => '#0B1C30',
                ],
                'gray' => [
                    50 => '#F8FAFC',
                    100 => '#F1F5F9',
                    200 => '#E2E8F0',
                    300 => '#C3C6D7',
                    400 => '#9CA3AF',
                    500 => '#737686',
                    600 => '#64748B',
                    700 => '#516070',
                    800 => '#213145',
                    900 => '#172033',
                    950 => '#0B1C30',
                ],
                'info' => [
                    50 => '#EFF4FF',
                    100 => '#EAF1FF',
                    200 => '#E5EEFF',
                    300 => '#CBDBF5',
                    400 => '#7B93CA',
                    500 => '#5D76B0',
                    600 => '#38569F',
                    700 => '#2664CE',
                    800 => '#1A3A87',
                    900 => '#00174B',
                    950 => '#0B1C30',
                ],
                'success' => [
                    50 => '#ECFDF5',
                    100 => '#E8F8F0',
                    200 => '#DCFCE7',
                    300 => '#86EFAC',
                    400 => '#34D399',
                    500 => '#10B981',
                    600 => '#0E7A44',
                    700 => '#047857',
                    800 => '#166534',
                    900 => '#064E3B',
                    950 => '#022C22',
                ],
                'warning' => [
                    50 => '#FFFBEB',
                    100 => '#FEF3C7',
                    200 => '#FDE68A',
                    300 => '#FCD34D',
                    400 => '#FBBF24',
                    500 => '#F59E0B',
                    600 => '#D97706',
                    700 => '#B45309',
                    800 => '#92400E',
                    900 => '#78350F',
                    950 => '#451A03',
                ],
                'danger' => [
                    50 => '#FEF2F2',
                    100 => '#FEE2E2',
                    200 => '#FFDAD6',
                    300 => '#FCA5A5',
                    400 => '#F87171',
                    500 => '#DC2626',
                    600 => '#BA1A1A',
                    700 => '#991B1B',
                    800 => '#7F1D1D',
                    900 => '#5F1414',
                    950 => '#3B0808',
                ],
            ])
            ->navigationGroups([
                'accounts' => NavigationGroup::make()
                    ->label(fn (): string => __('filament.nav_groups.accounts'))
                    ->collapsible(true)
                    ->collapsed(false),
                'properties' => NavigationGroup::make()
                    ->label(fn (): string => __('filament.nav_groups.properties'))
                    ->collapsible(true)
                    ->collapsed(false),
                'content' => NavigationGroup::make()
                    ->label(fn (): string => __('filament.nav_groups.content'))
                    ->collapsible(true)
                    ->collapsed(false),
            ])
            ->discoverResources(in: app_path('Filament/Resources'), for: 'App\\Filament\\Resources')
            ->discoverPages(in: app_path('Filament/Pages'), for: 'App\\Filament\\Pages')
            ->pages([
                HomeDashboard::class,
            ])
            ->widgets([
                DashboardWelcomeWidget::class,
                UsersOverviewWidget::class,
                PlatformGrowthChart::class,
                PropertiesBreakdownChart::class,
                PendingApprovalsWidget::class,
            ])
            ->renderHook(
                PanelsRenderHook::HEAD_END,
                fn () => view('filament.custom-theme'),
            )
            ->renderHook(
                PanelsRenderHook::USER_MENU_BEFORE,
                fn () => view('filament.language-switcher'),
            )
            ->renderHook(
                PanelsRenderHook::SIDEBAR_FOOTER,
                fn () => view('filament.sidebar-logout'),
            )
            ->middleware([
                EncryptCookies::class,
                AddQueuedCookiesToResponse::class,
                StartSession::class,
                SetFilamentLocale::class,
                AuthenticateSession::class,
                ShareErrorsFromSession::class,
                VerifyCsrfToken::class,
                SubstituteBindings::class,
                DisableBladeIconComponents::class,
                DispatchServingFilamentEvent::class,
            ])
            ->authMiddleware([
                Authenticate::class,
            ]);
    }
}
