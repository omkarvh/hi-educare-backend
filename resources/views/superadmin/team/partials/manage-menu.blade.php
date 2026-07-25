@php($block = $block ?? false)
{{-- Shared "Manage" dropdown for the team list (desktop table + mobile cards). Included with ['admin'=>, 'block'=>]. --}}
<div class="dropdown {{ $block ? '' : 'btn-group' }}">
    <button type="button"
            class="btn btn-sm btn-info dropdown-toggle shadow-sm {{ $block ? 'btn-block' : 'px-3' }}"
            data-toggle="dropdown" aria-haspopup="true">
        @if($block)<i class="fas fa-cog mr-1"></i> @endif Manage
    </button>
    <div class="dropdown-menu dropdown-menu-right shadow border-0 {{ $block ? 'w-100' : '' }}">
        <a class="dropdown-item" href="{{ route('superadmin.team.edit', $admin->id) }}">
            <i class="fas fa-edit mr-2 text-info"></i> Edit Member
        </a>
        @if($admin->id !== auth()->id())
            <div class="dropdown-divider"></div>
            @if(config('app.demo_mode'))
                <span class="dropdown-item text-muted" title="Disabled in demo mode for security" style="cursor:not-allowed;">
                    <i class="fas fa-lock mr-2"></i> Delete disabled in demo
                </span>
            @else
                <form action="{{ route('superadmin.team.destroy', $admin->id) }}" method="POST" onsubmit="return confirm('Delete this admin?')">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="dropdown-item text-danger">
                        <i class="fas fa-trash-alt mr-2"></i> Delete Member
                    </button>
                </form>
            @endif
        @endif
    </div>
</div>
