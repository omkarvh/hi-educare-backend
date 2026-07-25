{{--
    One template-item editor card.
    Vars: $i (index or "__INDEX__"), $type, $itemTypes, $data (assoc payload+meta or [])
--}}
@php
    $name  = "items[{$i}]";
    $label = $data['label'] ?? '';
    $icon  = $data['icon'] ?? '';
    $p     = $data['payload'] ?? [];

    $classesText  = isset($p['classes']) ? implode("\n", (array) $p['classes']) : '';
    $sectionsText = isset($p['sections']) ? implode(', ', (array) $p['sections']) : 'A';
    $subjectsText = isset($p['subjects']) ? implode("\n", (array) $p['subjects']) : '';
    $subjectType  = $p['type'] ?? 'compulsory';
    $feesText     = isset($p['types']) ? implode("\n", (array) $p['types']) : '';
    $sessionFmt   = $p['session_format'] ?? '';
    $termsText    = isset($p['terms']) ? implode("\n", (array) $p['terms']) : '';
    $bandsText    = '';
    foreach (($p['bands'] ?? []) as $b) {
        $bandsText .= ($b['name'] ?? '') . ',' . ($b['min'] ?? '') . ',' . ($b['max'] ?? '') . "\n";
    }
    $bandsText = trim($bandsText);
@endphp
<div class="tpl-item-card item-card mb-2">
    <div class="tpl-item-head">
        <strong><i class="fas fa-grip-vertical text-muted mr-1"></i> {{ $itemTypes[$type] ?? $type }}</strong>
        <input type="hidden" name="{{ $name }}[type]" value="{{ $type }}">
        <button type="button" class="tpl-item-remove remove-item"><i class="fas fa-times mr-1"></i> Remove</button>
    </div>
    <div class="tpl-item-body">
        <div class="form-row">
            <div class="form-group col-md-8">
                <label class="small mb-1">Label</label>
                <input type="text" name="{{ $name }}[label]" class="form-control form-control-sm" value="{{ $label }}" placeholder="e.g. CBSE Primary">
            </div>
            <div class="form-group col-md-4">
                <label class="small mb-1">Icon (optional)</label>
                <input type="text" name="{{ $name }}[icon]" class="form-control form-control-sm" value="{{ $icon }}" placeholder="fa-school">
            </div>
        </div>

        @if($type === \App\Models\OnboardingTemplateItem::TYPE_CLASS_GROUP)
            <div class="form-row">
                <div class="form-group col-md-8">
                    <label class="small mb-1">Classes <span class="text-muted">(one per line)</span></label>
                    <textarea name="{{ $name }}[classes]" rows="4" class="form-control form-control-sm" placeholder="Class 1&#10;Class 2">{{ $classesText }}</textarea>
                </div>
                <div class="form-group col-md-4">
                    <label class="small mb-1">Sections <span class="text-muted">(comma sep.)</span></label>
                    <input type="text" name="{{ $name }}[sections]" class="form-control form-control-sm" value="{{ $sectionsText }}" placeholder="A, B">
                </div>
            </div>
        @elseif($type === \App\Models\OnboardingTemplateItem::TYPE_SUBJECT_GROUP)
            <div class="form-row">
                <div class="form-group col-md-8">
                    <label class="small mb-1">Subjects <span class="text-muted">(one per line)</span></label>
                    <textarea name="{{ $name }}[subjects]" rows="4" class="form-control form-control-sm" placeholder="English&#10;Mathematics">{{ $subjectsText }}</textarea>
                </div>
                <div class="form-group col-md-4">
                    <label class="small mb-1">Type</label>
                    <select name="{{ $name }}[subject_type]" class="form-control form-control-sm">
                        <option value="compulsory" @selected($subjectType === 'compulsory')>Compulsory</option>
                        <option value="elective" @selected($subjectType === 'elective')>Elective</option>
                    </select>
                </div>
            </div>
        @elseif($type === \App\Models\OnboardingTemplateItem::TYPE_GRADE_SCALE)
            <div class="form-group">
                <label class="small mb-1">Grade Bands <span class="text-muted">(one per line: Name,Min,Max)</span></label>
                <textarea name="{{ $name }}[bands]" rows="5" class="form-control form-control-sm" placeholder="A1,91,100&#10;A2,81,90">{{ $bandsText }}</textarea>
            </div>
        @elseif($type === \App\Models\OnboardingTemplateItem::TYPE_FEE_TYPE)
            <div class="form-group">
                <label class="small mb-1">Fee Types <span class="text-muted">(one per line)</span></label>
                <textarea name="{{ $name }}[types]" rows="4" class="form-control form-control-sm" placeholder="Tuition Fee&#10;Transport Fee">{{ $feesText }}</textarea>
            </div>
        @elseif($type === \App\Models\OnboardingTemplateItem::TYPE_TERM_SET)
            <div class="tpl-banner is-warning py-1 px-2 small mb-2">
                <i class="fas fa-info-circle"></i> Terms can be authored now but are not yet seeded (no term storage in the current schema).
            </div>
            <div class="form-row">
                <div class="form-group col-md-4">
                    <label class="small mb-1">Session Format</label>
                    <input type="text" name="{{ $name }}[session_format]" class="form-control form-control-sm" value="{{ $sessionFmt }}" placeholder="YYYY-YY">
                </div>
                <div class="form-group col-md-8">
                    <label class="small mb-1">Terms <span class="text-muted">(one per line)</span></label>
                    <textarea name="{{ $name }}[terms]" rows="3" class="form-control form-control-sm" placeholder="Term 1&#10;Term 2">{{ $termsText }}</textarea>
                </div>
            </div>
        @endif
    </div>
</div>
