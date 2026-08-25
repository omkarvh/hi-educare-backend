{{--
    Declared class scope for an exam.

    The empty state is the important one: NO boxes ticked means the exam applies
    to every @term('class', lower: true), which is exactly how exams behaved before scope existed.
    That is why the hint says so in plain words — an admin who reads "select
    classes" and ticks nothing must not think they have broken the exam.

    Expects: $classes (ordered SchoolClass collection), $selectedClassIds (array).
--}}
@php $selectedClassIds = $selectedClassIds ?? []; @endphp

<div class="form-group mb-0">
    <label class="d-block mb-1">Which @terms('class', lower: true) sit this exam?</label>
    <small class="form-text text-muted mt-0 mb-2">
        Leave everything unticked to apply this exam to <strong>all @terms('class', lower: true)</strong> — that is the
        default. Tick @terms('class', lower: true) only when the exam is for some of them, e.g. a board practical.
        This controls which @terms('class', lower: true) appear in Schedule &amp; Marks Setup and Admit Cards.
    </small>

    @if($classes->isEmpty())
        <p class="text-muted mb-0"><i class="fas fa-info-circle mr-1"></i> No @terms('class', lower: true) have been created yet.</p>
    @else
        <div class="mb-2">
            <button type="button" class="btn btn-xs btn-outline-secondary js-scope-all">Select all</button>
            <button type="button" class="btn btn-xs btn-outline-secondary js-scope-none">Clear</button>
        </div>
        <div class="row js-scope-list">
            @foreach($classes as $class)
                <div class="col-6 col-md-4 col-lg-3">
                    <div class="custom-control custom-checkbox mb-1">
                        <input type="checkbox"
                               class="custom-control-input"
                               id="class-scope-{{ $class->id }}"
                               name="class_ids[]"
                               value="{{ $class->id }}"
                               {{ in_array($class->id, $selectedClassIds) ? 'checked' : '' }}>
                        <label class="custom-control-label" for="class-scope-{{ $class->id }}">{{ $class->name }}</label>
                    </div>
                </div>
            @endforeach
        </div>
    @endif
</div>

@once
@push('js')
<script>
$(function () {
    $('.js-scope-all').on('click', function () {
        $(this).closest('.form-group').find('.js-scope-list input[type=checkbox]').prop('checked', true);
    });
    $('.js-scope-none').on('click', function () {
        $(this).closest('.form-group').find('.js-scope-list input[type=checkbox]').prop('checked', false);
    });
});
</script>
@endpush
@endonce
