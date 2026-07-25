@extends('adminlte::page')

@section('title', 'Online Exams')

@section('content_header')
<div class="d-flex flex-wrap justify-content-between align-items-center tpl-page-head">
    <h1 class="m-0">Online Exams</h1>
</div>
@stop

@section('content')
<table class="table" id="exams-table" style="width:100%">
    <thead>
        <tr>
            <th class="tpl-td-num">#</th>
            <th>Exam Title</th>
            <th>@term('subject')</th>
            <th>Start Window</th>
            <th>Duration</th>
            <th>Status</th>
            <th>Actions</th>
        </tr>
    </thead>
    <tbody>
        @foreach($exams as $exam)
            @php
                $attempt = $attempts[$exam->id] ?? null;
                $isCompleted = $attempt && $attempt->status == 'completed';
                $isActive = $exam->status == 'active';

                $status = $isCompleted ? 'Taken' : ($isActive ? 'Not Taken' : $exam->status);
                $chipClass = [
                    'Taken' => 'is-green',
                    'Not Taken' => 'is-red',
                    'active' => 'is-indigo',
                    'upcoming' => 'is-amber',
                ][$status] ?? 'is-muted';

                // Soft row tint: green once taken, red while still pending.
                $rowClass = $isCompleted ? 'oe-row-taken' : ($isActive ? 'oe-row-pending' : '');
            @endphp
            <tr class="{{ $rowClass }}">
                <td class="tpl-td-num">{{ $loop->iteration }}</td>
                <td class="oe-title">{{ $exam->title }}</td>
                <td><span class="tpl-chip is-muted">{{ $exam->subject->name }}</span></td>
                <td class="oe-when">
                    <span class="oe-when-date"><i class="far fa-calendar-alt"></i> {{ $exam->start_time->format('d M, Y') }}</span>
                    <span class="oe-when-time"><i class="far fa-clock"></i> {{ $exam->start_time->format('h:i A') }}</span>
                </td>
                <td class="text-nowrap"><strong>{{ $exam->duration_minutes }}</strong> Mins</td>
                <td><span class="tpl-chip {{ $chipClass }}">{{ ucfirst($status) }}</span></td>
                <td>
                    @if($isCompleted)
                        <a href="{{ route('parent.online-exam.result', $attempt) }}" class="btn tpl-btn-ghost"><i class="fas fa-poll-h mr-1"></i> View Result</a>
                    @elseif($isActive)
                        <a href="{{ route('parent.online-exam.show', $exam) }}" class="btn tpl-btn-primary"><i class="fas fa-play mr-1"></i> Take Exam</a>
                    @else
                        <span class="text-muted">—</span>
                    @endif
                </td>
            </tr>
        @endforeach
    </tbody>
</table>
@stop

@push('css')
<style>
    /* Soft row tint. Set on the ROW (cells have no background of their own),
       so the .tpl-table hover — which is more specific — still shows through. */
    tr.oe-row-taken { background-color: var(--tpl-green-soft); }
    tr.oe-row-pending { background-color: var(--tpl-red-soft); }

    .oe-title { font-weight: 600; color: var(--tpl-text); }
    .oe-when { white-space: nowrap; color: var(--tpl-text-2); }
    .oe-when i { color: var(--tpl-text-muted); margin-right: 4px; }
    .oe-when-date { display: block; }
    .oe-when-time { display: block; font-size: 12px; color: var(--tpl-text-3); }
</style>
@endpush

@push('js')
<script>
    $(function () {
        tplDataTable('#exams-table', {
            order: [],
            columnDefs: [
                { targets: 0, className: 'tpl-td-num', orderable: false, searchable: false }
            ],
            language: {
                searchPlaceholder: 'Search exams…',
                emptyTable: '<div class="tpl-empty">' +
                    '<div class="tpl-empty-ico"><i class="fas fa-laptop-code"></i></div>' +
                    '<div class="tpl-empty-title">No exams scheduled</div>' +
                    '<div class="tpl-empty-sub">Online exams will appear here once your school schedules them.</div>' +
                    '</div>'
            },
            tplTitle: '<i class="fas fa-laptop-code"></i> Upcoming &amp; Recent Exams',
            tplView: { key: 'parent-online-exams' }
        });
    });
</script>
@endpush
