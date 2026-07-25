<style>
    /* ===== Shared biometric tpl-style theme (buttons, cards, chips, forms) ===== */
    .bm-page-head { row-gap: 10px; }
    .bm-btn-primary {
        background: var(--tpl-grad);
        color: #fff !important;
        border: none;
        font-weight: 600;
        border-radius: 8px;
        padding: 8px 18px;
        box-shadow: 0 2px 8px var(--tpl-primary-shadow);
        transition: box-shadow .15s ease, filter .15s ease;
    }
    .bm-btn-primary:hover { filter: brightness(1.06); box-shadow: 0 4px 14px var(--tpl-primary-shadow-lg); }
    .bm-btn-ghost {
        background: #fff;
        color: var(--tpl-text-2) !important;
        border: 1px solid var(--tpl-border-strong);
        border-radius: 8px;
        padding: 8px 14px;
        transition: background-color .15s ease, border-color .15s ease;
    }
    .bm-btn-ghost:hover { background: var(--tpl-bg-soft); border-color: var(--tpl-text-muted); }

    .bm-card {
        background: #fff;
        border: 1px solid var(--tpl-border);
        border-radius: 10px;
        overflow: hidden;
    }
    .bm-card-head {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        justify-content: space-between;
        gap: 8px;
        padding: 12px 16px;
        border-bottom: 1px solid var(--tpl-divider);
    }
    .bm-card-title {
        font-weight: 700;
        color: var(--tpl-text);
        font-size: .95rem;
        display: flex;
        align-items: center;
        gap: 8px;
        margin: 0;
    }
    .bm-card-title i { color: var(--tpl-primary); }
    .bm-card-body { padding: 16px; }
    .bm-card-chips { display: flex; flex-wrap: wrap; gap: 6px; align-items: center; }

    .bm-chip {
        display: inline-block;
        font-size: .7rem;
        font-weight: 600;
        border-radius: 999px;
        padding: 2px 10px;
        white-space: nowrap;
    }
    .bm-chip.is-green { background: var(--tpl-green-soft); color: var(--tpl-green); }
    .bm-chip.is-red { background: var(--tpl-red-soft); color: var(--tpl-red); }
    .bm-chip.is-blue { background: var(--tpl-blue-soft); color: var(--tpl-blue); }
    .bm-chip.is-violet { background: var(--tpl-violet-soft); color: var(--tpl-violet); }
    .bm-chip.is-amber { background: var(--tpl-amber-soft); color: var(--tpl-amber); }

    /* Form fields */
    .bm-form label { font-size: .8rem; font-weight: 600; color: #374151; margin-bottom: 4px; }
    .bm-form .form-control, .bm-form .custom-select {
        border-radius: 8px;
        border-color: var(--tpl-border-strong);
        height: calc(1.5em + .9rem + 2px);
    }
    .bm-form textarea.form-control { height: auto; }
    .bm-form .form-control:focus, .bm-form .custom-select:focus {
        border-color: var(--tpl-primary-border);
        box-shadow: 0 0 0 3px var(--tpl-primary-focus);
    }

    /* Copy input groups (tokens, RTMP keys) */
    .bm-copy-group .form-control {
        background: var(--tpl-bg-soft);
        font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace;
        font-size: .85rem;
        border-radius: 8px 0 0 8px;
        border-color: var(--tpl-border-strong);
    }
    .bm-copy-group .btn {
        border: 1px solid var(--tpl-border-strong);
        border-left: none;
        color: var(--tpl-text-2);
        background: #fff;
        border-radius: 0 8px 8px 0;
    }
    .bm-copy-group .btn:hover { background: var(--tpl-primary-soft); color: var(--tpl-primary); }

    /* Stat tiles (live health) */
    .bm-stat {
        text-align: center;
        padding: 14px 10px;
        border: 1px solid var(--tpl-border);
        border-radius: 10px;
        background: #fff;
        height: 100%;
    }
    .bm-stat i { font-size: 1.1rem; }
    .bm-stat-label {
        font-size: .65rem;
        text-transform: uppercase;
        letter-spacing: .06em;
        color: var(--tpl-text-muted);
        margin-top: 6px;
    }
    .bm-stat-value { font-weight: 700; color: var(--tpl-text); font-size: 1.05rem; }

    /* Step headings */
    .bm-step {
        font-weight: 700;
        color: var(--tpl-text);
        font-size: 1rem;
        display: flex;
        align-items: center;
        gap: 8px;
        margin-bottom: 10px;
    }
    .bm-step-num {
        width: 24px;
        height: 24px;
        border-radius: 999px;
        background: var(--tpl-primary-soft);
        color: var(--tpl-primary);
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-size: .8rem;
        font-weight: 700;
        flex-shrink: 0;
    }

    /* Integration mode selector (create page) */
    .bm-mode-select {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(min(100%, 230px), 1fr));
        gap: 12px;
        margin-bottom: 1.5rem;
    }
    .bm-mode-option {
        position: relative;
        background: #fff;
        border: 1px solid var(--tpl-border);
        border-radius: 10px;
        padding: 18px 14px;
        cursor: pointer;
        text-align: center;
        transition: box-shadow .18s ease, border-color .18s ease, background-color .18s ease;
    }
    .bm-mode-option:hover { border-color: var(--tpl-primary-border); box-shadow: 0 6px 20px rgba(17, 24, 39, .08); }
    .bm-mode-option .bm-mode-icon { margin: 0 auto 10px; }
    .bm-mode-option.active[data-mode="agent"] { border-color: #93c5fd; background: var(--tpl-blue-soft); }
    .bm-mode-option.active[data-mode="push"] { border-color: #6ee7b7; background: var(--tpl-green-soft); }
    .bm-mode-option.active[data-mode="camera"] { border-color: #c4b5fd; background: var(--tpl-violet-soft); }
    .bm-mode-option .bm-mode-title { font-size: .95rem; font-weight: 700; color: var(--tpl-text); margin-bottom: 4px; }
    .bm-mode-option .bm-mode-desc { font-size: .78rem; color: var(--tpl-text-3); line-height: 1.45; }
    .bm-mode-check {
        position: absolute;
        top: 10px;
        right: 12px;
        font-size: 1.1rem;
        color: var(--tpl-border);
        opacity: 0;
        transition: opacity .18s ease;
    }
    .bm-mode-option.active .bm-mode-check { opacity: 1; }
    .bm-mode-option.active[data-mode="agent"] .bm-mode-check { color: #2563eb; }
    .bm-mode-option.active[data-mode="push"] .bm-mode-check { color: var(--tpl-green-2); }
    .bm-mode-option.active[data-mode="camera"] .bm-mode-check { color: #7c3aed; }

    .bm-mode-icon {
        width: 40px;
        height: 40px;
        border-radius: 10px;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 1rem;
        flex-shrink: 0;
    }
    .bm-mode-icon.is-agent { background: var(--tpl-blue-soft); color: var(--tpl-blue); }
    .bm-mode-icon.is-push { background: var(--tpl-green-soft); color: var(--tpl-green); }
    .bm-mode-icon.is-camera { background: var(--tpl-violet-soft); color: var(--tpl-violet); }

    /* Camera duty tiles */
    .bm-duty-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(min(100%, 260px), 1fr)); gap: 12px; }
    .bm-duty-tile {
        display: flex;
        align-items: flex-start;
        gap: 10px;
        padding: 14px;
        border-radius: 10px;
    }
    .bm-duty-tile.is-attendance { background: var(--tpl-green-soft); border: 1px solid #d1fae5; }
    .bm-duty-tile.is-monitoring { background: var(--tpl-amber-soft); border: 1px solid var(--tpl-amber-border); }
    .bm-duty-tile strong { font-size: .88rem; }
    .bm-duty-tile.is-attendance strong { color: var(--tpl-green); }
    .bm-duty-tile.is-monitoring strong { color: var(--tpl-amber); }
    .bm-duty-tile .bm-duty-desc { font-size: .78rem; color: var(--tpl-text-3); line-height: 1.45; margin-top: 2px; }
    .bm-duty-tile .badge { background: #fff; border: 1px solid var(--tpl-border); color: var(--tpl-text-3); font-weight: 500; }

    /* Form footer actions */
    .bm-form-actions { display: flex; flex-wrap: wrap; gap: 8px; align-items: center; }

    /* Mobile polish */
    @media (max-width: 575.98px) {
        .bm-card-body { padding: 14px; }
        .bm-form-actions .btn { flex: 1 1 auto; text-align: center; }
        .bm-page-head > a, .bm-page-head > .btn { width: 100%; text-align: center; }
    }
</style>
