@php
    /** @var \App\Models\Company $record */
    $record = $getRecord();
    $isAr = app()->getLocale() === 'ar';
    $identityType = $record->identity_type instanceof \App\Enum\IdentityTypeEnum
        ? $record->identity_type->value
        : $record->identity_type;

    $documents = [
        [
            'collection' => 'logo',
            'label' => $isAr ? 'شعار الشركة' : 'Company Logo',
            'show' => true,
        ],
        [
            'collection' => 'commercial_register',
            'label' => $isAr ? 'السجل التجاري' : 'Commercial Register',
            'show' => true,
        ],
        [
            'collection' => 'tax_card',
            'label' => $isAr ? 'البطاقة الضريبية' : 'Tax Card',
            'show' => true,
        ],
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
    ];

    $visibleDocuments = array_values(array_filter($documents, fn (array $doc): bool => $doc['show']));
@endphp

<div style="display: grid; grid-template-columns: repeat(auto-fill, minmax(220px, 1fr)); gap: 1rem;">
    @foreach ($visibleDocuments as $doc)
        @php
            $media = $record->getFirstMedia($doc['collection']);
            $url = $media?->getUrl();
            $mime = (string) ($media?->mime_type ?? '');
            $isImage = $media && str_starts_with($mime, 'image/');
            $isPdf = $media && str_contains(strtolower($mime), 'pdf');
        @endphp

        <div class="rounded-xl border border-gray-200 bg-white dark:border-white/10 dark:bg-gray-900" style="overflow: hidden; display: flex; flex-direction: column;">
            <div class="border-b border-gray-100 dark:border-white/10" style="padding: 0.65rem 0.85rem; display: flex; align-items: center; justify-content: space-between; gap: 0.5rem;">
                <span class="text-xs font-semibold text-gray-800 dark:text-gray-200">
                    {{ $doc['label'] }}
                </span>

                @if ($media)
                    <span style="font-size: 0.68rem; font-weight: 600; padding: 0.1rem 0.45rem; border-radius: 9999px; background: #dcfce7; color: #166534;">
                        {{ $isAr ? 'مرفق' : 'Uploaded' }}
                    </span>
                @else
                    <span style="font-size: 0.68rem; font-weight: 600; padding: 0.1rem 0.45rem; border-radius: 9999px; background: #f3f4f6; color: #6b7280;">
                        {{ $isAr ? 'غير مرفق' : 'Missing' }}
                    </span>
                @endif
            </div>

            <div class="bg-gray-50 dark:bg-white/5" style="height: 155px; display: flex; align-items: center; justify-content: center; padding: 0.5rem;">
                @if ($media && $isImage)
                    <a href="{{ $url }}" target="_blank" rel="noopener noreferrer" style="display: block; width: 100%; height: 100%;">
                        <img
                            src="{{ $url }}"
                            alt="{{ $doc['label'] }}"
                            style="width: 100%; height: 100%; object-fit: cover; border-radius: 8px;"
                        />
                    </a>
                @elseif ($media && $isPdf)
                    <a href="{{ $url }}" target="_blank" rel="noopener noreferrer" style="display: flex; flex-direction: column; align-items: center; justify-content: center; gap: 0.45rem; text-decoration: none; color: #dc2626;">
                        <x-filament::icon icon="heroicon-o-document-text" class="h-12 w-12" />
                        <span class="text-xs font-semibold text-gray-700 dark:text-gray-300">PDF Document</span>
                    </a>
                @elseif ($media)
                    <a href="{{ $url }}" target="_blank" rel="noopener noreferrer" style="display: flex; flex-direction: column; align-items: center; justify-content: center; gap: 0.45rem; text-decoration: none; color: #2563eb;">
                        <x-filament::icon icon="heroicon-o-paper-clip" class="h-10 w-10" />
                        <span class="text-xs font-semibold text-gray-700 dark:text-gray-300">{{ $media->file_name }}</span>
                    </a>
                @else
                    <div class="text-gray-400 dark:text-gray-500" style="display: flex; flex-direction: column; align-items: center; gap: 0.35rem;">
                        <x-filament::icon icon="heroicon-o-photo" class="h-8 w-8" />
                        <span class="text-xs">{{ $isAr ? 'لا يوجد ملف مرفق' : 'No file uploaded' }}</span>
                    </div>
                @endif
            </div>

            @if ($media)
                <div class="border-t border-gray-100 dark:border-white/10" style="padding: 0.55rem 0.85rem; display: flex; align-items: center; justify-content: space-between; gap: 0.5rem;">
                    <span class="text-xs text-gray-500 dark:text-gray-400" style="overflow: hidden; text-overflow: ellipsis; white-space: nowrap; max-width: 120px;" title="{{ $media->file_name }}">
                        {{ $media->file_name }}
                    </span>
                    <a
                        href="{{ $url }}"
                        target="_blank"
                        rel="noopener noreferrer"
                        class="text-xs font-semibold text-primary-600 hover:underline dark:text-primary-400"
                        style="flex-shrink: 0;"
                    >
                        {{ $isAr ? 'عرض ↗' : 'Open ↗' }}
                    </a>
                </div>
            @endif
        </div>
    @endforeach
</div>
