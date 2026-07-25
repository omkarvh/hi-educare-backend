@extends('adminlte::page')

@section('title', 'Edit Salary Template')

@section('content_header')
    <h1 class="text-dark">Edit Salary Template</h1>
@stop

@section('content')
    @include('school.partials._alerts')

    <form action="{{ route('school.salary-templates.update', $salaryTemplate->id) }}" method="POST">
        @csrf
        @method('PUT')
        <div class="row">
            <div class="col-md-8">
                {{-- Base Details --}}
                <div class="tpl-card mb-3">
                    <div class="tpl-card-head">
                        <div class="tpl-card-title"><i class="fas fa-edit"></i> Basic Template Details</div>
                    </div>
                    <div class="tpl-card-body tpl-form">
                        <div class="row">
                            <div class="col-md-6 form-group">
                                <label for="name" class="font-weight-bold">Template Name <span class="text-danger">*</span></label>
                                <input type="text" name="name" id="name" class="form-control" placeholder="e.g. Senior Teacher Grade 1" value="{{ $salaryTemplate->name }}" required>
                                <small class="form-text text-muted">A clear name that describes this designation salary package.</small>
                            </div>
                            <div class="col-md-6 form-group">
                                <label for="basic_salary" class="font-weight-bold">Basic Salary (<span class="currency-symbol">{{ optional(Auth::user()->school)->currency_symbol ?? '₹' }}</span>) <span class="text-danger">*</span></label>
                                <input type="number" step="0.01" name="basic_salary" id="basic_salary" class="form-control" placeholder="e.g. 35000" value="{{ $salaryTemplate->basic_salary }}" required>
                                <small class="form-text text-muted">Standard baseline monthly pay for this grade.</small>
                            </div>
                        </div>
                    </div>
                </div>

                {{-- Earnings & Deductions Grids --}}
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
                                        @if($salaryTemplate->earnings)
                                            @foreach($salaryTemplate->earnings as $name => $amount)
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
                                <div class="tpl-card-title"><i class="fas fa-minus-circle"></i> Fixed Deductions</div>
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
                                        @if($salaryTemplate->deductions)
                                            @foreach($salaryTemplate->deductions as $name => $amount)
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

            {{-- Statutory Compliance Sidebar --}}
            <div class="col-md-4">
                <div class="tpl-card mb-3">
                    <div class="tpl-card-head">
                        <div class="tpl-card-title"><i class="fas fa-balance-scale"></i> Indian Statutory Configs</div>
                    </div>
                    <div class="tpl-card-body tpl-form">
                        <!-- PF Config -->
                        <div class="form-group border-bottom pb-3 mb-3">
                            <div class="custom-control custom-switch">
                                <input type="checkbox" class="custom-control-input" id="enable_pf" name="enable_pf" value="1" {{ $salaryTemplate->enable_pf ? 'checked' : '' }}>
                                <label class="custom-control-label font-weight-bold" for="enable_pf">Provident Fund (PF)</label>
                            </div>
                            <div class="mt-2 pl-4 {{ $salaryTemplate->enable_pf ? '' : 'd-none' }}" id="pf_config_fields">
                                <label for="pf_rate_percentage">PF Rate (%)</label>
                                <input type="number" step="0.01" name="pf_rate_percentage" id="pf_rate_percentage" class="form-control form-control-sm" value="{{ $salaryTemplate->pf_rate_percentage }}">
                                <small class="text-muted">EPFO standard rate is 12% on Basic Salary.</small>
                            </div>
                        </div>

                        <!-- ESI Config -->
                        <div class="form-group border-bottom pb-3 mb-3">
                            <div class="custom-control custom-switch">
                                <input type="checkbox" class="custom-control-input" id="enable_esi" name="enable_esi" value="1" {{ $salaryTemplate->enable_esi ? 'checked' : '' }}>
                                <label class="custom-control-label font-weight-bold" for="enable_esi">State Insurance (ESI)</label>
                            </div>
                            <div class="mt-2 pl-4 {{ $salaryTemplate->enable_esi ? '' : 'd-none' }}" id="esi_config_fields">
                                <label for="esi_rate_percentage">ESI Employee Rate (%)</label>
                                <input type="number" step="0.01" name="esi_rate_percentage" id="esi_rate_percentage" class="form-control form-control-sm" value="{{ $salaryTemplate->esi_rate_percentage }}">
                                <small class="text-muted">Statutory employee rate is 0.75% of Gross pay.</small>
                            </div>
                        </div>

                        <!-- Professional Tax Config -->
                        <div class="form-group border-bottom pb-3 mb-3">
                            <div class="custom-control custom-switch">
                                <input type="checkbox" class="custom-control-input" id="enable_pt" name="enable_pt" value="1" {{ $salaryTemplate->enable_pt ? 'checked' : '' }}>
                                <label class="custom-control-label font-weight-bold" for="enable_pt">Professional Tax (PT)</label>
                            </div>
                            <div class="mt-2 pl-4 {{ $salaryTemplate->enable_pt ? '' : 'd-none' }}" id="pt_config_fields">
                                <label for="pt_state">PT Slabs State</label>
                                <select name="pt_state" id="pt_state" class="form-control form-control-sm">
                                    <option value="Karnataka" {{ $salaryTemplate->pt_state === 'Karnataka' ? 'selected' : '' }}>Karnataka</option>
                                    <option value="Maharashtra" {{ $salaryTemplate->pt_state === 'Maharashtra' ? 'selected' : '' }}>Maharashtra</option>
                                    <option value="Telangana" {{ $salaryTemplate->pt_state === 'Telangana' ? 'selected' : '' }}>Telangana</option>
                                    <option value="Andhra_Pradesh" {{ $salaryTemplate->pt_state === 'Andhra_Pradesh' ? 'selected' : '' }}>Andhra Pradesh</option>
                                    <option value="West_Bengal" {{ $salaryTemplate->pt_state === 'West_Bengal' ? 'selected' : '' }}>West Bengal</option>
                                    <option value="Madhya_Pradesh" {{ $salaryTemplate->pt_state === 'Madhya_Pradesh' ? 'selected' : '' }}>Madhya Pradesh</option>
                                    <option value="Gujarat" {{ $salaryTemplate->pt_state === 'Gujarat' ? 'selected' : '' }}>Gujarat</option>
                                    <option value="Custom" {{ $salaryTemplate->pt_state === 'Custom' ? 'selected' : '' }}>Custom / Other State</option>
                                </select>
                                <small class="text-muted mb-2 d-block">Deducted according to state's gross salary slab.</small>

                                <div class="mt-2 {{ $salaryTemplate->pt_state === 'Custom' ? '' : 'd-none' }}" id="pt_custom_amount_container">
                                    <label for="pt_amount" class="text-xs">Custom PT Monthly Amount (₹)</label>
                                    <input type="number" name="pt_amount" id="pt_amount" class="form-control form-control-sm" step="0.01" min="0" value="{{ $salaryTemplate->pt_amount ?? '0.00' }}">
                                    <small class="text-muted">Enter a flat monthly professional tax deduction amount.</small>
                                </div>
                            </div>
                        </div>

                        <!-- TDS Config -->
                        <div class="form-group">
                            <div class="custom-control custom-switch">
                                <input type="checkbox" class="custom-control-input" id="enable_tds" name="enable_tds" value="1" {{ $salaryTemplate->enable_tds ? 'checked' : '' }}>
                                <label class="custom-control-label font-weight-bold" for="enable_tds">Income Tax (TDS)</label>
                            </div>
                            <div class="mt-2 pl-4 {{ $salaryTemplate->enable_tds ? '' : 'd-none' }}" id="tds_config_fields">
                                <label for="tds_deduction_amount">Monthly TDS Amount ({{ optional(Auth::user()->school)->currency_symbol ?? '₹' }})</label>
                                <input type="number" step="0.01" name="tds_deduction_amount" id="tds_deduction_amount" class="form-control form-control-sm" value="{{ $salaryTemplate->tds_deduction_amount }}">
                                <small class="text-muted">Fixed monthly advance income tax deduction.</small>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="tpl-card mt-3">
                    <div class="tpl-card-body d-flex flex-column" style="gap: 8px;">
                        <button type="submit" class="btn tpl-btn-primary btn-block">
                            <i class="fas fa-save mr-1"></i> Update Salary Template
                        </button>
                        <a href="{{ route('school.salary-templates.index') }}" class="btn tpl-btn-ghost btn-block">
                            Cancel
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </form>
@stop

