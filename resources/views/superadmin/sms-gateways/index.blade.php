@extends('adminlte::page')
@section('title', 'SMS Gateways')

@section('content_header')
    <div>
        <h1 class="mb-0">SMS gateways</h1>
        <small class="text-muted">Providers used to deliver platform SMS &amp; WhatsApp notifications.</small>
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

@php
    $total   = $gateways->count();
    $active  = $gateways->where('is_active', true)->count();
    $default = $gateways->firstWhere('is_platform_default', true);
    $logoFor = function($name) {
        foreach (['svg','png','webp','jpg','ico'] as $ext) {
            if (file_exists(public_path("images/sms-gateways/{$name}.{$ext}"))) {
                return asset("images/sms-gateways/{$name}.{$ext}");
            }
        }
        return null;
    };
@endphp

<div class="row">
    <div class="col-md-4 col-6"><div class="gw-stat stat-blue">
        <div class="gw-stat-ico"><i class="fas fa-sms"></i></div>
        <div><div class="gw-stat-label">SMS gateways</div><div class="gw-stat-value">{{ $total }}</div></div>
    </div></div>
    <div class="col-md-4 col-6"><div class="gw-stat stat-green">
        <div class="gw-stat-ico"><i class="fas fa-check-circle"></i></div>
        <div><div class="gw-stat-label">Active</div><div class="gw-stat-value">{{ $active }}</div></div>
    </div></div>
    <div class="col-md-4 col-12"><div class="gw-stat stat-indigo">
        <div class="gw-stat-ico"><i class="fas fa-star"></i></div>
        <div><div class="gw-stat-label">Platform default</div><div class="gw-stat-value" style="font-size:20px;">{{ $default->name ?? '—' }}</div></div>
    </div></div>
</div>

<div class="card">
    <div class="card-body">
        <div class="gw-availability-note">
            <i class="fas fa-star" style="color:#5348c7;font-size:11px;"></i>
            <span>The <strong>Platform default</strong> gateway sends system SMS when a school hasn't set its own. Only <strong>Active</strong> gateways are used.</span>
        </div>

        <div id="smsList">
            @foreach($gateways as $gateway)
                @php $logo = $logoFor($gateway->name); $hue = crc32($gateway->name) % 360; @endphp
                <div class="gw-row">
                    @if($logo)
                        <div class="gw-logo gw-logo-img"><img src="{{ $logo }}" alt="{{ $gateway->name }} logo"></div>
                    @elseif($gateway->name === 'Custom')
                        {{-- Not a vendor: a generic HTTP endpoint, so an icon reads better than initials. --}}
                        <div class="gw-logo gw-logo-generic"><i class="fas fa-sliders-h"></i></div>
                    @else
                        <div class="gw-logo gw-logo-mono" style="background:hsl({{ $hue }},60%,95%);color:hsl({{ $hue }},52%,38%);border-color:hsl({{ $hue }},45%,86%);">
                            {{ strtoupper(mb_substr(preg_replace('/[^A-Za-z0-9]/','',$gateway->name),0,2)) }}
                        </div>
                    @endif
                    @php $schema = \App\Services\SmsGateways\SmsGatewayRegistry::schemaFor($gateway->name); @endphp
                    <div class="gw-main">
                        <div class="gw-name">
                            {{ $schema['display_name'] ?? $gateway->name }}
                            @if($gateway->is_platform_default)
                                <span class="gw-pill pill-default"><i class="fas fa-star"></i> Default</span>
                            @endif
                        </div>
                        <div class="gw-sub">
                            @if($schema){{ $schema['region'] }} · @endif{{ $gateway->is_active ? 'In use for platform messaging' : 'Not currently used' }}
                        </div>
                    </div>

                    @if($gateway->is_active)
                        <span class="gw-pill pill-ok"><i class="fas fa-check"></i> Active</span>
                    @else
                        <span class="gw-pill pill-muted"><i class="fas fa-pause"></i> Inactive</span>
                    @endif

                    <button type="button" class="btn btn-sm btn-outline-secondary sms-configure" data-sms-url="{{ route('superadmin.sms-gateways.show', $gateway->id) }}"><i class="fas fa-edit"></i> Edit</button>
                    <a href="{{ route('superadmin.sms-gateways.test', $gateway->id) }}" class="btn btn-sm btn-primary"><i class="fas fa-paper-plane"></i> Test</a>
                </div>
            @endforeach
        </div>
    </div>
