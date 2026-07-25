@extends('adminlte::page')

@section('title', 'Generate Staff ID Card')

@section('content_header')@stop

@section('content')
@include('school.human-resource.partials.header', ['activeTab' => 'id-card'])
{{-- Filter Card --}}
<div class="tpl-card mb-3">
    <div class="tpl-card-head">
        <div class="tpl-card-title"><i class="fas fa-filter"></i> Select Criteria</div>
    </div>
    <form action="{{ route('school.staff-id-card.index') }}" method="GET">
        <div class="tpl-card-body tpl-form">
            <div class="row">
                <div class="form-group col-md-4">
                    <label>Role</label>
                    <select name="role_id" class="form-control select2">
                        <option value="">-- All Roles --</option>
                        @foreach($roles as $role)
                        <option value="{{ $role->id }}" {{ request('role_id') == $role->id ? 'selected' : '' }}>{{ $role->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="form-group col-md-4">
                    <label>Department</label>
                    <select name="department" class="form-control select2">
                        <option value="">-- All Departments --</option>
                        @foreach($departments as $dept)
                        <option value="{{ $dept->id }}" {{ request('department') == $dept->id ? 'selected' : '' }}>{{ $dept->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="form-group col-md-4">
                    <label>Designation</label>
                    <select name="designation" class="form-control select2">
                        <option value="">-- All Designations --</option>
                        @foreach($designations as $desig)
                        <option value="{{ $desig->id }}" {{ request('designation') == $desig->id ? 'selected' : '' }}>{{ $desig->name }}</option>
                        @endforeach
                    </select>
                </div>
            </div>
        </div>
        <div class="tpl-card-foot">
            <a href="{{ route('school.staff-id-card.index') }}" class="btn tpl-btn-ghost"><i class="fas fa-redo mr-1"></i>Reset</a>
            <button type="submit" class="btn tpl-btn-primary"><i class="fas fa-search mr-1"></i>Search</button>
        </div>
    </form>
</div>

{{-- Generation Card --}}
<div class="tpl-card">
    <div class="tpl-card-head">
        <div class="tpl-card-title"><i class="fas fa-id-card"></i> Staff List</div>
        <div><span class="tpl-chip is-indigo"><span id="selected-count">0</span>&nbsp;selected</span></div>
    </div>
    <form action="{{ route('school.staff-id-card.generate') }}" method="POST" target="_blank" id="generate-form">
        @csrf
        <div class="tpl-card-body tpl-form">
            <div class="row mb-3">
                <div class="form-group col-md-4">
                    <label>Select Template <span class="text-danger">*</span></label>
                    <select name="template_id" class="form-control" required id="template-select">
                        <option value="">-- Select Template --</option>
                        @foreach($templates as $template)
                        <option value="{{ $template->id }}" data-w="{{ $template->card_width_mm }}" data-h="{{ $template->card_height_mm }}" data-has-back="{{ ($template->back_content || $template->back_content_json) ? 1 : 0 }}">{{ $template->name }}{{ $template->editor_type === 'fabric' ? ' ✨' : '' }}</option>
                        @endforeach
                    </select>
                    @if($templates->isEmpty())
                    <small class="text-danger">No staff ID card templates found. Create one under Certificates → Templates with type "Staff ID Card".</small>
                    @endif
                </div>
                <div class="form-group col-md-4">
                    <label>Generation Mode</label>
                    <select name="generation_mode" class="form-control">
                        <option value="id_card_grid">ID Card Grid (Multiple per Page)</option>
                        <option value="single_page">Single Page (One per Page)</option>
                    </select>
                </div>
                <div class="form-group col-md-4">
                    <label>&nbsp;</label>
                    <div class="custom-control custom-switch custom-switch-off-danger custom-switch-on-success mt-2">
                        <input type="checkbox" class="custom-control-input" id="archive_document" name="archive_document" value="1">
                        <label class="custom-control-label" for="archive_document">Archive to System</label>
                        <small class="form-text text-muted">Save a digital copy for auditing and redownloads.</small>
                    </div>
                </div>
            </div>

            {{-- Same mm-accurate sheet/card setup as student documents --}}
            <div class="row mb-2">
                @include('school.certificates.generate._print_layout_panel')
            </div>

            <div class="table-responsive">
                <table class="table tpl-table table-sm" id="staff-table" style="width:100%">
                    <thead>
                        <tr>
                            <th width="40"><input type="checkbox" id="check-all"></th>
                            <th width="50">Photo</th>
                            <th>Name</th>
                            <th>Staff ID</th>
                            <th>Department</th>
                            <th>Designation</th>
                            <th>Phone</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($staffMembers as $staff)
                        <tr>
                            <td><input type="checkbox" name="staff_ids[]" value="{{ $staff->id }}" class="staff-check"></td>
                            <td>
                                @if($staff->photo && Storage::disk('public')->exists($staff->photo))
                                <img src="{{ \App\Support\Media::url($staff->photo) }}" class="img-circle" width="32" height="32" style="object-fit:cover;">
                                @else
                                <div style="width:32px;height:32px;border-radius:50%;background:var(--tpl-primary-soft);color:var(--tpl-primary);display:flex;align-items:center;justify-content:center;font-weight:bold;font-size:14px;">
                                    {{ strtoupper(substr($staff->user->name ?? 'S', 0, 1)) }}
                                </div>
                                @endif
                            </td>
                            <td>{{ $staff->user->name ?? 'N/A' }}</td>
                            <td><code>{{ $staff->staff_id_card ?? 'N/A' }}</code></td>
                            <td>{{ $staff->department ?? 'N/A' }}</td>
                            <td>{{ $staff->designation ?? 'N/A' }}</td>
                            <td>{{ $staff->phone ?? '-' }}</td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="7" class="text-center text-muted py-4">
                                <i class="fas fa-user-slash fa-2x mb-2 d-block"></i>
                                No staff found for the selected criteria.
                            </td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
        <div class="tpl-card-foot">
            <input type="hidden" name="output_type" id="output_type" value="preview">
            <button type="submit" onclick="$('#output_type').val('preview');" class="btn tpl-btn-ghost" id="btn-preview">
                <i class="fas fa-eye mr-1"></i>Generate Print Preview
            </button>
            <button type="submit" onclick="$('#output_type').val('pdf');" class="btn tpl-btn-primary" id="btn-pdf">
                <i class="fas fa-file-pdf mr-1"></i>Generate as PDF
            </button>
        </div>
    </form>
</div>
@stop

@section('js')
<script>
$(document).ready(function() {
    // Select All toggle
    $('#check-all').click(function() {
        $('.staff-check').prop('checked', this.checked);
        updateCount();
    });

    // Update selected count
    $(document).on('change', '.staff-check', function() {
        updateCount();
        // Uncheck "select all" if any individual is unchecked
        if (!this.checked) {
            $('#check-all').prop('checked', false);
        }
        // Check "select all" if all are checked
        if ($('.staff-check:checked').length === $('.staff-check').length) {
            $('#check-all').prop('checked', true);
        }
    });

    function updateCount() {
        var count = $('.staff-check:checked').length;
        $('#selected-count').text(count);
    }

    // Validate before submit
    $('#generate-form').on('submit', function(e) {
        if ($('.staff-check:checked').length === 0) {
            e.preventDefault();
            alert('Please select at least one staff member.');
            return false;
        }
        if (!$('#template-select').val()) {
            e.preventDefault();
            alert('Please select a template.');
            return false;
        }
    });

    // DataTable (if available)
    if ($.fn.DataTable) {
        $('#staff-table').DataTable({
            pageLength: 25,
            order: [[2, 'asc']],
            columnDefs: [
                { orderable: false, targets: [0, 1] }
            ]
        });
    }
});
</script>
@stop
