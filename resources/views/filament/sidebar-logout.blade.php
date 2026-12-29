<div class="maskan-sidebar-logout p-3">
    <form method="POST" action="{{ filament()->getLogoutUrl() }}">
        @csrf
        <button
            type="submit"
            class="maskan-logout-btn flex w-full items-center gap-x-3 rounded-lg px-3 py-2 text-sm font-medium transition"
        >
            <x-filament::icon
                icon="heroicon-o-arrow-left-on-rectangle"
                class="h-5 w-5 shrink-0"
            />
            <span>{{ __('filament-panels::layout.actions.logout.label') }}</span>
        </button>
    </form>
</div>
