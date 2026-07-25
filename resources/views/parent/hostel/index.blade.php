@extends('adminlte::page')

@section('title', 'Hostel Details')

@section('content_header')
<div class="d-flex flex-wrap justify-content-between align-items-center tpl-page-head">
    <h1 class="m-0">Hostel Details</h1>
</div>
@stop

@section('css')
<style>
    /* ── Hostel allocation (ho-*) — built on tpl-card ── */
    .ho-head {
        display: flex;
        align-items: center;
        gap: 14px;
        padding: 16px;
        background: var(--tpl-bg-soft);
        border-bottom: 1px solid var(--tpl-border-strong);
    }
    .ho-hostel { font-size: 16px; font-weight: 700; color: var(--tpl-text); margin: 0 0 6px; }

    .ho-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
        gap: 14px 22px;
        padding: 16px;
    }
    .ho-item { min-width: 0; }
    .ho-item.is-wide { grid-column: 1 / -1; }
    .ho-k {
        display: block;
        font-size: 11px;
        font-weight: 600;
        letter-spacing: .4px;
        text-transform: uppercase;
        color: var(--tpl-text-muted);
        margin-bottom: 2px;
    }
    .ho-v { font-size: 13.5px; color: var(--tpl-text); overflow-wrap: anywhere; }
    .ho-v.is-empty { color: var(--tpl-text-muted); }
</style>
@stop

@section('content')
@if($allocation)
    <div class="tpl-card no-hover">
        <div class="tpl-card-head">
            <h5 class="tpl-card-title"><i class="fas fa-bed"></i> Room Allocation Information</h5>
        </div>

        <div class="ho-head">
            <span class="tpl-ico is-indigo"><i class="fas fa-building"></i></span>
            <div style="min-width:0">
                <p class="ho-hostel">{{ $allocation->room->hostel->name }}</p>
                <div class="tpl-card-chips">
                    <span class="tpl-chip is-indigo">Room {{ $allocation->room->room_number }}</span>
                    @if($allocation->room->roomType?->name)
                        <span class="tpl-chip is-muted">{{ $allocation->room->roomType->name }}</span>
                    @endif
                </div>
            </div>
        </div>

        {{-- Room number and type live in the header chips above, so they are
             deliberately not repeated here. --}}
        <div class="ho-grid">
            <div class="ho-item">
                <span class="ho-k">Allocated On</span>
                <div class="ho-v">{{ $allocation->allocated_at->format('d M, Y') }}</div>
            </div>
            <div class="ho-item is-wide">
                <span class="ho-k">Hostel Address</span>
                <div class="ho-v {{ $allocation->room->hostel->address ? '' : 'is-empty' }}">{{ $allocation->room->hostel->address ?? 'N/A' }}</div>
            </div>
        </div>
    </div>
@else
    <div class="tpl-card no-hover">
        <div class="tpl-empty">
            <div class="tpl-empty-ico"><i class="fas fa-bed"></i></div>
            <div class="tpl-empty-title">No hostel allocated</div>
            <div class="tpl-empty-sub">Your child is not currently allocated to a school hostel.</div>
        </div>
    </div>
@endif
@stop
