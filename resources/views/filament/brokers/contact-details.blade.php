@php
    /** @var \App\Models\Broker $record */
    $record = $getRecord();
    $isAr = app()->getLocale() === 'ar';

    $mobileDisplay = filled($record->mobile)
        ? trim(($record->country_code ? $record->country_code . ' ' : '') . $record->mobile)
        : null;

    $whatsappDisplay = filled($record->whatsapp)
        ? trim(($record->whatsapp_country_code ? $record->whatsapp_country_code . ' ' : '') . $record->whatsapp)
        : null;

    $whatsappDigits = filled($record->whatsapp)
        ? preg_replace('/\D+/', '', ($record->whatsapp_country_code ?? '') . $record->whatsapp)
        : null;
    $whatsappUrl = filled($whatsappDigits) ? "https://wa.me/{$whatsappDigits}" : null;

    $identityValue = $record->identity_type instanceof \App\Enum\IdentityTypeEnum
        ? $record->identity_type->value
        : (string) $record->identity_type;
    $identityLabel = match ($identityValue) {
        \App\Enum\IdentityTypeEnum::NATIONAL_ID->value => $isAr ? 'بطاقة رقم قومي' : 'National ID',
        \App\Enum\IdentityTypeEnum::PASSPORT->value => $isAr ? 'جواز سفر' : 'Passport',
        default => $identityValue ?: ($isAr ? 'غير محدد' : 'Not specified'),
    };

    $publicIdentityValue = $record->public_identity_type instanceof \App\Enum\PublicIdentityTypeEnum
        ? $record->public_identity_type->value
        : (string) $record->public_identity_type;
    $publicIdentityLabel = match ($publicIdentityValue) {
        \App\Enum\PublicIdentityTypeEnum::REAL->value => $isAr ? 'الاسم الحقيقي' : 'Real Name',
        \App\Enum\PublicIdentityTypeEnum::BRAND->value => $isAr ? 'علامة تجارية' : 'Brand',
        default => $publicIdentityValue ?: '—',
    };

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

    $registeredAt = $record->created_at?->format('Y-m-d • H:i');
@endphp

