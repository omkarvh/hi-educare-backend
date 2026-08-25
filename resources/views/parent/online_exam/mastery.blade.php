@extends('adminlte::page')
@section('title', 'Practice Mastery')

@section('content_header')
<div class="d-flex justify-content-between align-items-center flex-wrap">
    <h3 class="mb-0">Practice Mastery <small class="text-muted">— {{ $student->full_name }}</small></h3>
    <a href="{{ route('parent.online-exam.index') }}" class="btn btn-sm btn-outline-secondary">
        <i class="fas fa-arrow-left mr-1"></i> Back to exams
    </a>
</div>
@stop

@section('css')
<style>
    .mastery-bar { height:10px; border-radius:5px; background:#eef1f5; overflow:hidden; }
    .mastery-bar > span { display:block; height:100%; border-radius:5px; }
    .mastery-weak { color:#c0392b; font-weight:700; }
    .practise-callout { border-left:4px solid #3c8dbc; }
</style>
@stop

@section('content')
@if($topics->isNotEmpty())
    @php $weakest = $topics->first(); @endphp
    {{-- The report's payoff: the weakest topic is the one to practise, so make
         practising it the action rather than something to go and find. --}}
    <div class="card practise-callout mb-3">
        <div class="card-body d-flex justify-content-between align-items-center flex-wrap" style="gap:12px;">
            <div>
                <div class="text-uppercase text-muted small" style="letter-spacing:.06em;">Practise next</div>
                <h4 class="mb-1">{{ $weakest['topic'] }}</h4>
                <div class="text-muted small">
                    {{ round($weakest['mastery']) }}% so far — {{ $weakest['correct'] }} of {{ $weakest['seen'] }} correct.
                    We'll pick questions at your level.
                </div>
            </div>
            <form method="POST" action="{{ route('parent.online-exam.practise') }}" class="mb-0">
                @csrf
                <input type="hidden" name="topic_id" value="{{ $weakest['topic_id'] }}">
                <button type="submit" class="btn btn-primary">
                    <i class="fas fa-bolt mr-1"></i> Practise this topic
                </button>
            </form>
        </div>
    </div>
@endif

<div class="card">
    <div class="card-header"><h3 class="card-title mb-0">How you're doing by topic</h3></div>
    <div class="card-body p-0">
        @if($topics->isEmpty())
            <div class="p-4 text-center text-muted">
                <i class="fas fa-seedling fa-2x mb-2"></i>
                <div>No practice yet. Take a practice set and your topic strengths will appear here.</div>
            </div>
        @else
            <table class="table mb-0">
                <thead>
                    <tr>
                        <th>Topic</th>
                        <th style="width:220px;">Mastery</th>
                        <th class="text-center">Attempted</th>
                        <th class="text-center">Current level</th>
                        <th class="text-right" style="width:130px;"></th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($topics as $t)
                        @php
                            $m = $t['mastery'];
                            // red (0%) → green (100%)
                            $hue = round($m * 1.2);
                            $weak = $m < 50;
                        @endphp
                        <tr>
                            <td class="{{ $weak ? 'mastery-weak' : '' }}">
                                {{ $t['topic'] }}
                                @if($weak)<span class="badge badge-danger ml-1">Needs work</span>@endif
                            </td>
                            <td>
                                <div class="d-flex align-items-center" style="gap:8px;">
                                    <div class="mastery-bar flex-grow-1"><span style="width:{{ $m }}%; background:hsl({{ $hue }},62%,45%);"></span></div>
                                    <small class="text-muted" style="min-width:38px;">{{ round($m) }}%</small>
                                </div>
                                <small class="text-muted">{{ $t['correct'] }} of {{ $t['seen'] }} correct</small>
                            </td>
                            <td class="text-center">{{ $t['questions'] }} {{ Str::plural('question', $t['questions']) }}</td>
                            <td class="text-center">
                                @if($t['current_band'])<span class="badge badge-info">{{ $t['current_band'] }}</span>@else—@endif
                            </td>
                            <td class="text-right">
                                <form method="POST" action="{{ route('parent.online-exam.practise') }}" class="mb-0">
                                    @csrf
                                    <input type="hidden" name="topic_id" value="{{ $t['topic_id'] }}">
                                    <button type="submit" class="btn btn-sm btn-outline-primary">
                                        <i class="fas fa-play mr-1"></i> Practise
                                    </button>
                                </form>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @endif
    </div>
    <div class="card-footer text-muted small">
        Your level rises as you get questions right and eases off when you slip — so practice keeps meeting you where you are.
    </div>
</div>
@stop
