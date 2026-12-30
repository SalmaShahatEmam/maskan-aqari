@php
    $isAr = app()->getLocale() === 'ar';
@endphp

<div class="maskan-phone-frame">
    <div class="flex h-44 items-center justify-center bg-primary-50 p-4 dark:bg-gray-800/60">
        @if (filled($imageUrl ?? null))
            <img src="{{ $imageUrl }}" alt="Preview" class="h-full w-full rounded-xl object-cover" />
        @else
            <div class="flex flex-col items-center gap-2 text-primary-600 dark:text-primary-300">
                <x-filament::icon icon="heroicon-o-photo" class="h-10 w-10" />
                <span class="text-[11px] font-medium text-gray-500 dark:text-gray-400">
                    {{ $isAr ? 'معاينة الصورة' : 'Image preview' }}
                </span>
            </div>
        @endif
    </div>

    <div class="flex flex-col items-center gap-2 px-4 py-5 text-center">
        <div class="text-sm font-bold leading-snug text-gray-950 dark:text-white">
            {{ filled($title ?? null) ? $title : ($isAr ? 'عنوان شاشة الترحيب' : 'Onboarding Title') }}
        </div>
        <div class="text-xs leading-relaxed text-gray-600 dark:text-gray-300">
            {{ filled($description ?? null) ? str((string) $description)->limit(110)->toString() : ($isAr ? 'سيظهر وصف الشاشة هنا كما يراه المستخدم في التطبيق.' : 'The screen description appears here as users see it.') }}
        </div>

        <div class="mt-3 flex w-full items-center justify-between pt-2">
            <div class="maskan-phone-dots" aria-hidden="true">
                <span class="maskan-phone-dot maskan-phone-dot-active"></span>
                <span class="maskan-phone-dot"></span>
                <span class="maskan-phone-dot"></span>
            </div>
            <span
                class="inline-flex h-8 items-center rounded-lg px-3 text-[11px] font-semibold text-white"
                style="background-color: var(--maskan-primary);"
            >
                {{ $isAr ? 'التالي' : 'Next' }}
            </span>
        </div>
    </div>
</div>
