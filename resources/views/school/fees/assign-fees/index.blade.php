@extends('adminlte::page')
@section('plugins.Select2', true)
@section('title', 'Manage Fee Assignments')
@section('content_header')@stop

@section('content')
@include('school.fees.partials.header', ['activeTab' => 'assign-fees'])
@include('school.partials._alerts')
@if(session('info'))
<div class="alert alert-info alert-dismissible fade show"><button type="button" class="close" data-dismiss="alert">&times;</button><i class="fas fa-info-circle"></i> {{ session('info') }}</div>
@endif

<div class="d-flex flex-wrap justify-content-between align-items-center mb-3" style="gap: 8px;">
    <h3 class="m-0 text-dark font-weight-bold">Manage Fee Assignments</h3>
    <button type="button" class="btn tpl-btn-ghost" data-toggle="modal" data-target="#guideModal">
        <i class="fas fa-question-circle mr-1"></i> How Assignments Work
    </button>
</div>

{{-- Criteria --}}
<div class="tpl-card no-hover tpl-form tpl-filter mb-3">
    <form method="GET" action="{{ route('school.assign-fees.index') }}">
        <div class="tpl-card-body">
            <div class="row align-items-end">
                <div class="col-md-4 form-group">
                    <label for="class_id">@term('class')</label>
                    <select name="class_id" id="class_id" class="form-control" required>
                        <option value="">-- Select @term('class') --</option>
                        @foreach($classes as $class)
                        <option value="{{ $class->id }}" {{ request('class_id') == $class->id ? 'selected' : '' }}>{{ $class->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-4 form-group">
                    <label for="section_id">@term('section') <small class="text-muted">(Optional)</small></label>
                    <select name="section_id" id="section_id" class="form-control">
                        <option value="">-- All @terms('section') --</option>
                    </select>
                </div>
                <div class="col-md-4 form-group text-md-right">
                    <button type="submit" class="btn tpl-btn-primary"><i class="fas fa-search mr-1"></i> Retrieve Students</button>
                </div>
            </div>
        </div>
    </form>
</div>

@if($studentsCount > 0)
<form id="feeForm" action="{{ route('school.assign-fees.store') }}" method="POST">
    @csrf

    <div class="tpl-card no-hover tpl-form mb-3">
        <div class="tpl-card-head">
            <h5 class="tpl-card-title"><i class="fas fa-users"></i> Manage Students (Total: {{ $studentsCount }})</h5>
            <div class="btn-group btn-group-toggle shadow-sm" data-toggle="buttons">
                <label class="btn btn-sm btn-success active font-weight-bold">
                    <input type="radio" name="action_mode" id="mode_assign" value="assign" checked>
                    <i class="fas fa-plus-circle mr-1"></i> Assign Mode
                </label>
                <label class="btn btn-sm btn-danger font-weight-bold">
                    <input type="radio" name="action_mode" id="mode_unassign" value="unassign">
                    <i class="fas fa-trash-alt mr-1"></i> Unassign Mode
                </label>
            </div>
        </div>
        <div class="tpl-card-body">
            <div class="row">
                <div class="form-group col-md-6 mb-2">
                    <label for="fee_group_id">Fee Group <span class="text-danger">*</span></label>
                    <select name="fee_group_id" id="fee_group_id" class="form-control" required>
                        <option value="">-- Select Fee Group --</option>
                        @foreach($feeGroups as $group)
                        <option value="{{ $group->id }}">{{ $group->name }} (Total: {{ school_currency_symbol(Auth::user()->school ?? null) }}{{ number_format($group->feeTypes->sum('pivot.amount'), 2) }})</option>
                        @endforeach
                    </select>
                </div>
                <div class="form-group col-md-6 mb-2" id="demand_date_div">
                    <label for="demand_date">Demand Date <small class="text-info font-weight-bold">(Show To Parents On)</small></label>
                    <input type="date" name="demand_date" class="form-control" value="{{ date('Y-m-d') }}">
                    <small class="text-muted"><i class="fas fa-info-circle"></i> If set into the future, parents will not see this fee until this exact date arrives.</small>
                </div>
            </div>

            <div class="tpl-banner is-warning mb-0" id="unassign-warning" style="display:none;">
                <strong><i class="fas fa-exclamation-triangle mr-1"></i> Crucial Warning for Unassigning</strong><br>
                <small>You can only unassign a Fee Group from a student if they have <strong>NOT</strong> made any payments yet. If even {{ school_currency_symbol(Auth::user()->school ?? null) }}1 has been logged against this group, it is permanently locked to preserve accounting integrity.</small>
            </div>
        </div>
    </div>

    {{-- Students table --}}
    <table class="table tpl-table w-100" id="assign-fees-table">
        <thead>
            <tr>
                <th style="width: 50px;" class="text-center"><input type="checkbox" id="check-all"></th>
                <th>Admission No</th>
                <th>Roll No</th>
                <th>Student Name</th>
                <th class="text-center">Status</th>
            </tr>
        </thead>
    </table>

    <div class="text-right mt-3 mb-4">
        <button type="submit" id="submit-btn" class="btn btn-success btn-lg px-5 shadow-sm">
            <i class="fas fa-save mr-2"></i> Assign Fees Now
        </button>
    </div>
</form>
@endif

<!-- Documentation Modal -->
<div class="modal fade" id="guideModal" tabindex="-1" role="dialog" aria-hidden="true">
  <div class="modal-dialog modal-lg" role="document">
    <div class="modal-content shadow-lg border-0">
      <div class="modal-header bg-dark text-white">
        <h5 class="modal-title font-weight-bold"><i class="fas fa-graduation-cap text-info mr-2"></i> Understanding Fee Assignments</h5>
        <button type="button" class="close text-white" data-dismiss="modal" aria-label="Close">
          <span aria-hidden="true">&times;</span>
        </button>
      </div>
      <div class="modal-body bg-light p-4">

        <p class="lead text-dark mb-4">Assigning a Fee Group attaches those specific financial charges directly to the selected students' ledgers. Here is everything you need to know about how this engine works:</p>

        <div class="row">
            <div class="col-md-6 mb-3">
                <div class="card border-info shadow-sm h-100">
                    <div class="card-body">
                        <h6 class="font-weight-bold text-info border-bottom pb-2"><i class="fas fa-eye-slash mr-2"></i> The Demand Date Advantage</h6>
                        <p class="text-sm mb-0 text-muted"><strong>Demand Date</strong> is your secret weapon. If you assign a fee today but set the Demand Date to next month, the fee is securely generated in the backend but remains <strong>completely invisible</strong> to the parents' Mobile App until that exact date arrives. This allows you to rapidly configure the whole academic year in advance without causing parents to panic over huge outstanding balances!</p>
                    </div>
                </div>
            </div>
            <div class="col-md-6 mb-3">
                <div class="card border-success shadow-sm h-100">
                    <div class="card-body">
                        <h6 class="font-weight-bold text-success border-bottom pb-2"><i class="fas fa-shield-alt mr-2"></i> Smart Duplicate Protection</h6>
                        <p class="text-sm mb-0 text-muted">Worried about double-billing a student? Don't be. The system has built-in duplicate protection. If you select a Fee Group that a student already has, their checkbox will be <strong>disabled and greyed out</strong>. You physically cannot assign the exact same Fee Group to the same student twice during an academic session.</p>
                    </div>
                </div>
            </div>
        </div>

        <div class="card border-danger shadow-sm mt-2">
            <div class="card-body bg-white">
                <h6 class="font-weight-bold text-danger border-bottom pb-2"><i class="fas fa-lock mr-2"></i> Crucial Limitation: Unassigning Fees</h6>
                <p class="text-sm mb-0 text-dark">
                    You can switch to <strong>Unassign Mode</strong> (the red toggle) to remove a Fee Group from a student.
                    <br><br>
                    <strong>HOWEVER:</strong> You can only remove it if the student has <strong>$0 / {{ school_currency_symbol(Auth::user()->school ?? null) }}0 paid</strong> against it. The absolute second a parent makes a partial or full payment towards <em>any</em> fee type inside that group, the database permanently locks the assignment. This strict rule exists to completely prevent accounting corruption and missing receipt data.
                </p>
            </div>
        </div>

      </div>
      <div class="modal-footer pb-3 border-top-0 d-flex justify-content-center">
        <button type="button" class="btn tpl-btn-primary px-5" data-dismiss="modal">I Understand</button>
      </div>
    </div>
  </div>
</div>
@stop

@section('js')
<script>
    $(document).ready(function() {
        const assignUrl = "{{ route('school.assign-fees.store') }}";
        const unassignUrl = "{{ route('school.assign-fees.remove') }}";

        // Searchable Fee Group dropdown — schools can have 100+ groups, so a
        // plain <select> is impractical to scroll. Select2 adds a type-to-filter
        // search box over the same options (name + total shown in each label).
        $('#fee_group_id').select2({
            theme: 'bootstrap4',
            width: '100%',
            placeholder: '-- Select Fee Group --',
            allowClear: true
        });

        @if($studentsCount > 0)
        var table = tplDataTable('#assign-fees-table', {
            tplTitle: '<i class="fas fa-list"></i> Students',
            tplView: false,
            processing: true,
            serverSide: true,
            pageLength: 50,
            buttons: [],
            ajax: {
                url: "{{ route('school.assign-fees.index') }}",
                data: function(d) {
                    d.class_id = "{{ request('class_id') }}";
                    d.section_id = "{{ request('section_id') }}";
                }
            },
            columns: [{
                    data: 'id',
                    name: 'id',
                    orderable: false,
                    searchable: false,
                    className: 'text-center',
                    render: function(data, type, row) {
                        return `<input type="checkbox" name="student_ids[]" class="student-checkbox" value="${data}">`;
                    }
                },
                {
                    data: 'admission_no',
                    name: 'admission_no'
                },
                {
                    data: 'roll_no',
                    name: 'roll_no'
                },
                {
                    data: 'full_name',
                    name: 'first_name'
                },
                {
                    data: 'status',
                    name: 'status',
                    orderable: false,
                    searchable: false,
                    className: 'text-center',
                    render: function(data, type, row) {
                        return `
                        <span class="badge badge-success badge-assigned" style="display: none;">Assigned</span>
                        <span class="badge badge-secondary badge-not-assigned" style="display: none;">Not Assigned</span>
                    `;
                    }
                }
            ],
            rowCallback: function(row, data) {
                updateRow(row, data);
            },
            drawCallback: function() {
                $('#check-all').prop('checked', false);
            }
        });
        @endif

        function updateRow(row, data) {
            const selectedGroupId = parseInt($('#fee_group_id').val());
            const mode = $('input[name="action_mode"]:checked').val();
            const assignedFees = data.assigned_groups || [];
            const isAssigned = selectedGroupId ? assignedFees.map(Number).includes(selectedGroupId) : false;

            const $row = $(row);
            const checkbox = $row.find('.student-checkbox');
            const badgeAssigned = $row.find('.badge-assigned');
            const badgeNotAssigned = $row.find('.badge-not-assigned');

            // 1. Update Badges
            if (!selectedGroupId) {
                badgeAssigned.hide();
                badgeNotAssigned.hide();
                checkbox.prop('disabled', true);
                return;
            }

            if (isAssigned) {
                badgeAssigned.show();
                badgeNotAssigned.hide();
            } else {
                badgeAssigned.hide();
                badgeNotAssigned.show();
            }

            // 2. Logic: Enable/Disable based on mode
            if (mode === 'assign') {
                if (isAssigned) {
                    checkbox.prop('disabled', true);
                    $row.addClass('bg-light').css('opacity', '0.7');
                } else {
                    checkbox.prop('disabled', false);
                    $row.removeClass('bg-light').css('opacity', '1');
                }
            } else {
                if (isAssigned) {
                    checkbox.prop('disabled', false);
                    $row.removeClass('bg-light').css('opacity', '1');
                } else {
                    checkbox.prop('disabled', true);
                    $row.addClass('bg-light').css('opacity', '0.7');
                }
            }
        }

        // Global UI updates (Buttons, Form Action)
        function updateUI() {
            const mode = $('input[name="action_mode"]:checked').val();

            if (mode === 'assign') {
                $('#feeForm').attr('action', assignUrl);
                $('#submit-btn').removeClass('btn-danger').addClass('btn-success').html('<i class="fas fa-plus-circle mr-1"></i> Assign Fees');
                $('#unassign-warning').hide();
                $('#demand_date_div').show();
            } else {
                $('#feeForm').attr('action', unassignUrl);
                $('#submit-btn').removeClass('btn-success').addClass('btn-danger').html('<i class="fas fa-trash mr-1"></i> Unassign Fees (Delete)');
                $('#unassign-warning').show();
                $('#demand_date_div').hide();
            }

            if (typeof table !== 'undefined') {
                table.rows().every(function() {
                    updateRow(this.node(), this.data());
                });
            }
        }

        $('#fee_group_id').on('change', updateUI);
        $('input[name="action_mode"]').on('change', updateUI);

        // --- Section dropdown AJAX (load sections when class changes) ---
        $('#class_id').change(function() {
            var classId = $(this).val();
            var sectionSelect = $('#section_id');
            sectionSelect.empty().append('<option value="">-- All @terms('section') --</option>');
            if (classId) {
                $.ajax({
                    url: '{{ url("school/get-sections") }}/' + classId,
                    type: "GET",
                    dataType: "json",
                    success: function(data) {
                        sectionSelect.empty().append('<option value="">-- All @terms('section') --</option>');
                        $.each(data, function(key, value) {
                            let currentSectionId = '{{ request("section_id") }}';
                            let isSelected = value.id == currentSectionId ? 'selected' : '';
                            sectionSelect.append(`<option value="${value.id}" ${isSelected}>${value.name}</option>`);
                        });
                    }
                });
            }
        });
        // Trigger on page load to populate sections if a class was already selected
        if ($('#class_id').val()) {
            $('#class_id').trigger('change');
        }

        // Check All Script
        $(document).on('click', '#check-all', function() {
            $('.student-checkbox:not(:disabled)').prop('checked', this.checked);
        });

        // Form Submission visual feedback
        $('#feeForm').on('submit', function() {
            if ($('.student-checkbox:checked').length === 0) {
                alert('Please select at least one student.');
                return false;
            }
            $('#submit-btn').attr('disabled', 'disabled').html('<i class="fas fa-spinner fa-spin"></i> Processing...');
        });
    });
</script>
@stop
