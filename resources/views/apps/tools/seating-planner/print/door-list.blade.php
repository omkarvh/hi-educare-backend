<!DOCTYPE html>
<html><head><meta charset="utf-8">@include('apps.tools.seating-planner.print.partials.styles')</head>
<body>
@php $docTitle = 'Door / Notice List'; @endphp

@foreach($halls as $h)
    @php $hall = $h['hall']; @endphp
    <div class="@if(!$loop->last)page-break @endif">
        @include('apps.tools.seating-planner.print.partials.header')
        <div class="hall-title">Hall: {{ $hall->name }} @if($hall->code)({{ $hall->code }})@endif — {{ $h['rows']->count() }} students</div>
        <table>
            <thead>
                <tr>
                    <th style="width:36px;" class="text-center">#</th>
                    <th style="width:70px;">Seat</th>
                    <th style="width:60px;">Roll</th>
                    <th>Student</th>
                    <th style="width:90px;">Class</th>
                    <th style="width:70px;">Section</th>
                </tr>
            </thead>
            <tbody>
                @forelse($h['rows'] as $a)
                    <tr>
                        <td class="text-center">{{ $loop->iteration }}</td>
                        <td>{{ $a->seat_label }}</td>
                        <td>{{ $a->roll_no_snapshot ?: '—' }}</td>
                        <td>{{ $a->student_name_snapshot }}</td>
                        <td>{{ optional($a->schoolClass)->name ?? '—' }}</td>
                        <td>{{ optional($a->section)->name ?? '—' }}</td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="text-center muted">No students assigned to this hall.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
@endforeach
</body></html>
