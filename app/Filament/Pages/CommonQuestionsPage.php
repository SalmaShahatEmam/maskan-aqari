<?php

namespace App\Filament\Pages;

use Filament\Pages\Page;

class CommonQuestionsPage extends Page
{
    protected static ?string $navigationIcon = 'heroicon-o-question-mark-circle';

    protected static ?string $slug = 'common-questions';

    protected static ?int $navigationSort = 9;

    protected static string $view = 'filament.pages.placeholder';

    public static function shouldRegisterNavigation(): bool
    {
        return false;
    }

    public static function getNavigationLabel(): string
    {
        return __('filament.nav.common_questions');
    }

    public function getTitle(): string
    {
        return __('filament.nav.common_questions');
    }
}
