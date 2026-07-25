{{-- Schedule form rendered inside the slide-in drawer (AJAX-injected).
     Field markup is reused from _form; its @push('js') is inert here — the
     drawer script re-binds the cascading dropdowns + toggles after injection. --}}
<form id="lcdCreateForm"
      action="{{ route('school.study-center.live-classes.store') }}"
      method="POST"
      data-sections-url="{{ route('school.get-sections', ['class_id' => '__CID__']) }}"
      data-subjects-url="{{ route('school.get-subjects-by-class', ['school_class' => '__CID__']) }}">
    @csrf
    @include('school.study-center.live-classes._form')
    <div class="lcd-form-note">
        <i class="fas fa-info-circle mr-1"></i>
        Jitsi &amp; Zoom links are generated automatically. Choose <strong>External Link</strong> to paste a Zoom/Meet/Teams URL.
    </div>
    <div class="lcd-actions">
        <button type="button" class="btn btn-link text-muted" data-lcd-close>Cancel</button>
        <button type="submit" class="lcd-btn"><i class="fas fa-calendar-plus mr-1"></i> Schedule Class</button>
    </div>
</form>
