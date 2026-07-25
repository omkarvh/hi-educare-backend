{{--
    Shared mobile-card styles for list pages AND report pages.
    Self-namespaced by the unique `ls-` class prefix (no ancestor needed), pushed once.
    Used by <x-list.shell> and by report views that convert their table to cards on mobile.
--}}
@once
@push('css')
<style>
    .ls-card { border:1px solid rgba(0,0,0,.09); border-radius:12px; background:#fff; padding:14px; margin-bottom:12px; }
    .ls-card:last-child { margin-bottom:0; }
    .ls-card-head { display:flex; justify-content:space-between; align-items:flex-start; gap:10px; margin-bottom:10px; }
    .ls-card-titlewrap { min-width:0; }
    .ls-card-title { font-weight:600; color:#212529; line-height:1.25; display:block; }
    .ls-card-sub { font-size:12px; color:#6c757d; display:block; white-space:nowrap; overflow:hidden; text-overflow:ellipsis; }
    .ls-card-meta { display:grid; grid-template-columns:1fr 1fr; gap:10px 12px; padding:11px 0; margin-bottom:11px; border-top:1px solid rgba(0,0,0,.06); border-bottom:1px solid rgba(0,0,0,.06); }
    .ls-card-meta .full { grid-column:1 / -1; }
    .ls-card-label { display:block; font-size:10px; text-transform:uppercase; letter-spacing:.03em; color:#adb5bd; margin-bottom:2px; }
    .ls-card-value { display:block; font-size:13px; font-weight:500; color:#343a40; word-break:break-word; }
    .ls-card-actions .btn { border-radius:8px; padding:10px; }
    .ls-empty { text-align:center; padding:2.5rem 1rem; color:#adb5bd; }
</style>
@endpush
@endonce
