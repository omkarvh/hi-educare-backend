@extends('adminlte::page')

@section('title', 'Library Book Requests')

@section('css')
<style>
    .lib-card {
        font-family: 'Inter', sans-serif;
        background: #ffffff;
        border-radius: 12px;
        border: 1px solid #e2e8f0;
        box-shadow: 0 1px 3px rgba(0,0,0,0.04);
        margin-bottom: 20px;
    }
    .lib-section-title {
        font-size: 1.1rem;
        font-weight: 700;
        color: #0f172a;
        padding: 20px;
        border-bottom: 1px solid #e2e8f0;
        display: flex;
        justify-content: space-between;
        align-items: center;
    }
    .lib-table th {
        background-color: #0f172a;
        color: #ffffff;
        font-weight: 600;
        font-size: 0.85rem;
        text-transform: uppercase;
        letter-spacing: 0.5px;
        padding: 15px 20px;
        border: none;
    }
    .lib-table td {
        padding: 15px 20px;
        vertical-align: middle;
        color: #334155;
        font-size: 0.95rem;
        border-bottom: 1px solid #f1f5f9;
    }
    .req-pill {
        display: inline-block;
        padding: 6px 14px;
        border-radius: 20px;
        font-size: 0.85rem;
        font-weight: 600;
        text-decoration: none;
        border: 1px solid #e2e8f0;
        color: #475569;
        background: #fff;
        margin-right: 8px;
    }
    .req-pill.active { background: #0f172a; color: #fff; border-color: #0f172a; }
    .req-pill:hover { text-decoration: none; }
    .status-chip { padding: 4px 12px; border-radius: 20px; font-size: 0.75rem; font-weight: 700; text-transform: uppercase; letter-spacing: 0.4px; }
    .chip-pending  { background: #fef3c7; color: #92400e; }
    .chip-approved { background: #dbeafe; color: #1e40af; }
    .chip-rejected { background: #fee2e2; color: #991b1b; }
    .chip-fulfilled{ background: #dcfce7; color: #166534; }
</style>
@stop

@section('content')
@include('school.library.partials.header', ['activeTab' => 'requests'])

<div class="pt-2 pb-4">

    @if(session('success'))
    <div class="alert alert-success alert-dismissible">
        <button type="button" class="close" data-dismiss="alert" aria-hidden="true">×</button>
        {{ session('success') }}
    </div>
    @endif
    @if(session('error'))
    <div class="alert alert-danger alert-dismissible">
        <button type="button" class="close" data-dismiss="alert" aria-hidden="true">×</button>
        {{ session('error') }}
    </div>
    @endif

    {{-- Filter Pills --}}
    <div class="mb-3">
        @php
            $tabs = [
                'pending'   => 'Pending',
                'approved'  => 'Approved',
                'fulfilled' => 'Fulfilled',
                'rejected'  => 'Rejected',
                'all'       => 'All',
            ];
        @endphp
        @foreach($tabs as $key => $label)
            <a href="{{ route('school.library.requests.index', ['status' => $key]) }}"
               class="req-pill {{ $status == $key ? 'active' : '' }}">
                {{ $label }}
                @if($key !== 'all' && ($counts[$key] ?? 0) > 0)
                    <span class="ml-1">({{ $counts[$key] }})</span>
                @endif
            </a>
        @endforeach
    </div>

    <div class="lib-card">
        <div class="lib-section-title">
            <span><i class="fas fa-inbox mr-2 text-muted"></i> Book Requests</span>
        </div>
        <div class="table-responsive">
            <table class="table lib-table mb-0">
                <thead>
                    <tr>
                        <th>Requested By</th>
                        <th>Book</th>
                        <th>Requested On</th>
                        <th>Status</th>
                        <th class="text-right">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($requests as $req)
                    @php
                        $memberName = $req->member?->user?->name
                            ?? $req->member?->full_name
                            ?? $req->member?->name
                            ?? 'Unknown Member';
                        $memberMeta = $req->member?->admission_no ?? $req->member?->staff_id_card;
                    @endphp
                    <tr>
                        <td>
                            <div class="font-weight-bold text-dark">{{ $memberName }}</div>
                            <div class="text-muted small">
                                {{ class_basename($req->member_type) }}@if($memberMeta) · {{ $memberMeta }}@endif
                            </div>
                        </td>
                        <td>
                            <div class="font-weight-bold text-dark">{{ $req->book->title ?? 'Deleted book' }}</div>
                            <div class="text-muted small">
                                {{ $req->book->author ?? '—' }}
                                @if($req->book && $req->book->available_quantity !== null)
                                    · <span class="{{ $req->book->available_quantity > 0 ? 'text-success' : 'text-danger' }}">
                                        {{ $req->book->available_quantity > 0 ? 'In stock ('.$req->book->available_quantity.')' : 'Out of stock' }}
                                    </span>
                                @endif
                            </div>
                            @if($req->notes)
                                <div class="text-muted small mt-1"><i class="fas fa-comment-dots mr-1"></i>{{ $req->notes }}</div>
                            @endif
                        </td>
                        <td>
                            <div>{{ $req->created_at->format('d M, Y') }}</div>
                            <div class="text-muted small">{{ $req->created_at->diffForHumans() }}</div>
                        </td>
                        <td>
                            <span class="status-chip chip-{{ $req->status }}">{{ ucfirst($req->status) }}</span>
                        </td>
                        <td class="text-right">
                            @if($req->status === 'pending')
                                <form action="{{ route('school.library.requests.update', $req->id) }}" method="POST" class="d-inline">
                                    @csrf
                                    <input type="hidden" name="status" value="approved">
                                    <button type="submit" class="btn btn-sm btn-success"
                                            {{ ($req->book && $req->book->available_quantity <= 0) ? 'disabled title=Out-of-stock' : '' }}>
                                        <i class="fas fa-check mr-1"></i> Approve
                                    </button>
                                </form>
                                <form action="{{ route('school.library.requests.update', $req->id) }}" method="POST" class="d-inline"
                                      onsubmit="return confirm('Reject this book request?');">
                                    @csrf
                                    <input type="hidden" name="status" value="rejected">
                                    <button type="submit" class="btn btn-sm btn-outline-danger">
                                        <i class="fas fa-times mr-1"></i> Reject
                                    </button>
                                </form>
                            @elseif($req->status === 'approved')
                                <a href="{{ route('school.library.issue-return.index') }}" class="btn btn-sm btn-outline-primary">
                                    <i class="fas fa-exchange-alt mr-1"></i> Issue Book
                                </a>
                                <form action="{{ route('school.library.requests.update', $req->id) }}" method="POST" class="d-inline">
                                    @csrf
                                    <input type="hidden" name="status" value="fulfilled">
                                    <button type="submit" class="btn btn-sm btn-success">
                                        <i class="fas fa-check-double mr-1"></i> Mark Fulfilled
                                    </button>
                                </form>
                            @else
                                <span class="text-muted small">No actions</span>
                            @endif
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="5" class="text-center py-5 text-muted">
                            <i class="fas fa-inbox fa-2x mb-2 d-block text-light"></i>
                            No {{ $status === 'all' ? '' : $status }} book requests found.
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($requests->hasPages())
        <div class="p-3">
            {{ $requests->links() }}
        </div>
        @endif
    </div>
</div>
@stop
