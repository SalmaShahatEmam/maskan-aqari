<div class="border-t border-slate-200/80 dark:border-slate-800/80 p-3">
    <form method="POST" action="{{ filament()->getLogoutUrl() }}">
        @csrf
        <button
            type="submit"
            class="flex w-full items-center gap-x-3 rounded-lg px-3 py-2 text-sm font-medium text-rose-600 transition hover:bg-rose-50 dark:text-rose-400 dark:hover:bg-rose-500/10"
        >
            <x-filament::icon
                icon="heroicon-o-arrow-left-on-rectangle"
                class="h-5 w-5 shrink-0"
            />
            <span>{{ __('filament-panels::layout.actions.logout.label') }}</span>
        </button>
    </form>
</div>
