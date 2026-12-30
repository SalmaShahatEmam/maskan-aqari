@php
    $isAr = app()->getLocale() === 'ar';
    $dateLabel = now()->locale($isAr ? 'ar' : 'en')->translatedFormat('l، j F Y');
    if (! $isAr) {
        $dateLabel = now()->format('l, F j, Y');
    }
@endphp

<x-filament-widgets::widget>
    <div class="maskan-welcome">
        <div class="maskan-welcome-inner">
            <div class="min-w-0">
                <h2 class="maskan-welcome-title">
                    {{ $isAr ? "أهلاً بك، {$userName}" : "Welcome back, {$userName}" }}
                </h2>
                <p class="maskan-welcome-sub">
                    <span>{{ $dateLabel }}</span>
                    @if ($totalPending > 0)
                        <span aria-hidden="true"> · </span>
                        <span>
                            {{ $isAr
                                ? "يوجد {$totalPending} طلب حساب بانتظار المراجعة"
                                : "{$totalPending} account approvals waiting for review" }}
                        </span>
                    @else
                        <span aria-hidden="true"> · </span>
                        <span>
                            {{ $isAr
                                ? 'جميع طلبات الحسابات تمت مراجعتها'
                                : 'All provider accounts are up to date' }}
                        </span>
                    @endif
                </p>
            </div>

            <div class="maskan-welcome-actions">
                <a
                    href="{{ \App\Filament\Resources\PropertyResource::getUrl('create') }}"
                    class="maskan-welcome-btn maskan-welcome-btn-primary"
                >
                    <x-filament::icon icon="heroicon-m-plus" class="h-4 w-4 shrink-0" />
                    <span>{{ $isAr ? 'إضافة عقار' : 'Add Property' }}</span>
                </a>

                <a
                    href="{{ \App\Filament\Resources\CompanyResource::getUrl('index', ['activeTab' => 'review']) }}"
                    class="maskan-welcome-btn maskan-welcome-btn-ghost"
                >
                    <x-filament::icon icon="heroicon-m-building-office-2" class="h-4 w-4 shrink-0" />
                    <span>{{ $isAr ? 'مراجعة الشركات' : 'Review Companies' }}</span>
                    @if ($pendingCompanies > 0)
                        <span class="maskan-welcome-badge">{{ $pendingCompanies }}</span>
                    @endif
                </a>

                <a
                    href="{{ \App\Filament\Resources\BrokerResource::getUrl('index', ['activeTab' => 'review']) }}"
                    class="maskan-welcome-btn maskan-welcome-btn-ghost"
                >
                    <x-filament::icon icon="heroicon-m-briefcase" class="h-4 w-4 shrink-0" />
                    <span>{{ $isAr ? 'مراجعة الوسطاء' : 'Review Brokers' }}</span>
                    @if ($pendingBrokers > 0)
                        <span class="maskan-welcome-badge">{{ $pendingBrokers }}</span>
                    @endif
                </a>
            </div>
        </div>
    </div>
</x-filament-widgets::widget>
