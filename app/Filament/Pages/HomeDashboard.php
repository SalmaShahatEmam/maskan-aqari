<?php

namespace App\Filament\Pages;

use Filament\Pages\Dashboard as BaseDashboard;

class HomeDashboard extends BaseDashboard
{
    protected static ?string $navigationIcon = 'heroicon-o-home';

    protected static ?int $navigationSort = 1;

    public static function getNavigationLabel(): string
    {
        return __('filament.nav.home');
    }

    public function getTitle(): string
    {
        return __('filament.nav.home');
    }
}
