<!DOCTYPE html>
<html><head><meta charset="utf-8">@include('apps.tools.seating-planner.print.partials.styles')</head>
<body>
@php $docTitle = 'Invigilator Attendance Sheet'; @endphp

@foreach($halls as $h)
    @php $hall = $h['hall']; $present = $h['rows']->count(); @endphp
    <div class="@if(!$loop->last)page-break @endif">
        @include('apps.tools.seating-planner.print.partials.header')
        <div class="hall-title">Hall: {{ $hall->name }} @if($hall->code)({{ $hall->code }})@endif</div>
        @php
            $invs = $h['invigilators'] ?? collect();
            $names = $invs->sortByDesc(fn($i) => $i->role === 'chief')
                ->map(fn($i) => (optional(optional($i->staff)->user)->name ?? 'Staff #'.$i->staff_id).' ('.ucfirst($i->role).')')
                ->implode(', ');
        @endphp
        <table style="margin-bottom:8px;">
            <tr>
                <td style="border:none;">Invigilator(s): {{ $names ?: '____________________________' }}</td>
                <td style="border:none;">Total: {{ $present }}</td>
                <td style="border:none;">Present: ________</td>
                <td style="border:none;">Absent: ________</td>
            </tr>
        </table>
        <table>
            <thead>
                <tr>
                    <th style="width:30px;" class="text-center">#</th>
                    <th style="width:60px;">Seat</th>
                    <th style="width:50px;">Roll</th>
                    <th>Student</th>
                    <th style="width:80px;">Class</th>
                    <th style="width:40px;" class="text-center">Present</th>
                    <th style="width:120px;">Signature</th>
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
                        <td class="text-center">☐</td>
                        <td>&nbsp;</td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="text-center muted">No students assigned to this hall.</td></tr>
                @endforelse
            </tbody>
        </table>
        <p style="margin-top:14px;">Chief Invigilator signature: ______________________________</p>
    </div>
@endforeach
</body></html>
