@extends('adminlte::page')

@section('title', 'OSM — Evaluated Paper')

@section('content_header')@stop

@section('content')
@include('school.osm.partials.header', ['activeTab' => 'reports'])

<div class="card shadow-sm mb-3">
    <div class="card-body d-flex justify-content-between flex-wrap">
        <div>
            <h4 class="font-weight-bold mb-1">
                @if($session->anonymous_mode)
                    <span style="font-family:monospace;">{{ $answerSheet->code }}</span>
                @else
                    {{ $answerSheet->student?->full_name ?? '—' }}
                @endif
            </h4>
            <div class="text-muted" style="font-size:0.85rem;">
                {{ $session->title }} · {{ $session->subject->name ?? '—' }}
                @unless($session->anonymous_mode) · Roll {{ $answerSheet->student->roll_no ?? '—' }} @endunless
            </div>
        </div>
        <div class="text-right">
            <div class="h3 font-weight-bold mb-0 text-success">{{ $answerSheet->total_score !== null ? rtrim(rtrim(number_format($answerSheet->total_score,2),'0'),'.') : '—' }} <small class="text-muted" style="font-size:1rem;">/ {{ rtrim(rtrim(number_format($session->total_marks,2),'0'),'.') }}</small></div>
            <a href="{{ route('school.osm.file', $answerSheet) }}" target="_blank" class="btn btn-sm btn-outline-secondary mt-1"><i class="fas fa-file-pdf mr-1"></i> View Script</a>
            <a href="{{ route('school.osm.file.evaluated-pdf', $answerSheet) }}" target="_blank" class="btn btn-sm btn-outline-primary mt-1"><i class="fas fa-file-download mr-1"></i> Evaluated Copy</a>
        </div>
    </div>
</div>

<div class="card shadow-sm">
    <div class="card-body table-responsive">
        <table class="table">
            <thead class="text-muted" style="font-size:0.74rem;text-transform:uppercase;">
                <tr><th style="width:90px;">Q. No.</th><th>Question</th><th class="text-center" style="width:120px;">Awarded</th><th>Comment</th></tr>
            </thead>
            <tbody>
                @foreach($session->questions as $q)
                    @php $m = $marks->get($q->id); @endphp
                    <tr>
                        <td class="font-weight-bold">{{ $q->question_number }}</td>
                        <td>
                            @if($q->question_label)<div class="font-weight-bold">{{ $q->question_label }}</div>@endif
                            @if($q->question_text)<div class="osm-qtext text-muted">{!! $q->question_text !!}</div>@endif
                            @unless($q->question_label || $q->question_text)—@endunless
                        </td>
                        <td class="text-center">
                            <span class="font-weight-bold">{{ $m && $m->marks_awarded !== null ? rtrim(rtrim(number_format($m->marks_awarded,2),'0'),'.') : '—' }}</span>
                            <span class="text-muted"> / {{ rtrim(rtrim(number_format($q->max_marks,2),'0'),'.') }}</span>
                        </td>
                        <td class="text-muted" style="font-size:0.85rem;">{{ $m->comment ?? '' }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</div>
@stop
