<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Master Timetable</title>
    @include('school.academics.timetable.print._styles')
</head>
<body>
    <div class="no-print"><button onclick="window.print()">🖨 Print</button></div>
    <div class="tt-head">
        <h1>Master Timetable</h1>
        <div class="sub">All sections</div>
    </div>

    @forelse($sections as $section)
    @php $sectionGrid = $entries->get($section->id) ?? collect(); @endphp
    <div class="tt-section-title">{{ optional($section->schoolClass)->name }} — @term('section') {{ $section->name }}</div>
    <table class="tt">
        <thead>
            <tr>
                <th style="width:80px;">Period</th>
                @foreach($days as $day)<th>{{ $day }}</th>@endforeach
            </tr>
        </thead>
        <tbody>
            @foreach($timeSlots as $slot)
            <tr>
                <td class="time">{{ $slot->name }}</td>
                @foreach($days as $day)
                @php $cell = $sectionGrid->get($day . '-' . $slot->id); @endphp
                <td>
                    @if($cell)
                        @foreach($cell as $e)
                        <div><span class="subj">{{ optional($e->subject)->name }}</span><span class="meta">{{ optional(optional($e->teacher)->user)->name }}</span></div>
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
    @empty
    <p>No sections found.</p>
    @endforelse
</body>
</html>
