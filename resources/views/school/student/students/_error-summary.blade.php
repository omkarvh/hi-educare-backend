{{--
    Shared validation-error summary for the student admission / edit form.

    Every line is a link that jumps straight to the offending field — opening its
    tab first if the field sits on a step the admin isn't looking at. The jump
    handler and the per-field decoration live in _form.blade.php, keyed off the
    same `data-field` name, so this partial stays presentation-only.
--}}
@if ($errors->any())
@php $errorCount = $errors->count(); @endphp
<div class="alert alert-danger shadow-sm" id="student-form-errors">
    <p class="mb-2">
        <strong>
            <i class="fas fa-exclamation-triangle mr-1"></i>
            Please fix {{ $errorCount }} {{ $errorCount === 1 ? 'problem' : 'problems' }} below — nothing has been saved yet.
        </strong>
    </p>
    <ul class="mb-0 pl-3">
        @foreach ($errors->getMessages() as $field => $messages)
            @foreach ($messages as $message)
            <li>
                <a href="javascript:void(0)" class="js-error-jump text-danger font-weight-bold"
                   data-field="{{ $field }}">{{ $message }}</a>
            </li>
            @endforeach
        @endforeach
    </ul>
    <small class="d-block mt-2 text-danger">
        <i class="fas fa-paperclip mr-1"></i>
        Your typed details were kept, but any photos or documents you attached must be chosen again —
        browsers cannot restore file selections.
    </small>
</div>
@endif
