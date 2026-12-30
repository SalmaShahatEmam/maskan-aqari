@php
    /** @var \App\Models\User $record */
    $record = $getRecord();
    $isAr = app()->getLocale() === 'ar';

    $mobileDisplay = filled($record->mobile)
        ? trim(($record->country_code ? $record->country_code . ' ' : '') . $record->mobile)
        : null;

    $rolePills = $record->roles->map(function ($role) {
        $slug = (string) ($role->slug ?: $role->name);
        $key = 'filament.users.roles.' . $slug;
        $label = __($key);

        return [
            'label' => $label === $key ? ($role->name ?: $slug) : $label,
            'color' => 'info',
        ];
    })->all();
@endphp

@include('filament.components.info-grid', [
    'groups' => [
        [
            'title' => $isAr ? 'معلومات الاتصال' : 'Contact Information',
            'icon' => 'heroicon-m-envelope',
            'rows' => [
                [
                    'icon' => 'heroicon-o-envelope',
                    'label' => __('filament.users.fields.email'),
                    'type' => 'link',
                    'value' => $record->email,
                    'url' => filled($record->email) ? 'mailto:' . $record->email : null,
                    'ltr' => true,
                ],
                [
                    'icon' => 'heroicon-o-phone',
                    'label' => __('filament.users.fields.mobile'),
                    'type' => 'link',
                    'value' => $mobileDisplay,
                    'url' => $mobileDisplay ? 'tel:' . preg_replace('/\s+/', '', $mobileDisplay) : null,
                    'ltr' => true,
                ],
                [
                    'icon' => 'heroicon-o-globe-alt',
                    'label' => __('filament.users.fields.country_code') . ' / ISO',
                    'value' => collect([$record->country_code, $record->iso_code])->filter()->implode(' · ') ?: null,
                    'ltr' => true,
                ],
                [
                    'icon' => 'heroicon-o-calendar-days',
                    'label' => __('filament.users.fields.created_at'),
                    'value' => $record->created_at?->format('Y-m-d H:i'),
                    'ltr' => true,
                ],
            ],
        ],
        [
            'title' => $isAr ? 'الصلاحيات والأدوار' : 'Access & Roles',
            'icon' => 'heroicon-m-shield-check',
            'rows' => [
                [
                    'icon' => 'heroicon-o-user-circle',
                    'label' => __('filament.users.fields.type'),
                    'value' => __('filament.users.types.' . $record->type),
                ],
                [
                    'icon' => 'heroicon-o-shield-check',
                    'label' => __('filament.users.fields.status'),
                    'type' => 'pills',
                    'pills' => [
                        [
                            'label' => __('filament.users.statuses.' . $record->status),
                            'color' => match ($record->status) {
                                \App\Enum\UserStatusEnum::ACTIVE => 'success',
                                \App\Enum\UserStatusEnum::PENDING => 'warning',
                                \App\Enum\UserStatusEnum::SUSPENDED, \App\Enum\UserStatusEnum::REJECTED => 'danger',
                                default => 'gray',
                            },
                        ],
                        [
                            'label' => $record->is_active ? ($isAr ? 'مفعل' : 'Active') : ($isAr ? 'غير مفعل' : 'Inactive'),
                            'color' => $record->is_active ? 'primary' : 'gray',
                        ],
                    ],
                ],
                [
                    'icon' => 'heroicon-o-key',
                    'label' => __('filament.users.fields.roles'),
                    'type' => count($rolePills) > 0 ? 'pills' : 'text',
                    'pills' => $rolePills,
                    'value' => count($rolePills) === 0 ? null : '—',
                ],
                [
                    'icon' => 'heroicon-o-check-badge',
                    'label' => $isAr ? 'توثيق البريد' : 'Email Verified',
                    'value' => $record->email_verified_at?->format('Y-m-d H:i'),
                    'empty' => $isAr ? 'غير موثق' : 'Not verified',
                    'ltr' => true,
                ],
            ],
        ],
    ],
])
