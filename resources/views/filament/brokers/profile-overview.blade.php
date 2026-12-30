@php
    /** @var \App\Models\Broker $record */
    $record = $getRecord();
    $isAr = app()->getLocale() === 'ar';

    $totalProperties = $record->properties()->count();
    $activeProperties = $record->properties()->where('is_active', true)->count();
    $publishedProperties = $record->properties()
        ->where('status', \App\Enum\PropertyStatusEnum::PUBLISHED->value)
        ->count();
    $featuredProperties = $record->properties()->where('is_featured', true)->count();

    $approvalConfig = match ($record->approval_status) {
        \App\Enum\ProviderApprovalStatusEnum::ACCEPTED => [
            'label' => $isAr ? 'مقبول' : 'Accepted',
            'bg' => '#DCFCE7',
            'text' => '#166534',
            'border' => '#BBF7D0',
        ],
        \App\Enum\ProviderApprovalStatusEnum::REVIEW => [
            'label' => $isAr ? 'قيد المراجعة' : 'Under Review',
            'bg' => '#FEF3C7',
            'text' => '#92400E',
            'border' => '#FDE68A',
        ],
        \App\Enum\ProviderApprovalStatusEnum::REJECTED => [
            'label' => $isAr ? 'مرفوض' : 'Rejected',
            'bg' => '#FEE2E2',
            'text' => '#BA1A1A',
            'border' => '#FECACA',
        ],
        default => [
            'label' => (string) ($record->approval_status ?: '—'),
            'bg' => '#F8FAFC',
            'text' => '#434655',
            'border' => '#E2E8F0',
        ],
    };

    $publicIdentityValue = $record->public_identity_type instanceof \App\Enum\PublicIdentityTypeEnum
        ? $record->public_identity_type->value
        : (string) $record->public_identity_type;

    $publicIdentityLabel = match ($publicIdentityValue) {
        \App\Enum\PublicIdentityTypeEnum::REAL->value => $isAr ? 'الاسم الحقيقي' : 'Real Name',
        \App\Enum\PublicIdentityTypeEnum::BRAND->value => $isAr ? 'علامة تجارية' : 'Brand',
        default => null,
    };

    $initials = mb_strtoupper(mb_substr(trim((string) $record->name), 0, 2));
@endphp

