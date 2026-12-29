@php
    $currentLocale = app()->getLocale();
    $targetLocale = $currentLocale === 'ar' ? 'en' : 'ar';
    $label = $currentLocale === 'ar' ? 'English' : 'العربية';
@endphp

<div class="flex items-center me-2">
    <a
        href="{{ route('filament.admin.locale', ['locale' => $targetLocale]) }}"
        class="maskan-lang-btn inline-flex items-center gap-x-1.5 rounded-lg px-2.5 py-1.5 text-xs font-medium transition"
    >
        <x-filament::icon
            icon="heroicon-o-language"
            class="h-4 w-4 text-primary-600 dark:text-primary-300"
        />
        <span>{{ $label }}</span>
    </a>
</div>
