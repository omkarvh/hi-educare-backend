@extends('adminlte::page')

@section('title', 'Festival Greetings')

@section('content_header')
<div class="d-flex flex-wrap align-items-center justify-content-between">
    <div>
        <h3 class="mb-0">Festival Greetings</h3>
        <small class="text-muted">Upcoming festivals and your own special days</small>
    </div>
    <a href="{{ route('school.engagement.settings.edit') }}" class="btn tpl-btn-ghost">
        <i class="fas fa-sliders-h mr-1"></i> Auto-send Settings
    </a>
</div>
@stop

@section('content')
@include('school.partials._alerts')

@if(!$setting->festivals_enabled || !$setting->festival_certificate_id)
    <div class="tpl-banner is-warning mb-3">
        <i class="fas fa-exclamation-triangle"></i>
        Festival auto-send is off. Turn it on and pick a festival design in
        <a href="{{ route('school.engagement.settings.edit') }}">Auto-send Settings</a> to start greeting.
    </div>
@else
    <div class="tpl-banner is-success mb-3">
        <i class="fas fa-check-circle"></i> Festival auto-send is on. A card is pushed on each festival below.
    </div>
@endif

<div class="row">
    <div class="col-lg-8 mb-3">
        <div class="tpl-card">
            <div class="tpl-card-head"><h3 class="tpl-card-title"><i class="fas fa-calendar-alt"></i> Upcoming festivals</h3></div>
            <div class="tpl-card-body p-0">
                <table class="table tpl-table tpl-table-stack mb-0">
                    <thead>
                        <tr><th>Festival</th><th>Date</th><th>When</th><th>Region</th><th class="text-right">Card</th></tr>
                    </thead>
                    <tbody>
                        @forelse($upcoming as $row)
                            <tr>
                                <td class="tpl-cell-primary">
                                    {{ $row['entry']->name }}
                                    @if($row['own'])<span class="tpl-chip is-indigo ml-1">Yours</span>@endif
                                </td>
                                <td data-th="Date">{{ $row['next']->format('d M Y') }}</td>
                                <td data-th="When">
                                    @if($row['days'] === 0)<span class="tpl-chip is-amber">Today</span>
                                    @elseif($row['days'] === 1)Tomorrow
                                    @else in {{ $row['days'] }} days @endif
                                </td>
                                <td data-th="Region">{{ $row['entry']->region ?: 'All' }}</td>
                                <td class="tpl-cell-actions text-right">
                                    @if($festivalDesigns->count())
                                        @php
                                            $fPrimaryId = $defaultFestivalId && $festivalDesigns->firstWhere('id', $defaultFestivalId)
                                                ? $defaultFestivalId
                                                : $festivalDesigns->first()->id;
                                            $fQuery = ['festival_name' => $row['entry']->name, 'year' => $row['next']->format('Y')];
                                        @endphp
                                        <div class="btn-group">
                                            <a href="{{ route('school.engagement.designs.preview', ['design' => $fPrimaryId] + $fQuery) }}"
                                               class="btn btn-sm tpl-btn-ghost" title="Preview &amp; download this festival's card">
                                                <i class="fas fa-image mr-1"></i> Card
                                            </a>
                                            @if($festivalDesigns->count() > 1)
                                                <button type="button" class="btn btn-sm tpl-btn-ghost dropdown-toggle dropdown-toggle-split" data-toggle="dropdown" aria-expanded="false">
                                                    <span class="sr-only">Choose design</span>
                                                </button>
                                                <div class="dropdown-menu dropdown-menu-right">
                                                    <h6 class="dropdown-header">Preview with a design</h6>
                                                    @foreach($festivalDesigns as $d)
                                                        <a class="dropdown-item" href="{{ route('school.engagement.designs.preview', ['design' => $d->id] + $fQuery) }}">
                                                            {{ $d->name }}
                                                        </a>
                                                    @endforeach
                                                </div>
                                            @endif
                                        </div>
                                    @endif
                                    @if($row['own'])
                                        <form method="POST" action="{{ route('school.engagement.festivals.destroy', $row['entry']->id) }}" onsubmit="return confirm('Remove this festival?')" class="d-inline m-0 ml-1">
                                            @csrf @method('DELETE')
                                            <button class="tpl-icon-btn is-danger" title="Remove"><i class="fas fa-trash"></i></button>
                                        </form>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="5"><div class="tpl-empty"><div class="tpl-empty-sub">No upcoming festivals.</div></div></td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="col-lg-4 mb-3">
        <div class="tpl-card no-hover">
            <div class="tpl-card-head"><h3 class="tpl-card-title"><i class="fas fa-plus-circle"></i> Add your own day</h3></div>
            <form method="POST" action="{{ route('school.engagement.festivals.store') }}" class="tpl-form">
                @csrf
                <div class="tpl-card-body">
                    <div class="form-group">
                        <label for="fname">Name</label>
                        <input type="text" name="name" id="fname" class="form-control" placeholder="e.g. Founder's Day" required>
                    </div>
                    <div class="form-group mb-0">
                        <label for="fdate">Date</label>
                        <input type="date" name="date" id="fdate" class="form-control" required>
                    </div>
                </div>
                <div class="tpl-card-foot">
                    <button type="submit" class="btn tpl-btn-primary"><i class="fas fa-plus mr-1"></i> Add</button>
                </div>
            </form>
        </div>
        <div class="tpl-banner mt-3">
            <i class="fas fa-info-circle"></i> Festival dates are seeded and best-effort — please verify them for your region.
        </div>
    </div>
</div>
@stop
