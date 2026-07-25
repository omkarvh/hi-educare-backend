<!DOCTYPE html>
<html><head>
<meta charset="UTF-8">
<style>
    @page { margin: 12mm 10mm; }
    body { font-family: '{{ $template['typography']['font_family'] ?? 'Arial' }}', sans-serif; font-size: 10pt; }
    .header { text-align: center; border-bottom: 2px solid {{ $template['colors']['section_divider'] ?? '#333' }}; padding-bottom: 8px; margin-bottom: 10px; }
    .header img.logo { max-height: 40px; margin-bottom: 4px; }
    .header h1 { margin: 0; font-size: 12pt; color: {{ $template['colors']['section_divider'] ?? '#333' }}; }
    .header p { margin: 2px 0; font-size: 9pt; }
    table.answers { width: 100%; border-collapse: collapse; }
    table.answers th, table.answers td { border: 1px solid #ccc; padding: 4px 8px; text-align: left; font-size: 9pt; }
    table.answers th { background: #f0f0f0; }
    .section-title { font-weight: bold; font-size: 10pt; border-bottom: 1px solid {{ $template['colors']['section_divider'] ?? '#666' }}; margin: 10px 0 5px; padding-bottom: 2px; }
</style>
</head><body>
<div class="header">
    @if($school && $school->logo)
        <img src="{{ public_path('storage/' . $school->logo) }}" alt="Logo" class="logo"><br>
    @endif
    <h1>ANSWER KEY — {{ $paper->title }}</h1>
    <p>{{ $school->name ?? '' }} | {{ $paper->subject?->name ?? '' }} | {{ $paper->schoolClass?->name ?? '' }} | Marks: {{ $paper->total_marks }}</p>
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
    <em>{{ Str::limit($pq->question->question_text_en, 100) }}</em>
@endif
</td>
<td>{{ $pq->getEffectiveMarks() }}</td>
</tr>
@endif
@endforeach
</tbody></table>
@endforeach
</body></html>
