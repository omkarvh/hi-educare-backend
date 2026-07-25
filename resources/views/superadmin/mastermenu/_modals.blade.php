<div class="modal fade" id="addMenuItemModal" tabindex="-1" role="dialog">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <form action="{{ route('superadmin.master-menu.store') }}" method="POST">
                @csrf
                <div class="modal-header">
                    <h5 class="modal-title">Add New Menu Item</h5>
                    <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
                <div class="modal-body">
                    <div class="form-group"><label for="name">Name</label><input type="text" name="name" class="form-control" required></div>
                    <div class="form-group"><label for="icon">Icon (e.g., fas fa-fw fa-user)</label><input type="text" name="icon" class="form-control"></div>
                    <div class="form-group"><label for="route">Route (e.g., school.students.index)</label><input type="text" name="route" class="form-control"></div>
                    <div class="form-group">
                        <label for="parent_id">Parent Item (Optional)</label>
                        <select name="parent_id" class="form-control">
                            <option value="">-- None (Top Level) --</option>
                            @foreach(App\Models\MasterMenuItem::orderBy('name')->get() as $parent)
                                <option value="{{ $parent->id }}">{{ $parent->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="roles">Assign to Roles</label>
                        <select name="roles[]" class="form-control" multiple>
                            @foreach($roleNames as $role)
                                <option value="{{ $role }}">{{ ucfirst($role) }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>
                <div class="modal-footer"><button type="button" class="btn btn-secondary" data-dismiss="modal">Close</button><button type="submit" class="btn btn-primary">Save Item</button></div>
            </form>
        </div>
    </div>
</div>

<div class="modal fade" id="editMenuItemModal" tabindex="-1" role="dialog">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <form id="editMenuItemForm" method="POST">
                @csrf
                @method('PUT')
                <div class="modal-header"><h5 class="modal-title">Edit Menu Item</h5><button type="button" class="close" data-dismiss="modal"><span aria-hidden="true">&times;</span></button></div>
                <div class="modal-body">
                    <div class="form-group"><label for="edit_name">Name</label><input type="text" id="edit_name" name="name" class="form-control" required></div>
                    <div class="form-group"><label for="edit_icon">Icon</label><input type="text" id="edit_icon" name="icon" class="form-control"></div>
                    <div class="form-group"><label for="edit_route">Route</label><input type="text" id="edit_route" name="route" class="form-control"></div>
                    <div class="form-group">
                        <label for="edit_roles">Assign to Roles</label>
                        <select name="roles[]" id="edit_roles" class="form-control" multiple>
                            @foreach($roleNames as $role)
                                <option value="{{ $role }}">{{ ucfirst($role) }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>
                <div class="modal-footer"><button type="button" class="btn btn-secondary" data-dismiss="modal">Close</button><button type="submit" class="btn btn-primary">Update Item</button></div>
            </form>
        </div>
    </div>
</div>