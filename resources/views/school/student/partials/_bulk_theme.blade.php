{{-- Shared tpl page CSS for the three bulk-import screens
     (students CSV, student photos ZIP, student documents ZIP).
     Layout-only — every color comes from a tpl token. --}}
<style>
    /* Small colored icon square for card heads (28px variant of .tpl-ico) */
    .bu-hico { width: 28px; height: 28px; border-radius: 8px; font-size: 12px; }
    .tpl-card-title .bu-hico i,
    .tpl-aside-title .bu-hico i,
    .bu-subtitle .bu-hico i { color: inherit; }

    /* Header action buttons keep colored icons so they read at a glance */
    .bu-act-download i { color: var(--tpl-blue); }
    .bu-act-export i { color: var(--tpl-green); }
    .bu-act-zip i { color: var(--tpl-amber); }

    /* Label/value rows (server limits, plan facts) */
    .bu-stat { display: flex; align-items: baseline; justify-content: space-between; padding: 9px 0; }
    .bu-stat + .bu-stat { border-top: 1px solid var(--tpl-divider); }
    .bu-stat-label { font-size: 12.5px; color: var(--tpl-text-3); }
    .bu-stat-value { font-size: 14px; font-weight: 700; color: var(--tpl-text); }
    .bu-stat.is-total {
        margin-top: 8px;
        padding: 10px 12px;
        border-radius: var(--tpl-radius-sm);
        background: var(--tpl-primary-soft);
        border: 1px solid var(--tpl-primary-border);
        border-top: 1px solid var(--tpl-primary-border);
    }
    .bu-stat.is-total .bu-stat-label { color: var(--tpl-primary); font-weight: 700; }
    .bu-stat.is-total .bu-stat-value { color: var(--tpl-primary); font-size: 16px; font-weight: 800; }

    /* Sub-heading inside a card body */
    .bu-subtitle {
        display: flex;
        align-items: center;
        gap: 8px;
        font-size: 13px;
        font-weight: 700;
        color: var(--tpl-text);
        margin-bottom: 10px;
    }

    /* ZIP structure block */
    .bu-tree {
        background: #111827;
        color: #e5e7eb;
        border-radius: var(--tpl-radius-sm);
        padding: 14px 16px;
        margin: 0;
        font-size: 12.5px;
        line-height: 1.9;
        overflow-x: auto;
    }
    .bu-tree .bu-tree-note { color: var(--tpl-text-muted); }
    .bu-tree .bu-tree-file { color: #a5b4fc; }

    /* Supported-format chips */
    .bu-formats { display: flex; flex-wrap: wrap; gap: 6px; }
    .bu-format {
        font-size: 11.5px;
        font-weight: 600;
        padding: 3px 10px;
        border-radius: 999px;
        background: var(--tpl-bg-soft);
        border: 1px solid var(--tpl-border);
        color: var(--tpl-text-2);
    }

    /* Inline code inside tables and form hints */
    .tpl-table td code,
    .tpl-form small code {
        background: var(--tpl-bg-soft);
        border: 1px solid var(--tpl-border);
        border-radius: 4px;
        padding: 1px 5px;
        font-size: 11.5px;
        color: var(--tpl-primary);
    }

    /* Import-history progress bar + error log */
    .bu-progress { height: 6px; border-radius: 999px; background: var(--tpl-divider); overflow: hidden; min-width: 90px; }
    .bu-progress span { display: block; height: 100%; background: var(--tpl-primary); }

    .bu-errbox { max-height: 220px; overflow-y: auto; background: var(--tpl-red-soft); border-radius: var(--tpl-radius-sm); padding: 12px 14px; }
    .bu-errbox ul { margin: 0; padding-left: 18px; font-size: 12.5px; color: var(--tpl-red); }

    .bu-mono { font-family: SFMono-Regular, Menlo, Consolas, monospace; font-size: 12px; }
</style>
