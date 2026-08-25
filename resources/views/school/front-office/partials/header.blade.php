<style>
    /* Google Fonts - Inter */
    @import url('https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap');

    .front-title-area, .front-tabs, .front-tab, .btn-front-primary, .btn-front-outline {
        font-family: 'Inter', sans-serif;
    }
    
    .front-title-area {
        margin-bottom: 20px;
    }
    
    .front-title-area h3 {
        font-weight: 700;
        color: #0f172a;
        font-size: 1.5rem;
    }
    
    .front-title-area p {
        color: #64748b;
        font-size: 0.9rem;
        margin-bottom: 0;
    }

    .front-tabs {
        display: flex;
        gap: 8px;
        border-bottom: 1px solid #e2e8f0;
        margin-bottom: 25px;
        overflow-x: auto;
        -webkit-overflow-scrolling: touch;
        scrollbar-width: none;
        flex-wrap: nowrap;
    }
    .front-tabs::-webkit-scrollbar { display: none; }
    
    .front-tab {
        padding: 10px 5px;
        color: #64748b;
        font-weight: 500;
        text-decoration: none;
        position: relative;
        font-size: 0.9rem;
        white-space: nowrap;
    }
    
    .front-tab:hover {
        color: #0f172a;
        text-decoration: none;
    }
    
    .front-tab.active {
        color: #0f172a;
        font-weight: 600;
    }
    
    .front-tab.active::after {
        content: '';
        position: absolute;
        bottom: -1px;
        left: 0;
        right: 0;
        height: 2px;
        background-color: #0f172a;
    }
    
    .btn-front-primary {
        background-color: #f59e0b; /* Changed from blue to match academic orange for primary action if desired, or keep blue */
        border-color: #f59e0b;
        color: #fff;
        font-weight: 600;
        border-radius: 6px;
    }
    .btn-front-primary:hover {
        background-color: #d97706;
        border-color: #d97706;
        color: #fff;
    }

    .btn-front-outline {
        background-color: #fcfbf9;
        border: 1px solid #eae7e1;
        color: #0f172a;
        font-weight: 600;
        border-radius: 6px;
    }
    .btn-front-outline:hover {
        background-color: #f8fafc;
    }
</style>

<!-- Header -->
<div class="d-flex justify-content-between align-items-center mb-2 pt-4">
    <div class="front-title-area">
        <h3>Front Office Management</h3>
        <p>Digitize reception activities, manage admission enquiries, and track visitor logs.</p>
    </div>
    @if(($activeTab ?? '') == 'admission-enquiries' || ($activeTab ?? '') == 'dashboard')
    <div>
        <a href="{{ route('school.front-office.admission-enquiries.create') }}" class="btn tpl-btn-primary btn-sm d-md-none"><i class="fas fa-plus"></i></a>
        <a href="{{ route('school.front-office.admission-enquiries.create') }}" class="btn tpl-btn-primary d-none d-md-inline-block"><i class="fas fa-plus mr-2"></i> Add New Enquiry</a>
    </div>
    @elseif(($activeTab ?? '') == 'visitor-logs')
    <div>
        <a href="{{ route('school.front-office.visitor-logs.create') }}" class="btn tpl-btn-primary d-none d-md-inline-block"><i class="fas fa-plus mr-2"></i> New Visitor</a>
    </div>
    @elseif(($activeTab ?? '') == 'gate-passes')
    <div>
        @can('frontoffice.gatepass.verify')
        <a href="{{ route('school.front-office.gate-passes.gate') }}" target="_blank" class="btn tpl-btn-ghost d-none d-md-inline-block mr-1"><i class="fas fa-qrcode mr-2"></i> Gate Terminal</a>
        @endcan
        @can('frontoffice.gatepass.manage')
        <a href="{{ route('school.front-office.gate-passes.create') }}" class="btn tpl-btn-primary d-none d-md-inline-block"><i class="fas fa-plus mr-2"></i> Issue Gate Pass</a>
        <a href="{{ route('school.front-office.gate-passes.create') }}" class="btn tpl-btn-primary btn-sm d-md-none"><i class="fas fa-plus"></i></a>
        @endcan
    </div>
    @elseif(($activeTab ?? '') == 'campus-workers')
    <div>
        @can('frontoffice.worker.view')
        <a href="{{ route('school.front-office.campus-workers.logs') }}" class="btn tpl-btn-ghost d-none d-md-inline-block mr-1"><i class="fas fa-clipboard-list mr-2"></i> In/Out Log</a>
        @endcan
        @can('frontoffice.worker.manage')
        <a href="{{ route('school.front-office.campus-workers.create') }}" class="btn tpl-btn-primary d-none d-md-inline-block"><i class="fas fa-plus mr-2"></i> Register Worker</a>
        <a href="{{ route('school.front-office.campus-workers.create') }}" class="btn tpl-btn-primary btn-sm d-md-none"><i class="fas fa-plus"></i></a>
        @endcan
    </div>
    @elseif(($activeTab ?? '') == 'complaints')
    <div>
        <a href="{{ route('school.front-office.complaints.create') }}" class="btn tpl-btn-primary d-none d-md-inline-block"><i class="fas fa-plus mr-2"></i> Log Complaint</a>
    </div>
    @elseif(($activeTab ?? '') == 'postal-records')
    <div>
        <a href="{{ route('school.front-office.postal-records.create') }}" class="btn tpl-btn-primary d-none d-md-inline-block"><i class="fas fa-plus mr-2"></i> Add Record</a>
    </div>
    @endif
