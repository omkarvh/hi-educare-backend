{{-- Academic session indicator + switcher (topbar, school panel only).
     Dark-launched behind config('features.academic_context').
     - Every school user sees the effective session label (the indicator).
     - Only holders of `academics.session.switch` get the dropdown.
     - Pinned state renders amber so it is impossible to miss. --}}
@if(config('features.academic_context') && auth()->check() && auth()->user()->school_id && request()->routeIs('school.*'))
    @php
        // Resolve display data defensively: this partial must never 500 a page.
        $acEffective = null;
        $acPinnedNow = false;
        try {
            $acPinnedNow = \App\Support\AcademicContext::getSessionId() !== null;
            $acEffective = app(\App\Services\Academic\AcademicYearService::class)->currentOrNull();
        } catch (\Throwable $e) {
            $acEffective = null;
        }
    @endphp

    @if($acEffective)
        <li class="nav-item dropdown" id="ac-session-switcher">
            @can('academics.session.switch')
                <a class="nav-link {{ $acPinnedNow ? 'ac-pinned-link' : '' }}" data-toggle="dropdown" href="#"
                   title="Academic session — click to switch">
                    <i class="far fa-calendar-alt"></i>
                    <span class="d-none d-sm-inline ml-1">{{ $acEffective->displayShortLabel() }}</span>
                    @if($acPinnedNow)
                        <span class="badge badge-warning ml-1">viewing</span>
                    @endif
                    <i class="fas fa-angle-down ml-1" style="font-size: 11px;"></i>
                </a>
                <div class="dropdown-menu dropdown-menu-right" style="min-width: 260px;">
                    <span class="dropdown-header">Academic Session</span>
                    @php
                        $acSessions = collect();
                        try {
                            $acSessions = \App\Models\AcademicSession::ordered()->get();
                        } catch (\Throwable $e) {
                            $acSessions = collect();
                        }
                    @endphp
                    @foreach($acSessions as $acS)
                        <form method="POST" action="{{ route('school.academic-context.switch') }}" class="m-0">
                            @csrf
                            <input type="hidden" name="session_id" value="{{ $acS->id }}">
                            <button type="submit"
                                    class="dropdown-item d-flex align-items-center justify-content-between {{ $acS->id === $acEffective->id ? 'active' : '' }}">
                                <span class="text-truncate mr-2">{{ $acS->name }}</span>
                                <span class="text-nowrap">
                                    @if($acS->is_current)
                                        <span class="badge badge-success">Current</span>
                                    @endif
                                    @if($acS->status === \App\Models\AcademicSession::STATUS_ARCHIVED)
                                        <span class="badge badge-secondary">Archived</span>
                                    @elseif($acS->is_locked)
                                        <span class="badge badge-dark">Locked</span>
                                    @elseif($acS->status === \App\Models\AcademicSession::STATUS_UPCOMING)
                                        <span class="badge badge-info">Upcoming</span>
                                    @endif
                                </span>
                            </button>
                        </form>
                    @endforeach
                    @if($acPinnedNow)
                        <div class="dropdown-divider"></div>
                        <form method="POST" action="{{ route('school.academic-context.switch') }}" class="m-0">
                            @csrf
                            <input type="hidden" name="session_id" value="">
                            <button type="submit" class="dropdown-item text-primary">
                                <i class="fas fa-undo mr-1"></i> Back to current session
                            </button>
                        </form>
                    @endif
                </div>
            @else
                {{-- No switch permission: pure indicator, no dropdown. --}}
                <span class="nav-link" title="Academic session" style="cursor: default;">
                    <i class="far fa-calendar-alt"></i>
                    <span class="d-none d-sm-inline ml-1">{{ $acEffective->displayShortLabel() }}</span>
                </span>
            @endcan
        </li>
        @if($acPinnedNow)
            <style>
                #ac-session-switcher .ac-pinned-link {
                    background: #fff3cd;
                    border-radius: 6px;
                    color: #856404 !important;
                    font-weight: 600;
                }
            </style>
        @endif
    @endif
@endif
