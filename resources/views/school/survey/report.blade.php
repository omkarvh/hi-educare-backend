@extends('adminlte::page')

@section('title', 'Report · ' . $survey->title)

@php
    // Rotating palette so each option/bar reads as a distinct colour.
    $svPalette = ['var(--tpl-blue)', 'var(--tpl-green-2)', 'var(--tpl-violet)', 'var(--tpl-amber)', 'var(--tpl-red)', 'var(--tpl-primary)'];

    $bar = function ($label, $count, $pct, $i = null) use ($svPalette) {
        // $i set → solid palette colour (categorical); null → indigo gradient (single series).
        $fill = $i === null
            ? 'background: var(--tpl-grad);'
            : 'background:' . $svPalette[$i % count($svPalette)] . ';';
        return '<div class="sv-bar-row">'
            . '<div class="sv-bar-label" title="' . e($label) . '">' . e($label) . '</div>'
            . '<div class="sv-bar-track"><div class="sv-bar-fill" style="width:' . (int) $pct . '%;' . $fill . '"></div></div>'
            . '<div class="sv-bar-val">' . $count . ' · ' . (int) $pct . '%</div>'
            . '</div>';
    };

    // Dependency-free SVG sparkline for a rating question across cycles. Values may
    // hold nulls (a cycle with no answers) — those points are skipped, the line
    // bridges the gap. Scaled to the question's own rating scale so lines are honest.
    $spark = function (array $values, int $min, int $max) {
        $w = 260; $h = 48; $pad = 6;
        $range = ($max - $min) ?: 1;
        $n = count($values);
        $pts = [];
        foreach ($values as $i => $v) {
            if ($v === null) { continue; }
            $x = $n > 1 ? $pad + ($i / ($n - 1)) * ($w - 2 * $pad) : $w / 2;
            $y = $pad + (1 - (($v - $min) / $range)) * ($h - 2 * $pad);
            $pts[] = ['x' => round($x, 1), 'y' => round($y, 1)];
        }
        if (!$pts) { return ''; }
        $line = implode(' ', array_map(fn ($p) => $p['x'] . ',' . $p['y'], $pts));
        $dots = '';
        foreach ($pts as $p) {
            $dots .= '<circle cx="' . $p['x'] . '" cy="' . $p['y'] . '" r="3" fill="var(--tpl-primary)"/>';
        }
        return '<svg class="sv-spark" viewBox="0 0 ' . $w . ' ' . $h . '" preserveAspectRatio="none" role="img">'
            . '<polyline points="' . $line . '" fill="none" stroke="var(--tpl-primary)" stroke-width="2" '
            . 'stroke-linejoin="round" stroke-linecap="round"/>' . $dots . '</svg>';
    };
@endphp

@section('content_header')
<div class="sv-hero">
    <div class="sv-hero-main">
        <div class="sv-hero-ico"><i class="fas fa-chart-pie"></i></div>
        <div>
            <a href="{{ route('school.survey.show', $survey) }}" class="sv-hero-back"><i class="fas fa-arrow-left"></i> Back to survey</a>
            <h3 class="sv-hero-title">{{ $survey->title }} <span class="sv-hero-tag">Report</span></h3>
            <p class="sv-hero-sub">Generated {{ \Illuminate\Support\Carbon::parse($report['generated_at'])->diffForHumans() }}</p>
        </div>
    </div>
    <div class="sv-hero-actions">
        <a href="{{ route('school.survey.report.export', $survey) }}" class="btn sv-hero-btn"><i class="fas fa-file-csv mr-1"></i> Export CSV</a>
        <form action="{{ route('school.survey.report.publish', $survey) }}" method="POST" class="d-inline" onsubmit="return confirm('Publish a snapshot of the current results?');">
            @csrf<button class="btn sv-hero-btn is-solid"><i class="fas fa-bullhorn mr-1"></i> Publish report</button>
        </form>
    </div>
</div>
@stop

