<style>
    /* ==========================================================================
       MASKAN Filament Design System — Official Realstat Figma Tokens
       Source: AppColors (Figma file `Realstat` 9L7gGRqsSpYQsqGOYSxv2J)
       Supports: Light & Dark Mode · RTL (Arabic) & LTR (English) · Mobile/Tablet/Desktop
       ========================================================================== */

    :root {
        /* Brand Primary Blues */
        --maskan-primary: #2563EB;
        --maskan-primary-dark: #004AC6;
        --maskan-primary-deep: #003EA8;
        --maskan-primary-chip-bg: #2664CE;
        --maskan-primary-navy: #00174B;
        --maskan-primary-soft-border: #B4C5FF;

        /* Dark Hero & Splash */
        --maskan-splash-dark: #172033;
        --maskan-splash-glass-blue: #38569F;
        --maskan-splash-prism-base: #1A3A87;
        --maskan-splash-podium-top: #7B93CA;
        --maskan-splash-podium-mid: #6A82BA;
        --maskan-splash-podium-bottom: #5D76B0;

        /* Image Gradient Scrims */
        --maskan-scrim-dark: #0B1C30;
        --maskan-scrim-slate: #213145;

        /* Surfaces & Backgrounds */
        --maskan-bg-light: #F8FAFC;
        --maskan-secondary: #EFF6FF;
        --maskan-surface-ice: #EFF4FF;
        --maskan-surface-subtle: #EAF1FF;
        --maskan-surface-tint: #E5EEFF;
        --maskan-surface-accent: #DCE9FF;
        --maskan-card-white: #FFFFFF;

        /* Typography Hierarchy */
        --maskan-heading-dark: #0B1C30;
        --maskan-text-primary: #172033;
        --maskan-text-body: #434655;
        --maskan-text-secondary: #516070;
        --maskan-text-muted: #64748B;
        --maskan-text-subtle: #737686;
        --maskan-text-hint: #9CA3AF;

        /* Borders & Dividers */
        --maskan-border-subtle: #D5E4F8;
        --maskan-badge-border: #DBE1FF;
        --maskan-radio-inactive: #D3E4FE;
        --maskan-indicator-inactive: #CBDBF5;
        --maskan-border-medium: #C3C6D7;
        --maskan-border-light: #E2E8F0;
        --maskan-border-dark: rgba(180, 197, 255, 0.14);
        --maskan-border-dark-soft: rgba(180, 197, 255, 0.08);

        /* Semantic Status — Success */
        --maskan-success: #10B981;
        --maskan-success-bright: #16A34A;
        --maskan-success-dark: #059669;
        --maskan-success-deep: #047857;
        --maskan-success-badge-text: #166534;
        --maskan-success-text-strong: #0E7A44;
        --maskan-success-light: #ECFDF5;
        --maskan-success-soft: #E8F8F0;
        --maskan-success-badge-bg: #DCFCE7;

        /* Semantic Status — Error */
        --maskan-error: #BA1A1A;
        --maskan-error-light: #FEE2E2;
        --maskan-error-container: #FFDAD6;

        /* Semantic Status — Warning */
        --maskan-warning: #F59E0B;
        --maskan-warning-dot: #D97706;
        --maskan-warning-dark: #B45309;
        --maskan-warning-badge-text: #92400E;
        --maskan-warning-body: #78350F;
        --maskan-warning-surface: #FFFBEB;
        --maskan-warning-light: #FEF3C7;

        /* Counters & External */
        --maskan-counter-text: #4E565D;
        --maskan-whatsapp: #25D366;
        --maskan-whatsapp-dark: #128C7E;

        /* Elevation & Motion */
        --maskan-shadow-xs: 0 1px 2px rgba(11, 28, 48, 0.04);
        --maskan-shadow-sm: 0 2px 8px rgba(11, 28, 48, 0.06);
        --maskan-shadow-md: 0 8px 24px rgba(11, 28, 48, 0.08);
        --maskan-ease: cubic-bezier(0.22, 1, 0.36, 1);
        --maskan-radius-sm: 10px;
        --maskan-radius-md: 14px;
        --maskan-radius-lg: 18px;
    }

    html {
        color-scheme: light;
    }

    html.dark {
        color-scheme: dark;
    }

    /* Browser surfaces tuned to brand palette */
    ::selection {
        background-color: var(--maskan-surface-accent);
        color: var(--maskan-primary-navy);
    }

    .dark ::selection {
        background-color: rgba(37, 99, 235, 0.42);
        color: #FFFFFF;
    }

    * {
        caret-color: var(--maskan-primary);
        scrollbar-width: thin;
        scrollbar-color: rgba(100, 116, 139, 0.30) transparent;
    }

    .dark * {
        caret-color: var(--maskan-primary-soft-border);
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
        background-color: rgba(180, 197, 255, 0.38);
    }

    /* Accessible Focus Rings */
    a:focus-visible,
    button:focus-visible,
    input:focus-visible,
    select:focus-visible,
    textarea:focus-visible {
        outline: 2px solid var(--maskan-primary);
        outline-offset: 2px;
    }

    .dark a:focus-visible,
    .dark button:focus-visible,
    .dark input:focus-visible,
    .dark select:focus-visible,
    .dark textarea:focus-visible {
        outline-color: var(--maskan-primary-soft-border);
    }

    /* ==========================================================================
       Brand Wordmark & Collapsed Sidebar Support
       ========================================================================== */
    .maskan-brand-title {
        color: var(--maskan-heading-dark);
        letter-spacing: 0.04em;
    }

    .maskan-brand-sub {
        color: var(--maskan-primary-dark);
    }

    .dark .maskan-brand-title {
        color: #FFFFFF;
    }

    .dark .maskan-brand-sub {
        color: var(--maskan-primary-soft-border);
    }

    /* ==========================================================================
       Base Surface Hierarchy (Light Mode)
       ========================================================================== */
    body.fi-body {
        background-color: var(--maskan-bg-light);
        color: var(--maskan-text-primary);
        -webkit-font-smoothing: antialiased;
        text-rendering: optimizeLegibility;
    }

    .fi-header-heading {
        color: var(--maskan-heading-dark);
        letter-spacing: -0.02em;
        font-weight: 700;
    }

    .fi-header-subheading {
        color: var(--maskan-text-secondary);
    }

    .fi-sidebar {
        background-color: var(--maskan-card-white);
        border-inline-end: 1px solid var(--maskan-border-light);
    }

    .fi-sidebar-header {
        background-color: var(--maskan-card-white);
        border-bottom: 1px solid var(--maskan-border-light);
        padding-inline: 1rem;
    }

    .fi-topbar > nav {
        background-color: rgba(255, 255, 255, 0.92);
        backdrop-filter: blur(12px);
        -webkit-backdrop-filter: blur(12px);
        border-bottom: 1px solid var(--maskan-border-light);
        box-shadow: none;
    }

    .fi-ta-ctn,
    .fi-section,
    .fi-wi-stats-overview-stat,
    .fi-wi-chart,
    .fi-tabs {
        background-color: var(--maskan-card-white);
        border: 1px solid var(--maskan-border-subtle);
        box-shadow: var(--maskan-shadow-xs);
        border-radius: var(--maskan-radius-md);
    }

    .fi-ta-table thead tr {
        background-color: var(--maskan-bg-light);
    }

    .fi-ta-header-cell-label {
        color: var(--maskan-text-secondary);
        font-weight: 600;
        font-size: 0.78rem;
    }

    .fi-ta-text-item-label {
        color: var(--maskan-text-body);
    }

    .fi-input-wrp {
        border-color: var(--maskan-border-medium);
        transition: border-color 160ms var(--maskan-ease), box-shadow 160ms var(--maskan-ease);
    }

    .fi-input-wrp:focus-within {
        border-color: var(--maskan-primary);
        box-shadow: 0 0 0 3px var(--maskan-surface-accent);
    }

    /* ==========================================================================
       Dark Mode Surface Hierarchy (scrimDark -> splashDarkBg -> scrimSlate)
       ========================================================================== */
    .dark body.fi-body,
    .dark .fi-body {
        background-color: var(--maskan-scrim-dark);
        color: var(--maskan-secondary);
    }

    .dark .fi-header-heading {
        color: #FFFFFF;
    }

    .dark .fi-header-subheading {
        color: #94A3B8;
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
        background-color: rgba(23, 32, 51, 0.90);
        backdrop-filter: blur(12px);
        -webkit-backdrop-filter: blur(12px);
        border-bottom: 1px solid var(--maskan-border-dark);
        box-shadow: none;
    }

    .dark .fi-ta-ctn,
    .dark .fi-section,
    .dark .fi-wi-stats-overview-stat,
    .dark .fi-wi-chart,
    .dark .fi-tabs {
        background-color: var(--maskan-splash-dark);
        border: 1px solid var(--maskan-border-dark);
        box-shadow: none;
    }

    .dark .fi-ta-header-ctn,
    .dark .fi-ta-table thead tr {
        background-color: rgba(33, 49, 69, 0.72);
    }

    .dark .fi-ta-header-cell-label {
        color: var(--maskan-primary-soft-border);
    }

    .dark .fi-ta-text-item-label {
        color: #E2E8F0;
    }

    .dark .fi-ta-row:hover {
        background-color: rgba(33, 49, 69, 0.52);
    }

    .dark .fi-input-wrp {
        background-color: rgba(33, 49, 69, 0.72);
        border-color: rgba(180, 197, 255, 0.18);
    }

    .dark .fi-input-wrp:focus-within {
        border-color: var(--maskan-primary-soft-border);
        box-shadow: 0 0 0 3px rgba(56, 86, 159, 0.35);
    }

    .dark .fi-input::placeholder,
    .dark input::placeholder,
    .dark textarea::placeholder {
        color: var(--maskan-text-hint) !important;
        opacity: 1;
    }

    /* ==========================================================================
       Branded Login Screen (Realstat Navy Prism Backdrop)
       ========================================================================== */
    .fi-simple-layout {
        background:
            radial-gradient(ellipse 90% 60% at 20% 10%, rgba(37, 99, 235, 0.14), transparent 55%),
            radial-gradient(ellipse 70% 50% at 85% 90%, rgba(26, 58, 135, 0.12), transparent 55%),
            var(--maskan-bg-light);
    }

    .dark .fi-simple-layout {
        background:
            radial-gradient(ellipse 90% 60% at 20% 10%, rgba(37, 99, 235, 0.24), transparent 55%),
            radial-gradient(ellipse 70% 50% at 85% 90%, rgba(26, 58, 135, 0.34), transparent 60%),
            var(--maskan-primary-navy);
    }

    .fi-simple-main {
        background-color: var(--maskan-card-white);
        border: 1px solid var(--maskan-border-subtle);
        box-shadow: var(--maskan-shadow-md);
        border-radius: var(--maskan-radius-lg);
    }

    .dark .fi-simple-main {
        background-color: var(--maskan-splash-dark);
        border: 1px solid var(--maskan-border-dark);
        box-shadow: 0 20px 50px rgba(0, 0, 0, 0.45);
    }

    /* ==========================================================================
       Sidebar Navigation Polish (No one-sided accent bars — clean full tint)
       ========================================================================== */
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
        padding-inline: 0.5rem;
    }

    .dark .fi-sidebar-group-label {
        color: var(--maskan-primary-soft-border);
        opacity: 0.8;
    }

    .fi-sidebar-item-button {
        border-radius: var(--maskan-radius-sm);
        transition: background-color 160ms var(--maskan-ease), color 160ms var(--maskan-ease);
        min-height: 2.5rem;
    }

    .fi-sidebar-item:not(.fi-sidebar-item-active) > a:hover {
        background-color: var(--maskan-bg-light);
    }

    .dark .fi-sidebar-item:not(.fi-sidebar-item-active) > a:hover {
        background-color: rgba(33, 49, 69, 0.6);
    }

    .fi-sidebar-item-active > a {
        background-color: var(--maskan-surface-ice);
        border: 1px solid var(--maskan-badge-border);
        color: var(--maskan-primary-dark);
        font-weight: 600;
        box-shadow: var(--maskan-shadow-xs);
    }

    .dark .fi-sidebar-item-active > a {
        background-color: rgba(37, 99, 235, 0.20);
        border: 1px solid rgba(180, 197, 255, 0.22);
        color: #FFFFFF;
        box-shadow: none;
    }

    .fi-sidebar-item-active .fi-sidebar-item-icon {
        color: var(--maskan-primary);
    }

    .dark .fi-sidebar-item-active .fi-sidebar-item-icon {
        color: var(--maskan-primary-soft-border);
    }

    /* Avatar Ring */
    .fi-user-avatar {
        box-shadow: 0 0 0 2px var(--maskan-surface-accent);
    }

    .dark .fi-user-avatar {
        box-shadow: 0 0 0 2px rgba(180, 197, 255, 0.28);
    }

    /* Language Switcher */
    .maskan-lang-btn {
        border: 1px solid var(--maskan-border-subtle);
        background-color: var(--maskan-card-white);
        color: var(--maskan-text-primary);
        min-height: 2.25rem;
        transition: background-color 160ms var(--maskan-ease), border-color 160ms var(--maskan-ease);
    }

    .maskan-lang-btn:hover {
        background-color: var(--maskan-surface-ice);
        border-color: var(--maskan-primary-soft-border);
    }

    .dark .maskan-lang-btn {
        border-color: var(--maskan-border-dark);
        background-color: var(--maskan-scrim-slate);
        color: var(--maskan-secondary);
    }

    .dark .maskan-lang-btn:hover {
        background-color: rgba(56, 86, 159, 0.35);
        border-color: rgba(180, 197, 255, 0.35);
    }

    .maskan-lang-short {
        display: none;
    }

    @media (max-width: 639px) {
        .maskan-lang-full {
            display: none;
        }
        .maskan-lang-short {
            display: inline;
            font-weight: 700;
        }
        .maskan-lang-btn {
            min-height: 44px;
            min-width: 44px;
            justify-content: center;
            padding-inline: 0.65rem;
        }
    }

    /* Sidebar Logout Footer */
    .maskan-sidebar-logout {
        border-top: 1px solid var(--maskan-border-light);
    }

    .dark .maskan-sidebar-logout {
        border-top-color: var(--maskan-border-dark);
    }

    .maskan-logout-btn {
        color: var(--maskan-error);
        min-height: 44px;
        transition: background-color 160ms var(--maskan-ease);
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

    /* Tabular numerals everywhere numbers align */
    .fi-ta-cell,
    .fi-badge,
    .fi-wi-stats-overview-stat-value,
    .maskan-kpi-value,
    .maskan-num {
        font-variant-numeric: tabular-nums;
    }

    /* Keep LTR values isolated cleanly in RTL */
    [dir="ltr"].maskan-phone,
    .maskan-phone [dir="ltr"],
    .maskan-ltr-val {
        unicode-bidi: isolate;
        direction: ltr;
        display: inline-block;
        font-variant-numeric: tabular-nums;
    }

    [dir="rtl"] .fi-in-text-item-label,
    [dir="rtl"] .fi-in-entry-wrp-label {
        text-align: start;
    }

    .fi-ta-row {
        transition: background-color 150ms var(--maskan-ease);
    }

    /* Stats Overview Widget Refinement */
    .fi-wi-stats-overview-stat {
        padding: 1.15rem 1.25rem;
        transition: transform 180ms var(--maskan-ease), box-shadow 180ms var(--maskan-ease), border-color 180ms var(--maskan-ease);
    }

    .fi-wi-stats-overview-stat:hover {
        border-color: var(--maskan-primary-soft-border);
        box-shadow: var(--maskan-shadow-sm);
        transform: translateY(-1px);
    }

    .dark .fi-wi-stats-overview-stat:hover {
        border-color: rgba(180, 197, 255, 0.28);
        box-shadow: none;
    }

    /* Tabs Polish */
    .fi-tabs {
        padding: 0.3rem;
        gap: 0.25rem;
    }

    .fi-tabs-item {
        border-radius: 9px;
        transition: background-color 150ms var(--maskan-ease), color 150ms var(--maskan-ease);
    }

    /* Buttons touch & hover polish */
    .fi-btn {
        transition: transform 120ms var(--maskan-ease), background-color 160ms var(--maskan-ease), box-shadow 160ms var(--maskan-ease);
    }

    .fi-btn:active {
        transform: scale(0.985);
    }

    @media (max-width: 639px) {
        .fi-btn {
            min-height: 42px;
        }
        .fi-icon-btn {
            min-height: 40px;
            min-width: 40px;
        }
        .fi-header-actions {
            flex-wrap: wrap;
        }
    }

    /* ==========================================================================
       MASKAN Welcome Banner (HomeDashboard)
       ========================================================================== */
    .maskan-welcome {
        position: relative;
        overflow: hidden;
        border-radius: var(--maskan-radius-lg);
        padding: 1.5rem 1.75rem;
        background: linear-gradient(135deg, var(--maskan-primary-navy) 0%, var(--maskan-splash-prism-base) 52%, var(--maskan-primary) 100%);
        color: #FFFFFF;
        border: 1px solid rgba(180, 197, 255, 0.22);
        box-shadow: var(--maskan-shadow-md);
    }

    .maskan-welcome::after {
        content: "";
        position: absolute;
        inset-inline-end: -60px;
        top: -80px;
        width: 260px;
        height: 260px;
        border-radius: 9999px;
        background: radial-gradient(circle, rgba(220, 233, 255, 0.22) 0%, transparent 68%);
        pointer-events: none;
    }

    .maskan-welcome-inner {
        position: relative;
        z-index: 1;
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        justify-content: space-between;
        gap: 1.25rem;
    }

    .maskan-welcome-title {
        font-size: clamp(1.25rem, 2.2vw, 1.65rem);
        font-weight: 700;
        color: #FFFFFF;
        margin: 0;
        line-height: 1.3;
    }

    .maskan-welcome-sub {
        margin-top: 0.35rem;
        font-size: 0.9rem;
        color: var(--maskan-surface-accent);
        line-height: 1.5;
    }

    .maskan-welcome-actions {
        display: flex;
        flex-wrap: wrap;
        gap: 0.65rem;
    }

    .maskan-welcome-btn {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 0.45rem;
        padding: 0.6rem 1.05rem;
        min-height: 42px;
        border-radius: var(--maskan-radius-sm);
        font-size: 0.84rem;
        font-weight: 600;
        text-decoration: none;
        transition: background-color 160ms var(--maskan-ease), transform 140ms var(--maskan-ease), border-color 160ms var(--maskan-ease);
        white-space: nowrap;
    }

    .maskan-welcome-btn-primary {
        background-color: #FFFFFF;
        color: var(--maskan-primary-dark);
        box-shadow: var(--maskan-shadow-xs);
    }

    .maskan-welcome-btn-primary:hover {
        background-color: var(--maskan-surface-ice);
        transform: translateY(-1px);
    }

    .maskan-welcome-btn-ghost {
        background-color: rgba(255, 255, 255, 0.14);
        color: #FFFFFF;
        border: 1px solid rgba(255, 255, 255, 0.28);
    }

    .maskan-welcome-btn-ghost:hover {
        background-color: rgba(255, 255, 255, 0.22);
        transform: translateY(-1px);
    }

    .maskan-welcome-badge {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        min-width: 1.3rem;
        height: 1.3rem;
        padding-inline: 0.35rem;
        border-radius: 9999px;
        font-size: 0.72rem;
        font-weight: 700;
        background-color: var(--maskan-warning);
        color: var(--maskan-heading-dark);
        font-variant-numeric: tabular-nums;
    }

    @media (max-width: 639px) {
        .maskan-welcome {
            padding: 1.25rem;
        }
        .maskan-welcome-actions {
            width: 100%;
        }
        .maskan-welcome-btn {
            flex: 1 1 auto;
        }
    }

    /* ==========================================================================
       MASKAN Shared Profile Overview & KPI Strip (Light & Dark Safe)
       ========================================================================== */
    .maskan-profile-head {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        justify-content: space-between;
        gap: 1rem;
    }

    .maskan-profile-identity {
        display: flex;
        align-items: center;
        gap: 1rem;
        min-width: 0;
        flex: 1 1 260px;
    }

    .maskan-profile-avatar {
        width: 72px;
        height: 72px;
        border-radius: 16px;
        object-fit: cover;
        border: 1px solid var(--maskan-border-subtle);
        background-color: var(--maskan-card-white);
        flex-shrink: 0;
    }

    .dark .maskan-profile-avatar {
        border-color: var(--maskan-border-dark);
        background-color: var(--maskan-scrim-slate);
    }

    .maskan-profile-monogram {
        width: 72px;
        height: 72px;
        border-radius: 16px;
        display: flex;
        align-items: center;
        justify-content: center;
        background: linear-gradient(135deg, var(--maskan-primary) 0%, var(--maskan-primary-deep) 100%);
        color: #FFFFFF;
        font-size: 1.35rem;
        font-weight: 700;
        flex-shrink: 0;
        letter-spacing: 0.04em;
        box-shadow: 0 4px 12px rgba(37, 99, 235, 0.24);
    }

    .maskan-profile-title {
        margin: 0;
        font-size: clamp(1.1rem, 2vw, 1.35rem);
        font-weight: 700;
        color: var(--maskan-heading-dark);
        line-height: 1.3;
    }

    .dark .maskan-profile-title {
        color: #FFFFFF;
    }

    .maskan-profile-meta {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        gap: 0.5rem 0.75rem;
        font-size: 0.84rem;
        color: var(--maskan-text-muted);
    }

    .dark .maskan-profile-meta {
        color: #94A3B8;
    }

    .maskan-kpi-grid {
        display: grid;
        grid-template-columns: repeat(4, minmax(0, 1fr));
        gap: 0.85rem;
    }

    @media (max-width: 1023px) {
        .maskan-kpi-grid {
            grid-template-columns: repeat(2, minmax(0, 1fr));
        }
    }

    @media (max-width: 420px) {
        .maskan-kpi-grid {
            grid-template-columns: 1fr;
        }
    }

    .maskan-kpi-card {
        border-radius: var(--maskan-radius-md);
        border: 1px solid var(--maskan-border-subtle);
        background-color: var(--maskan-bg-light);
        padding: 1rem 1.1rem;
        display: flex;
        flex-direction: column;
        gap: 0.35rem;
        transition: border-color 160ms var(--maskan-ease);
    }

    .dark .maskan-kpi-card {
        border-color: var(--maskan-border-dark);
        background-color: rgba(11, 28, 48, 0.42);
    }

    .maskan-kpi-label {
        font-size: 0.78rem;
        font-weight: 600;
        color: var(--maskan-text-secondary);
    }

    .dark .maskan-kpi-label {
        color: #94A3B8;
    }

    .maskan-kpi-value {
        font-size: 1.55rem;
        font-weight: 700;
        line-height: 1.2;
        color: var(--maskan-heading-dark);
    }

    .dark .maskan-kpi-value {
        color: #FFFFFF;
    }

    /* High-contrast semantic KPI values (WCAG AA compliant) */
    .maskan-kpi-primary { color: var(--maskan-primary-dark); }
    .dark .maskan-kpi-primary { color: #93C5FD; }

    .maskan-kpi-success { color: var(--maskan-success-text-strong); }
    .dark .maskan-kpi-success { color: #6EE7B7; }

    .maskan-kpi-warning { color: var(--maskan-warning-dark); }
    .dark .maskan-kpi-warning { color: #FCD34D; }

    .maskan-kpi-danger { color: var(--maskan-error); }
    .dark .maskan-kpi-danger { color: #FCA5A5; }

    .maskan-kpi-info { color: var(--maskan-splash-glass-blue); }
    .dark .maskan-kpi-info { color: var(--maskan-primary-soft-border); }

    /* ==========================================================================
       MASKAN Shared Structured Info Panels (Responsive & RTL-Safe)
       ========================================================================== */
    .maskan-info-grid {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 1.15rem;
    }

    @media (max-width: 767px) {
        .maskan-info-grid {
            grid-template-columns: 1fr;
        }
    }

    .maskan-info-group {
        border: 1px solid var(--maskan-border-subtle);
        border-radius: var(--maskan-radius-md);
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
        padding: 0.78rem 1rem;
        font-size: 0.8rem;
        font-weight: 700;
        color: var(--maskan-text-secondary);
        border-bottom: 1px solid var(--maskan-border-light);
        background-color: var(--maskan-surface-ice);
    }

    .dark .maskan-info-group-head {
        color: var(--maskan-primary-soft-border);
        border-bottom-color: var(--maskan-border-dark);
        background-color: rgba(33, 49, 69, 0.68);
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
        border-bottom-color: var(--maskan-border-dark-soft);
    }

    @media (max-width: 639px) {
        .maskan-info-row {
            flex-direction: column;
            align-items: flex-start;
            gap: 0.35rem;
            padding: 0.8rem 0.9rem;
        }
        .maskan-info-value {
            text-align: start !important;
            white-space: normal !important;
            word-break: break-word;
            width: 100%;
        }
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
        color: #94A3B8;
    }

    .maskan-info-value {
        font-size: 0.875rem;
        font-weight: 600;
        color: var(--maskan-text-primary);
        text-align: end;
        min-width: 0;
        overflow-wrap: anywhere;
    }

    .dark .maskan-info-value {
        color: #F8FAFC;
    }

    .maskan-info-empty {
        color: var(--maskan-text-subtle);
        font-weight: 400;
    }

    .dark .maskan-info-empty {
        color: #64748B;
    }

    .maskan-link {
        color: var(--maskan-primary-dark);
        text-decoration: none;
        text-underline-offset: 3px;
    }

    .maskan-link:hover {
        text-decoration: underline;
    }

    .dark .maskan-link {
        color: #93C5FD;
    }

    .maskan-link-wa {
        color: var(--maskan-whatsapp-dark);
        text-decoration: none;
        text-underline-offset: 3px;
        display: inline-flex;
        align-items: center;
        gap: 0.3rem;
    }

    .maskan-link-wa:hover {
        text-decoration: underline;
    }

    .dark .maskan-link-wa {
        color: #34D399;
    }

    /* ==========================================================================
       MASKAN Shared Documents Gallery (Light & Dark Safe)
       ========================================================================== */
    .maskan-doc-grid {
        display: grid;
        grid-template-columns: repeat(auto-fill, minmax(220px, 1fr));
        gap: 1rem;
    }

    @media (max-width: 520px) {
        .maskan-doc-grid {
            grid-template-columns: 1fr;
        }
    }

    .maskan-doc-card {
        border-radius: var(--maskan-radius-md);
        border: 1px solid var(--maskan-border-subtle);
        background-color: var(--maskan-card-white);
        overflow: hidden;
        display: flex;
        flex-direction: column;
        transition: border-color 160ms var(--maskan-ease), box-shadow 160ms var(--maskan-ease);
    }

    .maskan-doc-card:hover {
        border-color: var(--maskan-primary-soft-border);
        box-shadow: var(--maskan-shadow-sm);
    }

    .dark .maskan-doc-card {
        border-color: var(--maskan-border-dark);
        background-color: var(--maskan-splash-dark);
    }

    .dark .maskan-doc-card:hover {
        border-color: rgba(180, 197, 255, 0.32);
        box-shadow: none;
    }

    .maskan-doc-head {
        padding: 0.65rem 0.85rem;
        border-bottom: 1px solid var(--maskan-border-light);
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 0.5rem;
    }

    .dark .maskan-doc-head {
        border-bottom-color: var(--maskan-border-dark-soft);
    }

    .maskan-doc-label {
        font-size: 0.78rem;
        font-weight: 600;
        color: var(--maskan-text-primary);
    }

    .dark .maskan-doc-label {
        color: #E2E8F0;
    }

    .maskan-doc-preview {
        height: 160px;
        background-color: var(--maskan-bg-light);
        display: flex;
        align-items: center;
        justify-content: center;
        padding: 0.5rem;
    }

    .dark .maskan-doc-preview {
        background-color: rgba(11, 28, 48, 0.48);
    }

    .maskan-doc-img {
        width: 100%;
        height: 100%;
        object-fit: cover;
        border-radius: 9px;
    }

    .maskan-doc-foot {
        padding: 0.55rem 0.85rem;
        border-top: 1px solid var(--maskan-border-light);
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 0.5rem;
    }

    .dark .maskan-doc-foot {
        border-top-color: var(--maskan-border-dark-soft);
    }

    .maskan-doc-filename {
        font-size: 0.75rem;
        color: var(--maskan-text-muted);
        overflow: hidden;
        text-overflow: ellipsis;
        white-space: nowrap;
        min-width: 0;
    }

    .dark .maskan-doc-filename {
        color: #94A3B8;
    }

    /* ==========================================================================
       Semantic Pills (WCAG AA — Exact Figma AppColors Tokens)
       ========================================================================== */
    .maskan-pill {
        display: inline-flex;
        align-items: center;
        gap: 0.35rem;
        padding: 0.2rem 0.65rem;
        border-radius: 9999px;
        font-size: 0.75rem;
        font-weight: 600;
        line-height: 1.3;
        border: 1px solid transparent;
        white-space: nowrap;
    }

    .maskan-pill-primary {
        background-color: var(--maskan-secondary);
        color: var(--maskan-primary-dark);
        border-color: var(--maskan-primary-soft-border);
    }

    .dark .maskan-pill-primary {
        background-color: rgba(37, 99, 235, 0.20);
        color: #BFDBFE;
        border-color: rgba(180, 197, 255, 0.30);
    }

    .maskan-pill-info {
        background-color: var(--maskan-surface-ice);
        color: var(--maskan-splash-glass-blue);
        border-color: var(--maskan-badge-border);
    }

    .dark .maskan-pill-info {
        background-color: rgba(56, 86, 159, 0.28);
        color: var(--maskan-surface-accent);
        border-color: rgba(180, 197, 255, 0.24);
    }

    .maskan-pill-success {
        background-color: var(--maskan-success-badge-bg);
        color: var(--maskan-success-badge-text);
        border-color: rgba(16, 185, 129, 0.28);
    }

    .dark .maskan-pill-success {
        background-color: rgba(16, 185, 129, 0.16);
        color: #6EE7B7;
        border-color: rgba(16, 185, 129, 0.32);
    }

    .maskan-pill-warning {
        background-color: var(--maskan-warning-light);
        color: var(--maskan-warning-badge-text);
        border-color: rgba(217, 119, 6, 0.28);
    }

    .dark .maskan-pill-warning {
        background-color: rgba(245, 158, 11, 0.16);
        color: #FCD34D;
        border-color: rgba(245, 158, 11, 0.32);
    }

    .maskan-pill-danger {
        background-color: var(--maskan-error-light);
        color: var(--maskan-error);
        border-color: var(--maskan-error-container);
    }

    .dark .maskan-pill-danger {
        background-color: rgba(186, 26, 26, 0.22);
        color: #FCA5A5;
        border-color: rgba(248, 113, 113, 0.34);
    }

    .maskan-pill-gray {
        background-color: var(--maskan-bg-light);
        color: var(--maskan-counter-text);
        border-color: var(--maskan-border-light);
    }

    .dark .maskan-pill-gray {
        background-color: rgba(148, 163, 184, 0.14);
        color: #CBD5E1;
        border-color: rgba(148, 163, 184, 0.24);
    }

    /* Onboarding Mobile Preview Frame */
    .maskan-phone-frame {
        max-width: 280px;
        margin-inline: auto;
        border-radius: 26px;
        border: 6px solid var(--maskan-splash-dark);
        background: linear-gradient(180deg, var(--maskan-surface-ice) 0%, var(--maskan-card-white) 55%);
        overflow: hidden;
        box-shadow: var(--maskan-shadow-md);
    }

    .dark .maskan-phone-frame {
        border-color: var(--maskan-scrim-slate);
        background: linear-gradient(180deg, var(--maskan-scrim-dark) 0%, var(--maskan-splash-dark) 100%);
    }

    .maskan-phone-dots {
        display: inline-flex;
        align-items: center;
        gap: 0.35rem;
    }

    .maskan-phone-dot {
        width: 7px;
        height: 7px;
        border-radius: 9999px;
        background-color: var(--maskan-indicator-inactive);
    }

    .maskan-phone-dot-active {
        width: 20px;
        background-color: var(--maskan-primary);
    }

    /* Reduced Motion Accessibility */
    @media (prefers-reduced-motion: reduce) {
        *,
        *::before,
        *::after {
            animation-duration: 0.01ms !important;
            transition-duration: 0.01ms !important;
        }
    }
</style>
