@php
    $isAr = app()->getLocale() === 'ar';
@endphp

<div
    class="maskan-brand inline-flex items-center gap-2.5 select-none"
    title="MASKAN"
>
    <span
        class="maskan-brand-mark inline-flex h-9 w-9 shrink-0 items-center justify-center rounded-xl text-white"
        style="background: linear-gradient(135deg, #2563EB 0%, #004AC6 55%, #003EA8 100%); box-shadow: 0 2px 8px rgba(0, 62, 168, 0.28);"
        aria-hidden="true"
    >
        <svg viewBox="0 0 24 24" fill="none" class="h-5 w-5" xmlns="http://www.w3.org/2000/svg">
            <path d="M3.5 11.25L12 4L20.5 11.25" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" />
            <path d="M6.25 10.25V19.25H17.75V10.25" stroke="currentColor" stroke-width="1.85" stroke-linecap="round" stroke-linejoin="round" />
            <path d="M10 19.25V14.25C10 13.7 10.45 13.25 11 13.25H13C13.55 13.25 14 13.7 14 14.25V19.25" stroke="currentColor" stroke-width="1.85" stroke-linecap="round" stroke-linejoin="round" />
        </svg>
    </span>

    <span
        x-show="$store.sidebar ? $store.sidebar.isOpen : true"
        class="flex flex-col leading-none whitespace-nowrap"
    >
        <span class="maskan-brand-title text-base font-bold">
            MASKAN
        </span>
        <span class="maskan-brand-sub mt-0.5 text-[10px] font-semibold">
            {{ $isAr ? 'إدارة العقارات' : 'Real Estate' }}
        </span>
    </span>
</div>
