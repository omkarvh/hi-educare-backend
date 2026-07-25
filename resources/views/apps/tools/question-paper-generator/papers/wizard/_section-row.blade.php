<div class="border rounded p-3 mb-2 section-row">
<div class="row">
<div class="col-md-1"><input type="text" name="sections[{{ $index }}][section_label]" class="form-control form-control-sm" value="{{ $sec->section_label ?? chr(65 + $index) }}" readonly></div>
<div class="col-md-3"><input type="text" name="sections[{{ $index }}][section_title_en]" class="form-control form-control-sm" placeholder="Section title" value="{{ $sec->section_title_en ?? '' }}"></div>
<div class="col-md-2"><select name="sections[{{ $index }}][question_type]" class="form-control form-control-sm"><option value="">Any</option>@foreach(['mcq'=>'MCQ','short'=>'Short','long'=>'Long','very_short'=>'Very Short','fill_blank'=>'Fill Blank','true_false'=>'True/False'] as $k=>$v)<option value="{{ $k }}" {{ ($sec->question_type ?? '') == $k ? 'selected' : '' }}>{{ $v }}</option>@endforeach</select></div>
<div class="col-md-2"><input type="number" name="sections[{{ $index }}][marks_per_question]" class="form-control form-control-sm" placeholder="Marks each" step="0.5" min="0.5" value="{{ $sec->marks_per_question ?? '' }}" required></div>
<div class="col-md-2"><input type="number" name="sections[{{ $index }}][question_count]" class="form-control form-control-sm" placeholder="Count" min="1" value="{{ $sec->question_count ?? '' }}" required></div>
<div class="col-md-2">@if($index > 0)<button type="button" class="btn btn-danger btn-sm remove-section"><i class="fas fa-trash"></i></button>@endif</div>
</div>
</div>
