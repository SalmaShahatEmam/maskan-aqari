@php
    $currentLocale = app()->getLocale();
    $targetLocale = $currentLocale === 'ar' ? 'en' : 'ar';
    $label = $currentLocale === 'ar' ? 'English' : 'العربية';
@endphp

<div class="flex items-center me-2">
    <a
        href="{{ route('filament.admin.locale', ['locale' => $targetLocale]) }}"
        class="inline-flex items-center gap-x-1.5 rounded-lg border border-slate-200 bg-white px-2.5 py-1.5 text-xs font-medium text-slate-700 transition hover:border-teal-600/40 hover:bg-slate-50 dark:border-slate-700/80 dark:bg-slate-800/80 dark:text-slate-200 dark:hover:border-teal-400/40 dark:hover:bg-slate-800"
    >
        <x-filament::icon
            icon="heroicon-o-language"
            class="h-4 w-4 text-teal-700 dark:text-teal-400"
        />
        <span>{{ $label }}</span>
    </a>
</div>