<div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(230px, 1fr)); gap: 0.85rem;">
    {{-- Email --}}
    <div class="rounded-xl border border-slate-200/80 bg-slate-50/60 p-3.5 dark:border-white/10 dark:bg-white/5" style="display: flex; align-items: flex-start; gap: 0.75rem;">
        <span style="width: 36px; height: 36px; border-radius: 10px; background: #EFF4FF; color: #2563EB; display: inline-flex; align-items: center; justify-content: center; flex-shrink: 0;">
            <x-filament::icon icon="heroicon-o-envelope" class="h-4.5 w-4.5" style="width: 18px; height: 18px;" />
        </span>
        <div style="min-width: 0; flex: 1;">
            <div class="text-xs font-medium text-slate-500 dark:text-slate-400">
                {{ $isAr ? 'البريد الإلكتروني' : 'Email' }}
            </div>
            @if (filled($record->email))
                <a href="mailto:{{ $record->email }}" class="mt-0.5 block truncate text-sm font-semibold text-slate-900 hover:text-primary-600 dark:text-white dark:hover:text-primary-300" style="unicode-bidi: isolate;" title="{{ $record->email }}">
                    {{ $record->email }}
                </a>
            @else
                <div class="mt-0.5 text-sm text-slate-400 dark:text-slate-500">—</div>
            @endif
        </div>
    </div>

    {{-- Mobile --}}
    <div class="rounded-xl border border-slate-200/80 bg-slate-50/60 p-3.5 dark:border-white/10 dark:bg-white/5" style="display: flex; align-items: flex-start; gap: 0.75rem;">
        <span style="width: 36px; height: 36px; border-radius: 10px; background: #EFF4FF; color: #2563EB; display: inline-flex; align-items: center; justify-content: center; flex-shrink: 0;">
            <x-filament::icon icon="heroicon-o-phone" style="width: 18px; height: 18px;" />
        </span>
        <div style="min-width: 0; flex: 1;">
            <div class="text-xs font-medium text-slate-500 dark:text-slate-400">
                {{ $isAr ? 'رقم الجوال' : 'Mobile' }}
            </div>
            @if ($mobileDisplay)
                <a href="tel:{{ preg_replace('/\s+/', '', $mobileDisplay) }}" class="mt-0.5 inline-block text-sm font-semibold text-slate-900 hover:text-primary-600 dark:text-white dark:hover:text-primary-300" style="direction: ltr; unicode-bidi: isolate; font-variant-numeric: tabular-nums;">
                    {{ $mobileDisplay }}
                </a>
            @else
                <div class="mt-0.5 text-sm text-slate-400 dark:text-slate-500">—</div>
            @endif
        </div>
    </div>

    {{-- WhatsApp --}}
    <div class="rounded-xl border border-slate-200/80 bg-slate-50/60 p-3.5 dark:border-white/10 dark:bg-white/5" style="display: flex; align-items: flex-start; gap: 0.75rem;">
        <span style="width: 36px; height: 36px; border-radius: 10px; background: #ECFDF5; color: #059669; display: inline-flex; align-items: center; justify-content: center; flex-shrink: 0;">
            <x-filament::icon icon="heroicon-o-chat-bubble-left-right" style="width: 18px; height: 18px;" />
        </span>
        <div style="min-width: 0; flex: 1;">
            <div class="text-xs font-medium text-slate-500 dark:text-slate-400">
                {{ $isAr ? 'رقم الواتساب' : 'WhatsApp' }}
            </div>
            @if ($whatsappDisplay && $whatsappUrl)
                <a href="{{ $whatsappUrl }}" target="_blank" rel="noopener noreferrer" class="mt-0.5 inline-block text-sm font-semibold hover:underline" style="color: #059669; direction: ltr; unicode-bidi: isolate; font-variant-numeric: tabular-nums;">
                    {{ $whatsappDisplay }}
                </a>
            @else
                <div class="mt-0.5 text-sm text-slate-400 dark:text-slate-500">—</div>
            @endif
        </div>
    </div>

    {{-- Display Name --}}
    <div class="rounded-xl border border-slate-200/80 bg-slate-50/60 p-3.5 dark:border-white/10 dark:bg-white/5" style="display: flex; align-items: flex-start; gap: 0.75rem;">
        <span style="width: 36px; height: 36px; border-radius: 10px; background: #EFF4FF; color: #38569F; display: inline-flex; align-items: center; justify-content: center; flex-shrink: 0;">
            <x-filament::icon icon="heroicon-o-tag" style="width: 18px; height: 18px;" />
        </span>
        <div style="min-width: 0; flex: 1;">
            <div class="text-xs font-medium text-slate-500 dark:text-slate-400">
                {{ $isAr ? 'الاسم المعروض' : 'Display Name' }}
            </div>
            <div class="mt-0.5 truncate text-sm font-semibold text-slate-900 dark:text-white" title="{{ $record->display_name }}">
                {{ $record->display_name ?: '—' }}
            </div>
        </div>
    </div>

    {{-- Public Identity --}}
    <div class="rounded-xl border border-slate-200/80 bg-slate-50/60 p-3.5 dark:border-white/10 dark:bg-white/5" style="display: flex; align-items: flex-start; gap: 0.75rem;">
        <span style="width: 36px; height: 36px; border-radius: 10px; background: #EFF4FF; color: #38569F; display: inline-flex; align-items: center; justify-content: center; flex-shrink: 0;">
            <x-filament::icon icon="heroicon-o-sparkles" style="width: 18px; height: 18px;" />
        </span>
        <div style="min-width: 0; flex: 1;">
            <div class="text-xs font-medium text-slate-500 dark:text-slate-400">
                {{ $isAr ? 'الهوية الظاهرة' : 'Public Identity' }}
            </div>
            <div class="mt-1">
                <span style="display: inline-flex; align-items: center; padding: 0.15rem 0.6rem; border-radius: 9999px; font-size: 0.75rem; font-weight: 600; background: #EFF4FF; color: #38569F; border: 1px solid #D5E4F8;">
                    {{ $publicIdentityLabel }}
                </span>
            </div>
        </div>
    </div>

    {{-- Identity Type --}}
    <div class="rounded-xl border border-slate-200/80 bg-slate-50/60 p-3.5 dark:border-white/10 dark:bg-white/5" style="display: flex; align-items: flex-start; gap: 0.75rem;">
        <span style="width: 36px; height: 36px; border-radius: 10px; background: #EFF6FF; color: #004AC6; display: inline-flex; align-items: center; justify-content: center; flex-shrink: 0;">
            <x-filament::icon icon="heroicon-o-identification" style="width: 18px; height: 18px;" />
        </span>
        <div style="min-width: 0; flex: 1;">
            <div class="text-xs font-medium text-slate-500 dark:text-slate-400">
                {{ $isAr ? 'نوع إثبات الهوية' : 'Identity Type' }}
            </div>
            <div class="mt-1">
                <span style="display: inline-flex; align-items: center; padding: 0.15rem 0.6rem; border-radius: 9999px; font-size: 0.75rem; font-weight: 600; background: #EFF6FF; color: #004AC6; border: 1px solid #B4C5FF;">
                    {{ $identityLabel }}
                </span>
            </div>
        </div>
    </div>

    {{-- Approval Status --}}
    <div class="rounded-xl border border-slate-200/80 bg-slate-50/60 p-3.5 dark:border-white/10 dark:bg-white/5" style="display: flex; align-items: flex-start; gap: 0.75rem;">
        <span style="width: 36px; height: 36px; border-radius: 10px; background: {{ $approvalConfig['bg'] }}; color: {{ $approvalConfig['text'] }}; display: inline-flex; align-items: center; justify-content: center; flex-shrink: 0;">
            <x-filament::icon icon="heroicon-o-shield-check" style="width: 18px; height: 18px;" />
        </span>
        <div style="min-width: 0; flex: 1;">
            <div class="text-xs font-medium text-slate-500 dark:text-slate-400">
                {{ $isAr ? 'حالة الموافقة' : 'Approval Status' }}
            </div>
            <div class="mt-1">
                <span style="display: inline-flex; align-items: center; padding: 0.15rem 0.6rem; border-radius: 9999px; font-size: 0.75rem; font-weight: 600; background: {{ $approvalConfig['bg'] }}; color: {{ $approvalConfig['text'] }}; border: 1px solid {{ $approvalConfig['border'] }};">
                    {{ $approvalConfig['label'] }}
                </span>
            </div>
        </div>
    </div>

    {{-- Active State --}}
    <div class="rounded-xl border border-slate-200/80 bg-slate-50/60 p-3.5 dark:border-white/10 dark:bg-white/5" style="display: flex; align-items: flex-start; gap: 0.75rem;">
        <span style="width: 36px; height: 36px; border-radius: 10px; background: {{ $record->is_active ? '#DCFCE7' : '#F1F5F9' }}; color: {{ $record->is_active ? '#166534' : '#64748B' }}; display: inline-flex; align-items: center; justify-content: center; flex-shrink: 0;">
            <x-filament::icon icon="{{ $record->is_active ? 'heroicon-o-check-circle' : 'heroicon-o-x-circle' }}" style="width: 18px; height: 18px;" />
        </span>
        <div style="min-width: 0; flex: 1;">
            <div class="text-xs font-medium text-slate-500 dark:text-slate-400">
                {{ $isAr ? 'حالة التفعيل' : 'Activation' }}
            </div>
            <div class="mt-1">
                <span style="display: inline-flex; align-items: center; padding: 0.15rem 0.6rem; border-radius: 9999px; font-size: 0.75rem; font-weight: 600; background: {{ $record->is_active ? '#DCFCE7' : '#F1F5F9' }}; color: {{ $record->is_active ? '#166534' : '#64748B' }}; border: 1px solid {{ $record->is_active ? '#BBF7D0' : '#E2E8F0' }};">
                    {{ $record->is_active ? ($isAr ? 'مفعل' : 'Active') : ($isAr ? 'غير مفعل' : 'Inactive') }}
                </span>
            </div>
        </div>
    </div>

    {{-- Registered At --}}
    <div class="rounded-xl border border-slate-200/80 bg-slate-50/60 p-3.5 dark:border-white/10 dark:bg-white/5" style="display: flex; align-items: flex-start; gap: 0.75rem;">
        <span style="width: 36px; height: 36px; border-radius: 10px; background: #EFF4FF; color: #516070; display: inline-flex; align-items: center; justify-content: center; flex-shrink: 0;">
            <x-filament::icon icon="heroicon-o-calendar-days" style="width: 18px; height: 18px;" />
        </span>
        <div style="min-width: 0; flex: 1;">
            <div class="text-xs font-medium text-slate-500 dark:text-slate-400">
                {{ $isAr ? 'تاريخ التسجيل' : 'Registered At' }}
            </div>
            <div class="mt-0.5 text-sm font-semibold text-slate-900 dark:text-white" style="direction: ltr; unicode-bidi: isolate; font-variant-numeric: tabular-nums; display: inline-block;">
                {{ $registeredAt ?: '—' }}
            </div>
        </div>
    </div>
</div>
