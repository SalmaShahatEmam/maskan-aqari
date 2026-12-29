<?php

namespace App\Filament\Pages;

use Filament\Pages\Page;

class SettingsPage extends Page
{
    protected static ?string $navigationIcon = 'heroicon-o-cog-6-tooth';

    protected static ?string $navigationGroup = 'content';

    protected static ?string $slug = 'settings';

    protected static ?int $navigationSort = 4;

    protected static string $view = 'filament.pages.placeholder';

    public static function getNavigationLabel(): string
    {
        return __('filament.nav.settings');
    }

    public function getTitle(): string
    {
        return __('filament.nav.settings');
    }
}
