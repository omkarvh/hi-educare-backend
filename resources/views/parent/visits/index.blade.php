@extends('adminlte::page')

@section('title', 'School Visit')

@section('content_header')
    <div class="d-flex align-items-center">
        <a href="{{ route('parent.dashboard') }}" class="btn btn-link text-dark p-0 mr-3 d-md-none">
            <i class="fas fa-chevron-left fa-lg"></i>
        </a>
        <h1 class="m-0 font-weight-bold">School Visit</h1>
    </div>
@stop

@section('css')
<style>
    body { background-color: #f8fafc; }
    
    .nav-tabs-custom {
        display: flex;
        border-bottom: 2px solid #e2e8f0;
        margin-bottom: 20px;
    }
    .nav-tabs-custom .nav-link {
        border: none;
        background: transparent;
        color: #64748b;
        font-weight: 600;
        padding: 12px 20px;
        flex: 1;
        text-align: center;
        border-bottom: 3px solid transparent;
        transition: all 0.3s ease;
    }
    .nav-tabs-custom .nav-link.active {
        color: #1e3a8a;
        border-bottom: 3px solid #1e3a8a;
    }
    
    .visit-card {
        background: #fff;
        border-radius: 12px;
        padding: 16px;
        box-shadow: 0 2px 10px rgba(0,0,0,0.05);
        margin-bottom: 16px;
        border: 1px solid #f1f5f9;
        display: flex;
        align-items: flex-start;
        gap: 15px;
    }
    .visit-icon {
        width: 48px;
        height: 48px;
        border-radius: 12px;
        background: var(--tpl-primary-soft);
        color: var(--tpl-primary);
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 1.2rem;
        flex-shrink: 0;
    }
    .visit-details h5 {
        font-size: 1rem;
        font-weight: 700;
        color: #1e293b;
        margin: 0 0 5px;
    }
    .visit-details p {
        margin: 0;
        color: #64748b;
        font-size: 0.85rem;
    }
    .visit-status {
        padding: 4px 10px;
        border-radius: 20px;
        font-size: 0.75rem;
        font-weight: 600;
        text-transform: uppercase;
    }
    .status-scheduled { background: #dbeafe; color: #1d4ed8; }
    .status-completed { background: #dcfce7; color: #15803d; }
    .status-cancelled { background: #fee2e2; color: #b91c1c; }
    
    .empty-state {
        text-align: center;
        padding: 60px 20px;
        background: #fff;
        border-radius: 16px;
        box-shadow: 0 4px 15px rgba(0,0,0,0.05);
    }
    .empty-state img {
        width: 150px;
        opacity: 0.7;
        margin-bottom: 20px;
    }
    .empty-state h5 {
        color: #1e3a8a;
        font-weight: 700;
        text-transform: uppercase;
        margin-bottom: 10px;
    }
    
    .btn-floating {
        position: fixed;
        bottom: 30px;
        right: 30px;
        border-radius: 50px;
        padding: 10px 25px;
        font-weight: 600;
        box-shadow: 0 4px 15px rgba(0,0,0,0.2);
        z-index: 1000;
    }
</style>
@stop

@section('content')
<div class="row justify-content-center">
    <div class="col-12 col-md-8 col-lg-6">
        
        <div class="nav nav-tabs-custom" role="tablist">
            <a class="nav-item nav-link active" id="walkin-tab" data-toggle="tab" href="#walkin" role="tab" aria-controls="walkin" aria-selected="true">Walk-in</a>
            <a class="nav-item nav-link" id="appointment-tab" data-toggle="tab" href="#appointment" role="tab" aria-controls="appointment" aria-selected="false">Appointment</a>
        </div>
        
        <div class="tab-content">
            <!-- WALK-IN TAB -->
            <div class="tab-pane fade show active" id="walkin" role="tabpanel">
                @forelse($walkIns as $visit)
                <div class="visit-card">
                    <div class="visit-icon"><i class="fas fa-walking"></i></div>
                    <div class="visit-details flex-grow-1">
                        <h5>{{ $visit->visitor_name }}</h5>
                        <p><i class="far fa-calendar-alt mr-1"></i> {{ $visit->created_at->format('d M Y, h:i A') }}</p>
                        <p><i class="far fa-comment-dots mr-1"></i> {{ $visit->purpose }}</p>
                    </div>
                </div>
                @empty
                <div class="empty-state">
                    <i class="fas fa-calendar-times fa-4x text-muted mb-3 opacity-50"></i>
                    <h5>No Walk-ins</h5>
                    <p class="text-muted">You have no recorded walk-in visits.</p>
                </div>
                @endforelse
            </div>
            
            <!-- APPOINTMENT TAB -->
            <div class="tab-pane fade" id="appointment" role="tabpanel">
                @forelse($appointments as $apt)
                <div class="visit-card">
                    <div class="visit-icon"><i class="far fa-calendar-check"></i></div>
                    <div class="visit-details flex-grow-1">
                        <div class="d-flex justify-content-between align-items-start">
                            <h5>{{ $apt->visitor_name }}</h5>
                            <span class="visit-status status-{{ strtolower($apt->status) }}">{{ $apt->status }}</span>
                        </div>
                        <p><i class="far fa-calendar-alt mr-1"></i> {{ \Carbon\Carbon::parse($apt->appointment_datetime)->format('d M Y, h:i A') }}</p>
                        <p><i class="far fa-comment-dots mr-1"></i> {{ $apt->purpose }}</p>
                    </div>
                </div>
                @empty
                <div class="empty-state">
                    <i class="fas fa-calendar-times fa-4x text-muted mb-3 opacity-50"></i>
                    <h5>No Appointments Are Available</h5>
                    <p class="text-muted">Please schedule an appointment to visit.</p>
                </div>
                @endforelse
            </div>
        </div>
        
    </div>
</div>

<a href="{{ route('parent.visits.create') }}" class="btn btn-primary btn-floating">
    <i class="fas fa-plus mr-1"></i> Add
</a>
@stop
