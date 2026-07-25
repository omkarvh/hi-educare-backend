@extends('adminlte::page')
@section('title', 'Payslip')

@section('content')
</br>
<div class="invoice p-3 mb-3 border border-dark">
    {{-- Header with Logo and School Info --}}
    <div class="row" style="border-bottom: 2px solid #000000ff; padding-bottom: 1rem; margin-bottom: 1rem;" >
        <div class="col-8">
            <div class="d-flex align-items-center">
                @if(optional($payrollItem->staff->school)->logo)
                    <img src="{{ \App\Support\Media::url($payrollItem->staff->school->logo) }}" alt="School Logo" style="height: 60px; margin-right: 20px;">
                @endif
                <div>
                    <h2 class="mb-0"><strong>{{ $payrollItem->staff->school->name }}</strong></h2>
                    {{-- THE FIX: Added School Code and Affiliation Details --}}
                    <p class="mb-0 text-muted" style="font-size: 0.9rem;">
                        {{ $payrollItem->staff->school->address }}
                        @if($payrollItem->staff->school->school_code || $payrollItem->staff->school->affiliated_by)
                            <br>
                        @endif
                        @if($payrollItem->staff->school->school_code)
                            <strong>School Code/UDISE:</strong> {{ $payrollItem->staff->school->school_code }}
                        @endif
                        @if($payrollItem->staff->school->affiliated_by)
                            <span class="mx-2">|</span> <strong>Affiliated By:</strong> {{ $payrollItem->staff->school->affiliated_by }}
                        @endif
                    </p>
                </div>
            </div>
        </div>
        <div class="col-4 text-right">
            <h4><strong>PAYSLIP</strong></h4>
            <div>{{ $payrollItem->payroll->month }}, {{ $payrollItem->payroll->year }}</div>
        </div>
    </div>
    
    {{-- Employee Details --}}
    <div class="row invoice-info">
        <div class="col-12">
            <table class="table table-sm table-borderless">
                <tbody>
                    <tr>
                        <th style="width: 15%;">Employee Name</th>
                        <td style="width: 35%;">: {{ $payrollItem->staff->user->name }}</td>
                        <th style="width: 15%;">Calendar Days</th>
                        <td style="width: 35%;">: {{ $attendanceSummary['calendar_days'] ?? $attendanceSummary['total_days'] }}</td>
                    </tr>
                    <tr>
                        <th>Designation</th>
                        <td>: {{ $payrollItem->staff->designation }}</td>
                        <th>Holidays</th>
                        <td>: {{ $attendanceSummary['holidays'] ?? 0 }}</td>
                    </tr>
                    <tr>
                        <th>Staff ID</th>
                        <td>: {{ $payrollItem->staff->staff_id_card ?? 'N/A' }}</td>
                        <th>Weekly Offs</th>
                        <td>: {{ $attendanceSummary['weekly_offs'] ?? 0 }}</td>
                    </tr>
                    <tr>
                        <th>Bank Name</th>
                        <td>: {{ $payrollItem->staff->bank_name ?? 'N/A' }}</td>
                        <th>Working Days</th>
                        <td>: <strong>{{ $attendanceSummary['total_days'] }}</strong></td>
                    </tr>
                    <tr>
                        <th>Bank Account #</th>
                        <td>: {{ $payrollItem->staff->bank_account_number ?? 'N/A' }}</td>
                        <th>Present Days</th>
                        <td>: {{ $attendanceSummary['present'] }}</td>
                    </tr>
                    <tr>
                        <th>Payment Date</th>
                        <td>: {{ $payrollItem->payment_date ? \Carbon\Carbon::parse($payrollItem->payment_date)->format('d M, Y') : 'N/A' }}</td>
                        <th>Absent Days</th>
                        <td>: {{ $attendanceSummary['absent'] }}</td>
                    </tr>
                    <tr>
                        <th>Status</th>
                        <td>: <span class="badge badge-{{$payrollItem->status == 'paid' ? 'success' : 'warning'}}">{{ ucfirst($payrollItem->status) }}</span></td>
                        <th></th>
                        <td></td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>

    {{-- Salary Breakdown --}}
    <div class="row mt-4">
        <div class="col-6">
            <div class="card">
                <div class="card-header bg-light"><h3 class="card-title font-weight-bold">Earnings</h3></div>
                <div class="card-body p-0">
                    <table class="table table-sm table-hover">
                        <tr><th style="width:50%">Basic Salary</th><td class="text-right">{{ number_format($payrollItem->basic_salary, 2) }}</td></tr>
                        @foreach((array)$payrollItem->earnings as $name => $amount)
                        <tr><th>{{ strtoupper($name) }}</th><td class="text-right">{{ number_format($amount, 2) }}</td></tr>
                        @endforeach
                    </table>
                </div>
                <div class="card-footer bg-light"><strong>Total Earnings (A)</strong><strong class="float-right">{{ number_format($payrollItem->total_earnings, 2) }}</strong></div>
            </div>
        </div>
        <div class="col-6">
            <div class="card">
                <div class="card-header bg-light"><h3 class="card-title font-weight-bold">Deductions</h3></div>
                <div class="card-body p-0">
                    <table class="table table-sm table-hover">
                        @foreach((array)$payrollItem->deductions as $name => $amount)
                        <tr><th>{{ strtoupper($name) }}</th><td class="text-right">{{ number_format($amount, 2) }}</td></tr>
                        @endforeach
                        @if($payrollItem->pf_deduction > 0.00)
                        <tr><th>PROVIDENT FUND (PF)</th><td class="text-right text-danger">(-) {{ number_format($payrollItem->pf_deduction, 2) }}</td></tr>
                        @endif
                        @if($payrollItem->esi_deduction > 0.00)
                        <tr><th>EMPLOYEE STATE INSURANCE (ESI)</th><td class="text-right text-danger">(-) {{ number_format($payrollItem->esi_deduction, 2) }}</td></tr>
                        @endif
                        @if($payrollItem->pt_deduction > 0.00)
                        <tr><th>PROFESSIONAL TAX (PT)</th><td class="text-right text-danger">(-) {{ number_format($payrollItem->pt_deduction, 2) }}</td></tr>
                        @endif
                        @if($payrollItem->tds_deduction > 0.00)
                        <tr><th>INCOME TAX (TDS)</th><td class="text-right text-danger">(-) {{ number_format($payrollItem->tds_deduction, 2) }}</td></tr>
                        @endif
                        @if($payrollItem->loan_emi_deduction > 0.00)
                        <tr><th>LOAN EMI DEDUCTION</th><td class="text-right text-danger">(-) {{ number_format($payrollItem->loan_emi_deduction, 2) }}</td></tr>
                        @endif
                        <tr><th style="width:50%">Attendance Deduction</th><td class="text-right text-danger">(-) {{ number_format($payrollItem->attendance_deduction, 2) }}</td></tr>
                    </table>
                </div>
                <div class="card-footer bg-light"><strong>Total Deductions (B)</strong><strong class="float-right">{{ number_format($payrollItem->total_deductions, 2) }}</strong></div>
            </div>
        </div>
    </div>
    
    {{-- Net Salary Summary --}}
    <div class="row mt-3">
        <div class="col-12">
            <div class="alert alert-success" role="alert">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <strong class="h5">Net Salary Payable</strong>
                        <div class="text-white-50" style="color:white;">Amount in words: {{ $amountInWords }}</div>
                    </div>
                    <div class="h4 font-weight-bold">
                        {{ optional($payrollItem->staff->school)->currency_symbol }} <span>{{ number_format($payrollItem->net_salary, 2) }}</span>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    {{-- Footer & Signature --}}
    <div class="row mt-5">
        <div class="col-6"><p class="text-muted well well-sm shadow-none" style="margin-top: 10px; border: 1px solid #d3cdcdff; padding: 5px; font-size: 0.8rem;">This is a computer-generated payslip and does not require a signature.</p></div>
        <div class="col-6 text-center" style="padding-top: 20px;">
             @if(optional($payrollItem->staff->school)->signature)
                <img src="{{ \App\Support\Media::url($payrollItem->staff->school->signature) }}" alt="Signature" style="height: 40px; mix-blend-mode: darken;">
             @endif
            <p style="border-top: 1px solid #020202ff; margin-top: 5px; padding-top: 5px;">(Authorized Signatory)</p>
        </div>
    </div>


</div>
    {{-- Action Buttons --}}
    <div class="row no-print mt-3">
        <div class="col-12">
            <button onclick="window.print();" class="btn btn-default float-right ml-2" style="background-color: #f08c2c; color: white;"><i class="fas fa-print"></i> Print</button>
            <a href="{{ route('school.payslip.pdf', $payrollItem->id) }}" class="btn btn-info float-right"><i class="fas fa-file-pdf mr-1"></i> Download PDF</a>
        </div>
    </div>
@stop

@section('css')
<style>
    @media print { 
        .main-footer, .btn, .main-header, .content-header { 
            display: none !important; 
        }
        .content-wrapper { 
            margin: 0 !important; 
        }
        .invoice { 
            border: 0; 
            box-shadow: none; 
        } 
    }
</style>
@stop

@section('js')
    {{-- This section is intentionally empty. --}}
@stop