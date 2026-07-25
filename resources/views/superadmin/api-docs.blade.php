@extends('adminlte::page')

@section('title', 'API Documentation')

@section('content_header')
    <div class="d-flex flex-wrap align-items-center justify-content-between">
        <h1 class="mb-0"><i class="fas fa-plug text-indigo mr-2"></i>API Documentation</h1>
        <div class="apidoc-exports mt-2 mt-sm-0">
            <a href="{{ route('superadmin.api-docs.export', 'postman') }}" class="btn btn-sm apidoc-btn-ghost" title="Import into Postman">
                <i class="fas fa-rocket mr-1"></i> Postman Collection
            </a>
            <a href="{{ route('superadmin.api-docs.export', 'openapi') }}" class="btn btn-sm apidoc-btn-ghost" title="OpenAPI 3.0 (Swagger) spec">
                <i class="fas fa-file-code mr-1"></i> OpenAPI Spec
            </a>
            <a href="{{ route('superadmin.api-docs.export', 'json') }}" class="btn btn-sm apidoc-btn-ghost" title="Raw catalog JSON">
                <i class="fas fa-download mr-1"></i> JSON
            </a>
        </div>
    </div>
@stop

@section('content')
<style>
    .text-indigo { color: var(--tpl-primary-2); }
    .apidoc-btn-ghost {
        background: #fff; border: 1px solid #e2e8f0; color: #475569; border-radius: 8px;
        font-weight: 600; margin-left: 4px;
    }
    .apidoc-btn-ghost:hover { border-color: var(--tpl-primary-2); color: var(--tpl-primary-2); }

    /* Stat tiles */
    .apidoc-stat {
        background: #fff; border: 1px solid #eef0f4; border-radius: 14px;
        padding: 16px 18px; display: flex; align-items: center; gap: 14px;
        box-shadow: 0 1px 3px rgba(15, 23, 42, .04); height: 100%;
    }
    .apidoc-stat-ico {
        width: 44px; height: 44px; border-radius: 12px; display: flex;
        align-items: center; justify-content: center; font-size: 18px; color: #fff; flex: 0 0 44px;
    }
    .apidoc-stat-val { font-size: 22px; font-weight: 700; color: #0f172a; line-height: 1.1; }
    .apidoc-stat-lbl { font-size: 12px; color: #64748b; font-weight: 600; text-transform: uppercase; letter-spacing: .4px; }

    /* Toolbar */
    .apidoc-toolbar {
        background: #fff; border: 1px solid #eef0f4; border-radius: 14px;
        padding: 14px 16px; box-shadow: 0 1px 3px rgba(15, 23, 42, .04);
    }
    .apidoc-search {
        border: 1px solid #e2e8f0; border-radius: 10px; padding: 8px 12px 8px 36px;
        width: 100%; font-size: 14px; background: #f8fafc;
    }
    .apidoc-search:focus { outline: none; border-color: var(--tpl-primary-2); background: #fff; box-shadow: 0 0 0 3px color-mix(in srgb, var(--tpl-primary-2) 12%, transparent); }
    .apidoc-search-wrap { position: relative; }
    .apidoc-search-wrap .fa-search { position: absolute; left: 13px; top: 50%; transform: translateY(-50%); color: #94a3b8; font-size: 13px; }

    .apidoc-pill {
        display: inline-block; padding: 5px 13px; border-radius: 999px; font-size: 12.5px;
        font-weight: 600; color: #475569; background: #f1f5f9; border: 1px solid transparent;
        cursor: pointer; user-select: none; margin: 2px 3px 2px 0; transition: all .15s;
    }
    .apidoc-pill:hover { background: #e2e8f0; }
    .apidoc-pill.active { background: var(--tpl-primary-soft); color: var(--tpl-primary); border-color: var(--tpl-primary-border); }
    .apidoc-pill .badge { background: rgba(100, 116, 139, .14); color: inherit; font-weight: 700; margin-left: 4px; }

    /* Group cards */
    .apidoc-groupcard {
        background: #fff; border: 1px solid #eef0f4; border-radius: 16px; margin-bottom: 18px;
        box-shadow: 0 1px 3px rgba(15, 23, 42, .04); overflow: hidden;
    }
    .apidoc-grouphead {
        display: flex; align-items: center; gap: 13px; padding: 14px 18px; cursor: pointer;
        background: linear-gradient(180deg, #fafbff 0%, #fff 100%); user-select: none;
    }
    .apidoc-grouphead-ico {
        width: 38px; height: 38px; border-radius: 11px; color: #fff; flex: 0 0 38px;
        display: flex; align-items: center; justify-content: center; font-size: 15px;
    }
    .apidoc-grouphead-title { font-size: 15px; font-weight: 800; color: #0f172a; line-height: 1.2; }
    .apidoc-grouphead-sub { font-size: 11.5px; color: #94a3b8; font-weight: 500; }
    .apidoc-group-count {
        margin-left: auto; background: var(--tpl-primary-soft); color: var(--tpl-primary); font-weight: 700;
        font-size: 12px; border-radius: 999px; padding: 4px 12px;
    }
    .apidoc-grouphead .apidoc-chevron { color: #94a3b8; margin-left: 10px; transition: transform .2s; }
    .apidoc-groupsec.collapsed .apidoc-chevron { transform: rotate(-90deg); }
    .apidoc-groupbody { border-top: 1px solid #eef0f4; }
    .apidoc-groupsec.collapsed .apidoc-groupbody { display: none; }

    /* Feature sub-dividers inside a group */
    .apidoc-subdivider {
        display: flex; align-items: center; gap: 10px; padding: 14px 18px 6px;
        font-size: 11px; font-weight: 800; color: #6d7a90; text-transform: uppercase; letter-spacing: .9px;
    }
    .apidoc-subdivider i { color: var(--tpl-primary-border); font-size: 10px; }
    .apidoc-subdivider::after { content: ''; flex: 1; height: 1px; background: #eef0f4; }
    .apidoc-subdivider .apidoc-sub-count { font-weight: 700; color: #94a3b8; letter-spacing: 0; }

    /* Endpoint rows — flat list inside the group card */
    .apidoc-ep { background: #fff; border-top: 1px solid #f4f6fa; transition: background .15s, box-shadow .15s; }
    .apidoc-subsec .apidoc-ep:first-of-type { border-top: none; }
    .apidoc-ep:hover { background: #fafbff; }
    .apidoc-ep.open { background: #fbfcfe; box-shadow: inset 3px 0 0 var(--tpl-primary-2); }
    .apidoc-ep-head { display: flex; align-items: center; gap: 12px; padding: 11px 18px; cursor: pointer; flex-wrap: wrap; }
    .apidoc-method {
        font-size: 11px; font-weight: 800; letter-spacing: .5px; border-radius: 7px;
        padding: 4px 0; width: 62px; text-align: center; flex: 0 0 62px;
    }
    .m-GET    { background: var(--tpl-primary-soft); color: var(--tpl-primary); }
    .m-POST   { background: #ecfdf5; color: #059669; }
    .m-PUT, .m-PATCH { background: #fffbeb; color: #d97706; }
    .m-DELETE { background: #fef2f2; color: #dc2626; }
    .apidoc-uri { font-family: SFMono-Regular, Menlo, Consolas, monospace; font-size: 13px; color: #0f172a; font-weight: 600; word-break: break-all; }
    .apidoc-summary { font-size: 12.5px; color: #64748b; flex: 1 1 220px; min-width: 0; }
    .apidoc-tags { margin-left: auto; display: flex; gap: 4px; flex-wrap: wrap; }
    .apidoc-tag { font-size: 10.5px; font-weight: 700; padding: 3px 8px; border-radius: 6px; white-space: nowrap; }
    .t-auth   { background: #f0fdf4; color: #16a34a; }
    .t-public { background: #f8fafc; color: #64748b; border: 1px dashed #cbd5e1; }
    .t-module { background: #fdf4ff; color: #a21caf; }
    .t-perm   { background: #fff7ed; color: #c2410c; }

    /* Detail panel */
    .apidoc-ep-body { display: none; border-top: 1px solid #f1f5f9; padding: 14px 16px; background: #fbfcfe; }
    .apidoc-ep.open .apidoc-ep-body { display: block; }
    .apidoc-dt { font-size: 11px; font-weight: 700; color: #94a3b8; text-transform: uppercase; letter-spacing: .5px; margin-bottom: 4px; }
    .apidoc-chip {
        display: inline-block; font-family: Menlo, Consolas, monospace; font-size: 11.5px;
        background: #f1f5f9; color: #475569; border-radius: 6px; padding: 3px 8px; margin: 0 4px 4px 0;
    }
    .apidoc-curl {
        position: relative; background: #0f172a; color: #e2e8f0; border-radius: 10px;
        padding: 12px 14px; font-family: Menlo, Consolas, monospace; font-size: 12px;
        white-space: pre; overflow-x: auto; margin-bottom: 0;
    }
    .apidoc-copy {
        position: absolute; top: 8px; right: 8px; background: rgba(255, 255, 255, .08);
        border: none; color: #cbd5e1; border-radius: 6px; padding: 4px 9px; font-size: 11px; cursor: pointer;
    }
    .apidoc-copy:hover { background: rgba(255, 255, 255, .18); color: #fff; }
    .apidoc-kv { width: 100%; font-size: 12.5px; }
    .apidoc-kv td { padding: 3px 10px 3px 0; vertical-align: top; }
    .apidoc-kv td:first-child { font-family: Menlo, Consolas, monospace; color: var(--tpl-primary); white-space: nowrap; }
    .apidoc-kv td:last-child { color: #64748b; font-family: Menlo, Consolas, monospace; word-break: break-all; }

    .apidoc-empty { text-align: center; color: #94a3b8; padding: 60px 0; display: none; }
    .apidoc-empty i { font-size: 40px; margin-bottom: 12px; display: block; opacity: .5; }

    .apidoc-basebar {
        font-size: 12.5px; color: #64748b; background: var(--tpl-primary-soft); border: 1px solid var(--tpl-primary-soft);
        border-radius: 10px; padding: 8px 14px; margin-bottom: 14px;
    }
    .apidoc-basebar code { color: var(--tpl-primary); font-weight: 700; background: transparent; }
</style>

<div class="container-fluid pt-2">

    {{-- ============ Stats ============ --}}
    <div class="row">
        <div class="col-lg-3 col-6 mb-3">
            <div class="apidoc-stat">
                <div class="apidoc-stat-ico" style="background:var(--tpl-primary-2);"><i class="fas fa-plug"></i></div>
                <div>
                    <div class="apidoc-stat-val">{{ $stats['total'] }}</div>
                    <div class="apidoc-stat-lbl">Total Endpoints</div>
                </div>
            </div>
        </div>
        <div class="col-lg-3 col-6 mb-3">
            <div class="apidoc-stat">
                <div class="apidoc-stat-ico" style="background:#10b981;"><i class="fas fa-shield-alt"></i></div>
                <div>
                    <div class="apidoc-stat-val">{{ $stats['auth'] }}</div>
                    <div class="apidoc-stat-lbl">Token Protected</div>
                </div>
            </div>
        </div>
        <div class="col-lg-3 col-6 mb-3">
            <div class="apidoc-stat">
                <div class="apidoc-stat-ico" style="background:#a855f7;"><i class="fas fa-cubes"></i></div>
                <div>
                    <div class="apidoc-stat-val">{{ $stats['module_gated'] }}</div>
                    <div class="apidoc-stat-lbl">Module Gated</div>
                </div>
            </div>
        </div>
        <div class="col-lg-3 col-6 mb-3">
            <div class="apidoc-stat">
                <div class="apidoc-stat-ico" style="background:#f59e0b;"><i class="fas fa-unlock-alt"></i></div>
                <div>
                    <div class="apidoc-stat-val">{{ $stats['public'] }}</div>
                    <div class="apidoc-stat-lbl">Public Endpoints</div>
                </div>
            </div>
        </div>
    </div>

    <div class="apidoc-basebar">
        <i class="fas fa-info-circle mr-1"></i>
        Base URL: <code>{{ $baseUrl }}</code> &nbsp;·&nbsp; Docs are generated live from the route registry — always in sync with the deployed code.
    </div>

    {{-- ============ Toolbar ============ --}}
    <div class="apidoc-toolbar mb-3">
        <div class="row align-items-center">
            <div class="col-lg-4 mb-2 mb-lg-0">
                <div class="apidoc-search-wrap">
                    <i class="fas fa-search"></i>
                    <input type="text" id="apidocSearch" class="apidoc-search" placeholder="Search path, name or description…">
                </div>
            </div>
            <div class="col-lg-8">
                <span class="apidoc-pill active" data-filter="group" data-value="all">All <span class="badge">{{ $stats['total'] }}</span></span>
                @foreach($groupOrder as $g)
                    @if(isset($groups[$g]))
                        <span class="apidoc-pill" data-filter="group" data-value="{{ $g }}">{{ $g }} <span class="badge">{{ count($groups[$g]) }}</span></span>
                    @endif
                @endforeach
            </div>
        </div>
        <div class="mt-2">
            <span class="text-muted mr-2" style="font-size:12px;font-weight:700;">METHOD</span>
            <span class="apidoc-pill active" data-filter="method" data-value="all">All</span>
            @foreach(['GET', 'POST', 'PUT', 'PATCH', 'DELETE'] as $m)
                <span class="apidoc-pill" data-filter="method" data-value="{{ $m }}">{{ $m }}</span>
            @endforeach
            <span class="text-muted mx-2" style="font-size:12px;font-weight:700;">ACCESS</span>
            <span class="apidoc-pill active" data-filter="access" data-value="all">All</span>
            <span class="apidoc-pill" data-filter="access" data-value="auth">Token</span>
            <span class="apidoc-pill" data-filter="access" data-value="public">Public</span>
            <span class="apidoc-pill" data-filter="access" data-value="module">Module-gated</span>
        </div>
    </div>

    {{-- ============ Endpoint groups ============ --}}
    @php
        $groupMeta = [
            'Auth & Core'  => ['icon' => 'fas fa-key',          'color' => '#6366f1', 'blurb' => 'Login, OTP, face auth, branding & device tokens'],
            'Parent App'   => ['icon' => 'fas fa-user-friends', 'color' => '#0ea5e9', 'blurb' => 'Endpoints consumed by the parent / student mobile app'],
            'Staff App'    => ['icon' => 'fas fa-user-tie',     'color' => '#10b981', 'blurb' => 'Endpoints consumed by the staff mobile app'],
            'Driver App'   => ['icon' => 'fas fa-bus',          'color' => '#f59e0b', 'blurb' => 'Transport driver app — trips & GPS sync'],
            'Camera Agent' => ['icon' => 'fas fa-video',        'color' => '#a855f7', 'blurb' => 'IP-camera agent sync (API-key auth inside controller)'],
            'Webhooks'     => ['icon' => 'fas fa-bolt',         'color' => '#ef4444', 'blurb' => 'Inbound device / provider callbacks'],
            'Other'        => ['icon' => 'fas fa-ellipsis-h',   'color' => '#64748b', 'blurb' => 'Endpoints outside the v1 namespace'],
        ];
    @endphp

    @foreach($groupOrder as $groupName)
        @continue(!isset($groups[$groupName]))
        @php
            $meta  = $groupMeta[$groupName] ?? $groupMeta['Other'];
            $bySub = collect($groups[$groupName])->groupBy('subgroup');

            // Merge one-endpoint buckets into a leading "General" section so the
            // dividers only appear where they actually help scanning.
            $generalEps = collect();
            $subSections = [];
            foreach ($bySub as $sub => $list) {
                if ($sub === 'General' || count($list) === 1) {
                    $generalEps = $generalEps->merge($list);
                } else {
                    $subSections[$sub] = collect($list)->values();
                }
            }
            $sections = [];
            if ($generalEps->isNotEmpty()) {
                $sections['General'] = $generalEps->sortBy('uri')->values();
            }
            ksort($subSections);
            $sections = $sections + $subSections;
            $showDividers = count($sections) > 1;
        @endphp

        <div class="apidoc-groupsec apidoc-groupcard" data-group="{{ $groupName }}">
            <div class="apidoc-grouphead" onclick="this.parentElement.classList.toggle('collapsed')">
                <div class="apidoc-grouphead-ico" style="background: {{ $meta['color'] }};"><i class="{{ $meta['icon'] }}"></i></div>
                <div>
                    <div class="apidoc-grouphead-title">{{ $groupName }}</div>
                    <div class="apidoc-grouphead-sub">{{ $meta['blurb'] }}</div>
                </div>
                <span class="apidoc-group-count">{{ count($groups[$groupName]) }} endpoints</span>
                <i class="fas fa-chevron-down apidoc-chevron"></i>
            </div>

            <div class="apidoc-groupbody">
            @foreach($sections as $subName => $sectionEps)
            <div class="apidoc-subsec">
                @if($showDividers)
                    <div class="apidoc-subdivider">
                        <i class="fas fa-circle"></i> {{ $subName }}
                        <span class="apidoc-sub-count">{{ count($sectionEps) }}</span>
                    </div>
                @endif

                @foreach($sectionEps as $ep)
                <div class="apidoc-ep"
                     data-group="{{ $groupName }}"
                     data-methods="{{ implode(',', $ep['methods']) }}"
                     data-access="{{ $ep['auth'] ? 'auth' : 'public' }}{{ $ep['module'] ? ',module' : '' }}"
                     data-search="{{ strtolower($ep['uri'] . ' ' . ($ep['name'] ?? '') . ' ' . $ep['summary'] . ' ' . ($ep['controller'] ?? '')) }}">
                    <div class="apidoc-ep-head" onclick="this.parentElement.classList.toggle('open')">
                        @foreach($ep['methods'] as $m)
                            <span class="apidoc-method m-{{ $m }}">{{ $m }}</span>
                        @endforeach
                        <span class="apidoc-uri">/{{ $ep['uri'] }}</span>
                        <span class="apidoc-summary d-none d-md-inline">{{ Str::limit($ep['summary'], 90) }}</span>
                        <span class="apidoc-tags">
                            @if($ep['auth'])
                                <span class="apidoc-tag t-auth"><i class="fas fa-lock mr-1"></i>Token</span>
                            @else
                                <span class="apidoc-tag t-public">Public</span>
                            @endif
                            @if($ep['module'])
                                <span class="apidoc-tag t-module" title="Requires module"><i class="fas fa-cube mr-1"></i>{{ $ep['module'] }}</span>
                            @endif
                            @if($ep['permission'])
                                <span class="apidoc-tag t-perm" title="Requires permission"><i class="fas fa-key mr-1"></i>{{ Str::limit($ep['permission'], 34) }}</span>
                            @endif
                        </span>
                    </div>

                    <div class="apidoc-ep-body">
                        <div class="row">
                            <div class="col-lg-6 mb-3">
                                <div class="apidoc-dt">Description</div>
                                <div style="font-size:13px;color:#334155;">
                                    {{ $ep['summary'] }}
                                    @if($ep['description'])
                                        <div class="text-muted mt-1" style="font-size:12.5px;">{{ $ep['description'] }}</div>
                                    @endif
                                </div>

                                <div class="apidoc-dt mt-3">Handler</div>
                                <span class="apidoc-chip">{{ $ep['controller'] ?? 'n/a' }}</span>
                                @if($ep['name'])
                                    <span class="apidoc-chip" title="Route name">{{ $ep['name'] }}</span>
                                @endif

                                @if(!empty($ep['roles']))
                                    <div class="apidoc-dt mt-3">Allowed Roles</div>
                                    @foreach($ep['roles'] as $r)
                                        <span class="apidoc-chip">{{ $r }}</span>
                                    @endforeach
                                @endif

                                <div class="apidoc-dt mt-3">Middleware Chain</div>
                                @foreach($ep['middleware'] as $mw)
                                    <span class="apidoc-chip">{{ $mw }}</span>
                                @endforeach

                                @if(!empty($ep['path_params']))
                                    <div class="apidoc-dt mt-3">Path Parameters</div>
                                    @foreach($ep['path_params'] as $p)
                                        <span class="apidoc-chip">{{ '{' . $p . '}' }}</span>
                                    @endforeach
                                @endif

                                @if(!empty($ep['body_params']))
                                    <div class="apidoc-dt mt-3">Body Fields <span class="text-muted" style="text-transform:none;font-weight:500;">(detected from validation)</span></div>
                                    <table class="apidoc-kv">
                                        @foreach($ep['body_params'] as $field => $rule)
                                            <tr><td>{{ $field }}</td><td>{{ $rule }}</td></tr>
                                        @endforeach
                                    </table>
                                @endif
                            </div>
                            <div class="col-lg-6 mb-3">
                                <div class="apidoc-dt">Sample Request</div>
                                <pre class="apidoc-curl"><button type="button" class="apidoc-copy" onclick="apidocCopy(this)"><i class="fas fa-copy mr-1"></i>Copy</button>{{ $ep['curl'] }}</pre>
                                @if($ep['auth'])
                                    <div class="text-muted mt-2" style="font-size:12px;">
                                        <i class="fas fa-info-circle mr-1"></i>Obtain <code>&lt;token&gt;</code> via <code>POST /api/v1/login</code> (Sanctum bearer token).
                                    </div>
                                @endif
                            </div>
                        </div>
                    </div>
                </div>
                @endforeach
            </div>
            @endforeach
            </div>
        </div>
    @endforeach

    <div class="apidoc-empty" id="apidocEmpty">
        <i class="fas fa-search-minus"></i>
        No endpoints match your filters.
    </div>
</div>
@stop

@section('js')
<script>
(function () {
    var state = { group: 'all', method: 'all', access: 'all', q: '' };
    var rows = Array.prototype.slice.call(document.querySelectorAll('.apidoc-ep'));
    var sections = Array.prototype.slice.call(document.querySelectorAll('.apidoc-groupsec'));
    var empty = document.getElementById('apidocEmpty');

    function apply() {
        var visible = 0;
        rows.forEach(function (row) {
            var ok = true;
            if (state.group !== 'all' && row.dataset.group !== state.group) ok = false;
            if (ok && state.method !== 'all' && row.dataset.methods.split(',').indexOf(state.method) === -1) ok = false;
            if (ok && state.access !== 'all' && row.dataset.access.split(',').indexOf(state.access) === -1) ok = false;
            if (ok && state.q && row.dataset.search.indexOf(state.q) === -1) ok = false;
            row.style.display = ok ? '' : 'none';
            if (ok) visible++;
        });
        var filtering = state.group !== 'all' || state.method !== 'all' || state.access !== 'all' || state.q !== '';
        document.querySelectorAll('.apidoc-subsec').forEach(function (sub) {
            var shown = sub.querySelectorAll('.apidoc-ep:not([style*="display: none"])').length;
            sub.style.display = shown ? '' : 'none';
        });
        sections.forEach(function (sec) {
            var shown = sec.querySelectorAll('.apidoc-ep:not([style*="display: none"])').length;
            sec.style.display = shown ? '' : 'none';
            var count = sec.querySelector('.apidoc-group-count');
            if (count) count.textContent = shown + ' endpoint' + (shown === 1 ? '' : 's');
            // Never leave matches hidden inside a collapsed group while filtering.
            if (filtering && shown) sec.classList.remove('collapsed');
        });
        empty.style.display = visible ? 'none' : 'block';
    }

    document.querySelectorAll('.apidoc-pill').forEach(function (pill) {
        pill.addEventListener('click', function () {
            var filter = pill.dataset.filter;
            document.querySelectorAll('.apidoc-pill[data-filter="' + filter + '"]').forEach(function (p) {
                p.classList.remove('active');
            });
            pill.classList.add('active');
            state[filter] = pill.dataset.value;
            apply();
        });
    });

    var search = document.getElementById('apidocSearch');
    var timer = null;
    search.addEventListener('input', function () {
        clearTimeout(timer);
        timer = setTimeout(function () {
            state.q = search.value.trim().toLowerCase();
            apply();
        }, 150);
    });
})();

function apidocCopy(btn) {
    var pre = btn.parentElement;
    var text = pre.textContent.replace(/^\s*Copy/, '').trim();
    (navigator.clipboard ? navigator.clipboard.writeText(text) : Promise.reject()).then(function () {
        btn.innerHTML = '<i class="fas fa-check mr-1"></i>Copied';
        setTimeout(function () { btn.innerHTML = '<i class="fas fa-copy mr-1"></i>Copy'; }, 1500);
    }).catch(function () {
        var ta = document.createElement('textarea');
        ta.value = text; document.body.appendChild(ta); ta.select();
        document.execCommand('copy'); document.body.removeChild(ta);
        btn.innerHTML = '<i class="fas fa-check mr-1"></i>Copied';
        setTimeout(function () { btn.innerHTML = '<i class="fas fa-copy mr-1"></i>Copy'; }, 1500);
    });
}
</script>
@stop
