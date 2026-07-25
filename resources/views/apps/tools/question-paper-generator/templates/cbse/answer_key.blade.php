<!DOCTYPE html>
<html><head>
<meta charset="UTF-8">
<style>
    @page { margin: 15mm; }
    body { font-family: '{{ $template['typography']['font_family'] ?? 'Times New Roman' }}', serif; font-size: 11pt; }
    .header { text-align: center; border-bottom: 2px solid {{ $template['colors']['header_bg'] ?? '#1a3c5e' }}; padding-bottom: 10px; margin-bottom: 15px; }
    .header img.logo { max-height: 50px; margin-bottom: 5px; }
    .header h1 { margin: 0; font-size: 14pt; color: {{ $template['colors']['header_bg'] ?? '#1a3c5e' }}; }
    .header p { margin: 2px 0; font-size: 10pt; }
    table.answers { width: 100%; border-collapse: collapse; }
    table.answers th, table.answers td { border: 1px solid #ccc; padding: 6px 10px; text-align: left; }
    table.answers th { background: #f0f0f0; }
    .section-title { background: {{ $template['colors']['section_divider'] ?? '#1a3c5e' }}; color: #fff; padding: 5px 10px; margin: 12px 0 6px; font-weight: bold; }
</style>
</head><body>
<div class="header">
    @if($school && $school->logo)
        <img src="{{ public_path('storage/' . $school->logo) }}" alt="Logo" class="logo"><br>
    @endif
    <h1>ANSWER KEY — {{ $paper->title }}</h1>
    <p>{{ $school->name ?? '' }} | {{ $paper->subject?->name ?? '' }} | {{ $paper->schoolClass?->name ?? '' }} | Max Marks: {{ $paper->total_marks }}</p>
</div>

@foreach($sections as $section)
<div class="section-title">Section {{ $section->section_label }}@if($section->section_title_en) — {{ $section->section_title_en }}@endif</div>
<table class="answers"><thead><tr><th style="width:8%;">Q#</th><th>Answer / Key Points</th><th style="width:10%;">Marks</th></tr></thead><tbody>
@foreach($section->paperQuestions as $pq)
@if($pq->question)
<tr>
<td>{{ $pq->question_number }}</td>
<td>
@if($pq->question->hasOptions())
    @php $correct = $pq->question->options->where('is_correct', true); @endphp
    @foreach($correct as $c){{ $c->option_key }}) {{ $c->option_text_en }}@if(!$loop->last), @endif @endforeach
@else
    <em>{{ Str::limit($pq->question->question_text_en, 120) }}</em>
@endif
</td>
<td>{{ $pq->getEffectiveMarks() }}</td>
</tr>
@endif
@endforeach
</tbody></table>
@endforeach
</body></html>
