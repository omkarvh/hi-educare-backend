<div class="row">
    <div class="col-md-4">
        <div class="form-group">
            <label for="roleSelector">Select a Role to Manage Order</label>
            <select id="roleSelector" class="form-control">
                <option value="">-- Select Role --</option>
                @foreach($allRoles as $role)
                    <option value="{{ $role->id }}">{{ $role->name }}</option>
                @endforeach
            </select>
        </div>
        <button id="saveRoleOrderBtn" class="btn btn-primary" style="display: none;">
            <i class="fas fa-save"></i> Save Order for this Role
        </button>
    </div>
    <div class="col-md-8">
        <p class="text-muted">Drag and drop the top-level menu groups to set their display order for the selected role.</p>
        <ul id="role-order-list" class="list-group">
            {{-- Items will be loaded here via AJAX --}}
        </ul>
    </div>
</div>

{{-- Include CSS and JS specific to this tab --}}
@include('superadmin.mastermenu._order_js_css')