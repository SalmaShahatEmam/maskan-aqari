<?php

namespace App\Filament\Widgets;

use App\Enum\ProviderApprovalStatusEnum;
use App\Models\Broker;
use App\Models\Company;
use App\Models\Owner;
use Filament\Widgets\Widget;

class DashboardWelcomeWidget extends Widget
{
    protected static string $view = 'filament.widgets.dashboard-welcome';

    protected static ?int $sort = 1;

    protected int | string | array $columnSpan = 'full';

    protected function getViewData(): array
    {
        $pendingCompanies = Company::query()
            ->where('approval_status', ProviderApprovalStatusEnum::REVIEW)
            ->count();
        $pendingBrokers = Broker::query()
            ->where('approval_status', ProviderApprovalStatusEnum::REVIEW)
            ->count();
        $pendingOwners = Owner::query()
            ->where('approval_status', ProviderApprovalStatusEnum::REVIEW)
            ->count();

        return [
            'userName' => auth()->user()?->name ?: (app()->getLocale() === 'ar' ? 'مدير النظام' : 'Admin'),
            'pendingCompanies' => $pendingCompanies,
            'pendingBrokers' => $pendingBrokers,
            'pendingOwners' => $pendingOwners,
            'totalPending' => $pendingCompanies + $pendingBrokers + $pendingOwners,
        ];
    }
}