@section('js')
<script>
$(document).ready(function() {
    let earning_row_count = {{ $salaryTemplate->earnings ? count($salaryTemplate->earnings) : 0 }};
    let deduction_row_count = {{ $salaryTemplate->deductions ? count($salaryTemplate->deductions) : 0 }};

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
                <td class="pl-3"><input type="text" name="earnings[${index}][name]" class="form-control form-control-sm" placeholder="e.g. HRA" required></td>
                <td><input type="number" step="0.01" name="earnings[${index}][amount]" class="form-control form-control-sm" placeholder="e.g. 5000" required></td>
                <td class="text-center"><button type="button" class="btn btn-sm btn-danger remove-row"><i class="fas fa-trash"></i></button></td>
            </tr>`;
        $('#earnings-body').append(row);
    });

    // Add Deduction Row
    $('#add-deduction').click(function() {
        let index = deduction_row_count++;
        let row = `
            <tr>
                <td class="pl-3"><input type="text" name="deductions[${index}][name]" class="form-control form-control-sm" placeholder="e.g. Welfare Fund" required></td>
                <td><input type="number" step="0.01" name="deductions[${index}][amount]" class="form-control form-control-sm" placeholder="e.g. 200" required></td>
                <td class="text-center"><button type="button" class="btn btn-sm btn-danger remove-row"><i class="fas fa-trash"></i></button></td>
            </tr>`;
        $('#deductions-body').append(row);
    });

    // Remove dynamic row
    $(document).on('click', '.remove-row', function() {
        $(this).closest('tr').remove();
    });
});
</script>
@stop
