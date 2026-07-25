@extends('adminlte::page')

@section('title', 'Set Staff Salary')

@section('content_header')@stop

@section('content')
    @include('school.human-resource.partials.header', ['activeTab' => 'salary'])
    @include('school.partials._alerts')

    <div class="tpl-card mb-3">
        <div class="tpl-card-head">
            <div class="tpl-card-title"><i class="fas fa-user-tie"></i> Select Staff Member</div>
        </div>
        <form method="GET" action="{{ route('school.staff-salary.index') }}">
            <div class="tpl-card-body tpl-form">
                <div class="form-group mb-0">
                    <label for="staff_id" class="font-weight-bold">Staff</label>
                    <select name="staff_id" class="form-control select2" onchange="this.form.submit()">
                        <option value="">-- Select Staff --</option>
                        @foreach($staffMembers as $staff)
                            <option value="{{ $staff->id }}" {{ optional($selectedStaff)->id == $staff->id ? 'selected' : '' }}>
                                {{ $staff->user->name }} ({{ $staff->designation ?? 'No Designation' }})
                            </option>
                        @endforeach
                    </select>
                </div>
            </div>
        </form>
    </div>

    @if($selectedStaff)
    <form action="{{ route('school.staff-salary.store') }}" method="POST">
        @csrf
        <input type="hidden" name="staff_id" value="{{ $selectedStaff->id }}">
        
        <div class="row">
            <div class="col-md-8">
                <div class="tpl-card mb-3">
                    <div class="tpl-card-head">
                        <div class="tpl-card-title"><i class="fas fa-wallet"></i> Salary Details for {{ $selectedStaff->user->name }}</div>
                        <a href="{{ route('school.salary-templates.index') }}" class="btn btn-sm tpl-btn-ghost">
                            <i class="fas fa-cog mr-1"></i> Manage Templates
                        </a>
                    </div>

                    <div class="tpl-card-body tpl-form">
                        <div class="row">
                            {{-- Reusable Template Loader --}}
                            <div class="col-md-6 form-group">
                                <label for="salary_template_id" class="font-weight-bold">Apply Salary Template</label>
                                <select name="salary_template_id" id="salary_template_id" class="form-control">
                                    <option value="">-- Apply Reusable Template --</option>
                                    @foreach($templates as $template)
                                        <option value="{{ $template->id }}" {{ optional($salary)->salary_template_id == $template->id ? 'selected' : '' }}>
                                            {{ $template->name }} ({{ optional(Auth::user()->school)->currency_symbol ?? '₹' }}{{ number_format($template->basic_salary) }})
                                        </option>
                                    @endforeach
                                </select>
                                <small class="form-text text-muted">Selecting a template auto-populates salary and statutory parameters instantly.</small>
                            </div>

                            {{-- Basic Salary --}}
                            <div class="col-md-6 form-group">
                                <label for="basic_salary" class="font-weight-bold">Basic Salary (<span class="currency-symbol">{{ optional(Auth::user()->school)->currency_symbol ?? '₹' }}</span>) <span class="text-danger">*</span></label>
                                <input type="number" step="0.01" name="basic_salary" id="basic_salary" class="form-control" value="{{ $salary->basic_salary ?? '' }}" required>
                                <small class="form-text text-muted">The foundational monthly pay rate for this staff.</small>
                            </div>
                        </div>
                    </div>
                </div>

                {{-- Earnings & Deductions --}}
                <div class="row">
                    <div class="col-md-6">
                        <div class="tpl-card mb-3">
                            <div class="tpl-card-head">
                                <div class="tpl-card-title"><i class="fas fa-hand-holding-usd"></i> Earnings (Allowances)</div>
                            </div>
                            <div class="tpl-card-body p-0">
                                <table class="table table-sm table-borderless mb-0">
                                    <thead>
                                        <tr>
                                            <th class="pl-3">Allowance Name</th>
                                            <th>Amount</th>
                                            <th style="width: 50px;"></th>
                                        </tr>
                                    </thead>
                                    <tbody id="earnings-body">
                                        @if($salary && $salary->earnings)
                                            @foreach($salary->earnings as $name => $amount)
                                                <tr>
                                                    <td class="pl-3"><input type="text" name="earnings[{{ $loop->index }}][name]" class="form-control form-control-sm" value="{{ $name }}" required></td>
                                                    <td><input type="number" step="0.01" name="earnings[{{ $loop->index }}][amount]" class="form-control form-control-sm" value="{{ $amount }}" required></td>
                                                    <td class="text-center"><button type="button" class="btn btn-sm btn-danger remove-row"><i class="fas fa-trash"></i></button></td>
                                                </tr>
                                            @endforeach
                                        @endif
                                    </tbody>
                                </table>
                            </div>
                            <div class="tpl-card-foot" style="justify-content:flex-start;">
                                <button type="button" class="btn btn-sm tpl-btn-ghost" id="add-earning">
                                    <i class="fas fa-plus mr-1"></i> Add Allowance
                                </button>
                            </div>
                        </div>
                    </div>

                    <div class="col-md-6">
                        <div class="tpl-card mb-3">
                            <div class="tpl-card-head">
                                <div class="tpl-card-title"><i class="fas fa-minus-circle"></i> Custom Deductions</div>
                            </div>
                            <div class="tpl-card-body p-0">
                                <table class="table table-sm table-borderless mb-0">
                                    <thead>
                                        <tr>
                                            <th class="pl-3">Deduction Name</th>
                                            <th>Amount</th>
                                            <th style="width: 50px;"></th>
                                        </tr>
                                    </thead>
                                    <tbody id="deductions-body">
                                        @if($salary && $salary->deductions)
                                            @foreach($salary->deductions as $name => $amount)
                                                <tr>
                                                    <td class="pl-3"><input type="text" name="deductions[{{ $loop->index }}][name]" class="form-control form-control-sm" value="{{ $name }}" required></td>
                                                    <td><input type="number" step="0.01" name="deductions[{{ $loop->index }}][amount]" class="form-control form-control-sm" value="{{ $amount }}" required></td>
                                                    <td class="text-center"><button type="button" class="btn btn-sm btn-danger remove-row"><i class="fas fa-trash"></i></button></td>
                                                </tr>
                                            @endforeach
                                        @endif
                                    </tbody>
                                </table>
                            </div>
                            <div class="tpl-card-foot" style="justify-content:flex-start;">
                                <button type="button" class="btn btn-sm tpl-btn-ghost" id="add-deduction">
                                    <i class="fas fa-plus mr-1"></i> Add Deduction
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            {{-- Statutory Compliance Settings --}}
            <div class="col-md-4">
                <div class="tpl-card mb-3">
                    <div class="tpl-card-head">
                        <div class="tpl-card-title"><i class="fas fa-balance-scale"></i> Statutory Override Config</div>
                    </div>
                    <div class="tpl-card-body tpl-form">
                        <!-- PF Config -->
                        <div class="form-group border-bottom pb-3 mb-3">
                            <div class="custom-control custom-switch">
                                <input type="checkbox" class="custom-control-input" id="enable_pf" name="enable_pf" value="1" {{ ($salary->enable_pf ?? true) ? 'checked' : '' }}>
                                <label class="custom-control-label font-weight-bold" for="enable_pf">Provident Fund (PF)</label>
                            </div>
                            <div class="mt-2 pl-4 {{ ($salary->enable_pf ?? true) ? '' : 'd-none' }}" id="pf_config_fields">
                                <label for="pf_rate_percentage">PF Rate (%)</label>
                                <input type="number" step="0.01" name="pf_rate_percentage" id="pf_rate_percentage" class="form-control form-control-sm" value="{{ $salary->pf_rate_percentage ?? '12.00' }}">
                                <small class="text-muted">Standard rate is 12% on Basic Salary.</small>
                            </div>
                        </div>

                        <!-- ESI Config -->
                        <div class="form-group border-bottom pb-3 mb-3">
                            <div class="custom-control custom-switch">
                                <input type="checkbox" class="custom-control-input" id="enable_esi" name="enable_esi" value="1" {{ ($salary->enable_esi ?? true) ? 'checked' : '' }}>
                                <label class="custom-control-label font-weight-bold" for="enable_esi">State Insurance (ESI)</label>
                            </div>
                            <div class="mt-2 pl-4 {{ ($salary->enable_esi ?? true) ? '' : 'd-none' }}" id="esi_config_fields">
                                <label for="esi_rate_percentage">ESI Employee Rate (%)</label>
                                <input type="number" step="0.01" name="esi_rate_percentage" id="esi_rate_percentage" class="form-control form-control-sm" value="{{ $salary->esi_rate_percentage ?? '0.75' }}">
                                <small class="text-muted">Statutory employee rate is 0.75% of Gross pay.</small>
                            </div>
                        </div>

                        <!-- Professional Tax Config -->
                        <div class="form-group border-bottom pb-3 mb-3">
                            <div class="custom-control custom-switch">
                                <input type="checkbox" class="custom-control-input" id="enable_pt" name="enable_pt" value="1" {{ ($salary->enable_pt ?? true) ? 'checked' : '' }}>
                                <label class="custom-control-label font-weight-bold" for="enable_pt">Professional Tax (PT)</label>
                            </div>
                            <div class="mt-2 pl-4 {{ ($salary->enable_pt ?? true) ? '' : 'd-none' }}" id="pt_config_fields">
                                <label for="pt_state">PT Slabs State</label>
                                <select name="pt_state" id="pt_state" class="form-control form-control-sm">
                                    <option value="Karnataka" {{ ($salary->pt_state ?? 'Maharashtra') === 'Karnataka' ? 'selected' : '' }}>Karnataka</option>
                                    <option value="Maharashtra" {{ ($salary->pt_state ?? 'Maharashtra') === 'Maharashtra' ? 'selected' : '' }}>Maharashtra</option>
                                    <option value="Telangana" {{ ($salary->pt_state ?? 'Maharashtra') === 'Telangana' ? 'selected' : '' }}>Telangana</option>
                                    <option value="Andhra_Pradesh" {{ ($salary->pt_state ?? 'Maharashtra') === 'Andhra_Pradesh' ? 'selected' : '' }}>Andhra Pradesh</option>
                                    <option value="West_Bengal" {{ ($salary->pt_state ?? 'Maharashtra') === 'West_Bengal' ? 'selected' : '' }}>West Bengal</option>
                                    <option value="Madhya_Pradesh" {{ ($salary->pt_state ?? 'Maharashtra') === 'Madhya_Pradesh' ? 'selected' : '' }}>Madhya Pradesh</option>
                                    <option value="Gujarat" {{ ($salary->pt_state ?? 'Maharashtra') === 'Gujarat' ? 'selected' : '' }}>Gujarat</option>
                                    <option value="Custom" {{ ($salary->pt_state ?? 'Maharashtra') === 'Custom' ? 'selected' : '' }}>Custom / Other State</option>
                                </select>
                                <small class="text-muted mb-2 d-block">Deducted according to state's gross salary slab.</small>

                                <div class="mt-2 {{ ($salary->pt_state ?? '') === 'Custom' ? '' : 'd-none' }}" id="pt_custom_amount_container">
                                    <label for="pt_amount" class="text-xs">Custom PT Monthly Amount (₹)</label>
                                    <input type="number" name="pt_amount" id="pt_amount" class="form-control form-control-sm" step="0.01" min="0" value="{{ $salary->pt_amount ?? '0.00' }}">
                                    <small class="text-muted">Enter a flat monthly professional tax deduction amount.</small>
                                </div>
                            </div>
                        </div>

                        <!-- TDS Config -->
                        <div class="form-group">
                            <div class="custom-control custom-switch">
                                <input type="checkbox" class="custom-control-input" id="enable_tds" name="enable_tds" value="1" {{ ($salary->enable_tds ?? false) ? 'checked' : '' }}>
                                <label class="custom-control-label font-weight-bold" for="enable_tds">Income Tax (TDS)</label>
                            </div>
                            <div class="mt-2 pl-4 {{ ($salary->enable_tds ?? false) ? '' : 'd-none' }}" id="tds_config_fields">
                                <label for="tds_deduction_amount">Monthly TDS Amount ({{ optional(Auth::user()->school)->currency_symbol ?? '₹' }})</label>
                                <input type="number" step="0.01" name="tds_deduction_amount" id="tds_deduction_amount" class="form-control form-control-sm" value="{{ $salary->tds_deduction_amount ?? '0.00' }}">
                                <small class="text-muted">Fixed monthly advance income tax deduction.</small>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="tpl-card mt-3">
                    <div class="tpl-card-body">
                        <button type="submit" class="btn tpl-btn-primary btn-block">
                            <i class="fas fa-save mr-1"></i> Save Salary Structure
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </form>
    @endif
