<!DOCTYPE html>
<html><head><meta charset="utf-8">
@include('apps.tools.seating-planner.print.partials.styles')
<style>
    .slip-table { border-collapse: separate; border-spacing: 6px; }
    .slip-table td { border: 1px dashed #555; padding: 0; vertical-align: top; }
    .slip { padding: 8px 10px; }
    .slip .sname { font-size: 12px; font-weight: bold; }
    .slip .row2 { margin-top: 3px; font-size: 10px; color: #444; }
    .slip .seat { margin-top: 6px; border-top: 1px solid #ccc; padding-top: 5px; }
    .slip .seat .big { font-size: 18px; font-weight: bold; }
    .slip .head { font-size: 9px; color: #666; text-transform: uppercase; letter-spacing: 1px; border-bottom: 1px solid #ddd; padding-bottom: 3px; margin-bottom: 4px; }
</style>
</head>
<body>
@php
    $sitting = optional($plan->sitting_date)->format('d M Y');
    $colW = (int) floor(100 / $perRow);
@endphp

<table class="slip-table">
    @foreach($slips->chunk($perRow) as $chunk)
        <tr>
            @foreach($chunk as $a)
                <td style="width: {{ $colW }}%;">
                    <div class="slip">
                        <div class="head">{{ optional($school)->name ?? 'School' }} · {{ optional($plan->exam)->name }}@if($sitting) · {{ $sitting }}@endif</div>
                        <div class="sname">{{ $a->student_name_snapshot }}</div>
                        <div class="row2">
                            Roll: <strong>{{ $a->roll_no_snapshot ?: '—' }}</strong>
                            @if($a->admission_no_snapshot) · Adm: {{ $a->admission_no_snapshot }} @endif
                            · {{ optional($a->schoolClass)->name ?? '' }}{{ optional($a->section)->name ? ' / '.$a->section->name : '' }}
                        </div>
                        <div class="seat">
                            <span class="muted">Hall</span> <strong>{{ optional($a->hall)->name ?? '—' }}</strong>
                            &nbsp;·&nbsp;<span class="muted">Seat</span> <span class="big">{{ $a->seat_label }}</span>
                        </div>
                    </div>
                </td>
            @endforeach
            @for($i = $chunk->count(); $i < $perRow; $i++)<td style="width: {{ $colW }}%; border: none;"></td>@endfor
        </tr>
    @endforeach
</table>
</body></html>