@section('content')
    @include('school.survey.partials.flash')

    @if($latestSnapshot)
        <div class="tpl-banner mb-3">
            <i class="fas fa-history"></i> Last published {{ $latestSnapshot->generated_at->diffForHumans() }}
            @if($latestSnapshot->publisher) by {{ $latestSnapshot->publisher->name }} @endif ·
            visibility: <strong>{{ ucfirst($survey->report_visibility) }}</strong>
        </div>
    @endif

    <div class="sv-stats mb-3">
        <div class="sv-stat" style="--acc: var(--tpl-blue); --acc-soft: var(--tpl-blue-soft);">
            <div class="sv-stat-ico"><i class="fas fa-paper-plane"></i></div>
            <div class="sv-stat-body"><div class="sv-stat-num">{{ $report['invited_count'] }}</div><div class="sv-stat-lbl">Invited</div></div>
        </div>
        <div class="sv-stat" style="--acc: var(--tpl-green); --acc-soft: var(--tpl-green-soft);">
            <div class="sv-stat-ico"><i class="fas fa-check"></i></div>
            <div class="sv-stat-body"><div class="sv-stat-num">{{ $report['response_count'] }}</div><div class="sv-stat-lbl">Responses</div></div>
        </div>
        <div class="sv-stat" style="--acc: var(--tpl-primary); --acc-soft: var(--tpl-primary-soft);">
            <div class="sv-stat-ico"><i class="fas fa-percentage"></i></div>
            <div class="sv-stat-body">
                <div class="sv-stat-num">{{ $report['response_rate'] ?? '—' }}{{ $report['response_rate'] !== null ? '%' : '' }}</div>
                <div class="sv-stat-lbl">Response rate</div>
                @if($report['response_rate'] !== null)
                    <div class="sv-stat-bar"><span style="width: {{ (int) $report['response_rate'] }}%;"></span></div>
                @endif
            </div>
        </div>
    </div>

    @if($report['response_count'] === 0)
        <div class="tpl-card no-hover"><div class="tpl-card-body">
            <div class="tpl-empty"><div class="tpl-empty-ico"><i class="fas fa-inbox"></i></div><div class="tpl-empty-title">No responses yet</div></div>
        </div></div>
    @endif

    @if(!empty($report['trend']))
        @php $trend = $report['trend']; $maxCount = max(1, ...$trend['response_counts']); @endphp
        <div class="tpl-card no-hover">
            <div class="tpl-card-head">
                <h5 class="tpl-card-title"><i class="fas fa-chart-line mr-1 text-muted"></i> Cross-cycle trends</h5>
                <span class="tpl-chip is-muted">{{ count($trend['cycles']) }} cycles</span>
            </div>
            <div class="tpl-card-body">
                <p class="text-muted mb-3" style="font-size:13px;">How this recurring feedback has moved from one cycle to the next.</p>

                {{-- Responses per cycle --}}
                <div class="sv-trend-block">
                    <div class="sv-trend-label">Responses per cycle</div>
                    @foreach($trend['cycles'] as $ci => $cycle)
                        {!! $bar($cycle, $trend['response_counts'][$ci], round($trend['response_counts'][$ci] / $maxCount * 100)) !!}
                    @endforeach
                </div>

                {{-- One sparkline per rating question --}}
                @foreach($trend['questions'] as $tq)
                    @php
                        $vals = array_values(array_filter($tq['averages'], fn ($v) => $v !== null));
                        $first = $vals[0] ?? null; $last = end($vals) ?: null;
                        $delta = ($first !== null && $last !== null) ? round($last - $first, 2) : null;
                    @endphp
                    <div class="sv-trend-block sv-trend-q">
                        <div class="d-flex align-items-start justify-content-between flex-wrap" style="gap:10px;">
                            <div>
                                <div class="sv-trend-label mb-1">{{ $tq['prompt'] }}</div>
                                <div class="sv-trend-scale">avg on scale {{ $tq['scale_min'] }}–{{ $tq['scale_max'] }}</div>
                            </div>
                            @if($delta !== null)
                                <span class="sv-delta {{ $delta > 0 ? 'is-up' : ($delta < 0 ? 'is-down' : 'is-flat') }}">
                                    <i class="fas fa-{{ $delta > 0 ? 'arrow-up' : ($delta < 0 ? 'arrow-down' : 'minus') }}"></i>
                                    {{ $delta > 0 ? '+' : '' }}{{ $delta }} since first cycle
                                </span>
                            @endif
                        </div>
                        <div class="sv-trend-chart">{!! $spark($tq['averages'], $tq['scale_min'], $tq['scale_max']) !!}</div>
                        <div class="sv-trend-cells">
                            @foreach($trend['cycles'] as $ci => $cycle)
                                <div class="sv-trend-cell">
                                    <div class="sv-trend-cell-val">{{ $tq['averages'][$ci] ?? '—' }}</div>
                                    <div class="sv-trend-cell-key">{{ $cycle }}</div>
                                </div>
                            @endforeach
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    @endif

    @foreach($report['questions'] as $i => $q)
        <div class="tpl-card no-hover">
            <div class="tpl-card-head">
                <h5 class="tpl-card-title">Q{{ $i + 1 }}. {{ $q['prompt'] }}</h5>
                <span class="tpl-chip is-muted">{{ $q['type_label'] }} · {{ $q['answered'] }} answered</span>
            </div>
            <div class="tpl-card-body">
                @if(isset($q['average']) || isset($q['nps']))
                    <div class="mb-3 d-flex" style="gap:28px;">
                        @if(isset($q['average']))
                            <div><span class="sv-metric">{{ $q['average'] ?? '—' }}</span> <span class="text-muted" style="font-size:12px;">avg (scale {{ $q['scale_min'] }}–{{ $q['scale_max'] }})</span></div>
                        @endif
                        @if(isset($q['nps']))
                            <div><span class="sv-metric" style="color:{{ $q['nps'] >= 0 ? 'var(--tpl-green)' : 'var(--tpl-red)' }};">{{ $q['nps'] }}</span> <span class="text-muted" style="font-size:12px;">NPS</span></div>
                        @endif
                    </div>
                @endif

                @if(!empty($q['distribution']))
                    @foreach($q['distribution'] as $ri => $row)
                        {!! $bar($row['label'], $row['count'], $row['pct'], $ri) !!}
                    @endforeach
                @elseif(!empty($q['texts']))
                    <div class="sv-textlist">
                        @foreach($q['texts'] as $text)
                            <div class="sv-textitem">{{ $text }}</div>
                        @endforeach
                    </div>
                @elseif(!empty($q['values']))
                    <div class="d-flex flex-wrap" style="gap:6px;">
                        @foreach($q['values'] as $value)<span class="tpl-chip is-muted">{{ $value }}</span>@endforeach
                    </div>
                @else
                    <p class="text-muted mb-0">No answers for this question.</p>
                @endif
            </div>
        </div>
    @endforeach
