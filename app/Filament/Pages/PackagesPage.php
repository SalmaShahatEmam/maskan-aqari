<?php

namespace App\Filament\Pages;

use Filament\Pages\Page;

class PackagesPage extends Page
{
    protected static ?string $navigationIcon = 'heroicon-o-archive-box';

    protected static ?string $navigationGroup = 'properties';

    protected static ?string $slug = 'packages';

    protected static ?int $navigationSort = 2;

    protected static string $view = 'filament.pages.placeholder';

    public static function getNavigationLabel(): string
    {
        return __('filament.nav.packages');
    }

    public static function getNavigationBadge(): ?string
    {
        return app()->getLocale() === 'ar' ? 'قريباً' : 'Soon';
    }

    public static function getNavigationBadgeColor(): ?string
    {
        return 'gray';
    }

    public function getTitle(): string
    {
        return __('filament.nav.packages');
    }
}
