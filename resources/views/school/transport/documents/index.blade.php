@extends('adminlte::page')

@section('title', 'Vehicle Documents')

@section('content_header')
    <div class="d-flex flex-wrap align-items-center justify-content-between tpl-page-head">
        <div>
            <h3 class="mb-0">Vehicle Documents</h3>
            <small class="text-muted">Insurance, fitness, permit and PUC across the fleet</small>
        </div>
        <div class="tpl-head-actions">
            <a href="{{ route('school.transport.vehicles.index') }}" class="btn tpl-btn-primary">
                <i class="fas fa-bus mr-1"></i> Vehicles
            </a>
        </div>
    </div>
@stop

@section('content')
@include('school.partials._alerts')

@if($expired->isNotEmpty())
    <div class="tpl-banner is-danger">
        <i class="fas fa-triangle-exclamation"></i>
        <strong>{{ $expired->count() }} document(s) have expired.</strong>
        A bus running on lapsed insurance or fitness is a legal problem, not a reminder.
    </div>
@endif

@if($expiring->isNotEmpty())
    <div class="tpl-banner is-warning">
        <i class="fas fa-clock"></i>
        <strong>{{ $expiring->count() }} document(s) expiring soon.</strong>
        Start the renewals now.
    </div>
@endif

<div class="tpl-card">
    <div class="tpl-card-body p-0">
        <div class="table-responsive">
            <table class="table tpl-table mb-0">
                <thead>
                    <tr>
                        <th>Bus</th>
                        <th>Document</th>
                        <th>Number</th>
                        <th>Expires</th>
                        <th>Status</th>
                        <th class="text-right">File</th>
                    </tr>
                </thead>
                <tbody>
                @forelse($documents as $doc)
                    @php
                        $status = $doc->statusKey();
                        $days = $doc->daysToExpiry();
                        $chip = match($status) {
                            'expired'  => ['is-red',   'Expired ' . abs($days) . 'd ago'],
                            'expiring' => ['is-amber', $days . ' days left'],
                            'valid'    => ['is-green', 'Valid'],
                            default    => ['is-muted', '—'],
                        };
                    @endphp
                    <tr>
                        <td>
                            <a href="{{ route('school.transport.vehicles.show', $doc->vehicle_id) }}">
                                {{ $doc->vehicle?->vehicle_number ?? '—' }}
                            </a>
                        </td>
                        <td>{{ $doc->typeLabel() }}</td>
                        <td class="text-muted">{{ $doc->number ?: '—' }}</td>
                        <td>{{ $doc->expires_on?->format('d M Y') ?? '—' }}</td>
                        <td><span class="tpl-chip {{ $chip[0] }}">{{ $chip[1] }}</span></td>
                        <td class="text-right">
                            @if($doc->file_path)
                                <a href="{{ Storage::url($doc->file_path) }}" target="_blank"
                                   class="btn btn-sm tpl-btn-ghost"><i class="fas fa-paperclip"></i></a>
                            @else
                                <span class="text-muted">—</span>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="text-center text-muted py-4">
                            No vehicle documents recorded yet. Add them from a bus's page.
                        </td>
                    </tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@stop
