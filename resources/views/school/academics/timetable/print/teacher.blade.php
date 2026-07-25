<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Teacher Timetable - {{ $title }}</title>
    @include('school.academics.timetable.print._styles')
</head>
<body>
    <div class="no-print"><button onclick="window.print()">🖨 Print</button></div>
    <div class="tt-head">
        <h1>Teacher Timetable</h1>
        <div class="sub">{{ $title }}</div>
    </div>

    <table class="tt">
        <thead>
            <tr>
                <th style="width:90px;">Period</th>
                @foreach($days as $day)<th>{{ $day }}</th>@endforeach
            </tr>
        </thead>
        <tbody>
            @foreach($timeSlots as $slot)
            <tr>
                <td class="time">{{ $slot->name }}<br><span class="meta">{{ \Carbon\Carbon::parse($slot->start_time)->format('h:i A') }} - {{ \Carbon\Carbon::parse($slot->end_time)->format('h:i A') }}</span></td>
                @foreach($days as $day)
                @php $cell = $grid->get($day . '-' . $slot->id); @endphp
                <td>
                    @if($cell)
                        @foreach($cell as $e)
                        <div style="margin-bottom:3px;">
                            <span class="subj">{{ optional($e->subject)->name }}</span>
                            <span class="meta">{{ optional(optional($e->section)->schoolClass)->name }} ({{ optional($e->section)->name }})@if($e->room_number) · {{ $e->room_number }}@endif</span>
                        </div>
                        @endforeach
                    @else
                        <span class="tt-empty">—</span>
                    @endif
                </td>
                @endforeach
            </tr>
            @endforeach
        </tbody>
    </table>
</body>
</html>
