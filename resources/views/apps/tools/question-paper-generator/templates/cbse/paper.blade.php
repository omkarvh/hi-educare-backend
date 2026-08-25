<!DOCTYPE html>
<html><head>
<meta charset="UTF-8">
@php
    $font    = $template['typography']['font_family'] ?? 'Times New Roman';
    $qSize   = $template['typography']['question_font_size'] ?? 11;
    $hSize   = $template['typography']['heading_font_size'] ?? 14;
    $lh      = $template['typography']['line_spacing'] ?? 1.5;
    $accent  = $template['colors']['header_bg'] ?? '#1a3c5e';
    $onAcc   = $template['colors']['header_text'] ?? '#ffffff';
    $secBg   = $template['colors']['section_divider'] ?? $accent;
    $body    = $template['colors']['body_text'] ?? '#111111';
    $showWm  = $template['cover_page']['show_watermark'] ?? false;
    $showInfo= $template['student_info']['show'] ?? true;
    $showPg  = $template['footer']['show_page_numbers'] ?? true;
    $ansSpace= $template['sections']['answer_space'] ?? true;
    $logoPos = $template['cover_page']['logo_position'] ?? 'left';
@endphp
<style>
    @page { margin: 16mm 14mm 20mm; }
    * { box-sizing: border-box; }
    body { font-family: '{{ $font }}', serif; font-size: {{ $qSize }}pt; color: {{ $body }}; line-height: {{ $lh }}; margin: 0; }

    /* Running footer with page numbers */
    .pdf-footer { position: fixed; bottom: -14mm; left: 0; right: 0; height: 12mm;
        border-top: 0.5pt solid #d0d0d0; padding-top: 3px; font-size: 8pt; color: #8a8a8a; }
    .pdf-footer .l { float: left; } .pdf-footer .r { float: right; }
    .pdf-footer .pg:after { content: counter(page) " / " counter(pages); }

    /* Faint diagonal watermark */
    .watermark { position: fixed; top: 38%; left: 0; width: 100%; text-align: center;
        transform: rotate(-28deg); font-size: 74pt; font-weight: bold; color: {{ $accent }};
        opacity: 0.05; letter-spacing: 4px; }

    /* Masthead */
    .mast { width: 100%; border-collapse: collapse; }
    .mast .logo { width: 74px; vertical-align: middle; }
    .mast .logo img { max-height: 66px; max-width: 66px; }
    .mast .sch { vertical-align: middle; }
    .mast h1 { margin: 0; font-size: {{ $hSize + 5 }}pt; letter-spacing: .5px; color: {{ $accent }}; }
    .mast .addr { font-size: 8.5pt; color: #555; margin-top: 1px; }
    .mast .affl { font-size: 8pt; color: #777; }
    .accent-rule { height: 3px; background: {{ $accent }}; margin: 6px 0 0; }

    .title-band { background: {{ $accent }}; color: {{ $onAcc }}; text-align: center;
        padding: 6px 10px; margin: 8px 0 10px; }
    .title-band .t { font-size: {{ $hSize + 1 }}pt; font-weight: bold; letter-spacing: .5px; }
    .title-band .s { font-size: 9pt; opacity: .9; margin-top: 1px; }

    /* Candidate / paper info */
    .info { width: 100%; border-collapse: collapse; margin-bottom: 10px; font-size: 9.5pt; }
    .info td { border: 0.6pt solid #b9b9b9; padding: 4px 7px; }
    .info .k { background: #f4f6f8; font-weight: bold; width: 16%; white-space: nowrap; }
    .rollbox { border-collapse: collapse; }
    .rollbox td { border: 0.6pt solid #888; width: 15px; height: 16px; padding: 0; }

    .instructions { border: 0.6pt solid #d5dae0; border-left: 3px solid {{ $accent }};
        background: #fbfcfd; padding: 8px 12px; margin-bottom: 12px; font-size: 9.5pt; }
    .instructions .h { font-weight: bold; color: {{ $accent }}; margin-bottom: 3px; text-transform: uppercase; font-size: 8.5pt; letter-spacing: .5px; }

    .breakup { width: 100%; border-collapse: collapse; font-size: 8.5pt; margin-bottom: 12px; }
    .breakup td { border: 0.6pt solid #c5c5c5; padding: 3px 8px; text-align: center; }
    .breakup .hd { background: {{ $accent }}; color: {{ $onAcc }}; font-weight: bold; }
    .breakup .rk { background: #f4f6f8; font-weight: bold; text-align: left; }

    .section-header { background: {{ $secBg }}; color: #fff; padding: 5px 12px; margin: 14px 0 8px;
        font-size: {{ $hSize - 1 }}pt; font-weight: bold; }
    .section-header .marks { float: right; font-weight: normal; font-size: 9pt; opacity: .9; }
    .sec-instr { font-size: 9pt; color: #555; font-style: italic; margin: 0 0 6px; }

    .q { width: 100%; border-collapse: collapse; margin-bottom: 9px; page-break-inside: avoid; }
    .q .body { vertical-align: top; }
    .q .num { font-weight: bold; padding-right: 5px; white-space: nowrap; vertical-align: top; width: 30px; }
    .q .mk { vertical-align: top; text-align: right; width: 34px; color: #555; font-size: 9pt; white-space: nowrap; }
    .options { width: 100%; border-collapse: collapse; margin: 4px 0 0; }
    .options td { width: 50%; padding: 1px 0; font-size: {{ $qSize - 0.5 }}pt; vertical-align: top; }
    .ans-space { border-bottom: 0.5pt dotted #9aa0a6; height: 16px; margin: 4px 0; }

    .endmark { text-align: center; margin-top: 22px; font-size: 9.5pt; color: #999; letter-spacing: 2px; }
</style>
</head><body>

@if($showWm)
    <div class="watermark">{{ Str::upper(Str::limit($school->name ?? 'SCHOOL', 22, '')) }}</div>
@endif

@if($showPg)
<div class="pdf-footer">
    <span class="l">{{ $paper->title }}</span>
    <span class="r">Page <span class="pg"></span></span>
</div>
@endif

{{-- Masthead --}}
<table class="mast" cellpadding="0" cellspacing="0">
    <tr>
        @if(!empty($schoolLogo) && $logoPos !== 'center')
            <td class="logo"><img src="{{ $schoolLogo }}" alt=""></td>
        @endif
        <td class="sch" style="text-align: {{ $logoPos === 'center' ? 'center' : 'left' }};">
            @if(!empty($schoolLogo) && $logoPos === 'center')
                <img src="{{ $schoolLogo }}" alt="" style="max-height:54px; margin-bottom:3px;"><br>
            @endif
            <h1>{{ $school->name ?? 'School Name' }}</h1>
            @if($school && $school->address)<div class="addr">{{ $school->address }}</div>@endif
        </td>
    </tr>
</table>
<div class="accent-rule"></div>

<div class="title-band">
    <div class="t">{{ $paper->title }}</div>
    <div class="s">{{ $paper->exam_type ? $paper->exam_type . ' · ' : '' }}Session {{ now()->year }}–{{ substr(now()->addYear()->year, 2) }}</div>
</div>

{{-- Paper + candidate info --}}
<table class="info">
    <tr>
        <td class="k">Subject</td><td>{{ $paper->subject?->name ?? '-' }}</td>
        <td class="k">Class</td><td>{{ $paper->schoolClass?->name ?? '-' }}</td>
    </tr>
    <tr>
        <td class="k">Max. Marks</td><td>{{ $paper->total_marks }}</td>
        <td class="k">Time</td><td>{{ $paper->duration_minutes ? $paper->duration_minutes . ' minutes' : '____________' }}</td>
    </tr>
    @if($showInfo)
    <tr>
        <td class="k">Roll No.</td>
        <td>
            <table class="rollbox"><tr>@for($i=0;$i<10;$i++)<td></td>@endfor</tr></table>
        </td>
        <td class="k">Date</td><td>____________________</td>
    </tr>
    <tr>
        <td class="k">Name</td><td colspan="3">_______________________________________________________________</td>
    </tr>
    @endif
</table>

@if($paper->instructions_en)
<div class="instructions">
    <div class="h">General Instructions</div>
    {!! nl2br(e($paper->instructions_en)) !!}
</div>
@endif

{{-- Marks distribution --}}
@if($template['sections']['show_marks_breakup_header'] ?? true)
<table class="breakup">
    <tr class="hd">
        <td style="text-align:left;">Section</td>
        @foreach($sections as $s)<td>{{ $s->section_label }}</td>@endforeach
        <td>Total</td>
    </tr>
    <tr>
        <td class="rk">Marks</td>
        @php $totalCalc = 0; @endphp
        @foreach($sections as $s)@php $sm = $s->marks_per_question * $s->question_count; $totalCalc += $sm; @endphp<td>{{ $sm }}</td>@endforeach
        <td style="font-weight:bold;">{{ $totalCalc }}</td>
    </tr>
</table>
@endif

{{-- Sections --}}
@foreach($sections as $section)
    @if(($template['sections']['page_break_between_sections'] ?? false) && !$loop->first)
        <div style="page-break-before: always;"></div>
    @endif

    <div class="section-header">
        Section {{ $section->section_label }}@if($section->section_title_en) — {{ $section->section_title_en }}@endif
        <span class="marks">{{ $section->marks_per_question }} × {{ $section->question_count }} = {{ $section->getTotalMarks() }} marks</span>
    </div>

    @if(($template['sections']['show_per_section_instructions'] ?? true) && $section->instructions_en)
        <p class="sec-instr">{{ $section->instructions_en }}</p>
    @endif

    @foreach($section->paperQuestions as $pq)
        @if($pq->question)
        <table class="q">
            <tr>
                <td class="num">Q{{ $pq->question_number }}.</td>
                <td class="body">
                    {!! $pq->question->renderedTextEn() !!}
                    @if($pq->question->hasOptions() && $pq->question->options->isNotEmpty())
                        <table class="options">
                            @foreach($pq->question->options->chunk(2) as $pair)
                                <tr>@foreach($pair as $opt)<td>({{ strtolower($opt->option_key) }}) {{ $opt->option_text_en }}</td>@endforeach @if($pair->count()===1)<td></td>@endif</tr>
                            @endforeach
                        </table>
                    @elseif($ansSpace)
                        @php $lines = max(2, min((int) round($pq->getEffectiveMarks()) * 2, 10)); @endphp
                        @for($i=0;$i<$lines;$i++)<div class="ans-space"></div>@endfor
                    @endif
                </td>
                <td class="mk">[{{ $pq->getEffectiveMarks() }}]</td>
            </tr>
        </table>
        @endif
    @endforeach
@endforeach

<div class="endmark">— END OF PAPER —</div>
</body></html>
