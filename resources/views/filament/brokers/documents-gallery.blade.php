@php
    /** @var \App\Models\Broker $record */
    $record = $getRecord();
    $isAr = app()->getLocale() === 'ar';
    $identityType = $record->identity_type instanceof \App\Enum\IdentityTypeEnum
        ? $record->identity_type->value
        : $record->identity_type;
@endphp

@include('filament.components.documents-gallery', [
    'record' => $record,
    'documents' => [
        ['collection' => 'public_logo', 'label' => $isAr ? 'الشعار العام' : 'Public Logo', 'show' => true],
        [
            'collection' => 'identity_front',
            'label' => $isAr ? 'بطاقة الهوية (أمام)' : 'National ID (Front)',
            'show' => $identityType === \App\Enum\IdentityTypeEnum::NATIONAL_ID->value || filled($record->getFirstMedia('identity_front')),
        ],
        [
            'collection' => 'identity_back',
            'label' => $isAr ? 'بطاقة الهوية (خلف)' : 'National ID (Back)',
            'show' => $identityType === \App\Enum\IdentityTypeEnum::NATIONAL_ID->value || filled($record->getFirstMedia('identity_back')),
        ],
        [
            'collection' => 'passport',
            'label' => $isAr ? 'جواز السفر' : 'Passport',
            'show' => $identityType === \App\Enum\IdentityTypeEnum::PASSPORT->value || filled($record->getFirstMedia('passport')),
        ],
    ],
])
