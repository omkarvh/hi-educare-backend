@php($block = $block ?? false)
{{-- Shared "Manage" dropdown for the plans list (desktop table + mobile cards). Included with ['plan'=>, 'block'=>]. --}}
<div class="dropdown {{ $block ? '' : 'btn-group' }}">
    <button type="button"
            class="btn btn-sm btn-info dropdown-toggle shadow-sm {{ $block ? 'btn-block' : 'px-3' }}"
            data-toggle="dropdown" aria-haspopup="true">
        @if($block)<i class="fas fa-cog mr-1"></i> @endif Manage
    </button>
    <div class="dropdown-menu dropdown-menu-right shadow border-0 {{ $block ? 'w-100' : '' }}">
        <a class="dropdown-item" href="{{ route('superadmin.plans.edit', $plan->id) }}">
            <i class="fas fa-edit mr-2 text-info"></i> Edit Plan
        </a>
        <div class="dropdown-divider"></div>
        @if(config('app.demo_mode'))
        <span class="dropdown-item text-muted" title="Disabled in demo mode for security" style="cursor:not-allowed;">
            <i class="fas fa-lock mr-2"></i> Delete disabled in demo
        </span>
        @else
        <form action="{{ route('superadmin.plans.destroy', $plan->id) }}" method="POST">
            @csrf
            @method('DELETE')
            <button type="submit" class="dropdown-item text-danger" onclick="return confirm('Are you sure you want to delete this plan?')">
                <i class="fas fa-trash-alt mr-2"></i> Delete Plan
            </button>
        </form>
        @endif
    </div>
</div>
