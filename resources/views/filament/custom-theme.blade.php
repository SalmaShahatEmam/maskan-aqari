<style>
    /* ==========================================================================
       MASKAN Filament Theme — Official Realstat Figma Design Tokens
       ========================================================================== */

    :root {
        /* Brand Primary Blues */
        --maskan-primary: #2563EB;
        --maskan-primary-dark: #004AC6;
        --maskan-primary-deep: #003EA8;
        --maskan-primary-navy: #00174B;
        --maskan-primary-soft-border: #B4C5FF;

        /* Light Surfaces & Borders */
        --maskan-bg-light: #F8FAFC;
        --maskan-surface-ice: #EFF4FF;
        --maskan-surface-subtle: #EAF1FF;
        --maskan-card-white: #FFFFFF;
        --maskan-border-subtle: #D5E4F8;
        --maskan-border-light: #E2E8F0;

        /* Dark Hero / Surfaces */
        --maskan-scrim-dark: #0B1C30;
        --maskan-splash-dark: #172033;
        --maskan-scrim-slate: #213145;
        --maskan-glass-blue: #38569F;
        --maskan-border-dark: rgba(180, 197, 255, 0.14);

        /* Typography */
        --maskan-heading-dark: #0B1C30;
        --maskan-text-primary: #172033;
        --maskan-text-secondary: #516070;
        --maskan-text-muted: #64748B;
        --maskan-text-hint: #9CA3AF;

        /* Semantic */
        --maskan-error: #BA1A1A;
        --maskan-error-light: #FEE2E2;
    }

    html.dark {
        color-scheme: dark;
    }

    /* Brand Wordmark */
    .maskan-brand-title {
        color: var(--maskan-heading-dark);
    }

    .maskan-brand-sub {
        color: var(--maskan-primary);
    }

    .dark .maskan-brand-title {
        color: #FFFFFF;
    }

    .dark .maskan-brand-sub {
        color: var(--maskan-primary-soft-border);
    }

    /* Slim, non-intrusive scrollbars (eliminates harsh Windows scrollbar gap) */
    * {
        scrollbar-width: thin;
        scrollbar-color: rgba(100, 116, 139, 0.32) transparent;
    }

    .dark * {
        scrollbar-color: rgba(180, 197, 255, 0.22) transparent;
    }

    ::-webkit-scrollbar {
        width: 6px;
        height: 6px;
    }

    ::-webkit-scrollbar-track {
        background: transparent;
    }

    ::-webkit-scrollbar-thumb {
        background-color: rgba(100, 116, 139, 0.28);
        border-radius: 9999px;
    }

    ::-webkit-scrollbar-thumb:hover {
        background-color: rgba(37, 99, 235, 0.45);
    }

    .dark ::-webkit-scrollbar-thumb {
        background-color: rgba(180, 197, 255, 0.2);
    }

    .dark ::-webkit-scrollbar-thumb:hover {
        background-color: rgba(180, 197, 255, 0.4);
    }

    /* Light Mode surface hierarchy (bgLight + cardWhite + borderSubtle) */
    body.fi-body {
        background-color: var(--maskan-bg-light);
        color: var(--maskan-text-primary);
        -webkit-font-smoothing: antialiased;
    }

    .fi-header-heading {
        color: var(--maskan-heading-dark);
    }

    .fi-sidebar {
        background-color: var(--maskan-card-white);
        border-inline-end: 1px solid var(--maskan-border-light);
    }

    .fi-topbar > nav {
        background-color: rgba(255, 255, 255, 0.94);
        backdrop-filter: blur(10px);
        border-bottom: 1px solid var(--maskan-border-light);
        box-shadow: none;
    }

    .fi-ta-ctn,
    .fi-section,
    .fi-wi-stats-overview-stat {
        background-color: var(--maskan-card-white);
        border: 1px solid var(--maskan-border-subtle);
        box-shadow: 0 1px 2px rgba(11, 28, 48, 0.04);
    }

    .fi-ta-table thead tr {
        background-color: var(--maskan-bg-light);
    }

    /* Dark Mode elevated navy/slate surfaces (scrimDark -> splashDarkBg -> scrimSlate) */
    .dark body.fi-body,
    .dark .fi-body {
        background-color: var(--maskan-scrim-dark);
        color: #EFF6FF;
    }

    .dark .fi-header-heading {
        color: #FFFFFF;
    }

    .dark .fi-sidebar {
        background-color: var(--maskan-splash-dark);
        border-inline-end: 1px solid var(--maskan-border-dark);
    }

    .dark .fi-sidebar-header {
        background-color: var(--maskan-splash-dark);
        border-bottom: 1px solid var(--maskan-border-dark);
    }

    .dark .fi-topbar > nav {
        background-color: rgba(23, 32, 51, 0.94);
        backdrop-filter: blur(10px);
        border-bottom: 1px solid var(--maskan-border-dark);
        box-shadow: none;
    }

    .dark .fi-ta-ctn,
    .dark .fi-section,
    .dark .fi-wi-stats-overview-stat {
        background-color: var(--maskan-splash-dark);
        border: 1px solid var(--maskan-border-dark);
        box-shadow: none;
    }

    .dark .fi-ta-header-ctn,
    .dark .fi-ta-table thead tr {
        background-color: rgba(33, 49, 69, 0.72);
    }

    .dark .fi-ta-row:hover {
        background-color: rgba(33, 49, 69, 0.55);
    }

    .dark .fi-input-wrp {
        background-color: rgba(33, 49, 69, 0.75);
        border-color: rgba(180, 197, 255, 0.16);
    }

    .dark .fi-input::placeholder,
    .dark input::placeholder,
    .dark textarea::placeholder {
        color: var(--maskan-text-hint) !important;
        opacity: 1;
    }

    /* Sidebar navigation polish */
    .fi-sidebar-nav {
        padding-inline: 0.75rem;
        padding-top: 1rem;
        row-gap: 1.25rem;
    }

    .fi-sidebar-group-label {
        font-size: 0.72rem;
        font-weight: 700;
        letter-spacing: 0.02em;
        color: var(--maskan-text-secondary);
    }

    .dark .fi-sidebar-group-label {
        color: var(--maskan-primary-soft-border);
        opacity: 0.75;
    }

    .fi-sidebar-item-active > a {
        position: relative;
        background-color: var(--maskan-surface-ice);
        font-weight: 600;
    }

    .dark .fi-sidebar-item-active > a {
        background-color: rgba(37, 99, 235, 0.18);
    }

    .fi-sidebar-item-active > a::before {
        content: "";
        position: absolute;
        inset-inline-start: 0;
        top: 0.45rem;
        bottom: 0.45rem;
        width: 3px;
        border-radius: 9999px;
        background-color: var(--maskan-primary);
    }

    .dark .fi-sidebar-item-active > a::before {
        background-color: var(--maskan-primary-soft-border);
    }

    /* Refine topbar user avatar ring with brand blue */
    .fi-user-avatar {
        box-shadow: 0 0 0 2px rgba(37, 99, 235, 0.22);
    }

    .dark .fi-user-avatar {
        box-shadow: 0 0 0 2px rgba(180, 197, 255, 0.3);
    }

    /* Language switcher styling */
    .maskan-lang-btn {
        border: 1px solid var(--maskan-border-subtle);
        background-color: var(--maskan-card-white);
        color: var(--maskan-text-primary);
    }

    .maskan-lang-btn:hover {
        background-color: var(--maskan-surface-ice);
        border-color: var(--maskan-primary-soft-border);
    }

    .dark .maskan-lang-btn {
        border-color: var(--maskan-border-dark);
        background-color: var(--maskan-scrim-slate);
        color: #EFF6FF;
    }

    .dark .maskan-lang-btn:hover {
        background-color: rgba(56, 86, 159, 0.35);
        border-color: rgba(180, 197, 255, 0.35);
    }

    /* Sidebar logout footer */
    .maskan-sidebar-logout {
        border-top: 1px solid var(--maskan-border-light);
    }

    .dark .maskan-sidebar-logout {
        border-top-color: var(--maskan-border-dark);
    }

    .maskan-logout-btn {
        color: var(--maskan-error);
    }

    .maskan-logout-btn:hover {
        background-color: var(--maskan-error-light);
    }

    .dark .maskan-logout-btn {
        color: #FCA5A5;
    }

    .dark .maskan-logout-btn:hover {
        background-color: rgba(186, 26, 26, 0.22);
    }

    /* Hide noisy "0" badge on table filter trigger when no filters are active */
    [data-active-filters="0"] .fi-icon-btn-badge-ctn {
        display: none !important;
    }

    /* Tabular numerals for aligned numbers, IDs, counts, and phone numbers */
    .fi-ta-cell,
    .fi-badge,
    .fi-wi-stats-overview-stat-value {
        font-variant-numeric: tabular-nums;
    }

    /* Keep LTR phone numbers isolated in RTL without flipping entry/cell alignment */
    [dir="ltr"].maskan-phone,
    .maskan-phone [dir="ltr"] {
        unicode-bidi: isolate;
        direction: ltr;
        display: inline-block;
    }

    [dir="rtl"] .fi-in-text-item-label,
    [dir="rtl"] .fi-in-entry-wrp-label {
        text-align: start;
    }

    /* Subtle hover transition for table rows */
    .fi-ta-row {
        transition: background-color 140ms ease;
    }

    /* ==========================================================================
       MASKAN Structured Info Panels & Semantic Pills (Light & Dark Mode Safe)
       ========================================================================== */
    .maskan-info-grid {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 1.25rem;
    }

    @media (max-width: 900px) {
        .maskan-info-grid {
            grid-template-columns: 1fr;
        }
    }

    .maskan-info-group {
        border: 1px solid var(--maskan-border-subtle);
        border-radius: 14px;
        background-color: var(--maskan-bg-light);
        overflow: hidden;
    }

    .dark .maskan-info-group {
        border-color: var(--maskan-border-dark);
        background-color: rgba(11, 28, 48, 0.45);
    }

    .maskan-info-group-head {
        display: flex;
        align-items: center;
        gap: 0.5rem;
        padding: 0.75rem 1rem;
        font-size: 0.78rem;
        font-weight: 700;
        color: var(--maskan-text-secondary);
        border-bottom: 1px solid var(--maskan-border-light);
        background-color: rgba(239, 244, 255, 0.55);
    }

    .dark .maskan-info-group-head {
        color: var(--maskan-primary-soft-border);
        border-bottom-color: var(--maskan-border-dark);
        background-color: rgba(33, 49, 69, 0.65);
    }

    .maskan-info-row {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 1rem;
        padding: 0.85rem 1rem;
        border-bottom: 1px solid var(--maskan-border-light);
    }

    .maskan-info-row:last-child {
        border-bottom: 0;
    }

    .dark .maskan-info-row {
        border-bottom-color: rgba(180, 197, 255, 0.08);
    }

    .maskan-info-label {
        display: inline-flex;
        align-items: center;
        gap: 0.5rem;
        font-size: 0.82rem;
        font-weight: 500;
        color: var(--maskan-text-muted);
        flex-shrink: 0;
    }

    .dark .maskan-info-label {
        color: #94a3b8;
    }

    .maskan-info-value {
        font-size: 0.875rem;
        font-weight: 600;
        color: var(--maskan-text-primary);
        text-align: end;
        min-width: 0;
        overflow: hidden;
        text-overflow: ellipsis;
        white-space: nowrap;
    }

    .dark .maskan-info-value {
        color: #f8fafc;
    }

    .maskan-info-empty {
        color: var(--maskan-text-hint);
        font-weight: 400;
    }

    .maskan-ltr-val {
        direction: ltr;
        unicode-bidi: isolate;
        display: inline-block;
        font-variant-numeric: tabular-nums;
    }

    .maskan-link {
        color: var(--maskan-primary);
        text-decoration: none;
    }

    .maskan-link:hover {
        text-decoration: underline;
    }

    .dark .maskan-link {
        color: #93c5fd;
    }

    .maskan-link-wa {
        color: #059669;
        text-decoration: none;
    }

    .maskan-link-wa:hover {
        text-decoration: underline;
    }

    .dark .maskan-link-wa {
        color: #34d399;
    }

    /* Dark-mode safe semantic pills */
    .maskan-pill {
        display: inline-flex;
        align-items: center;
        gap: 0.35rem;
        padding: 0.2rem 0.65rem;
        border-radius: 9999px;
        font-size: 0.75rem;
        font-weight: 600;
        line-height: 1.25;
        border: 1px solid transparent;
    }

    .maskan-pill-primary {
        background-color: #eff6ff;
        color: #004ac6;
        border-color: #b4c5ff;
    }

    .dark .maskan-pill-primary {
        background-color: rgba(37, 99, 235, 0.18);
        color: #bfdbfe;
        border-color: rgba(180, 197, 255, 0.28);
    }

    .maskan-pill-info {
        background-color: #eff4ff;
        color: #38569f;
        border-color: #d5e4f8;
    }

    .dark .maskan-pill-info {
        background-color: rgba(56, 86, 159, 0.25);
        color: #c7d2fe;
        border-color: rgba(180, 197, 255, 0.22);
    }

    .maskan-pill-success {
        background-color: #dcfce7;
        color: #166534;
        border-color: #bbf7d0;
    }

    .dark .maskan-pill-success {
        background-color: rgba(16, 185, 129, 0.16);
        color: #6ee7b7;
        border-color: rgba(16, 185, 129, 0.3);
    }

    .maskan-pill-warning {
        background-color: #fef3c7;
        color: #92400e;
        border-color: #fde68a;
    }

    .dark .maskan-pill-warning {
        background-color: rgba(245, 158, 11, 0.16);
        color: #fcd34d;
        border-color: rgba(245, 158, 11, 0.3);
    }

    .maskan-pill-danger {
        background-color: #fee2e2;
        color: #ba1a1a;
        border-color: #fecaca;
    }

    .dark .maskan-pill-danger {
        background-color: rgba(186, 26, 26, 0.22);
        color: #fca5a5;
        border-color: rgba(248, 113, 113, 0.32);
    }

    .maskan-pill-gray {
        background-color: #f1f5f9;
        color: #475569;
        border-color: #e2e8f0;
    }

    .dark .maskan-pill-gray {
        background-color: rgba(148, 163, 184, 0.14);
        color: #cbd5e1;
        border-color: rgba(148, 163, 184, 0.24);
    }
</style>
