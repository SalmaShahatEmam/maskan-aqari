<x-filament-panels::page>
    <form wire:submit="save" class="flex flex-col gap-6">
        {{ $this->form }}

        <div class="flex items-center justify-end gap-3">
            <x-filament::button type="submit" icon="heroicon-o-check" size="lg">
                {{ app()->getLocale() === 'ar' ? 'حفظ الإعدادات' : 'Save Settings' }}
            </x-filament::button>
        </div>
    </form>
</x-filament-panels::page>
