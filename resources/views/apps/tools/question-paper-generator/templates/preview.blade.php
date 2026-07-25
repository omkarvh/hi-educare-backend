@extends('adminlte::page')
@section('title', 'Preview: ' . $template->name)

@section('content_header')
<div class="row mb-2">
    <div class="col-sm-6"><h1 class="m-0"><i class="fas fa-eye mr-2"></i>Template Preview</h1></div>
    <div class="col-sm-6"><ol class="breadcrumb float-sm-right"><li class="breadcrumb-item"><a href="{{ route('school.apps.qpg.templates.index') }}">Templates</a></li><li class="breadcrumb-item active">{{ $template->name }}</li></ol></div>
</div>
@stop

@section('content')
<div class="row mb-3">
    <div class="col-md-6">
        <a href="{{ route('school.apps.qpg.templates.index') }}" class="btn btn-outline-secondary btn-sm"><i class="fas fa-arrow-left mr-1"></i> Back to Templates</a>
        <a href="{{ route('school.apps.qpg.templates.edit', $template) }}" class="btn btn-warning btn-sm ml-1"><i class="fas fa-edit mr-1"></i> {{ $template->school_id === null ? 'Customize' : 'Edit' }}</a>
    </div>
    <div class="col-md-6 text-right">
        <span class="badge badge-info">{{ ucwords(str_replace('_', ' ', $template->style_type)) }}</span>
        @if($template->is_default) <span class="badge badge-success">Default</span> @endif
        @if($template->school_id === null) <span class="badge badge-secondary">System Template</span> @else <span class="badge badge-primary">Custom</span> @endif
    </div>
</div>

@php
    $colors = $config['colors'] ?? ['header_bg' => '#1a3c5e', 'header_text' => '#fff', 'section_divider' => '#1a3c5e', 'body_text' => '#000'];
    $typo = $config['typography'] ?? ['font_family' => 'Times New Roman', 'question_font_size' => 11, 'heading_font_size' => 13, 'line_spacing' => 1.5];
    $cover = $config['cover_page'] ?? ['show' => true, 'logo_position' => 'left'];
    $sections = $config['sections'] ?? ['show_marks_breakup_header' => true, 'show_per_section_instructions' => true];
@endphp

