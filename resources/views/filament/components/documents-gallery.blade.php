@php
    $isAr = app()->getLocale() === 'ar';
    $documents = $documents ?? [];
    $visibleDocuments = array_values(array_filter(
        $documents,
        fn (array $doc): bool => (bool) ($doc['show'] ?? true),
    ));
@endphp

<div class="maskan-doc-grid">
    @foreach ($visibleDocuments as $doc)
        @php
            $media = $record->getFirstMedia($doc['collection']);
            $url = $media?->getUrl();
            $mime = (string) ($media?->mime_type ?? '');
            $isImage = $media && str_starts_with($mime, 'image/');
            $isPdf = $media && str_contains(strtolower($mime), 'pdf');
        @endphp

        <div class="maskan-doc-card">
            <div class="maskan-doc-head">
                <span class="maskan-doc-label">{{ $doc['label'] }}</span>

                @if ($media)
                    <span class="maskan-pill maskan-pill-success" style="font-size: 0.68rem; padding: 0.12rem 0.5rem;">
                        {{ $isAr ? 'مرفق' : 'Uploaded' }}
                    </span>
                @else
                    <span class="maskan-pill maskan-pill-gray" style="font-size: 0.68rem; padding: 0.12rem 0.5rem;">
                        {{ $isAr ? 'غير مرفق' : 'Missing' }}
                    </span>
                @endif
            </div>

            <div class="maskan-doc-preview">
                @if ($media && $isImage)
                    <a href="{{ $url }}" target="_blank" rel="noopener noreferrer" class="block h-full w-full">
                        <img src="{{ $url }}" alt="{{ $doc['label'] }}" class="maskan-doc-img" loading="lazy" />
                    </a>
                @elseif ($media && $isPdf)
                    <a
                        href="{{ $url }}"
                        target="_blank"
                        rel="noopener noreferrer"
                        class="flex flex-col items-center justify-center gap-1.5 no-underline"
                        style="color: var(--maskan-error);"
                    >
                        <x-filament::icon icon="heroicon-o-document-text" class="h-11 w-11" />
                        <span class="text-xs font-semibold text-gray-700 dark:text-gray-300">PDF</span>
                    </a>
                @elseif ($media)
                    <a
                        href="{{ $url }}"
                        target="_blank"
                        rel="noopener noreferrer"
                        class="flex flex-col items-center justify-center gap-1.5 no-underline"
                        style="color: var(--maskan-primary);"
                    >
                        <x-filament::icon icon="heroicon-o-paper-clip" class="h-10 w-10" />
                        <span class="max-w-[160px] truncate text-xs font-semibold text-gray-700 dark:text-gray-300">{{ $media->file_name }}</span>
                    </a>
                @else
                    <div class="flex flex-col items-center gap-1.5 text-gray-400 dark:text-gray-500">
                        <x-filament::icon icon="heroicon-o-photo" class="h-8 w-8" />
                        <span class="text-xs">{{ $isAr ? 'لا يوجد ملف مرفق' : 'No file uploaded' }}</span>
                    </div>
                @endif
            </div>

            @if ($media)
                <div class="maskan-doc-foot">
                    <span class="maskan-doc-filename" title="{{ $media->file_name }}">
                        {{ $media->file_name }}
                    </span>
                    <a
                        href="{{ $url }}"
                        target="_blank"
                        rel="noopener noreferrer"
                        class="maskan-link inline-flex shrink-0 items-center gap-1 text-xs font-semibold"
                    >
                        <span>{{ $isAr ? 'عرض' : 'Open' }}</span>
                        <x-filament::icon icon="heroicon-m-arrow-top-right-on-square" class="h-3.5 w-3.5 rtl:-scale-x-100" />
                    </a>
                </div>
            @endif
        </div>
    @endforeach
</div>
