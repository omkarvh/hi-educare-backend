@extends('adminlte::page')

@section('title', 'Drivers')

{{-- No content_header: x-list.shell renders the page title itself. --}}

@section('content')
@include('school.transport.partials.header', ['activeTab' => 'drivers'])
@include('school.partials._alerts')

{{-- Inlined, not @push('css'): @stack('css') sits in <head> and is captured
     before the body renders, so a push from here silently vanishes.
     Layout only — every colour comes from a tpl token or component class. --}}
<style>
    .drv-code { font-family: ui-monospace, SFMono-Regular, Menlo, monospace; font-size: 13px; letter-spacing: .5px; font-weight: 600; }
    .drv-sub { font-size: 12px; color: var(--tpl-text-3); }
</style>

@php
    $tabs = [
        ['value' => 'all',       'label' => 'All',       'count' => $counts['all']],
        ['value' => 'active',    'label' => 'Active',    'count' => $counts['active']],
        ['value' => 'suspended', 'label' => 'Suspended', 'count' => $counts['suspended']],
        ['value' => 'left',      'label' => 'Left',      'count' => $counts['left']],
    ];

    // Status → tpl chip modifier. Kept here so the table and the mobile cards
    // cannot drift apart.
    $chip = [
        \App\Models\TransportDriver::STATUS_ACTIVE    => 'is-green',
        \App\Models\TransportDriver::STATUS_SUSPENDED => 'is-amber',
        \App\Models\TransportDriver::STATUS_LEFT      => 'is-muted',
    ];
@endphp

<x-list.shell
    title="Drivers"
    :count="$drivers->total()"
    :add-url="route('school.transport.drivers.create')"
    add-label="Add driver"
    :tabs="$tabs"
    :active-tab="$status"
    tab-param="status"
    :search-value="$search"
    search-placeholder="Name, mobile number or Driver ID…"
    :paginator="$drivers">

    <x-slot:desktop>
        @if($drivers->isEmpty())
            <div class="tpl-card no-hover">
                <div class="tpl-card-body">
                    <div class="tpl-empty">
                        <div class="tpl-empty-ico"><i class="fas fa-id-card"></i></div>
                        <div class="tpl-empty-title">No drivers yet</div>
                        <div class="tpl-empty-sub">
                            Add a driver and show them the setup QR. They sign in with a Driver ID and
                            a PIN they choose — never the school's email address.
                        </div>
                        <a href="{{ route('school.transport.drivers.create') }}" class="btn tpl-btn-primary mt-3">
                            <i class="fas fa-plus mr-1"></i> Add driver
                        </a>
                    </div>
                </div>
            </div>
        @else
            <div class="tpl-card no-hover">
                <div class="tpl-card-head">
                    <h5 class="tpl-card-title"><i class="fas fa-id-card"></i> Drivers</h5>
                    <span class="drv-sub">{{ $drivers->total() }} total</span>
                </div>
                <div class="table-responsive">
                    <table class="table tpl-table">
                        <thead>
                            <tr>
                                <th class="tpl-td-num">#</th>
                                <th>Driver</th>
                                <th>Driver ID</th>
                                <th>Mobile number</th>
                                <th>Licence</th>
                                <th>Devices</th>
                                <th>Status</th>
                                <th class="text-right">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                        @foreach($drivers as $driver)
                            <tr>
                                <td class="tpl-td-num">{{ $loop->iteration + $drivers->firstItem() - 1 }}</td>
                                <td class="tpl-cell-primary">
                                    <a href="{{ route('school.transport.drivers.show', $driver) }}">{{ $driver->name }}</a>
                                    @if($driver->last_login_at)
                                        <div class="drv-sub">Last signed in {{ $driver->last_login_at->diffForHumans() }}</div>
                                    @endif
                                </td>
                                <td>
                                    <span class="drv-code">{{ $driver->login_code }}</span>
                                    @unless($driver->hasPin())
                                        <div class="mt-1"><span class="tpl-chip is-blue">Setup pending</span></div>
                                    @endunless
                                </td>
                                <td>{{ $driver->phone ?: '—' }}</td>
                                <td>
                                    {{ $driver->licence_number ?: '—' }}
                                    @if($driver->licence_expiry)
                                        <div class="drv-sub">
                                            @if($driver->licence_expiry->isPast())
                                                <span class="tpl-chip is-red">Expired {{ $driver->licence_expiry->format('d M Y') }}</span>
                                            @else
                                                Valid till {{ $driver->licence_expiry->format('d M Y') }}
                                            @endif
                                        </div>
                                    @endif
                                </td>
                                <td>{{ $driver->devices_count ?: '—' }}</td>
                                <td>
                                    <span class="tpl-chip {{ $chip[$driver->status] ?? 'is-muted' }}">
                                        {{ \App\Models\TransportDriver::STATUSES[$driver->status] ?? $driver->status }}
                                    </span>
                                </td>
                                <td class="tpl-cell-actions text-right text-nowrap">
                                    <a href="{{ route('school.transport.drivers.show', $driver) }}"
                                       class="tpl-icon-btn" title="Sign-in details &amp; setup QR">
                                        <i class="fas fa-qrcode"></i>
                                    </a>
                                    <a href="{{ route('school.transport.drivers.edit', $driver) }}"
                                       class="tpl-icon-btn" title="Edit driver">
                                        <i class="fas fa-pen"></i>
                                    </a>
                                </td>
                            </tr>
                        @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        @endif
    </x-slot:desktop>

    <x-slot:mobile>
        @forelse($drivers as $driver)
            <div class="tpl-card no-hover mb-2">
                <div class="tpl-card-body">
                    <div class="d-flex justify-content-between align-items-start">
                        <div>
                            <a href="{{ route('school.transport.drivers.show', $driver) }}" class="font-weight-bold">{{ $driver->name }}</a>
                            <div class="drv-code">{{ $driver->login_code }}</div>
                            <div class="drv-sub">{{ $driver->phone ?: 'No mobile number' }}</div>
                        </div>
                        <span class="tpl-chip {{ $chip[$driver->status] ?? 'is-muted' }}">
                            {{ \App\Models\TransportDriver::STATUSES[$driver->status] ?? $driver->status }}
                        </span>
                    </div>

                    @unless($driver->hasPin())
                        <div class="mt-2"><span class="tpl-chip is-blue">Setup pending</span></div>
                    @endunless

                    <div class="mt-2 text-right">
                        <a href="{{ route('school.transport.drivers.show', $driver) }}" class="tpl-icon-btn" title="Sign-in details &amp; setup QR">
                            <i class="fas fa-qrcode"></i>
                        </a>
                        <a href="{{ route('school.transport.drivers.edit', $driver) }}" class="tpl-icon-btn" title="Edit driver">
                            <i class="fas fa-pen"></i>
                        </a>
                    </div>
                </div>
            </div>
        @empty
            <div class="tpl-empty">
                <div class="tpl-empty-ico"><i class="fas fa-id-card"></i></div>
                <div class="tpl-empty-title">No drivers yet</div>
                <div class="tpl-empty-sub">Add a driver, then show them the setup QR.</div>
            </div>
        @endforelse
    </x-slot:mobile>
</x-list.shell>
@stop