<div class="row">
    <div class="col-md-8">
        {{-- Full-size Paper Preview --}}
        <div class="card">
            <div class="card-header bg-dark text-white"><h3 class="card-title"><i class="fas fa-file-alt mr-1"></i> Paper Preview — {{ $template->name }}</h3></div>
            <div class="card-body p-0">
                <div style="background: #fff; border: 1px solid #ddd; box-shadow: 0 4px 16px rgba(0,0,0,0.1); max-width: 800px; margin: 20px auto; padding: 0;">
                    {{-- Header --}}
                    @if($cover['show'])
                    <div style="background: {{ $colors['header_bg'] }}; color: {{ $colors['header_text'] }}; padding: 16px 24px;">
                        <table style="width:100%;"><tr>
                            @php $school = auth()->user()->school; @endphp
                            @if($school && $school->logo)
                                <td style="width:70px; text-align:{{ $cover['logo_position'] }}; vertical-align:middle;">
                                    <img src="{{ \App\Support\Media::url($school->logo) }}" alt="Logo" style="max-height:55px; max-width:55px; border-radius:4px;">
                                </td>
                            @endif
                            <td style="vertical-align:middle; text-align:{{ ($cover['logo_position'] ?? 'left') === 'center' ? 'center' : 'left' }};">
                                <h2 style="margin:0; font-size: {{ $typo['heading_font_size'] + 3 }}pt; font-family: {{ $typo['font_family'] }};">{{ $school->name ?? 'Your School Name' }}</h2>
                                @if($school && $school->address)<div style="font-size:8pt; opacity:0.85; margin-top:2px;">{{ $school->address }}</div>@endif
                                <p style="margin: 4px 0 0; font-size: {{ $typo['heading_font_size'] }}pt; font-family: {{ $typo['font_family'] }};">Mathematics — Annual Examination 2026</p>
                            </td>
                        </tr></table>
                    </div>
                    @endif

                    {{-- Meta Table --}}
                    <table style="width:100%; border-collapse:collapse; font-size:10pt; font-family: {{ $typo['font_family'] }};">
                        <tr><td style="padding:5px 10px; border:1px solid #ccc; font-weight:bold; background:#f5f5f5; width:20%;">Subject</td><td style="padding:5px 10px; border:1px solid #ccc; width:30%;">Mathematics</td><td style="padding:5px 10px; border:1px solid #ccc; font-weight:bold; background:#f5f5f5; width:20%;">Class</td><td style="padding:5px 10px; border:1px solid #ccc; width:30%;">X-A</td></tr>
                        <tr><td style="padding:5px 10px; border:1px solid #ccc; font-weight:bold; background:#f5f5f5;">Max. Marks</td><td style="padding:5px 10px; border:1px solid #ccc;">80</td><td style="padding:5px 10px; border:1px solid #ccc; font-weight:bold; background:#f5f5f5;">Duration</td><td style="padding:5px 10px; border:1px solid #ccc;">3 hours</td></tr>
                        <tr><td style="padding:5px 10px; border:1px solid #ccc; font-weight:bold; background:#f5f5f5;">Date</td><td style="padding:5px 10px; border:1px solid #ccc;">___________</td><td style="padding:5px 10px; border:1px solid #ccc; font-weight:bold; background:#f5f5f5;">Roll No.</td><td style="padding:5px 10px; border:1px solid #ccc;">___________</td></tr>
                    </table>

                    {{-- Instructions --}}
                    <div style="background:#f9f9f9; border:1px solid #ddd; padding:8px 12px; margin:10px 15px; font-size:10pt; font-family: {{ $typo['font_family'] }};">
                        <strong>General Instructions:</strong><br>
                        1. All questions are compulsory.<br>
                        2. Internal choices are provided in some questions.
                    </div>

                    {{-- Section A --}}
                    @if($sections['show_marks_breakup_header'] ?? true)
                    <div style="background: {{ $colors['section_divider'] }}; color:#fff; padding:5px 15px; margin:10px 0 5px; font-weight:bold; font-size: {{ $typo['heading_font_size'] }}pt; font-family: {{ $typo['font_family'] }};">
                        Section A — MCQ [1 × 10 = 10 marks]
                    </div>
                    @endif
                    @if($sections['show_per_section_instructions'] ?? true)
                    <p style="padding:0 15px; font-size:9pt; color:#666; font-style:italic; font-family: {{ $typo['font_family'] }};">Select the correct option for each question.</p>
                    @endif
                    <div style="padding:0 15px 10px; font-family: '{{ $typo['font_family'] }}'; font-size: {{ $typo['question_font_size'] }}pt; line-height: {{ $typo['line_spacing'] }}; color: {{ $colors['body_text'] }};">
                        <p style="margin:6px 0;"><strong>Q1.</strong> What is the value of sin 30°? <span style="float:right; color:#999; font-size:9pt;">[1]</span></p>
                        <p style="margin:0 0 8px 18px; color:#555; font-size:9pt;">(a) 0 &nbsp;&nbsp; (b) ½ &nbsp;&nbsp; (c) 1 &nbsp;&nbsp; (d) √3/2</p>
                        <p style="margin:6px 0;"><strong>Q2.</strong> Find the HCF of 12 and 18. <span style="float:right; color:#999; font-size:9pt;">[1]</span></p>
                        <p style="margin:0 0 8px 18px; color:#555; font-size:9pt;">(a) 2 &nbsp;&nbsp; (b) 4 &nbsp;&nbsp; (c) 6 &nbsp;&nbsp; (d) 12</p>
                    </div>

                    {{-- Section B --}}
                    <div style="background: {{ $colors['section_divider'] }}; color:#fff; padding:5px 15px; font-weight:bold; font-size: {{ $typo['heading_font_size'] }}pt; font-family: {{ $typo['font_family'] }};">
                        Section B — Short Answer [3 × 5 = 15 marks]
                    </div>
                    <div style="padding:5px 15px 15px; font-family: '{{ $typo['font_family'] }}'; font-size: {{ $typo['question_font_size'] }}pt; line-height: {{ $typo['line_spacing'] }}; color: {{ $colors['body_text'] }};">
                        <p style="margin:6px 0;"><strong>Q11.</strong> Prove that √2 is irrational. <span style="float:right; color:#999; font-size:9pt;">[3]</span></p>
                        <p style="margin:6px 0;"><strong>Q12.</strong> Find the zeroes of the polynomial p(x) = x² – 3x + 2. <span style="float:right; color:#999; font-size:9pt;">[3]</span></p>
                    </div>

                    <div style="text-align:center; padding:10px; font-size:10pt; color:#999; border-top:1px solid #eee;">— End of Paper —</div>
                </div>
            </div>
        </div>
    </div>

    {{-- Right: Config Summary --}}
    <div class="col-md-4">
        <div class="card">
            <div class="card-header"><h3 class="card-title"><i class="fas fa-cogs mr-1"></i> Configuration</h3></div>
            <div class="card-body p-0">
                <table class="table table-sm mb-0">
                    <tr><th>Font</th><td>{{ $typo['font_family'] }}, {{ $typo['question_font_size'] }}pt</td></tr>
                    <tr><th>Heading Size</th><td>{{ $typo['heading_font_size'] }}pt</td></tr>
                    <tr><th>Line Spacing</th><td>{{ $typo['line_spacing'] }}x</td></tr>
                    <tr><th>Logo Position</th><td>{{ ucfirst($cover['logo_position'] ?? 'left') }}</td></tr>
                    <tr><th>Show Header</th><td>{!! ($cover['show'] ?? true) ? '<i class="fas fa-check text-success"></i>' : '<i class="fas fa-times text-danger"></i>' !!}</td></tr>
                    <tr><th>Marks Header</th><td>{!! ($sections['show_marks_breakup_header'] ?? true) ? '<i class="fas fa-check text-success"></i>' : '<i class="fas fa-times text-danger"></i>' !!}</td></tr>
                    <tr><th>Section Instructions</th><td>{!! ($sections['show_per_section_instructions'] ?? true) ? '<i class="fas fa-check text-success"></i>' : '<i class="fas fa-times text-danger"></i>' !!}</td></tr>
                    <tr><th>Page Breaks</th><td>{!! ($sections['page_break_between_sections'] ?? false) ? '<i class="fas fa-check text-success"></i>' : '<i class="fas fa-times text-danger"></i>' !!}</td></tr>
                    <tr>
                        <th>Colors</th>
                        <td>
                            <span style="display:inline-block; width:18px; height:18px; background:{{ $colors['header_bg'] }}; border-radius:3px; border:1px solid #ddd;" title="Header BG"></span>
                            <span style="display:inline-block; width:18px; height:18px; background:{{ $colors['header_text'] }}; border-radius:3px; border:1px solid #ddd;" title="Header Text"></span>
                            <span style="display:inline-block; width:18px; height:18px; background:{{ $colors['section_divider'] }}; border-radius:3px; border:1px solid #ddd;" title="Section Divider"></span>
                            <span style="display:inline-block; width:18px; height:18px; background:{{ $colors['body_text'] }}; border-radius:3px; border:1px solid #ddd;" title="Body Text"></span>
                        </td>
                    </tr>
                </table>
            </div>
        </div>
    </div>
</div>
@stop
