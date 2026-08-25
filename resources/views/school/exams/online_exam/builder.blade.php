{{--
    The 5-step exam builder.

    Rendered as TABS rather than a linear wizard: editing a paper's schedule
    should not require stepping past its questions. `?step=` keeps the active
    tab across the full-page redirects each form does.
--}}
@extends('adminlte::page')

@section('title', 'Exam Builder')

@section('content_header')
<div class="tpl-page-head d-flex justify-content-between align-items-start flex-wrap">
    <div>
        <h3 class="mb-0">{{ $exam->title }}</h3>
        <small class="text-muted">
            {{ $exam->subject->name ?? '—' }} ·
            {{ ucfirst($exam->type ?? 'exam') }} ·
            {{ $questionCount }} {{ Str::plural('question', $questionCount) }} ·
            {{ $totalMarks }} marks
        </small>
    </div>
    <div class="d-flex align-items-center" style="gap:8px;">
        @if($exam->isPublished())
            <span class="tpl-chip is-green">Published</span>
            <form action="{{ route('school.online-exam.builder.publish', $exam) }}" method="POST">
                @csrf
                <input type="hidden" name="state" value="draft">
                <button class="btn tpl-btn-ghost btn-sm" type="submit">Move to draft</button>
            </form>
        @else
            <span class="tpl-chip is-muted">Draft — students cannot see this</span>
            <form action="{{ route('school.online-exam.builder.publish', $exam) }}" method="POST">
                @csrf
                <input type="hidden" name="state" value="published">
                <button class="btn tpl-btn-primary btn-sm" type="submit">
                    <i class="fas fa-paper-plane mr-1"></i> Publish
                </button>
            </form>
        @endif
    </div>
</div>
@stop

@section('css')
<style>
    .oe-steps { display:flex; gap:8px; flex-wrap:wrap; margin-bottom:18px; }
    .oe-step {
        display:flex; align-items:center; gap:8px; padding:10px 16px; border-radius:8px;
        border:1px solid #e3e6ea; background:#fff; color:#495057; text-decoration:none;
        font-weight:600; font-size:.9rem;
    }
    .oe-step:hover { border-color:#adb5bd; color:#212529; text-decoration:none; }
    .oe-step.active { border-color:#6f42c1; color:#6f42c1; box-shadow:0 0 0 1px #6f42c1 inset; }
    .oe-step .n {
        width:22px; height:22px; border-radius:50%; background:#e9ecef; color:#495057;
        display:inline-flex; align-items:center; justify-content:center; font-size:.75rem;
    }
    .oe-step.active .n { background:#6f42c1; color:#fff; }

    .oe-balance { display:flex; height:22px; border-radius:5px; overflow:hidden; background:#f1f3f5; }
    .oe-balance span { display:flex; align-items:center; justify-content:center; font-size:.72rem; color:#fff; font-weight:600; }
    .oe-band-easy   { background:#2f9e68; }
    .oe-band-medium { background:#e0a800; }
    .oe-band-hard   { background:#d9534f; }
    .oe-band-other  { background:#868e96; }
</style>
@stop

@section('content')
@include('school.partials._alerts')

@php
    $steps = [
        'details'   => ['Details', 'fa-info-circle'],
        'settings'  => ['Settings', 'fa-sliders-h'],
        'sections'  => ['Sections', 'fa-layer-group'],
        'questions' => ['Questions', 'fa-list-ol'],
        'schedules' => ['Schedules', 'fa-calendar-alt'],
    ];
    $settings = $exam->examSettings();
@endphp

<div class="oe-steps">
    @foreach($steps as $key => [$label, $icon])
        <a href="{{ route('school.online-exam.builder.edit', ['exam' => $exam->id, 'step' => $key]) }}"
           class="oe-step {{ $step === $key ? 'active' : '' }}">
            <span class="n">{{ $loop->iteration }}</span>
            <i class="fas {{ $icon }}"></i> {{ $label }}
        </a>
    @endforeach
</div>

{{-- Blueprint shortfalls. This is the warning that gives a difficulty tag a
     visible consequence — and therefore the first reason anyone maintains it. --}}
@if(!empty($shortfalls))
    <div class="alert alert-warning">
        <strong><i class="fas fa-exclamation-triangle mr-1"></i> Not enough questions to fill every blueprint.</strong>
        <ul class="mb-0 mt-2">
            @foreach($shortfalls as $entry)
                @foreach($entry['bands'] as $band)
                    <li>
                        <strong>{{ $entry['section'] }}</strong> asks for {{ $band['requested'] }}
                        {{ $band['label'] }} but only {{ $band['available'] }}
                        {{ $band['available'] === 1 ? 'is' : 'are' }} in its pool —
                        <strong>{{ $band['short'] }} short</strong>.
                    </li>
                @endforeach
            @endforeach
        </ul>
    </div>
@endif

@includeWhen($step === 'details',   'school.exams.online_exam.builder._details')
@includeWhen($step === 'settings',  'school.exams.online_exam.builder._settings')
@includeWhen($step === 'sections',  'school.exams.online_exam.builder._sections')
@includeWhen($step === 'questions', 'school.exams.online_exam.builder._questions')
@includeWhen($step === 'schedules', 'school.exams.online_exam.builder._schedules')

<div class="mt-3">
    <a href="{{ route('school.online-exam.manage-exams.index') }}" class="btn tpl-btn-ghost">
        <i class="fas fa-arrow-left mr-1"></i> Back to all exams
    </a>
</div>
@stop
