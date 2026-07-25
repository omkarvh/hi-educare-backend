@extends('adminlte::page')

@section('title', 'Hostel Dashboard')

@section('css')
<style>
    .hst-card {
        font-family: 'Inter', sans-serif;
        background: var(--hst-bg-card, #ffffff);
        border-radius: 12px;
        border: 1px solid var(--hst-border, #e2e8f0);
        box-shadow: 0 4px 20px rgba(0,0,0,0.04);
        margin-bottom: 24px;
    }

    .hst-stat-card {
        display: flex;
        flex-direction: row;
        align-items: center;
        padding: 20px;
    }

    .hst-stat-icon {
        width: 48px;
        height: 48px;
        border-radius: 8px;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 28px;
        margin-right: 16px;
        flex-shrink: 0;
    }

    .hst-stat-icon.primary { background-color: var(--hst-primary-light, #dbe1ff); color: #3323cc; }
    .hst-stat-icon.secondary { background-color: #fff3e0; color: #d97706; }
    .hst-stat-icon.danger { background-color: var(--hst-danger-light, #fee2e2); color: var(--hst-danger, #ef4444); }
    .hst-stat-icon.tertiary { background-color: #e2dfff; color: #3323cc; }

    .hst-stat-label {
        font-size: 12px;
        color: var(--hst-text-muted, #64748b);
        font-weight: 600;
        text-transform: uppercase;
        letter-spacing: 0.5px;
        margin-bottom: 2px;
    }

    .hst-stat-value {
        font-family: 'Plus Jakarta Sans', sans-serif;
        font-size: 28px;
        font-weight: 700;
        color: var(--hst-primary, #0b1a3d);
        line-height: 1.2;
        margin-bottom: 0;
    }

    .hst-section-title {
        font-family: 'Plus Jakarta Sans', sans-serif;
        font-size: 18px;
        font-weight: 600;
        color: var(--hst-primary, #0b1a3d);
        padding: 20px;
        border-bottom: 1px solid var(--hst-border, #e2e8f0);
        display: flex;
        justify-content: space-between;
        align-items: center;
    }
    
    .hst-section-subtitle {
        font-family: 'Inter', sans-serif;
        font-size: 14px;
        color: var(--hst-text-muted, #64748b);
        font-weight: 400;
        margin-top: 4px;
        display: block;
    }

    .hst-table {
        width: 100%;
        margin-bottom: 0;
    }

    .hst-table th {
        background-color: var(--hst-primary, #0b1a3d);
        color: #ffffff;
        font-size: 12px;
        font-weight: 600;
        text-transform: uppercase;
        letter-spacing: 0.5px;
        padding: 16px 24px;
        border: none;
    }

    .hst-table td {
        padding: 16px 24px;
        vertical-align: middle;
        border-bottom: 1px solid #f1f5f9;
        color: #191c1e;
        font-size: 14px;
        font-weight: 400;
    }

    .hst-badge {
        padding: 4px 8px;
        border-radius: 4px;
        font-size: 11px;
        font-weight: 700;
        text-transform: uppercase;
    }
    .hst-badge.primary-fixed { background-color: var(--hst-primary-light, #dbe1ff); color: #39456b; }
    .hst-badge.tertiary-fixed { background-color: #e2dfff; color: #3323cc; }
    .hst-badge.outline-variant { background-color: #f2f3f6; color: #45464e; }

    .hst-status-pill {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        padding: 4px 12px;
        border-radius: 9999px;
        font-size: 12px;
        font-weight: 700;
    }
    .hst-status-pill .dot { width: 6px; height: 6px; border-radius: 50%; }
    
    .hst-status-pill.error { background-color: var(--hst-danger-light, #fee2e2); color: #93000a; }
    .hst-status-pill.error .dot { background-color: var(--hst-danger, #ef4444); }
    
    .hst-status-pill.warning { background-color: #ffddb5; color: #714800; }
    .hst-status-pill.warning .dot { background-color: #d97706; }

    .hst-status-pill.success { background-color: var(--hst-success-light, #dcfce7); color: #166534; }
    .hst-status-pill.success .dot { background-color: var(--hst-success, #10b981); }

    .hst-progress-bar {
        width: 100%;
        height: 8px;
        background-color: #edeef1;
        border-radius: 9999px;
        overflow: hidden;
    }
    
    .hst-progress-fill {
        height: 100%;
        border-radius: 9999px;
    }
    .hst-progress-fill.gradient { background: var(--hst-accent-gradient); }
    .hst-progress-fill.primary { background-color: #0d1b3e; }
    .hst-progress-fill.tertiary { background-color: #10006d; }
    .hst-progress-fill.outline { background-color: #76767f; }

    .hst-allocation-item {
        display: flex;
        align-items: flex-start;
        gap: 12px;
    }
    .hst-allocation-avatar {
        width: 40px;
        height: 40px;
        border-radius: 50%;
        background-color: #edeef1;
        flex-shrink: 0;
        object-fit: cover;
    }
    
    .btn-hst-filter {
        background-color: #edeef1;
        border: 1px solid #c6c6cf;
        color: #45464e;
        font-weight: 600;
        border-radius: 8px;
        padding: 8px 16px;
    }
    .btn-hst-filter:hover { background-color: #e1e2e5; }
</style>
@stop

@section('content')
@include('school.hostel.partials.header', ['activeTab' => 'dashboard'])

<div class="pb-4">
    <!-- KPI Cards Row -->
    <div class="row">
        <div class="col-md-3 mb-4">
            <div class="hst-card hst-stat-card h-100 mb-0">
                <div class="hst-stat-icon primary">
                    <i class="fas fa-building"></i>
                </div>
                <div>
                    <div class="hst-stat-label">Total Hostels</div>
                    <div class="hst-stat-value">{{ number_format($totalHostels) }}</div>
                </div>
            </div>
        </div>
        <div class="col-md-3 mb-4">
            <div class="hst-card hst-stat-card h-100 mb-0">
                <div class="hst-stat-icon secondary">
                    <i class="fas fa-door-open"></i>
                </div>
                <div>
                    <div class="hst-stat-label">Total Rooms</div>
                    <div class="hst-stat-value">{{ number_format($totalRooms) }}</div>
                </div>
            </div>
        </div>
        <div class="col-md-3 mb-4">
            <div class="hst-card hst-stat-card h-100 mb-0">
                <div class="hst-stat-icon danger">
                    <i class="fas fa-bed"></i>
                </div>
                <div>
                    <div class="hst-stat-label">Occupied Beds</div>
                    <div class="hst-stat-value">{{ number_format($occupiedBeds) }}</div>
                </div>
            </div>
        </div>
        <div class="col-md-3 mb-4">
            <div class="hst-card hst-stat-card h-100 mb-0">
                <div class="hst-stat-icon tertiary">
                    <i class="fas fa-check-circle"></i>
                </div>
                <div>
                    <div class="hst-stat-label">Available Beds</div>
                    <div class="hst-stat-value">{{ number_format($availableBeds) }}</div>
                </div>
            </div>
        </div>
    </div>

    <!-- Main Content Area -->
    <div class="row">
        <!-- Room Status Table Card -->
        <div class="col-md-8 mb-4">
            <div class="hst-card h-100 mb-0 d-flex flex-column">
                <div class="hst-section-title">
                    <div>
                        Room Status
                        <span class="hst-section-subtitle">Live overview of all hostel accommodation inventory</span>
                    </div>
                    <div class="d-flex gap-2">
                        <button class="btn btn-hst-filter mr-2"><i class="fas fa-filter mr-1"></i> Filter</button>
                        <a href="{{ route('school.hostel.rooms.index') }}" class="btn btn-hst-primary px-3 py-2">
                            <i class="fas fa-plus mr-1"></i> Add Room
                        </a>
                    </div>
                </div>
                <div class="table-responsive flex-grow-1">
                    <table class="hst-table table-hover">
                        <thead>
                            <tr>
                                <th>Hostel Name</th>
                                <th>Room No.</th>
                                <th>Room Type</th>
                                <th>Capacity</th>
                                <th>Status</th>
                                <th class="text-right">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($roomStatuses as $room)
                                @php
                                    $allocated = $room->allocations_count;
                                    $capacity = $room->capacity;
                                    
                                    if ($capacity == 0) {
                                        $statusClass = 'warning';
                                        $statusText = 'No Capacity';
                                    } elseif ($allocated >= $capacity) {
                                        $statusClass = 'error';
                                        $statusText = 'Fully Occupied';
                                    } elseif ($allocated > 0) {
                                        $statusClass = 'warning';
                                        $statusText = 'Partially Available';
                                    } else {
                                        $statusClass = 'success';
                                        $statusText = 'Vacant';
                                    }

                                    $typeBadge = 'primary-fixed';
                                    if($room->roomType) {
                                        if(str_contains(strtolower($room->roomType->name), 'premium')) $typeBadge = 'primary-fixed';
                                        elseif(str_contains(strtolower($room->roomType->name), 'standard')) $typeBadge = 'tertiary-fixed';
                                        else $typeBadge = 'outline-variant';
                                    }
                                @endphp
                            <tr>
                                <td class="font-weight-bold">{{ $room->hostel->name ?? 'N/A' }}</td>
                                <td>{{ $room->room_number }}</td>
                                <td><span class="hst-badge {{ $typeBadge }}">{{ $room->roomType->name ?? 'N/A' }}</span></td>
                                <td>{{ $allocated }} / {{ $capacity }}</td>
                                <td>
                                    <span class="hst-status-pill {{ $statusClass }}">
                                        <span class="dot"></span> {{ $statusText }}
                                    </span>
                                </td>
                                <td class="text-right">
                                    <a href="{{ route('school.hostel.rooms.index') }}" class="btn btn-sm btn-link text-muted"><i class="fas fa-eye"></i></a>
                                </td>
                            </tr>
                            @empty
                            <tr>
                                <td colspan="6" class="text-center py-4 text-muted">No rooms available.</td>
                            </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                <div class="p-3 border-top d-flex justify-content-between align-items-center" style="background-color: #ffffff; border-bottom-left-radius: 12px; border-bottom-right-radius: 12px;">
                    <span class="text-muted" style="font-size: 13px;">Showing {{ $roomStatuses->firstItem() ?? 0 }} to {{ $roomStatuses->lastItem() ?? 0 }} of {{ $roomStatuses->total() }} rooms</span>
                    <div>
                        {{ $roomStatuses->links('pagination::bootstrap-4') }}
                    </div>
                </div>
            </div>
        </div>

        <!-- Right Sidebar Area -->
        <div class="col-md-4 mb-4">
            
            <!-- Occupancy Chart Card -->
            <div class="hst-card">
                <div class="hst-section-title" style="border-bottom: none; padding-bottom: 0;">
                    Occupancy by Hostel
                </div>
                <div class="p-4">
                    @php
                        $fillClasses = ['gradient', 'primary', 'tertiary', 'outline'];
                    @endphp
                    
                    @forelse($hostelsWithOccupancy as $index => $hostel)
                        <div class="mb-3">
                            <div class="d-flex justify-content-between mb-1" style="font-size: 14px;">
                                <span class="font-weight-bold">{{ $hostel->name }}</span>
                                <span>{{ $hostel->occupancy_percentage }}%</span>
                            </div>
                            <div class="hst-progress-bar">
                                <div class="hst-progress-fill {{ $fillClasses[$index % count($fillClasses)] }}" style="width: {{ $hostel->occupancy_percentage }}%"></div>
                            </div>
                        </div>
                    @empty
                        <p class="text-muted text-sm text-center">No hostel occupancy data.</p>
                    @endforelse

                    <a href="{{ route('school.hostel.hostels.index') }}" class="btn btn-block btn-outline-primary mt-4 font-weight-bold" style="border-radius: 8px;">
                        View Detailed Report
                    </a>
                </div>
            </div>

            <!-- Recent Allocations -->
            <div class="hst-card mb-0">
                <div class="hst-section-title" style="border-bottom: none; padding-bottom: 0;">
                    Recent Allocations
                </div>
                <div class="p-4">
                    <div class="d-flex flex-column gap-3" style="gap: 16px;">
                        @forelse($recentAllocations as $allocation)
                        <div class="hst-allocation-item">
                            @if($allocation->student && $allocation->student->user && $allocation->student->user->profile_picture)
                                <img src="{{ \App\Support\Media::url($allocation->student->user->profile_picture) }}" alt="Avatar" class="hst-allocation-avatar">
                            @else
                                <div class="hst-allocation-avatar d-flex align-items-center justify-content-center text-muted">
                                    <i class="fas fa-user"></i>
                                </div>
                            @endif
                            
                            <div>
                                <div class="font-weight-bold" style="color: var(--hst-primary); font-size: 14px;">{{ $allocation->student->first_name ?? 'Unknown' }} {{ $allocation->student->last_name ?? '' }}</div>
                                <div class="text-muted" style="font-size: 13px; margin-top: 2px;">{{ $allocation->hostelRoom->room_number ?? 'N/A' }} &bull; {{ $allocation->hostelRoom->roomType->name ?? 'Standard' }}</div>
                                <div style="color: #714800; font-size: 12px; font-weight: 600; margin-top: 4px;">Allocated {{ $allocation->allocated_at ? $allocation->allocated_at->diffForHumans() : 'Recently' }}</div>
                            </div>
                        </div>
                        @empty
                        <p class="text-muted text-sm text-center">No recent allocations.</p>
                        @endforelse
                    </div>

                    <a href="{{ route('school.hostel.allocations.index') }}" class="btn btn-block btn-link text-muted mt-4 font-weight-bold d-flex align-items-center justify-content-center gap-2">
                        View All History <i class="fas fa-arrow-right ml-1"></i>
                    </a>
                </div>
            </div>
            
        </div>
    </div>
</div>
@stop

@section('js')
@stop
