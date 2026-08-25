{{--
    Admission-prefix guidance, shared by the full Settings page and the Settings
    Command Center drawer (both render the same #admission_prefix input).

    Deliberately a prompt, not a backfill: schools already running without a
    prefix keep every number they have issued. This just tells them what to set
    if it is not set yet, and offers their own school code as the value.

    Requires: $school
    @see backend-web/docs/admission-form-live-validation-plan.md §3 item 12b
--}}
@php
    $admissionPrefix = trim((string) (old('admission_prefix', ($school->admission_no_config['prefix'] ?? ''))));
    $suggestedCode = strtoupper(trim((string) ($school->school_code ?? $school->short_name ?? '')));
@endphp

<div class="alert alert-warning border py-2 px-3 mb-3 {{ $admissionPrefix !== '' ? 'd-none' : '' }}"
     id="admission-prefix-notice">
    <i class="fas fa-exclamation-triangle mr-1"></i>
    <strong>No admission prefix set.</strong>
    Admission numbers without a prefix can clash with another school's, and because the number also
    generates the student's login, a clash blocks the admission.
    @if($suggestedCode !== '')
        <button type="button" class="btn btn-sm btn-warning ml-2" id="use-school-code-prefix"
                data-code="{{ $suggestedCode }}">
            <i class="fas fa-magic mr-1"></i>Use my school code — {{ $suggestedCode }}
        </button>
    @else
        Set a short prefix of your own below (your school code works well).
    @endif
</div>

@once
<script>
    // Vanilla + DOMContentLoaded: this partial renders inside the page body,
    // where jQuery may not have loaded yet.
    document.addEventListener('DOMContentLoaded', function() {
        var notice = document.getElementById('admission-prefix-notice');
        var input = document.getElementById('admission_prefix');
        if (!notice || !input) return;

        var button = document.getElementById('use-school-code-prefix');

        function syncNotice() {
            notice.classList.toggle('d-none', input.value.trim() !== '');
        }

        if (button) {
            button.addEventListener('click', function() {
                input.value = button.getAttribute('data-code');
                // Let the existing Live Preview binding recompute.
                input.dispatchEvent(new Event('input', { bubbles: true }));
                input.dispatchEvent(new Event('change', { bubbles: true }));
                input.focus();
                syncNotice();
            });
        }

        input.addEventListener('input', syncNotice);
    });
</script>
@endonce
