@php
    /** @var \App\Models\Property $record */
    $record = $getRecord();
    $isAr = app()->getLocale() === 'ar';
    $cover = $record->getFirstMedia('cover');
    $gallery = $record->getMedia('gallery');
@endphp

<div class="flex flex-col gap-4">
    @if (! $cover && $gallery->isEmpty())
        <div class="flex flex-col items-center justify-center rounded-xl border border-dashed border-gray-300 py-10 text-center dark:border-white/15">
            <x-filament::icon icon="heroicon-o-photo" class="mb-2 h-10 w-10 text-gray-400" />
            <p class="text-sm font-semibold text-gray-600 dark:text-gray-300">
                {{ $isAr ? 'لا توجد صور مرفقة لهذا العقار بعد' : 'No images uploaded for this property yet' }}
            </p>
        </div>
    @else
        <div class="maskan-doc-grid">
            @if ($cover)
                <div class="maskan-doc-card">
                    <div class="maskan-doc-head">
                        <span class="maskan-doc-label">{{ $isAr ? 'صورة الغلاف' : 'Cover Image' }}</span>
                        <span class="maskan-pill maskan-pill-primary" style="font-size: 0.68rem; padding: 0.12rem 0.5rem;">
                            {{ $isAr ? 'رئيسية' : 'Cover' }}
                        </span>
                    </div>
                    <div class="maskan-doc-preview">
                        <a href="{{ $cover->getUrl() }}" target="_blank" rel="noopener noreferrer" class="block h-full w-full">
                            <img src="{{ $cover->getUrl() }}" alt="{{ $record->title }}" class="maskan-doc-img" loading="lazy" />
                        </a>
                    </div>
                </div>
            @endif

            @foreach ($gallery as $index => $media)
                <div class="maskan-doc-card">
                    <div class="maskan-doc-head">
                        <span class="maskan-doc-label">{{ ($isAr ? 'صورة ' : 'Image ') . ($index + 1) }}</span>
                    </div>
                    <div class="maskan-doc-preview">
                        <a href="{{ $media->getUrl() }}" target="_blank" rel="noopener noreferrer" class="block h-full w-full">
                            <img src="{{ $media->getUrl() }}" alt="{{ $record->title }}" class="maskan-doc-img" loading="lazy" />
                        </a>
                    </div>
                </div>
            @endforeach
        </div>
    @endif
</div>
