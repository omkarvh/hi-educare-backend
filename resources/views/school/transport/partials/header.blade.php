<style>
    /* Google Fonts - Inter */
    @import url('https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap');

    .ts-title-area, .ts-tabs, .ts-tab, .btn-ts-primary, .btn-ts-outline {
        font-family: 'Inter', sans-serif;
    }
    
    .ts-title-area {
        margin-bottom: 20px;
    }
    
    .ts-title-area h3 {
        font-weight: 700;
        color: #0f172a;
        font-size: 1.5rem;
    }
    
    .ts-title-area p {
        color: #64748b;
        font-size: 0.9rem;
        margin-bottom: 0;
    }

    .ts-tabs {
        display: flex;
        gap: 20px;
        border-bottom: 1px solid #e2e8f0;
        margin-bottom: 25px;
    }
    
    .ts-tab {
        padding: 10px 5px;
        color: #64748b;
        font-weight: 500;
        text-decoration: none;
        position: relative;
        font-size: 0.95rem;
    }
    
    .ts-tab:hover {
        color: #0f172a;
    }
    
    .ts-tab.active {
        color: #0f172a;
        font-weight: 600;
    }
    
    .ts-tab.active::after {
        content: '';
        position: absolute;
        bottom: -1px;
        left: 0;
        right: 0;
        height: 2px;
        background-color: #0f172a;
    }
    
    .btn-ts-primary {
        background-color: #f59e0b;
        border-color: #f59e0b;
        color: #fff;
        font-weight: 600;
        border-radius: 6px;
    }
    .btn-ts-primary:hover {
        background-color: #d97706;
        border-color: #d97706;
        color: #fff;
    }

    .btn-ts-outline {
        background-color: #fff;
        border: 1px solid #e2e8f0;
        color: #0f172a;
        font-weight: 600;
        border-radius: 6px;
    }
    .btn-ts-outline:hover {
        background-color: #f8fafc;
    }
</style>

<!-- Header -->
<div class="d-flex justify-content-between align-items-center mb-2 pt-4">
    <div class="ts-title-area">
        <h3>Transport Management</h3>
        <p>Real-time monitoring of campus-wide fleet resources and routing metrics.</p>
    </div>
    @if(in_array(($activeTab ?? ''), ['vehicles', 'dashboard']))
    <div>
        <a href="{{ route('school.transport.vehicles.create') }}" class="btn btn-ts-primary"><i class="fas fa-plus mr-2"></i> Add New Vehicle</a>
    </div>
    @endif
</div>

<!-- Tabs -->
<div class="ts-tabs">
    <a href="{{ route('school.transport.dashboard') }}" class="ts-tab {{ ($activeTab ?? '') == 'dashboard' ? 'active' : '' }}">
        <i class="fas fa-th-large mr-1"></i> Dashboard
    </a>
    <a href="{{ route('school.transport.guide') }}" class="ts-tab {{ ($activeTab ?? '') == 'guide' ? 'active' : '' }}">
        <i class="fas fa-book-open mr-1"></i> Guide
    </a>
    <a href="{{ route('school.transport.vehicles.index') }}" class="ts-tab {{ ($activeTab ?? '') == 'vehicles' ? 'active' : '' }}">
        <i class="fas fa-bus mr-1"></i> Manage Vehicles
    </a>
    <a href="{{ route('school.transport.routes.index') }}" class="ts-tab {{ ($activeTab ?? '') == 'routes' ? 'active' : '' }}">
        <i class="fas fa-road mr-1"></i> Manage Routes
    </a>
    <a href="{{ route('school.transport.tracking.index') }}" class="ts-tab {{ ($activeTab ?? '') == 'tracking' ? 'active' : '' }}">
        <i class="fas fa-map-marked-alt mr-1"></i> Live Tracking
    </a>
    <a href="{{ route('school.transport.live.index') }}" class="ts-tab {{ ($activeTab ?? '') == 'live' ? 'active' : '' }}">
        <i class="fas fa-satellite-dish mr-1"></i> Live Operations
    </a>
    {{-- Drivers sits behind its OWN permission, transport.drivers.manage —
         issuing and revoking bus credentials is a different job from editing
         routes. A transport clerk who only has transport.manage would get a 403
         from the tab, so it is not shown to them. --}}
    @can('transport.drivers.manage')
    <a href="{{ route('school.transport.drivers.index') }}" class="ts-tab {{ ($activeTab ?? '') == 'drivers' ? 'active' : '' }}">
        <i class="fas fa-id-card mr-1"></i> Drivers
    </a>
    @endcan
    <a href="{{ route('school.transport.reports.boarding') }}" class="ts-tab {{ ($activeTab ?? '') == 'boarding' ? 'active' : '' }}">
        <i class="fas fa-clipboard-list mr-1"></i> Boarding Register
    </a>
</div>
