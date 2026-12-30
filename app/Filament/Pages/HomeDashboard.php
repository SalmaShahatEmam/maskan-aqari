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

    public function getSubheading(): ?string
    {
        $isAr = app()->getLocale() === 'ar';

        return $isAr
            ? 'نظرة شاملة على العقارات، الحسابات، وطلبات الموافقة الجارية'
            : 'Real-time overview of properties, accounts, and pending approvals';
    }

    public function getColumns(): int | string | array
    {
        return [
            'default' => 1,
            'md' => 2,
            'xl' => 12,
        ];
    }
}
