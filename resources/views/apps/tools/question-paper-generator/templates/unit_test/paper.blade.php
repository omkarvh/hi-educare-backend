<!DOCTYPE html>
<html><head><meta charset="UTF-8">
@php
    $font   = $template['typography']['font_family'] ?? 'Arial';
    $qSize  = $template['typography']['question_font_size'] ?? 10;
    $hSize  = $template['typography']['heading_font_size'] ?? 13;
    $lh     = $template['typography']['line_spacing'] ?? 1.4;
    $accent = $template['colors']['header_bg'] ?? '#333333';
    $secBg  = $template['colors']['section_divider'] ?? $accent;
    $body   = $template['colors']['body_text'] ?? '#000000';
    $showPg = $template['footer']['show_page_numbers'] ?? true;
    $showInfo = $template['student_info']['show'] ?? true;
    $ansSpace = $template['sections']['answer_space'] ?? true;
@endphp
<style>
    @page { margin: 12mm 10mm 16mm; }
    * { box-sizing: border-box; }
    body { font-family: '{{ $font }}', sans-serif; font-size: {{ $qSize }}pt; line-height: {{ $lh }}; color: {{ $body }}; margin: 0; }
    .pdf-footer { position: fixed; bottom: -11mm; left: 0; right: 0; border-top: 0.5pt solid #ccc; padding-top: 2px; font-size: 7.5pt; color: #999; }
    .pdf-footer .r { float: right; } .pdf-footer .pg:after { content: counter(page) " / " counter(pages); }

    .head { border: 1.5pt solid {{ $accent }}; padding: 7px 10px; margin-bottom: 8px; }
    .head table { width: 100%; }
    .head .logo { width: 50px; vertical-align: middle; }
    .head .logo img { max-height: 44px; max-width: 44px; }
    .head h1 { margin: 0; font-size: {{ $hSize }}pt; color: {{ $accent }}; }
    .head .addr { font-size: 7.5pt; color: #666; }
    .head .ttl { font-size: {{ $qSize + 1 }}pt; font-weight: bold; margin-top: 2px; }
    .head .facts { font-size: 8.5pt; color: #444; margin-top: 2px; }

    .info { width: 100%; font-size: 8.5pt; margin-bottom: 8px; border-collapse: collapse; }
    .info td { border-bottom: 0.5pt solid #bbb; padding: 3px 4px; }

    .instr { font-size: 8pt; background: #f6f7f8; border-left: 2.5pt solid {{ $accent }}; padding: 4px 8px; margin-bottom: 8px; }

    .section-title { font-weight: bold; font-size: {{ $hSize - 2 }}pt; color: #fff; background: {{ $secBg }};
        padding: 3px 9px; margin: 10px 0 5px; }
    .section-title .m { float: right; font-weight: normal; font-size: 8pt; opacity: .9; }

    .q { width: 100%; border-collapse: collapse; margin-bottom: 5px; page-break-inside: avoid; }
    .q .num { font-weight: bold; width: 26px; vertical-align: top; white-space: nowrap; }
    .q .body { vertical-align: top; }
    .q .mk { width: 30px; text-align: right; vertical-align: top; font-size: 8pt; color: #666; white-space: nowrap; }
    .options { width: 100%; border-collapse: collapse; margin-top: 2px; }
    .options td { width: 50%; font-size: {{ $qSize - 1 }}pt; padding: 0; vertical-align: top; }
</style>
</head><body>

@if($showPg)
<div class="pdf-footer"><span>{{ $paper->title }}</span><span class="r">Page <span class="pg"></span></span></div>
@endif

<div class="head">
    <table cellpadding="0" cellspacing="0"><tr>
        @if(!empty($schoolLogo))<td class="logo"><img src="{{ $schoolLogo }}" alt=""></td>@endif
        <td style="vertical-align:middle;">
            <h1>{{ $school->name ?? 'School' }}</h1>
            @if($school && $school->address)<div class="addr">{{ $school->address }}</div>@endif
            <div class="ttl">{{ $paper->title }}</div>
            <div class="facts">Subject: {{ $paper->subject?->name ?? '-' }} &nbsp;|&nbsp; Class: {{ $paper->schoolClass?->name ?? '-' }} &nbsp;|&nbsp; Max Marks: {{ $paper->total_marks }} &nbsp;|&nbsp; Time: {{ $paper->duration_minutes ? $paper->duration_minutes . ' min' : '____' }}</div>
        </td>
    </tr></table>
</div>

@if($showInfo)
<table class="info"><tr>
    <td style="width:50%;">Name: _______________________________</td>
    <td style="width:25%;">Roll No: ____________</td>
    <td style="width:25%;">Date: ____________</td>
</tr></table>
@endif

@if($paper->instructions_en)<div class="instr"><strong>Instructions:</strong> {{ $paper->instructions_en }}</div>@endif

@foreach($sections as $section)
    @if(($template['sections']['page_break_between_sections'] ?? false) && !$loop->first)<div style="page-break-before:always;"></div>@endif
    <div class="section-title">Section {{ $section->section_label }}@if($section->section_title_en) — {{ $section->section_title_en }}@endif<span class="m">{{ $section->getTotalMarks() }} marks</span></div>
    @if(($template['sections']['show_per_section_instructions'] ?? true) && $section->instructions_en)<p style="font-size:8pt;color:#666;font-style:italic;margin:0 0 4px;">{{ $section->instructions_en }}</p>@endif
    @foreach($section->paperQuestions as $pq)
    @if($pq->question)
    <table class="q"><tr>
        <td class="num">{{ $pq->question_number }}.</td>
        <td class="body">{!! $pq->question->renderedTextEn() !!}
            @if($pq->question->hasOptions() && $pq->question->options->isNotEmpty())
                <table class="options">@foreach($pq->question->options->chunk(2) as $pair)<tr>@foreach($pair as $o)<td>({{ strtolower($o->option_key) }}) {{ $o->option_text_en }}</td>@endforeach @if($pair->count()===1)<td></td>@endif</tr>@endforeach</table>
            @elseif($ansSpace)
                @php $lines = max(2, min((int) round($pq->getEffectiveMarks()) * 2, 8)); @endphp
                @for($i=0;$i<$lines;$i++)<div style="border-bottom:0.5pt dotted #9aa0a6; height:14px; margin:3px 0;"></div>@endfor
            @endif
        </td>
        <td class="mk">[{{ $pq->getEffectiveMarks() }}]</td>
    </tr></table>
    @endif
    @endforeach
@endforeach
<div style="text-align:center; margin-top:14px; font-size:8pt; color:#999; letter-spacing:2px;">— END —</div>
</body></html>