</div>

<!-- Tabs -->
<div class="front-tabs">
    @can('frontoffice.dashboard.view')
    <a href="{{ route('school.front-office.dashboard') }}" class="front-tab {{ ($activeTab ?? '') == 'dashboard' ? 'active' : '' }}">
        <i class="fas fa-desktop mr-1"></i> Dashboard
    </a>
    <a href="{{ route('school.front-office.guide') }}" class="front-tab {{ ($activeTab ?? '') == 'guide' ? 'active' : '' }}">
        <i class="fas fa-book-open mr-1"></i> Guide
    </a>
    @endcan
    @can('frontoffice.enquiry.manage')
    <a href="{{ route('school.front-office.admission-enquiries.index') }}" class="front-tab {{ ($activeTab ?? '') == 'admission-enquiries' ? 'active' : '' }}">
        <i class="fas fa-user-tie mr-1"></i> Admission Enquiries
    </a>
    @endcan
    @can('frontoffice.visitor.manage')
    <a href="{{ route('school.front-office.visitor-logs.index') }}" class="front-tab {{ ($activeTab ?? '') == 'visitor-logs' ? 'active' : '' }}">
        <i class="fas fa-book mr-1"></i> Visitor Book
    </a>
    @endcan
    @can('frontoffice.gatepass.view')
    <a href="{{ route('school.front-office.gate-passes.index') }}" class="front-tab {{ ($activeTab ?? '') == 'gate-passes' ? 'active' : '' }}">
        <i class="fas fa-door-open mr-1"></i> Gate Passes
    </a>
    @endcan
    @can('frontoffice.worker.view')
    <a href="{{ route('school.front-office.campus-workers.index') }}" class="front-tab {{ ($activeTab ?? '') == 'campus-workers' ? 'active' : '' }}">
        <i class="fas fa-hard-hat mr-1"></i> Campus Workers
    </a>
    @endcan
    @can('frontoffice.complaint.manage')
    <a href="{{ route('school.front-office.complaints.index') }}" class="front-tab {{ ($activeTab ?? '') == 'complaints' ? 'active' : '' }}">
        <i class="fas fa-exclamation-circle mr-1"></i> Complaints
    </a>
    @endcan
    @can('frontoffice.postal.manage')
    <a href="{{ route('school.front-office.postal-records.index') }}" class="front-tab {{ ($activeTab ?? '') == 'postal-records' ? 'active' : '' }}">
        <i class="fas fa-mail-bulk mr-1"></i> Postal Records
    </a>
    @endcan
</div>
