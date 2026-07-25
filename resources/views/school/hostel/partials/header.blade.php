<style>
    /* Google Fonts - Inter & Plus Jakarta Sans */
    @import url('https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;600;700;800&family=Inter:wght@400;500;600&display=swap');

    :root {
        --hst-primary: #0b1a3d;
        --hst-primary-light: #dbe1ff;
        --hst-accent: #ff8c00;
        --hst-accent-gradient: linear-gradient(135deg, #feb64e 0%, #ff8c00 100%);
        --hst-success: #10b981;
        --hst-success-light: #dcfce7;
        --hst-danger: #ef4444;
        --hst-danger-light: #fee2e2;
        --hst-warning: #f59e0b;
        --hst-warning-light: #fef3c7;
        --hst-text-dark: #0f172a;
        --hst-text-muted: #64748b;
        --hst-border: #e2e8f0;
        --hst-bg-card: #ffffff;
        --hst-bg-hover: #f8fafc;
    }

    .hst-title-area, .hst-tabs, .hst-tab, .btn-hst-primary, .btn-hst-outline {
        font-family: 'Inter', sans-serif;
    }
    
    .hst-title-area {
        margin-bottom: 20px;
    }
    
    .hst-title-area h3 {
        font-family: 'Plus Jakarta Sans', sans-serif;
        font-weight: 700;
        color: var(--hst-primary);
        font-size: 1.5rem;
    }
    
    .hst-title-area p {
        color: var(--hst-text-muted);
        font-size: 0.9rem;
        margin-bottom: 0;
    }

    .hst-tabs {
        display: flex;
        gap: 20px;
        border-bottom: 1px solid var(--hst-border);
        margin-bottom: 25px;
    }
    
    .hst-tab {
        padding: 10px 5px;
        color: var(--hst-text-muted);
        font-weight: 500;
        text-decoration: none;
        position: relative;
        font-size: 0.95rem;
        transition: color 0.2s;
    }
    
    .hst-tab:hover {
        color: var(--hst-primary);
    }
    
    .hst-tab.active {
        color: var(--hst-primary);
        font-weight: 600;
    }
    
    .hst-tab.active::after {
        content: '';
        position: absolute;
        bottom: -1px;
        left: 0;
        right: 0;
        height: 2px;
        background-color: var(--hst-primary);
    }
    
    .btn-hst-primary {
        background: var(--hst-accent-gradient);
        border: none;
        color: #fff;
        font-weight: 600;
        border-radius: 8px;
        box-shadow: 0 4px 6px -1px rgba(255, 140, 0, 0.2);
    }
    .btn-hst-primary:hover {
        background: var(--hst-accent);
        color: #fff;
    }

    .btn-hst-outline {
        background-color: var(--hst-bg-card);
        border: 1px solid var(--hst-border);
        color: var(--hst-primary);
        font-weight: 600;
        border-radius: 8px;
    }
    .btn-hst-outline:hover {
        background-color: var(--hst-bg-hover);
        color: var(--hst-primary);
    }
</style>

<!-- Header -->
<div class="d-flex justify-content-between align-items-center mb-2 pt-4">
    <div class="hst-title-area">
        <h3>Hostel Management</h3>
        <p>Live overview of all hostel accommodation inventory and allocations.</p>
    </div>
    @if(in_array(($activeTab ?? ''), ['rooms', 'dashboard']))
    <div>
        <a href="{{ route('school.hostel.rooms.index') }}" class="btn btn-hst-primary px-4 py-2">
            <i class="fas fa-plus mr-2"></i> Add Room
        </a>
    </div>
    @endif
</div>

<!-- Tabs -->
<div class="hst-tabs">
    <a href="{{ route('school.hostel.dashboard') }}" class="hst-tab {{ ($activeTab ?? '') == 'dashboard' ? 'active' : '' }}">
        Dashboard
    </a>
    <a href="{{ route('school.hostel.guide') }}" class="hst-tab {{ ($activeTab ?? '') == 'guide' ? 'active' : '' }}">
        Guide
    </a>
    <a href="{{ route('school.hostel.allocations.index') }}" class="hst-tab {{ ($activeTab ?? '') == 'allocations' ? 'active' : '' }}">
        Student Allocation
    </a>
    <a href="{{ route('school.hostel.rooms.index') }}" class="hst-tab {{ ($activeTab ?? '') == 'rooms' ? 'active' : '' }}">
        Manage Rooms
    </a>
    <a href="{{ route('school.hostel.room-types.index') }}" class="hst-tab {{ ($activeTab ?? '') == 'room_types' ? 'active' : '' }}">
        Room Types
    </a>
    <a href="{{ route('school.hostel.hostels.index') }}" class="hst-tab {{ ($activeTab ?? '') == 'hostels' ? 'active' : '' }}">
        Manage Hostels
    </a>
</div>
