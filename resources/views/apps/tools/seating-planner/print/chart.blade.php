<!DOCTYPE html>
<html><head><meta charset="utf-8">@include('apps.tools.seating-planner.print.partials.styles')</head>
<body>
@php $docTitle = 'Hall Seating Chart'; @endphp

@foreach($halls as $i => $h)
    @php $hall = $h['hall']; @endphp
    <div class="@if(!$loop->last)page-break @endif">
        @include('apps.tools.seating-planner.print.partials.header')
        <div class="hall-title">Hall: {{ $hall->name }} @if($hall->code)({{ $hall->code }})@endif — {{ $hall->rows }}×{{ $hall->columns }}</div>
        <div class="front">FRONT / BOARD</div>
        <table>
            <thead>
                <tr>
                    <th style="width:26px;"></th>
                    @for($c = 1; $c <= $hall->columns; $c++)<th class="text-center">C{{ $c }}</th>@endfor
                </tr>
            </thead>
            <tbody>
                @foreach($h['grid'] as $gr)
                    <tr>
                        <th class="text-center">R{{ $gr['row'] }}</th>
                        @foreach($gr['cells'] as $cell)
                            <td style="padding:1px;">
                                @foreach($cell['positions'] as $p)
                                    @php $a = $p['alloc']; @endphp
                                    @if($a)
                                        <div class="seat-box">
                                            <span class="roll">{{ $a->roll_no_snapshot ?: '—' }}</span>
                                            <span class="muted">{{ optional($a->schoolClass)->name }}</span><br>
                                            {{ \Illuminate\Support\Str::limit($a->student_name_snapshot, 16) }}
                                        </div>
                                    @else
                                        <div class="seat-box empty">{{ $p['label'] }}</div>
                                    @endif
                                @endforeach
                            </td>
                        @endforeach
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
@endforeach
</body></html>
