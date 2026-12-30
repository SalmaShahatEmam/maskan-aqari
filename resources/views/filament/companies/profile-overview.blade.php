@php
    /** @var \App\Models\Company $record */
    $record = $getRecord();
    $isAr = app()->getLocale() === 'ar';

    $totalProperties = $record->publishedProperties()->count();
    $availableProperties = $record->publishedProperties()->where('is_active', true)->count();
    $employeesCount = $record->companyEmployees()->count();
    $plansCount = $record->commissionPlans()->count();

    $approvalColor = match ($record->approval_status) {
        \App\Enum\ProviderApprovalStatusEnum::ACCEPTED => 'success',
        \App\Enum\ProviderApprovalStatusEnum::REVIEW => 'warning',
        \App\Enum\ProviderApprovalStatusEnum::REJECTED => 'danger',
        default => 'gray',
    };

    $approvalLabel = match ($record->approval_status) {
        \App\Enum\ProviderApprovalStatusEnum::ACCEPTED => $isAr ? 'مقبولة' : 'Accepted',
        \App\Enum\ProviderApprovalStatusEnum::REVIEW => $isAr ? 'قيد المراجعة' : 'Under Review',
        \App\Enum\ProviderApprovalStatusEnum::REJECTED => $isAr ? 'مرفوضة' : 'Rejected',
        default => (string) ($record->approval_status ?: '—'),
    };

    $meta = array_filter([
        collect([$record->city?->name, $record->location?->name])->filter()->implode(' - '),
        $record->created_at ? ($isAr ? 'تاريخ التسجيل: ' : 'Registered: ') . $record->created_at->format('Y-m-d') : null,
    ]);
@endphp

@include('filament.components.profile-overview', [
    'name' => $record->name,
    'id' => $record->id,
    'avatarUrl' => $record->logo_url,
    'initials' => mb_strtoupper(mb_substr(trim((string) $record->name), 0, 2)) ?: 'CO',
    'badges' => [
        ['label' => $approvalLabel, 'color' => $approvalColor],
        [
            'label' => $record->is_active ? ($isAr ? 'حساب مفعل' : 'Active Account') : ($isAr ? 'حساب غير مفعل' : 'Inactive Account'),
            'color' => $record->is_active ? 'primary' : 'gray',
        ],
    ],
    'meta' => $meta,
    'kpis' => [
        ['label' => $isAr ? 'إجمالي العقارات' : 'Total Properties', 'value' => $totalProperties],
        ['label' => $isAr ? 'العقارات المتاحة' : 'Active Properties', 'value' => $availableProperties, 'tone' => 'success'],
        ['label' => $isAr ? 'الموظفون' : 'Employees', 'value' => $employeesCount, 'tone' => 'primary'],
        ['label' => $isAr ? 'خطط العمولات' : 'Commission Plans', 'value' => $plansCount, 'tone' => 'info'],
    ],
])
