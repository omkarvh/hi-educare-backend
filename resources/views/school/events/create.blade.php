@extends('adminlte::page')
@section('title', 'Add Event/Holiday')

@section('content_header')
<div class="tpl-page-head">
    <h3 class="mb-0">Add New Event or Holiday</h3>
    <small class="text-muted">Adds an entry to the school calendar in the parent and staff apps</small>
</div>
@stop

@section('content')
@include('school.partials._alerts')

<div class="row">
    <div class="col-lg-8 mb-3">
        <div class="tpl-card no-hover tpl-form">
            <div class="tpl-card-head">
                <h5 class="tpl-card-title"><i class="fas fa-calendar-plus"></i> Event Details</h5>
            </div>
            <form action="{{ route('school.events.store') }}" method="POST">
                @csrf
                @include('school.events._form')
            </form>
        </div>
    </div>
    <div class="col-lg-4 mb-3">
        <div class="tpl-card no-hover">
            <div class="tpl-card-body">
                <div class="tpl-aside-title"><div class="tpl-ico is-violet"><i class="fas fa-lightbulb"></i></div> Events vs holidays</div>
                <ul class="tpl-tips">
                    <li><strong>Event</strong> &mdash; anything on the calendar: sports day, PTM, a trip. Attendance carries on as normal.</li>
                    <li><strong>Holiday</strong> &mdash; a non-working day. <strong>Applies To</strong> decides whether students, staff, or both get the day off.</li>
                    <li><strong>Single day</strong> &mdash; set the same start and end date.</li>
                    <li><strong>Audience</strong> &mdash; pick a @term('class', lower: true) when only that @term('class', lower: true) is affected; everyone else keeps a clear calendar.</li>
                </ul>
            </div>
        </div>
    </div>
</div>
@stop

@section('js')
<script>
$(document).ready(function() {
    // Class picker only applies to the "specific class" audience.
    $('#audience_type').change(function() {
        if ($(this).val() === 'class') {
            $('#class_selector_div').show();
            $('#class_id').prop('required', true);
        } else {
            $('#class_selector_div').hide();
            $('#class_id').prop('required', false);
        }
    }).trigger('change');

    // "Applies To" is only meaningful for holidays. The hint spells out the
    // payroll consequence, which is otherwise invisible to the admin.
    $('#event_type').change(function() {
        var isHoliday = $(this).val() === 'holiday';
        $('#applies_to_div').toggle(isHoliday);
        $('#event_type_hint').html(isHoliday
            ? '<i class="fas fa-umbrella-beach mr-1"></i>Staff are <strong>off and still paid</strong> for these days.'
            : '<i class="fas fa-briefcase mr-1"></i>A normal <strong>working day</strong> for staff — no payroll effect.');
    }).trigger('change');
});
</script>
@stop
