@extends('adminlte::page')
@section('title', 'Payment Gateways')

@section('content_header')
    <div class="d-flex justify-content-between align-items-center flex-wrap">
        <div>
            <h1 class="mb-0">Payment gateways</h1>
            <small class="text-muted">Add a gateway = one class plus one seed row. No core code changes.</small>
        </div>
        <div>
            <span class="badge badge-light border p-2">Mode: <strong class="text-uppercase">{{ $mode }}</strong></span>
        </div>
    </div>
@stop

@section('content')

@include('partials.demo-settings-lock')

@if(session('success'))
    <x-adminlte-alert theme="success" title="Success">{{ session('success') }}</x-adminlte-alert>
@endif
@if(session('error'))
    <x-adminlte-alert theme="danger" title="Heads up">{{ session('error') }}</x-adminlte-alert>
@endif

<div class="row">
    <div class="col-md-3 col-6"><div class="gw-stat stat-blue">
        <div class="gw-stat-ico"><i class="fas fa-plug"></i></div>
        <div><div class="gw-stat-label">Gateways</div><div class="gw-stat-value">{{ $stats['total'] }}</div></div>
    </div></div>
    <div class="col-md-3 col-6"><div class="gw-stat stat-indigo">
        <div class="gw-stat-ico"><i class="fas fa-globe-americas"></i></div>
        <div><div class="gw-stat-label">Regions covered</div><div class="gw-stat-value">{{ $stats['zones'] }}</div></div>
    </div></div>
    <div class="col-md-3 col-6"><div class="gw-stat stat-green">
        <div class="gw-stat-ico"><i class="fas fa-check-circle"></i></div>
        <div><div class="gw-stat-label">Configured</div><div class="gw-stat-value">{{ $stats['configured'] }}</div></div>
    </div></div>
    <div class="col-md-3 col-6"><div class="gw-stat stat-amber">
        <div class="gw-stat-ico"><i class="fas fa-school"></i></div>
        <div><div class="gw-stat-label">Used by schools</div><div class="gw-stat-value">{{ $stats['schools'] }}</div></div>
    </div></div>
</div>

{{-- Coverage map hidden per request — uncomment to restore.
<div class="card">
    <div class="card-body pb-2">
        @include('superadmin.gateways._coverage_map')
    </div>
</div>
--}}

