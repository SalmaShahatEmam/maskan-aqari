<x-filament-panels::page>
    <x-filament::section>
        <div class="flex flex-col items-center justify-center py-12 text-center">
            <x-filament::icon
                icon="heroicon-o-clock"
                class="mb-4 h-12 w-12 text-gray-400 dark:text-gray-500"
            />
            <h2 class="text-lg font-semibold text-gray-900 dark:text-white">
                {{ $this->getTitle() }}
            </h2>
            <p class="mt-2 max-w-md text-sm text-gray-500 dark:text-gray-400">
                {{ __('filament.placeholder') }}
            </p>
        </div>
    </x-filament::section>
</x-filament-panels::page>
