@extends('adminlte::page')

@section('title', 'Asset Register')

@section('content_header')@stop

@section('content')
@include('school.asset.partials.header', ['activeTab' => 'assets'])

@if(session('success'))
    <div class="alert alert-success alert-dismissible"><button type="button" class="close" data-dismiss="alert">&times;</button>{{ session('success') }}</div>
@endif
@if(session('error'))
    <div class="alert alert-danger alert-dismissible"><button type="button" class="close" data-dismiss="alert">&times;</button>{{ session('error') }}</div>
@endif

<div class="card">
    <div class="card-header d-flex justify-content-between align-items-center flex-wrap">
        <h3 class="card-title mb-0">All Assets</h3>
        <div>
            <a href="{{ route('school.assets.assets.tags.print', request()->only('category','status','q')) }}" target="_blank" class="btn btn-sm btn-outline-secondary">
                <i class="fas fa-qrcode mr-1"></i> Print Tags
            </a>
            <a href="{{ route('school.assets.assets.create') }}" class="btn btn-sm btn-ast-primary">
                <i class="fas fa-plus mr-1"></i> Register Asset
            </a>
        </div>
    </div>
    <div class="card-body">
        {{-- Filters --}}
        <form method="GET" class="form-row mb-3">
            <div class="col-md-4 mb-2">
                <input type="text" name="q" class="form-control" placeholder="Search name / tag / serial…" value="{{ request('q') }}">
            </div>
            <div class="col-md-3 mb-2">
                <select name="category" class="form-control">
                    <option value="">All Categories</option>
                    @foreach($categories as $cat)
                        <option value="{{ $cat->id }}" {{ (string)request('category') === (string)$cat->id ? 'selected' : '' }}>{{ $cat->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-3 mb-2">
                <select name="status" class="form-control">
                    <option value="">All Statuses</option>
                    @foreach(config('asset.statuses') as $k => $label)
                        <option value="{{ $k }}" {{ request('status') === $k ? 'selected' : '' }}>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-2 mb-2">
                <button class="btn btn-secondary btn-block"><i class="fas fa-filter mr-1"></i> Filter</button>
            </div>
        </form>

        <div class="table-responsive">
            <table class="table table-hover">
                <thead>
                    <tr>
                        <th>Tag</th><th>Asset</th><th>Category</th><th>Status</th><th>Condition</th>
                        <th>Location</th><th class="text-right">Book Value</th><th class="text-right">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @php $cur = school_currency_symbol(); @endphp
                    @forelse($assets as $a)
                        <tr>
                            <td><code>{{ $a->asset_tag }}</code></td>
                            <td>
                                <a href="{{ route('school.assets.assets.show', $a) }}"><strong>{{ $a->name }}</strong></a>
                                @if($a->brand || $a->model_number)<br><small class="text-muted">{{ trim($a->brand . ' ' . $a->model_number) }}</small>@endif
                            </td>
                            <td>{{ $a->category->name ?? '—' }}</td>
                            <td><span class="badge {{ $a->is_locked ? 'badge-secondary' : ($a->status === 'under_maintenance' ? 'badge-warning' : 'badge-info') }}">{{ $a->status_label }}</span></td>
                            <td>{{ $a->condition_label }}</td>
                            <td>{{ $a->location ?? '—' }}</td>
                            <td class="text-right">{{ $cur }}{{ number_format($a->book_value, 2) }}</td>
                            <td class="text-right text-nowrap">
                                <a href="{{ route('school.assets.assets.show', $a) }}" class="btn btn-xs btn-outline-info"><i class="fas fa-eye"></i></a>
                                <a href="{{ route('school.assets.assets.tag', $a) }}" target="_blank" class="btn btn-xs btn-outline-secondary"><i class="fas fa-qrcode"></i></a>
                                <a href="{{ route('school.assets.assets.edit', $a) }}" class="btn btn-xs btn-outline-primary"><i class="fas fa-edit"></i></a>
                                @unless($a->is_locked)
                                <form action="{{ route('school.assets.assets.destroy', $a) }}" method="POST" class="d-inline" onsubmit="return confirm('Delete this asset?');">
                                    @csrf @method('DELETE')
                                    <button class="btn btn-xs btn-outline-danger"><i class="fas fa-trash"></i></button>
                                </form>
                                @endunless
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="8" class="text-center text-muted py-4">
                            No assets found. <a href="{{ route('school.assets.assets.create') }}">Register your first asset</a>.
                        </td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="mt-2">{{ $assets->links() }}</div>
    </div>
</div>
@stop
