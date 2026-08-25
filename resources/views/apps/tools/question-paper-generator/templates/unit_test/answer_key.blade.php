<!DOCTYPE html>
<html><head>
<meta charset="UTF-8">
@php
    $font   = $template['typography']['font_family'] ?? 'Arial';
    $accent = $template['colors']['section_divider'] ?? ($template['colors']['header_bg'] ?? '#333333');
@endphp
<style>
    @page { margin: 12mm 10mm 15mm; }
    body { font-family: '{{ $font }}', sans-serif; font-size: 9.5pt; color: #111; margin: 0; }
    .pdf-footer { position: fixed; bottom: -11mm; left: 0; right: 0; border-top: 0.5pt solid #ccc; padding-top: 2px; font-size: 7.5pt; color: #999; }
    .pdf-footer .r { float: right; } .pdf-footer .pg:after { content: counter(page) " / " counter(pages); }
    .kbadge { display: inline-block; background: {{ $accent }}; color: #fff; font-size: 7.5pt; font-weight: bold; letter-spacing: 1px; padding: 2px 7px; border-radius: 3px; }
    .header { text-align: center; border-bottom: 1.5pt solid {{ $accent }}; padding-bottom: 7px; margin-bottom: 10px; }
    .header img { max-height: 38px; margin-bottom: 3px; }
    .header h1 { margin: 3px 0 2px; font-size: 12pt; color: {{ $accent }}; }
    .header p { margin: 1px 0; font-size: 8.5pt; color: #555; }
    table.answers { width: 100%; border-collapse: collapse; margin-bottom: 4px; }
    table.answers th, table.answers td { border: 0.6pt solid #c5c5c5; padding: 4px 8px; text-align: left; font-size: 9pt; vertical-align: top; }
    table.answers th { background: #f4f6f8; }
    .section-title { font-weight: bold; font-size: 10pt; color: #fff; background: {{ $accent }}; padding: 3px 9px; margin: 10px 0 5px; }
    .correct { color: #1a7a3a; font-weight: bold; }
</style>
</head><body>
<div class="pdf-footer"><span class="kbadge">CONFIDENTIAL</span> <span class="r">Answer Key · Page <span class="pg"></span></span></div>

<div class="header">
    @if(!empty($schoolLogo))<img src="{{ $schoolLogo }}" alt=""><br>@endif
    <span class="kbadge">ANSWER KEY</span>
    <h1>{{ $paper->title }}</h1>
    <p>{{ $school->name ?? '' }} · {{ $paper->subject?->name ?? '' }} · {{ $paper->schoolClass?->name ?? '' }} · Marks: {{ $paper->total_marks }}</p>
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
                <em style="color:#888;">{{ Str::limit(strip_tags($pq->question->question_text_en), 110) }}</em>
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
