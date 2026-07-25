@extends('adminlte::page')
@section('title', 'Edit Event/Holiday')

@section('content_header')
<div class="tpl-page-head">
    <h3 class="mb-0">Edit Event/Holiday</h3>
    <small class="text-muted">{{ $event->title }}</small>
</div>
@stop

@section('content')
@include('school.partials._alerts')

<div class="row">
    <div class="col-lg-8 mb-3">
        <div class="tpl-card no-hover tpl-form">
            <div class="tpl-card-head">
                <h5 class="tpl-card-title"><i class="fas fa-calendar-alt"></i> Event Details</h5>
                <span class="tpl-chip {{ $event->type === 'holiday' ? 'is-red' : 'is-blue' }}">
                    {{ ucfirst($event->type) }}
                </span>
            </div>
            <form action="{{ route('school.events.update', $event) }}" method="POST">
                @csrf
                @method('PUT')
                @include('school.events._form', ['event' => $event])
            </form>
        </div>
    </div>
    <div class="col-lg-4 mb-3">
        <div class="tpl-card no-hover">
            <div class="tpl-card-body">
                <div class="tpl-aside-title"><div class="tpl-ico is-amber"><i class="fas fa-exclamation-triangle"></i></div> Before you change dates</div>
                <ul class="tpl-tips">
                    <li>Parents and staff already see this entry on their calendar &mdash; moving the dates moves it for everyone.</li>
                    <li>Switching a holiday to an event, or changing <strong>Applies To</strong>, changes who is treated as off duty on those days.</li>
                    <li>Social posts are only made when an entry is first created, so editing will not re-post it.</li>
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
