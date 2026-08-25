{{-- Shared premium design language for the Website Builder CMS.
     Mirrors the certificate `tpl-*` system (indigo #4f46e5, soft cards,
     rounded pills, ghost icon buttons). Include inside @section('css'). --}}
<style>
    :root{
        --swb-indigo:var(--tpl-primary); --swb-indigo-2:var(--tpl-primary-2); --swb-indigo-soft:var(--tpl-primary-soft); --swb-indigo-border:var(--tpl-primary-border);
        --swb-ink:#111827; --swb-body:#374151; --swb-muted:#6b7280; --swb-faint:#9ca3af;
        --swb-border:#e5e7eb; --swb-border-2:#f3f4f6; --swb-bg:#f9fafb;
    }
    .swb-wrap{ }
    /* Page header */
    .swb-page-head h1{font-size:1.55rem;font-weight:700;color:var(--swb-ink);margin:0}
    .swb-page-head p{color:var(--swb-muted);margin:0}

    /* Buttons */
    .swb-btn{background:linear-gradient(135deg,var(--swb-indigo-2),var(--swb-indigo));color:#fff !important;border:none;font-weight:600;border-radius:8px;padding:8px 18px;box-shadow:0 2px 8px color-mix(in srgb, var(--tpl-primary) 30%, transparent);transition:box-shadow .15s ease,filter .15s ease;display:inline-flex;align-items:center;gap:6px}
    .swb-btn:hover{filter:brightness(1.06);box-shadow:0 4px 14px color-mix(in srgb, var(--tpl-primary) 40%, transparent);color:#fff !important}
    .swb-btn-ghost{background:#fff;color:#4b5563 !important;border:1px solid #d1d5db;border-radius:8px;padding:8px 14px;transition:.15s;display:inline-flex;align-items:center;gap:6px}
    .swb-btn-ghost:hover{background:#f9fafb;border-color:#9ca3af}

    /* Cards */
    .swb-card{background:#fff;border:1px solid var(--swb-border);border-radius:12px;overflow:hidden;transition:box-shadow .18s ease,border-color .18s ease}
    .swb-card:hover{border-color:var(--swb-indigo-border);box-shadow:0 6px 20px rgba(17,24,39,.08)}
    .swb-card-pad{padding:20px}
    .swb-card-head{padding:16px 20px;border-bottom:1px solid var(--swb-border-2);display:flex;align-items:center;justify-content:space-between}
    .swb-card-head h3{font-size:1rem;font-weight:700;color:var(--swb-ink);margin:0}
    .swb-card-foot{padding:12px 20px;border-top:1px solid var(--swb-border-2);text-align:right}

    /* Stat tiles (replace AdminLTE small-box) */
    .swb-stats{display:grid;grid-template-columns:repeat(auto-fit,minmax(190px,1fr));gap:16px}
    .swb-stat{background:#fff;border:1px solid var(--swb-border);border-radius:12px;padding:18px 20px;display:flex;align-items:center;gap:16px;transition:.18s;text-decoration:none}
    .swb-stat:hover{border-color:var(--swb-indigo-border);box-shadow:0 6px 20px rgba(17,24,39,.08)}
    .swb-stat-ic{width:46px;height:46px;border-radius:11px;display:grid;place-items:center;font-size:1.15rem;background:var(--swb-indigo-soft);color:var(--swb-indigo);flex-shrink:0}
    .swb-stat-num{font-size:1.5rem;font-weight:800;color:var(--swb-ink);line-height:1}
    .swb-stat-lbl{color:var(--swb-muted);font-size:.85rem}

    /* Toolbar + pills */
    .swb-toolbar{display:flex;flex-wrap:wrap;gap:10px;align-items:center;justify-content:space-between;background:#fff;border:1px solid var(--swb-border);border-radius:12px;padding:12px 14px}
    .swb-pill{border:1px solid var(--swb-border);background:#fff;color:#4b5563;border-radius:999px;padding:5px 14px;font-size:13px;cursor:pointer;transition:.15s}
    .swb-pill:hover{background:#f3f4f6}
    .swb-pill.active{background:var(--swb-indigo);border-color:var(--swb-indigo);color:#fff}

    /* Chips */
    .swb-chip{display:inline-block;font-size:.68rem;border-radius:999px;padding:2px 9px;font-weight:600}
    .swb-chip-green{background:#ecfdf5;color:#047857}
    .swb-chip-gray{background:#f3f4f6;color:#6b7280}
    .swb-chip-indigo{background:var(--swb-indigo-soft);color:var(--swb-indigo)}
    .swb-chip-amber{background:#fffbeb;color:#b45309}

    /* Ghost icon buttons */
    .swb-icon-btn{width:32px;height:32px;border:none;background:transparent;border-radius:7px;color:var(--swb-faint);font-size:13px;display:inline-flex;align-items:center;justify-content:center;cursor:pointer;transition:.15s;text-decoration:none}
    .swb-icon-btn:hover{background:var(--swb-indigo-soft);color:var(--swb-indigo)}
    .swb-icon-btn.is-danger:hover{background:#fef2f2;color:#dc2626}

    /* Status banner */
    .swb-banner{background:#fff;border:1px solid var(--swb-border);border-left:4px solid var(--swb-indigo);border-radius:12px;padding:18px 22px}
    .swb-banner.is-live{border-left-color:#059669}
    .swb-banner.is-off{border-left-color:#d97706}
    .swb-badge{display:inline-block;padding:3px 11px;border-radius:999px;font-size:.72rem;font-weight:700}
    .swb-badge-live{background:#ecfdf5;color:#047857}
    .swb-badge-off{background:#fffbeb;color:#b45309}
    .swb-badge-mode{background:var(--swb-indigo-soft);color:var(--swb-indigo)}

    /* Section builder rows */
    .swb-srow{background:#fff;border:1px solid var(--swb-border);border-radius:10px;padding:14px 16px;margin-bottom:10px;display:flex;align-items:center;justify-content:space-between;transition:.15s}
    .swb-srow:hover{border-color:var(--swb-indigo-border);box-shadow:0 4px 14px rgba(17,24,39,.06)}
    .swb-srow.dragging{opacity:.4}
    .swb-grip{cursor:grab;color:var(--swb-faint)}
    .swb-srow-type{font-weight:700;color:var(--swb-ink)}

    /* Design/variant tiles */
    .swb-variant{display:block;border:1.5px solid var(--swb-border);border-radius:10px;padding:14px;cursor:pointer;transition:.15s;background:#fff}
    .swb-variant:hover{border-color:var(--swb-indigo-border)}
    .swb-variant.selected{border-color:var(--swb-indigo);background:var(--swb-indigo-soft)}

    /* Empty state */
    .swb-empty{text-align:center;padding:56px 20px;color:var(--swb-muted)}
    .swb-empty i{font-size:2.6rem;color:#d1d5db;margin-bottom:12px}

    /* Form niceties */
    .swb-card .form-control{border-radius:8px}
    .swb-card label{font-weight:600;color:var(--swb-body);font-size:.88rem}

    /* Module tab bar — shared by every website screen so the ten pages read as
       one product. Scrolls horizontally on narrow viewports rather than wrapping
       into a ragged block. */
    .swb-tabs{display:flex;align-items:stretch;gap:0 20px;border-bottom:1px solid var(--swb-border);margin-bottom:22px;overflow-x:auto;-webkit-overflow-scrolling:touch}
    .swb-tabs::-webkit-scrollbar{height:0}
    .swb-tab{padding:10px 4px;color:var(--swb-muted);font-weight:500;font-size:.9rem;text-decoration:none;position:relative;display:flex;align-items:center;white-space:nowrap}
    .swb-tab:hover{color:var(--swb-indigo);text-decoration:none}
    .swb-tab.active{color:var(--swb-indigo);font-weight:600}
    .swb-tab.active::after{content:'';position:absolute;bottom:-1px;left:0;right:0;height:2px;background:var(--swb-indigo)}
    .swb-tab i{margin-right:6px}
</style>