</div>

{{-- Delivery reports (DLR) --}}
@php
    $dlrProviders = $gateways->filter(function ($g) {
        $class = \App\Services\SmsGateways\SmsGatewayRegistry::classFor($g->name);
        return $class && $class::supportsDlr();
    });
@endphp
@if($dlrProviders->isNotEmpty())
<div class="card">
    <div class="card-header" style="cursor:pointer;" data-toggle="collapse" data-target="#dlrUrls">
        <h3 class="card-title"><i class="fas fa-satellite-dish mr-2"></i>Delivery reports (DLR webhooks)</h3>
        <div class="card-tools"><i class="fas fa-chevron-down"></i></div>
    </div>
    <div id="dlrUrls" class="collapse">
        <div class="card-body">
            <p class="text-muted mb-3" style="font-size:13px;">
                Paste the URL below into the provider's <em>delivery report / status callback</em> setting.
                Confirmed deliveries mark messages as <strong>delivered</strong>; confirmed failures automatically
                <strong>refund</strong> the school's Communication Wallet debit for that message.
            </p>
            @foreach($dlrProviders as $g)
                @php $schema = \App\Services\SmsGateways\SmsGatewayRegistry::schemaFor($g->name); @endphp
                <div class="form-group">
                    <label style="font-size:13px;">{{ $schema['display_name'] ?? $g->name }}</label>
                    <div class="input-group input-group-sm">
                        <input type="text" class="form-control" readonly
                               value="{{ \App\Http\Controllers\Webhook\SmsDlrController::urlFor($g->name) }}"
                               onclick="this.select();">
                        <div class="input-group-append">
                            <button type="button" class="btn btn-outline-secondary"
                                    onclick="navigator.clipboard.writeText(this.closest('.input-group').querySelector('input').value); this.innerHTML='<i class=\'fas fa-check\'></i>';">
                                <i class="fas fa-copy"></i>
                            </button>
                        </div>
                    </div>
                </div>
            @endforeach
        </div>
    </div>
</div>
@endif

{{-- Edit drawer --}}
<div id="smsOverlay" class="gwd-overlay"></div>
<aside id="smsDrawer" class="gwd" aria-hidden="true">
    <div class="gwd-body" id="smsDrawerBody">
        <div class="text-center text-muted py-5"><i class="fas fa-spinner fa-spin fa-2x"></i><div class="mt-2">Loading gateway…</div></div>
    </div>
</aside>
@stop

