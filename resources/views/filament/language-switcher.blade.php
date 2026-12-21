@php
    $currentLocale = app()->getLocale();
    $targetLocale = $currentLocale === 'ar' ? 'en' : 'ar';
    $label = $currentLocale === 'ar' ? 'English' : 'العربية';
@endphp

<div class="flex items-center me-2">
    <a
        href="{{ route('filament.admin.locale', ['locale' => $targetLocale]) }}"
        class="inline-flex items-center gap-x-1.5 rounded-lg border border-gray-200 bg-white px-2.5 py-1.5 text-xs font-medium text-gray-700 shadow-sm transition hover:bg-gray-50 dark:border-white/10 dark:bg-gray-900 dark:text-gray-200 dark:hover:bg-white/5"
    >
        <x-filament::icon
            icon="heroicon-o-language"
            class="h-4 w-4 text-gray-500 dark:text-gray-400"
        />
        <span>{{ $label }}</span>
    </a>
</div>
