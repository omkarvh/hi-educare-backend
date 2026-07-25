<!DOCTYPE html>
<html><head><meta charset="UTF-8">
<style>
    @page { margin: 12mm 10mm; }
    body { font-family: '{{ $template['typography']['font_family'] ?? 'Arial' }}', sans-serif; font-size: {{ $template['typography']['question_font_size'] ?? 10 }}pt; line-height: {{ $template['typography']['line_spacing'] ?? 1.4 }}; color: {{ $template['colors']['body_text'] ?? '#000' }}; }
    .header { text-align: center; border: 2px solid {{ $template['colors']['header_bg'] ?? '#333' }}; padding: 8px; margin-bottom: 10px; }
    .header img.logo { max-height: 45px; margin-bottom: 4px; }
    .header h1 { margin: 0; font-size: {{ $template['typography']['heading_font_size'] ?? 13 }}pt; }
    .header p { margin: 2px 0; font-size: 9pt; }
    .meta td { font-size: 9pt; padding: 2px 0; }
    .section-title { font-weight: bold; font-size: {{ $template['typography']['heading_font_size'] ?? 10 }}pt; border-bottom: 2px solid {{ $template['colors']['section_divider'] ?? '#666' }}; margin: 10px 0 5px; padding-bottom: 2px; color: {{ $template['colors']['section_divider'] ?? '#333' }}; }
    .question { margin-bottom: 6px; }
    .q-num { font-weight: bold; }
    .marks { float: right; font-size: 8pt; color: #666; }
    .options { list-style: none; padding-left: 15px; margin: 2px 0; columns: 2; }
    .options li { margin-bottom: 1px; font-size: 9pt; }
</style>
</head><body>
<div class="header">
    @if($school && $school->logo)
        <img src="{{ public_path('storage/' . $school->logo) }}" alt="Logo" class="logo"><br>
    @endif
    <h1>{{ $school->name ?? 'School' }}</h1>
    @if($school && $school->address)<p style="font-size:7pt; opacity:0.7;">{{ $school->address }}</p>@endif
    <p><strong>{{ $paper->title }}</strong></p>
    <p>Subject: {{ $paper->subject?->name ?? '-' }} | Class: {{ $paper->schoolClass?->name ?? '-' }} | Marks: {{ $paper->total_marks }} | Time: {{ $paper->duration_minutes ?? '-' }} min</p>
</div>

<table class="meta" style="width:100%; font-size:9pt; margin-bottom:8px;"><tr><td>Name: _________________________</td><td>Roll No: __________</td><td>Date: __________</td></tr></table>

@if($paper->instructions_en)<p style="font-size:8pt; background:#f5f5f5; padding:4px 8px; border:1px solid #ddd;"><strong>Instructions:</strong> {{ $paper->instructions_en }}</p>@endif

@foreach($sections as $section)
    @if(($template['sections']['page_break_between_sections'] ?? false) && !$loop->first)<div style="page-break-before:always;"></div>@endif
    <div class="section-title">Section {{ $section->section_label }} @if($section->section_title_en)({{ $section->section_title_en }})@endif — {{ $section->getTotalMarks() }} marks</div>
    @foreach($section->paperQuestions as $pq)
    @if($pq->question)
    <div class="question"><span class="marks">[{{ $pq->getEffectiveMarks() }}]</span><span class="q-num">{{ $pq->question_number }}.</span> {{ $pq->question->question_text_en }}
    @if($pq->question->hasOptions())<ul class="options">@foreach($pq->question->options as $o)<li>({{ strtolower($o->option_key) }}) {{ $o->option_text_en }}</li>@endforeach</ul>@endif
    </div>
    @endif
    @endforeach
@endforeach
<div style="text-align:center; margin-top:15px; font-size:8pt; color:#999;">— End —</div>
</body></html>
