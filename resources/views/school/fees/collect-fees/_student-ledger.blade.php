@push('css')
{{-- Custom styles to precisely match your screenshot's design.
     MUST be @push (not @section) — this partial is included alongside
     index.blade.php's own @push('css'); @section('css') would collide and
     one stylesheet would silently win. --}}
<style>
    .premium-student-card {
        background: linear-gradient(135deg, #ffffff 0%, #f8fafc 100%);
        border: 1px solid #e2e8f0;
        border-radius: 12px;
        padding: 1.25rem;
        box-shadow: 0 10px 25px -5px rgba(0, 0, 0, 0.08), 0 8px 10px -6px rgba(0, 0, 0, 0.04);
        position: relative;
        overflow: hidden;
        transition: transform 0.3s ease, box-shadow 0.3s ease;
    }
    .premium-student-card:hover {
        transform: translateY(-2px);
        box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.18), 0 10px 20px -10px rgba(0, 0, 0, 0.1);
    }
    .premium-student-card::before {
        content: '';
        position: absolute;
        top: 0; right: 0; bottom: 0; left: 0;
        background: radial-gradient(circle at 100% 0%, rgba(59, 130, 246, 0.08) 0%, transparent 40%);
        pointer-events: none;
    }
    .premium-student-photo {
        width: 80px;
        height: 80px;
        border-radius: 50%;
        object-fit: cover;
        border: 4px solid #ffffff;
        box-shadow: 0 10px 20px -5px rgba(0,0,0,0.15), 0 0 0 1px #e2e8f0;
        z-index: 1;
    }
    .premium-student-info {
        flex-grow: 1;
        z-index: 1;
    }
    .student-meta-grid {
        display: grid;
        grid-template-columns: repeat(2, 1fr);
        gap: 0.5rem 1.5rem;
    }
    @media (min-width: 1200px) {
        .student-meta-grid { grid-template-columns: repeat(3, 1fr); }
    }
    .student-name-title {
        font-size: 1.25rem;
        font-weight: 800;
        color: #0f172a;
        margin-bottom: 0.2rem;
    }
    .student-badge-class {
        background: #eff6ff;
        color: #2563eb;
        padding: 0.2rem 0.6rem;
        border-radius: 999px;
        font-size: 0.75rem;
        font-weight: 600;
        display: inline-block;
        margin-bottom: 1rem;
        border: 1px solid #bfdbfe;
    }
    .student-meta-grid {
        display: grid;
        grid-template-columns: repeat(3, 1fr);
        gap: 0.75rem 1rem;
    }
    .meta-item {
        display: flex;
        flex-direction: column;
    }
    .meta-label {
        font-size: 0.75rem;
        text-transform: uppercase;
        letter-spacing: 0.05em;
        color: #64748b;
        font-weight: 700;
        margin-bottom: 0.2rem;
    }
    .meta-value {
        font-size: 0.95rem;
        color: #334155;
        font-weight: 500;
    }
    .financial-pills {
        display: grid;
        grid-template-columns: repeat(2, 1fr);
        gap: 0.5rem;
        z-index: 1;
        min-width: 320px;
    }
    @media (max-width: 1199px) {
        .financial-pills {
            grid-template-columns: repeat(auto-fit, minmax(130px, 1fr));
            margin-top: 1rem;
            padding-top: 1rem;
            border-top: 1px dashed #e2e8f0;
        }
    }
    .finance-pill {
        display: flex;
        flex-direction: column;
        justify-content: center;
        align-items: flex-start;
        padding: 0.5rem 0.75rem;
        border-radius: 8px;
        font-weight: 700;
        box-shadow: 0 2px 4px rgba(0,0,0,0.02);
        border: 1px solid transparent;
        transition: transform 0.2s;
    }
    .finance-pill span:first-child {
        font-size: 0.65rem;
        text-transform: uppercase;
        letter-spacing: 0.5px;
        opacity: 0.8;
        margin-bottom: 0.25rem;
    }
    .finance-pill span:last-child {
        font-size: 1.15rem;
        font-weight: 800;
    }
    .finance-pill:hover {
        transform: scale(1.02);
    }
    .finance-pill.assigned { background: #f1f5f9; color: #475569; border-color: #e2e8f0; }
    .finance-pill.paid { background: #f0fdf4; color: #166534; border-color: #bbf7d0; box-shadow: 0 4px 10px rgba(34, 197, 94, 0.1); }
    .finance-pill.concession { background: #fefce8; color: #854d0e; border-color: #fde68a; box-shadow: 0 4px 10px rgba(234, 179, 8, 0.1); }
    .finance-pill.fine { background: #fff7ed; color: #9a3412; border-color: #fed7aa; box-shadow: 0 4px 10px rgba(249, 115, 22, 0.1); }
    .finance-pill.due { background: #fef2f2; color: #991b1b; border-color: #fecaca; box-shadow: 0 4px 10px rgba(239, 68, 68, 0.1); }
    .finance-pill.wallet { background: #f0f9ff; color: #075985; border-color: #bae6fd; }

    /* ===== Collapsible Fee Group Styles ===== */
    .fee-group-header {
        background: #f1f5f9;
        border: 1px solid #e2e8f0;
        border-radius: 6px;
        padding: 10px 15px;
        margin-top: 1rem;
        cursor: pointer;
        transition: background 0.2s ease, box-shadow 0.2s ease;
        user-select: none;
    }
    .fee-group-header:hover {
        background: #e2e8f0;
        box-shadow: 0 2px 6px rgba(0,0,0,0.08);
    }
    .fee-group-header.group-fully-paid {
        background: #f0fdf4;
        border-color: #bbf7d0;
        border-left: 4px solid #22c55e;
    }
    .fee-group-header.group-fully-paid:hover {
        background: #dcfce7;
    }
    .fee-group-header.group-has-due {
        border-left: 4px solid #e74a3b;
    }
    .fee-group-header .group-chevron {
        transition: transform 0.25s ease;
        font-size: 11px;
        color: #64748b;
    }
    .fee-group-header[aria-expanded="true"] .group-chevron {
        transform: rotate(90deg);
    }
    .fee-group-header .group-title {
        font-size: 1rem;
        font-weight: 700;
        color: #1e293b;
        margin: 0;
    }
    .fee-group-header .group-meta {
        font-size: 0.8rem;
        color: #64748b;
    }
    .fee-group-header .group-meta .due-amount {
        color: #e74a3b;
        font-weight: 700;
    }
    .fee-group-header .group-meta .paid-amount {
        color: #1cc88a;
        font-weight: 700;
    }
    .fee-group-body {
        border: 1px solid #e2e8f0;
        border-top: none;
        border-radius: 0 0 6px 6px;
        overflow: hidden;
    }
    .fee-group-body .table {
        margin-bottom: 0;
    }
    .group-controls-bar {
        display: flex;
        justify-content: flex-end;
        align-items: center;
        gap: 6px;
    }
</style>
@endpush

{{-- Student Header --}}
<div class="premium-student-card mb-4 mt-2">
    @php
        $placeholderSvg = "data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 24 24' fill='%2394a3b8'%3E%3Cpath d='M12 12c2.21 0 4-1.79 4-4s-1.79-4-4-4-4 1.79-4 4 1.79 4 4 4zm0 2c-2.67 0-8 1.34-8 4v2h16v-2c0-2.66-5.33-4-8-4z'/%3E%3C/svg%3E";
    @endphp

    <div class="d-flex w-100 flex-column flex-xl-row align-items-center align-items-xl-start" style="z-index: 1;">
        
        {{-- 1. Avatar Area --}}
        <div class="d-flex flex-column align-items-center mb-3 mb-xl-0 mr-xl-4" style="min-width: 110px;">
            <img 
                src="{{ $student->photo ? \App\Support\Media::url($student->photo) : $placeholderSvg }}" 
                class="premium-student-photo {{ !$student->photo ? 'bg-white p-2' : '' }} mb-2" 
                alt="Student Photo"
            >
            <a href="{{ route('school.students.show', $student->id) }}" class="btn btn-xs btn-outline-primary rounded-pill font-weight-bold px-3 shadow-sm" target="_blank" title="Open Full Profile in New Tab">
                <i class="fas fa-external-link-alt mr-1"></i> View Profile
            </a>
        </div>
        
        {{-- 2. Student Info Grid --}}
        <div class="premium-student-info pr-xl-4 mb-3 mb-xl-0" style="border-right: 1px dashed #e2e8f0;">
            <h2 class="student-name-title">{{ $student->full_name }}</h2>
            <div class="student-badge-class">
                <i class="fas fa-graduation-cap mr-1"></i>
                {{ $student->currentSession?->schoolClass?->name ?? 'N/A' }} ({{ $student->currentSession?->section?->name ?? 'N/A' }})
            </div>
            @php $enrollmentStatus = $student->currentSession?->status; @endphp
            @if($enrollmentStatus && $enrollmentStatus !== \App\Models\StudentSession::STATUS_ACTIVE)
                <span class="badge badge-{{ \App\Models\StudentSession::outcomeBadge($enrollmentStatus) }} ml-1"
                      title="Outcome of this student's {{ $student->currentSession?->academicSession?->name }} session">
                    {{ \App\Models\StudentSession::outcomeLabel($enrollmentStatus) }}
                </span>
            @endif
            
            <div class="student-meta-grid mt-2">
                <div class="meta-item">
                    <span class="meta-label"><i class="fas fa-calendar-alt text-muted mr-1"></i>Session</span>
                    <span class="meta-value font-weight-bold text-primary">{{ $student->currentSession?->academicSession?->name ?? 'N/A' }}</span>
                </div>
                <div class="meta-item">
                    <span class="meta-label"><i class="fas fa-id-card text-muted mr-1"></i>Admission No</span>
                    <span class="meta-value">{{ $student->admission_no ?? 'N/A' }}</span>
                </div>
                <div class="meta-item">
                    <span class="meta-label"><i class="fas fa-hashtag text-muted mr-1"></i>Roll Number</span>
                    <span class="meta-value">{{ $student->roll_no ?? 'N/A' }}</span>
                </div>
                <div class="meta-item">
                    <span class="meta-label"><i class="fas fa-user-tie text-muted mr-1"></i>Father Name</span>
                    <span class="meta-value">{{ $student->father_name ?? 'N/A' }}</span>
                </div>
                <div class="meta-item">
                    <span class="meta-label"><i class="fas fa-phone-alt text-muted mr-1"></i>Mobile Number</span>
                    <span class="meta-value">{{ $student->father_phone ?? 'N/A' }}</span>
                </div>
                <div class="meta-item">
                    <span class="meta-label"><i class="fas fa-birthday-cake text-muted mr-1"></i>Date of Birth</span>
                    <span class="meta-value">{{ $student->date_of_birth ? $student->date_of_birth->format('d M, Y') : 'N/A' }}</span>
                </div>
            </div>
        </div>

        {{-- 3. Financial Pills Grid --}}
        @php
            // Fine shown across the ledger is the LIVE projected late fine (calculateFine),
            // falling back to the stored fine_amount for already-paid rows. Balance Due
            // includes the live fine so the pills match the per-row balances below.
            $allItems = $student->studentFees->flatMap->items;
            $liveFineTotal = $allItems->sum(fn ($i) => $i->calculateFine());
            $effectiveFineTotal = $allItems->sum(fn ($i) => ($f = $i->calculateFine()) > 0 ? $f : (float) $i->fine_amount);
            $balanceDueWithFine = $student->studentFees->sum('due_amount') + $liveFineTotal;
        @endphp
        <div class="financial-pills pl-xl-4 ml-xl-auto">
            <div class="finance-pill assigned">
                <span>Total Assigned</span>
                <span>{{ config('school.currency_symbol') . number_format($student->studentFees->sum('total_amount'), 2) }}</span>
            </div>
            <div class="finance-pill paid">
                <span>Total Paid</span>
                <span>{{ config('school.currency_symbol') . number_format($student->studentFees->sum('paid_amount'), 2) }}</span>
            </div>
            <div class="finance-pill concession">
                <span>Concession</span>
                <span>{{ config('school.currency_symbol') . number_format($student->studentFees->sum('discount_amount'), 2) }}</span>
            </div>
            <div class="finance-pill fine">
                <span>Fine</span>
                <span>{{ config('school.currency_symbol') . number_format($effectiveFineTotal, 2) }}</span>
            </div>
            <div class="finance-pill due">
                <span>Balance Due</span>
                <span>{{ config('school.currency_symbol') . number_format($balanceDueWithFine, 2) }}</span>
            </div>
            <div class="finance-pill wallet">
                <span>Wallet Balance</span>
                <span>{{ config('school.currency_symbol') . number_format($student->wallet_balance ?? 0, 2) }}</span>
            </div>
        </div>

    </div>
</div>

{{-- Collect Selected Button --}}
<div class="mb-3 d-flex justify-content-between align-items-center">
    <button class="btn btn-primary" id="collect-selected-btn" data-toggle="modal" data-target="#collectFeeModal" data-student-id="{{ $student->id }}" disabled>
        <i class="fas fa-hand-holding-usd"></i> Collect Selected
    </button>
    {{-- Expand / Collapse All Controls --}}
    @if($student->studentFees->count() > 1)
    <div class="group-controls-bar">
        <button type="button" class="btn btn-xs btn-outline-secondary" id="expand-all-groups" title="Expand all fee groups">
            <i class="fas fa-expand-alt"></i> Expand All
        </button>
        <button type="button" class="btn btn-xs btn-outline-secondary" id="collapse-all-groups" title="Collapse all fee groups">
            <i class="fas fa-compress-alt"></i> Collapse All
        </button>
    </div>
    @endif
</div>

{{-- Fee Ledger Table — Unified Groups --}}
@forelse($student->studentFees as $feeSummary)
    @php
        $groupIndex = $loop->index;
        $itemCount = $feeSummary->items->count();
        $paidCount = $feeSummary->items->where('status', 'paid')->count();
        $isGroupPaid = ($paidCount === $itemCount && $itemCount > 0);
        $groupDue = $feeSummary->due_amount;
        $groupPaid = $feeSummary->paid_amount;
        $groupTotal = $feeSummary->total_amount;
        $currencySymbol = config('school.currency_symbol');
        // Live projected fine for this group, and the balance including it (matches rows).
        $groupLiveFine = $feeSummary->items->sum(fn ($i) => $i->calculateFine());
        $groupEffectiveFine = $feeSummary->items->sum(fn ($i) => ($f = $i->calculateFine()) > 0 ? $f : (float) $i->fine_amount);
        $groupBalanceWithFine = max(0, $groupDue) + $groupLiveFine;
    @endphp

    {{-- Group Header (clean: name + badge + button only) --}}
    <div class="fee-group-header {{ $isGroupPaid ? 'group-fully-paid' : 'group-has-due' }}"
         data-collapse-target="#feeGroup{{ $groupIndex }}"
         aria-expanded="{{ $isGroupPaid ? 'false' : 'true' }}"
         aria-controls="feeGroup{{ $groupIndex }}"
         id="feeGroupHeader{{ $groupIndex }}">
        <div class="d-flex justify-content-between align-items-center">
            <div class="d-flex align-items-center">
                <i class="fas fa-chevron-right group-chevron mr-2"></i>
                @if($isGroupPaid)
                    <i class="fas fa-check-circle text-success mr-2"></i>
                @else
                    <i class="fas fa-folder-open text-primary mr-2"></i>
                @endif
                <span class="group-title">{{ $feeSummary->feeGroup->name ?? 'Unknown Fee Group' }}</span>

                @if($isGroupPaid)
                    <span class="badge badge-success ml-2"><i class="fas fa-check-circle mr-1"></i>FULLY PAID ({{ $itemCount }})</span>
                @elseif($paidCount > 0)
                    <span class="badge badge-warning ml-2">{{ $paidCount }}/{{ $itemCount }} paid</span>
                @else
                    <span class="badge badge-danger ml-2">{{ $itemCount }} unpaid</span>
                @endif
            </div>
            <div class="d-flex align-items-center">
                @if(!$isGroupPaid)
                <button type="button" class="btn btn-sm btn-outline-info apply-discount-btn" 
                        data-student-fee-id="{{ $feeSummary->id }}"
                        data-fee-group-name="{{ $feeSummary->feeGroup->name ?? 'Unknown Fee Group' }}">
                    <i class="fas fa-tags"></i> Apply Discount
                </button>
                @endif
            </div>
        </div>
    </div>

    {{-- Table: header + summary always visible, item rows collapsible --}}
    <div class="fee-group-body">
        <div class="table-responsive">
            <table class="table table-hover table-sm mb-0">
                <thead>
                    <tr class="text-muted">
                        <th style="width:30px;"><input type="checkbox" class="check-all"></th>
                        <th>Fees Type</th>
                        <th>Due Date</th>
                        <th>Status</th>
                        <th>Amount</th>
                        <th>Paid</th>
                        <th>Discount</th>
                        <th>Fine</th>
                        <th class="text-right">Balance</th>
                    </tr>
                </thead>
                {{-- Collapsible item rows --}}
                <tbody class="collapse {{ $isGroupPaid ? '' : 'show' }}" id="feeGroup{{ $groupIndex }}">
                @foreach($feeSummary->items as $item)
                    @php $fine = $item->calculateFine(); @endphp
                    <tr class="{{ $item->due_amount > 0 ? 'font-weight-bold table-danger' : 'text-muted table-success' }}">
                        <td>@if($item->status != 'paid')<input type="checkbox" class="fee-item-checkbox" data-item-id="{{ $item->id }}" data-due-amount="{{ $item->due_amount }}" data-fine="{{ $fine }}" data-fee-name="{{ $item->feeType->name ?? 'Fee' }}">@endif</td>
                        <td>
                            {{ $item->feeType->name ?? 'Unknown Fee Type' }}
                            @if($item->depositItems->count() > 0)
                                <button type="button" class="btn btn-xs btn-link p-0 ml-2 text-muted" data-toggle="collapse" data-target=".deposit-history-{{ $item->id }}" title="Toggle Payment History">
                                    <i class="fas fa-history"></i> <small>({{ $item->depositItems->count() }})</small>
                                </button>
                            @endif
                        </td>
                        <td>{{ \Carbon\Carbon::parse($item->due_date)->format('d M, Y') }}</td>
                        <td><span class="badge badge-{{ $item->status == 'paid' ? 'success' : ($item->status == 'partial' ? 'warning' : 'danger') }}">{{ ucfirst($item->status) }}</span></td>
                        <td>{{ config('school.currency_symbol') . number_format($item->amount, 2) }} <span class="text-danger">{{ $fine > 0 ? '+ ' . number_format($fine, 2) : '' }}</span></td>
                        <td>{{ config('school.currency_symbol') . number_format($item->paid_amount, 2) }}</td>
                        <td>{{ config('school.currency_symbol') . number_format($item->discount_amount, 2) }}</td>
                        <td>{{ config('school.currency_symbol') . number_format($fine > 0 ? $fine : $item->fine_amount, 2) }}</td>
                        <td class="text-right">{{ config('school.currency_symbol') . number_format($item->due_amount + $fine, 2) }}</td>
                    </tr>
                    {{-- Payment History Sub-rows (Collapsible) --}}
                    @foreach($item->depositItems as $depositItem)
                        @php 
                            $deposit = $depositItem->feeDeposit;
                            $isReversed = $deposit && $deposit->trashed(); 
                        @endphp
                        <tr class="bg-light collapse deposit-history-{{ $item->id }}" style="{{ $isReversed ? 'text-decoration: line-through; color: #dc3545;' : '' }}">
                            <td colspan="4"></td>
                            <td class="text-right">
                                <small><em>Payment ID: {{ optional($deposit)->receipt_no ?? 'N/A' }}
                                    @if($isReversed) (Reversed) @endif
                                </em></small>
                            </td>
                            <td colspan="2">
                                <small><em>{{ optional($deposit)->payment_mode ?? 'Unknown' }} on {{ $deposit ? \Carbon\Carbon::parse($deposit->created_at)->format('d M Y, h:i:s A') : '-' }}</em></small>
                            </td>
                            <td class="text-right {{ $isReversed ? 'text-secondary' : 'text-success' }}">
                                <small><em>-{{ config('school.currency_symbol') . number_format($depositItem->amount, 2) }}</em></small>
                            </td>
                            <td>
                                 @if($deposit)
                                     @if($isReversed)
                                         <button type="button" class="btn btn-xs btn-secondary" disabled title="Receipt Cancelled/Reversed">
                                             <i class="fas fa-print"></i>
                                         </button>
                                     @else
                                         <a href="{{ route('school.fees.receipt', $deposit->id) }}" class="btn btn-xs btn-secondary" target="_blank">
                                             <i class="fas fa-print"></i>
                                         </a>
                                     @endif
                                 @endif
                            </td>
                        </tr>
                    @endforeach
                @endforeach
                </tbody>
                {{-- Summary row: always visible --}}
                <tfoot>
                    <tr class="font-weight-bold {{ $isGroupPaid ? 'table-success' : 'table-warning' }}" style="border-top: 2px solid #dee2e6;">
                        <td></td>
                        <td><strong>{{ $isGroupPaid ? '✓ Total' : 'Sub-Total' }} ({{ $itemCount }})</strong></td>
                        <td class="text-muted"><small>{{ \Carbon\Carbon::parse($feeSummary->items->max('due_date'))->format('d M, Y') }}</small></td>
                        <td>@if($isGroupPaid)<span class="badge badge-success">Paid</span>@else<span class="badge badge-warning">Partial</span>@endif</td>
                        <td><strong>{{ $currencySymbol . number_format($groupTotal, 2) }}</strong></td>
                        <td><strong class="text-success">{{ $currencySymbol . number_format($groupPaid, 2) }}</strong></td>
                        <td><strong class="text-info">{{ $currencySymbol . number_format($feeSummary->discount_amount ?? 0, 2) }}</strong></td>
                        <td><strong>{{ $currencySymbol . number_format($groupEffectiveFine, 2) }}</strong></td>
                        <td class="text-right"><strong class="{{ $groupBalanceWithFine > 0 ? 'text-danger' : 'text-muted' }}">{{ $currencySymbol . number_format($groupBalanceWithFine, 2) }}</strong></td>
                    </tr>
                </tfoot>
            </table>
        </div>
    </div>
@empty
    <p class="text-center">No fees have been assigned to this student.</p>
@endforelse

{{-- ========================================================================= --}}
{{-- ADDED BACK: Payment History Card and Modals --}}
{{-- ========================================================================= --}}

{{-- Payment History Card --}}
<div class="card card-secondary mt-5">
    <div class="card-header"><h3 class="card-title">Overall Payment History</h3></div>
    <div class="card-body">
        <table class="table table-bordered table-striped">
            <thead class="thead-light">
                <tr>
                    <th>Receipt No</th>
                    <th>Payment Date</th>
                    <th>Amount Paid</th>
                    <th>Payment Mode</th>
                    <th>Fee Group</th>
                    <th>Action</th>
                </tr>
            </thead>
            <tbody>
                @php $allDeposits = $student->studentFees->flatMap(fn($fee) => $fee->deposits()->withTrashed()->get())->sortByDesc('payment_date'); @endphp
                @forelse ($allDeposits as $deposit)
                    @php $isDepositReversed = $deposit->trashed(); @endphp
                    <tr style="{{ $isDepositReversed ? 'text-decoration: line-through; color: #dc3545;' : '' }}">
                        <td>
                            {{ $deposit->receipt_no }}
                            @if($isDepositReversed)
                                <span class="badge badge-danger ml-1">Reversed</span>
                            @endif
                        </td>
                        <td>{{ \Carbon\Carbon::parse($deposit->created_at)->format('d M Y, h:i:s A') }}</td>
                        <td>{{ config('school.currency_symbol') . number_format($deposit->amount, 2) }}</td>
                        <td>{{ $deposit->payment_mode }}</td>
                        <td>{{ $deposit->studentFee->feeGroup->name ?? 'N/A' }}</td>
                        <td>
                            @if($isDepositReversed)
                                <button class="btn btn-xs btn-secondary" disabled title="Receipt Cancelled/Reversed">
                                    <i class="fas fa-print"></i> Print
                                </button>
                            @else
                                <a href="{{ route('school.fees.receipt', $deposit->id) }}" class="btn btn-xs btn-secondary" target="_blank">
                                    <i class="fas fa-print"></i> Print
                                </a>
                                @if(auth()->user()->hasRole('school_admin') || auth()->user()->can('fees.revert.manage'))
                                <form action="{{ route('school.collect-fees.revert', $deposit->id) }}" method="POST" class="d-inline" onsubmit="return confirm('Are you sure you want to REVERT this transaction? This will restore the due fees and remove the amount from the bank balance. This action cannot be undone.');">
                                    @csrf
                                    <button type="submit" class="btn btn-xs btn-danger ml-1" title="Revert Payment">
                                        <i class="fas fa-trash-restore"></i> Revert
                                    </button>
                                </form>
                                @endif
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="text-center">No payments have been recorded for this student.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

{{-- Collect Fee Modal (now included in the partial) --}}

{{-- Apply Discount Modal --}}
<div class="modal fade" id="applyDiscountModal" tabindex="-1" role="dialog" aria-labelledby="applyDiscountModalLabel" aria-hidden="true">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="applyDiscountModalLabel">Apply Discount</h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <form action="{{ route('school.apply-discount.store') }}" method="POST">
                @csrf
                <div class="modal-body">
                    <input type="hidden" name="student_fee_id" id="discount_student_fee_id">
                    <div id="discount_selected_items_container"></div>
                    <p>Applying discount for: <strong id="discount_fee_group_name"></strong></p>
                    <div class="alert alert-info py-2 small" id="discount_scope_info" style="display:none;"></div>
                    
                    <div class="form-group">
                        <label for="fee_discount_id">Select Discount Type</label>
                        <select name="fee_discount_id" id="fee_discount_id" class="form-control" required>
                            <option value="">-- Select Discount --</option>
                            @foreach($allDiscounts as $discount)
                                <option value="{{ $discount->id }}">
                                    {{ $discount->name }} 
                                    ({{ $discount->type == 'fixed' ? config('school.currency_symbol') . $discount->amount : $discount->amount . '%' }})
                                </option>
                            @endforeach
                        </select>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-dismiss="modal">Close</button>
                    <button type="submit" class="btn btn-primary">Apply Discount</button>
                </div>
            </form>
        </div>
    </div>
</div>

@push('js')
<script>
    $(document).ready(function() {
        // --- Group Header Click: Toggle collapse (skip if clicking Apply Discount button) ---
        $(document).on('click', '.fee-group-header', function(e) {
            // If the click came from the discount button or its children, do NOT toggle collapse
            if ($(e.target).closest('.apply-discount-btn').length) {
                return;
            }
            var target = $(this).data('collapse-target');
            $(target).collapse('toggle');
        });

        // --- Apply Discount Modal (separate handler, no collapse side-effect) ---
        $(document).on('click', '.apply-discount-btn', function(e) {
            e.stopPropagation();
            var studentFeeId = $(this).data('student-fee-id');
            var feeGroupName = $(this).data('fee-group-name');
            $('#discount_student_fee_id').val(studentFeeId);
            $('#discount_fee_group_name').text(feeGroupName);

            // Collect checked item IDs from the same fee group's table
            var $groupHeader = $(this).closest('.fee-group-header');
            var $groupBody = $groupHeader.next('.fee-group-body');
            var checkedItems = $groupBody.find('.fee-item-checkbox:checked');
            var container = $('#discount_selected_items_container');
            container.empty();

            if (checkedItems.length > 0) {
                // Send only selected item IDs
                var names = [];
                checkedItems.each(function() {
                    var itemId = $(this).data('item-id');
                    var feeName = $(this).data('fee-name');
                    container.append('<input type="hidden" name="item_ids[]" value="' + itemId + '">');
                    names.push(feeName);
                });
                $('#discount_scope_info').html('<i class="fas fa-check-circle"></i> Applying to <strong>' + checkedItems.length + '</strong> selected item(s): ' + names.join(', ')).show();
            } else {
                // No items selected — apply to entire group
                $('#discount_scope_info').html('<i class="fas fa-info-circle"></i> No items selected — discount will apply to <strong>all items</strong> in this group.').show();
            }

            $('#applyDiscountModal').modal('show');
        });

        // --- Chevron Sync: Update chevron direction on Bootstrap collapse events ---
        $(document).on('show.bs.collapse', '.collapse', function() {
            var headerId = $(this).attr('id');
            var header = $('[data-collapse-target="#' + headerId + '"]');
            header.attr('aria-expanded', 'true');
        });
        $(document).on('hide.bs.collapse', '.collapse', function() {
            var headerId = $(this).attr('id');
            var header = $('[data-collapse-target="#' + headerId + '"]');
            header.attr('aria-expanded', 'false');
        });

        // --- Expand All / Collapse All ---
        $('#expand-all-groups').click(function() {
            $('.fee-group-body').closest('.collapse').collapse('show');
        });
        $('#collapse-all-groups').click(function() {
            $('.fee-group-body').closest('.collapse').collapse('hide');
        });
    });
</script>
@endpush

