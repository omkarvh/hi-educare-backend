<!DOCTYPE html>
<html><head><meta charset="utf-8">@include('apps.tools.seating-planner.print.partials.styles')</head>
<body>
@php $docTitle = 'Consolidated Seating Index'; @endphp
@include('apps.tools.seating-planner.print.partials.header')

<table>
    <thead>
        <tr>
            <th style="width:36px;" class="text-center">#</th>
            <th style="width:60px;">Roll</th>
            <th>Student</th>
            <th style="width:90px;">Class</th>
            <th style="width:70px;">Section</th>
            <th>Hall</th>
            <th style="width:70px;">Seat</th>
        </tr>
    </thead>
    <tbody>
        @forelse($rows as $a)
            <tr>
                <td class="text-center">{{ $loop->iteration }}</td>
                <td>{{ $a->roll_no_snapshot ?: '—' }}</td>
                <td>{{ $a->student_name_snapshot }}</td>
                <td>{{ optional($a->schoolClass)->name ?? '—' }}</td>
                <td>{{ optional($a->section)->name ?? '—' }}</td>
                <td>{{ optional($a->hall)->name ?? '—' }}</td>
                <td>{{ $a->seat_label }}</td>
            </tr>
        @empty
            <tr><td colspan="7" class="text-center muted">No seating generated.</td></tr>
        @endforelse
    </tbody>
</table>
</body></html>
