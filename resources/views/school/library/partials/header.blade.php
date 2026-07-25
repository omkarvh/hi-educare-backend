@php
    // Pending request count for the tab badge (lightweight, school-scoped).
    $pendingRequestCount = \App\Models\LibraryBookRequest::where('school_id', auth()->user()->school_id ?? null)
        ->where('status', 'pending')
        ->count();
@endphp
<style>
    /* Google Fonts - Inter */
    @import url('https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap');

    .lib-title-area, .lib-tabs, .lib-tab, .btn-lib-primary, .btn-lib-outline {
        font-family: 'Inter', sans-serif;
    }
    
    .lib-title-area {
        margin-bottom: 20px;
    }
    
    .lib-title-area h3 {
        font-weight: 700;
        color: #0f172a;
        font-size: 1.5rem;
    }
    
    .lib-title-area p {
        color: #64748b;
        font-size: 0.9rem;
        margin-bottom: 0;
    }

    .lib-tabs {
        display: flex;
        gap: 20px;
        border-bottom: 1px solid #e2e8f0;
        margin-bottom: 25px;
    }
    
    .lib-tab {
        padding: 10px 5px;
        color: #64748b;
        font-weight: 500;
        text-decoration: none;
        position: relative;
        font-size: 0.95rem;
    }
    
    .lib-tab:hover {
        color: #0f172a;
    }
    
    .lib-tab.active {
        color: #0f172a;
        font-weight: 600;
    }
    
    .lib-tab.active::after {
        content: '';
        position: absolute;
        bottom: -1px;
        left: 0;
        right: 0;
        height: 2px;
        background-color: #0f172a;
    }
    
    .btn-lib-primary {
        background-color: #f59e0b;
        border-color: #f59e0b;
        color: #fff;
        font-weight: 600;
        border-radius: 6px;
    }
    .btn-lib-primary:hover {
        background-color: #d97706;
        border-color: #d97706;
        color: #fff;
    }

    .btn-lib-outline {
        background-color: #fff;
        border: 1px solid #e2e8f0;
        color: #0f172a;
        font-weight: 600;
        border-radius: 6px;
    }
    .btn-lib-outline:hover {
        background-color: #f8fafc;
    }
</style>

<!-- Header -->
<div class="d-flex justify-content-between align-items-center mb-2 pt-4">
    <div class="lib-title-area">
        <h3>Library Management</h3>
        <p>Real-time monitoring of campus-wide literary resources and circulation metrics.</p>
    </div>
    @if(in_array(($activeTab ?? ''), ['overview', 'books']))
    <div>
        <a href="{{ route('school.library.books.index') }}" class="btn btn-lib-outline mr-2"><i class="fas fa-file-export mr-2"></i> Export Inventory</a>
        <a href="{{ route('school.library.books.create') }}" class="btn btn-lib-primary"><i class="fas fa-plus mr-2"></i> New Acquisition</a>
    </div>
    @endif
</div>

<!-- Tabs -->
<div class="lib-tabs">
    <a href="{{ route('school.library.dashboard') }}" class="lib-tab {{ ($activeTab ?? '') == 'overview' ? 'active' : '' }}"><i class="fas fa-th-large mr-2"></i> Overview</a>
    <a href="{{ route('school.library.guide') }}" class="lib-tab {{ ($activeTab ?? '') == 'guide' ? 'active' : '' }}"><i class="fas fa-book-open mr-2"></i> Guide</a>
    <a href="{{ route('school.library.issue-return.index') }}" class="lib-tab {{ ($activeTab ?? '') == 'issue_return' ? 'active' : '' }}"><i class="fas fa-exchange-alt mr-2"></i> Issue/Return Book</a>
    <a href="{{ route('school.library.categories.index') }}" class="lib-tab {{ ($activeTab ?? '') == 'categories' ? 'active' : '' }}"><i class="fas fa-tags mr-2"></i> Categories</a>
    <a href="{{ route('school.library.books.index') }}" class="lib-tab {{ ($activeTab ?? '') == 'books' ? 'active' : '' }}"><i class="fas fa-book mr-2"></i> Manage Books</a>
    <a href="{{ route('school.library.requests.index') }}" class="lib-tab {{ ($activeTab ?? '') == 'requests' ? 'active' : '' }}">
        <i class="fas fa-inbox mr-2"></i> Book Requests
        @if(($pendingRequestCount ?? 0) > 0)
            <span class="badge badge-danger ml-1">{{ $pendingRequestCount }}</span>
        @endif
    </a>
</div>
