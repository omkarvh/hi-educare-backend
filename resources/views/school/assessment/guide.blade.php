@extends('adminlte::page')

@section('title', 'Assessment — Guide')

@section('content_header')@stop

@section('content')
@include('school.assessment.partials.header', ['activeTab' => 'guide'])

<style>
    .pa-bg-sky { background:#e0f2fe; color:#0284c7; } .pa-bg-rose { background:#ffe4e6; color:#e11d48; }
    .pa-h { font-family:'Inter',sans-serif; font-weight:700; color:#0f172a; font-size:1.05rem; margin:8px 0 16px; display:flex; align-items:center; }
    .pa-hero { background:linear-gradient(135deg,#eff6ff 0%,#f5f3ff 100%); border:1px solid #e6edff; border-radius:14px; padding:24px 26px; margin-bottom:26px; display:flex; align-items:center; }
    .pa-hero-ic { width:60px; height:60px; border-radius:14px; background:#dbeafe; color:#2563eb; display:flex; align-items:center; justify-content:center; font-size:1.8rem; margin-right:20px; flex-shrink:0; }
    .pa-hero h4 { font-family:'Inter',sans-serif; font-weight:800; color:#0f172a; margin:0 0 4px; font-size:1.2rem; }
    .pa-hero p { color:#475569; margin:0; font-size:.92rem; }
    .pa-step { background:#fff; border:1px solid #eef0f4; border-radius:12px; padding:18px; height:100%; position:relative; box-shadow:0 2px 5px rgba(0,0,0,.04); transition:transform .2s ease, box-shadow .2s ease; }
    .pa-step:hover { transform:translateY(-4px); box-shadow:0 8px 16px rgba(0,0,0,.06); }
    .pa-step-num { position:absolute; top:10px; right:16px; font-family:'Inter',sans-serif; font-size:1.7rem; font-weight:800; color:#eef2f7; }
    .pa-step-icon { width:44px; height:44px; border-radius:10px; display:flex; align-items:center; justify-content:center; font-size:1.2rem; margin-bottom:12px; }
    .pa-step-title { font-family:'Inter',sans-serif; font-weight:700; color:#0f172a; font-size:.93rem; margin-bottom:4px; }
    .pa-step-desc { font-size:.79rem; color:#64748b; line-height:1.45; }
    .pa-not { display:flex; align-items:flex-start; padding:18px; background:#fff; border:1px solid #eef0f4; border-radius:12px; height:100%; }
    .pa-not .ic { width:40px; height:40px; border-radius:10px; display:flex; align-items:center; justify-content:center; font-size:1.05rem; margin-right:13px; flex-shrink:0; }
    .pa-not-t { font-family:'Inter',sans-serif; font-weight:600; color:#0f172a; font-size:.88rem; }
    .pa-not-d { font-size:.78rem; color:#94a3b8; }
</style>

@php
    $steps = [
        ['n'=>1,'ic'=>'fa-edit','bg'=>'pa-bg-blue','t'=>'Create a test','d'=>'Title, type, subject, class / section, total marks and recurrence.'],
        ['n'=>2,'ic'=>'fa-chalkboard-teacher','bg'=>'pa-bg-sky','t'=>'Conduct it your way','d'=>'On paper, orally, or via the Online Exam module. The app stays out of delivery.'],
        ['n'=>3,'ic'=>'fa-table','bg'=>'pa-bg-violet','t'=>'Enter marks','d'=>'A fast inline grid with autosave, plus an optional answer-sheet upload.'],
        ['n'=>4,'ic'=>'fa-paper-plane','bg'=>'pa-bg-emerald','t'=>'Publish','d'=>'Results reach parents / students; the next sitting auto-schedules if recurring.'],
        ['n'=>5,'ic'=>'fa-chart-line','bg'=>'pa-bg-amber','t'=>'Track progress','d'=>'Percentage-based analytics show improvement over time.'],
    ];
    $nots = [
        ['ic'=>'fa-id-card','t'=>'Not report cards','d'=>'Stays clear of formal term exams & report cards.'],
        ['ic'=>'fa-print','t'=>'Not paper printing','d'=>'Use the QP Generator for question papers.'],
        ['ic'=>'fa-laptop','t'=>'Not online delivery','d'=>'Use the Online Exam module to deliver tests.'],
    ];
@endphp

<div class="pa-hero">
    <div class="pa-hero-ic"><i class="fas fa-clipboard-check"></i></div>
    <div>
        <h4>Run frequent classroom tests — the easy way</h4>
        <p>A lightweight tool for teachers to give daily / weekly tests, enter marks fast, and watch progress over time — without ever touching report cards or the formal exam system.</p>
    </div>
</div>

<h5 class="pa-h"><i class="fas fa-route mr-2" style="color:#2563eb;"></i>How it works</h5>
<div class="row">
    @foreach($steps as $s)
        <div class="col-lg col-md-4 col-6 mb-3">
            <div class="pa-step">
                <div class="pa-step-num">{{ $s['n'] }}</div>
                <div class="pa-step-icon {{ $s['bg'] }}"><i class="fas {{ $s['ic'] }}"></i></div>
                <div class="pa-step-title">{{ $s['t'] }}</div>
                <div class="pa-step-desc">{{ $s['d'] }}</div>
            </div>
        </div>
    @endforeach
</div>

<h5 class="pa-h mt-3"><i class="fas fa-info-circle mr-2" style="color:#94a3b8;"></i>What it is <span class="text-muted ml-1">not</span></h5>
<div class="row">
    @foreach($nots as $n)
        <div class="col-md-4 mb-3">
            <div class="pa-not">
                <div class="ic pa-bg-rose"><i class="fas {{ $n['ic'] }}"></i></div>
                <div>
                    <div class="pa-not-t">{{ $n['t'] }}</div>
                    <div class="pa-not-d">{{ $n['d'] }}</div>
                </div>
            </div>
        </div>
    @endforeach
</div>

<div class="d-flex flex-wrap mt-2" style="gap:10px;">
    @can('create', \App\Models\Assessment::class)
        <a href="{{ route('school.assessment.assessments.create') }}" class="btn btn-pa-primary"><i class="fas fa-plus mr-1"></i> Create an assessment</a>
    @endcan
    <a href="{{ route('school.assessment.assessments.index') }}" class="btn btn-outline-secondary"><i class="fas fa-list-ol mr-1"></i> View assessments</a>
    <a href="{{ route('school.assessment.reports.index') }}" class="btn btn-outline-secondary"><i class="fas fa-chart-line mr-1"></i> Open analytics</a>
</div>
@stop
