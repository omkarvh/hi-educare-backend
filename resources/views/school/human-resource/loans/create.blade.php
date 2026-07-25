@extends('adminlte::page')

@section('title', 'Apply for Loan')

@section('content_header')@stop

@section('content')
    @include('school.human-resource.partials.header', ['activeTab' => 'loans'])
    @include('school.partials._alerts')

    <div class="row">
        <div class="col-md-8">
            <div class="tpl-card">
                <div class="tpl-card-head">
                    <div class="tpl-card-title"><i class="fas fa-file-invoice-dollar"></i> New Application Form</div>
                </div>
                <form action="{{ route('school.loans.store') }}" method="POST">
                    @csrf

                    <div class="tpl-card-body tpl-form">
                        <div class="row">
                            <div class="col-md-6 form-group">
                                <label for="loan_amount">Loan Amount Requested (<span class="currency-symbol">{{ school_currency_symbol($staff->school ?? null) }}</span>) <span class="text-danger">*</span></label>
                                <input type="number" step="1" name="loan_amount" id="loan_amount" class="form-control" placeholder="e.g. 20000" required>
                                <small class="form-text text-muted">Enter the total amount you want to borrow.</small>
                            </div>

                            <div class="col-md-6 form-group">
                                <label for="repayment_term_months">Repayment Term (Months) <span class="text-danger">*</span></label>
                                <select name="repayment_term_months" id="repayment_term_months" class="form-control" required>
                                    @for($i = 1; $i <= 24; $i++)
                                        <option value="{{ $i }}" {{ $i === 6 ? 'selected' : '' }}>{{ $i }} Month{{ $i > 1 ? 's' : '' }}</option>
                                    @endfor
                                </select>
                                <small class="form-text text-muted">Select the number of months to fully repay the loan.</small>
                            </div>
                        </div>

                        <div class="form-group mt-3">
                            <label for="reason">Reason for Loan / Advance <span class="text-danger">*</span></label>
                            <textarea name="reason" id="reason" rows="4" class="form-control" placeholder="Provide a detailed reason for your loan request..." required></textarea>
                        </div>
                    </div>

                    <div class="tpl-card-foot">
                        <a href="{{ route('school.loans.index') }}" class="btn tpl-btn-ghost">Cancel</a>
                        <button type="submit" class="btn tpl-btn-primary" id="submit_btn">
                            <i class="fas fa-paper-plane mr-1"></i> Submit Application
                        </button>
                    </div>
                </form>
            </div>
        </div>

        {{-- Live Simulator & Policies Sidebar --}}
        <div class="col-md-4">
            {{-- Real-Time Estimation Widget --}}
            <div class="tpl-card mb-3" style="background: var(--tpl-grad); border: none;">
                <div class="tpl-card-body text-white">
                    <h5 class="font-weight-bold pb-2 mb-3" style="border-bottom: 1px solid rgba(255,255,255,.25);"><i class="fas fa-calculator mr-2"></i> EMI Loan Simulator</h5>

                    <div class="d-flex justify-content-between mb-2">
                        <span>Basic Salary:</span>
                        <span class="font-weight-bold">{{ school_currency_symbol($staff->school ?? null) }}{{ number_format(optional($staff->salary)->basic_salary ?? 0.00, 2) }}</span>
                    </div>
                    <div class="d-flex justify-content-between mb-2">
                        <span>Estimated Monthly EMI:</span>
                        <span class="font-weight-bold" id="sim_emi">{{ school_currency_symbol($staff->school ?? null) }}0.00</span>
                    </div>
                    <div class="d-flex justify-content-between pt-2 mt-2" style="border-top: 1px solid rgba(255,255,255,.25);">
                        <span>% of Basic Salary:</span>
                        <span class="font-weight-bold" id="sim_ratio">0%</span>
                    </div>

                    {{-- Warning alert --}}
                    <div class="alert alert-danger p-2 mt-3 mb-0 d-none" id="emi_warning" style="font-size: 0.85rem;">
                        <i class="fas fa-exclamation-triangle mr-1"></i> <strong>Warning</strong>: Estimated EMI exceeds statutory 50% basic salary cap. The system will automatically cap your monthly deduction at {{ school_currency_symbol($staff->school ?? null) }}{{ number_format((optional($staff->salary)->basic_salary ?? 0.00) * 0.5, 2) }}.
                    </div>
                </div>
            </div>

            {{-- Policy Guidelines --}}
            <div class="tpl-card">
                <div class="tpl-card-body">
                    <div class="tpl-aside-title"><i class="fas fa-info-circle"></i> Loan &amp; Advance Policy</div>
                    <ul class="tpl-tips">
                        <li>All loans offered to registered staff are interest-free short-term advances.</li>
                        <li>Deductions are automatically processed on monthly payroll generation.</li>
                        <li>Statutory capping limits monthly EMI deductions to <strong>50%</strong> of your basic salary to protect baseline pay.</li>
                        <li>Only one active loan is allowed at any time. Outstanding balances must be cleared to apply again.</li>
                    </ul>
                </div>
            </div>
        </div>
    </div>
@stop

@section('js')
<script>
    document.addEventListener('DOMContentLoaded', function () {
        const amountInput = document.getElementById('loan_amount');
        const termSelect = document.getElementById('repayment_term_months');
        const simEmi = document.getElementById('sim_emi');
        const simRatio = document.getElementById('sim_ratio');
        const emiWarning = document.getElementById('emi_warning');

        const basicSalary = {{ optional($staff->salary)->basic_salary ?? 0.00 }};
        const currencySymbol = "{{ school_currency_symbol($staff->school ?? null) }}";

        function recalculate() {
            const amount = parseFloat(amountInput.value) || 0;
            const months = parseInt(termSelect.value) || 1;

            const emi = (amount / months).toFixed(2);
            simEmi.innerText = currencySymbol + Number(emi).toLocaleString('en-IN', { minimumFractionDigits: 2 });

            if (basicSalary > 0) {
                const ratio = Math.round((emi / basicSalary) * 100);
                simRatio.innerText = ratio + '%';

                if (ratio > 50) {
                    simRatio.className = 'font-weight-bold text-danger';
                    emiWarning.classList.remove('d-none');
                } else {
                    simRatio.className = 'font-weight-bold';
                    emiWarning.classList.add('d-none');
                }
            } else {
                simRatio.innerText = 'N/A';
            }
        }

        amountInput.addEventListener('input', recalculate);
        termSelect.addEventListener('change', recalculate);
    });
</script>
@stop
