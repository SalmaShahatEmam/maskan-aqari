<?php

namespace App\Filament\Pages;

use Filament\Pages\Page;

class OnboardingPage extends Page
{
    protected static ?string $navigationIcon = 'heroicon-o-sparkles';

    protected static ?string $slug = 'onboarding';

    protected static ?int $navigationSort = 8;

    protected static string $view = 'filament.pages.placeholder';

    public static function shouldRegisterNavigation(): bool
    {
        return false;
    }

    public static function getNavigationLabel(): string
    {
        return __('filament.nav.onboarding');
    }

    public function getTitle(): string
    {
        return __('filament.nav.onboarding');
    }
}
