@extends('adminlte::page')

@section('title', 'Content Safety')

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
</style>
@stop

@section('content')

@if(!$enabled)
    <div class="alert alert-secondary"><i class="fas fa-info-circle mr-1"></i> Content Safety scanning is currently turned off for the platform. Contact your provider to enable it.</div>
@endif

<div class="alert alert-warning">
    <i class="fas fa-exclamation-triangle mr-1"></i>
    This is a <strong>first-line adult-content filter</strong> with human review — not CSAM detection.
    Flagged thumbnails are <strong>blurred by default</strong>; revealing one is logged. Report any illegal material to the authorities.
</div>

{{-- Stats --}}
<div class="row">
    <div class="col-6 col-md-3 mb-3"><div class="ns-stat"><div class="num text-dark" id="ns-n-total">{{ number_format($stats['total']) }}</div><div class="lbl">Scanned</div></div></div>
    <div class="col-6 col-md-3 mb-3"><div class="ns-stat"><div class="num text-warning" id="ns-n-pending">{{ number_format($stats['pending']) }}</div><div class="lbl">Pending</div></div></div>
    <div class="col-6 col-md-3 mb-3"><div class="ns-stat"><div class="num text-success" id="ns-n-clean">{{ number_format($stats['clean']) }}</div><div class="lbl">Clean</div></div></div>
    <div class="col-6 col-md-3 mb-3"><div class="ns-stat"><div class="num text-danger" id="ns-n-flagged">{{ number_format($stats['flagged'] + $stats['quarantined']) }}</div><div class="lbl">Flagged</div></div></div>
</div>

<div class="card">
    <div class="card-body d-flex flex-wrap align-items-center" style="gap:10px;">
        <button class="btn btn-primary" id="ns-scan"><i class="fas fa-robot mr-1"></i> Scan My Pending Images</button>
        <small class="text-muted">Runs in your browser — images never leave your device during scanning.</small>
        <div id="ns-progress" class="flex-grow-1" style="display:none; min-width:200px;">
            <div class="d-flex justify-content-between"><small id="ns-progress-txt" class="text-muted">Scanning…</small><small class="text-muted"><span id="ns-cur">0</span>/<span id="ns-tot">0</span></small></div>
            <div class="progress" style="height:8px;"><div class="progress-bar bg-info" id="ns-bar" style="width:0%"></div></div>
        </div>
    </div>
</div>

<div class="card">
    <div class="card-header"><h3 class="card-title"><i class="fas fa-flag mr-1"></i> Review Queue</h3></div>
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
                                <img data-src="{{ route('school.nsfw.image', $scan) }}" alt="">
                                <div class="ns-cover" onclick="nsReveal(this)"><i class="fas fa-eye-slash"></i><small>Reveal<br>(logged)</small></div>
                            </div>
                            <div class="ns-review-body">
                                <span class="badge badge-{{ $scan->status === 'quarantined' ? 'info' : 'danger' }}">{{ ucfirst($scan->status) }}</span>
                                <div class="meta mt-1 text-truncate" title="{{ $scan->path }}">{{ $scan->source_key ?: '—' }}</div>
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
<script src="{{ asset('local-cdn-cache/nsfwjs.min.js') }}" onerror="window.__nsNoLib=1"></script>
<script>
const NS = {
    csrf:    '{{ csrf_token() }}',
    pending: '{{ route('school.nsfw.pending') }}',
    verdict: '{{ route('school.nsfw.verdict') }}',
    verr:    '{{ route('school.nsfw.verdict-error') }}',
    base:    '{{ url('school/nsfw') }}',
    modelUrl:'/models/nsfw/model.json',
};
function nsToast(t,m){ window.toastr ? toastr[t](m) : alert(m); }
function nsPost(url, body, method){
    return fetch(url, { method: method||'POST',
        headers:{'Content-Type':'application/json','X-CSRF-TOKEN':NS.csrf,'Accept':'application/json'},
        body: body ? JSON.stringify(body) : null }).then(r=>r.json());
}
function nsReveal(cover){
    const img = cover.parentElement.querySelector('img');
    if (!img.src) img.src = img.dataset.src;
    img.classList.toggle('revealed'); cover.style.display='none';
}

let nsModel = null;
async function nsLoadModel(){
    if (nsModel) return true;
    if (window.__nsNoLib || typeof nsfwjs === 'undefined'){ nsToast('warning','AI engine not available. Contact your provider.'); return false; }
    try { nsModel = await nsfwjs.load(NS.modelUrl, { size: 224 }); return true; }
    catch(e){ nsToast('error','Could not load model: ' + e.message); return false; }
}
function nsUnsafe(preds){ const p={}; preds.forEach(x=>p[x.className]=x.probability); return Math.min(1,(p.Porn||0)+(p.Hentai||0)+(p.Sexy||0)*0.6); }
function nsLoadImage(url){ return new Promise((res,rej)=>{ const img=new Image(); img.crossOrigin='anonymous'; img.onload=()=>res(img); img.onerror=()=>rej(new Error('image load failed')); img.src=url; }); }

document.getElementById('ns-scan').addEventListener('click', async function(){
    const btn=this; btn.disabled=true;
    if (!await nsLoadModel()){ btn.disabled=false; return; }
    const { items } = await fetch(NS.pending + '?limit=50', {headers:{'Accept':'application/json'}}).then(r=>r.json());
    if (!items.length){ nsToast('info','No pending images.'); btn.disabled=false; return; }
    const wrap=document.getElementById('ns-progress'), bar=document.getElementById('ns-bar'),
          cur=document.getElementById('ns-cur'), tot=document.getElementById('ns-tot'), txt=document.getElementById('ns-progress-txt');
    wrap.style.display=''; tot.textContent=items.length; let done=0, flagged=0;
    for (const it of items){
        done++; cur.textContent=done; bar.style.width=Math.round(done/items.length*100)+'%';
        try{
            const img = await nsLoadImage(it.url);
            const preds = await nsModel.classify(img);
            const labels={}; preds.forEach(x=>labels[x.className]=+x.probability.toFixed(4));
            const d = await nsPost(NS.verdict, { scan_id: it.id, unsafe_score: nsUnsafe(preds), labels });
            if (d.success && (d.status==='flagged'||d.status==='quarantined')) flagged++;
        }catch(e){ await nsPost(NS.verr, { scan_id: it.id, message: String(e && e.message || e) }); }
    }
    txt.textContent='Done — '+flagged+' flagged.'; bar.classList.remove('bg-info'); bar.classList.add(flagged?'bg-danger':'bg-success');
    nsToast(flagged?'warning':'success','Scanned '+done+', flagged '+flagged+'. Reload to update the queue.');
    btn.disabled=false;
});

function nsRestore(id){ nsPost(NS.base+'/'+id+'/restore', {}).then(d=>{ if(d.success){ nsToast('success','Restored.'); document.getElementById('ns-card-'+id).remove(); } else nsToast('error','Restore failed.'); }); }
function nsDelete(id){ if(!confirm('Permanently delete this image? This cannot be undone.')) return; nsPost(NS.base+'/'+id, {}, 'DELETE').then(d=>{ if(d.success){ nsToast('success','Deleted.'); document.getElementById('ns-card-'+id).remove(); } else nsToast('error','Delete failed.'); }); }
</script>
@stop
