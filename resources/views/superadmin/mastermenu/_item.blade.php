<li class="dd-item" data-id="{{ $item->id }}">
    <div class="dd-handle">
        <div class="item-details">
            <div class="item-info">
                <span class="item-name"><i class="{{ $item->icon }}"></i> {{ $item->name }}</span>
                <div class="item-route">{{ $item->route ?? ' (Group)' }}</div>
                <div class="role-tags">
                    @foreach($item->roles->unique('name') as $role)
                        <span class="badge bg-secondary">{{ $role->name }}</span>
                    @endforeach
                </div>
            </div>
            <div class="item-actions">
                <button class="btn btn-xs btn-info edit-item-btn"
                        data-item='{{ json_encode($item) }}'
                        data-roles='{{ json_encode($item->roles->pluck("name")) }}'>
                    <i class="fas fa-edit"></i> Edit
                </button>
                <form action="{{ route('superadmin.master-menu.destroy', $item->id) }}" method="POST" class="d-inline">
                    @csrf
                    @method('DELETE')
                    <button type="button" class="btn btn-xs btn-danger delete-item-btn">
                        <i class="fas fa-trash"></i> Delete
                    </button>
                </form>
            </div>
        </div>
    </div>
    @if ($item->children->isNotEmpty())
        <ol class="dd-list">
            @foreach ($item->children as $child)
                @include('superadmin.mastermenu._item', ['item' => $child])
            @endforeach
        </ol>
    @endif
</li>