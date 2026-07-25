{{--
    Lifetime fee ledger — session-independent BY DESIGN (running ledger,
    carry-forward dues). Totals span every year; never filtered per session.
    Expects: $fees (['summary','groups','payments']), $currency.
--}}
<div class="card shadow-sm border-0 mb-4">
    <div class="card-header bg-white d-flex justify-content-between align-items-center">
        <strong><i class="fas fa-file-invoice-dollar mr-1 text-success"></i> Fee Ledger</strong>
        <span class="badge badge-light">Lifetime · all sessions</span>
    </div>

    <div class="card-body">
        @if($fees['groups']->isEmpty())
            <div class="text-center text-muted py-4">
                <i class="fas fa-receipt fa-2x mb-2"></i>
                <p class="mb-0">No fees have ever been assigned to this student.</p>
            </div>
        @else
            {{-- Per-group breakdown --}}
            @foreach($fees['groups'] as $group)
                <div class="mb-3 border rounded">
                    <div class="d-flex justify-content-between align-items-center px-3 py-2 bg-light">
                        <strong>{{ optional($group->feeGroup)->name ?? 'Fee Group' }}</strong>
                        <span class="small text-muted">
                            Assigned {{ $currency }}{{ number_format($group->total_amount, 2) }}
                            · Paid {{ $currency }}{{ number_format($group->paid_amount, 2) }}
                            · <span class="{{ $group->due_amount > 0 ? 'text-danger font-weight-bold' : 'text-success' }}">
                                Due {{ $currency }}{{ number_format($group->due_amount, 2) }}
                            </span>
                        </span>
                    </div>
                    <div class="table-responsive">
                        <table class="table table-sm mb-0">
                            <thead class="thead-light">
                                <tr>
                                    <th>Fee Head</th>
                                    <th>Due Date</th>
                                    <th class="text-right">Amount</th>
                                    <th class="text-right">Discount</th>
                                    <th class="text-right">Fine</th>
                                    <th class="text-right">Paid</th>
                                    <th class="text-right">Due</th>
                                    <th>Status</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($group->items as $item)
                                    <tr>
                                        <td>{{ optional($item->feeType)->name ?? '—' }}</td>
                                        <td>{{ $item->due_date ? \Carbon\Carbon::parse($item->due_date)->format('d M Y') : '—' }}</td>
                                        <td class="text-right">{{ $currency }}{{ number_format($item->amount, 2) }}</td>
                                        <td class="text-right text-success">{{ $item->discount_amount > 0 ? '-'.$currency.number_format($item->discount_amount, 2) : '—' }}</td>
                                        <td class="text-right text-danger">{{ $item->fine_amount > 0 ? '+'.$currency.number_format($item->fine_amount, 2) : '—' }}</td>
                                        <td class="text-right">{{ $currency }}{{ number_format($item->paid_amount, 2) }}</td>
                                        <td class="text-right {{ $item->due_amount > 0 ? 'text-danger' : '' }}">{{ $currency }}{{ number_format($item->due_amount, 2) }}</td>
                                        <td>
                                            @php
                                                $sc = ['paid'=>'badge-success','partial'=>'badge-warning','unpaid'=>'badge-secondary'];
                                            @endphp
                                            <span class="badge {{ $sc[$item->status] ?? 'badge-light' }} text-uppercase">{{ $item->status }}</span>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            @endforeach

            {{-- Payment history across all groups --}}
            <h6 class="text-muted mt-4 mb-2"><i class="fas fa-history mr-1"></i> Payment History</h6>
            @if($fees['payments']->isEmpty())
                <p class="text-muted small mb-0">No payments recorded yet.</p>
            @else
                <div class="table-responsive">
                    <table class="table table-sm table-hover mb-0">
                        <thead class="thead-light">
                            <tr>
                                <th>Date</th>
                                <th>Receipt</th>
                                <th>Mode</th>
                                <th>Collected By</th>
                                <th class="text-right">Amount</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($fees['payments'] as $p)
                                <tr>
                                    <td>{{ optional($p->payment_date)->format('d M Y') ?? '—' }}</td>
                                    <td>
                                        <a href="{{ route('school.fees.receipt', $p->id) }}" target="_blank">
                                            {{ $p->receipt_no ?: '#'.$p->id }}
                                        </a>
                                    </td>
                                    <td>{{ $p->payment_mode ?: '—' }}</td>
                                    <td>{{ optional($p->collectedBy)->name ?? '—' }}</td>
                                    <td class="text-right font-weight-bold">{{ $currency }}{{ number_format($p->amount, 2) }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        @endif
    </div>
</div>
