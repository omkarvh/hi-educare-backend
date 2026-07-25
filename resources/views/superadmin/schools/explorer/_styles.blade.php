{{-- Isolated Data Explorer styling — everything scoped under .dx-explorer / dx- prefix
     so it never bleeds into the rest of AdminLTE. --}}
<style>
.dx-explorer { --dx-border:#e3e6ea; --dx-head:#f4f6f9; }

/* phpMyAdmin-style two-pane layout: table list + main content */
.dx-layout { display:flex; gap:12px; align-items:flex-start; }
.dx-sidebar { flex:0 0 235px; max-width:235px; position:sticky; top:8px; }
.dx-main { flex:1 1 auto; min-width:0; } /* min-width:0 lets the table scroll horizontally */
@media (max-width:991px){ .dx-layout{ flex-direction:column; } .dx-sidebar{ position:static; max-width:100%; flex-basis:auto; width:100%; } }

/* Table-nav panel */
.dx-nav { background:#fff; border:1px solid var(--dx-border); border-radius:6px; overflow:hidden; box-shadow:0 1px 2px rgba(0,0,0,.04); }
.dx-nav-head { padding:6px 9px; border-bottom:1px solid var(--dx-border); background:var(--dx-head); font-size:11px; text-transform:uppercase; letter-spacing:.04em; color:#6c757d; display:flex; justify-content:space-between; align-items:center; }
.dx-nav-search { padding:6px; border-bottom:1px solid var(--dx-border); }
.dx-nav-search input { font-size:12px; height:28px; }
.dx-nav-list { max-height:calc(100vh - 215px); overflow-y:auto; }
.dx-nav-item { display:flex; align-items:center; gap:6px; padding:3px 9px; font-size:12px; color:#2b3a4a; text-decoration:none; border-bottom:1px solid #f3f5f7; white-space:nowrap; }
.dx-nav-item:hover { background:#f1f8ff; color:#0b5ed7; }
.dx-nav-item.active { background:#e7f5ec; border-left:3px solid #28a745; padding-left:6px; font-weight:600; color:#176c33; }
.dx-nav-name { flex:1 1 auto; overflow:hidden; text-overflow:ellipsis; }
.dx-nav-count { flex:0 0 auto; font-variant-numeric:tabular-nums; font-family:ui-monospace,Consolas,monospace; font-size:11px; color:#6c757d; }
.dx-dot { width:7px; height:7px; border-radius:50%; flex:0 0 auto; }
.dx-dot.tenant{ background:#6c757d; } .dx-dot.dependent{ background:#ffc107; }

/* Dense data table */
.dx-table { font-size:12px; margin-bottom:0; width:100%; }
.dx-table th, .dx-table td { padding:3px 8px !important; line-height:1.35; vertical-align:middle; max-width:340px; }
.dx-table thead th { position:sticky; top:0; z-index:3; background:var(--dx-head); white-space:nowrap; border-bottom:2px solid #d6dbe0; }
.dx-table thead th a { color:#3a4651; }
.dx-table tbody td { white-space:nowrap; overflow:hidden; text-overflow:ellipsis; }
.dx-table tbody tr:hover { background:#f1f8ff; }
.dx-num { text-align:right; font-variant-numeric:tabular-nums; font-family:ui-monospace,Consolas,monospace; }
.dx-null { color:#bcbcbc; font-style:italic; }
.dx-pk a { font-weight:600; }

/* Internal scroll container → less page scrolling, sticky header stays put */
.dx-scroll { max-height:calc(100vh - 235px); overflow:auto; border-top:1px solid var(--dx-border); }
.dx-scroll-tall { max-height:calc(100vh - 170px); }

/* Compact toolbar */
.dx-toolbar { display:flex; flex-wrap:wrap; gap:8px; align-items:center; justify-content:space-between; }
.dx-toolbar .form-control-sm { height:28px; font-size:12px; }
</style>
