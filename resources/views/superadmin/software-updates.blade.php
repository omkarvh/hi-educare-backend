@extends('adminlte::page')

@section('title', 'Software Updates')

@section('content_header')
    <h1><i class="fas fa-cloud-download-alt text-success mr-2"></i>Software Updates</h1>
@stop

@section('content')
<div class="container-fluid">

    <p class="text-muted">
        Install a new version of the platform by uploading a pre-built <code>.zip</code> package —
        no SSH or cPanel file access needed. Every deploy and rollback is recorded below.
        <span class="badge badge-dark ml-1"><i class="fas fa-lock mr-1"></i>Root Admin Only</span>
    </p>

    {{-- Chunked update manager (self-contained partial, uses $updaterInfo) --}}
    @include('superadmin._card_updater')

    {{-- Deploy history --}}
    <div class="card">
        <div class="card-header">
            <h3 class="card-title font-weight-bold"><i class="fas fa-history text-info mr-2"></i>Update History</h3>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-sm table-striped mb-0">
                    <thead>
                        <tr>
                            <th style="width:150px">When</th>
                            <th>Version</th>
                            <th style="width:130px">Result</th>
                            <th>By</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($history as $row)
                            <tr>
                                <td class="text-muted small">
                                    {{ \Carbon\Carbon::parse($row->created_at)->format('d M Y, H:i') }}
                                    <div class="text-muted" style="font-size:11px;">{{ \Carbon\Carbon::parse($row->created_at)->diffForHumans() }}</div>
                                </td>
                                <td>
                                    <span class="text-muted">v{{ $row->previous_version ?: '?' }}</span>
                                    <i class="fas fa-arrow-right mx-1 text-muted small"></i>
                                    <strong>v{{ $row->new_version ?: '?' }}</strong>
                                </td>
                                <td>
                                    @if($row->status === 'success')
                                        <span class="badge badge-success"><i class="fas fa-check mr-1"></i>Deployed</span>
                                    @elseif($row->status === 'rolled_back')
                                        <span class="badge badge-warning"><i class="fas fa-undo mr-1"></i>Rolled back</span>
                                    @else
                                        <span class="badge badge-danger"><i class="fas fa-times mr-1"></i>Failed</span>
                                    @endif
                                </td>
                                <td class="text-muted small">{{ $row->performed_by ?: '—' }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4" class="text-center text-muted py-4">
                                    <i class="fas fa-inbox mr-1"></i> No updates have been deployed yet. Your first deploy will appear here.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

</div>
@stop
