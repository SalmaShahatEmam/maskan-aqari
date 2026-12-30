@php
    /** @var \App\Models\Broker $record */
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
        default => $identityValue ?: ($isAr ? 'غير محدد' : 'Not specified'),
    };

    $publicIdentityValue = $record->public_identity_type instanceof \App\Enum\PublicIdentityTypeEnum
        ? $record->public_identity_type->value
        : (string) $record->public_identity_type;

    $publicIdentityLabel = match ($publicIdentityValue) {
        \App\Enum\PublicIdentityTypeEnum::REAL->value => $isAr ? 'الاسم الحقيقي' : 'Real Name',
        \App\Enum\PublicIdentityTypeEnum::BRAND->value => $isAr ? 'علامة تجارية' : 'Brand',
        default => $publicIdentityValue ?: '—',
    };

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
            'title' => $isAr ? 'الهوية والحالة' : 'Identity & Verification',
            'icon' => 'heroicon-m-identification',
            'rows' => [
                [
                    'icon' => 'heroicon-o-tag',
                    'label' => $isAr ? 'الاسم المعروض' : 'Display Name',
                    'value' => $record->display_name,
                    'empty' => '—',
                ],
                [
                    'icon' => 'heroicon-o-sparkles',
                    'label' => $isAr ? 'الهوية الظاهرة' : 'Public Identity',
                    'type' => 'pills',
                    'pills' => [
                        ['label' => $publicIdentityLabel, 'color' => 'info'],
                    ],
                ],
                [
                    'icon' => 'heroicon-o-identification',
                    'label' => $isAr ? 'نوع إثبات الهوية' : 'Identity Type',
                    'type' => 'pills',
                    'pills' => [
                        ['label' => $identityLabel, 'color' => 'primary'],
                    ],
                ],
                [
                    'icon' => 'heroicon-o-shield-check',
                    'label' => $isAr ? 'الحالة والتفعيل' : 'Status & Activation',
                    'type' => 'pills',
                    'pills' => [
                        ['label' => $approvalLabel, 'color' => $approvalColor],
                        [
                            'label' => $record->is_active ? ($isAr ? 'مفعل' : 'Active') : ($isAr ? 'غير مفعل' : 'Inactive'),
                            'color' => $record->is_active ? 'success' : 'gray',
                        ],
                    ],
                ],
            ],
        ],
    ],
])
