<?php

namespace App\Filament\Pages;

use Filament\Pages\Page;

class BrokersPage extends Page
{
    protected static ?string $navigationIcon = 'heroicon-o-briefcase';

    protected static ?string $slug = 'brokers';

    protected static ?int $navigationSort = 4;

    protected static string $view = 'filament.pages.placeholder';

    public static function shouldRegisterNavigation(): bool
    {
        return false;
    }

    public static function getNavigationLabel(): string
    {
        return __('filament.nav.brokers');
    }

    public function getTitle(): string
    {
        return __('filament.nav.brokers');
    }
}
