@extends('adminlte::page')

@section('title', 'Server Settings')

@section('content_header')
    <h1><i class="fas fa-hdd text-primary mr-2"></i>Server Settings</h1>
@stop

@section('css')
<style>
    .infra-lead{color:#8a95a5;font-size:13.5px;max-width:920px;}
    .infra-stats{margin-top:2px;}
    .infra-stat{border-radius:12px;padding:13px 15px;margin-bottom:15px;display:flex;align-items:center;gap:12px;border:1px solid transparent;height:calc(100% - 15px);}
    .infra-stat-ico{width:42px;height:42px;border-radius:11px;display:flex;align-items:center;justify-content:center;font-size:17px;flex-shrink:0;color:#fff;}
    .infra-stat-l{font-size:12.5px;font-weight:500;}
    .infra-stat-v{font-size:17px;font-weight:700;line-height:1.2;}
    .s-blue{background:#eaf2fe;border-color:#d3e4fb;} .s-blue .infra-stat-ico{background:#2f7fe0;} .s-blue .infra-stat-l{color:#3d6aa6;} .s-blue .infra-stat-v{color:#184e8f;}
    .s-green{background:#e6f6ef;border-color:#cdecdd;} .s-green .infra-stat-ico{background:#1a9e6f;} .s-green .infra-stat-l{color:#3f8168;} .s-green .infra-stat-v{color:#0f6e4c;}
    .s-amber{background:#fdf2df;border-color:#f7e6c4;} .s-amber .infra-stat-ico{background:#d68a13;} .s-amber .infra-stat-l{color:#977033;} .s-amber .infra-stat-v{color:#8a5a0a;}
    .s-slate{background:#eef1f5;border-color:#e0e5ec;} .s-slate .infra-stat-ico{background:#6b7684;} .s-slate .infra-stat-l{color:#5b6472;} .s-slate .infra-stat-v{color:#3a4048;}
    .s-red{background:#fdecec;border-color:#f7cfcf;} .s-red .infra-stat-ico{background:#d9534f;} .s-red .infra-stat-l{color:#a5504d;} .s-red .infra-stat-v{color:#912f2b;}

    .infra-sec-title{font-size:12px;text-transform:uppercase;letter-spacing:.04em;color:#8a95a5;font-weight:700;margin:6px 0 12px;display:flex;align-items:center;gap:8px;}
    .infra-grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(258px,1fr));gap:14px;}
    .infra-card{display:flex;align-items:flex-start;gap:13px;text-align:left;background:#fff;border:1px solid #eef1f5;border-radius:14px;padding:16px 16px;cursor:pointer;transition:transform .13s,box-shadow .13s,border-color .13s;width:100%;}
    .infra-card:hover{transform:translateY(-2px);box-shadow:0 10px 24px rgba(30,50,90,.10);border-color:#cfe0fa;}
    .infra-card-ico{width:44px;height:44px;flex-shrink:0;border-radius:11px;background:#eaf2fe;color:#2f7fe0;display:flex;align-items:center;justify-content:center;font-size:18px;}
    .infra-card.is-cloud .infra-card-ico{background:#eafaf3;color:#1a9e6f;}
    .infra-card.is-migrate .infra-card-ico{background:#eef0fe;color:#5b52d6;}
    .infra-card.is-other .infra-card-ico{background:#f1f3f6;color:#6b7684;}
    .infra-card-body{flex:1;min-width:0;}
    .infra-card-title{font-weight:600;color:#2c3038;font-size:14.5px;display:flex;align-items:center;gap:7px;flex-wrap:wrap;}
    .infra-card-blurb{font-size:12.5px;color:#8a95a5;margin-top:3px;line-height:1.4;}
    .infra-card-arrow{color:#c2cad6;font-size:12px;align-self:center;flex-shrink:0;transition:transform .13s,color .13s;}
    .infra-card:hover .infra-card-arrow{color:#2f7fe0;transform:translateX(3px);}
    .infra-chip{font-size:10.5px;padding:2px 8px;border-radius:20px;font-weight:600;white-space:nowrap;}
    .chip-ok{background:#e1f5ee;color:#0f6e56;} .chip-warn{background:#faeeda;color:#854f0b;} .chip-muted{background:#eef1f5;color:#6b7684;}
    .infra-revertbar{margin:20px 0 4px;}

    /* Slide-in drawer (matches the Gateways / Settings command-center pattern) */
    .infra-overlay{position:fixed;inset:0;background:rgba(20,25,35,.45);opacity:0;visibility:hidden;transition:opacity .2s;z-index:1040;}
    .infra-overlay.open{opacity:1;visibility:visible;}
    .infra-drawer{position:fixed;top:0;right:0;height:100%;width:640px;max-width:96vw;background:#f6f8fb;
                  box-shadow:-6px 0 30px rgba(0,0,0,.16);transform:translateX(100%);
                  transition:transform .26s cubic-bezier(.4,0,.2,1);z-index:1050;display:flex;flex-direction:column;overflow:hidden;}
    .infra-drawer.open{transform:translateX(0);}
    .infra-dhead{display:flex;align-items:center;justify-content:space-between;padding:14px 20px;background:#fff;border-bottom:1px solid #eef1f5;flex-shrink:0;}
    .infra-dhead-main{display:flex;align-items:center;gap:12px;min-width:0;}
    .infra-dhead-ico{width:40px;height:40px;border-radius:10px;background:linear-gradient(135deg,#2f7fe0,#6157d6);color:#fff;display:flex;align-items:center;justify-content:center;font-size:16px;flex-shrink:0;}
    .infra-dhead h4{margin:0;font-size:17px;font-weight:700;color:#2c3038;line-height:1.15;}
    .infra-dhead-sub{font-size:12px;color:#8a95a5;}
    .infra-dclose{background:none;border:none;font-size:28px;line-height:1;color:#adb5bd;cursor:pointer;transition:color .15s;}
    .infra-dclose:hover{color:#2c3038;}
    .infra-dbody{flex:1;overflow-y:auto;padding:20px 22px;}
    .infra-dbody > .tab-content > .tab-pane > h5:first-child{margin-top:0;}
    .infra-dbody .tab-pane{background:#fff;border:1px solid #eef1f5;border-radius:14px;padding:20px 22px;box-shadow:0 2px 12px rgba(20,30,50,.04);}
    /* Narrow drawer → stack all columns full-width for a clean, native feel */
    .infra-dbody .row > [class*="col-md-"]{flex:0 0 100%;max-width:100%;}

    @media (max-width:768px){
        .infra-drawer{width:100vw;max-width:100vw;}
        .infra-grid{grid-template-columns:1fr;}
        .infra-dbody{padding:16px;}
    }
</style>
@stop

@section('content')
@php
    $groupKeys = array_keys($groups);
    $firstGroup = $groupKeys[0] ?? null;
    $blurbs = [
        'application' => 'Name, URL, environment, timezone, locale & demo mode.',
        'cache_queue' => 'Cache store, session driver, queue connection & worker mode.',
        'redis'       => 'Redis client, host, port & password.',
        'cloud'       => 'Connect an S3 / Wasabi bucket and set its region & keys.',
        'logging'     => 'Log channel, level & retention window.',
    ];
@endphp
<div class="container-fluid">

    <p class="text-muted">
        Edit every environment setting, connect a cloud storage bucket, and manage server configuration
        without SSH or cPanel file access. Changes are written to <code>.env</code> and take effect immediately.
        <span class="badge badge-dark ml-1"><i class="fas fa-lock mr-1"></i>Root Admin Only</span>
    </p>

    @unless($envWritable)
        <div class="alert alert-danger">
            <i class="fas fa-exclamation-triangle mr-1"></i>
            The <code>.env</code> file is <strong>not writable</strong> by the web server. Saving is disabled.
            Set the file to <code>644</code> and its folder to <code>755</code>, then reload this page.
        </div>
    @endunless

    @php($demoLocked = (bool) config('app.demo_mode'))
    @if($demoLocked)
        <div class="alert alert-danger shadow-sm">
            <i class="fas fa-user-shield mr-1"></i>
            <strong>Demo mode is ON</strong> — server settings are <u>read-only</u>. Saving, testing connections,
            reverting and media migration are disabled for security (demo logins must not change server
            configuration). To leave demo mode, set <code>DEMO_MODE=false</code> directly in the <code>.env</code>
            file on the server — it cannot be changed from here, otherwise a demo visitor could simply switch it off.
        </div>
    @endif

    {{-- Live status at a glance --}}
    <div class="row infra-stats">
        <div class="col-lg-3 col-6"><div class="infra-stat {{ $publicIsCloud ? 's-blue' : 's-slate' }}">
            <div class="infra-stat-ico"><i class="fas {{ $publicIsCloud ? 'fa-cloud' : 'fa-hdd' }}"></i></div>
            <div><div class="infra-stat-l">Media served from</div><div class="infra-stat-v">{{ $publicIsCloud ? 'Cloud bucket' : 'Local disk' }}</div></div>
        </div></div>
        <div class="col-lg-3 col-6"><div class="infra-stat {{ $cloudSupported ? 's-green' : 's-red' }}">
            <div class="infra-stat-ico"><i class="fas {{ $cloudSupported ? 'fa-check-circle' : 'fa-times-circle' }}"></i></div>
            <div><div class="infra-stat-l">Cloud storage</div><div class="infra-stat-v">{{ $cloudSupported ? 'Available' : 'Not installed' }}</div></div>
        </div></div>
        <div class="col-lg-3 col-6"><div class="infra-stat {{ $redisSupported ? 's-green' : 's-slate' }}">
            <div class="infra-stat-ico"><i class="fas fa-bolt"></i></div>
            <div><div class="infra-stat-l">Redis</div><div class="infra-stat-v">{{ $redisSupported ? 'Available' : 'Not installed' }}</div></div>
        </div></div>
        <div class="col-lg-3 col-6"><div class="infra-stat {{ $envWritable ? 's-amber' : 's-red' }}">
            <div class="infra-stat-ico"><i class="fas {{ $envWritable ? 'fa-unlock-alt' : 'fa-lock' }}"></i></div>
            <div><div class="infra-stat-l">.env file</div><div class="infra-stat-v">{{ $envWritable ? 'Writable' : 'Locked' }}</div></div>
        </div></div>
    </div>

    {{-- Section launcher — click a card to slide open its settings drawer --}}
    <div class="infra-sec-title"><i class="fas fa-sliders-h"></i> Configure</div>
    <div class="infra-grid">
        @foreach($groups as $gKey => $group)
            <button type="button" class="infra-card {{ $gKey === 'cloud' ? 'is-cloud' : '' }}"
                    data-infra-open="tab-{{ $gKey }}" data-infra-title="{{ $group['label'] }}"
                    data-infra-icon="{{ $group['icon'] ?? 'fas fa-cog' }}">
                <span class="infra-card-ico"><i class="{{ $group['icon'] ?? 'fas fa-cog' }}"></i></span>
                <span class="infra-card-body">
                    <span class="infra-card-title">
                        {{ $group['label'] }}
                        @if(($group['capability_ok'] ?? true) === false)
                            <span class="infra-chip chip-warn">not installed</span>
                        @elseif($gKey === 'cloud' && $cloudConfigured)
                            <span class="infra-chip chip-ok">connected</span>
                        @endif
                    </span>
                    <span class="infra-card-blurb">{{ $blurbs[$gKey] ?? 'Configure these settings.' }}</span>
                </span>
                <i class="fas fa-chevron-right infra-card-arrow"></i>
            </button>
        @endforeach

        <button type="button" class="infra-card is-migrate"
                data-infra-open="tab-migration" data-infra-title="Migrate media to cloud"
                data-infra-icon="fas fa-truck-moving">
            <span class="infra-card-ico"><i class="fas fa-truck-moving"></i></span>
            <span class="infra-card-body">
                <span class="infra-card-title">
                    Migrate to cloud
                    <span class="infra-chip {{ $cloudConfigured ? 'chip-ok' : 'chip-muted' }}">{{ $cloudConfigured ? 'ready' : 'connect bucket' }}</span>
                </span>
                <span class="infra-card-blurb">Copy all media (public + private) to the bucket, then cut over.</span>
            </span>
            <i class="fas fa-chevron-right infra-card-arrow"></i>
        </button>

        <button type="button" class="infra-card is-migrate"
                data-infra-open="tab-reconcile" data-infra-title="Compare &amp; Restore"
                data-infra-icon="fas fa-code-branch">
            <span class="infra-card-ico"><i class="fas fa-code-branch"></i></span>
            <span class="infra-card-body">
                <span class="infra-card-title">Compare &amp; Restore</span>
                <span class="infra-card-blurb">Diff local vs cloud and restore missing files either way.</span>
            </span>
            <i class="fas fa-chevron-right infra-card-arrow"></i>
        </button>

        <button type="button" class="infra-card is-other"
                data-infra-open="tab-unmanaged" data-infra-title="Other .env keys"
                data-infra-icon="fas fa-list">
            <span class="infra-card-ico"><i class="fas fa-list"></i></span>
            <span class="infra-card-body">
                <span class="infra-card-title">Other keys <span class="infra-chip chip-muted">{{ count($unmanaged) }}</span></span>
                <span class="infra-card-blurb">Read-only view of every unmanaged key in your .env.</span>
            </span>
            <i class="fas fa-chevron-right infra-card-arrow"></i>
        </button>
    </div>

    @if($hasBackup)
        <div class="infra-revertbar">
            <button type="button" id="btn-revert" class="btn btn-outline-danger btn-sm"
                {{ ($envWritable && !$demoLocked) ? '' : 'disabled' }}
                @if($demoLocked) title="Disabled in demo mode" @endif>
                <i class="fas fa-history mr-1"></i> Revert last change (.env.backup)
            </button>
        </div>
    @endif

    {{-- ============ Slide-in settings drawer ============ --}}
    <div id="infraOverlay" class="infra-overlay"></div>
    <aside id="infraDrawer" class="infra-drawer" aria-hidden="true">
        <header class="infra-dhead">
            <div class="infra-dhead-main">
                <span class="infra-dhead-ico"><i id="infraDIcon" class="fas fa-cog"></i></span>
                <div>
                    <h4 id="infraDTitle">Settings</h4>
                    <span class="infra-dhead-sub">Written to <code>.env</code> · takes effect immediately</span>
                </div>
            </div>
            <button type="button" class="infra-dclose" data-infra-close aria-label="Close">&times;</button>
        </header>
        <div class="infra-dbody">
            <div class="tab-content">

                @foreach($groups as $gKey => $group)
                    <div class="tab-pane fade {{ $loop->first ? 'show active' : '' }}" id="tab-{{ $gKey }}" role="tabpanel">

                        @if(($group['capability_ok'] ?? true) === false)
                            <div class="alert alert-warning">
                                <i class="fas fa-plug mr-1"></i>
                                This feature is <strong>not installed on this server</strong>. You can enter values,
                                but the connection test and live use will not work until the required package/extension
                                is enabled. Contact support to enable it.
                            </div>
                        @endif

                        @if($gKey === 'cloud')
                            <div class="callout callout-info bg-light py-2">
                                <label class="mb-1"><i class="fas fa-magic mr-1"></i> Quick setup — pick your provider and we fill the tricky fields</label>
                                <div class="form-row align-items-end">
                                    <div class="col-md-4">
                                        <select id="cloud-provider" class="form-control form-control-sm">
                                            <option value="">— Choose provider —</option>
                                            <option value="aws">Amazon S3 (AWS)</option>
                                            <option value="wasabi">Wasabi</option>
                                        </select>
                                    </div>
                                    <div class="col-md-4" id="cloud-hint-wrap">
                                        <input type="text" id="cloud-provider-arg" class="form-control form-control-sm d-none">
                                    </div>
                                    <div class="col-md-4">
                                        <small id="cloud-provider-help" class="text-muted"></small>
                                    </div>
                                </div>
                            </div>
                        @endif

                        <form class="infra-form" data-group="{{ $gKey }}">
                            <div class="row">
                                @foreach($group['fields'] as $envKey => $f)
                                    <div class="col-md-6">
                                        <div class="form-group">
                                            <label class="mb-1">
                                                {{ $f['label'] }}
                                                <code class="text-muted small">{{ $envKey }}</code>
                                                @if($f['danger'] ?? false)
                                                    <i class="fas fa-exclamation-triangle text-warning ml-1"
                                                       title="Changing this can break the site"></i>
                                                @endif
                                            </label>

                                            @switch($f['type'])
                                                @case('select')
                                                    <select name="{{ $envKey }}" class="form-control form-control-sm"
                                                        {{ $envWritable ? '' : 'disabled' }}>
                                                        @foreach($f['options'] as $opt)
                                                            <option value="{{ $opt }}" {{ (string)$f['value'] === (string)$opt ? 'selected' : '' }}>{{ $opt }}</option>
                                                        @endforeach
                                                    </select>
                                                    @break

                                                @case('bool')
                                                    <select name="{{ $envKey }}" class="form-control form-control-sm"
                                                        {{ $envWritable ? '' : 'disabled' }}>
                                                        <option value="true"  {{ $f['value'] === 'true'  ? 'selected' : '' }}>ON (true)</option>
                                                        <option value="false" {{ $f['value'] !== 'true'  ? 'selected' : '' }}>OFF (false)</option>
                                                    </select>
                                                    @break

                                                @case('secret')
                                                    <div class="input-group input-group-sm">
                                                        <input type="password" name="{{ $envKey }}" class="form-control secret-field"
                                                            data-has-value="{{ $f['has_value'] ? '1' : '0' }}"
                                                            placeholder="{{ $f['has_value'] ? '•••••••• (unchanged — leave blank to keep)' : 'not set' }}"
                                                            autocomplete="new-password" {{ $envWritable ? '' : 'disabled' }}>
                                                        <div class="input-group-append">
                                                            <button type="button" class="btn btn-outline-secondary toggle-secret" tabindex="-1">
                                                                <i class="fas fa-eye"></i>
                                                            </button>
                                                        </div>
                                                    </div>
                                                    @break

                                                @default
                                                    <input type="{{ $f['type'] === 'int' ? 'number' : ($f['type'] === 'email' ? 'email' : 'text') }}"
                                                        name="{{ $envKey }}" class="form-control form-control-sm"
                                                        value="{{ $f['value'] }}" {{ $envWritable ? '' : 'disabled' }}>
                                            @endswitch

                                            @if(!empty($f['help']))
                                                <small class="form-text text-muted">{{ $f['help'] }}</small>
                                            @endif
                                        </div>
                                    </div>
                                @endforeach
                            </div>

                            <div class="d-flex align-items-center flex-wrap mt-2">
                                <button type="submit" class="btn btn-primary btn-sm mr-2"
                                    {{ ($envWritable && !$demoLocked) ? '' : 'disabled' }}
                                    @if($demoLocked) title="Disabled in demo mode" @endif>
                                    <i class="fas {{ $demoLocked ? 'fa-lock' : 'fa-save' }} mr-1"></i> Save {{ $group['label'] }}
                                </button>

                                @if(!empty($group['test']))
                                    <button type="button" class="btn btn-outline-info btn-sm mr-2 btn-test"
                                        data-group="{{ $gKey }}" data-type="{{ $group['test'] }}"
                                        {{ $demoLocked ? 'disabled title=Disabled-in-demo-mode' : '' }}>
                                        <i class="fas fa-vial mr-1"></i> Test Connection
                                    </button>
                                @endif

                                <span class="infra-status ml-2 small"></span>
                            </div>
                        </form>
                    </div>
                @endforeach

                {{-- ============ Media Migration ============ --}}
                <div class="tab-pane fade" id="tab-migration" role="tabpanel">
                    <h5><i class="fas fa-truck-moving mr-1"></i> Migrate media to cloud storage</h5>
                    <p class="text-muted">
                        Copies <strong>all</strong> uploaded media to your cloud bucket in one pass:
                        public assets (logos, gallery, website) to the bucket root, and private PII
                        (student/staff documents, marksheets, admission papers, homework submissions)
                        to the bucket's <code>private/</code> prefix &mdash; which stays non-public and
                        is served only through short-lived signed links. Copying runs in small
                        resumable batches while the live site keeps serving locally. Nothing switches
                        over until you click <strong>Cut over</strong> (which flips public and private
                        together), and local files are kept so <strong>Rollback</strong> is instant.
                    </p>

                    @if(!$cloudConfigured)
                        <div class="alert alert-warning">
                            <i class="fas fa-plug mr-1"></i>
                            No cloud bucket is connected yet. Go to the <strong>Cloud Storage</strong> tab,
                            enter your bucket details, run <strong>Test Connection</strong>, and Save — then come back here.
                        </div>
                    @endif

                    <div id="mig-panel" class="{{ $cloudConfigured ? '' : 'd-none' }}">
                        <div class="progress mb-2" style="height: 22px;">
                            <div id="mig-bar" class="progress-bar progress-bar-striped" role="progressbar" style="width: 0%;">0%</div>
                        </div>
                        <p class="mb-2">
                            <span class="badge badge-secondary" id="mig-state">idle</span>
                            <span class="text-muted small ml-2" id="mig-counts"></span>
                        </p>

                        <div class="btn-group btn-group-sm mb-2" role="group">
                            <button type="button" id="mig-plan" class="btn btn-outline-primary">
                                <i class="fas fa-clipboard-list mr-1"></i> 1. Plan
                            </button>
                            <button type="button" id="mig-start" class="btn btn-primary" disabled>
                                <i class="fas fa-play mr-1"></i> 2. Start / Resume
                            </button>
                            <button type="button" id="mig-pause" class="btn btn-outline-secondary" disabled>
                                <i class="fas fa-pause mr-1"></i> Pause
                            </button>
                            <button type="button" id="mig-cutover" class="btn btn-success" disabled>
                                <i class="fas fa-exchange-alt mr-1"></i> 3. Cut over
                            </button>
                        </div>
                        <div class="btn-group btn-group-sm mb-2 ml-2" role="group">
                            <button type="button" id="mig-rollback" class="btn btn-outline-danger">
                                <i class="fas fa-history mr-1"></i> Rollback
                            </button>
                            <button type="button" id="mig-reset" class="btn btn-outline-dark">
                                <i class="fas fa-trash mr-1"></i> Clear run
                            </button>
                        </div>

                        <div id="mig-msg" class="small mt-2"></div>
                    </div>
                </div>

                {{-- ============ Compare & Restore ============ --}}
                <div class="tab-pane fade" id="tab-reconcile" role="tabpanel">
                    <h5><i class="fas fa-code-branch mr-1"></i> Compare local &amp; cloud, then restore</h5>
                    <p class="text-muted">
                        Scans both the local <code>public</code> disk and your cloud bucket and reports the
                        differences. Use it to finish a half-done bucket, or to <strong>restore media back
                        to a rebuilt server</strong> from the surviving bucket. Nothing changes until you Apply.
                    </p>

                    @if(!$cloudConfigured)
                        <div class="alert alert-warning">
                            <i class="fas fa-plug mr-1"></i>
                            Connect a cloud bucket in the <strong>Cloud Storage</strong> tab first.
                        </div>
                    @endif

                    <div id="rec-panel" class="{{ $cloudConfigured ? '' : 'd-none' }}">
                        <button type="button" id="rec-scan" class="btn btn-outline-primary btn-sm mb-3">
                            <i class="fas fa-search mr-1"></i> Scan &amp; compare
                        </button>

                        <div id="rec-results" class="d-none">
                            <div class="row">
                                <div class="col-md-4">
                                    <div class="info-box bg-light">
                                        <span class="info-box-icon"><i class="fas fa-cloud-upload-alt text-primary"></i></span>
                                        <div class="info-box-content">
                                            <span class="info-box-text">Missing in cloud → push up</span>
                                            <span class="info-box-number" id="rec-up">0</span>
                                            <small class="text-muted" id="rec-up-b"></small>
                                        </div>
                                    </div>
                                </div>
                                <div class="col-md-4">
                                    <div class="info-box bg-light">
                                        <span class="info-box-icon"><i class="fas fa-cloud-download-alt text-success"></i></span>
                                        <div class="info-box-content">
                                            <span class="info-box-text">Missing locally → restore down</span>
                                            <span class="info-box-number" id="rec-down">0</span>
                                            <small class="text-muted" id="rec-down-b"></small>
                                        </div>
                                    </div>
                                </div>
                                <div class="col-md-4">
                                    <div class="info-box bg-light">
                                        <span class="info-box-icon"><i class="fas fa-exclamation-triangle text-warning"></i></span>
                                        <div class="info-box-content">
                                            <span class="info-box-text">Size conflicts</span>
                                            <span class="info-box-number" id="rec-conf">0</span>
                                            <small class="text-muted" id="rec-conf-b"></small>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <div id="rec-conflict-box" class="d-none alert alert-warning">
                                <strong>Resolve size conflicts:</strong> these files exist on both sides with
                                different sizes. Choose which copy wins, then Resolve.
                                <div class="input-group input-group-sm mt-2" style="max-width:480px;">
                                    <select id="rec-policy" class="form-control">
                                        <option value="source">Local copy wins (overwrite cloud)</option>
                                        <option value="dest">Cloud copy wins (overwrite local)</option>
                                        <option value="skip">Skip — leave both untouched</option>
                                    </select>
                                    <div class="input-group-append">
                                        <button type="button" id="rec-resolve" class="btn btn-warning">Resolve</button>
                                    </div>
                                </div>
                            </div>

                            <div class="progress mb-2 mt-3" style="height: 20px;">
                                <div id="rec-bar" class="progress-bar bg-info" role="progressbar" style="width:0%">0%</div>
                            </div>

                            <button type="button" id="rec-apply" class="btn btn-primary btn-sm">
                                <i class="fas fa-play mr-1"></i> Apply (copy up + restore down)
                            </button>
                            <button type="button" id="rec-clear" class="btn btn-outline-dark btn-sm">
                                <i class="fas fa-trash mr-1"></i> Clear
                            </button>
                            <div id="rec-msg" class="small mt-2"></div>
                        </div>
                    </div>
                </div>

                {{-- ============ Unmanaged keys ============ --}}
                <div class="tab-pane fade" id="tab-unmanaged" role="tabpanel">
                    <p class="text-muted">
                        These keys exist in your <code>.env</code> but are not managed by this editor. They are shown
                        read-only so nothing is hidden. Edit them via a file manager if needed.
                    </p>
                    <div class="table-responsive">
                        <table class="table table-sm table-striped">
                            <thead><tr><th style="width:40%">Key</th><th>Value</th></tr></thead>
                            <tbody>
                                @forelse($unmanaged as $k => $v)
                                    <tr><td><code>{{ $k }}</code></td><td class="text-monospace small">{{ $v === '' ? '(empty)' : $v }}</td></tr>
                                @empty
                                    <tr><td colspan="2" class="text-muted">Every key in .env is managed by this editor.</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>

            </div>
        </div>
    </aside>
</div>
@stop

@section('js')
<script>
(function () {
    const CSRF = '{{ csrf_token() }}';
    const URLS = {
        save:   '{{ route('superadmin.infra.env.save') }}',
        revert: '{{ route('superadmin.infra.env.revert') }}',
        test:   '{{ url('superadmin/infrastructure/env/test') }}',
        migPlan:     '{{ route('superadmin.infra.migrate.plan') }}',
        migStep:     '{{ route('superadmin.infra.migrate.step') }}',
        migStatus:   '{{ route('superadmin.infra.migrate.status') }}',
        migCutover:  '{{ route('superadmin.infra.migrate.cutover') }}',
        migRollback: '{{ route('superadmin.infra.migrate.rollback') }}',
        migReset:    '{{ route('superadmin.infra.migrate.reset') }}',
        recScan:    '{{ route('superadmin.infra.reconcile.plan') }}',
        recStatus:  '{{ route('superadmin.infra.reconcile.status') }}',
        recResolve: '{{ route('superadmin.infra.reconcile.resolve') }}',
    };
    const INITIAL_RUN = @json($latestRun);
    const SECRET_UNCHANGED = '__UNCHANGED__';

    function setStatus(el, ok, msg) {
        el.innerHTML = (ok ? '<span class="text-success"><i class="fas fa-check-circle mr-1"></i>'
                           : '<span class="text-danger"><i class="fas fa-times-circle mr-1"></i>') + msg + '</span>';
    }

    // Collect a form's values, substituting the sentinel for untouched secrets.
    function collectValues(form) {
        const values = {};
        form.querySelectorAll('[name]').forEach(function (input) {
            let val = input.value;
            if (input.classList.contains('secret-field') && val === '') {
                val = SECRET_UNCHANGED; // controller skips this — keeps stored secret
            }
            values[input.name] = val;
        });
        return values;
    }

    // Reveal/hide secret fields
    document.querySelectorAll('.toggle-secret').forEach(function (btn) {
        btn.addEventListener('click', function () {
            const input = btn.closest('.input-group').querySelector('input');
            const icon = btn.querySelector('i');
            if (input.type === 'password') { input.type = 'text'; icon.className = 'fas fa-eye-slash'; }
            else { input.type = 'password'; icon.className = 'fas fa-eye'; }
        });
    });

    // Save a group
    document.querySelectorAll('.infra-form').forEach(function (form) {
        form.addEventListener('submit', function (e) {
            e.preventDefault();
            const status = form.querySelector('.infra-status');
            const btn = form.querySelector('button[type=submit]');
            status.textContent = '';
            btn.disabled = true;

            fetch(URLS.save, {
                method: 'POST',
                headers: { 'X-CSRF-TOKEN': CSRF, 'Accept': 'application/json', 'Content-Type': 'application/json' },
                body: JSON.stringify({ group: form.dataset.group, values: collectValues(form) }),
            })
            .then(r => r.json().then(d => ({ ok: r.ok, d })))
            .then(({ ok, d }) => {
                setStatus(status, ok && d.success, d.message || (ok ? 'Saved.' : 'Save failed.'));
                // Blank out secret fields after a successful save so they show "unchanged".
                if (ok && d.success) form.querySelectorAll('.secret-field').forEach(s => { s.value = ''; s.dataset.hasValue = '1'; });
            })
            .catch(() => setStatus(status, false, 'Network error while saving.'))
            .finally(() => { btn.disabled = false; });
        });
    });

    // Test a connection using the submitted (unsaved) values
    document.querySelectorAll('.btn-test').forEach(function (btn) {
        btn.addEventListener('click', function () {
            const form = document.querySelector('.infra-form[data-group="' + btn.dataset.group + '"]');
            const status = form.querySelector('.infra-status');
            const original = btn.innerHTML;
            btn.disabled = true;
            btn.innerHTML = '<i class="fas fa-spinner fa-spin mr-1"></i> Testing…';
            status.textContent = '';

            fetch(URLS.test + '/' + btn.dataset.type, {
                method: 'POST',
                headers: { 'X-CSRF-TOKEN': CSRF, 'Accept': 'application/json', 'Content-Type': 'application/json' },
                body: JSON.stringify({ values: collectValues(form) }),
            })
            .then(r => r.json())
            .then(d => setStatus(status, d.success, d.message || 'Test complete.'))
            .catch(() => setStatus(status, false, 'Network error during test.'))
            .finally(() => { btn.disabled = false; btn.innerHTML = original; });
        });
    });

    // ================= Cloud provider presets =================
    (function () {
        const sel = document.getElementById('cloud-provider');
        if (!sel) return;
        const form = document.querySelector('.infra-form[data-group="cloud"]');
        const arg = document.getElementById('cloud-provider-arg');
        const help = document.getElementById('cloud-provider-help');
        const field = name => form ? form.querySelector('[name="' + name + '"]') : null;

        function set(name, val) { const f = field(name); if (f && val !== null) f.value = val; }

        // Provider recipes. `arg` is the one extra piece we need from the user
        // to finish the endpoint (Wasabi = region; AWS needs none).
        const RECIPES = {
            aws: {
                argLabel: null,
                region: 'us-east-1', pathStyle: 'false',
                endpoint: () => '',
                help: 'AWS derives the endpoint automatically. Fill Region, Bucket and keys below. Public URL can stay blank.',
            },
            wasabi: {
                argLabel: 'Region (e.g. us-east-1)',
                region: r => r || '', pathStyle: 'true',
                endpoint: r => r ? ('https://s3.' + r + '.wasabisys.com') : '',
                help: 'Wasabi endpoint follows the region. Enter your bucket region above.',
            },
        };

        function apply() {
            const r = RECIPES[sel.value];
            help.textContent = r ? r.help : '';
            if (!r) { arg.classList.add('d-none'); return; }

            if (r.argLabel) { arg.classList.remove('d-none'); arg.placeholder = r.argLabel; }
            else { arg.classList.add('d-none'); arg.value = ''; }

            const a = arg.value.trim();
            set('PUBLIC_CLOUD_PATH_STYLE', r.pathStyle);
            set('PUBLIC_CLOUD_REGION', typeof r.region === 'function' ? r.region(a) : r.region);
            set('PUBLIC_CLOUD_ENDPOINT', r.endpoint(a));
        }

        sel.addEventListener('change', apply);
        arg.addEventListener('input', apply);
    })();

    // ================= Media migration =================
    (function () {
        const el = id => document.getElementById(id);
        const bar = el('mig-bar'), stateEl = el('mig-state'), countsEl = el('mig-counts'), msgEl = el('mig-msg');
        if (!bar) return; // panel not on page

        let running = false;

        function jpost(url, body) {
            return fetch(url, {
                method: 'POST',
                headers: { 'X-CSRF-TOKEN': CSRF, 'Accept': 'application/json', 'Content-Type': 'application/json' },
                body: JSON.stringify(body || {}),
            }).then(r => r.json());
        }

        function fmtBytes(n) {
            n = Number(n) || 0;
            if (n < 1024) return n + ' B';
            if (n < 1048576) return (n / 1024).toFixed(1) + ' KB';
            if (n < 1073741824) return (n / 1048576).toFixed(1) + ' MB';
            return (n / 1073741824).toFixed(2) + ' GB';
        }

        function render(s) {
            if (!s || s.state === 'none') {
                stateEl.textContent = 'not planned';
                countsEl.textContent = '';
                bar.style.width = '0%'; bar.textContent = '0%';
                el('mig-start').disabled = true;
                el('mig-cutover').disabled = true;
                return;
            }
            if (s.mode === 'reconcile') {
                stateEl.textContent = 'reconcile run active';
                countsEl.textContent = '';
                el('mig-start').disabled = true;
                el('mig-cutover').disabled = true;
                setMsg(false, 'A Compare & Restore run is active. Use that tab, or Clear the run there before migrating.');
                return;
            }
            const pct = s.percent || 0;
            bar.style.width = pct + '%'; bar.textContent = pct + '%';
            bar.className = 'progress-bar progress-bar-striped' + (s.failed_files > 0 ? ' bg-warning' : (s.state === 'cutover' ? ' bg-success' : ''));
            stateEl.textContent = s.state;
            countsEl.textContent = `${s.done_files}/${s.total_files} files · ${fmtBytes(s.done_bytes)} of ${fmtBytes(s.total_bytes)}`
                + (s.failed_files > 0 ? ` · ${s.failed_files} failed` : '');

            const notTerminal = !['cutover', 'rolled_back'].includes(s.state);
            el('mig-start').disabled = running || !notTerminal || s.finished_copying;
            el('mig-cutover').disabled = !s.can_cutover;
        }

        function setMsg(ok, text) {
            msgEl.innerHTML = text ? ('<span class="text-' + (ok ? 'success' : 'danger') + '">' + text + '</span>') : '';
        }

        function loop() {
            if (!running) return;
            jpost(URLS.migStep).then(s => {
                render(s);
                if (s.state === 'completed' || s.finished_copying) {
                    running = false;
                    el('mig-pause').disabled = true;
                    setMsg(true, s.failed_files > 0
                        ? 'Copy finished with ' + s.failed_files + ' failure(s). Review, then Rollback or re-plan.'
                        : 'All files copied and verified. You can now Cut over.');
                    return;
                }
                if (!s.success) { running = false; setMsg(false, s.message || 'Step failed.'); return; }
                setTimeout(loop, 150);
            }).catch(() => { running = false; setMsg(false, 'Network error during copy.'); });
        }

        el('mig-plan').addEventListener('click', function () {
            setMsg(true, 'Scanning files…');
            jpost(URLS.migPlan, { source_disk: 'public', dest_disk: 'public_cloud' })
                .then(s => { render(s); setMsg(s.success !== false, s.message || ('Planned ' + s.total_files + ' files.')); })
                .catch(() => setMsg(false, 'Network error while planning.'));
        });

        el('mig-start').addEventListener('click', function () {
            running = true;
            el('mig-pause').disabled = false;
            el('mig-start').disabled = true;
            setMsg(true, 'Copying…');
            loop();
        });

        el('mig-pause').addEventListener('click', function () {
            running = false;
            el('mig-pause').disabled = true;
            fetch(URLS.migStatus).then(r => r.json()).then(render);
            setMsg(true, 'Paused. Click Start / Resume to continue.');
        });

        el('mig-cutover').addEventListener('click', function () {
            if (!confirm('Switch the live site to serve media from the cloud bucket? Local files are kept; you can Rollback instantly.')) return;
            jpost(URLS.migCutover).then(s => { setMsg(s.success, s.message); fetch(URLS.migStatus).then(r => r.json()).then(render); });
        });

        el('mig-rollback').addEventListener('click', function () {
            if (!confirm('Roll back to serving media locally?')) return;
            jpost(URLS.migRollback).then(s => { setMsg(s.success, s.message); fetch(URLS.migStatus).then(r => r.json()).then(render); });
        });

        el('mig-reset').addEventListener('click', function () {
            if (!confirm('Clear the current migration run? This does not delete any files.')) return;
            jpost(URLS.migReset).then(s => { setMsg(s.success, s.message); render(null); });
        });

        render(INITIAL_RUN);
    })();

    // ================= Compare & Restore =================
    (function () {
        const el = id => document.getElementById(id);
        const scanBtn = el('rec-scan');
        if (!scanBtn) return;
        const results = el('rec-results'), bar = el('rec-bar'), msg = el('rec-msg');
        let running = false;

        function jpost(url, body) {
            return fetch(url, {
                method: 'POST',
                headers: { 'X-CSRF-TOKEN': CSRF, 'Accept': 'application/json', 'Content-Type': 'application/json' },
                body: JSON.stringify(body || {}),
            }).then(r => r.json());
        }
        function fmtBytes(n) {
            n = Number(n) || 0;
            if (n < 1024) return n + ' B';
            if (n < 1048576) return (n / 1024).toFixed(1) + ' KB';
            if (n < 1073741824) return (n / 1048576).toFixed(1) + ' MB';
            return (n / 1073741824).toFixed(2) + ' GB';
        }
        function setMsg(ok, t) { msg.innerHTML = t ? ('<span class="text-' + (ok ? 'success' : 'danger') + '">' + t + '</span>') : ''; }

        function render(s) {
            if (!s || s.state === 'none' || s.mode !== 'reconcile') {
                results.classList.add('d-none');
                if (s && s.state !== 'none' && s.mode && s.mode !== 'reconcile') {
                    setMsg(false, 'A ' + s.mode + ' run is currently active. Clear it in the Migration tab before comparing.');
                }
                return;
            }
            results.classList.remove('d-none');
            const sum = s.summary || {};
            const up = sum.copy_up || { files: 0, bytes: 0 };
            const down = sum.restore_down || { files: 0, bytes: 0 };
            const conf = sum.conflict || { files: 0, bytes: 0 };
            el('rec-up').textContent = up.files;      el('rec-up-b').textContent = fmtBytes(up.bytes);
            el('rec-down').textContent = down.files;  el('rec-down-b').textContent = fmtBytes(down.bytes);
            el('rec-conf').textContent = conf.files;  el('rec-conf-b').textContent = fmtBytes(conf.bytes);
            el('rec-conflict-box').classList.toggle('d-none', conf.files === 0);
            const pct = s.percent || 0;
            bar.style.width = pct + '%'; bar.textContent = pct + '%';
            el('rec-apply').disabled = running || s.finished_copying || s.total_files === 0;
        }

        function loop() {
            if (!running) return;
            jpost(URLS.migStep).then(s => {
                // migStep returns plain status; refresh full reconcile payload for summary
                fetch(URLS.recStatus).then(r => r.json()).then(render);
                if (s.state === 'completed' || s.finished_copying) {
                    running = false;
                    setMsg(true, s.failed_files > 0 ? ('Done with ' + s.failed_files + ' failure(s).') : 'Reconcile complete.');
                    return;
                }
                if (s.success === false) { running = false; setMsg(false, s.message || 'Step failed.'); return; }
                setTimeout(loop, 150);
            }).catch(() => { running = false; setMsg(false, 'Network error during copy.'); });
        }

        scanBtn.addEventListener('click', function () {
            setMsg(true, 'Scanning both sides…');
            jpost(URLS.recScan, { source_disk: 'public', dest_disk: 'public_cloud' })
                .then(s => { render(s); if (s.success !== false) setMsg(true, 'Scan complete.'); else setMsg(false, s.message); })
                .catch(() => setMsg(false, 'Network error while scanning.'));
        });

        el('rec-resolve').addEventListener('click', function () {
            jpost(URLS.recResolve, { policy: el('rec-policy').value })
                .then(s => { setMsg(s.success, s.message); fetch(URLS.recStatus).then(r => r.json()).then(render); });
        });

        el('rec-apply').addEventListener('click', function () {
            running = true; el('rec-apply').disabled = true; setMsg(true, 'Applying…'); loop();
        });

        el('rec-clear').addEventListener('click', function () {
            if (!confirm('Clear the current compare run? No files are deleted.')) return;
            jpost(URLS.migReset).then(s => { setMsg(s.success, s.message); results.classList.add('d-none'); });
        });

        // If a reconcile run already exists, show it on load.
        if (INITIAL_RUN && INITIAL_RUN.mode === 'reconcile') {
            fetch(URLS.recStatus).then(r => r.json()).then(render);
        }
    })();

    // Revert to backup
    const revertBtn = document.getElementById('btn-revert');
    if (revertBtn) {
        revertBtn.addEventListener('click', function () {
            if (!confirm('Restore the previous .env from backup? This overwrites your current .env.')) return;
            revertBtn.disabled = true;
            fetch(URLS.revert, {
                method: 'POST',
                headers: { 'X-CSRF-TOKEN': CSRF, 'Accept': 'application/json', 'Content-Type': 'application/json' },
                body: '{}',
            })
            .then(r => r.json())
            .then(d => { alert(d.message); if (d.success) location.reload(); })
            .catch(() => alert('Network error while reverting.'))
            .finally(() => { revertBtn.disabled = false; });
        });
    }
})();
</script>

<script>
// Section drawer — opens a slide-in panel and reveals the matching pane.
// All panes stay in the DOM, so the settings/migration JS above binds normally.
(function () {
    var drawer  = document.getElementById('infraDrawer');
    if (!drawer) return;
    var overlay = document.getElementById('infraOverlay'),
        titleEl = document.getElementById('infraDTitle'),
        iconEl  = document.getElementById('infraDIcon'),
        body    = drawer.querySelector('.infra-dbody'),
        panes   = [].slice.call(drawer.querySelectorAll('.tab-pane'));

    function open()  { drawer.classList.add('open'); overlay.classList.add('open'); drawer.setAttribute('aria-hidden', 'false'); document.body.style.overflow = 'hidden'; }
    function close() { drawer.classList.remove('open'); overlay.classList.remove('open'); drawer.setAttribute('aria-hidden', 'true'); document.body.style.overflow = ''; }

    function show(paneId, title, icon) {
        panes.forEach(function (p) {
            var on = p.id === paneId;
            p.classList.toggle('active', on);
            p.classList.toggle('show', on);
        });
        if (title) titleEl.textContent = title;
        if (icon)  iconEl.className = icon;
        if (body)  body.scrollTop = 0;
        open();
    }

    document.querySelectorAll('[data-infra-open]').forEach(function (btn) {
        btn.addEventListener('click', function () {
            show(btn.getAttribute('data-infra-open'),
                 btn.getAttribute('data-infra-title'),
                 btn.getAttribute('data-infra-icon'));
        });
    });

    overlay.addEventListener('click', close);
    drawer.addEventListener('click', function (e) { if (e.target.closest('[data-infra-close]')) close(); });
    document.addEventListener('keydown', function (e) { if (e.key === 'Escape' && drawer.classList.contains('open')) close(); });
})();

@if($demoLocked)
// Demo mode: media migration & compare/restore are state-changing — lock
// every action button in those tabs (backend also rejects with 403).
document.addEventListener('DOMContentLoaded', function () {
    document.querySelectorAll('#tab-migration button, #tab-reconcile button').forEach(function (b) {
        b.disabled = true;
        b.title = 'Disabled in demo mode';
    });
});
@endif
</script>
@stop
