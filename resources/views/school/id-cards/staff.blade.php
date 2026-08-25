@extends('adminlte::page')

@section('title', 'Staff ID Cards')

@section('content_header')@stop

@section('content')
@include('school.id-cards._header', ['activeTab' => 'staff'])
@include('school.partials._alerts')

{{-- Step 1 — who --}}
<div class="tpl-card mb-3">
    <div class="tpl-card-head">
        <div class="tpl-card-title"><i class="fas fa-filter"></i> Select Criteria</div>
    </div>
    <form action="{{ route('school.id-cards.staff') }}" method="GET" id="filter-form">
        <div class="tpl-card-body tpl-form">
            <div class="row">
                <div class="form-group col-md-4">
                    <label>Role</label>
                    <select name="role_id" class="form-control idc-select idc-filter">
                        <option value="">-- All Roles --</option>
                        @foreach($roles as $role)
                        <option value="{{ $role->id }}" {{ request('role_id') == $role->id ? 'selected' : '' }}>{{ $role->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="form-group col-md-4">
                    <label>Department</label>
                    <select name="department" class="form-control idc-select idc-filter">
                        <option value="">-- All Departments --</option>
                        @foreach($departments as $dept)
                        <option value="{{ $dept->id }}" {{ request('department') == $dept->id ? 'selected' : '' }}>{{ $dept->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="form-group col-md-4">
                    <label>Designation</label>
                    <select name="designation" class="form-control idc-select idc-filter">
                        <option value="">-- All Designations --</option>
                        @foreach($designations as $desig)
                        <option value="{{ $desig->id }}" {{ request('designation') == $desig->id ? 'selected' : '' }}>{{ $desig->name }}</option>
                        @endforeach
                    </select>
                </div>
            </div>
        </div>
        <div class="tpl-card-foot">
            <a href="{{ route('school.id-cards.staff') }}" class="btn tpl-btn-ghost"><i class="fas fa-redo mr-1"></i>Reset</a>
            <button type="submit" class="btn tpl-btn-primary"><i class="fas fa-search mr-1"></i>Search</button>
        </div>
    </form>
</div>

{{-- Step 2 — design + who exactly + print --}}
<div class="tpl-card">
    <div class="tpl-card-head">
        <div class="tpl-card-title"><i class="fas fa-id-card"></i> Print Cards</div>
        <div><span class="tpl-chip is-indigo"><span id="selected-count">0</span>&nbsp;selected</span></div>
    </div>
    <form action="{{ route('school.id-cards.staff.generate') }}" method="POST" target="_blank" id="generate-form">
        @csrf
        <div class="tpl-card-body tpl-form">
            <div class="row">
                {{-- Left: the choices --}}
                <div class="col-lg-8">
                    <div class="row">
                        <div class="form-group col-md-6">
                            <label>Card Design <span class="text-danger">*</span></label>
                            <select name="template_id" class="form-control" id="template-select">
                                <option value="">-- Select a design --</option>
                                @foreach($templates as $template)
                                @php
                                    $thumb = $template->effective_thumbnail;
                                    $size = ($template->card_width_mm && $template->card_height_mm)
                                        ? rtrim(rtrim(number_format((float) $template->card_width_mm, 1), '0'), '.')
                                          . ' × ' . rtrim(rtrim(number_format((float) $template->card_height_mm, 1), '0'), '.') . ' mm'
                                        : 'Size not set';
                                @endphp
                                <option value="{{ $template->id }}"
                                        data-w="{{ $template->card_width_mm }}"
                                        data-h="{{ $template->card_height_mm }}"
                                        data-has-back="{{ ($template->back_content || $template->back_content_json) ? 1 : 0 }}"
                                        data-thumb="{{ $thumb['url'] ?? '' }}"
                                        data-size="{{ $size }}"
                                        {{ request('template_id') == $template->id ? 'selected' : '' }}>
                                    {{ $template->name }}{{ $template->editor_type === 'fabric' ? ' ✨' : '' }}
                                </option>
                                @endforeach
                            </select>
                            @if($templates->isEmpty())
                            <small class="text-danger">
                                No staff card designs yet.
                                @can('certificates.template.manage')
                                <a href="{{ route('school.id-cards.designs') }}">Add one from Card Designs</a>.
                                @endcan
                            </small>
                            @endif
                        </div>
                        <div class="form-group col-md-6">
                            <label>Print As</label>
                            <select name="generation_mode" class="form-control">
                                <option value="id_card_grid">Sheet of cards (many per page)</option>
                                <option value="single_page">One card per page</option>
                            </select>
                        </div>
                    </div>

                    <div class="gen-switch mb-2">
                        <div class="custom-control custom-switch custom-switch-off-danger custom-switch-on-success">
                            <input type="checkbox" class="custom-control-input" id="archive_document" name="archive_document" value="1">
                            <label class="custom-control-label" for="archive_document">Archive a digital copy</label>
                        </div>
                        <small class="text-muted d-block">Saves an exact replica to the system for auditing and re-downloads.</small>
                    </div>

                    {{-- Same mm-accurate sheet/card setup as student cards --}}
                    <div class="row">
                        @include('school.certificates.generate._print_layout_panel')
                    </div>
                </div>

                {{-- Right: live preview --}}
                <div class="col-lg-4">
                    @include('school.id-cards._design_preview')
                </div>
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
                                <div title="No photo on file — the card will print with an empty photo box"
                                     style="width:32px;height:32px;border-radius:50%;background:#fef3c7;color:#b45309;display:flex;align-items:center;justify-content:center;font-weight:bold;font-size:14px;">
                                    {{ strtoupper(substr($staff->user->name ?? 'S', 0, 1)) }}
                                </div>
                                @endif
                            </td>
                            <td>
                                {{ $staff->user->name ?? 'N/A' }}
                                @unless($staff->photo)
                                <span class="badge badge-warning ml-1" style="font-size:.65rem;">no photo</span>
                                @endunless
                            </td>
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

        <div class="tpl-card-foot flex-wrap">
            <div id="idc-error" class="idc-error mr-auto" style="display:none;"></div>
            <input type="hidden" name="output_type" id="output_type" value="preview">
            {{-- Opens the preview, which builds the per-card image ZIP client-side. --}}
            <input type="hidden" name="auto_images" id="auto_images" value="0">
            <button type="submit" onclick="$('#output_type').val('preview'); $('#auto_images').val('0');" class="btn tpl-btn-ghost" id="btn-preview">
                <i class="fas fa-eye mr-1"></i>Print Preview
            </button>
            <button type="submit" onclick="$('#output_type').val('pdf');" class="btn tpl-btn-primary" id="btn-pdf">
                <i class="fas fa-file-pdf mr-1"></i>Download PDF
            </button>
            <button type="submit" onclick="$('#output_type').val('preview'); $('#auto_images').val('1');" class="btn tpl-btn-accent" id="btn-images"
                    title="For PVC/plastic card printers (Evolis, Zebra, Fargo). Opens the preview and downloads each selected card as a separate high-resolution PNG inside a ZIP.">
                <i class="fas fa-images mr-1"></i>Download as Images (ZIP)
            </button>
        </div>
    </form>
</div>
@stop

@section('css')
<style>
    .gen-switch {
        display: flex; align-items: baseline; flex-wrap: wrap; gap: 4px 12px;
        padding: 9px 12px; background: #f9fafb; border: 1px solid #f3f4f6; border-radius: 8px;
    }
    .gen-switch .custom-switch { margin-bottom: 0; }
    .idc-error {
        font-size: .82rem; font-weight: 500; color: #b91c1c;
        background: #fef2f2; border: 1px solid #fecaca; border-radius: 8px; padding: 6px 12px;
    }
    .has-idc-error .select2-selection, .has-idc-error .form-control { border-color: #dc2626 !important; }
    #print-layout-panel { padding: 0; }
    #print-layout-panel > .card { border: 1px solid var(--tpl-border) !important; box-shadow: none !important; border-radius: 10px; }
</style>
@stop

@section('js')
<script>
$(function () {
    if ($.fn.select2) {
        $('.idc-select').select2({ theme: 'bootstrap4', width: '100%' });
    }

    // Changing a filter reloads the matching staff — no second click needed.
    $('.idc-filter').on('change', function () {
        $('#filter-form')[0].submit();
    });

    // Select all / count
    $('#check-all').on('click', function () {
        $('.staff-check').prop('checked', this.checked);
        updateCount();
    });
    $(document).on('change', '.staff-check', function () {
        if (!this.checked) $('#check-all').prop('checked', false);
        if ($('.staff-check:checked').length === $('.staff-check').length) $('#check-all').prop('checked', true);
        updateCount();
    });
    function updateCount() {
        $('#selected-count').text($('.staff-check:checked').length);
    }

    // Inline validation — Select2 hides the native control, so gate submit here.
    function showError(msg) {
        var $e = $('#idc-error');
        if (!msg) { $e.hide().empty(); return; }
        $e.html('<i class="fas fa-exclamation-circle mr-1"></i>' + msg).show();
    }
    $('#template-select').on('change', function () {
        $(this).closest('.form-group').removeClass('has-idc-error');
        if ($(this).val()) showError(null);
    });
    $(document).on('change', '.staff-check', function () {
        if ($('.staff-check:checked').length) showError(null);
    });

    $('#generate-form').on('submit', function (e) {
        $('#template-select').closest('.form-group').removeClass('has-idc-error');

        if (!$('#template-select').val()) {
            e.preventDefault();
            $('#template-select').closest('.form-group').addClass('has-idc-error');
            showError('Please choose a card design before printing.');
            return false;
        }
        if ($('.staff-check:checked').length === 0) {
            e.preventDefault();
            showError('Please tick at least one staff member.');
            return false;
        }
        showError(null);
    });

    // Search + sort, but NO paging: paged-away rows are removed from the DOM and
    // their checked boxes would silently not post.
    if ($.fn.DataTable) {
        $('#staff-table').DataTable({
            paging: false,
            info: false,
            order: [[2, 'asc']],
            columnDefs: [{ orderable: false, targets: [0, 1] }]
        });
    }
});
</script>
@stop
