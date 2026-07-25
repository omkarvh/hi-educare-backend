{{-- Sticky context banner — rendered only while the user is pinned to a
     non-current academic session ($academicContextPinned is view-shared by
     the ApplyAcademicContext middleware, and only when a pin is active). --}}
@if(!empty($academicContextPinned ?? null) && request()->routeIs('school.*'))
    <div class="ac-context-banner d-flex align-items-center justify-content-between flex-wrap px-3 py-2">
        <div class="mr-2">
            <i class="fas fa-history mr-1"></i>
            <strong>Viewing session {{ $academicContextPinned->name }}</strong>
            @if($academicContextPinned->isClosed())
                <span class="badge badge-dark ml-1">read-only</span>
                — this session is {{ $academicContextPinned->is_locked ? 'locked' : 'archived' }}; data cannot be changed.
            @else
                — data and actions apply to that session, not the current one.
            @endif
        </div>
        <form method="POST" action="{{ route('school.academic-context.switch') }}" class="m-0">
            @csrf
            <input type="hidden" name="session_id" value="">
            <button type="submit" class="btn btn-sm btn-outline-dark ac-banner-btn">
                <i class="fas fa-undo mr-1"></i> Return to current session
            </button>
        </form>
    </div>
    <style>
        .ac-context-banner {
            position: sticky;
            top: 0;
            z-index: 1029; /* below AdminLTE modals/dropdowns (1030+), above content */
            background: #fff3cd;
            border-bottom: 2px solid #ffc107;
            color: #856404;
            font-size: 14px;
            gap: 8px;
        }
        .ac-context-banner .ac-banner-btn {
            border-color: #856404;
            color: #856404;
        }
        .ac-context-banner .ac-banner-btn:hover {
            background: #856404;
            color: #fff;
        }
    </style>
@endif