<div style="display: flex; flex-direction: column; gap: 1.25rem;">
    {{-- Header Identity Row --}}
    <div style="display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 1rem;">
        <div style="display: flex; align-items: center; gap: 1rem; min-width: 0;">
            @if ($record->public_logo_url)
                <a href="{{ $record->public_logo_url }}" target="_blank" rel="noopener noreferrer" title="{{ $isAr ? 'فتح الشعار بالحجم الكامل' : 'Open logo full size' }}">
                    <img
                        src="{{ $record->public_logo_url }}"
                        alt="{{ $record->name }}"
                        style="width: 72px; height: 72px; border-radius: 16px; object-fit: cover; border: 1px solid #D5E4F8; background: #FFFFFF; flex-shrink: 0;"
                    />
                </a>
            @else
                <div style="width: 72px; height: 72px; border-radius: 16px; display: flex; align-items: center; justify-content: center; background: linear-gradient(135deg, #2563EB, #003EA8); color: #FFFFFF; font-size: 1.35rem; font-weight: 700; flex-shrink: 0; letter-spacing: 0.04em; box-shadow: 0 2px 10px rgba(37, 99, 235, 0.28);">
                    {{ $initials ?: 'BR' }}
                </div>
            @endif

            <div style="display: flex; flex-direction: column; gap: 0.35rem; min-width: 0;">
                <div style="display: flex; flex-wrap: wrap; align-items: center; gap: 0.5rem;">
                    <h2 class="text-xl font-bold text-gray-950 dark:text-white" style="margin: 0;">
                        {{ $record->name }}
                    </h2>

                    <span style="display: inline-flex; align-items: center; padding: 0.15rem 0.65rem; border-radius: 9999px; font-size: 0.75rem; font-weight: 600; background: {{ $approvalConfig['bg'] }}; color: {{ $approvalConfig['text'] }}; border: 1px solid {{ $approvalConfig['border'] }};">
                        {{ $approvalConfig['label'] }}
                    </span>

                    <span style="display: inline-flex; align-items: center; padding: 0.15rem 0.65rem; border-radius: 9999px; font-size: 0.75rem; font-weight: 600; background: {{ $record->is_active ? '#EFF6FF' : '#F8FAFC' }}; color: {{ $record->is_active ? '#004AC6' : '#64748B' }}; border: 1px solid {{ $record->is_active ? '#B4C5FF' : '#E2E8F0' }};">
                        {{ $record->is_active ? ($isAr ? 'حساب مفعل' : 'Active Account') : ($isAr ? 'حساب غير مفعل' : 'Inactive Account') }}
                    </span>

                    @if ($publicIdentityLabel)
                        <span style="display: inline-flex; align-items: center; padding: 0.15rem 0.65rem; border-radius: 9999px; font-size: 0.75rem; font-weight: 600; background: #EFF4FF; color: #38569F; border: 1px solid #D5E4F8;">
                            {{ $publicIdentityLabel }}
                        </span>
                    @endif
                </div>

                <div class="text-sm text-gray-500 dark:text-gray-400" style="display: flex; flex-wrap: wrap; align-items: center; gap: 0.75rem;">
                    <span>#{{ $record->id }}</span>
                    @if (filled($record->display_name) && $record->display_name !== $record->name)
                        <span>•</span>
                        <span>{{ $isAr ? 'الاسم المعروض:' : 'Display Name:' }} {{ $record->display_name }}</span>
                    @endif
                    @if ($record->created_at)
                        <span>•</span>
                        <span>{{ $isAr ? 'تاريخ التسجيل:' : 'Registered:' }} {{ $record->created_at->format('Y-m-d') }}</span>
                    @endif
                </div>
            </div>
        </div>
    </div>

    {{-- KPI Summary Strip --}}
    <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(170px, 1fr)); gap: 0.85rem;">
        <div class="rounded-xl border border-gray-200 bg-gray-50/70 p-4 dark:border-white/10 dark:bg-white/5">
            <div class="text-xs font-medium text-gray-500 dark:text-gray-400">
                {{ $isAr ? 'إجمالي العقارات' : 'Total Properties' }}
            </div>
            <div class="mt-1 text-2xl font-bold text-gray-950 dark:text-white">
                {{ $totalProperties }}
            </div>
        </div>

        <div class="rounded-xl border border-gray-200 bg-gray-50/70 p-4 dark:border-white/10 dark:bg-white/5">
            <div class="text-xs font-medium text-gray-500 dark:text-gray-400">
                {{ $isAr ? 'العقارات المتاحة' : 'Active Properties' }}
            </div>
            <div class="mt-1 text-2xl font-bold" style="color: #10B981;">
                {{ $activeProperties }}
            </div>
        </div>

        <div class="rounded-xl border border-gray-200 bg-gray-50/70 p-4 dark:border-white/10 dark:bg-white/5">
            <div class="text-xs font-medium text-gray-500 dark:text-gray-400">
                {{ $isAr ? 'العقارات المنشورة' : 'Published Properties' }}
            </div>
            <div class="mt-1 text-2xl font-bold" style="color: #2563EB;">
                {{ $publishedProperties }}
            </div>
        </div>

        <div class="rounded-xl border border-gray-200 bg-gray-50/70 p-4 dark:border-white/10 dark:bg-white/5">
            <div class="text-xs font-medium text-gray-500 dark:text-gray-400">
                {{ $isAr ? 'العقارات المميزة' : 'Featured Properties' }}
            </div>
            <div class="mt-1 text-2xl font-bold" style="color: #F59E0B;">
                {{ $featuredProperties }}
            </div>
        </div>
    </div>
</div>