<div class="card">
    <div class="card-body">
        <div class="gw-availability-note">
            <i class="fas fa-circle" style="color:#28a745;font-size:8px;"></i>
            <span><strong>Active</strong> gateways are the ones schools can choose for online fee collection. Switch a gateway off — or select rows and use <strong>Deactivate</strong> — to hide it from every school.</span>
        </div>
        <div class="gw-toolbar mb-3">
            <div class="gw-search">
                <i class="fas fa-search"></i>
                <input type="text" id="gwSearch" class="form-control" placeholder="Search gateways">
            </div>
            <select id="gwZone" class="form-control">
                <option value="">All regions</option>
                @foreach($grouped as $zone => $rows)
                    <option value="{{ $zone }}">{{ $zoneMeta[$zone]['label'] ?? 'Global' }}</option>
                @endforeach
            </select>
            <select id="gwFlow" class="form-control">
                <option value="">All flows</option>
                <option value="redirect">Redirect</option>
                <option value="js_modal">JS modal</option>
                <option value="manual">Manual</option>
                <option value="qr">QR</option>
                <option value="stk">STK push</option>
            </select>
            <select id="gwStatus" class="form-control">
                <option value="">All statuses</option>
                <option value="configured">Configured</option>
                <option value="needs">Needs keys</option>
                <option value="active">Active</option>
                <option value="inactive">Inactive</option>
            </select>
            <span class="text-muted ml-auto align-self-center" id="gwCount">{{ $stats['total'] }} shown</span>
            <a href="{{ route('superadmin.gateways.export') }}" class="btn btn-outline-secondary btn-sm align-self-center">
                <i class="fas fa-file-csv"></i> Export
            </a>
        </div>

        {{-- Bulk action bar --}}
        <div class="gw-bulkbar" id="gwBulkBar">
            <span class="count"><span id="gwSelCount">0</span> selected</span>
            <button type="button" class="btn btn-sm btn-success" data-bulk="1"><i class="fas fa-check"></i> Activate</button>
            <button type="button" class="btn btn-sm btn-outline-secondary" data-bulk="0"><i class="fas fa-ban"></i> Deactivate</button>
            <button type="button" class="btn btn-sm btn-link text-muted" id="gwClearSel">Clear</button>
        </div>
        <form method="POST" action="{{ route('superadmin.gateways.bulk-status') }}" id="gwBulkForm" class="d-none">
            @csrf
            <input type="hidden" name="is_active" id="gwBulkActive" value="1">
            <div id="gwBulkIds"></div>
        </form>

        <div id="gwList">
            @foreach($grouped as $zone => $rows)
                <div class="gw-group" data-zone="{{ $zone }}">
                    <div class="gw-group-head">
                        {{ $zoneMeta[$zone]['label'] ?? 'Global' }}
                        <span class="gw-group-count">{{ count($rows) }}</span>
                    </div>
                    @foreach($rows as $g)
                        <div class="gw-row"
                             data-name="{{ strtolower($g['display_name'].' '.$g['region']) }}"
                             data-zone="{{ $g['zone'] }}"
                             data-flow="{{ $g['flow'] }}"
                             data-configured="{{ $g['configured'] ? 1 : 0 }}"
                             data-active="{{ $g['is_active'] ? 1 : 0 }}">
                            <div class="gw-check-cell">
                                <input type="checkbox" class="gw-check" value="{{ $g['id'] }}" aria-label="Select {{ $g['display_name'] }}">
                            </div>
                            @if($g['logo'])
                                <div class="gw-logo gw-logo-img"><img src="{{ $g['logo'] }}" alt="{{ $g['display_name'] }} logo"></div>
                            @else
                                <div class="gw-logo" style="background:{{ $g['brand']['bg'] }};color:{{ $g['brand']['fg'] }};">{{ $g['initial'] }}</div>
                            @endif
                            <div class="gw-main">
                                <div class="gw-name">{{ $g['display_name'] }} <span class="gw-region">· {{ $g['region'] }}</span></div>
                                <div class="gw-sub">
                                    @if(count($g['currencies']))
                                        {{ implode(', ', array_slice($g['currencies'], 0, 3)) }}@if(count($g['currencies']) > 3) +{{ count($g['currencies']) - 3 }}@endif
                                    @else
                                        Any currency
                                    @endif
                                </div>
                            </div>
                            <span class="gw-flow flow-{{ $g['flow'] }}">{{ str_replace('_', ' ', $g['flow']) }}</span>
                            @if($g['configured'])
                                <span class="gw-pill pill-ok"><i class="fas fa-check"></i> Configured</span>
                            @else
                                <span class="gw-pill pill-warn"><i class="fas fa-key"></i> Needs keys</span>
                            @endif
                            <span class="gw-schools">{{ $g['schools_count'] }} {{ Str::plural('school', $g['schools_count']) }}</span>
                            <span class="gw-active" title="{{ $g['is_active'] ? 'Active — available to schools' : 'Inactive — hidden from schools' }}">
                                <span class="dot {{ $g['is_active'] ? 'on' : 'off' }}"></span>
                            </span>
                            <button type="button" class="btn btn-sm {{ $g['configured'] ? 'btn-outline-secondary' : 'btn-primary' }} gw-configure"
                                    data-gw-url="{{ $g['show_url'] }}">Configure</button>
                        </div>
                    @endforeach
                </div>
            @endforeach
            <div id="gwEmpty" class="text-center text-muted py-4" style="display:none;">No gateways match your filters.</div>
        </div>
    </div>
