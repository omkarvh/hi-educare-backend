<!DOCTYPE html>
<html><head>
<meta charset="UTF-8">
@php
    $font   = $template['typography']['font_family'] ?? 'Times New Roman';
    $accent = $template['colors']['header_bg'] ?? '#1a3c5e';
    $onAcc  = $template['colors']['header_text'] ?? '#ffffff';
    $secBg  = $template['colors']['section_divider'] ?? $accent;
@endphp
<style>
    @page { margin: 15mm 14mm 18mm; }
    body { font-family: '{{ $font }}', serif; font-size: 10.5pt; color: #111; margin: 0; }
    .pdf-footer { position: fixed; bottom: -12mm; left: 0; right: 0; border-top: 0.5pt solid #d0d0d0;
        padding-top: 3px; font-size: 8pt; color: #8a8a8a; }
    .pdf-footer .r { float: right; } .pdf-footer .pg:after { content: counter(page) " / " counter(pages); }
    .kbadge { display: inline-block; background: {{ $accent }}; color: {{ $onAcc }}; font-size: 8pt;
        font-weight: bold; letter-spacing: 1px; padding: 2px 8px; border-radius: 3px; }
    .mast { text-align: center; border-bottom: 2px solid {{ $accent }}; padding-bottom: 8px; margin-bottom: 12px; }
    .mast img { max-height: 48px; margin-bottom: 4px; }
    .mast h1 { margin: 4px 0 2px; font-size: 14pt; color: {{ $accent }}; }
    .mast .meta { font-size: 9pt; color: #555; }
    table.answers { width: 100%; border-collapse: collapse; margin-bottom: 6px; }
    table.answers th, table.answers td { border: 0.6pt solid #c5c5c5; padding: 5px 9px; text-align: left; vertical-align: top; }
    table.answers th { background: #f4f6f8; font-size: 9pt; }
    .section-title { background: {{ $secBg }}; color: #fff; padding: 5px 12px; margin: 12px 0 6px; font-weight: bold; font-size: 11pt; }
    .correct { color: #1a7a3a; font-weight: bold; }
</style>
</head><body>

<div class="pdf-footer"><span class="kbadge">CONFIDENTIAL</span> <span class="r">Answer Key · Page <span class="pg"></span></span></div>

<div class="mast">
    @if(!empty($schoolLogo))<img src="{{ $schoolLogo }}" alt=""><br>@endif
    <span class="kbadge">ANSWER KEY</span>
    <h1>{{ $paper->title }}</h1>
    <div class="meta">{{ $school->name ?? '' }} &nbsp;·&nbsp; {{ $paper->subject?->name ?? '' }} &nbsp;·&nbsp; {{ $paper->schoolClass?->name ?? '' }} &nbsp;·&nbsp; Max Marks: {{ $paper->total_marks }}</div>
</div>

@foreach($sections as $section)
<div class="section-title">Section {{ $section->section_label }}@if($section->section_title_en) — {{ $section->section_title_en }}@endif</div>
<table class="answers">
    <thead><tr><th style="width:8%;">Q#</th><th>Answer / Key Points</th><th style="width:10%;">Marks</th></tr></thead>
    <tbody>
    @foreach($section->paperQuestions as $pq)
    @if($pq->question)
    <tr>
        <td>{{ $pq->question_number }}</td>
        <td>
            @if($pq->question->hasOptions() && $pq->question->options->where('is_correct', true)->isNotEmpty())
                @foreach($pq->question->options->where('is_correct', true) as $c)<span class="correct">{{ $c->option_key }})</span> {{ $c->option_text_en }}@if(!$loop->last)<br>@endif @endforeach
            @elseif(!empty($pq->question->answer_key_text))
                <span class="correct">{{ $pq->question->answer_key_text }}</span>
            @else
                <em style="color:#888;">{{ Str::limit(strip_tags($pq->question->question_text_en), 120) }}</em>
            @endif
        </td>
        <td>{{ $pq->getEffectiveMarks() }}</td>
    </tr>
    @endif
    @endforeach
    </tbody>
</table>
@endforeach
</body></html>
