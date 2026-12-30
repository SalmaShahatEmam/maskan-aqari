@php
    $isAr = app()->getLocale() === 'ar';
    $name = $name ?? '';
    $id = $id ?? null;
    $avatarUrl = $avatarUrl ?? null;
    $initials = $initials ?? 'MK';
    $badges = $badges ?? [];
    $meta = $meta ?? [];
    $kpis = $kpis ?? [];
@endphp

<div class="flex flex-col gap-5">
    <div class="maskan-profile-head">
        <div class="maskan-profile-identity">
            @if ($avatarUrl)
                <a
                    href="{{ $avatarUrl }}"
                    target="_blank"
                    rel="noopener noreferrer"
                    class="shrink-0"
                    title="{{ $isAr ? 'فتح الصورة بالحجم الكامل' : 'Open image full size' }}"
                >
                    <img src="{{ $avatarUrl }}" alt="{{ $name }}" class="maskan-profile-avatar" />
                </a>
            @else
                <div class="maskan-profile-monogram" aria-hidden="true">
                    {{ $initials }}
                </div>
            @endif

            <div class="flex min-w-0 flex-col gap-1.5">
                <div class="flex flex-wrap items-center gap-2">
                    <h2 class="maskan-profile-title">{{ $name ?: '—' }}</h2>

                    @foreach ($badges as $badge)
                        @if (filled($badge['label'] ?? null))
                            <span class="maskan-pill maskan-pill-{{ $badge['color'] ?? 'gray' }}">
                                {{ $badge['label'] }}
                            </span>
                        @endif
                    @endforeach
                </div>

                @if ($id || count($meta) > 0)
                    <div class="maskan-profile-meta">
                        @if ($id)
                            <span class="maskan-num">#{{ $id }}</span>
                        @endif
                        @foreach ($meta as $item)
                            @if (filled($item))
                                <span aria-hidden="true">·</span>
                                <span>{{ $item }}</span>
                            @endif
                        @endforeach
                    </div>
                @endif
            </div>
        </div>
    </div>

    @if (count($kpis) > 0)
        <div class="maskan-kpi-grid">
            @foreach ($kpis as $kpi)
                <div class="maskan-kpi-card">
                    <div class="maskan-kpi-label">{{ $kpi['label'] }}</div>
                    <div class="maskan-kpi-value {{ isset($kpi['tone']) ? 'maskan-kpi-' . $kpi['tone'] : '' }}">
                        {{ $kpi['value'] }}
                    </div>
                </div>
            @endforeach
        </div>
    @endif
</div>
