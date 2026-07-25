<style>
    /* ===================== EXECUTIVE PRO X — DESIGN SYSTEM ===================== */
    :root {
        --ep-bg: #fdfaf3; /* Warmer cream background */ 
        --ep-card: #ffffff; --ep-border: #f0eeeb;
        --ep-text: #1a1a1a; --ep-muted: #8b8685; --ep-radius: 16px;
        --ep-shadow-sm: 0 1px 3px rgba(0,0,0,0.05), 0 1px 2px rgba(0,0,0,0.03);
        --ep-shadow-md: 0 4px 6px -1px rgba(0,0,0,0.08), 0 2px 4px -1px rgba(0,0,0,0.04);
        --ep-indigo: var(--tpl-primary-2); --ep-indigo-light: var(--tpl-primary-soft);
        --ep-emerald: #10b981; --ep-emerald-light: #d1fae5;
        --ep-amber: #f59e0b; --ep-amber-light: #fef3c7;
        --ep-rose: #f43f5e; --ep-rose-light: #ffe4e6;
        --ep-blue: #3b82f6; --ep-blue-light: #dbeafe;
    }

    /* Override AdminLTE Background and Fix Navbar Z-Index for Mobile Dropdowns */
    .content-wrapper { background-color: var(--ep-bg) !important; position: relative; z-index: 1; }
    .main-header { position: relative; z-index: 1050 !important; }

    .ep-title { font-size: 1.75rem; letter-spacing: -0.5px; color: var(--ep-text); }
    .ep-subtitle { font-size: 0.85rem; color: var(--ep-muted); font-weight: 500; }

    .ep-search-container { width: 100%; max-width: 350px; }
    .ep-search-group { background: #fff; border-radius: 50px; box-shadow: var(--ep-shadow-sm); border: 1px solid var(--ep-border); transition: all 0.2s; overflow: hidden; }
    .ep-search-group:focus-within { box-shadow: 0 0 0 3px var(--ep-indigo-light); border-color: var(--ep-indigo); }
    .ep-search-group .form-control { background: transparent; font-size: 0.9rem; padding: 12px 15px 12px 0; }
    .ep-search-group .form-control:focus { box-shadow: none; }

    .ep-card { background: var(--ep-card); border-radius: var(--ep-radius); border: 1px solid var(--ep-border); box-shadow: var(--ep-shadow-sm); transition: transform 0.2s, box-shadow 0.2s; }
    .ep-card-header { padding: 1.25rem 1.5rem; border-bottom: 1px solid var(--ep-border); background: transparent; }
    .ep-card-title { font-size: 1.05rem; font-weight: 700; letter-spacing: -0.3px; color: var(--ep-text); }
    .ep-card-body { padding: 1.5rem; }

    .ep-kpi-grid { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 10px; overflow: hidden; }
    @media (min-width: 576px) { .ep-kpi-grid { grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 12px; } }
    @media (min-width: 992px) { .ep-kpi-grid { grid-template-columns: repeat(4, minmax(0, 1fr)); gap: 12px; } }
    @media (min-width: 1400px) { .ep-kpi-grid { grid-template-columns: repeat(8, minmax(0, 1fr)); gap: 12px; } }

    .ep-kpi-card { padding: 0.7rem 0.85rem; border-radius: 10px; height: 100%; transition: all 0.3s cubic-bezier(0.25, 0.8, 0.25, 1); display: grid; grid-template-columns: 1fr auto; grid-template-rows: auto 1fr; align-items: end; position: relative; background: #fff; border: 1px solid var(--ep-border); box-shadow: var(--ep-shadow-sm); animation: epx-slide-up 0.5s ease-out backwards; }
    .ep-kpi-card:hover { transform: translateY(-4px); box-shadow: var(--ep-shadow-md); border-color: #e2e8f0; }

    .ep-kpi-header { grid-column: 2; grid-row: 1 / span 2; display: flex; flex-direction: column; align-items: flex-end; justify-content: flex-start; height: 100%; margin: 0; }
    .ep-kpi-icon-wrap { width: 30px; height: 30px; border-radius: 7px; display: flex; align-items: center; justify-content: center; font-size: 0.9rem; flex-shrink: 0; margin-bottom: 6px; }
    .ep-kpi-label { grid-column: 1; grid-row: 1; font-size: 0.6rem; font-weight: 700; color: var(--ep-muted); margin-bottom: 5px; line-height: 1.2; text-transform: uppercase; letter-spacing: 0.4px; align-self: start; }

    .ep-kpi-value { grid-column: 1; grid-row: 2; font-size: 1.25rem; font-weight: 800; letter-spacing: -0.5px; margin-bottom: 0; line-height: 1; color: var(--ep-text); }
    .ep-kpi-trend { font-size: 0.62rem; font-weight: 600; display: flex; align-items: center; gap: 3px; }
    .ep-kpi-trend.up { color: var(--ep-emerald); }
    .ep-kpi-trend.down { color: var(--ep-rose); }
    .ep-kpi-trend.neutral { color: var(--ep-muted); }
    
    /* Solid KPI Colors (Exact Match with Executive Pro) */
    .kpi-solid-navy { background-color: #172033; color: white; border: 1px solid #1f2d48; }
    .kpi-solid-navy .ep-kpi-label { color: #8ba1c5; }
    .kpi-solid-navy .ep-kpi-icon-wrap { background-color: rgba(255,255,255,0.08); }

    .kpi-solid-teal { background-color: #358183; color: white; border: 1px solid #3c9294; }
    .kpi-solid-teal .ep-kpi-label { color: #a1d1d3; }
    .kpi-solid-teal .ep-kpi-icon-wrap { background-color: rgba(0,0,0,0.15); }

    .kpi-solid-peach { background-color: #fca566; color: #2d3748; border: 1px solid #ffb27a; }
    .kpi-solid-peach .ep-kpi-label { color: #8a5720; }
    .kpi-solid-peach .ep-kpi-value { color: #2d3748; }
    .kpi-solid-peach .ep-kpi-icon-wrap { background-color: rgba(255,255,255,0.4); }

    .kpi-solid-rose { background-color: #d46a6f; color: white; border: 1px solid #df7378; }
    .kpi-solid-rose .ep-kpi-label { color: #f5c8cb; }
    .kpi-solid-rose .ep-kpi-icon-wrap { background-color: rgba(0,0,0,0.15); }

    .kpi-solid-maroon { background-color: #630c17; color: white; border: 1px solid #75101d; }
    .kpi-solid-maroon .ep-kpi-label { color: #f2aeb5; }
    .kpi-solid-maroon .ep-kpi-icon-wrap { background-color: rgba(0,0,0,0.2); }
    
    .kpi-solid-purple { background-color: #432668; color: white; border: 1px solid #4f2d7a; }
    .kpi-solid-purple .ep-kpi-label { color: #c4a9ef; }
    .kpi-solid-purple .ep-kpi-icon-wrap { background-color: rgba(255,255,255,0.1); }

    .kpi-solid-tan { background-color: #b88d60; color: white; border: 1px solid #c79a6a; }
    .kpi-solid-tan .ep-kpi-label { color: #f6e0cb; }
    .kpi-solid-tan .ep-kpi-icon-wrap { background-color: rgba(0,0,0,0.15); }

    .kpi-solid-cyan { background-color: #1e585f; color: white; border: 1px solid #23656d; }
    .kpi-solid-cyan .ep-kpi-label { color: #8ec3c9; }
    .kpi-solid-cyan .ep-kpi-icon-wrap { background-color: rgba(0,0,0,0.2); }


    .ep-kpi-card[class*="kpi-solid-"] .ep-kpi-value, 
    .ep-kpi-card[class*="kpi-solid-"] .ep-kpi-trend { color: white !important; }
    
    .ep-kpi-card.kpi-solid-peach .ep-kpi-value, 
    .ep-kpi-card.kpi-solid-peach .ep-kpi-trend { color: #2d3748 !important; }

    .ep-kpi-card[class*="kpi-solid-"] .ep-kpi-trend i { color: rgba(255,255,255,0.7); }
    .ep-kpi-card.kpi-solid-peach .ep-kpi-trend i { color: rgba(45,55,72,0.7); }

    .ds-critical-badge { position: absolute; top: -8px; right: -8px; background: #dc2626; color: white; font-size: 0.55rem; font-weight: 800; padding: 3px 8px; border-radius: 12px; letter-spacing: 0.5px; z-index: 5; white-space: nowrap; animation: ep-blink 2s infinite ease-in-out; border: 2px solid white; box-shadow: 0 2px 4px rgba(0,0,0,0.2); }

    @keyframes epx-slide-up { 0% { opacity: 0; transform: translateY(15px); } 100% { opacity: 1; transform: translateY(0); } }
    .ep-kpi-grid-item:nth-child(1) .ep-kpi-card { animation-delay: 0.05s; }
    .ep-kpi-grid-item:nth-child(2) .ep-kpi-card { animation-delay: 0.1s; }
    .ep-kpi-grid-item:nth-child(3) .ep-kpi-card { animation-delay: 0.15s; }
    .ep-kpi-grid-item:nth-child(4) .ep-kpi-card { animation-delay: 0.2s; }
    .ep-kpi-grid-item:nth-child(5) .ep-kpi-card { animation-delay: 0.25s; }
    .ep-kpi-grid-item:nth-child(6) .ep-kpi-card { animation-delay: 0.3s; }
    .ep-kpi-grid-item:nth-child(7) .ep-kpi-card { animation-delay: 0.35s; }
    .ep-kpi-grid-item:nth-child(8) .ep-kpi-card { animation-delay: 0.4s; }

    .bg-indigo-subtle { background: linear-gradient(135deg, var(--tpl-primary-soft), var(--tpl-primary-soft)); border-top: 4px solid var(--ep-indigo); }
    .bg-indigo-subtle .ep-kpi-icon { background: linear-gradient(135deg, var(--tpl-primary-2), var(--tpl-primary)); } .text-indigo { color: var(--ep-indigo); }
    .bg-emerald-subtle { background: linear-gradient(135deg, #ecfdf5, #d1fae5); border-top: 4px solid var(--ep-emerald); }
    .bg-emerald-subtle .ep-kpi-icon { background: linear-gradient(135deg, #10b981, #059669); } .text-emerald { color: var(--ep-emerald); }
    .bg-amber-subtle { background: linear-gradient(135deg, #fffbeb, #fef3c7); border-top: 4px solid var(--ep-amber); }
    .bg-amber-subtle .ep-kpi-icon { background: linear-gradient(135deg, #f59e0b, #d97706); } .text-amber { color: var(--ep-amber); }
    .bg-rose-subtle { background: linear-gradient(135deg, #fff1f2, #ffe4e6); border-top: 4px solid var(--ep-rose); }
    .bg-rose-subtle .ep-kpi-icon { background: linear-gradient(135deg, #f43f5e, #e11d48); } .text-rose { color: var(--ep-rose); }
    .text-cyan { color: #1e585f; }

    .ep-badge-live { background-color: var(--ep-rose); color: white; font-size: 0.65rem; padding: 3px 6px; border-radius: 4px; font-weight: 700; letter-spacing: 0.5px; }

    .ep-action-grid { display: flex; flex-wrap: wrap; gap: 12px; }
    
    .ep-action-card { flex: 0 0 calc(50% - 6px); background: #fff; border: 1px solid var(--ep-border); border-radius: 12px; padding: 15px 10px; display: flex; flex-direction: column; align-items: center; justify-content: center; text-align: center; text-decoration: none !important; transition: all 0.2s ease; box-shadow: 0 1px 2px rgba(0,0,0,0.02); min-height: 110px; }
    @media (min-width: 576px) { .ep-action-grid { gap: 14px; } .ep-action-card { flex: 0 0 135px; } }
    
    .ep-action-card:hover { transform: translateY(-3px); box-shadow: var(--ep-shadow-md); border-color: #cbd5e1; }
    
    .ep-ac-icon-wrap { width: 46px; height: 46px; border-radius: 10px; display: flex; align-items: center; justify-content: center; font-size: 1.3rem; margin-bottom: 10px; transition: transform 0.2s; }
    .ep-action-card:hover .ep-ac-icon-wrap { transform: scale(1.05); }
    
    .ep-ac-text { font-size: 0.75rem; font-weight: 600; color: var(--ep-text); line-height: 1.3; }

    /* Action Card Colors */
    .ac-blue .ep-ac-icon-wrap { background: #eff6ff; color: #3b82f6; } .ac-blue:hover { border-color: #bfdbfe; }
    .ac-green .ep-ac-icon-wrap { background: #ecfdf5; color: #10b981; } .ac-green:hover { border-color: #a7f3d0; }
    .ac-pink .ep-ac-icon-wrap { background: #fdf2f8; color: #ec4899; } .ac-pink:hover { border-color: #fbcfe8; }
    .ac-amber .ep-ac-icon-wrap { background: #fffbeb; color: #f59e0b; } .ac-amber:hover { border-color: #fde68a; }
    .ac-purple .ep-ac-icon-wrap { background: #faf5ff; color: #a855f7; } .ac-purple:hover { border-color: #e9d5ff; }
    .ac-red .ep-ac-icon-wrap { background: #fef2f2; color: #ef4444; } .ac-red:hover { border-color: #fecaca; }
    .ac-teal .ep-ac-icon-wrap { background: #f0fdfa; color: #14b8a6; } .ac-teal:hover { border-color: #99f6e4; }

    .ep-btn-subtle { background: #f3f4f6; border-color: #f3f4f6; color: #4b5563; font-weight: 600; font-size: 0.8rem; border-radius: 8px; padding: 6px 14px; }
    .ep-btn-subtle:hover { background: #e5e7eb; color: #111827; }
    .ep-btn-primary { background: var(--ep-indigo); border-color: var(--ep-indigo); font-weight: 600; border-radius: 8px; }
    .ep-btn-primary:hover { background: var(--tpl-primary); border-color: var(--tpl-primary); }

    .ep-feed-container { height: 300px; overflow-y: auto; padding: 0.5rem 0; }
    .ep-feed-item { padding: 12px 1.5rem; border-left: 4px solid transparent; display: flex; align-items: flex-start; transition: background 0.2s; }
    .ep-feed-item:hover { background: #fafaf8; }
    .ep-feed-success { border-left-color: var(--ep-emerald); } .ep-feed-info { border-left-color: var(--ep-blue); }
    .ep-feed-time { font-family: monospace; font-size: 0.75rem; color: var(--ep-muted); min-width: 65px; margin-top: 2px; }
    .ep-feed-msg { font-size: 0.85rem; color: var(--ep-text); line-height: 1.4; flex: 1; }

    .ep-timeline { position: relative; padding-left: 1rem; }
    .ep-timeline::before { content: ''; position: absolute; left: 1.3rem; top: 0; bottom: 0; width: 2px; background: var(--ep-border); }
    .ep-timeline-item { position: relative; margin-bottom: 1.25rem; } .ep-timeline-item:last-child { margin-bottom: 0; }
    .ep-timeline-marker { position: absolute; left: 0; top: 4px; width: 10px; height: 10px; border-radius: 50%; border: 2px solid white; box-shadow: 0 0 0 2px var(--ep-emerald); }
    .ep-timeline-content { padding-left: 1.5rem; }

    .ep-avatar-lg { width: 80px; height: 80px; border-radius: 50%; object-fit: cover; }
    .ep-avatar-md { width: 48px; height: 48px; border-radius: 50%; object-fit: cover; }
    .ep-notice-item { background: #f8f9fa; border-radius: 12px; border: 1px solid var(--ep-border); }

    .blink-soft { animation: ep-blink 2s infinite ease-in-out; }
    @keyframes ep-blink { 0%, 100% { opacity: 1; } 50% { opacity: 0.5; } }
    .ep-feed-container::-webkit-scrollbar, .ep-card-body::-webkit-scrollbar { width: 6px; }
    .ep-feed-container::-webkit-scrollbar-thumb, .ep-card-body::-webkit-scrollbar-thumb { background: #e5e7eb; border-radius: 10px; }

    /* ===================== MODULE INTELLIGENCE ===================== */
    .epx-section { margin-bottom: 18px; }
    .epx-section-head { display: flex; align-items: center; justify-content: space-between; margin: 0 2px 10px; }
    .epx-section-title { font-size: 0.72rem; font-weight: 800; letter-spacing: 1.2px; color: var(--ep-muted); }
    .epx-section-meta { font-size: 0.68rem; font-weight: 600; color: #c2bdba; }

    /* Even, full-width distribution: fixed columns per breakpoint, equal heights */
    .epx-module-grid { display: grid; gap: 16px; align-items: stretch; grid-template-columns: repeat(4, minmax(0, 1fr)); }
    .epx-grid-core { grid-template-columns: repeat(3, minmax(0, 1fr)); }
    @media (max-width: 1399px) { .epx-module-grid { grid-template-columns: repeat(3, minmax(0, 1fr)); } }
    @media (max-width: 991px)  { .epx-module-grid, .epx-grid-core { grid-template-columns: repeat(2, minmax(0, 1fr)); } }
    @media (max-width: 575px)  { .epx-module-grid, .epx-grid-core { grid-template-columns: 1fr; } }

    .epx-rich-card {
        background: #fff; border: 1px solid var(--ep-border); border-radius: 14px;
        display: flex; flex-direction: column; overflow: hidden; position: relative; height: 100%;
        box-shadow: var(--ep-shadow-sm); transition: transform 0.2s, box-shadow 0.2s;
    }
    .epx-rich-card:hover { transform: translateY(-2px); box-shadow: var(--ep-shadow-hover); }

    .epx-rc-head { display: flex; align-items: center; padding: 13px 16px 11px; gap: 10px; border-bottom: 1px solid var(--ep-border); background: var(--acc-tint, #f8fafc); }
    .epx-mc-icon { width: 34px; height: 34px; border-radius: 9px; display: flex; align-items: center; justify-content: center; font-size: 0.95rem; color: #fff; flex-shrink: 0; background: var(--acc, #94a3b8); box-shadow: 0 3px 6px -2px var(--acc, #94a3b8); }
    .epx-mc-title { font-size: 0.92rem; font-weight: 700; margin: 0; color: var(--ep-text); flex: 1; letter-spacing: -0.2px; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
    .epx-rc-view { font-size: 0.72rem; font-weight: 700; color: var(--ep-indigo); text-decoration: none; white-space: nowrap; }
    .epx-rc-view:hover { color: var(--tpl-primary); text-decoration: none; }
    .epx-drag-handle { cursor: grab; color: #cbd5e1; font-size: 0.85rem; display: none; }
    .epx-toggle-btn { background: none; border: none; color: #cbd5e1; font-size: 0.8rem; padding: 4px 6px; border-radius: 6px; display: none; }
    .epx-toggle-btn:hover { color: var(--ep-rose); background: #fff1f2; }

    .epx-rc-body { padding: 14px 16px; flex: 1; min-height: 168px; }
    .epx-rc-foot { display: flex; flex-wrap: wrap; gap: 6px; padding: 0 16px 14px; }
    .epx-mini-link { display: inline-flex; align-items: center; gap: 5px; font-size: 0.7rem; font-weight: 600; color: #475569; background: #f1f5f9; border: 1px solid #e2e8f0; border-radius: 7px; padding: 4px 8px; text-decoration: none; max-width: 100%; }
    .epx-mini-link span { overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
    .epx-mini-link:hover { background: var(--tpl-primary-soft); color: var(--ep-indigo); border-color: var(--tpl-primary-border); text-decoration: none; }

    /* Skeleton */
    .epx-skel-rich { display: grid; grid-template-columns: repeat(4, 1fr); gap: 8px; }
    .epx-skel-rich span { height: 46px; border-radius: 9px; background: linear-gradient(90deg, #f1f5f9 25%, #e2e8f0 50%, #f1f5f9 75%); background-size: 200% 100%; animation: epx-shimmer 1.3s infinite; }
    @keyframes epx-shimmer { 0% { background-position: 200% 0; } 100% { background-position: -200% 0; } }

    /* KPI strip inside cards */
    .epx-kpis { display: grid; gap: 8px; margin-bottom: 12px; }
    .epx-kpis.cols-2 { grid-template-columns: repeat(2, 1fr); }
    .epx-kpis.cols-3 { grid-template-columns: repeat(3, 1fr); }
    .epx-kpis.cols-4 { grid-template-columns: repeat(4, 1fr); }
    .epx-kpi { background: #f8fafc; border-radius: 9px; padding: 8px 6px; text-align: center; }
    .epx-kpi-v { font-size: 1.05rem; font-weight: 800; line-height: 1.05; letter-spacing: -0.5px; color: var(--ep-text); word-break: break-word; }
    .epx-kpi-l { font-size: 0.58rem; font-weight: 700; text-transform: uppercase; letter-spacing: 0.3px; color: var(--ep-muted); margin-top: 3px; line-height: 1.1; }

    /* Progress bars */
    .epx-bar-wrap { margin: 4px 0 2px; }
    .epx-bar-head { display: flex; justify-content: space-between; font-size: 0.72rem; font-weight: 600; color: var(--ep-muted); margin-bottom: 5px; }
    .epx-bar { height: 8px; border-radius: 6px; background: #eef0f2; overflow: hidden; }
    .epx-bar-fill { height: 100%; border-radius: 6px; transition: width 0.5s ease; }
    .epx-gline { display: flex; justify-content: space-between; font-size: 0.74rem; color: var(--ep-text); margin-bottom: 4px; }
    .epx-gline b { font-weight: 800; }

    /* Mini tables / lists */
    .epx-list-title { font-size: 0.62rem; font-weight: 800; text-transform: uppercase; letter-spacing: 0.5px; color: var(--ep-muted); margin: 8px 0 6px; }
    .epx-minitable { display: flex; flex-direction: column; }
    .epx-row { display: flex; align-items: center; gap: 8px; padding: 7px 0; border-bottom: 1px dashed var(--ep-border); font-size: 0.8rem; }
    .epx-row:last-child { border-bottom: 0; }
    .epx-row-name { font-weight: 600; color: var(--ep-text); white-space: nowrap; overflow: hidden; text-overflow: ellipsis; flex: 1; min-width: 0; }
    .epx-row-meta { font-size: 0.72rem; color: var(--ep-muted); white-space: nowrap; }
    .epx-row-amt { font-weight: 800; color: var(--ep-text); white-space: nowrap; margin-left: auto; }

    .epx-tbl { display: flex; flex-direction: column; }
    .epx-tbl-h, .epx-tbl-r { display: grid; align-items: center; gap: 6px; padding: 6px 0; }
    .epx-tbl-h { font-size: 0.6rem; font-weight: 800; text-transform: uppercase; letter-spacing: 0.4px; color: var(--ep-muted); border-bottom: 1px solid var(--ep-border); }
    .epx-tbl-r { font-size: 0.8rem; border-bottom: 1px dashed var(--ep-border); }
    .epx-tbl-r:last-child { border-bottom: 0; }
    .epx-tbl-h span:not(:first-child), .epx-tbl-r span:not(:first-child) { text-align: center; }
    .epx-tbl.t-cls  .epx-tbl-h, .epx-tbl.t-cls  .epx-tbl-r { grid-template-columns: 2.2fr 1fr 1fr 1fr; }
    .epx-tbl.t-dept .epx-tbl-h, .epx-tbl.t-dept .epx-tbl-r { grid-template-columns: 2.2fr 1fr 1fr 1fr; }
    .epx-tbl.t-pass .epx-tbl-h, .epx-tbl.t-pass .epx-tbl-r { grid-template-columns: 2fr 1fr 1fr; }

    /* Income/Expense split */
    .epx-split { display: grid; grid-template-columns: 1fr 1fr; gap: 8px; }
    .epx-split-cell { border-radius: 9px; padding: 9px 10px; text-align: center; }
    .epx-split-cell small { font-size: 0.6rem; font-weight: 700; text-transform: uppercase; color: var(--ep-muted); }

    /* Badges, dots, alerts */
    .epx-badge { font-size: 0.62rem; font-weight: 800; padding: 2px 8px; border-radius: 20px; white-space: nowrap; }
    .epx-dot { display: inline-block; width: 8px; height: 8px; border-radius: 50%; margin-right: 7px; vertical-align: middle; }
    .epx-alert { margin-top: 10px; padding: 8px 11px; border-radius: 9px; font-size: 0.74rem; font-weight: 600; line-height: 1.35; }
    .epx-a-success { background: #ecfdf5; color: #047857; } .epx-a-warning { background: #fffbeb; color: #b45309; }
    .epx-a-danger { background: #fef2f2; color: #b91c1c; } .epx-a-info { background: #eff6ff; color: #1d4ed8; }
    .epx-empty { text-align: center; color: var(--ep-muted); font-size: 0.78rem; padding: 14px 0; }
    .epx-strong { font-weight: 800; } .epx-muted { color: var(--ep-muted); font-size: 0.72rem; }

    /* In-card tabs */
    .epx-tabs { display: flex; gap: 4px; background: #f1f5f9; border-radius: 9px; padding: 3px; margin-bottom: 12px; }
    .epx-tab { flex: 1; border: 0; background: transparent; font-size: 0.72rem; font-weight: 700; color: var(--ep-muted); padding: 5px 6px; border-radius: 7px; cursor: pointer; transition: all 0.15s; }
    .epx-tab.active { background: #fff; color: var(--ep-text); box-shadow: var(--ep-shadow-sm); }
    .epx-pane { display: none; }
    .epx-pane.active { display: block; animation: epx-fade 0.2s ease; }
    @keyframes epx-fade { from { opacity: 0; } to { opacity: 1; } }

    /* Tone helpers */
    .epx-t-default { color: var(--ep-text); } .epx-t-success { color: #059669; } .epx-t-warning { color: #d97706; }
    .epx-t-danger { color: #dc2626; } .epx-t-info { color: #2563eb; } .epx-t-rose { color: #e11d48; } .epx-t-purple { color: #7c3aed; }
    .epx-bar-fill.epx-t-success { background: #10b981; } .epx-bar-fill.epx-t-warning { background: #f59e0b; }
    .epx-bar-fill.epx-t-danger { background: #ef4444; } .epx-bar-fill.epx-t-info { background: #3b82f6; }
    .epx-bar-fill.epx-t-purple { background: #8b5cf6; } .epx-bar-fill.epx-t-rose { background: #f43f5e; } .epx-bar-fill.epx-t-default { background: #94a3b8; }
    .epx-badge.epx-t-success { background: #d1fae5; color: #047857; } .epx-badge.epx-t-warning { background: #fef3c7; color: #b45309; }
    .epx-badge.epx-t-danger { background: #fee2e2; color: #b91c1c; } .epx-badge.epx-t-info { background: #dbeafe; color: #1d4ed8; }
    .epx-badge.epx-t-default { background: #e5e7eb; color: #4b5563; }
    .epx-dot.epx-t-success { background: #10b981; } .epx-dot.epx-t-warning { background: #f59e0b; } .epx-dot.epx-t-danger { background: #ef4444; }
    .epx-dot.epx-t-info { background: #3b82f6; } .epx-dot.epx-t-default { background: #94a3b8; }
    .epx-t-success-bg { background: #ecfdf5; } .epx-t-danger-bg { background: #fef2f2; }

    /* Accent variants — colored icon + lightly tinted header */
    .epx-accent-navy   { --acc: #2a3854; --acc-tint: #eef1f7; }
    .epx-accent-teal   { --acc: #358183; --acc-tint: #e9f3f3; }
    .epx-accent-rose   { --acc: #d6535b; --acc-tint: #fdeef0; }
    .epx-accent-maroon { --acc: #8c1322; --acc-tint: #f8ecee; }
    .epx-accent-purple { --acc: #5c358f; --acc-tint: #f1ecf8; }
    .epx-accent-cyan   { --acc: #1e7d86; --acc-tint: #e8f3f4; }
    .epx-accent-amber  { --acc: #d97706; --acc-tint: #fdf4e7; }
    .epx-accent-tan    { --acc: #b88d60; --acc-tint: #f7f1e9; }

    /* Customize mode */
    .epx-rich-card.epx-hidden { display: none; }
    .epx-dashboard.epx-customizing .epx-rich-card.epx-hidden { display: flex; opacity: 0.5; filter: grayscale(0.7); }
    .epx-dashboard.epx-customizing .epx-drag-handle,
    .epx-dashboard.epx-customizing .epx-toggle-btn { display: inline-block; }
    .epx-dashboard.epx-customizing .epx-rich-card { border-style: dashed; }
    .epx-dashboard.epx-customizing .epx-rc-view { pointer-events: none; opacity: 0.4; }
    .epx-sortable-ghost { opacity: 0.4; background: var(--tpl-primary-soft); }
    .epx-sortable-fallback { opacity: 0.85; box-shadow: 0 12px 28px rgba(0,0,0,0.18); transform: rotate(1.5deg); z-index: 99999 !important; pointer-events: none; }

    /* Lower widgets — customizable (chart, feed, quick actions, events, etc.) */
    .epx-widget { position: relative; }
    .epx-wg-tools { position: absolute; top: 10px; right: 10px; z-index: 20; display: none; gap: 2px; background: rgba(255,255,255,0.96); border: 1px solid var(--ep-border); border-radius: 8px; padding: 3px 4px; box-shadow: var(--ep-shadow-md); }
    .epx-dashboard.epx-customizing .epx-wg-tools { display: inline-flex; }
    .epx-wg-handle { cursor: grab; color: #94a3b8; font-size: 0.85rem; padding: 2px 5px; }
    .epx-wg-toggle { background: none; border: 0; color: #94a3b8; font-size: 0.8rem; padding: 2px 6px; border-radius: 6px; }
    .epx-wg-toggle:hover { color: var(--ep-rose); background: #fff1f2; }
    .epx-widget-hidden { display: none; }
    .epx-dashboard.epx-customizing .epx-widget-hidden { display: block; opacity: 0.5; filter: grayscale(0.7); }
    .epx-dashboard.epx-customizing .epx-widget { outline: 2px dashed #d1d5db; outline-offset: -3px; border-radius: 16px; }

    /* Universal Dashboard Grid System */
    .epx-universal-grid { display: grid; grid-template-columns: 1fr; gap: 20px; align-items: start; }
    .epx-span-4, .epx-span-5, .epx-span-7, .epx-span-12 { grid-column: span 1; width: 100%; }
    
    @media (min-width: 768px) {
        .epx-universal-grid { grid-template-columns: repeat(2, 1fr); }
        .epx-span-4, .epx-span-5, .epx-span-7, .epx-span-12 { grid-column: span 2; }
    }
    @media (min-width: 1200px) {
        .epx-universal-grid { grid-template-columns: repeat(12, 1fr); }
        .epx-span-4 { grid-column: span 4; } /* Fits 3 per row (Modules) */
        .epx-span-5 { grid-column: span 5; } /* Right Column Widgets */
        .epx-span-7 { grid-column: span 7; } /* Left Column Widgets */
        .epx-span-12 { grid-column: span 12; }
    }
    .epx-dashboard.epx-customizing .epx-universal-grid > .epx-hidden, 
    .epx-dashboard.epx-customizing .epx-universal-grid > .epx-widget-hidden { display: block; opacity: 0.5; filter: grayscale(0.7); }
    .epx-dashboard.epx-customizing .epx-universal-grid > div { outline: 2px dashed #cbd5e1; outline-offset: -2px; border-radius: 16px; transition: outline 0.2s; }
    .epx-dashboard.epx-customizing .epx-universal-grid > div:hover { outline-color: var(--ep-indigo); }
</style>
