@extends('adminlte::page')

@section('title', 'Storage Center')

@section('content_header')
    <div class="d-flex flex-wrap align-items-center justify-content-between">
        <h1 class="m-0"><i class="fas fa-chart-pie text-primary mr-2"></i>Storage Center</h1>
        <div class="d-flex align-items-center mt-2 mt-sm-0">
            @if($lastScannedAt)
                <span class="text-muted small mr-3">
                    <i class="far fa-clock mr-1"></i>Last scanned {{ \Carbon\Carbon::parse($lastScannedAt)->diffForHumans() }}
                </span>
            @endif
            <form method="POST" action="{{ route('superadmin.storage.rescan') }}" class="m-0">
                @csrf
                <button type="submit" class="tpl-btn-primary">
                    <i class="fas fa-sync-alt mr-1"></i> Rescan now
                </button>
            </form>
        </div>
    </div>
@stop

@section('content')
@php
    // Byte formatter reused everywhere on this page.
    $fmt = function ($bytes) {
        $bytes = (int) $bytes;
        if ($bytes <= 0) return '0 B';
        $u = ['B','KB','MB','GB','TB'];
        $i = min((int) floor(log($bytes, 1024)), count($u) - 1);
        return round($bytes / (1024 ** $i), $i >= 2 ? 2 : 0) . ' ' . $u[$i];
    };
    $pct = function ($part, $whole) {
        $whole = (float) $whole;
        return $whole > 0 ? round($part / $whole * 100, 1) : 0;
    };
    // Rotating palette for module bars.
    $barColors = ['#4f46e5','#059669','#2563eb','#d97706','#db2777','#7c3aed','#0891b2','#dc2626','#65a30d','#0d9488'];
@endphp

<div class="container-fluid">

@if(!$report)
    {{-- ============ Empty state ============ --}}
    <div class="sc-empty">
        <i class="fas fa-database"></i>
        <h4>No storage snapshot yet</h4>
        <p class="text-muted">Run the first scan to see where your disk is going — by module, file type and database table.</p>
        <form method="POST" action="{{ route('superadmin.storage.rescan') }}">
            @csrf
            <button type="submit" class="tpl-btn-primary"><i class="fas fa-play mr-1"></i> Run first scan</button>
        </form>
    </div>
