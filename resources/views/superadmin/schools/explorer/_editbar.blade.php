@php $editMode = session('explorer_edit_' . $school->id, false); @endphp
@include('superadmin.schools.explorer.edit._flash')
<div class="d-flex justify-content-between align-items-center mb-3 p-2 rounded {{ $editMode ? 'bg-warning' : 'bg-light border' }}">
    <div>
        @if($editMode)
            <i class="fas fa-unlock"></i> <strong>Edit mode ON</strong> — inserts, edits and deletes are enabled and logged.
        @else
            <i class="fas fa-lock text-muted"></i> Read-only. Enable edit mode to modify this school's data.
        @endif
    </div>
    <div class="text-nowrap">
        <a href="{{ route('superadmin.schools.explorer.history', $school->id) }}" class="btn btn-sm btn-outline-info"><i class="fas fa-history"></i> History</a>
        @if(config('app.demo_mode'))
        <button type="button" class="btn btn-sm btn-secondary" disabled title="Editing is disabled in demo mode for security">
            <i class="fas fa-lock"></i> Edit disabled in demo
        </button>
        @else
        <form action="{{ route('superadmin.schools.explorer.toggle-edit', $school->id) }}" method="POST" class="d-inline">
            @csrf
            <button type="submit" class="btn btn-sm {{ $editMode ? 'btn-secondary' : 'btn-warning' }}">
                <i class="fas fa-{{ $editMode ? 'lock' : 'unlock' }}"></i> {{ $editMode ? 'Disable edit mode' : 'Enable edit mode' }}
            </button>
        </form>
        @endif
    </div>
</div>
