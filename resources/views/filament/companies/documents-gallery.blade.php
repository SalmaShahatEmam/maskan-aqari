@php
    /** @var \App\Models\Company $record */
    $record = $getRecord();
    $isAr = app()->getLocale() === 'ar';
    $identityType = $record->identity_type instanceof \App\Enum\IdentityTypeEnum
        ? $record->identity_type->value
        : $record->identity_type;
@endphp

@include('filament.components.documents-gallery', [
    'record' => $record,
    'documents' => [
        ['collection' => 'logo', 'label' => $isAr ? 'شعار الشركة' : 'Company Logo', 'show' => true],
        ['collection' => 'commercial_register', 'label' => $isAr ? 'السجل التجاري' : 'Commercial Register', 'show' => true],
        ['collection' => 'tax_card', 'label' => $isAr ? 'البطاقة الضريبية' : 'Tax Card', 'show' => true],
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
        [
            'collection' => 'identity_proof',
            'label' => $isAr ? 'إثبات الهوية' : 'Identity Proof',
            'show' => filled($record->getFirstMedia('identity_proof')),
        ],
    ],
])
