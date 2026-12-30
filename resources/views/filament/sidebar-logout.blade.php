@php
    $logoutLabel = __('filament-panels::layout.actions.logout.label');
@endphp

<div class="maskan-sidebar-logout p-3">
    <form method="POST" action="{{ filament()->getLogoutUrl() }}">
        @csrf
        <button
            type="submit"
            class="maskan-logout-btn flex w-full items-center gap-x-3 rounded-lg px-3 py-2 text-sm font-semibold"
            x-bind:class="($store.sidebar && ! $store.sidebar.isOpen) ? 'justify-center px-2' : ''"
            x-bind:title="($store.sidebar && ! $store.sidebar.isOpen) ? @js($logoutLabel) : ''"
            aria-label="{{ $logoutLabel }}"
        >
            <x-filament::icon
                icon="heroicon-o-arrow-left-on-rectangle"
                class="h-5 w-5 shrink-0 rtl:rotate-180"
            />
            <span
                x-show="$store.sidebar ? $store.sidebar.isOpen : true"
                class="truncate"
            >
                {{ $logoutLabel }}
            </span>
        </button>
    </form>
</div>
