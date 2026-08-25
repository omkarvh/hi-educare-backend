{{--
    Enrolment-status badge for the exam screens.

    Renders a small "Promoted" / "Passed Out" tag next to a student's name when
    their enrolment in the session being viewed is no longer active — so a pupil
    who has been rolled up out of this class is never mistaken for a current one.
    Active students render nothing.

    Usage: @include('school.exams.partials.enrollment_badge', ['student' => $student])
--}}
@php($__enrLabel = $student->enrollmentStatusLabel())
@if($__enrLabel)
    <span class="badge badge-{{ $student->enrollmentStatusBadgeColor() }} ml-1"
          title="This student has been {{ strtolower($__enrLabel) }} out of this class in the session being viewed. Their marks for this session can still be entered and printed.">
        {{ $__enrLabel }}
    </span>
@endif
