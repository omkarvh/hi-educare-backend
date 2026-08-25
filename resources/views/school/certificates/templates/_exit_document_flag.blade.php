{{--
    Marks a template as a Transfer / Leaving Certificate.

    This is the ONLY thing that lets the archive tell a TC apart from a bonafide:
    `certificates.type` records who a template is for (student / staff), never
    what it is. Ticking this puts every generation of the template into the
    TC & Exit module's "Pending Exit" queue, so a printed certificate cannot
    quietly go unrecorded.

    Off by default. Nothing about how the template prints changes either way.

    @see docs/student-exit-tc-plan.md §3
--}}
@php
    // Starting from a gallery design whose name says "Transfer Certificate"? Tick
    // it for them — it is still a checkbox they can clear before saving.
    $exitDocGuess = isset($selectedTemplate) && $selectedTemplate !== 'scratch' && $selectedTemplate
        && preg_match('/transfer|leaving|migration/i', (string) $selectedTemplate->name);

    $isExitDoc = old('is_exit_document', $certificateTemplate->is_exit_document ?? $exitDocGuess);
@endphp

<div class="form-group">
    <div class="custom-control custom-checkbox">
        <input type="checkbox" class="custom-control-input" id="is_exit_document"
               name="is_exit_document" value="1" {{ $isExitDoc ? 'checked' : '' }}>
        <label class="custom-control-label" for="is_exit_document">
            <strong>This is a Transfer / Leaving Certificate</strong>
        </label>
    </div>
    <small class="form-text text-muted">
        Tick this and every student you print it for shows up under
        <strong>TC &amp; Exit &rarr; Pending Exit</strong> until their exit is recorded.
        It does not change how the certificate looks or prints.
    </small>
</div>
