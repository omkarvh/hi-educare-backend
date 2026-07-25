@php($block = $block ?? false)
{{-- Shared "Manage" dropdown for the schools list (desktop table + mobile cards). Included with ['school'=>, 'block'=>]. --}}
<div class="dropdown {{ $block ? '' : 'btn-group' }}">
    <button type="button"
            class="btn btn-sm btn-info dropdown-toggle shadow-sm {{ $block ? 'btn-block' : 'px-3' }}"
            data-toggle="dropdown" aria-haspopup="true">
        @if($block)<i class="fas fa-cog mr-1"></i> @endif Manage
    </button>
    <div class="dropdown-menu dropdown-menu-right shadow border-0 {{ $block ? 'w-100' : '' }}">
        <a class="dropdown-item" href="{{ route('superadmin.schools.analytics', $school->id) }}">
            <i class="fas fa-chart-line mr-2 text-primary"></i> Analytics
        </a>
        {{-- Raw-table and backup/restore access is platform tooling: both routes
             sit behind 'root_admin', so for a Group/Branch admin these were dead
             links that only led to an access-denied redirect. --}}
        @if(!auth()->user()->is_restricted_admin)
            <a class="dropdown-item" href="{{ route('superadmin.schools.backups', $school->id) }}">
                <i class="fas fa-database mr-2 text-secondary"></i> Backups
            </a>
            <a class="dropdown-item" href="{{ route('superadmin.schools.explorer.index', $school->id) }}">
                <i class="fas fa-table mr-2 text-success"></i> Data Explorer
            </a>
        @endif
        <div class="dropdown-divider"></div>
        <form action="{{ route('superadmin.schools.impersonate', $school->id) }}" method="POST" target="_blank">
            @csrf
            <button type="submit" class="dropdown-item">
                <i class="fas fa-sign-in-alt mr-2 text-dark"></i> Login to Dashboard
            </button>
        </form>
        <a class="dropdown-item" href="{{ route('superadmin.schools.edit', $school->id) }}">
            <i class="fas fa-edit mr-2 text-info"></i> Edit Settings
        </a>
        @if(!auth()->user()->is_restricted_admin)
            <div class="dropdown-divider"></div>
            <form action="{{ route('superadmin.schools.regenerate-password', $school->id) }}" method="POST">
                @csrf
                <button type="submit" class="dropdown-item text-warning" onclick="return confirm('Regenerate password?')">
                    <i class="fas fa-key mr-2"></i> Security Reset
                </button>
            </form>
            <div class="dropdown-divider"></div>
            <a class="dropdown-item text-danger" href="{{ route('superadmin.schools.terminate', $school->id) }}">
                <i class="fas fa-trash-alt mr-2"></i> Terminate Account
            </a>
        @endif
    </div>
</div>
