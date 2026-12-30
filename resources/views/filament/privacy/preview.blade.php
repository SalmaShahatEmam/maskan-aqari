@php
    $isAr = app()->getLocale() === 'ar';
    $locale = $isAr ? 'ar' : 'en';
@endphp

<div class="flex flex-col gap-4 py-2">
    @forelse ($sections as $section)
        <div class="maskan-info-group">
            <div class="maskan-info-group-head">
                <x-filament::icon icon="heroicon-m-shield-check" class="h-4 w-4 shrink-0" />
                <span>{{ $section->getTranslation('title', $locale, false) }}</span>
            </div>
            <div class="whitespace-pre-line p-4 text-sm leading-relaxed text-gray-700 dark:text-gray-300">
                {{ $section->getTranslation('content', $locale, false) }}
            </div>
        </div>
    @empty
        <p class="py-6 text-center text-sm" style="color: var(--maskan-text-muted);">
            {{ $isAr ? 'لا توجد بنود مفعلة حالياً.' : 'No active sections yet.' }}
        </p>
    @endforelse
</div>