@else

    @if(!empty($report['truncated']))
        <div class="alert alert-warning">
            <i class="fas fa-exclamation-triangle mr-1"></i>
            This scan hit its time budget, so figures are <strong>partial</strong>. Run “Rescan now” off-peak for a full picture.
        </div>
    @endif

    @foreach(($report['cloud'] ?? []) as $note)
        <div class="alert alert-info py-2"><i class="fas fa-cloud mr-1"></i>{{ $note }}</div>
    @endforeach

    {{-- ============ Vital cards ============ --}}
    @php
        $disk = $report['disk'] ?? [];
        $topModule = collect($report['module_groups'] ?? [])->first();
    @endphp
    <div class="row">
        <div class="col-lg-3 col-6">
            <div class="sc-vital">
                <div class="sc-vital-ico" style="background:#4f46e5"><i class="fas fa-hdd"></i></div>
                <div class="sc-vital-body">
                    <div class="sc-vital-label">Disk Used</div>
                    <div class="sc-vital-value">{{ $disk['used_percent'] ?? 0 }}%</div>
                    <div class="progress sc-vital-bar"><div class="progress-bar" style="width: {{ $disk['used_percent'] ?? 0 }}%; background:#4f46e5"></div></div>
                    <div class="sc-vital-sub">{{ $fmt($disk['used_bytes'] ?? 0) }} of {{ $fmt($disk['total_bytes'] ?? 0) }} · {{ $fmt($disk['free_bytes'] ?? 0) }} free</div>
                </div>
            </div>
        </div>
        <div class="col-lg-3 col-6">
            <div class="sc-vital">
                <div class="sc-vital-ico" style="background:#059669"><i class="fas fa-photo-video"></i></div>
                <div class="sc-vital-body">
                    <div class="sc-vital-label">Media Files</div>
                    <div class="sc-vital-value">{{ $fmt($report['media_total'] ?? 0) }}</div>
                    <div class="sc-vital-sub">{{ number_format($report['media_files'] ?? 0) }} files</div>
                </div>
            </div>
        </div>
        <div class="col-lg-3 col-6">
            <div class="sc-vital">
                <div class="sc-vital-ico" style="background:#2563eb"><i class="fas fa-database"></i></div>
                <div class="sc-vital-body">
                    <div class="sc-vital-label">Database</div>
                    <div class="sc-vital-value">{{ $fmt($report['database']['total_bytes'] ?? 0) }}</div>
                    <div class="sc-vital-sub">{{ number_format($report['database']['total_rows'] ?? 0) }} rows · {{ $report['database']['table_count'] ?? 0 }} tables</div>
                </div>
            </div>
        </div>
        <div class="col-lg-3 col-6">
            <div class="sc-vital">
                <div class="sc-vital-ico" style="background:#d97706"><i class="fas fa-trophy"></i></div>
                <div class="sc-vital-body">
                    <div class="sc-vital-label">Largest Module</div>
                    <div class="sc-vital-value" style="font-size:20px">{{ $topModule['module'] ?? '—' }}</div>
                    <div class="sc-vital-sub">{{ $topModule ? $fmt($topModule['bytes']) : 'no media' }}</div>
                </div>
            </div>
        </div>
    </div>

    @php
        $typeIcons = ['images'=>'fa-image','pdf'=>'fa-file-pdf','documents'=>'fa-file-alt','video'=>'fa-file-video','audio'=>'fa-file-audio','archives'=>'fa-file-archive','other'=>'fa-file'];
        $typeColors = ['images'=>'#059669','pdf'=>'#dc2626','documents'=>'#2563eb','video'=>'#7c3aed','audio'=>'#db2777','archives'=>'#d97706','other'=>'#6b7280'];
        $mediaTotal = $report['media_total'] ?? 0;

        // Composition bar: top module groups + a combined "Other" tail so tiny
        // groups don't produce invisible slivers.
        $groupsAll = collect($report['module_groups'] ?? [])->values();
        $groupsTop = $groupsAll->take(7);
        $groupsTail = $groupsAll->slice(7);
        $comp = [];
        foreach ($groupsTop as $i => $g) {
            $comp[] = ['label' => $g['module'], 'bytes' => $g['bytes'], 'color' => $barColors[$i % count($barColors)]];
        }
        if ($groupsTail->isNotEmpty()) {
            $comp[] = ['label' => 'Other (' . $groupsTail->count() . ')', 'bytes' => $groupsTail->sum('bytes'), 'color' => '#9ca3af'];
        }

        // Donut (file types) as a single conic-gradient string.
        $ftTotal = collect($report['file_types'] ?? [])->sum('bytes');
        $stops = [];
        $acc = 0;
        foreach (($report['file_types'] ?? []) as $t) {
            $p = $ftTotal > 0 ? $t['bytes'] / $ftTotal * 100 : 0;
            $c = $typeColors[$t['category']] ?? '#6b7280';
            $stops[] = "$c {$acc}% " . ($acc + $p) . '%';
            $acc += $p;
        }
        $donut = count($stops) ? 'conic-gradient(' . implode(',', $stops) . ')' : 'conic-gradient(#e5e7eb 0 100%)';

        // Empty/near-empty folder decluttering.
        $emptyCount = collect($report['modules'] ?? [])->where('bytes', 0)->count();
    @endphp

    {{-- ============ Composition header (visual overview) ============ --}}
    <div class="row">
        <div class="col-lg-7">
            <div class="tpl-card no-hover mb-3 h-100">
                <div class="tpl-card-head">
                    <div class="tpl-card-title"><i class="fas fa-chart-bar"></i> Storage Composition</div>
                    <span class="tpl-chip is-muted">{{ $fmt($mediaTotal) }} media</span>
                </div>
                <div class="tpl-card-body">
                    <div class="sc-stack">
                        @foreach($comp as $c)
                            @php $w = $pct($c['bytes'], $mediaTotal); @endphp
                            @if($w > 0)
                                <div class="sc-stack-seg" style="width: {{ $w }}%; background: {{ $c['color'] }}"
                                     title="{{ $c['label'] }} — {{ $fmt($c['bytes']) }} ({{ $w }}%)"></div>
                            @endif
                        @endforeach
                    </div>
                    <div class="sc-legend">
                        @foreach($comp as $c)
                            <div class="sc-legend-item">
                                <span class="sc-dot" style="background: {{ $c['color'] }}"></span>
                                <span class="sc-legend-label">{{ $c['label'] }}</span>
                                <span class="sc-legend-val">{{ $fmt($c['bytes']) }} · {{ $pct($c['bytes'], $mediaTotal) }}%</span>
                            </div>
                        @endforeach
                    </div>
                </div>
            </div>
        </div>

        {{-- ============ By file type (donut) ============ --}}
        <div class="col-lg-5">
            <div class="tpl-card no-hover mb-3 h-100">
                <div class="tpl-card-head">
                    <div class="tpl-card-title"><i class="fas fa-shapes"></i> By File Type</div>
                </div>
                <div class="tpl-card-body">
                    @if($ftTotal > 0)
                        <div class="sc-donut-wrap">
                            <div class="sc-donut" style="background: {{ $donut }}">
                                <div class="sc-donut-hole">
                                    <div class="sc-donut-total">{{ $fmt($ftTotal) }}</div>
                                    <div class="sc-donut-sub">total</div>
                                </div>
                            </div>
                            <div class="sc-donut-legend">
                                @foreach(($report['file_types'] ?? []) as $t)
                                    <div class="sc-legend-item">
                                        <span class="sc-dot" style="background: {{ $typeColors[$t['category']] ?? '#6b7280' }}"></span>
                                        <span class="sc-legend-label text-capitalize">{{ $t['category'] }}</span>
                                        <span class="sc-legend-val">{{ number_format($t['files']) }} · {{ $fmt($t['bytes']) }}</span>
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    @else
                        <p class="text-muted text-center mb-0 py-4">No files scanned.</p>
                    @endif
                </div>
            </div>
        </div>
    </div>

    <div class="row">
        {{-- ============ Storage by Module (headline table) ============ --}}
        <div class="col-lg-7">
            <div class="tpl-card no-hover mb-3" id="sc-module-card">
                <div class="tpl-card-head">
                    <div class="tpl-card-title"><i class="fas fa-layer-group"></i> Storage by Module</div>
                    @if($emptyCount > 0)
                        <label class="sc-toggle mb-0">
                            <input type="checkbox" id="sc-show-empty"> Show {{ $emptyCount }} empty
                        </label>
                    @endif
                </div>
                <div class="tpl-card-body p-0">
                    <table class="table tpl-table mb-0">
                        <thead>
                            <tr>
                                <th>Folder</th>
                                <th class="text-nowrap">Module</th>
                                <th class="text-right">Files</th>
                                <th class="text-right">Size</th>
                                <th style="width:150px">Share</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse(($report['modules'] ?? []) as $i => $m)
                                @php $share = $pct($m['bytes'], $mediaTotal); @endphp
                                <tr class="{{ $m['bytes'] == 0 ? 'sc-empty-row' : '' }}">
                                    <td>
                                        <i class="fas fa-fw {{ $m['icon'] }} text-muted mr-1"></i>{{ $m['label'] }}
                                        <div class="text-muted small">{{ $m['slug'] }}</div>
                                    </td>
                                    <td class="text-nowrap"><span class="tpl-chip is-indigo">{{ $m['module'] }}</span></td>
                                    <td class="text-right">{{ number_format($m['files']) }}</td>
                                    <td class="text-right font-weight-bold">{{ $fmt($m['bytes']) }}</td>
                                    <td>
                                        <div class="sc-share">
                                            <div class="sc-bar"><div class="sc-bar-fill" style="width: {{ $m['bytes'] > 0 ? max($share, 2) : 0 }}%; background: {{ $barColors[$i % count($barColors)] }}"></div></div>
                                            <span class="sc-share-pct">{{ $share }}%</span>
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="5" class="text-center text-muted py-4">No media folders found.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <div class="col-lg-5">
            {{-- ============ Other storage ============ --}}
            <div class="tpl-card no-hover mb-3">
                <div class="tpl-card-head">
                    <div class="tpl-card-title"><i class="fas fa-boxes"></i> Other Storage</div>
                </div>
                <div class="tpl-card-body p-0">
                    <table class="table tpl-table mb-0">
                        <tbody>
                            @foreach(($report['other'] ?? []) as $o)
                                <tr>
                                    <td><i class="fas fa-fw {{ $o['icon'] }} text-muted mr-1"></i>{{ $o['label'] }}</td>
                                    <td class="text-right text-muted small">{{ number_format($o['files']) }} files</td>
                                    <td class="text-right font-weight-bold">{{ $fmt($o['bytes']) }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>

            {{-- ============ Largest files ============ --}}
            <div class="tpl-card no-hover mb-3">
                <div class="tpl-card-head">
                    <div class="tpl-card-title"><i class="fas fa-weight-hanging"></i> Largest Files</div>
                </div>
                <div class="tpl-card-body p-0">
                    <table class="table tpl-table mb-0">
                        <tbody>
                            @forelse(collect($report['largest_files'] ?? [])->take(10) as $f)
                                <tr>
                                    <td class="text-truncate" style="max-width:260px" title="{{ $f['path'] }}">{{ $f['path'] }}</td>
                                    <td class="text-right font-weight-bold text-nowrap">{{ $fmt($f['bytes']) }}</td>
                                </tr>
                            @empty
                                <tr><td class="text-center text-muted py-4">No files scanned.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    {{-- ============ Database tables (full width) ============ --}}
    <div class="tpl-card no-hover mb-3">
        <div class="tpl-card-head">
            <div class="tpl-card-title"><i class="fas fa-table"></i> Database Tables</div>
            <span class="tpl-chip is-muted">Top 20 by size · {{ $fmt($report['database']['total_bytes'] ?? 0) }} total</span>
        </div>
        <div class="tpl-card-body p-0">
            <div class="table-responsive">
                <table class="table tpl-table mb-0">
                    <thead>
                        <tr>
                            <th>Table</th>
                            <th class="text-right">Rows</th>
                            <th class="text-right">Data</th>
                            <th class="text-right">Index</th>
                            <th class="text-right">Total</th>
                            <th style="width:160px">Share</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse(collect($report['database']['tables'] ?? [])->take(20) as $t)
                            @php $dbShare = $pct($t['size_bytes'], $report['database']['total_bytes'] ?? 0); @endphp
                            <tr>
                                <td class="font-weight-500">{{ $t['name'] }}</td>
                                <td class="text-right">{{ number_format($t['rows']) }}</td>
                                <td class="text-right text-muted small">{{ $fmt($t['data_bytes']) }}</td>
                                <td class="text-right text-muted small">{{ $fmt($t['index_bytes']) }}</td>
                                <td class="text-right font-weight-bold">{{ $fmt($t['size_bytes']) }}</td>
                                <td>
                                    <div class="sc-share">
                                        <div class="sc-bar"><div class="sc-bar-fill" style="width: {{ max($dbShare, 2) }}%; background: #2563eb"></div></div>
                                        <span class="sc-share-pct">{{ $dbShare }}%</span>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="text-center text-muted py-4">No table stats available.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    {{-- ============ Cleanup ============ --}}
    <div class="tpl-card no-hover mb-3">
        <div class="tpl-card-head">
            <div class="tpl-card-title"><i class="fas fa-broom"></i> Optimize &amp; Clean Up</div>
            <span class="tpl-chip is-amber">Safe actions</span>
        </div>
        <div class="tpl-card-body">
            <p class="text-muted mb-3">These actions remove only regenerable or expired files. Nothing here touches live media or database records.</p>
            <div class="row">
                <div class="col-md-3 col-6 mb-2">
                    <form method="POST" action="{{ route('superadmin.storage.clear-temp') }}" onsubmit="return confirm('Delete all temporary/scratch files? They will be recreated as needed.');">
                        @csrf
                        <button class="sc-clean-btn"><i class="fas fa-hourglass-half"></i><span>Clear Temp Files</span></button>
                    </form>
                </div>
                <div class="col-md-3 col-6 mb-2">
                    <form method="POST" action="{{ route('superadmin.storage.prune-logs') }}" onsubmit="return confirm('Delete rotated log files older than {{ (int) config('storage_modules.log_keep_days', 14) }} days? The current log is kept.');">
                        @csrf
                        <button class="sc-clean-btn"><i class="fas fa-file-alt"></i><span>Prune Old Logs</span></button>
                    </form>
                </div>
                <div class="col-md-3 col-6 mb-2">
                    <form method="POST" action="{{ route('superadmin.storage.clear-cache') }}" onsubmit="return confirm('Clear compiled views and framework data cache? They regenerate automatically.');">
                        @csrf
                        <button class="sc-clean-btn"><i class="fas fa-bolt"></i><span>Clear Compiled Cache</span></button>
                    </form>
                </div>
                <div class="col-md-3 col-6 mb-2">
                    <a href="{{ route('superadmin.storage.orphans') }}" class="sc-clean-btn sc-clean-btn--review">
                        <i class="fas fa-search"></i><span>Review Orphaned Files</span>
                    </a>
                </div>
            </div>
        </div>
    </div>

@endif
</div>
@stop

@push('css')
<style>
    .sc-vital { display:flex; align-items:center; gap:12px; background:#fff; border:1px solid var(--tpl-border); border-radius:12px; padding:14px 16px; margin-bottom:15px; box-shadow:0 2px 8px rgba(20,30,50,.04); }
    .sc-vital-ico { width:46px; height:46px; border-radius:12px; display:flex; align-items:center; justify-content:center; color:#fff; font-size:18px; flex-shrink:0; }
    .sc-vital-body { min-width:0; flex:1; }
    .sc-vital-label { font-size:11px; text-transform:uppercase; letter-spacing:.04em; color:var(--tpl-text-3); font-weight:600; }
    .sc-vital-value { font-size:24px; font-weight:700; color:var(--tpl-text); line-height:1.15; }
    .sc-vital-sub { font-size:11.5px; color:var(--tpl-text-3); }
    .sc-vital-bar { height:5px; margin:5px 0 3px; border-radius:4px; background:var(--tpl-divider); }

    .sc-bar { height:8px; border-radius:5px; background:var(--tpl-divider); overflow:hidden; flex:1; }
    .sc-bar-fill { height:100%; border-radius:5px; transition:width .3s ease; }
    .sc-share { display:flex; align-items:center; gap:8px; }
    .sc-share-pct { font-size:11.5px; color:var(--tpl-text-3); min-width:34px; text-align:right; font-variant-numeric:tabular-nums; }

    /* Composition stacked bar + legend */
    .sc-stack { display:flex; height:26px; border-radius:8px; overflow:hidden; background:var(--tpl-divider); box-shadow:inset 0 0 0 1px rgba(0,0,0,.02); }
    .sc-stack-seg { height:100%; transition:.3s; }
    .sc-stack-seg:hover { filter:brightness(1.08); }
    .sc-legend { display:grid; grid-template-columns:repeat(2, minmax(0,1fr)); gap:6px 18px; margin-top:16px; }
    .sc-legend-item { display:flex; align-items:center; gap:8px; font-size:12.5px; min-width:0; }
    .sc-dot { width:10px; height:10px; border-radius:3px; flex-shrink:0; }
    .sc-legend-label { color:var(--tpl-text-2); font-weight:500; white-space:nowrap; overflow:hidden; text-overflow:ellipsis; }
    .sc-legend-val { color:var(--tpl-text-3); margin-left:auto; white-space:nowrap; font-variant-numeric:tabular-nums; }

    /* Donut */
    .sc-donut-wrap { display:flex; align-items:center; gap:18px; }
    .sc-donut { width:132px; height:132px; border-radius:50%; flex-shrink:0; position:relative; }
    .sc-donut-hole { position:absolute; inset:26px; background:#fff; border-radius:50%; display:flex; flex-direction:column; align-items:center; justify-content:center; box-shadow:inset 0 0 0 1px var(--tpl-divider); }
    .sc-donut-total { font-size:15px; font-weight:700; color:var(--tpl-text); }
    .sc-donut-sub { font-size:10px; text-transform:uppercase; letter-spacing:.05em; color:var(--tpl-text-3); }
    .sc-donut-legend { flex:1; min-width:0; display:flex; flex-direction:column; gap:7px; }

    /* Empty-folder rows hidden by default; toggled on */
    .sc-empty-row { display:none; }
    #sc-module-card.show-empty .sc-empty-row { display:table-row; }
    #sc-module-card.show-empty .sc-empty-row td { opacity:.6; }
    .sc-toggle { font-size:12px; color:var(--tpl-text-3); font-weight:500; cursor:pointer; user-select:none; }
    .sc-toggle input { vertical-align:middle; margin-right:4px; }

    .font-weight-500 { font-weight:500; }

    .sc-clean-btn { display:flex; flex-direction:column; align-items:center; justify-content:center; gap:8px; width:100%; min-height:92px;
        background:var(--tpl-bg-soft); border:1px solid var(--tpl-border); border-radius:12px; color:var(--tpl-text-2); font-weight:600; font-size:13px; text-align:center; padding:12px; transition:.15s; }
    .sc-clean-btn i { font-size:20px; color:var(--tpl-primary); }
    .sc-clean-btn:hover { border-color:var(--tpl-primary-border); background:var(--tpl-primary-soft); color:var(--tpl-primary); text-decoration:none; }
    .sc-clean-btn--review i { color:var(--tpl-amber); }

    .sc-empty { text-align:center; padding:70px 20px; background:#fff; border:1px dashed var(--tpl-border-strong); border-radius:14px; }
    .sc-empty i { font-size:44px; color:var(--tpl-primary); opacity:.5; margin-bottom:14px; }
    .sc-empty h4 { font-weight:700; }

    @media (max-width: 575.98px) {
        .sc-legend { grid-template-columns:1fr; }
        .sc-donut-wrap { flex-direction:column; }
    }
</style>
@endpush

@push('js')
<script>
    document.addEventListener('DOMContentLoaded', function () {
        var toggle = document.getElementById('sc-show-empty');
        var card = document.getElementById('sc-module-card');
        if (toggle && card) {
            toggle.addEventListener('change', function () {
                card.classList.toggle('show-empty', toggle.checked);
            });
        }
    });
</script>
@endpush
