@php
    /** @var \App\Models\Property $record */
    $record = $getRecord();
    $isAr = app()->getLocale() === 'ar';
    $currency = $record->currency ?: 'EGP';

    $statusValue = $record->status instanceof \App\Enum\PropertyStatusEnum ? $record->status->value : (string) $record->status;
    $statusColor = match ($statusValue) {
        \App\Enum\PropertyStatusEnum::PUBLISHED->value => 'success',
        \App\Enum\PropertyStatusEnum::DRAFT->value => 'warning',
        default => 'gray',
    };
    $statusLabel = match ($statusValue) {
        \App\Enum\PropertyStatusEnum::PUBLISHED->value => $isAr ? 'منشور' : 'Published',
        \App\Enum\PropertyStatusEnum::DRAFT->value => $isAr ? 'مسودة' : 'Draft',
        \App\Enum\PropertyStatusEnum::ARCHIVED->value => $isAr ? 'مؤرشف' : 'Archived',
        default => $statusValue ?: '—',
    };

    $badges = [
        ['label' => $statusLabel, 'color' => $statusColor],
        [
            'label' => $record->is_active ? ($isAr ? 'متاح' : 'Active') : ($isAr ? 'غير متاح' : 'Inactive'),
            'color' => $record->is_active ? 'primary' : 'gray',
        ],
    ];
    if ($record->is_featured) {
        $badges[] = ['label' => $isAr ? 'مميز' : 'Featured', 'color' => 'warning'];
    }

    $locationText = collect([$record->district, $record->city?->name, $record->location?->name])->filter()->implode(' · ');
@endphp

@include('filament.components.profile-overview', [
    'name' => $record->title,
    'id' => $record->id,
    'avatarUrl' => $record->cover_url ?: \App\Filament\Support\MaskanAvatarProvider::propertyPlaceholderDataUri(),
    'initials' => 'PR',
    'badges' => $badges,
    'meta' => array_filter([
        $locationText ?: null,
        $record->compound_name ? ($isAr ? 'كمبوند: ' : 'Compound: ') . $record->compound_name : null,
        $record->created_at ? $record->created_at->format('Y-m-d') : null,
    ]),
    'kpis' => [
        [
            'label' => $isAr ? 'السعر الشهري' : 'Monthly Price',
            'value' => filled($record->monthly_price) ? number_format((float) $record->monthly_price, 0) . ' ' . $currency : '—',
            'tone' => 'primary',
        ],
        [
            'label' => $isAr ? 'المساحة' : 'Area Size',
            'value' => rtrim(rtrim((string) $record->area_size, '0'), '.') . ($isAr ? ' م²' : ' m²'),
            'tone' => 'info',
        ],
        [
            'label' => $isAr ? 'الغرف / الحمامات' : 'Beds / Baths',
            'value' => ((int) $record->bedrooms) . ' / ' . ((int) $record->bathrooms),
        ],
        [
            'label' => $isAr ? 'العمولة' : 'Commission',
            'value' => filled($record->commission) ? number_format((float) $record->commission, 0) . ' ' . $currency : '—',
            'tone' => 'success',
        ],
    ],
])
