@extends('adminlte::page')
@section('title', 'Exam Analytics')

@section('content_header')
<div class="d-flex justify-content-between align-items-center flex-wrap">
    <h3 class="mb-0">Analytics — {{ $exam->title }}</h3>
    <div class="d-flex align-items-center" style="gap:8px;">
        <a href="{{ route('school.online-exam.manage-exams.export', $exam) }}" class="btn btn-sm btn-outline-secondary">
            <i class="fas fa-file-csv mr-1"></i> Export CSV
        </a>
        <a href="{{ route('school.online-exam.manage-exams.results', $exam) }}" class="btn btn-sm btn-outline-secondary">
            <i class="fas fa-arrow-left mr-1"></i> Results
        </a>
    </div>
</div>
@stop

@section('css')
<style>
    .oe-state { font-size:.7rem; padding:1px 6px; border-radius:4px; white-space:nowrap; }
    .oe-state.suspect { background:#f8d7da; color:#842029; }
    .oe-state.easier_than_tagged, .oe-state.harder_than_tagged { background:#fff3cd; color:#664d03; }
    .oe-state.aligned { background:#d1e7dd; color:#0f5132; }
    .oe-state.insufficient_data { background:#e2e3e5; color:#41464b; }
    .oe-distractor { display:flex; align-items:center; gap:6px; margin-bottom:2px; }
    .oe-distractor .bar { height:12px; border-radius:3px; background:#adb5bd; min-width:2px; }
    .oe-distractor.correct .bar { background:#2f9e68; }
    .oe-distractor .lbl { font-size:.75rem; color:#495057; width:150px; overflow:hidden; text-overflow:ellipsis; white-space:nowrap; }
    .oe-distractor .n { font-size:.72rem; color:#868e96; }
    .heat td { text-align:center; font-weight:600; color:#fff; }
    .heat td.topic { text-align:left; color:#212529; font-weight:600; background:#fff; }
    .heat td.empty { background:#f1f3f5; color:#adb5bd; font-weight:400; }
</style>
@stop

@section('content')

{{-- ── Leaderboard ─────────────────────────────────────────────────────── --}}
<div class="card">
    <div class="card-header"><h3 class="card-title mb-0"><i class="fas fa-trophy mr-1"></i> Leaderboard</h3></div>
    <div class="card-body p-0">
        @if($leaderboard->isEmpty())
            <p class="text-muted p-3 mb-0">No graded attempts yet.</p>
        @else
            <table class="table table-sm mb-0">
                <thead><tr><th>#</th><th>Student</th><th>Admission</th><th class="text-right">Score</th><th class="text-right">%</th></tr></thead>
                <tbody>
                    @foreach($leaderboard as $r)
                        <tr>
                            <td>{{ $r['rank'] }}</td>
                            <td>{{ $r['student'] }}</td>
                            <td>{{ $r['admission'] }}</td>
                            <td class="text-right">{{ $r['score'] }} / {{ $r['max_score'] }}</td>
                            <td class="text-right">{{ round($r['percentage'], 1) }}%</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @endif
    </div>
</div>

{{-- ── Topic × band heatmap ────────────────────────────────────────────── --}}
@if(!empty($heatmap['rows']))
    <div class="card">
        <div class="card-header"><h3 class="card-title mb-0"><i class="fas fa-th mr-1"></i> Topic × difficulty — % correct</h3></div>
        <div class="card-body p-0" style="overflow-x:auto;">
            <table class="table table-sm table-bordered mb-0 heat">
                <thead>
                    <tr>
                        <th>Topic</th>
                        @foreach($heatmap['bands'] as $label)<th class="text-center">{{ $label }}</th>@endforeach
                    </tr>
                </thead>
                <tbody>
                    @foreach($heatmap['rows'] as $topic => $cols)
                        <tr>
                            <td class="topic">{{ $topic }}</td>
                            @foreach($heatmap['bands'] as $bandKey => $label)
                                @php $cell = $cols[$bandKey] ?? null; $pct = $cell['percent'] ?? null; @endphp
                                @if($pct === null)
                                    <td class="empty">—</td>
                                @else
                                    {{-- red (0%) → green (100%) --}}
                                    <td style="background:hsl({{ round($pct * 1.2) }}, 62%, 45%);" title="{{ $cell['correct'] }}/{{ $cell['total'] }}">{{ round($pct) }}%</td>
                                @endif
                            @endforeach
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
@endif

{{-- ── Item analysis ───────────────────────────────────────────────────── --}}
<div class="card">
    <div class="card-header"><h3 class="card-title mb-0"><i class="fas fa-list-ol mr-1"></i> Item analysis</h3></div>
    <div class="card-body p-0" style="overflow-x:auto;">
        <table class="table table-sm mb-0">
            <thead>
                <tr>
                    <th>Question</th>
                    <th>Topic</th>
                    <th>Tagged</th>
                    <th class="text-right">% correct</th>
                    <th class="text-right" title="Discrimination index: strong vs weak students">D</th>
                    <th>Calibration</th>
                    <th style="min-width:200px;">Answer spread</th>
                </tr>
            </thead>
            <tbody>
                @forelse($items as $item)
                    <tr>
                        <td>{{ $item['question'] }}<br><span class="text-muted small">{{ $item['type'] }}</span></td>
                        <td class="small">{{ $item['topic'] }}</td>
                        <td>{{ $item['tagged'] }}</td>
                        <td class="text-right">
                            @if($item['correct_pct'] !== null){{ $item['correct_pct'] }}%<br><span class="text-muted small">{{ $item['correct'] }}/{{ $item['attempts'] }}</span>@else<span class="text-muted">—</span>@endif
                        </td>
                        <td class="text-right">{{ $item['discrimination'] !== null ? number_format($item['discrimination'], 2) : '—' }}</td>
                        <td>
                            @if($item['state'])<span class="oe-state {{ $item['state'] }}">{{ ucwords(str_replace('_', ' ', $item['state'])) }}</span>@else<span class="text-muted">—</span>@endif
                        </td>
                        <td>
                            @forelse($item['distractors'] as $d)
                                @php $max = max(1, collect($item['distractors'])->max('count')); @endphp
                                <div class="oe-distractor {{ $d['is_correct'] ? 'correct' : '' }}">
                                    <span class="lbl">{{ $d['is_correct'] ? '✓ ' : '' }}{{ $d['label'] }}</span>
                                    <span class="bar" style="width:{{ round($d['count'] / $max * 100) }}px;"></span>
                                    <span class="n">{{ $d['count'] }}</span>
                                </div>
                            @empty
                                <span class="text-muted small">—</span>
                            @endforelse
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="text-center text-muted p-3">No questions on this paper.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@stop
