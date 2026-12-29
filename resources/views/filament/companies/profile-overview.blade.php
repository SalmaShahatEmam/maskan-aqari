@php
    /** @var \App\Models\Company $record */
    $record = $getRecord();
    $isAr = app()->getLocale() === 'ar';

    $totalProperties = $record->publishedProperties()->count();
    $availableProperties = $record->publishedProperties()->where('is_active', true)->count();
    $employeesCount = $record->companyEmployees()->count();
    $plansCount = $record->commissionPlans()->count();

    $approvalConfig = match ($record->approval_status) {
        \App\Enum\ProviderApprovalStatusEnum::ACCEPTED => [
            'label' => $isAr ? 'مقبولة' : 'Accepted',
            'bg' => '#dcfce7',
            'text' => '#166534',
            'border' => '#bbf7d0',
        ],
        \App\Enum\ProviderApprovalStatusEnum::REVIEW => [
            'label' => $isAr ? 'قيد المراجعة' : 'Under Review',
            'bg' => '#fef3c7',
            'text' => '#92400e',
            'border' => '#fde68a',
        ],
        \App\Enum\ProviderApprovalStatusEnum::REJECTED => [
            'label' => $isAr ? 'مرفوضة' : 'Rejected',
            'bg' => '#fee2e2',
            'text' => '#991b1b',
            'border' => '#fecaca',
        ],
        default => [
            'label' => (string) ($record->approval_status ?: '—'),
            'bg' => '#f3f4f6',
            'text' => '#374151',
            'border' => '#e5e7eb',
        ],
    };

    $initials = mb_strtoupper(mb_substr(trim((string) $record->name), 0, 2));
@endphp

<div style="display: flex; flex-direction: column; gap: 1.25rem;">
    {{-- Header Identity Row --}}
    <div style="display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 1rem;">
        <div style="display: flex; align-items: center; gap: 1rem; min-width: 0;">
            @if ($record->logo_url)
                <a href="{{ $record->logo_url }}" target="_blank" rel="noopener noreferrer" title="{{ $isAr ? 'فتح الشعار بالحجم الكامل' : 'Open logo full size' }}">
                    <img
                        src="{{ $record->logo_url }}"
                        alt="{{ $record->name }}"
                        style="width: 72px; height: 72px; border-radius: 16px; object-fit: cover; border: 1px solid rgba(148, 163, 184, 0.35); background: #fff; flex-shrink: 0;"
                    />
                </a>
            @else
                <div style="width: 72px; height: 72px; border-radius: 16px; display: flex; align-items: center; justify-content: center; background: linear-gradient(135deg, #2563EB, #003EA8); color: #ffffff; font-size: 1.35rem; font-weight: 700; flex-shrink: 0; letter-spacing: 0.04em; box-shadow: 0 2px 10px rgba(37, 99, 235, 0.28);">
                    {{ $initials ?: 'CO' }}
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
                </div>

                <div class="text-sm text-gray-500 dark:text-gray-400" style="display: flex; flex-wrap: wrap; align-items: center; gap: 0.75rem;">
                    <span>#{{ $record->id }}</span>
                    @if ($record->city?->name || $record->location?->name)
                        <span>•</span>
                        <span>{{ collect([$record->city?->name, $record->location?->name])->filter()->implode(' - ') }}</span>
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
                {{ $availableProperties }}
            </div>
        </div>

        <div class="rounded-xl border border-gray-200 bg-gray-50/70 p-4 dark:border-white/10 dark:bg-white/5">
            <div class="text-xs font-medium text-gray-500 dark:text-gray-400">
                {{ $isAr ? 'الموظفون' : 'Employees' }}
            </div>
            <div class="mt-1 text-2xl font-bold" style="color: #2563EB;">
                {{ $employeesCount }}
            </div>
        </div>

        <div class="rounded-xl border border-gray-200 bg-gray-50/70 p-4 dark:border-white/10 dark:bg-white/5">
            <div class="text-xs font-medium text-gray-500 dark:text-gray-400">
                {{ $isAr ? 'خطط العمولات' : 'Commission Plans' }}
            </div>
            <div class="mt-1 text-2xl font-bold" style="color: #004AC6;">
                {{ $plansCount }}
            </div>
        </div>
    </div>
</div>
