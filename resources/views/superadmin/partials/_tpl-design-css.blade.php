{{-- Shared tpl-* admin design language (lifted from superadmin/templates):
     soft cards, indigo accent, filter pills, ghost icon actions.
     Include once per screen via @section('css'). --}}
<style>
    .tpl-btn-designer {
        background: linear-gradient(135deg, var(--tpl-primary-2), var(--tpl-primary));
        color: #fff !important;
        border: none;
        font-weight: 600;
        border-radius: 8px;
        padding: 8px 18px;
        box-shadow: 0 2px 8px color-mix(in srgb, var(--tpl-primary) 30%, transparent);
        transition: box-shadow .15s ease, filter .15s ease;
    }
    .tpl-btn-designer:hover { filter: brightness(1.06); box-shadow: 0 4px 14px color-mix(in srgb, var(--tpl-primary) 40%, transparent); }
    .tpl-btn-ghost {
        background: #fff;
        color: #4b5563 !important;
        border: 1px solid #d1d5db;
        border-radius: 8px;
        padding: 8px 14px;
        transition: background-color .15s ease, border-color .15s ease;
    }
    .tpl-btn-ghost:hover { background: #f9fafb; border-color: #9ca3af; }

    .tpl-toolbar {
        display: flex;
        flex-wrap: wrap;
        gap: 10px;
        align-items: center;
        justify-content: space-between;
        background: #fff;
        border: 1px solid #e5e7eb;
        border-radius: 10px;
        padding: 10px 12px;
    }
    .tpl-pills { display: flex; gap: 6px; flex-wrap: wrap; }
    .tpl-pill {
        border: 1px solid #e5e7eb;
        background: #fff;
        color: #4b5563;
        border-radius: 999px;
        padding: 5px 14px;
        font-size: 13px;
        cursor: pointer;
        transition: background-color .15s ease, color .15s ease, border-color .15s ease;
    }
    .tpl-pill:hover { background: #f3f4f6; }
    .tpl-pill.active { background: var(--tpl-primary); border-color: var(--tpl-primary); color: #fff; }
    .tpl-pill-count {
        display: inline-block;
        background: rgba(0,0,0,.08);
        border-radius: 999px;
        padding: 0 7px;
        font-size: 11px;
        margin-left: 4px;
    }
    .tpl-pill.active .tpl-pill-count { background: rgba(255,255,255,.22); }

    .tpl-manage-card {
        background: #fff;
        border: 1px solid #e5e7eb;
        border-radius: 10px;
        overflow: hidden;
        transition: box-shadow .18s ease, border-color .18s ease;
    }
    .tpl-manage-card:hover { border-color: var(--tpl-primary-border); box-shadow: 0 6px 20px rgba(17, 24, 39, .08); }

    .tpl-type-chip {
        display: inline-block;
        font-size: .68rem;
        border-radius: 999px;
        padding: 1px 8px;
    }
    .tpl-type-chip.is-cat { background: var(--tpl-primary-soft); color: var(--tpl-primary-deep); }
    .tpl-type-chip.is-muted { background: #f3f4f6; color: #6b7280; }

    .tpl-card-actions { display: flex; gap: 2px; flex-shrink: 0; }
    .tpl-icon-btn {
        width: 30px;
        height: 30px;
        border: none;
        background: transparent;
        border-radius: 6px;
        color: #9ca3af;
        font-size: 12px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        cursor: pointer;
        transition: background-color .15s ease, color .15s ease;
    }
    .tpl-icon-btn:hover { background: var(--tpl-primary-soft); color: var(--tpl-primary); }
    .tpl-icon-btn.is-danger:hover { background: #fef2f2; color: #dc2626; }
    .tpl-icon-btn[disabled] { cursor: not-allowed; opacity: .5; }
    .tpl-icon-btn[disabled]:hover { background: transparent; color: #9ca3af; }

    /* Toggle switch (inline visibility) */
    .tpl-switch { position: relative; display: inline-block; width: 34px; height: 19px; flex-shrink: 0; }
    .tpl-switch input { opacity: 0; width: 0; height: 0; }
    .tpl-switch .slider {
        position: absolute;
        cursor: pointer;
        inset: 0;
        background: #d1d5db;
        border-radius: 999px;
        transition: background-color .15s ease;
    }
    .tpl-switch .slider:before {
        content: '';
        position: absolute;
        height: 15px;
        width: 15px;
        left: 2px;
        top: 2px;
        background: #fff;
        border-radius: 50%;
        transition: transform .15s ease;
        box-shadow: 0 1px 2px rgba(0,0,0,.2);
    }
    .tpl-switch input:checked + .slider { background: var(--tpl-primary); }
    .tpl-switch input:checked + .slider:before { transform: translateX(15px); }
</style>
