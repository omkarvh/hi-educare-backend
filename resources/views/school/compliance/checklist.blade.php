@extends('adminlte::page')

@section('title', 'Compliance Checklist')

@php
    $statusMeta = [
        'valid'     => ['chip' => 'is-green',  'icon' => 'fa-check-circle',       'label' => 'Valid'],
        'no_expiry' => ['chip' => 'is-green',  'icon' => 'fa-check-circle',       'label' => 'On file'],
        'expiring'  => ['chip' => 'is-amber',  'icon' => 'fa-exclamation-circle', 'label' => 'Expiring'],
        'expired'   => ['chip' => 'is-red',    'icon' => 'fa-times-circle',       'label' => 'Expired'],
        'missing'   => ['chip' => 'is-muted',  'icon' => 'fa-minus-circle',       'label' => 'Missing'],
    ];
@endphp

@section('content_header')
@stop

@section('content')
    @include('school.compliance._styles')
    @include('school.partials._alerts')

    <div class="d-flex flex-wrap align-items-center justify-content-between tpl-page-head">
        <div>
            <h3 class="mb-0"><i class="fas fa-clipboard-check mr-2"></i>Compliance Checklist</h3>
            <small class="text-muted">Every document your installed pack expects, matched against what is on file.</small>
        </div>
        <div class="tpl-head-actions">
            <a href="{{ route('school.compliance.documents.index') }}" class="btn tpl-btn-ghost"><i class="fas fa-folder-open mr-1"></i> Document Vault</a>
        </div>
    </div>

    @unless($hasPacks)
        <div class="tpl-banner is-warning mb-3"><i class="fas fa-exclamation-triangle mr-1"></i>
            No Compliance Pack installed — <a href="{{ route('school.compliance.packs.index') }}">install one</a> to populate the checklist.
        </div>
    @endunless

    {{-- Readiness meter (school-level) --}}
    <div class="tpl-card no-hover mb-3">
        <div class="tpl-card-body">
            <div class="d-flex justify-content-between align-items-center mb-1">
                <strong>School Document Readiness</strong>
                <span class="cmp-tone-{{ \App\Support\ComplianceTone::for($summary['percent']) }}" style="font-size:1.25rem;font-weight:700;">{{ $summary['percent'] }}%</span>
            </div>
            <div class="mb-2">
                @include('school.compliance.components.meter', ['percent' => $summary['percent'], 'bare' => true, 'size' => 'lg'])
            </div>
            <div class="tpl-card-meta">
                {{ $summary['ok'] }} on file · {{ $summary['expiring'] }} expiring · {{ $summary['expired'] }} expired · {{ $summary['missing'] }} missing
                (of {{ $summary['total'] }})
            </div>
        </div>
    </div>

    @foreach(['School' => $schoolList, 'Staff' => $staffList] as $heading => $list)
        @if($list->isNotEmpty())
            <div class="tpl-card no-hover mb-3">
                <div class="tpl-card-head"><h5 class="tpl-card-title"><i class="fas fa-folder"></i> {{ $heading }} Documents</h5></div>
                <div class="table-responsive">
                    <table class="table tpl-table mb-0">
                        <thead><tr><th style="width:45%">Document</th><th>Status</th><th>Expiry</th><th class="text-right">Action</th></tr></thead>
                        <tbody>
                            @foreach($list as $row)
                                @php($m = $statusMeta[$row['status']] ?? $statusMeta['missing'])
                                <tr>
                                    <td>
                                        {{ $row['label'] }}
                                        @unless($row['expires'])<span class="tpl-chip is-muted ml-1">No expiry</span>@endunless
                                    </td>
                                    <td><span class="tpl-chip {{ $m['chip'] }}"><i class="fas {{ $m['icon'] }} mr-1"></i>{{ $m['label'] }}</span></td>
                                    <td>{{ $row['document'] && $row['document']->expiry_date ? $row['document']->expiry_date->format('d M Y') : '—' }}</td>
                                    <td class="text-right">
                                        @if($row['document'])
                                            <a href="{{ route('school.compliance.documents.edit', $row['document']) }}" class="btn tpl-btn-ghost btn-sm">View</a>
                                        @else
                                            <a href="{{ route('school.compliance.documents.create', ['owner_type' => $heading === 'Staff' ? 'staff' : 'school']) }}" class="btn tpl-btn-ghost btn-sm">Add</a>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        @endif
    @endforeach

    @if($schoolList->isEmpty() && $staffList->isEmpty() && $hasPacks)
        <div class="tpl-card no-hover"><div class="tpl-empty">
            <div class="tpl-empty-ico"><i class="fas fa-clipboard-check"></i></div>
            <div class="tpl-empty-title">No document categories</div>
            <div class="tpl-empty-sub">Your installed pack defines no document categories.</div>
        </div></div>
    @endif
@stop
