{{--
    Reusable audience picker for a schedule.

    Emits `targets[]` values of "classId" (the whole class) or "classId:sectionId"
    (one section) — exactly the two shapes OnlineExamBuilderController::syncTargets
    parses. A whole-class pick is stored as a null section_id so a section added
    to that class later is automatically covered.

    Expects: $classes, $sections (flat, each with school_class_id), $selected
    (array of the string values above).
--}}
@php
    $selected = $selected ?? [];
    $byClass  = $sections->groupBy('school_class_id');
@endphp
<div class="oe-targets">
    @foreach($classes as $class)
        @php $classSections = $byClass->get($class->id, collect()); @endphp
        <div class="oe-target-class">
            <label class="oe-target-line oe-target-all">
                <input type="checkbox" name="targets[]" value="{{ $class->id }}"
                       @checked(in_array((string) $class->id, $selected, true))>
                <strong>{{ $class->name }}</strong> <span class="text-muted small">— all sections</span>
            </label>
            @foreach($classSections as $sec)
                <label class="oe-target-line oe-target-sec">
                    <input type="checkbox" name="targets[]" value="{{ $class->id }}:{{ $sec->id }}"
                           @checked(in_array($class->id . ':' . $sec->id, $selected, true))>
                    {{ $sec->name }}
                </label>
            @endforeach
        </div>
    @endforeach
</div>
