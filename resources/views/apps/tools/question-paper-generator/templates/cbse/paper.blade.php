<!DOCTYPE html>
<html><head>
<meta charset="UTF-8">
<style>
    @page { margin: 20mm 15mm; }
    body { font-family: '{{ $template['typography']['font_family'] ?? 'Times New Roman' }}', serif; font-size: {{ $template['typography']['question_font_size'] ?? 11 }}pt; color: {{ $template['colors']['body_text'] ?? '#000' }}; line-height: {{ $template['typography']['line_spacing'] ?? 1.5 }}; }
    .header { background: {{ $template['colors']['header_bg'] ?? '#1a3c5e' }}; color: {{ $template['colors']['header_text'] ?? '#fff' }}; padding: 12px 20px; margin-bottom: 15px; }
    .header table { width: 100%; }
    .header .logo { vertical-align: middle; width: 70px; }
    .header .logo img { max-height: 60px; max-width: 60px; border-radius: 4px; }
    .header .school-info { vertical-align: middle; }
    .header h1 { margin: 0; font-size: {{ $template['typography']['heading_font_size'] ?? 13 + 3 }}pt; }
    .header h2 { margin: 3px 0 0; font-size: {{ $template['typography']['heading_font_size'] ?? 13 }}pt; font-weight: normal; }
    .header .school-address { font-size: 8pt; opacity: 0.85; margin-top: 2px; }
    .meta-table { width: 100%; border-collapse: collapse; margin-bottom: 10px; font-size: 10pt; }
    .meta-table td { padding: 4px 8px; border: 1px solid #ccc; }
    .meta-table td.label { font-weight: bold; width: 25%; background: #f5f5f5; }
    .instructions { background: #f9f9f9; border: 1px solid #ddd; padding: 10px; margin-bottom: 15px; font-size: 10pt; }
    .section-header { background: {{ $template['colors']['section_divider'] ?? '#1a3c5e' }}; color: #fff; padding: 6px 12px; margin: 15px 0 8px; font-size: 12pt; font-weight: bold; }
    .question { margin-bottom: 10px; page-break-inside: avoid; }
    .question .q-num { font-weight: bold; }
    .question .marks { float: right; color: #666; font-size: 9pt; }
    .options { list-style: none; padding-left: 20px; margin: 4px 0; }
    .options li { margin-bottom: 2px; }
    .answer-lines { border-bottom: 1px dotted #999; height: 20px; margin: 5px 0; }
</style>
</head><body>

{{-- Header / Cover --}}
<div class="header">
    <table cellpadding="0" cellspacing="0">
        <tr>
            @if($school && $school->logo)
                <td class="logo" style="text-align: {{ $template['cover_page']['logo_position'] ?? 'left' }};">
                    <img src="{{ public_path('storage/' . $school->logo) }}" alt="Logo">
                </td>
            @endif
            <td class="school-info" style="text-align: {{ ($template['cover_page']['logo_position'] ?? 'left') === 'center' ? 'center' : 'left' }};">
                <h1>{{ $school->name ?? 'School Name' }}</h1>
                @if($school && $school->address)
                    <div class="school-address">{{ $school->address }}</div>
                @endif
                <h2>{{ $paper->title }}</h2>
            </td>
        </tr>
    </table>
</div>

<table class="meta-table">
<tr><td class="label">Subject</td><td>{{ $paper->subject?->name ?? '-' }}</td><td class="label">Class</td><td>{{ $paper->schoolClass?->name ?? '-' }}</td></tr>
<tr><td class="label">Max. Marks</td><td>{{ $paper->total_marks }}</td><td class="label">Duration</td><td>{{ $paper->duration_minutes ? $paper->duration_minutes . ' minutes' : '-' }}</td></tr>
<tr><td class="label">Date</td><td>_______________</td><td class="label">Student Name</td><td>___________________________</td></tr>
<tr><td class="label">Roll No.</td><td>_______________</td><td class="label">Section</td><td>_______________</td></tr>
</table>

@if($paper->instructions_en)
<div class="instructions"><strong>General Instructions:</strong><br>{!! nl2br(e($paper->instructions_en)) !!}</div>
@endif

{{-- Marks Breakup --}}
@if($template['sections']['show_marks_breakup_header'] ?? true)
<table style="width:100%; border-collapse:collapse; font-size:9pt; margin-bottom:10px; border:1px solid #ccc;">
    <tr style="background:#f0f0f0; font-weight:bold;">
        <td style="padding:3px 8px; border:1px solid #ccc;">Section</td>
        @foreach($sections as $s)<td style="padding:3px 8px; border:1px solid #ccc; text-align:center;">{{ $s->section_label }}</td>@endforeach
        <td style="padding:3px 8px; border:1px solid #ccc; text-align:center; font-weight:bold;">Total</td>
    </tr>
    <tr>
        <td style="padding:3px 8px; border:1px solid #ccc;">Marks</td>
        @php $totalCalc = 0; @endphp
        @foreach($sections as $s)
            @php $sm = $s->marks_per_question * $s->question_count; $totalCalc += $sm; @endphp
            <td style="padding:3px 8px; border:1px solid #ccc; text-align:center;">{{ $sm }}</td>
        @endforeach
        <td style="padding:3px 8px; border:1px solid #ccc; text-align:center; font-weight:bold;">{{ $totalCalc }}</td>
    </tr>
</table>
@endif

{{-- Sections --}}
@foreach($sections as $section)
    @if($template['sections']['page_break_between_sections'] ?? false)
        @if(!$loop->first)<div style="page-break-before: always;"></div>@endif
    @endif

    <div class="section-header">Section {{ $section->section_label }}@if($section->section_title_en) — {{ $section->section_title_en }}@endif <span style="font-size:9pt; font-weight:normal;">[{{ $section->marks_per_question }} × {{ $section->question_count }} = {{ $section->getTotalMarks() }} marks]</span></div>

    @if(($template['sections']['show_per_section_instructions'] ?? true) && $section->instructions_en)
        <p style="font-size:9pt; color:#555;"><em>{{ $section->instructions_en }}</em></p>
    @endif

    @foreach($section->paperQuestions as $pq)
        @if($pq->question)
        <div class="question">
            <span class="marks">[{{ $pq->getEffectiveMarks() }}]</span>
            <span class="q-num">Q{{ $pq->question_number }}.</span> {!! nl2br(e($pq->question->question_text_en)) !!}

            @if($pq->question->hasOptions() && $pq->question->options->isNotEmpty())
                <ul class="options">
                @foreach($pq->question->options as $opt)
                    <li>({{ strtolower($opt->option_key) }}) {{ $opt->option_text_en }}</li>
                @endforeach
                </ul>
            @endif
        </div>
        @endif
    @endforeach
@endforeach

<div style="text-align:center; margin-top:30px; font-size:10pt; color:#999;">— End of Paper —</div>
</body></html>
