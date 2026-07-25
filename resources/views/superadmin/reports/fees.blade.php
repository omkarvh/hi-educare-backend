@extends('adminlte::page')

@section('title', 'Global Fees Collection Report')

@section('content_header')
    <x-list.page-header title="Global Fees Collection Report">
        <x-slot:actions>
            <a href="{{ route('superadmin.reports.fees.export', request()->all()) }}" class="btn btn-success">
                <i class="fas fa-file-export mr-1"></i> Export to CSV
            </a>
        </x-slot:actions>
    </x-list.page-header>
@stop

@section('content')
    <x-list.styles />
    <div class="row">
        {{-- Filters Column --}}
        <div class="col-md-9">
            <div class="card shadow-sm h-100">
                <div class="card-header">
                    <h3 class="card-title text-uppercase small font-weight-bold"><i class="fas fa-filter mr-1"></i> Search & Filters</h3>
                </div>
                <div class="card-body">
                    <form action="{{ route('superadmin.reports.fees') }}" method="GET">
                        <div class="row">
                            <div class="col-md-4">
                                <div class="form-group mb-2">
                                    <label class="small text-muted text-uppercase mb-1">Institution</label>
                                    <select name="school_id" class="form-control select2">
                                        <option value="">All Schools</option>
                                        @foreach($schools as $school)
                                            <option value="{{ $school->id }}" {{ request('school_id') == $school->id ? 'selected' : '' }}>
                                                {{ $school->name }}
                                            </option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="form-group mb-2">
                                    <label class="small text-muted text-uppercase mb-1">Date From</label>
                                    <input type="date" name="start_date" class="form-control" value="{{ request('start_date', now()->startOfMonth()->format('Y-m-d')) }}">
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="form-group mb-2">
                                    <label class="small text-muted text-uppercase mb-1">Date To</label>
                                    <input type="date" name="end_date" class="form-control" value="{{ request('end_date') }}">
                                </div>
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-md-4">
                                <div class="form-group mb-2">
                                    <label class="small text-muted text-uppercase mb-1">Payment Mode</label>
                                    <select name="payment_mode" class="form-control">
                                        <option value="">All Modes</option>
                                        <option value="cash" {{ request('payment_mode') == 'cash' ? 'selected' : '' }}>Cash</option>
                                        <option value="card" {{ request('payment_mode') == 'card' ? 'selected' : '' }}>Card</option>
                                        <option value="bank_transfer" {{ request('payment_mode') == 'bank_transfer' ? 'selected' : '' }}>Bank Transfer</option>
                                        <option value="online" {{ request('payment_mode') == 'online' ? 'selected' : '' }}>Online</option>
                                    </select>
                                </div>
                            </div>
                            <div class="col-md-8">
                                <div class="form-group mb-2">
                                    <label class="small text-muted text-uppercase mb-1">Search Keywords</label>
                                    <input type="text" name="search" class="form-control" placeholder="Receipt #, Student Name, or Admission No..." value="{{ request('search') }}">
                                </div>
                            </div>
                        </div>
                        <div class="d-flex justify-content-end mt-3 pt-2 border-top">
                            <button type="submit" class="btn btn-primary px-4">
                                <i class="fas fa-search mr-1"></i> Search Records
                            </button>
                            <a href="{{ route('superadmin.reports.fees') }}" class="btn btn-default px-4 ml-2 border">
                                <i class="fas fa-undo mr-1"></i> Reset
                            </a>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        {{-- Mode Clustering Summary --}}
        <div class="col-md-3">
            <div class="card card-outline card-secondary h-100 mb-0">
                <div class="card-header bg-light">
                    <h3 class="card-title text-uppercase small font-weight-bold"><i class="fas fa-chart-pie mr-1"></i> Mode Clustering</h3>
                </div>
                <div class="card-body p-0">
                    <table class="table table-sm table-striped mb-0">
                        <thead class="small text-muted">
                            <tr>
                                <th class="pl-3">Mode</th>
                                <th class="text-right pr-3">Total Amount</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($modeTotals as $mode => $amount)
                                <tr>
                                    <td class="pl-3 align-middle font-weight-bold">{{ $mode }}</td>
                                    <td class="text-right pr-3 align-middle">{{ number_format($amount, 2) }}</td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="2" class="text-center text-muted py-4 small">No data for selected period</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                <div class="card-footer py-2 bg-light">
                    <small class="text-muted"><i class="fas fa-info-circle mr-1"></i> Grouped by payment type.</small>
                </div>
            </div>
        </div>
    </div>

    {{-- Main Collection Table --}}
    <div class="card shadow-sm mt-3">
        <div class="card-body p-0">
            <div class="table-responsive-md d-none d-md-block">
                <table class="table table-hover table-striped mb-0">
                    <thead class="bg-dark">
                        <tr>
                            <th class="text-uppercase small font-weight-bold" style="width: 50px;">#</th>
                            <th class="text-uppercase small font-weight-bold">Date</th>
                            <th class="text-uppercase small font-weight-bold">Receipt Details</th>
                            <th class="text-uppercase small font-weight-bold">Student Name</th>
                            <th class="text-uppercase small font-weight-bold">School</th>
                            <th class="text-uppercase small font-weight-bold">Mode / Method</th>
                            <th class="text-uppercase small font-weight-bold text-right">Amount</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($deposits as $deposit)
                            <tr>
                                <td class="align-middle text-muted small">
                                    {{ ($deposits->currentPage() - 1) * $deposits->perPage() + $loop->iteration }}.
                                </td>
                                <td class="align-middle">
                                    <span class="font-weight-bold d-block">{{ $deposit->payment_date->format('d M, Y') }}</span>
                                    <small class="text-muted text-uppercase" style="font-size: 9px;">
                                        {{ $deposit->created_at->format('h:i A') }}
                                    </small>
                                </td>
                                <td class="align-middle">
                                    <span class="text-primary font-weight-bold">#{{ $deposit->receipt_no }}</span>
                                    @if($deposit->transaction_id)
                                        <br><small class="text-muted font-italic" style="font-size: 10px;">TXN: {{ $deposit->transaction_id }}</small>
                                    @endif
                                </td>
                                <td class="align-middle">
                                    @php $student = $deposit->studentFee->student ?? null; @endphp
                                    @if($student)
                                        <span class="font-weight-bold d-block">{{ $student->first_name }} {{ $student->last_name }}</span>
                                        <small class="badge badge-light border">Adm: {{ $student->admission_no }}</small>
                                    @else
                                        <span class="text-muted">N/A</span>
                                    @endif
                                </td>
                                <td class="align-middle">
                                    <span class="text-dark">{{ $deposit->school->name ?? 'N/A' }}</span>
                                </td>
                                <td class="align-middle">
                                    @php
                                        $modeClass = [
                                            'cash' => 'success',
                                            'online' => 'primary',
                                            'card' => 'info',
                                            'bank_transfer' => 'secondary'
                                        ][$deposit->payment_mode] ?? 'light';
                                    @endphp
                                    <span class="badge badge-{{ $modeClass }} text-uppercase" style="font-size: 10px;">
                                        {{ str_replace('_', ' ', $deposit->payment_mode) }}
                                    </span>
                                </td>
                                <td class="align-middle text-right font-weight-bold text-dark" style="font-size: 1.1rem;">
                                    <span class="small text-muted">{{ school_currency_symbol($deposit->school) }}</span>
                                    {{ number_format($deposit->amount, 2) }}
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="text-center py-5 text-muted">
                                    <i class="fas fa-hand-holding-usd fa-3x mb-3 d-block opacity-50"></i>
                                    No fee collections found matching your criteria.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            {{-- Mobile cards --}}
            <div class="d-md-none px-3 pt-3">
                @forelse($deposits as $deposit)
                    @php
                        $student = $deposit->studentFee->student ?? null;
                        $modeClass = ['cash'=>'success','online'=>'primary','card'=>'info','bank_transfer'=>'secondary'][$deposit->payment_mode] ?? 'light';
                    @endphp
                    <div class="ls-card">
                        <div class="ls-card-head">
                            <div class="ls-card-titlewrap">
                                <span class="ls-card-title">{{ $student ? $student->first_name.' '.$student->last_name : 'N/A' }}</span>
                                <span class="ls-card-sub">Receipt #{{ $deposit->receipt_no }}</span>
                            </div>
                            <span class="badge badge-{{ $modeClass }} text-uppercase">{{ str_replace('_', ' ', $deposit->payment_mode) }}</span>
                        </div>
                        <div class="ls-card-meta">
                            <div><span class="ls-card-label">Amount</span><span class="ls-card-value">{{ school_currency_symbol($deposit->school) }}{{ number_format($deposit->amount, 2) }}</span></div>
                            <div><span class="ls-card-label">Date</span><span class="ls-card-value">{{ $deposit->payment_date->format('d M, Y') }}</span></div>
                            <div><span class="ls-card-label">School</span><span class="ls-card-value">{{ $deposit->school->name ?? 'N/A' }}</span></div>
                            <div><span class="ls-card-label">Admission</span><span class="ls-card-value">{{ $student->admission_no ?? '—' }}</span></div>
                            @if($deposit->transaction_id)
                                <div class="full"><span class="ls-card-label">Transaction</span><span class="ls-card-value">{{ $deposit->transaction_id }}</span></div>
                            @endif
                        </div>
                    </div>
                @empty
                    <div class="ls-empty"><i class="fas fa-hand-holding-usd fa-2x mb-2 d-block"></i> No fee collections found matching your criteria.</div>
                @endforelse
            </div>
        </div>
        @if($deposits->hasPages())
            <div class="card-footer clearfix">
                <div class="float-right">
                    {{ $deposits->links() }}
                </div>
            </div>
        @endif
    </div>
@stop

@section('js')
    <script>
        $(document).ready(function() {
            $('.select2').select2({ theme: 'bootstrap4' });
        });
    </script>
@stop
