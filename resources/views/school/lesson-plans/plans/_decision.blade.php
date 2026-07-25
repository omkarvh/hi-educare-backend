{{-- Reviewer decision form. Expects: $plan, $mode ('review'|'approval') --}}
@php
    $isReview      = $mode === 'review';
    $negAction     = $isReview ? 'return' : 'reject';
    $negLabel      = $isReview ? 'Return to teacher' : 'Reject';
    $approveLabel  = $isReview ? 'Approve & forward to principal' : 'Approve plan';
    $updateRoute   = $isReview ? 'school.lesson-plans.review.update' : 'school.lesson-plans.approvals.update';
    $sections = ['objectives'=>'Objectives','methods'=>'Methods','aids'=>'Aids','homework'=>'Homework','general'=>'General'];
@endphp

<div class="card shadow-sm border-primary">
    <div class="card-header bg-white"><strong><i class="fas fa-gavel mr-1"></i> Your decision</strong></div>
    <div class="card-body">
        <form action="{{ route($updateRoute, $plan) }}" method="POST" id="lp-decision-form">
            @csrf
            @method('PUT')

            <div class="form-group">
                <label class="small text-muted mb-1">Overall comment <span class="text-muted">(required to {{ $negAction }})</span></label>
                <textarea name="comment" id="lp-decision-comment" class="form-control" rows="2" placeholder="Visible to the teacher.">{{ old('comment') }}</textarea>
            </div>

            <details class="mb-3">
                <summary class="text-primary" style="cursor:pointer;">Add comments on specific sections</summary>
                <div class="mt-2">
                    @foreach($sections as $key => $label)
                        <div class="form-group mb-2">
                            <label class="small text-muted mb-1">{{ $label }}</label>
                            <input type="text" name="comments[{{ $key }}]" class="form-control form-control-sm" value="{{ old('comments.'.$key) }}" placeholder="Comment on {{ strtolower($label) }} (optional)">
                        </div>
                    @endforeach
                </div>
            </details>

            <div class="d-flex" style="gap:8px;">
                <button type="submit" name="action" value="approve" class="btn btn-success flex-fill" formnovalidate>
                    <i class="fas fa-check mr-1"></i> {{ $approveLabel }}
                </button>
                <button type="submit" name="action" value="{{ $negAction }}" class="btn btn-outline-danger flex-fill" id="lp-decision-neg">
                    <i class="fas fa-undo mr-1"></i> {{ $negLabel }}
                </button>
            </div>
        </form>
    </div>
</div>

@push('js')
<script>
$(function () {
    $('#lp-decision-neg').on('click', function (e) {
        if (!$('#lp-decision-comment').val().trim()) {
            e.preventDefault();
            $('#lp-decision-comment').addClass('is-invalid').focus();
            alert('Please add an overall comment so the teacher knows what to revise.');
        }
    });
});
</script>
@endpush
