@php
    $isAr = app()->getLocale() === 'ar';
    $groups = $groups ?? [];
@endphp

<div class="maskan-info-grid">
    @foreach ($groups as $group)
        <div class="maskan-info-group">
            <div class="maskan-info-group-head">
                @if (! empty($group['icon']))
                    <x-filament::icon :icon="$group['icon']" class="h-4 w-4 shrink-0" />
                @endif
                <span>{{ $group['title'] }}</span>
            </div>

            @foreach ($group['rows'] as $row)
                <div class="maskan-info-row">
                    <span class="maskan-info-label">
                        @if (! empty($row['icon']))
                            <x-filament::icon :icon="$row['icon']" class="h-4 w-4 shrink-0" />
                        @endif
                        {{ $row['label'] }}
                    </span>

                    <span class="maskan-info-value">
                        @if (($row['type'] ?? 'text') === 'pills')
                            <span class="inline-flex flex-wrap items-center justify-end gap-1.5">
                                @foreach (($row['pills'] ?? []) as $pill)
                                    <span class="maskan-pill maskan-pill-{{ $pill['color'] ?? 'gray' }}">
                                        {{ $pill['label'] }}
                                    </span>
                                @endforeach
                            </span>
                        @elseif (($row['type'] ?? 'text') === 'link' && filled($row['value'] ?? null))
                            <a
                                href="{{ $row['url'] }}"
                                @if (! empty($row['external'])) target="_blank" rel="noopener noreferrer" @endif
                                class="{{ ($row['variant'] ?? 'primary') === 'whatsapp' ? 'maskan-link-wa' : 'maskan-link' }}"
                            >
                                <span class="{{ ! empty($row['ltr']) ? 'maskan-ltr-val' : '' }}">{{ $row['value'] }}</span>
                                @if (! empty($row['external']))
                                    <x-filament::icon icon="heroicon-m-arrow-top-right-on-square" class="h-3.5 w-3.5 shrink-0 rtl:-scale-x-100" />
                                @endif
                            </a>
                        @elseif (filled($row['value'] ?? null))
                            <span class="{{ ! empty($row['ltr']) ? 'maskan-ltr-val' : '' }}" title="{{ $row['value'] }}">{{ $row['value'] }}</span>
                        @else
                            <span class="maskan-info-empty">{{ $row['empty'] ?? ($isAr ? 'غير مسجل' : 'Not provided') }}</span>
                        @endif
                    </span>
                </div>
            @endforeach
        </div>
    @endforeach
</div>
