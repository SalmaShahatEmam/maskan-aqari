@php
    $currentLocale = app()->getLocale();
    $targetLocale = $currentLocale === 'ar' ? 'en' : 'ar';
    $labelFull = $currentLocale === 'ar' ? 'English' : 'العربية';
    $labelShort = $currentLocale === 'ar' ? 'EN' : 'ع';
@endphp

<div class="flex items-center me-2">
    <a
        href="{{ route('filament.admin.locale', ['locale' => $targetLocale]) }}"
        class="maskan-lang-btn inline-flex items-center gap-x-1.5 rounded-lg px-2.5 py-1.5 text-xs font-semibold"
        title="{{ $labelFull }}"
        aria-label="{{ $currentLocale === 'ar' ? 'Switch language to English' : 'تبديل اللغة إلى العربية' }}"
    >
        <x-filament::icon
            icon="heroicon-o-language"
            class="h-4 w-4 shrink-0 text-primary-600 dark:text-primary-300"
        />
        <span class="maskan-lang-full">{{ $labelFull }}</span>
        <span class="maskan-lang-short">{{ $labelShort }}</span>
    </a>
</div>
