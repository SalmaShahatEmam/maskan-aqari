@php
    /** @var \App\Models\User $record */
    $record = $getRecord();
    $isAr = app()->getLocale() === 'ar';

    $statusColor = match ($record->status) {
        \App\Enum\UserStatusEnum::ACTIVE => 'success',
        \App\Enum\UserStatusEnum::PENDING => 'warning',
        \App\Enum\UserStatusEnum::SUSPENDED, \App\Enum\UserStatusEnum::REJECTED => 'danger',
        default => 'gray',
    };

    $typeColor = match ($record->type) {
        \App\Enum\UserTypeEnum::ADMIN => 'danger',
        \App\Enum\UserTypeEnum::COMPANY_OWNER => 'info',
        \App\Enum\UserTypeEnum::COMPANY_EMPLOYEE => 'warning',
        \App\Enum\UserTypeEnum::BROKER => 'primary',
        \App\Enum\UserTypeEnum::OWNER => 'success',
        default => 'gray',
    };

    $statusLabel = __('filament.users.statuses.' . $record->status);
    $typeLabel = __('filament.users.types.' . $record->type);
    $displayName = $record->name
        ?: $record->broker?->name
        ?: $record->owner?->name
        ?: $record->ownedCompany?->name
        ?: $record->employee?->name
        ?: $record->email;
@endphp

@include('filament.components.profile-overview', [
    'name' => $displayName,
    'id' => $record->id,
    'avatarUrl' => $record->getFirstMediaUrl('avatar') ?: null,
    'initials' => mb_strtoupper(mb_substr(trim((string) $displayName), 0, 2)) ?: 'US',
    'badges' => [
        ['label' => $typeLabel, 'color' => $typeColor],
        ['label' => $statusLabel, 'color' => $statusColor],
        [
            'label' => $record->is_active ? ($isAr ? 'مفعل' : 'Active') : ($isAr ? 'غير مفعل' : 'Inactive'),
            'color' => $record->is_active ? 'primary' : 'gray',
        ],
    ],
    'meta' => array_filter([
        $record->email,
        $record->created_at ? ($isAr ? 'تاريخ التسجيل: ' : 'Registered: ') . $record->created_at->format('Y-m-d') : null,
    ]),
])