@stop

@section('css')
<style>
    /* Layout only — colors from the global tpl theme. */

    /* ── Hero header ─────────────────────────────────────────────────────── */
    .sv-hero {
        display: flex; flex-wrap: wrap; gap: 16px; align-items: center; justify-content: space-between;
        background: var(--tpl-grad); border-radius: 16px; padding: 20px 24px; color: #fff;
        box-shadow: 0 10px 30px var(--tpl-primary-shadow);
    }
    .sv-hero-main { display: flex; align-items: center; gap: 16px; }
    .sv-hero-ico {
        width: 52px; height: 52px; border-radius: 14px; display: grid; place-items: center; font-size: 24px;
        background: rgba(255, 255, 255, .18); color: #fff; flex: none;
    }
    .sv-hero-back { display: inline-block; font-size: 12px; color: rgba(255, 255, 255, .8); margin-bottom: 2px; }
    .sv-hero-back:hover { color: #fff; }
    .sv-hero-title { margin: 0; font-size: 21px; font-weight: 800; color: #fff; letter-spacing: -.01em; }
    .sv-hero-tag { font-size: 12px; font-weight: 700; background: rgba(255, 255, 255, .2); padding: 2px 10px; border-radius: 999px; vertical-align: middle; margin-left: 4px; }
    .sv-hero-sub { margin: 3px 0 0; font-size: 13px; color: rgba(255, 255, 255, .85); }
    .sv-hero-actions { display: flex; flex-wrap: wrap; gap: 8px; }
    .sv-hero-btn {
        border: 1px solid rgba(255, 255, 255, .45); color: #fff !important; background: rgba(255, 255, 255, .1);
        border-radius: var(--tpl-radius-sm); font-weight: 600; font-size: 13px; padding: 7px 14px; transition: .15s;
    }
    .sv-hero-btn:hover { background: rgba(255, 255, 255, .22); border-color: #fff; }
    .sv-hero-btn.is-solid { background: #fff; color: var(--tpl-primary) !important; border-color: #fff; }
    .sv-hero-btn.is-solid:hover { filter: brightness(.97); }

    /* ── Stat tiles ──────────────────────────────────────────────────────── */
    .sv-stats { display: grid; grid-template-columns: repeat(3, minmax(min(100%, 220px), 1fr)); gap: 14px; }
    .sv-stat {
        position: relative; display: flex; align-items: center; gap: 14px; background: #fff;
        border: 1px solid var(--tpl-border); border-radius: var(--tpl-radius); padding: 16px 16px 16px 20px;
        overflow: hidden; transition: transform .18s ease, box-shadow .18s ease, border-color .18s ease;
    }
    .sv-stat::before { content: ''; position: absolute; left: 0; top: 0; bottom: 0; width: 4px; background: var(--acc); }
    .sv-stat:hover { transform: translateY(-2px); box-shadow: var(--tpl-card-shadow); border-color: var(--acc); }
    .sv-stat-ico {
        width: 46px; height: 46px; border-radius: 12px; display: grid; place-items: center; font-size: 19px;
        background: var(--acc-soft); color: var(--acc); flex: none;
    }
    .sv-stat-body { min-width: 0; flex: 1; }
    .sv-stat-num { font-size: 26px; font-weight: 800; color: var(--tpl-text); line-height: 1; letter-spacing: -.02em; }
    .sv-stat-lbl { font-size: 12px; color: var(--tpl-text-3); margin-top: 5px; font-weight: 500; }
    .sv-stat-bar { height: 5px; border-radius: 4px; background: var(--acc-soft); margin-top: 8px; overflow: hidden; }
    .sv-stat-bar > span { display: block; height: 100%; border-radius: 4px; background: var(--acc); }

    .sv-metric { font-size: 26px; font-weight: 800; color: var(--tpl-primary); }
    /* ── Distribution bars ───────────────────────────────────────────────── */
    .sv-bar-row { display: flex; align-items: center; margin-bottom: 9px; }
    .sv-bar-label { width: 180px; font-size: 13px; color: var(--tpl-text-2); overflow: hidden; text-overflow: ellipsis; white-space: nowrap; padding-right: 10px; }
    .sv-bar-track { flex: 1; height: 22px; background: var(--tpl-bg-soft); border: 1px solid var(--tpl-border); border-radius: 6px; overflow: hidden; }
    .sv-bar-fill { height: 100%; min-width: 2px; border-radius: 5px; transition: width .4s ease; }
    .sv-bar-val { width: 96px; text-align: right; font-size: 12px; color: var(--tpl-text-3); }
    .sv-textlist { max-height: 320px; overflow-y: auto; }
    .sv-textitem { padding: 8px 12px; border: 1px solid var(--tpl-border); border-radius: 8px; margin-bottom: 6px; font-size: 13px; color: var(--tpl-text-2); }
    /* Cross-cycle trend */
    .sv-trend-block { margin-bottom: 18px; }
    .sv-trend-q { padding-top: 16px; border-top: 1px dashed var(--tpl-border); }
    .sv-trend-label { font-size: 13px; font-weight: 600; color: var(--tpl-text); }
    .sv-trend-scale { font-size: 11px; color: var(--tpl-text-3); }
    .sv-spark { width: 100%; height: 52px; display: block; }
    .sv-trend-chart { margin: 6px 0 4px; }
    .sv-trend-cells { display: flex; flex-wrap: wrap; gap: 8px; }
    .sv-trend-cell { flex: 1 1 64px; min-width: 64px; text-align: center; background: var(--tpl-bg-soft); border: 1px solid var(--tpl-border); border-radius: 8px; padding: 6px 4px; }
    .sv-trend-cell-val { font-size: 15px; font-weight: 700; color: var(--tpl-text); line-height: 1.1; }
    .sv-trend-cell-key { font-size: 10px; color: var(--tpl-text-3); margin-top: 2px; }
    .sv-delta { font-size: 12px; font-weight: 600; padding: 3px 9px; border-radius: 999px; white-space: nowrap; }
    .sv-delta.is-up { color: var(--tpl-green); background: rgba(16,185,129,.10); }
    .sv-delta.is-down { color: var(--tpl-red); background: rgba(239,68,68,.10); }
    .sv-delta.is-flat { color: var(--tpl-text-3); background: var(--tpl-bg-soft); }
</style>
@stop
