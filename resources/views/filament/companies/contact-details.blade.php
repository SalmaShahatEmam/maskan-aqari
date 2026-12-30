@php
    /** @var \App\Models\Company $record */
    $record = $getRecord();
    $isAr = app()->getLocale() === 'ar';

    $mobileDisplay = filled($record->mobile)
        ? trim(($record->country_code ? $record->country_code . ' ' : '') . $record->mobile)
        : null;

    $whatsappDisplay = filled($record->whatsapp)
        ? trim(($record->whatsapp_country_code ? $record->whatsapp_country_code . ' ' : '') . $record->whatsapp)
        : null;

    $whatsappDigits = filled($record->whatsapp)
        ? preg_replace('/\D+/', '', ($record->whatsapp_country_code ?? '') . $record->whatsapp)
        : null;

    $identityValue = $record->identity_type instanceof \App\Enum\IdentityTypeEnum
        ? $record->identity_type->value
        : (string) $record->identity_type;

    $identityLabel = match ($identityValue) {
        \App\Enum\IdentityTypeEnum::NATIONAL_ID->value => $isAr ? 'بطاقة رقم قومي' : 'National ID',
        \App\Enum\IdentityTypeEnum::PASSPORT->value => $isAr ? 'جواز سفر' : 'Passport',
        default => $identityValue ?: ($isAr ? 'غير محدد (سجل تجاري)' : 'Not specified'),
    };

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
@endphp

@include('filament.components.info-grid', [
    'groups' => [
        [
            'title' => $isAr ? 'قنوات التواصل' : 'Contact Channels',
            'icon' => 'heroicon-m-phone',
            'rows' => [
                [
                    'icon' => 'heroicon-o-envelope',
                    'label' => $isAr ? 'البريد الإلكتروني' : 'Email',
                    'type' => 'link',
                    'value' => $record->email,
                    'url' => filled($record->email) ? 'mailto:' . $record->email : null,
                    'ltr' => true,
                ],
                [
                    'icon' => 'heroicon-o-phone',
                    'label' => $isAr ? 'رقم الجوال' : 'Mobile',
                    'type' => 'link',
                    'value' => $mobileDisplay,
                    'url' => $mobileDisplay ? 'tel:' . preg_replace('/\s+/', '', $mobileDisplay) : null,
                    'ltr' => true,
                ],
                [
                    'icon' => 'heroicon-o-chat-bubble-left-right',
                    'label' => $isAr ? 'رقم الواتساب' : 'WhatsApp',
                    'type' => 'link',
                    'variant' => 'whatsapp',
                    'value' => $whatsappDisplay,
                    'url' => filled($whatsappDigits) ? "https://wa.me/{$whatsappDigits}" : null,
                    'external' => true,
                    'ltr' => true,
                ],
                [
                    'icon' => 'heroicon-o-calendar-days',
                    'label' => $isAr ? 'تاريخ التسجيل' : 'Registered At',
                    'value' => $record->created_at?->format('Y-m-d H:i'),
                    'ltr' => true,
                ],
            ],
        ],
        [
            'title' => $isAr ? 'الموقع والحالة الرسمية' : 'Location & Verification',
            'icon' => 'heroicon-m-map-pin',
            'rows' => [
                [
                    'icon' => 'heroicon-o-map-pin',
                    'label' => $isAr ? 'المدينة' : 'City',
                    'value' => $record->city?->name,
                ],
                [
                    'icon' => 'heroicon-o-map',
                    'label' => $isAr ? 'المنطقة' : 'Area / Location',
                    'value' => $record->location?->name,
                ],
                [
                    'icon' => 'heroicon-o-home',
                    'label' => $isAr ? 'العنوان التفصيلي' : 'Address',
                    'value' => $record->address,
                ],
                [
                    'icon' => 'heroicon-o-shield-check',
                    'label' => $isAr ? 'الهوية والحالة' : 'Identity & Status',
                    'type' => 'pills',
                    'pills' => [
                        ['label' => $identityLabel, 'color' => 'info'],
                        ['label' => $approvalLabel, 'color' => $approvalColor],
                        [
                            'label' => $record->is_active ? ($isAr ? 'مفعلة' : 'Active') : ($isAr ? 'غير مفعلة' : 'Inactive'),
                            'color' => $record->is_active ? 'success' : 'gray',
                        ],
                    ],
                ],
            ],
        ],
    ],
])
