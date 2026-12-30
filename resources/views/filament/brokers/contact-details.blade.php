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

    $approvalClass = match ($record->approval_status) {
        \App\Enum\ProviderApprovalStatusEnum::ACCEPTED => 'maskan-pill-success',
        \App\Enum\ProviderApprovalStatusEnum::REVIEW => 'maskan-pill-warning',
        \App\Enum\ProviderApprovalStatusEnum::REJECTED => 'maskan-pill-danger',
        default => 'maskan-pill-gray',
    };

    $approvalLabel = match ($record->approval_status) {
        \App\Enum\ProviderApprovalStatusEnum::ACCEPTED => $isAr ? 'مقبول' : 'Accepted',
        \App\Enum\ProviderApprovalStatusEnum::REVIEW => $isAr ? 'قيد المراجعة' : 'Under Review',
        \App\Enum\ProviderApprovalStatusEnum::REJECTED => $isAr ? 'مرفوض' : 'Rejected',
        default => (string) ($record->approval_status ?: '—'),
    };

    $registeredAt = $record->created_at?->format('Y-m-d  H:i');
@endphp

<div class="maskan-info-grid">
    {{-- Contact Channels --}}
    <div class="maskan-info-group">
        <div class="maskan-info-group-head">
            <x-filament::icon icon="heroicon-m-phone" class="h-4 w-4" />
            <span>{{ $isAr ? 'قنوات التواصل' : 'Contact Channels' }}</span>
        </div>

        <div class="maskan-info-row">
            <span class="maskan-info-label">
                <x-filament::icon icon="heroicon-o-envelope" class="h-4 w-4" />
                {{ $isAr ? 'البريد الإلكتروني' : 'Email' }}
            </span>
            <span class="maskan-info-value" title="{{ $record->email }}">
                @if (filled($record->email))
                    <a href="mailto:{{ $record->email }}" class="maskan-link maskan-ltr-val">{{ $record->email }}</a>
                @else
                    <span class="maskan-info-empty">{{ $isAr ? 'غير مسجل' : 'Not provided' }}</span>
                @endif
            </span>
        </div>

        <div class="maskan-info-row">
            <span class="maskan-info-label">
                <x-filament::icon icon="heroicon-o-phone" class="h-4 w-4" />
                {{ $isAr ? 'رقم الجوال' : 'Mobile' }}
            </span>
            <span class="maskan-info-value">
                @if ($mobileDisplay)
                    <a href="tel:{{ preg_replace('/\s+/', '', $mobileDisplay) }}" class="maskan-link maskan-ltr-val">{{ $mobileDisplay }}</a>
                @else
                    <span class="maskan-info-empty">{{ $isAr ? 'غير مسجل' : 'Not provided' }}</span>
                @endif
            </span>
        </div>

        <div class="maskan-info-row">
            <span class="maskan-info-label">
                <x-filament::icon icon="heroicon-o-chat-bubble-left-right" class="h-4 w-4" />
                {{ $isAr ? 'رقم الواتساب' : 'WhatsApp' }}
            </span>
            <span class="maskan-info-value">
                @if ($whatsappDisplay && $whatsappUrl)
                    <a href="{{ $whatsappUrl }}" target="_blank" rel="noopener noreferrer" class="maskan-link-wa maskan-ltr-val">{{ $whatsappDisplay }} ↗</a>
                @elseif ($whatsappDisplay)
                    <span class="maskan-ltr-val">{{ $whatsappDisplay }}</span>
                @else
                    <span class="maskan-info-empty">{{ $isAr ? 'غير مسجل' : 'Not provided' }}</span>
                @endif
            </span>
        </div>

        <div class="maskan-info-row">
            <span class="maskan-info-label">
                <x-filament::icon icon="heroicon-o-calendar-days" class="h-4 w-4" />
                {{ $isAr ? 'تاريخ التسجيل' : 'Registered At' }}
            </span>
            <span class="maskan-info-value">
                @if ($registeredAt)
                    <span class="maskan-ltr-val">{{ $registeredAt }}</span>
                @else
                    <span class="maskan-info-empty">—</span>
                @endif
            </span>
        </div>
    </div>

    {{-- Identity & Verification --}}
    <div class="maskan-info-group">
        <div class="maskan-info-group-head">
            <x-filament::icon icon="heroicon-m-identification" class="h-4 w-4" />
            <span>{{ $isAr ? 'الهوية والحالة' : 'Identity & Verification' }}</span>
        </div>

        <div class="maskan-info-row">
            <span class="maskan-info-label">
                <x-filament::icon icon="heroicon-o-tag" class="h-4 w-4" />
                {{ $isAr ? 'الاسم المعروض' : 'Display Name' }}
            </span>
            <span class="maskan-info-value" title="{{ $record->display_name }}">
                {{ $record->display_name ?: '—' }}
            </span>
        </div>

        <div class="maskan-info-row">
            <span class="maskan-info-label">
                <x-filament::icon icon="heroicon-o-sparkles" class="h-4 w-4" />
                {{ $isAr ? 'الهوية الظاهرة' : 'Public Identity' }}
            </span>
            <span class="maskan-info-value">
                <span class="maskan-pill maskan-pill-info">{{ $publicIdentityLabel }}</span>
            </span>
        </div>

        <div class="maskan-info-row">
            <span class="maskan-info-label">
                <x-filament::icon icon="heroicon-o-identification" class="h-4 w-4" />
                {{ $isAr ? 'نوع إثبات الهوية' : 'Identity Type' }}
            </span>
            <span class="maskan-info-value">
                <span class="maskan-pill maskan-pill-primary">{{ $identityLabel }}</span>
            </span>
        </div>

        <div class="maskan-info-row">
            <span class="maskan-info-label">
                <x-filament::icon icon="heroicon-o-shield-check" class="h-4 w-4" />
                {{ $isAr ? 'الحالة والتفعيل' : 'Status & Activation' }}
            </span>
            <span class="maskan-info-value" style="display: inline-flex; align-items: center; gap: 0.4rem;">
                <span class="maskan-pill {{ $approvalClass }}">{{ $approvalLabel }}</span>
                <span class="maskan-pill {{ $record->is_active ? 'maskan-pill-success' : 'maskan-pill-gray' }}">
                    {{ $record->is_active ? ($isAr ? 'مفعل' : 'Active') : ($isAr ? 'غير مفعل' : 'Inactive') }}
                </span>
            </span>
        </div>
    </div>
</div>
