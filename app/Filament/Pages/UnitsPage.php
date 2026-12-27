<?php

namespace App\Filament\Pages;

use Filament\Pages\Page;

class UnitsPage extends Page
{
    protected static ?string $navigationIcon = 'heroicon-o-home-modern';

    protected static ?string $slug = 'units';

    protected static ?int $navigationSort = 5;

    protected static string $view = 'filament.pages.placeholder';

    public static function shouldRegisterNavigation(): bool
    {
        return false;
    }

    public static function getNavigationLabel(): string
    {
        return __('filament.nav.units');
    }

    public function getTitle(): string
    {
        return __('filament.nav.units');
    }
}
