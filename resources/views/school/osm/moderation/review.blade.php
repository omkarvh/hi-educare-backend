@extends('adminlte::page')

@section('title', 'OSM — Moderate Paper')

@section('content_header')@stop

@section('css')
<style>
    .mod-grid { display:grid; grid-template-columns: 1fr 420px; gap:14px; }
    @media (max-width: 991px){ .mod-grid { grid-template-columns:1fr; } }
    .mod-viewer { background:#1e293b; border-radius:8px; height:80vh; overflow:hidden; }
    .mod-viewer iframe, .mod-viewer img { width:100%; height:100%; border:0; object-fit:contain; background:#1e293b; }
    .mod-panel { background:#fff; border:1px solid #e2e8f0; border-radius:8px; padding:14px; max-height:80vh; overflow:auto; }
    .mod-q td { vertical-align:middle; }
    .mod-orig { font-weight:700; color:#0f172a; }
    .mod-input { width:80px; }
</style>
@stop

@section('content')
@include('school.osm.partials.header', ['activeTab' => 'moderation'])

@if(session('error'))
    <div class="alert alert-warning alert-dismissible"><button type="button" class="close" data-dismiss="alert">×</button>{{ session('error') }}</div>
@endif

<div class="d-flex justify-content-between align-items-center mb-2">
    <div>
        <h5 class="font-weight-bold mb-0">
            Moderating:
            @if($session->anonymous_mode)<span style="font-family:monospace;">{{ $answerSheet->code }}</span>
            @else {{ $answerSheet->student?->full_name ?? '—' }}@endif
        </h5>
        <div class="text-muted" style="font-size:0.82rem;">{{ $session->title }} · {{ $session->subject->name ?? '—' }} · Evaluator: {{ $answerSheet->assignedEvaluator?->user?->name ?? '—' }}</div>
    </div>
    <a href="{{ route('school.osm.moderation.index', ['session_id' => $session->id]) }}" class="btn btn-sm btn-outline-secondary"><i class="fas fa-arrow-left mr-1"></i> Back to queue</a>
</div>

<div class="mod-grid">
    <div class="mod-viewer">
        @if($answerSheet->file_path)
            @if($answerSheet->is_pdf)
                <iframe src="{{ route('school.osm.file', $answerSheet) }}#toolbar=1" title="Answer sheet"></iframe>
            @else
                <img src="{{ route('school.osm.file', $answerSheet) }}" alt="Answer sheet">
            @endif
        @else
            <div class="text-light text-center p-5">No file uploaded.</div>
        @endif
    </div>

    <div class="mod-panel">
        <div class="d-flex justify-content-between align-items-center mb-2">
            <strong>Question Marks</strong>
            <a href="{{ route('school.osm.file.evaluated-pdf', $answerSheet) }}" target="_blank" class="btn btn-xs btn-outline-info"><i class="fas fa-file-download mr-1"></i> Evaluated copy</a>
        </div>

        <form action="{{ route('school.osm.moderation.override', $answerSheet) }}" method="POST">
            @csrf
            <table class="table table-sm mod-q">
                <thead class="text-muted" style="font-size:0.72rem;text-transform:uppercase;">
                    <tr><th>Q</th><th class="text-center">Evaluator</th><th class="text-center">Max</th><th class="text-center">Revised</th></tr>
                </thead>
                <tbody>
                    @foreach($session->questions as $q)
                        @php $m = $marks->get($q->id); $cur = $m?->marks_awarded; @endphp
                        <tr>
                            <td>
                                <strong>{{ $q->question_number }}</strong>
                                @if($m && $m->comment)<i class="fas fa-comment-dots text-muted ml-1" title="{{ $m->comment }}"></i>@endif
                            </td>
                            <td class="text-center mod-orig">{{ $cur !== null ? rtrim(rtrim(number_format($cur,2),'0'),'.') : '—' }}</td>
                            <td class="text-center text-muted">{{ rtrim(rtrim(number_format($q->max_marks,2),'0'),'.') }}</td>
                            <td class="text-center">
                                <input type="number" step="0.5" min="0" max="{{ $q->max_marks }}" name="marks[{{ $q->id }}]"
                                       class="form-control form-control-sm mod-input mx-auto" placeholder="{{ $cur !== null ? rtrim(rtrim(number_format($cur,2),'0'),'.') : '—' }}">
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
            <div class="form-group">
                <label class="small text-muted mb-1">Reason for override <span class="text-danger">*</span></label>
                <textarea name="reason" class="form-control form-control-sm" rows="2" placeholder="Required when changing any mark"></textarea>
                <small class="text-muted">Leave a revised value blank to keep the evaluator's mark.</small>
            </div>
            <button type="submit" class="btn btn-sm btn-osm-primary btn-block"><i class="fas fa-save mr-1"></i> Save Overrides &amp; Finalize</button>
        </form>

        <form action="{{ route('school.osm.moderation.approve', $answerSheet) }}" method="POST" class="mt-2">
            @csrf
            <button type="submit" class="btn btn-sm btn-outline-success btn-block"><i class="fas fa-check mr-1"></i> Approve as-is &amp; Finalize</button>
        </form>

        @if($logs->isNotEmpty())
            <hr>
            <strong class="d-block mb-2" style="font-size:0.85rem;">Override history</strong>
            @foreach($logs as $log)
                <div class="border-left pl-2 mb-2" style="border-color:#7c3aed!important;font-size:0.78rem;">
                    Q{{ $log->question?->question_number ?? '—' }}:
                    <span class="text-muted">{{ $log->original_marks }}</span> →
                    <strong>{{ $log->revised_marks }}</strong>
                    <div class="text-muted">{{ $log->reason }} · {{ $log->moderator?->user?->name ?? 'Moderator' }} · {{ $log->created_at?->diffForHumans() }}</div>
                </div>
            @endforeach
        @endif
    </div>
</div>
@stop
