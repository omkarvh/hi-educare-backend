@extends('adminlte::page')

@section('title', 'Content Safety (NSFW)')

@section('content_header')
    <h1 class="m-0"><i class="fas fa-shield-alt text-danger mr-2"></i>Content Safety</h1>
@stop

@section('css')
<link rel="stylesheet" href="{{ asset('local-cdn-cache/cdnjs-cloudflare-com-toastr.min.css') }}">
<style>
    .ns-stat { border:1px solid #e2e8f0; border-radius:12px; background:#fff; padding:16px 18px; }
    .ns-stat .num { font-size:1.7rem; font-weight:800; line-height:1; }
    .ns-stat .lbl { font-size:.75rem; text-transform:uppercase; letter-spacing:.04em; color:#94a3b8; margin-top:6px; }

    .ns-review-card { border:1px solid #e2e8f0; border-radius:12px; overflow:hidden; background:#fff; }
    .ns-thumb-wrap { position:relative; aspect-ratio:1/1; background:#0f172a; display:flex; align-items:center; justify-content:center; }
    .ns-thumb-wrap img { width:100%; height:100%; object-fit:cover; filter:blur(22px); transition:filter .15s; }
    .ns-thumb-wrap img.revealed { filter:none; }
    .ns-cover { position:absolute; inset:0; display:flex; flex-direction:column; align-items:center; justify-content:center; color:#cbd5e1; cursor:pointer; text-align:center; padding:10px; background:rgba(15,23,42,.55); }
    .ns-cover i { font-size:1.6rem; margin-bottom:6px; }
    .ns-score-pill { position:absolute; top:8px; right:8px; background:#dc2626; color:#fff; font-weight:800; font-size:.72rem; padding:2px 8px; border-radius:999px; z-index:2; }
    .ns-review-body { padding:10px 12px; }
    .ns-review-body .meta { font-size:.78rem; color:#64748b; }
    .ns-flag-badge { font-size:.7rem; }
</style>
@stop

@section('content')

{{-- Legal / scope banner (must stay visible) --}}
<div class="alert alert-warning">
    <i class="fas fa-exclamation-triangle mr-1"></i>
    This is a <strong>first-line adult-content filter</strong> with human review — it is
    <strong>not</strong> CSAM detection and does not satisfy legal reporting duties.
    Suspected child-abuse material must be handled via a specialised service (PhotoDNA/Thorn) and reported to the authorities.
    Flagged thumbnails are <strong>blurred by default</strong>; revealing one is logged.
</div>

{{-- Enable + engine status --}}
<div class="row">
    <div class="col-md-6 mb-3">
        <div class="ns-stat h-100 d-flex align-items-center justify-content-between">
            <div>
                <div class="font-weight-bold text-dark"><i class="fas fa-power-off mr-1"></i> Module</div>
                <small class="text-muted">Scan new uploads for unsafe images across all schools.</small>
            </div>
            <div class="custom-control custom-switch custom-switch-off-danger custom-switch-on-success" style="transform:scale(1.3);">
                <input type="checkbox" class="custom-control-input" id="ns-enabled" {{ $enabled ? 'checked' : '' }}>
                <label class="custom-control-label" for="ns-enabled"></label>
            </div>
        </div>
    </div>
    <div class="col-md-6 mb-3">
        <div class="ns-stat h-100">
            <div class="d-flex justify-content-between">
                <span class="text-muted small">Server scan engine</span>
                <span class="small">
                    Chrome:
                    @if($chromeAvailable)<span class="badge badge-success">Available</span>
                    @else<span class="badge badge-secondary">Not found</span>@endif
                    &nbsp; Node:
                    @if($nodeAvailable)<span class="badge badge-info">present</span>
                    @else<span class="badge badge-secondary">no</span>@endif
                </span>
            </div>
            <div class="small text-muted mt-2">
                Threshold <strong>{{ number_format($threshold * 100) }}%</strong>.
                @if($chromeAvailable)
                    Server scanning runs automatically via cron; or run it now below.
                @else
                    No server engine — use the <strong>browser</strong> scan below (works everywhere).
                @endif
            </div>
        </div>
    </div>
</div>

{{-- Stats --}}
<div class="row">
    <div class="col-6 col-md-2 mb-3"><div class="ns-stat"><div class="num text-dark" id="ns-n-total">{{ number_format($stats['total']) }}</div><div class="lbl">Total</div></div></div>
    <div class="col-6 col-md-2 mb-3"><div class="ns-stat"><div class="num text-warning" id="ns-n-pending">{{ number_format($stats['pending']) }}</div><div class="lbl">Pending</div></div></div>
    <div class="col-6 col-md-2 mb-3"><div class="ns-stat"><div class="num text-success" id="ns-n-clean">{{ number_format($stats['clean']) }}</div><div class="lbl">Clean</div></div></div>
    <div class="col-6 col-md-2 mb-3"><div class="ns-stat"><div class="num text-danger" id="ns-n-flagged">{{ number_format($stats['flagged'] + $stats['quarantined']) }}</div><div class="lbl">Flagged</div></div></div>
    <div class="col-6 col-md-2 mb-3"><div class="ns-stat"><div class="num text-muted" id="ns-n-error">{{ number_format($stats['error']) }}</div><div class="lbl">Errors</div></div></div>
    <div class="col-6 col-md-2 mb-3"><div class="ns-stat"><div class="num text-info" id="ns-n-quar">{{ number_format($stats['quarantined']) }}</div><div class="lbl">Quarantined</div></div></div>
</div>

{{-- Actions --}}
<div class="card">
    <div class="card-body d-flex flex-wrap align-items-center" style="gap:10px;">
        <button class="btn btn-outline-secondary" id="ns-sweep"><i class="fas fa-search-plus mr-1"></i> Run Sweep (find new images)</button>
        @if($chromeAvailable)
        <button class="btn btn-success" id="ns-server-scan"><i class="fas fa-server mr-1"></i> Run Server Scan (Chrome)</button>
        @endif
        <button class="btn btn-primary" id="ns-scan"><i class="fas fa-robot mr-1"></i> Scan Pending (Browser)</button>
        <div id="ns-progress" class="flex-grow-1" style="display:none; min-width:200px;">
            <div class="d-flex justify-content-between"><small id="ns-progress-txt" class="text-muted">Scanning…</small><small class="text-muted"><span id="ns-cur">0</span>/<span id="ns-tot">0</span></small></div>
            <div class="progress" style="height:8px;"><div class="progress-bar bg-info" id="ns-bar" style="width:0%"></div></div>
        </div>
    </div>
</div>

{{-- Review queue --}}
<div class="card">
    <div class="card-header"><h3 class="card-title"><i class="fas fa-flag mr-1"></i> Review Queue — flagged & quarantined</h3></div>
    <div class="card-body">
        @if($review->isEmpty())
            <div class="text-center text-muted py-5"><i class="fas fa-check-circle fa-2x mb-2 d-block text-success"></i>Nothing awaiting review.</div>
        @else
            <div class="row">
                @foreach($review as $scan)
                    <div class="col-6 col-md-3 col-lg-2 mb-3" id="ns-card-{{ $scan->id }}">
                        <div class="ns-review-card">
                            <div class="ns-thumb-wrap">
                                <span class="ns-score-pill">{{ $scan->unsafe_score !== null ? number_format($scan->unsafe_score * 100) . '%' : '—' }}</span>
                                <img data-src="{{ route('superadmin.nsfw.image', $scan) }}" alt="">
                                <div class="ns-cover" onclick="nsReveal(this)">
                                    <i class="fas fa-eye-slash"></i>
                                    <small>Reveal<br>(logged)</small>
                                </div>
                            </div>
                            <div class="ns-review-body">
                                <span class="badge badge-{{ $scan->status === 'quarantined' ? 'info' : 'danger' }} ns-flag-badge">{{ ucfirst($scan->status) }}</span>
                                <div class="meta mt-1 text-truncate" title="{{ $scan->path }}">{{ $scan->source_key ?: '—' }}</div>
                                <div class="meta text-truncate">{{ $scan->school->name ?? 'Platform' }}</div>
                                <div class="d-flex mt-2" style="gap:6px;">
                                    <button class="btn btn-xs btn-outline-success flex-fill" onclick="nsRestore({{ $scan->id }})" title="False positive — restore"><i class="fas fa-undo"></i></button>
                                    <button class="btn btn-xs btn-outline-danger flex-fill" onclick="nsDelete({{ $scan->id }})" title="Delete image"><i class="fas fa-trash"></i></button>
                                </div>
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>
            <div class="mt-2">{{ $review->links() }}</div>
        @endif
    </div>
</div>

@stop

@section('js')
<script src="{{ asset('local-cdn-cache/cdnjs-cloudflare-com-toastr.min.js') }}"></script>
{{-- Browser NSFW engine (NSFWJS — self-contained, bundles TensorFlow.js). Loaded
     if vendored; the page degrades gracefully if the model isn't installed yet. --}}
<script src="{{ asset('local-cdn-cache/nsfwjs.min.js') }}" onerror="window.__nsNoLib=1"></script>
<script>
const NS = {
    csrf:    '{{ csrf_token() }}',
    toggle:  '{{ route('superadmin.nsfw.toggle') }}',
    sweep:   '{{ route('superadmin.nsfw.sweep') }}',
    serverScan: '{{ route('superadmin.nsfw.server-scan') }}',
    pending: '{{ route('superadmin.nsfw.pending') }}',
    verdict: '{{ route('superadmin.nsfw.verdict') }}',
    verr:    '{{ route('superadmin.nsfw.verdict-error') }}',
    modelUrl:'/models/nsfw/model.json',
};
function nsToast(t,m){ window.toastr ? toastr[t](m) : alert(m); }
function nsPost(url, body, method){
    return fetch(url, { method: method||'POST',
        headers:{'Content-Type':'application/json','X-CSRF-TOKEN':NS.csrf,'Accept':'application/json'},
        body: body ? JSON.stringify(body) : null }).then(r=>r.json());
}

// ── Reveal (blur-by-default; sets src only on click so the reveal is logged) ──
function nsReveal(cover){
    const img = cover.parentElement.querySelector('img');
    if (!img.src) img.src = img.dataset.src;      // triggers the audited stream
    img.classList.toggle('revealed');
    cover.style.display = 'none';
}

// ── Enable toggle ──
document.getElementById('ns-enabled').addEventListener('change', function(){
    nsPost(NS.toggle, { enabled: this.checked }).then(d=>{
        if (d.success) nsToast('success', 'Module ' + (d.enabled ? 'enabled' : 'disabled') + '.');
    });
});

// ── Sweep ──
document.getElementById('ns-sweep').addEventListener('click', function(){
    const btn=this, orig=btn.innerHTML; btn.disabled=true; btn.innerHTML='<i class="fas fa-spinner fa-spin mr-1"></i> Sweeping…';
    nsPost(NS.sweep, {}).then(d=>{
        if (d.success){ nsToast('success', d.added + ' new image(s) found. ' + d.pending + ' pending.');
            document.getElementById('ns-n-pending').textContent = d.pending; }
        else nsToast('error', d.error || 'Sweep failed.');
    }).catch(e=>nsToast('error', e.message)).finally(()=>{ btn.disabled=false; btn.innerHTML=orig; });
});

// ── Server scan engine (Chrome, via cron or on-demand) ──
const nsServerBtn = document.getElementById('ns-server-scan');
if (nsServerBtn) nsServerBtn.addEventListener('click', function(){
    const btn=this, orig=btn.innerHTML; btn.disabled=true; btn.innerHTML='<i class="fas fa-spinner fa-spin mr-1"></i> Scanning on server…';
    nsPost(NS.serverScan, {}).then(d=>{
        if (d.success){ nsToast('success','Server scan finished. Reload to update the queue.');
            if (d.stats){ document.getElementById('ns-n-pending').textContent=d.stats.pending;
                document.getElementById('ns-n-flagged').textContent=(d.stats.flagged+d.stats.quarantined);
                document.getElementById('ns-n-clean').textContent=d.stats.clean; } }
        else nsToast('error', d.error || 'Server scan failed.');
    }).catch(e=>nsToast('error', e.message)).finally(()=>{ btn.disabled=false; btn.innerHTML=orig; });
});

// ── Browser scan engine ──
let nsModel = null;
async function nsLoadModel(){
    if (nsModel) return true;
    if (window.__nsNoLib || typeof nsfwjs === 'undefined'){
        nsToast('warning', 'Browser AI engine not installed. Vendor nsfwjs.min.js + the model into public/ to enable scanning.');
        return false;
    }
    try { nsModel = await nsfwjs.load(NS.modelUrl, { size: 224 }); return true; }
    catch(e){ nsToast('error', 'Could not load NSFW model: ' + e.message); return false; }
}
// Combine NSFWJS classes into a single unsafe score.
function nsUnsafe(preds){
    const p={}; preds.forEach(x=>p[x.className]=x.probability);
    return Math.min(1, (p.Porn||0) + (p.Hentai||0) + (p.Sexy||0)*0.6);
}
document.getElementById('ns-scan').addEventListener('click', async function(){
    const btn=this; btn.disabled=true;
    if (!await nsLoadModel()){ btn.disabled=false; return; }

    const { items } = await fetch(NS.pending + '?limit=50', {headers:{'Accept':'application/json'}}).then(r=>r.json());
    if (!items.length){ nsToast('info','No pending images.'); btn.disabled=false; return; }

    const wrap=document.getElementById('ns-progress'), bar=document.getElementById('ns-bar'),
          cur=document.getElementById('ns-cur'), tot=document.getElementById('ns-tot'), txt=document.getElementById('ns-progress-txt');
    wrap.style.display=''; tot.textContent=items.length;
    let done=0, flagged=0;

    for (const it of items){
        done++; cur.textContent=done; bar.style.width=Math.round(done/items.length*100)+'%'; txt.textContent='Scanning…';
        try{
            const img = await nsLoadImage(it.url);
            const preds = await nsModel.classify(img);
            const labels={}; preds.forEach(x=>labels[x.className]=+x.probability.toFixed(4));
            const d = await nsPost(NS.verdict, { scan_id: it.id, unsafe_score: nsUnsafe(preds), labels, engine:'browser' });
            if (d.success && (d.status==='flagged' || d.status==='quarantined')) flagged++;
        }catch(e){ await nsPost(NS.verr, { scan_id: it.id, message: String(e && e.message || e) }); }
    }
    txt.textContent='Done — '+flagged+' flagged.';
    bar.classList.remove('bg-info'); bar.classList.add(flagged?'bg-danger':'bg-success');
    nsToast(flagged?'warning':'success', 'Scanned '+done+', flagged '+flagged+'. Reload to update the queue.');
    btn.disabled=false;
});
function nsLoadImage(url){
    return new Promise((res,rej)=>{ const img=new Image(); img.crossOrigin='anonymous';
        img.onload=()=>res(img); img.onerror=()=>rej(new Error('image load failed')); img.src=url; });
}

// ── Review actions ──
function nsRestore(id){
    nsPost('{{ url('superadmin/nsfw') }}/'+id+'/restore', {}).then(d=>{
        if (d.success){ nsToast('success','Restored.'); document.getElementById('ns-card-'+id).remove(); }
        else nsToast('error','Restore failed.');
    });
}
function nsDelete(id){
    if (!confirm('Permanently delete this image? This cannot be undone.')) return;
    nsPost('{{ url('superadmin/nsfw') }}/'+id, {}, 'DELETE').then(d=>{
        if (d.success){ nsToast('success','Deleted.'); document.getElementById('ns-card-'+id).remove(); }
        else nsToast('error','Delete failed.');
    });
}
</script>
@stop
