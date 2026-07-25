@extends('adminlte::page')
@section('title', 'Seating — ' . $plan->name)

@section('content_header')
<div class="row mb-2">
    <div class="col-sm-6"><h1 class="m-0"><i class="fas fa-th mr-2"></i>{{ $plan->name }}</h1></div>
    <div class="col-sm-6">
        <ol class="breadcrumb float-sm-right">
            <li class="breadcrumb-item"><a href="{{ route('school.apps.seating.plans.index') }}">Plans</a></li>
            <li class="breadcrumb-item"><a href="{{ route('school.apps.seating.plans.show', $plan) }}">{{ $plan->name }}</a></li>
            <li class="breadcrumb-item active">Seating</li>
        </ol>
    </div>
</div>
@stop

@push('css')
<style>
    .seat-cell { padding: 2px; }
    .seat {
        border: 1px solid #adb5bd; border-radius: 4px; padding: 4px 5px; min-height: 42px;
        font-size: 11px; line-height: 1.15; cursor: pointer; position: relative; user-select: none;
    }
    .seat.empty { border-style: dashed; background: #f8f9fa; color: #adb5bd; text-align: center; cursor: pointer; }
    .seat.selected { outline: 3px solid #0d6efd; outline-offset: 1px; }
    .seat .roll { font-weight: 700; }
    .seat .lock { position: absolute; top: 1px; right: 3px; font-size: 10px; color: #6c757d; }
    .seat.locked { box-shadow: inset 0 0 0 2px #6c757d; }
    .seat-table td, .seat-table th { text-align: center; vertical-align: middle; padding: 1px; }
    .seat-table th { font-size: 10px; color: #6c757d; font-weight: 600; }
    .legend-chip { display: inline-block; padding: 2px 8px; border-radius: 3px; font-size: 11px; margin: 0 4px 4px 0; border: 1px solid rgba(0,0,0,.1); }
    .front-label { background: #343a40; color: #fff; font-size: 10px; letter-spacing: 2px; padding: 2px; border-radius: 3px; }
</style>
@endpush

@section('content')

<input type="hidden" id="csrf" value="{{ csrf_token() }}">

<div class="mb-3">
    <a href="{{ route('school.apps.seating.plans.show', $plan) }}" class="btn btn-outline-secondary btn-sm"><i class="fas fa-arrow-left mr-1"></i> Plan</a>
    @unless($plan->isFinalized())
    <form action="{{ route('school.apps.seating.plans.generate', $plan) }}" method="POST" class="d-inline" onsubmit="return confirm('Regenerate? This discards manual edits.');">
        @csrf
        <button class="btn btn-outline-warning btn-sm"><i class="fas fa-redo mr-1"></i> Regenerate</button>
    </form>
    @endunless
    <a href="{{ route('school.apps.seating.plans.outputs', $plan) }}" class="btn btn-outline-primary btn-sm float-right"><i class="fas fa-print mr-1"></i> Print Outputs</a>
</div>

@if(session('success'))<div class="alert alert-success">{{ session('success') }}</div>@endif
@if(session('error'))<div class="alert alert-danger">{{ session('error') }}</div>@endif

@if($plan->isFinalized())
<div class="callout callout-success py-2">
    <i class="fas fa-lock mr-1"></i> This plan is <strong>finalized</strong> — seating is read-only. <a href="{{ route('school.apps.seating.plans.show', $plan) }}">Unlock it</a> to make changes.
</div>
@else
<div class="callout callout-info py-2">
    <i class="fas fa-info-circle mr-1"></i>
    Click a student, then click another seat to <strong>move</strong> (empty) or <strong>swap</strong> (occupied). Click the
    <i class="fas fa-lock"></i> to pin a seat so a regenerate won't move it.
    <span id="selInfo" class="ml-2 text-muted"></span>
</div>
@endif

{{-- Class legend --}}
<div class="mb-3">
    @foreach($classes as $cid => $class)
        <span class="legend-chip" style="background: {{ $palette[$colorMap[$cid] ?? 0] }}">{{ $class->name }}</span>
    @endforeach
</div>

@foreach($halls as $h)
    @php $hall = $h['hall']; @endphp
    <div class="card">
        <div class="card-header py-2">
            <h3 class="card-title"><i class="fas fa-door-open mr-1"></i> {{ $hall->name }}</h3>
            <span class="float-right badge badge-info">{{ $h['count'] }} / {{ $hall->capacity }} seated</span>
        </div>
        <div class="card-body">
            <div class="text-center mb-2"><span class="front-label">FRONT / BOARD</span></div>
            <div class="table-responsive">
                <table class="seat-table mx-auto">
                    <thead>
                        <tr>
                            <th></th>
                            @for($c = 1; $c <= $hall->columns; $c++)<th>C{{ $c }}</th>@endfor
                        </tr>
                    </thead>
                    <tbody>
                    @foreach($h['grid'] as $gr)
                        <tr>
                            <th>R{{ $gr['row'] }}</th>
                            @foreach($gr['cells'] as $cell)
                                <td class="seat-cell">
                                    @foreach($cell['positions'] as $p)
                                        @php $a = $p['alloc']; $cid = $a->class_id_snapshot ?? null; @endphp
                                        @if($a)
                                            <div class="seat {{ $a->is_locked ? 'locked' : '' }}"
                                                 style="background: {{ $palette[$colorMap[$cid] ?? 0] ?? '#fff' }}"
                                                 data-alloc-id="{{ $a->id }}" data-locked="{{ $a->is_locked ? 1 : 0 }}"
                                                 data-hall="{{ $hall->id }}" data-label="{{ $p['label'] }}"
                                                 data-row="{{ $p['row'] }}" data-col="{{ $p['col'] }}" data-pos="{{ $p['pos'] }}"
                                                 data-seatno="{{ $a->seat_no }}">
                                                <i class="fas {{ $a->is_locked ? 'fa-lock' : 'fa-lock-open' }} lock" data-lock="{{ $a->id }}"></i>
                                                <span class="roll">{{ $a->roll_no_snapshot ?: '—' }}</span><br>
                                                <span>{{ \Illuminate\Support\Str::limit($a->student_name_snapshot, 14) }}</span>
                                            </div>
                                        @else
                                            <div class="seat empty"
                                                 data-hall="{{ $hall->id }}" data-label="{{ $p['label'] }}"
                                                 data-row="{{ $p['row'] }}" data-col="{{ $p['col'] }}" data-pos="{{ $p['pos'] }}"
                                                 data-seatno="0">{{ $p['label'] }}</div>
                                        @endif
                                    @endforeach
                                </td>
                            @endforeach
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>
@endforeach

@stop

@section('js')
@unless($plan->isFinalized())
<script>
(function () {
    var token    = document.getElementById('csrf').value;
    var reseatUrl = "{{ route('school.apps.seating.plans.reseat', $plan) }}";
    var lockUrl   = "{{ route('school.apps.seating.plans.lock', $plan) }}";
    var selInfo  = document.getElementById('selInfo');
    var selected = null;

    function clearSel() {
        if (selected) selected.classList.remove('selected');
        selected = null;
        selInfo.textContent = '';
    }

    function post(url, body) {
        return fetch(url, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': token, 'X-Requested-With': 'XMLHttpRequest' },
            body: JSON.stringify(body)
        }).then(function (r) { return r.json().then(function (j) { return { ok: r.ok, body: j }; }); });
    }

    // Lock toggles (don't trigger seat selection).
    document.querySelectorAll('[data-lock]').forEach(function (icon) {
        icon.addEventListener('click', function (e) {
            e.stopPropagation();
            post(lockUrl, { allocation_id: parseInt(icon.dataset.lock) }).then(function (res) {
                if (!res.ok) { alert(res.body.error || 'Failed'); return; }
                var seat = icon.closest('.seat');
                seat.dataset.locked = res.body.is_locked ? 1 : 0;
                seat.classList.toggle('locked', res.body.is_locked);
                icon.classList.toggle('fa-lock', res.body.is_locked);
                icon.classList.toggle('fa-lock-open', !res.body.is_locked);
            });
        });
    });

    document.querySelectorAll('.seat').forEach(function (seat) {
        seat.addEventListener('click', function () {
            var allocId = seat.dataset.allocId;

            // First click: must pick an occupied seat.
            if (!selected) {
                if (!allocId) return;
                selected = seat;
                seat.classList.add('selected');
                selInfo.textContent = 'Selected ' + (seat.querySelector('.roll') ? seat.querySelector('.roll').textContent : '');
                return;
            }

            // Clicking the same seat deselects.
            if (seat === selected) { clearSel(); return; }

            // Second click: move/swap source -> this seat.
            post(reseatUrl, {
                allocation_id: parseInt(selected.dataset.allocId),
                hall_id: parseInt(seat.dataset.hall),
                seat_label: seat.dataset.label,
                row_no: parseInt(seat.dataset.row),
                column_no: parseInt(seat.dataset.col),
                position_no: parseInt(seat.dataset.pos),
                seat_no: parseInt(seat.dataset.seatno) || 1
            }).then(function (res) {
                if (!res.ok) { alert(res.body.error || 'Move failed'); clearSel(); return; }
                window.location.reload();
            });
        });
    });
})();
</script>
@endunless
@stop