@stop

@section('js')
<script>
$(document).ready(function() {
    let earning_row_count = {{ $salary && is_array($salary->earnings) ? count($salary->earnings) : 0 }};
    let deduction_row_count = {{ $salary && is_array($salary->deductions) ? count($salary->deductions) : 0 }};

    // Toggle PF Config Fields
    $('#enable_pf').change(function() {
        if(this.checked) {
            $('#pf_config_fields').removeClass('d-none');
        } else {
            $('#pf_config_fields').addClass('d-none');
        }
    });

    // Toggle ESI Config Fields
    $('#enable_esi').change(function() {
        if(this.checked) {
            $('#esi_config_fields').removeClass('d-none');
        } else {
            $('#esi_config_fields').addClass('d-none');
        }
    });

    // Toggle PT Config Fields
    $('#enable_pt').change(function() {
        if(this.checked) {
            $('#pt_config_fields').removeClass('d-none');
        } else {
            $('#pt_config_fields').addClass('d-none');
        }
    });

    // Toggle Custom PT Amount Fields
    $('#pt_state').change(function() {
        if ($(this).val() === 'Custom') {
            $('#pt_custom_amount_container').removeClass('d-none');
        } else {
            $('#pt_custom_amount_container').addClass('d-none');
        }
    });

    // Toggle TDS Config Fields
    $('#enable_tds').change(function() {
        if(this.checked) {
            $('#tds_config_fields').removeClass('d-none');
        } else {
            $('#tds_config_fields').addClass('d-none');
        }
    });

    // Add Earning Row
    $('#add-earning').click(function() {
        let index = earning_row_count++;
        let row = `
            <tr>
                <td class="pl-3"><input type="text" name="earnings[${index}][name]" class="form-control form-control-sm" required></td>
                <td><input type="number" step="0.01" name="earnings[${index}][amount]" class="form-control form-control-sm" required></td>
                <td class="text-center"><button type="button" class="btn btn-sm btn-danger remove-row"><i class="fas fa-trash"></i></button></td>
            </tr>`;
        $('#earnings-body').append(row);
    });

    // Add Deduction Row
    $('#add-deduction').click(function() {
        let index = deduction_row_count++;
        let row = `
            <tr>
                <td class="pl-3"><input type="text" name="deductions[${index}][name]" class="form-control form-control-sm" required></td>
                <td><input type="number" step="0.01" name="deductions[${index}][amount]" class="form-control form-control-sm" required></td>
                <td class="text-center"><button type="button" class="btn btn-sm btn-danger remove-row"><i class="fas fa-trash"></i></button></td>
            </tr>`;
        $('#deductions-body').append(row);
    });

    // Remove dynamic row
    $(document).on('click', '.remove-row', function() {
        $(this).closest('tr').remove();
    });

    // Template selection change AJAX pre-filling
    $('#salary_template_id').change(function() {
        let templateId = $(this).val();
        if (!templateId) return;

        $.ajax({
            url: `/school/salary-templates/${templateId}/json`,
            method: 'GET',
            success: function(template) {
                // Pre-fill basic salary
                $('#basic_salary').val(template.basic_salary);

                // Clear and rebuild earnings table
                $('#earnings-body').empty();
                earning_row_count = 0;
                if (template.earnings) {
                    Object.entries(template.earnings).forEach(([name, amount]) => {
                        let index = earning_row_count++;
                        let row = `
                            <tr>
                                <td class="pl-3"><input type="text" name="earnings[${index}][name]" class="form-control form-control-sm" value="${name}" required></td>
                                <td><input type="number" step="0.01" name="earnings[${index}][amount]" class="form-control form-control-sm" value="${amount}" required></td>
                                <td class="text-center"><button type="button" class="btn btn-sm btn-danger remove-row"><i class="fas fa-trash"></i></button></td>
                            </tr>`;
                        $('#earnings-body').append(row);
                    });
                }

                // Clear and rebuild deductions table
                $('#deductions-body').empty();
                deduction_row_count = 0;
                if (template.deductions) {
                    Object.entries(template.deductions).forEach(([name, amount]) => {
                        let index = deduction_row_count++;
                        let row = `
                            <tr>
                                <td class="pl-3"><input type="text" name="deductions[${index}][name]" class="form-control form-control-sm" value="${name}" required></td>
                                <td><input type="number" step="0.01" name="deductions[${index}][amount]" class="form-control form-control-sm" value="${amount}" required></td>
                                <td class="text-center"><button type="button" class="btn btn-sm btn-danger remove-row"><i class="fas fa-trash"></i></button></td>
                            </tr>`;
                        $('#deductions-body').append(row);
                    });
                }

                // Statutory settings toggles pre-filling
                $('#enable_pf').prop('checked', template.enable_pf).trigger('change');
                $('#pf_rate_percentage').val(template.pf_rate_percentage);

                $('#enable_esi').prop('checked', template.enable_esi).trigger('change');
                $('#esi_rate_percentage').val(template.esi_rate_percentage);

                $('#enable_pt').prop('checked', template.enable_pt).trigger('change');
                $('#pt_state').val(template.pt_state).trigger('change');
                $('#pt_amount').val(template.pt_amount || '0.00');

                $('#enable_tds').prop('checked', template.enable_tds).trigger('change');
                $('#tds_deduction_amount').val(template.tds_deduction_amount);
            },
            error: function(xhr) {
                console.error("Failed to load salary template data", xhr);
            }
        });
    });
});
</script>
@stop