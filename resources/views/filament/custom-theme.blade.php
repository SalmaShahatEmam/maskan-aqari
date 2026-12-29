<style>
    /* ==========================================================================
       MASKAN Filament Theme Polish (Light & Dark Modes + RTL Ergonomics)
       ========================================================================== */

    :root {
        --maskan-canvas-light: #f6f8fa;
        --maskan-surface-light: #ffffff;
        --maskan-border-light: rgba(15, 23, 42, 0.08);
        --maskan-canvas-dark: #0b1117;
        --maskan-sidebar-dark: #0f172a;
        --maskan-surface-dark: #131c2e;
        --maskan-border-dark: rgba(148, 163, 184, 0.14);
        --maskan-accent: #0f766e;
        --maskan-accent-light: #14b8a6;
    }

    html.dark {
        color-scheme: dark;
    }

    /* Slim, non-intrusive scrollbars (removes thick Windows scrollbar gap) */
    * {
        scrollbar-width: thin;
        scrollbar-color: rgba(100, 116, 139, 0.35) transparent;
    }

    .dark * {
        scrollbar-color: rgba(148, 163, 184, 0.25) transparent;
    }

    ::-webkit-scrollbar {
        width: 6px;
        height: 6px;
    }

    ::-webkit-scrollbar-track {
        background: transparent;
    }

    ::-webkit-scrollbar-thumb {
        background-color: rgba(100, 116, 139, 0.3);
        border-radius: 9999px;
    }

    ::-webkit-scrollbar-thumb:hover {
        background-color: rgba(100, 116, 139, 0.55);
    }

    .dark ::-webkit-scrollbar-thumb {
        background-color: rgba(148, 163, 184, 0.22);
    }

    .dark ::-webkit-scrollbar-thumb:hover {
        background-color: rgba(148, 163, 184, 0.42);
    }

    /* Light Mode surface hierarchy */
    body.fi-body {
        background-color: var(--maskan-canvas-light);
        -webkit-font-smoothing: antialiased;
    }

    .fi-sidebar {
        background-color: var(--maskan-surface-light);
        border-inline-end: 1px solid var(--maskan-border-light);
    }

    .fi-topbar > nav {
        background-color: rgba(255, 255, 255, 0.92);
        backdrop-filter: blur(10px);
        border-bottom: 1px solid var(--maskan-border-light);
        box-shadow: none;
    }

    .fi-ta-ctn,
    .fi-section,
    .fi-wi-stats-overview-stat {
        border: 1px solid var(--maskan-border-light);
        box-shadow: 0 1px 2px rgba(15, 23, 42, 0.04);
    }

    /* Dark Mode elevated surfaces & WCAG-friendly contrast */
    .dark body.fi-body,
    .dark .fi-body {
        background-color: var(--maskan-canvas-dark);
    }

    .dark .fi-sidebar {
        background-color: var(--maskan-sidebar-dark);
        border-inline-end: 1px solid var(--maskan-border-dark);
    }

    .dark .fi-sidebar-header {
        background-color: var(--maskan-sidebar-dark);
        border-bottom: 1px solid var(--maskan-border-dark);
    }

    .dark .fi-topbar > nav {
        background-color: rgba(15, 23, 42, 0.92);
        backdrop-filter: blur(10px);
        border-bottom: 1px solid var(--maskan-border-dark);
        box-shadow: none;
    }

    .dark .fi-ta-ctn,
    .dark .fi-section,
    .dark .fi-wi-stats-overview-stat {
        background-color: var(--maskan-surface-dark);
        border: 1px solid var(--maskan-border-dark);
        box-shadow: none;
    }

    .dark .fi-ta-header-ctn,
    .dark .fi-ta-table thead tr {
        background-color: rgba(15, 23, 42, 0.55);
    }

    .dark .fi-input::placeholder,
    .dark input::placeholder,
    .dark textarea::placeholder {
        color: #94a3b8 !important;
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
        color: #64748b;
    }

    .dark .fi-sidebar-group-label {
        color: #94a3b8;
    }

    .fi-sidebar-item-active > a {
        position: relative;
        background-color: rgba(15, 118, 110, 0.09);
        font-weight: 600;
    }

    .dark .fi-sidebar-item-active > a {
        background-color: rgba(20, 184, 166, 0.14);
    }

    .fi-sidebar-item-active > a::before {
        content: "";
        position: absolute;
        inset-inline-start: 0;
        top: 0.45rem;
        bottom: 0.45rem;
        width: 3px;
        border-radius: 9999px;
        background-color: var(--maskan-accent);
    }

    .dark .fi-sidebar-item-active > a::before {
        background-color: var(--maskan-accent-light);
    }

    /* Refine topbar user avatar (replace harsh solid black circle in Light Mode) */
    .fi-user-avatar {
        background-color: #0f766e !important;
        color: #ffffff !important;
        box-shadow: 0 0 0 2px rgba(15, 118, 110, 0.18);
    }

    .dark .fi-user-avatar {
        background-color: #115e59 !important;
        box-shadow: 0 0 0 2px rgba(20, 184, 166, 0.25);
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

    /* Ensure LTR phone numbers align nicely in RTL tables without flipping +20 */
    [dir="ltr"].maskan-phone,
    .maskan-phone [dir="ltr"] {
        unicode-bidi: isolate;
        direction: ltr;
        display: inline-block;
    }

    /* Subtle hover transition for table rows */
    .fi-ta-row {
        transition: background-color 140ms ease;
    }
</style>
