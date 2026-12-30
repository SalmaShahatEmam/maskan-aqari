<x-filament-panels::page>
    @php
        $isAr = app()->getLocale() === 'ar';
    @endphp
    <x-filament::section>
        <div class="flex flex-col items-center justify-center px-4 py-14 text-center">
            <span class="mb-4 inline-flex h-16 w-16 items-center justify-center rounded-2xl border border-primary-200 bg-primary-50 text-primary-600 dark:border-primary-300/25 dark:bg-primary-500/15 dark:text-primary-300">
                <x-filament::icon icon="heroicon-o-sparkles" class="h-8 w-8" />
            </span>

            <span class="maskan-pill maskan-pill-info mb-3">
                {{ $isAr ? 'قريباً' : 'Coming Soon' }}
            </span>

            <h2 class="text-xl font-bold text-gray-950 dark:text-white">
                {{ $this->getTitle() }}
            </h2>

            <p class="mt-2 max-w-md text-sm leading-relaxed text-gray-500 dark:text-gray-400">
                {{ $isAr
                    ? 'هذا القسم جاهز من ناحية التصميم وسيتم ربطه ببيانات الباقات والاشتراكات فور اعتماد الجداول الخاصة به.'
                    : 'This section is designed and ready to be connected as soon as the packages and subscriptions backend schema is finalized.' }}
            </p>

            <a
                href="{{ \App\Filament\Pages\HomeDashboard::getUrl() }}"
                class="mt-6 inline-flex min-h-[42px] items-center gap-2 rounded-xl px-5 py-2.5 text-sm font-semibold text-white no-underline transition"
                style="background-color: var(--maskan-primary);"
            >
                <x-filament::icon icon="heroicon-m-home" class="h-4 w-4" />
                <span>{{ $isAr ? 'العودة للرئيسية' : 'Back to Dashboard' }}</span>
            </a>
        </div>
    </x-filament::section>
</x-filament-panels::page>
