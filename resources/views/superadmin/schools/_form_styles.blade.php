{{--
    Shared premium styles for the superadmin school create/edit forms.
    Mirrors the gen-*/tpl-* design language (soft cards, indigo accents,
    uppercase micro labels, sticky action bar). Include inside @section('css').
--}}
<style>
    /* ---- Buttons ---- */
    .sce-btn-ghost {
        background: #fff; color: #4b5563 !important;
        border: 1px solid #d1d5db; border-radius: 8px; padding: 8px 14px;
        transition: background-color .15s ease, border-color .15s ease;
    }
    .sce-btn-ghost:hover { background: #f9fafb; border-color: #9ca3af; }
    .sce-btn-primary {
        background: linear-gradient(135deg, var(--tpl-primary-2), var(--tpl-primary));
        color: #fff !important; border: none; font-weight: 600; border-radius: 8px;
        padding: 9px 22px; box-shadow: 0 2px 8px color-mix(in srgb, var(--tpl-primary) 30%, transparent);
        transition: box-shadow .15s ease, filter .15s ease;
    }
    .sce-btn-primary:hover { filter: brightness(1.06); box-shadow: 0 4px 14px color-mix(in srgb, var(--tpl-primary) 40%, transparent); }
    .sce-btn-secondary {
        background: #fff; color: var(--tpl-primary) !important; border: 1px solid var(--tpl-primary-border);
        font-weight: 600; border-radius: 8px; padding: 8px 16px;
        transition: background-color .15s ease, border-color .15s ease;
    }
    .sce-btn-secondary:hover { background: var(--tpl-primary-soft); border-color: var(--tpl-primary-border); }

    /* ---- Section cards ---- */
    .sce-section {
        background: #fff; border: 1px solid #e5e7eb; border-radius: 12px;
        margin-bottom: 14px; transition: box-shadow .18s ease, border-color .18s ease;
    }
    .sce-section:hover { border-color: var(--tpl-primary-border); box-shadow: 0 6px 20px rgba(17,24,39,.06); }
    .sce-section-head {
        display: flex; align-items: center; gap: 12px;
        padding: 13px 18px; border-bottom: 1px solid #f3f4f6;
    }
    .sce-ico {
        flex-shrink: 0; width: 34px; height: 34px; border-radius: 9px;
        background: var(--tpl-primary-soft); color: var(--tpl-primary); font-size: .92rem;
        display: inline-flex; align-items: center; justify-content: center;
    }
    .sce-step {
        flex-shrink: 0; width: 26px; height: 26px; border-radius: 999px;
        background: var(--tpl-primary-soft); color: var(--tpl-primary); font-weight: 700; font-size: 12.5px;
        display: inline-flex; align-items: center; justify-content: center;
    }
    .sce-section-title { font-size: .96rem; font-weight: 600; color: #111827; margin: 0; line-height: 1.25; }
    .sce-section-sub { font-size: .78rem; color: #6b7280; margin: 1px 0 0; line-height: 1.3; }
    .sce-section-body { padding: 16px 18px 8px; }
    .sce-section-body .form-group { margin-bottom: 14px; }

    /* ---- Inputs ---- */
    .sce-label {
        display: block; font-size: .72rem; font-weight: 700; color: #374151;
        text-transform: uppercase; letter-spacing: .03em; margin-bottom: 5px;
    }
    .sce-req { color: #dc2626; }
    .sce-input.form-control, .sce-select.form-control {
        border-radius: 8px; border-color: #d1d5db; height: calc(2.45rem + 2px);
        font-size: .9rem;
    }
    .sce-input.form-control:focus, .sce-select.form-control:focus {
        border-color: var(--tpl-primary-border); box-shadow: 0 0 0 3px color-mix(in srgb, var(--tpl-primary-2) 12%, transparent);
    }
    .sce-hint { display: block; font-size: .76rem; color: #6b7280; margin-top: 5px; line-height: 1.4; }
    .sce-hint b { color: #4b5563; }

    /* ---- Feature toggle rows ---- */
    .sce-toggle-row {
        display: flex; align-items: flex-start; justify-content: space-between; gap: 14px;
        padding: 12px 14px; background: #f9fafb; border: 1px solid #f3f4f6;
        border-radius: 10px; margin-bottom: 10px; transition: border-color .15s ease;
    }
    .sce-toggle-row:hover { border-color: var(--tpl-primary-soft); }
    .sce-toggle-name { font-size: .87rem; font-weight: 600; color: #111827; margin: 0 0 2px; }
    .sce-toggle-desc { font-size: .76rem; color: #6b7280; margin: 0; line-height: 1.45; }
    .sce-toggle-ctl { padding-top: 3px; }

    /* ---- Module restriction cards ---- */
    .sce-mod-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(230px, 1fr)); gap: 10px; }
    .sce-mod {
        position: relative; display: block; margin: 0; cursor: pointer;
        border: 1px solid #e5e7eb; border-radius: 10px; padding: 10px 12px 10px 40px;
        background: #fff; transition: border-color .15s ease, background-color .15s ease;
    }
    .sce-mod:hover { border-color: #d1d5db; }
    .sce-mod input { position: absolute; opacity: 0; pointer-events: none; }
    .sce-mod-box {
        position: absolute; left: 12px; top: 12px; width: 18px; height: 18px;
        border: 2px solid #d1d5db; border-radius: 5px; background: #fff;
        display: flex; align-items: center; justify-content: center;
        font-size: 10px; color: transparent; transition: all .15s ease;
    }
    .sce-mod input:checked ~ .sce-mod-box { background: #dc2626; border-color: #dc2626; color: #fff; }
    .sce-mod input:checked ~ .sce-mod-body .sce-mod-name { color: #b91c1c; }
    .sce-mod:has(input:checked) { border-color: #fca5a5; background: #fef2f2; }
    .sce-mod-name { font-size: .82rem; font-weight: 600; color: #374151; line-height: 1.3; display: block; }
    .sce-mod-warn {
        display: inline-block; margin-top: 3px; font-size: .66rem; font-weight: 600;
        color: #92400e; background: #fffbeb; border: 1px solid #fde68a;
        border-radius: 999px; padding: 1px 8px;
    }

    /* ---- Exclusive / premium section (custom domain) ---- */
    .sce-premium { border-color: #ddd6fe; position: relative; overflow: hidden; }
    .sce-premium::before {
        content: ''; position: absolute; top: 0; left: 0; right: 0; height: 3px;
        background: linear-gradient(90deg, var(--tpl-primary-2), #a855f7, #ec4899);
    }
    .sce-premium:hover { border-color: #c4b5fd; box-shadow: 0 6px 24px rgba(139,92,246,.12); }
    .sce-premium .sce-section-head { background: linear-gradient(180deg, #faf9ff, #fff); }
    .sce-premium .sce-ico { background: linear-gradient(135deg, var(--tpl-primary-2), #8b5cf6); color: #fff; }
    .sce-excl-badge {
        font-size: .58rem; font-weight: 800; letter-spacing: .7px; text-transform: uppercase;
        background: linear-gradient(90deg, var(--tpl-primary-2), #a855f7); color: #fff;
        border-radius: 999px; padding: 3px 10px; margin-left: 8px; vertical-align: 2px;
        box-shadow: 0 2px 6px rgba(139,92,246,.35); white-space: nowrap;
    }
    .sce-domain-group .input-group-text {
        background: var(--tpl-primary-soft); color: var(--tpl-primary); border-color: #d1d5db;
        border-radius: 8px 0 0 8px;
    }
    .sce-domain-group .form-control { border-radius: 0 8px 8px 0; }
    .sce-guide-btn {
        display: inline-flex; align-items: center; gap: 7px; width: 100%;
        justify-content: center; padding: 9px 12px; border-radius: 8px;
        background: linear-gradient(135deg, #f5f3ff, var(--tpl-primary-soft));
        border: 1px dashed #c4b5fd; color: #5b21b6 !important;
        font-weight: 600; font-size: .82rem; transition: all .15s ease;
    }
    .sce-guide-btn:hover { border-style: solid; background: #ede9fe; text-decoration: none; }

    /* ---- Sticky action bar ---- */
    .sce-actionbar {
        display: flex; flex-wrap: wrap; gap: 12px; align-items: center; justify-content: space-between;
        background: #fff; border: 1px solid #e5e7eb; border-radius: 10px; padding: 10px 18px;
        position: sticky; bottom: 10px; box-shadow: 0 6px 20px rgba(17,24,39,.1); z-index: 20;
    }
    .sce-actionbar-hint { font-size: .8rem; color: #6b7280; }
    @media (max-width: 767px) {
        .sce-actionbar { position: static; }
        .sce-actionbar .btn { width: 100%; }
        .sce-actionbar-hint { display: none; }
    }

    /* ---- Right rail ---- */
    .sce-side { position: sticky; top: 12px; }
    .sce-ov {
        background: #fff; border: 1px solid #e5e7eb; border-radius: 12px;
        margin-bottom: 14px; overflow: hidden;
    }
    .sce-ov-band {
        background: linear-gradient(135deg, var(--tpl-primary-soft), #f5f3ff);
        padding: 16px 16px 14px; display: flex; align-items: center; gap: 12px;
        border-bottom: 1px solid #f3f4f6;
    }
    .sce-ov-avatar {
        flex-shrink: 0; width: 52px; height: 52px; border-radius: 13px;
        background: linear-gradient(135deg, var(--tpl-primary-2), #8b5cf6); color: #fff;
        font-weight: 800; font-size: 1.25rem;
        display: flex; align-items: center; justify-content: center;
        box-shadow: 0 4px 10px color-mix(in srgb, var(--tpl-primary-2) 30%, transparent);
    }
    .sce-ov-avatar-img { background: #fff; border: 1px solid var(--tpl-primary-soft); box-shadow: 0 2px 8px color-mix(in srgb, var(--tpl-primary-2) 15%, transparent); padding: 4px; }
    .sce-ov-avatar-img img { max-width: 100%; max-height: 100%; object-fit: contain; border-radius: 8px; }
    .sce-ov-name { font-size: .95rem; font-weight: 700; color: #111827; line-height: 1.25; margin: 0; }
    .sce-ov-slug {
        display: inline-block; margin-top: 3px; font-size: .68rem; font-weight: 600;
        color: var(--tpl-primary); background: #fff; border: 1px solid var(--tpl-primary-soft);
        border-radius: 999px; padding: 1px 9px; font-family: SFMono-Regular, Consolas, monospace;
    }
    .sce-ov-body { padding: 8px 16px 12px; }
    .sce-ov-row {
        display: flex; align-items: center; justify-content: space-between; gap: 10px;
        padding: 8px 0; border-bottom: 1px dashed #f1f5f9; font-size: .8rem;
    }
    .sce-ov-row:last-child { border-bottom: 0; }
    .sce-ov-key { color: #6b7280; font-weight: 500; }
    .sce-ov-val { color: #111827; font-weight: 600; text-align: right; }
    .sce-chip {
        display: inline-flex; align-items: center; gap: 5px; font-size: .7rem; font-weight: 700;
        border-radius: 999px; padding: 2px 10px;
    }
    .sce-chip-green  { background: #ecfdf5; color: #047857; }
    .sce-chip-amber  { background: #fffbeb; color: #92400e; }
    .sce-chip-red    { background: #fef2f2; color: #b91c1c; }
    .sce-chip-gray   { background: #f3f4f6; color: #4b5563; }
    .sce-chip-indigo { background: var(--tpl-primary-soft); color: var(--tpl-primary-deep); }

    .sce-tips {
        background: #fff; border: 1px solid #e5e7eb; border-radius: 12px; padding: 14px 16px;
    }
    .sce-tips-title {
        font-size: .74rem; font-weight: 700; text-transform: uppercase; letter-spacing: .04em;
        color: #6b7280; margin-bottom: 10px;
    }
    .sce-tip { display: flex; gap: 10px; font-size: .78rem; color: #4b5563; line-height: 1.5; margin-bottom: 10px; }
    .sce-tip:last-child { margin-bottom: 0; }
    .sce-tip i { color: var(--tpl-primary-2); margin-top: 2px; flex-shrink: 0; }
    .sce-tip b { color: #111827; }

    /* ---- Segmented radio (billing period) ---- */
    .sce-seg { display: inline-flex; background: #f3f4f6; border-radius: 10px; padding: 4px; gap: 4px; }
    .sce-seg-opt { margin: 0; cursor: pointer; }
    .sce-seg-opt input { position: absolute; opacity: 0; pointer-events: none; }
    .sce-seg-opt span {
        display: inline-flex; align-items: center; gap: 7px;
        padding: 7px 20px; border-radius: 8px; font-size: .84rem; font-weight: 600;
        color: #6b7280; transition: all .15s ease;
    }
    .sce-seg-opt input:checked + span {
        background: #fff; color: var(--tpl-primary); box-shadow: 0 1px 4px rgba(17,24,39,.12);
    }

    /* ---- Restyle the legacy branding card to match ---- */
    #school-branding.card {
        border: 1px solid #e5e7eb !important; border-radius: 12px; box-shadow: none;
        transition: box-shadow .18s ease, border-color .18s ease;
    }
    #school-branding.card:hover { border-color: var(--tpl-primary-border); box-shadow: 0 6px 20px rgba(17,24,39,.06); }
    #school-branding > .card-header {
        background: #fff; border-bottom: 1px solid #f3f4f6; border-radius: 12px 12px 0 0 !important;
        border-top: 0 !important; padding: 13px 18px;
    }
    #school-branding .card-title { font-size: .96rem; font-weight: 600; color: #111827; }
    #school-branding .card-footer { background: #fff; border-radius: 0 0 12px 12px; }
</style>
