@extends('adminlte::page')

@section('title', 'Schools Usage & Health Report')

@section('content_header')
    <x-list.page-header title="Schools Usage & Health Report">
        <x-slot:actions>
            <a href="{{ route('superadmin.reports.schools.export', request()->all()) }}" class="btn btn-success">
                <i class="fas fa-file-export mr-1"></i> Export to CSV
            </a>
        </x-slot:actions>
    </x-list.page-header>
@stop

@section('content')
    <x-list.styles />
    {{-- Filter Card --}}
    <div class="card shadow-sm">
        <div class="card-header">
            <h3 class="card-title"><i class="fas fa-filter mr-1"></i> Search & Filters</h3>
        </div>
        <div class="card-body">
            <form action="{{ route('superadmin.reports.schools') }}" method="GET">
                <div class="row">
                    <div class="col-md-3">
                        <div class="form-group mb-2">
                            <label class="small text-muted text-uppercase mb-1">Status</label>
                            <select name="status" class="form-control">
                                <option value="">All Statuses</option>
                                <option value="active" {{ request('status') == 'active' ? 'selected' : '' }}>Active</option>
                                <option value="inactive" {{ request('status') == 'inactive' ? 'selected' : '' }}>Inactive</option>
                                <option value="suspended" {{ request('status') == 'suspended' ? 'selected' : '' }}>Suspended</option>
                            </select>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="form-group mb-2">
                            <label class="small text-muted text-uppercase mb-1">Plan Tier</label>
                            <select name="plan_id" class="form-control">
                                <option value="">All Plans</option>
                                @foreach($plans as $plan)
                                    <option value="{{ $plan->id }}" {{ request('plan_id') == $plan->id ? 'selected' : '' }}>
                                        {{ $plan->name }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="form-group mb-2">
                            <label class="small text-muted text-uppercase mb-1">Expiry Window</label>
                            <select name="expiry" class="form-control">
                                <option value="">Any Expiry</option>
                                <option value="expired" {{ request('expiry') == 'expired' ? 'selected' : '' }}>Already Expired</option>
                                <option value="soon_7" {{ request('expiry') == 'soon_7' ? 'selected' : '' }}>Expiring in 7 Days</option>
                                <option value="soon_30" {{ request('expiry') == 'soon_30' ? 'selected' : '' }}>Expiring in 30 Days</option>
                            </select>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="form-group mb-2">
                            <label class="small text-muted text-uppercase mb-1">Keywords</label>
                            <input type="text" name="search" class="form-control" placeholder="Name, Code, or Email..." value="{{ request('search') }}">
                        </div>
                    </div>
                </div>
                <div class="row mt-2">
                    <div class="col-md-12 d-flex justify-content-end">
                        <button type="submit" class="btn btn-primary px-4">
                            <i class="fas fa-filter mr-1"></i> Apply Filters
                        </button>
                        <a href="{{ route('superadmin.reports.schools') }}" class="btn btn-default px-4 ml-2 border">
                            <i class="fas fa-undo mr-1"></i> Reset
                        </a>
                    </div>
                </div>
            </form>
        </div>
    </div>

    {{-- Data Table Card --}}
    <div class="card shadow-sm">
        <div class="card-body p-0">
            <div class="table-responsive-md d-none d-md-block">
                <table class="table table-hover table-striped mb-0">
                    <thead style="background-color: #f8f9fa; border-bottom: 2px solid #dee2e6;">
                        <tr>
                            <th class="text-uppercase small font-weight-bold text-muted" style="width: 50px;">#</th>
                            <th class="text-uppercase small font-weight-bold text-muted">Institution</th>
                            <th class="text-uppercase small font-weight-bold text-muted text-center">Students</th>
                            <th class="text-uppercase small font-weight-bold text-muted text-center">Staff</th>
                            <th class="text-uppercase small font-weight-bold text-muted text-center">Classes</th>
                            <th class="text-uppercase small font-weight-bold text-muted">Expiry</th>
                            <th class="text-uppercase small font-weight-bold text-muted">Status</th>
                            <th class="text-uppercase small font-weight-bold text-muted text-right">LTV Revenue</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($schools as $school)
                            <tr>
                                <td class="align-middle text-muted text-small">{{ ($schools->currentPage() - 1) * $schools->perPage() + $loop->iteration }}.</td>
                                <td class="align-middle">
                                    <span class="text-dark font-weight-bold d-block">{{ $school->name }}</span>
                                    <span class="badge badge-info bg-light border text-primary" style="font-size: 9px;">
                                        <i class="fas fa-box-open mr-1"></i> {{ $school->plan->name ?? 'N/A' }}
                                    </span>
                                </td>
                                <td class="align-middle text-center">
                                    <span class="font-weight-bold text-dark">{{ number_format($school->students_count) }}</span>
                                </td>
                                <td class="align-middle text-center text-muted">
                                    {{ number_format($school->staff_count) }}
                                </td>
                                <td class="align-middle text-center text-muted small">
                                    {{ number_format($school->school_classes_count) }}
                                </td>
                                <td class="align-middle">
                                    @php
                                        $remaining = $school->subscription_ends_at ? (int) now()->diffInDays($school->subscription_ends_at, false) : null;
                                        $color = 'dark';
                                        if($remaining !== null) {
                                            if($remaining < 0) $color = 'danger';
                                            elseif($remaining <= 7) $color = 'warning';
                                            else $color = 'success';
                                        }
                                    @endphp
                                    <span class="text-{{ $color }} font-weight-bold">
                                        {{ $school->subscription_ends_at ? $school->subscription_ends_at->format('M d, Y') : 'Life-Time' }}
                                    </span>
                                    @if($remaining !== null)
                                        <br><small class="text-{{ $color }}">{{ $remaining < 0 ? 'Expired' : $remaining . ' days left' }}</small>
                                    @endif
                                </td>
                                <td class="align-middle">
                                    @php
                                        $statusColors = [
                                            'active' => 'success',
                                            'inactive' => 'warning',
                                            'suspended' => 'danger'
                                        ];
                                        $statusColor = $statusColors[$school->status] ?? 'secondary';
                                    @endphp
                                    <span class="badge badge-{{ $statusColor }} text-uppercase" style="font-size: 10px;">{{ $school->status }}</span>
                                </td>
                                <td class="align-middle text-right font-weight-bold text-dark">
                                    {{ number_format($school->total_revenue ?? 0, 2) }}
                                    <div class="small text-muted font-weight-normal">{{ $school->currency_code ?? 'USD' }}</div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="8" class="text-center py-5 text-muted">
                                    <i class="fas fa-school fa-3x mb-3 d-block"></i>
                                    No schools found matching your search criteria.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            {{-- Mobile cards --}}
            <div class="d-md-none px-3 pt-3">
                @forelse($schools as $school)
                    @php
                        $remaining = $school->subscription_ends_at ? (int) now()->diffInDays($school->subscription_ends_at, false) : null;
                        $color = 'dark';
                        if($remaining !== null) { if($remaining < 0) $color='danger'; elseif($remaining <= 7) $color='warning'; else $color='success'; }
                        $statusColor = ['active'=>'success','inactive'=>'warning','suspended'=>'danger'][$school->status] ?? 'secondary';
                    @endphp
                    <div class="ls-card">
                        <div class="ls-card-head">
                            <div class="ls-card-titlewrap">
                                <span class="ls-card-title">{{ $school->name }}</span>
                                <span class="ls-card-sub"><i class="fas fa-box-open mr-1"></i>{{ $school->plan->name ?? 'N/A' }}</span>
                            </div>
                            <span class="badge badge-{{ $statusColor }} text-uppercase">{{ $school->status }}</span>
                        </div>
                        <div class="ls-card-meta">
                            <div><span class="ls-card-label">Students</span><span class="ls-card-value">{{ number_format($school->students_count) }}</span></div>
                            <div><span class="ls-card-label">Staff</span><span class="ls-card-value">{{ number_format($school->staff_count) }}</span></div>
                            <div><span class="ls-card-label">Classes</span><span class="ls-card-value">{{ number_format($school->school_classes_count) }}</span></div>
                            <div><span class="ls-card-label">LTV Revenue</span><span class="ls-card-value">{{ number_format($school->total_revenue ?? 0, 2) }} {{ $school->currency_code ?? 'USD' }}</span></div>
                            <div class="full">
                                <span class="ls-card-label">Expiry</span>
                                <span class="ls-card-value text-{{ $color }}">
                                    {{ $school->subscription_ends_at ? $school->subscription_ends_at->format('M d, Y') : 'Life-Time' }}
                                    @if($remaining !== null)· {{ $remaining < 0 ? 'Expired' : $remaining.' days left' }}@endif
                                </span>
                            </div>
                        </div>
                    </div>
                @empty
                    <div class="ls-empty"><i class="fas fa-school fa-2x mb-2 d-block"></i> No schools found matching your search criteria.</div>
                @endforelse
            </div>
        </div>
        @if($schools->hasPages())
            <div class="card-footer clearfix">
                <div class="float-right">
                    {{ $schools->links() }}
                </div>
            </div>
        @endif
    </div>
@stop

@section('css')
    <style>
        .badge { font-weight: 600; letter-spacing: 0.3px; }
        .text-small { font-size: 0.85rem; }
    </style>
@stop
