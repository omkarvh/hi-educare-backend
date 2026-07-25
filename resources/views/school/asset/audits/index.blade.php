@extends('adminlte::page')

@section('title', 'Asset Audits')

@section('content_header')@stop

@section('content')
@include('school.asset.partials.header', ['activeTab' => 'audits'])

@if(session('success'))<div class="alert alert-success alert-dismissible"><button type="button" class="close" data-dismiss="alert">&times;</button>{{ session('success') }}</div>@endif
@if(session('error'))<div class="alert alert-danger alert-dismissible"><button type="button" class="close" data-dismiss="alert">&times;</button>{{ session('error') }}</div>@endif

<div class="mb-3">
    <a href="{{ route('school.assets.audits.create') }}" class="btn btn-ast-primary"><i class="fas fa-plus mr-1"></i> New Audit Session</a>
</div>

<div class="card">
    <div class="card-header"><h3 class="card-title">Physical Verification Sessions</h3></div>
    <div class="card-body table-responsive">
        <table class="table table-hover">
            <thead><tr><th>Title</th><th>Scope</th><th class="text-center">Assets</th><th>Status</th><th>Conducted By</th><th>Started</th><th class="text-right"></th></tr></thead>
            <tbody>
                @forelse($audits as $a)
                    <tr>
                        <td><a href="{{ route('school.assets.audits.show', $a) }}"><strong>{{ $a->title }}</strong></a></td>
                        <td>{{ ucfirst($a->scope) }}@if($a->location) · {{ $a->location }}@endif</td>
                        <td class="text-center">{{ $a->lines_count }}</td>
                        <td><span class="badge {{ ['open' => 'badge-warning', 'completed' => 'badge-success', 'cancelled' => 'badge-secondary'][$a->status] ?? 'badge-light' }}">{{ ucfirst($a->status) }}</span></td>
                        <td>{{ $a->conductedBy->name ?? '—' }}</td>
                        <td>{{ optional($a->started_at)->format('d M Y H:i') }}</td>
                        <td class="text-right"><a href="{{ route('school.assets.audits.show', $a) }}" class="btn btn-xs btn-outline-info">{{ $a->status === 'open' ? 'Verify' : 'View' }}</a></td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="text-center text-muted py-4">No audit sessions yet.</td></tr>
                @endforelse
            </tbody>
        </table>
        <div class="mt-2">{{ $audits->links() }}</div>
    </div>
</div>
@stop