@section('css')
<style>
    .gw-stat{border-radius:12px;padding:16px 18px;margin-bottom:15px;display:flex;align-items:center;gap:13px;border:1px solid transparent;}
    .gw-stat-ico{width:44px;height:44px;border-radius:11px;display:flex;align-items:center;justify-content:center;font-size:18px;flex-shrink:0;color:#fff;}
    .gw-stat-label{font-size:13px;font-weight:500;}
    .gw-stat-value{font-size:27px;font-weight:700;line-height:1.15;}
    .stat-blue{background:#eaf2fe;border-color:#d3e4fb;}
    .stat-blue .gw-stat-ico{background:#2f7fe0;} .stat-blue .gw-stat-label{color:#3d6aa6;} .stat-blue .gw-stat-value{color:#184e8f;}
    .stat-indigo{background:#eeecfd;border-color:#ddd8fa;}
    .stat-indigo .gw-stat-ico{background:#6157d6;} .stat-indigo .gw-stat-label{color:#635b9e;} .stat-indigo .gw-stat-value{color:#3f378f;}
    .stat-green{background:#e6f6ef;border-color:#cdecdd;}
    .stat-green .gw-stat-ico{background:#1a9e6f;} .stat-green .gw-stat-label{color:#3f8168;} .stat-green .gw-stat-value{color:#0f6e4c;}
    .gw-availability-note{display:flex;align-items:center;gap:8px;background:#f7f9fc;border:1px solid #eef1f5;border-radius:8px;padding:9px 12px;margin-bottom:14px;font-size:13px;color:#5b6472;}
    .gw-row{display:flex;align-items:center;gap:12px;padding:12px 4px;border-bottom:1px solid #eef1f5;border-radius:6px;transition:background .12s;}
    .gw-row:last-child{border-bottom:none;}
    .gw-row:hover{background:#f7f9fc;}
    .gw-logo{width:38px;height:38px;border-radius:8px;background:#eaf1fb;color:#1c5fa8;display:flex;align-items:center;justify-content:center;font-weight:600;font-size:14px;flex-shrink:0;}
    .gw-logo-img{background:#fff;border:1px solid #eef1f5;padding:5px;}
    .gw-logo-img img{width:100%;height:100%;object-fit:contain;display:block;}
    /* Fallbacks for gateways with no published icon — styled to look intentional
       rather than like a failed image load. */
    .gw-logo-mono{border:1px solid transparent;font-size:13px;letter-spacing:.4px;font-weight:700;}
    .gw-logo-generic{background:#f1f3f7;color:#6b7280;border:1px solid #e5e8ee;font-size:15px;}
    .gw-main{flex:1;min-width:0;}
    .gw-name{font-size:15px;font-weight:600;color:#2c3038;display:flex;align-items:center;gap:8px;flex-wrap:wrap;}
    .gw-sub{font-size:12px;color:#a0a8b4;}
    .gw-pill{font-size:11px;padding:3px 9px;border-radius:20px;white-space:nowrap;font-weight:500;}
    .pill-ok{background:#e1f5ee;color:#0f6e56;}
    .pill-muted{background:#eef1f5;color:#77808d;}
    .pill-default{background:#eeecfd;color:#4a41ac;}
    @media (max-width:640px){
        .gw-row{flex-wrap:wrap;column-gap:10px;row-gap:8px;}
        .gw-main{flex:1 1 140px;min-width:120px;}
        .gw-sub{display:none;}
        .gw-row .btn{margin-left:0;}
    }

    /* Edit drawer */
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
    .gwd-close{background:none;border:none;font-size:26px;line-height:1;color:#adb5bd;cursor:pointer;}
    .gwd-close:hover{color:#5b6472;}
    .gwd-status{display:flex;align-items:center;background:#f7f9fc;border:1px solid #eef1f5;border-radius:8px;padding:8px 10px;margin-bottom:16px;}
    .gwd-group-label{font-size:12px;text-transform:uppercase;letter-spacing:.03em;color:#8a95a5;margin:16px 0 8px;font-weight:600;}
    .gap-2{gap:.5rem;}
</style>
@stop

@section('js')
<script>
(function(){
    var drawer=document.getElementById('smsDrawer'),
        overlay=document.getElementById('smsOverlay'),
        body=document.getElementById('smsDrawerBody'),
        loadingHtml=body.innerHTML;

    function open(){ drawer.classList.add('open'); overlay.classList.add('open'); drawer.setAttribute('aria-hidden','false'); }
    function close(){ drawer.classList.remove('open'); overlay.classList.remove('open'); drawer.setAttribute('aria-hidden','true'); }

    function load(url){
        body.innerHTML=loadingHtml; open();
        fetch(url,{headers:{'X-Requested-With':'XMLHttpRequest'},credentials:'same-origin'})
            .then(function(r){ if(!r.ok) throw new Error(r.status); return r.text(); })
            .then(function(html){ body.innerHTML=html; })
            .catch(function(){ body.innerHTML='<div class="p-4 text-danger">Could not load this gateway. <a href="javascript:location.reload()">Reload</a>.</div>'; });
    }

    document.querySelectorAll('.sms-configure').forEach(function(btn){
        btn.addEventListener('click',function(){ load(btn.getAttribute('data-sms-url')); });
    });
    overlay.addEventListener('click',close);
    document.addEventListener('keydown',function(e){ if(e.key==='Escape' && drawer.classList.contains('open')) close(); });
    body.addEventListener('click',function(e){ if(e.target.closest('[data-gwd-close]')) close(); });
})();
</script>
@stop