</div>

{{-- Configure drawer --}}
<div id="gwOverlay" class="gwd-overlay"></div>
<aside id="gwDrawer" class="gwd" aria-hidden="true">
    <div class="gwd-body" id="gwDrawerBody">
        <div class="gwd-loading text-center text-muted py-5">
            <i class="fas fa-spinner fa-spin fa-2x"></i>
            <div class="mt-2">Loading gateway…</div>
        </div>
    </div>
</aside>
@stop

@section('css')
<style>
    .gw-stat{border-radius:12px;padding:16px 18px;margin-bottom:15px;display:flex;align-items:center;gap:13px;border:1px solid transparent;}
    .gw-stat-ico{width:44px;height:44px;border-radius:11px;display:flex;align-items:center;justify-content:center;font-size:18px;flex-shrink:0;color:#fff;}
    .gw-stat-label{font-size:13px;font-weight:500;}
    .gw-stat-value{font-size:27px;font-weight:700;line-height:1.15;}
    /* Full-card colour themes */
    .stat-blue{background:#eaf2fe;border-color:#d3e4fb;}
    .stat-blue .gw-stat-ico{background:#2f7fe0;} .stat-blue .gw-stat-label{color:#3d6aa6;} .stat-blue .gw-stat-value{color:#184e8f;}
    .stat-indigo{background:#eeecfd;border-color:#ddd8fa;}
    .stat-indigo .gw-stat-ico{background:#6157d6;} .stat-indigo .gw-stat-label{color:#635b9e;} .stat-indigo .gw-stat-value{color:#3f378f;}
    .stat-green{background:#e6f6ef;border-color:#cdecdd;}
    .stat-green .gw-stat-ico{background:#1a9e6f;} .stat-green .gw-stat-label{color:#3f8168;} .stat-green .gw-stat-value{color:#0f6e4c;}
    .stat-amber{background:#fdf2df;border-color:#f7e6c4;}
    .stat-amber .gw-stat-ico{background:#d68a13;} .stat-amber .gw-stat-label{color:#977033;} .stat-amber .gw-stat-value{color:#8a5a0a;}
    .coverage-map svg{max-height:260px;display:block;margin:0 auto;}
    .coverage-legend{display:flex;flex-wrap:wrap;gap:6px 14px;justify-content:center;margin-top:6px;}
    .coverage-chip{font-size:12px;color:#5b6472;display:inline-flex;align-items:center;gap:5px;}
    .coverage-chip .dot{width:8px;height:8px;border-radius:50%;background:#007bff;display:inline-block;}
    .gw-availability-note{display:flex;align-items:center;gap:8px;background:#f7f9fc;border:1px solid #eef1f5;border-radius:8px;padding:9px 12px;margin-bottom:14px;font-size:13px;color:#5b6472;}
    .gw-toolbar{display:flex;gap:8px;flex-wrap:wrap;align-items:center;}
    .gw-toolbar .form-control{width:auto;min-width:150px;}
    .gw-search{position:relative;flex:1;min-width:200px;}
    .gw-search i{position:absolute;left:11px;top:11px;color:#adb5bd;}
    .gw-search input{padding-left:32px;width:100%;}
    .gw-group-head{font-size:12px;text-transform:uppercase;letter-spacing:.03em;color:#8a95a5;margin:16px 0 6px;display:flex;align-items:center;gap:8px;}
    .gw-group-count{background:#eef1f5;border-radius:20px;padding:1px 8px;font-size:11px;color:#5b6472;}
    .gw-row{display:flex;align-items:center;gap:12px;padding:11px 4px;border-bottom:1px solid #eef1f5;border-radius:6px;transition:background .12s;}
    .gw-row:hover{background:#f7f9fc;}
    .gw-logo{width:34px;height:34px;border-radius:8px;background:#eaf1fb;color:#1c5fa8;display:flex;align-items:center;justify-content:center;font-weight:600;font-size:13px;flex-shrink:0;}
    .gw-logo-img{background:#fff;border:1px solid #eef1f5;padding:4px;}
    .gw-logo-img img{width:100%;height:100%;object-fit:contain;display:block;}
    .gw-main{flex:1;min-width:0;}
    .gw-name{font-size:14px;font-weight:600;color:#2c3038;}
    .gw-region{color:#a0a8b4;font-weight:400;font-size:12px;}
    .gw-sub{font-size:12px;color:#a0a8b4;}
    .gw-flow{font-size:11px;padding:3px 9px;border-radius:20px;text-transform:capitalize;background:#eef1f5;color:#5b6472;}
    .flow-redirect{background:#e6f1fb;color:#0c447c;}
    .flow-js_modal{background:#eeedfe;color:#3c3489;}
    .flow-manual{background:#f1efe8;color:#5f5e5a;}
    .flow-qr{background:#e1f5ee;color:#085041;}
    .flow-stk{background:#faeeda;color:#854f0b;}
    .gw-pill{font-size:11px;padding:3px 9px;border-radius:20px;white-space:nowrap;}
    .pill-ok{background:#e1f5ee;color:#0f6e56;}
    .pill-warn{background:#faeeda;color:#854f0b;}
    .gw-schools{font-size:12px;color:#5b6472;min-width:70px;text-align:right;}
    .gw-active .dot{width:9px;height:9px;border-radius:50%;display:inline-block;}
    .gw-active .dot.on{background:#28a745;}
    .gw-active .dot.off{background:#ced4da;}
    @media (max-width:640px){
        .gw-row{flex-wrap:wrap;column-gap:10px;row-gap:8px;padding:12px 4px;}
        .gw-main{flex:1 1 140px;min-width:120px;}      /* keep name readable, never 1-char wide */
        .gw-name{white-space:normal;}
        .gw-schools,.gw-active{display:none;}          /* drop least-important meta */
        .gw-flow,.gw-pill{order:5;}                     /* badges wrap to their own line */
        .gw-row .btn{order:6;margin-left:auto;}         /* Configure pinned right on that line */
        .gw-toolbar .form-control,.gw-search{min-width:0;width:100%;flex:1 1 100%;}
        .gw-toolbar #gwCount,.gw-toolbar .btn{flex:0 0 auto;}
    }

    /* Configure drawer */
    .gwd-overlay{position:fixed;inset:0;background:rgba(20,25,35,.45);opacity:0;visibility:hidden;transition:opacity .2s;z-index:1040;}
    .gwd-overlay.open{opacity:1;visibility:visible;}
    .gwd{position:fixed;top:0;right:0;height:100%;width:440px;max-width:92vw;background:#fff;box-shadow:-4px 0 24px rgba(0,0,0,.12);transform:translateX(100%);transition:transform .25s ease;z-index:1050;overflow-y:auto;}
    .gwd.open{transform:translateX(0);}
    .gwd-body{padding:20px;}
    .gwd-head{display:flex;align-items:center;gap:12px;margin-bottom:14px;}
    .gwd-logo{width:44px;height:44px;border-radius:10px;background:#eaf1fb;color:#1c5fa8;display:flex;align-items:center;justify-content:center;font-weight:600;flex-shrink:0;}
    .gwd-logo-img{background:#fff;border:1px solid #eef1f5;padding:5px;}
    .gwd-logo-img img{width:100%;height:100%;object-fit:contain;display:block;}
    .gwd-title{flex:1;min-width:0;}
    .gwd-title h4{margin:0;font-size:17px;font-weight:600;}
    .gwd-meta{font-size:12px;color:#a0a8b4;}
    .gwd-dot{margin:0 4px;}
    .gwd-close{background:none;border:none;font-size:26px;line-height:1;color:#adb5bd;cursor:pointer;}
    .gwd-close:hover{color:#5b6472;}
    .gwd-status{display:flex;align-items:center;background:#f7f9fc;border:1px solid #eef1f5;border-radius:8px;padding:8px 10px;margin-bottom:14px;}
    .gwd-tabs{border-bottom:1px solid #e9ecef;}
    .gwd-panes{padding-top:16px;}
    .gwd-group-label{font-size:12px;text-transform:uppercase;letter-spacing:.03em;color:#8a95a5;margin:14px 0 8px;font-weight:600;}
    .gwd-badge{display:inline-block;font-size:10px;padding:1px 7px;border-radius:20px;text-transform:uppercase;letter-spacing:.02em;margin-right:4px;}
    .gwd-badge.live{background:#e1f5ee;color:#0f6e56;}
    .gwd-badge.sandbox{background:#faeeda;color:#854f0b;}
    .gwd-badge.shared{background:#e6f1fb;color:#0c447c;}
    .gwd-steps{padding-left:18px;margin:0;}
    .gwd-steps li{margin-bottom:10px;color:#454b54;font-size:14px;line-height:1.45;}
    .gwd-copy{display:flex;gap:6px;margin-bottom:14px;}
    .gwd-copy input{font-family:monospace;font-size:12px;}
    .gwd-kv{margin:0;}
    .gwd-kv dt{font-size:12px;color:#8a95a5;font-weight:600;margin-top:8px;}
    .gwd-kv dd{margin:0;font-size:14px;}
    .gwd-test-card{border:1px solid #eef1f5;border-radius:8px;padding:12px 14px;margin-bottom:12px;}
    .gwd-test-card.active-mode{border-color:#b8d4f5;background:#f6faff;}
    .gwd-test-head{display:flex;justify-content:space-between;align-items:center;font-weight:600;font-size:14px;margin-bottom:8px;}
    .gwd-test-keys{list-style:none;padding:0;margin:0;}
    .gwd-test-keys li{padding:3px 0;font-size:13px;}
    .gwd-test-keys li i{margin-right:6px;}

    /* Bulk selection */
    .gw-check-cell{flex-shrink:0;width:22px;}
    .gw-bulkbar{display:none;align-items:center;gap:10px;background:#eef4fe;border:1px solid #cfe0fa;border-radius:8px;padding:8px 12px;margin-bottom:12px;}
    .gw-bulkbar.show{display:flex;}
    .gw-bulkbar .count{font-weight:600;color:#1c5fa8;}
</style>
@stop

@section('js')
<script>
(function(){
    var search=document.getElementById('gwSearch'), zone=document.getElementById('gwZone'),
        flow=document.getElementById('gwFlow'), status=document.getElementById('gwStatus'),
        counter=document.getElementById('gwCount'), empty=document.getElementById('gwEmpty');
    var rows=[].slice.call(document.querySelectorAll('.gw-row'));
    var groups=[].slice.call(document.querySelectorAll('.gw-group'));

    function apply(){
        var q=(search.value||'').toLowerCase().trim(), z=zone.value, f=flow.value, s=status.value, shown=0;
        rows.forEach(function(r){
            var ok=true;
            if(q && r.dataset.name.indexOf(q)===-1) ok=false;
            if(z && r.dataset.zone!==z) ok=false;
            if(f && r.dataset.flow!==f) ok=false;
            if(s==='configured' && r.dataset.configured!=='1') ok=false;
            if(s==='needs' && r.dataset.configured!=='0') ok=false;
            if(s==='active' && r.dataset.active!=='1') ok=false;
            if(s==='inactive' && r.dataset.active!=='0') ok=false;
            r.style.display=ok?'':'none';
            if(ok) shown++;
        });
        groups.forEach(function(g){
            var vis=g.querySelectorAll('.gw-row:not([style*="none"])').length;
            g.style.display=vis?'':'none';
        });
        counter.textContent=shown+' shown';
        empty.style.display=shown?'none':'';
    }
    [search,zone,flow,status].forEach(function(el){el.addEventListener('input',apply);el.addEventListener('change',apply);});
})();

// Configure drawer
(function(){
    var drawer=document.getElementById('gwDrawer'),
        overlay=document.getElementById('gwOverlay'),
        body=document.getElementById('gwDrawerBody'),
        loadingHtml=body.innerHTML;

    function open(){ drawer.classList.add('open'); overlay.classList.add('open'); drawer.setAttribute('aria-hidden','false'); }
    function close(){ drawer.classList.remove('open'); overlay.classList.remove('open'); drawer.setAttribute('aria-hidden','true'); }

    function load(url){
        body.innerHTML=loadingHtml;
        open();
        fetch(url,{headers:{'X-Requested-With':'XMLHttpRequest'},credentials:'same-origin'})
            .then(function(r){ if(!r.ok) throw new Error(r.status); return r.text(); })
            .then(function(html){ body.innerHTML=html; })
            .catch(function(){ body.innerHTML='<div class="p-4 text-danger">Could not load this gateway. <a href="javascript:location.reload()">Reload</a>.</div>'; });
    }

    document.querySelectorAll('.gw-configure').forEach(function(btn){
        btn.addEventListener('click',function(){ load(btn.getAttribute('data-gw-url')); });
    });

    overlay.addEventListener('click',close);
    document.addEventListener('keydown',function(e){ if(e.key==='Escape' && drawer.classList.contains('open')) close(); });

    // (drawer copy/close handlers below)
    body.addEventListener('click',function(e){
        var closeBtn=e.target.closest('[data-gwd-close]');
        if(closeBtn){ close(); return; }
        var copyBtn=e.target.closest('[data-gwd-copy]');
        if(copyBtn){
            var input=document.getElementById(copyBtn.getAttribute('data-gwd-copy'));
            if(input){
                input.select(); input.setSelectionRange(0,99999);
                var done=function(){ var o=copyBtn.innerHTML; copyBtn.innerHTML='<i class="fas fa-check"></i> Copied'; setTimeout(function(){copyBtn.innerHTML=o;},1500); };
                if(navigator.clipboard){ navigator.clipboard.writeText(input.value).then(done,function(){document.execCommand('copy');done();}); }
                else { document.execCommand('copy'); done(); }
            }
        }
    });
})();

// Bulk enable/disable
(function(){
    var checks=[].slice.call(document.querySelectorAll('.gw-check')),
        bar=document.getElementById('gwBulkBar'),
        selCount=document.getElementById('gwSelCount'),
        clearBtn=document.getElementById('gwClearSel'),
        form=document.getElementById('gwBulkForm'),
        idsBox=document.getElementById('gwBulkIds'),
        activeInput=document.getElementById('gwBulkActive');

    function selected(){ return checks.filter(function(c){ return c.checked; }); }
    function refresh(){
        var n=selected().length;
        selCount.textContent=n;
        bar.classList.toggle('show', n>0);
    }
    checks.forEach(function(c){ c.addEventListener('change', refresh); });

    if(clearBtn) clearBtn.addEventListener('click', function(){
        checks.forEach(function(c){ c.checked=false; }); refresh();
    });

    document.querySelectorAll('[data-bulk]').forEach(function(btn){
        btn.addEventListener('click', function(){
            var ids=selected().map(function(c){ return c.value; });
            if(!ids.length) return;
            var verb=btn.getAttribute('data-bulk')==='1'?'activate':'deactivate';
            if(!confirm('Are you sure you want to '+verb+' '+ids.length+' gateway(s)?')) return;
            activeInput.value=btn.getAttribute('data-bulk');
            idsBox.innerHTML='';
            ids.forEach(function(id){
                var i=document.createElement('input');
                i.type='hidden'; i.name='ids[]'; i.value=id; idsBox.appendChild(i);
            });
            form.submit();
        });
    });
})();
</script>
@stop
