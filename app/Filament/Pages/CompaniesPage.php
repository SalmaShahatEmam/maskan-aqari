<?php

namespace App\Filament\Pages;

use Filament\Pages\Page;

class CompaniesPage extends Page
{
    protected static ?string $navigationIcon = 'heroicon-o-building-office-2';

    protected static ?string $slug = 'companies';

    protected static ?int $navigationSort = 3;

    protected static string $view = 'filament.pages.placeholder';

    public static function shouldRegisterNavigation(): bool
    {
        return false;
    }

    public static function getNavigationLabel(): string
    {
        return __('filament.nav.companies');
    }

    public function getTitle(): string
    {
        return __('filament.nav.companies');
    }
}
