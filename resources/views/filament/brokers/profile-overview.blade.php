@php
    /** @var \App\Models\Broker $record */
    $record = $getRecord();
    $isAr = app()->getLocale() === 'ar';

    $totalProperties = $record->properties()->count();
    $activeProperties = $record->properties()->where('is_active', true)->count();
    $publishedProperties = $record->properties()
        ->where('status', \App\Enum\PropertyStatusEnum::PUBLISHED->value)
        ->count();
    $featuredProperties = $record->properties()->where('is_featured', true)->count();

    $approvalColor = match ($record->approval_status) {
        \App\Enum\ProviderApprovalStatusEnum::ACCEPTED => 'success',
        \App\Enum\ProviderApprovalStatusEnum::REVIEW => 'warning',
        \App\Enum\ProviderApprovalStatusEnum::REJECTED => 'danger',
        default => 'gray',
    };

    $approvalLabel = match ($record->approval_status) {
        \App\Enum\ProviderApprovalStatusEnum::ACCEPTED => $isAr ? 'مقبول' : 'Accepted',
        \App\Enum\ProviderApprovalStatusEnum::REVIEW => $isAr ? 'قيد المراجعة' : 'Under Review',
        \App\Enum\ProviderApprovalStatusEnum::REJECTED => $isAr ? 'مرفوض' : 'Rejected',
        default => (string) ($record->approval_status ?: '—'),
    };

    $publicIdentityValue = $record->public_identity_type instanceof \App\Enum\PublicIdentityTypeEnum
        ? $record->public_identity_type->value
        : (string) $record->public_identity_type;

    $publicIdentityLabel = match ($publicIdentityValue) {
        \App\Enum\PublicIdentityTypeEnum::REAL->value => $isAr ? 'الاسم الحقيقي' : 'Real Name',
        \App\Enum\PublicIdentityTypeEnum::BRAND->value => $isAr ? 'علامة تجارية' : 'Brand',
        default => null,
    };

    $badges = [
        ['label' => $approvalLabel, 'color' => $approvalColor],
        [
            'label' => $record->is_active ? ($isAr ? 'حساب مفعل' : 'Active Account') : ($isAr ? 'حساب غير مفعل' : 'Inactive Account'),
            'color' => $record->is_active ? 'primary' : 'gray',
        ],
    ];
    if ($publicIdentityLabel) {
        $badges[] = ['label' => $publicIdentityLabel, 'color' => 'info'];
    }

    $meta = array_filter([
        filled($record->display_name) && $record->display_name !== $record->name
            ? ($isAr ? 'الاسم المعروض: ' : 'Display Name: ') . $record->display_name
            : null,
        $record->created_at ? ($isAr ? 'تاريخ التسجيل: ' : 'Registered: ') . $record->created_at->format('Y-m-d') : null,
    ]);
@endphp

@include('filament.components.profile-overview', [
    'name' => $record->name,
    'id' => $record->id,
    'avatarUrl' => $record->public_logo_url,
    'initials' => mb_strtoupper(mb_substr(trim((string) $record->name), 0, 2)) ?: 'BR',
    'badges' => $badges,
    'meta' => $meta,
    'kpis' => [
        ['label' => $isAr ? 'إجمالي العقارات' : 'Total Properties', 'value' => $totalProperties],
        ['label' => $isAr ? 'العقارات المتاحة' : 'Active Properties', 'value' => $activeProperties, 'tone' => 'success'],
        ['label' => $isAr ? 'العقارات المنشورة' : 'Published Properties', 'value' => $publishedProperties, 'tone' => 'primary'],
        ['label' => $isAr ? 'العقارات المميزة' : 'Featured Properties', 'value' => $featuredProperties, 'tone' => 'warning'],
    ],
])
