@extends('adminlte::page')

@section('title', 'Comms Wallet Oversight')

@section('content_header')
<div class="d-flex flex-wrap align-items-center justify-content-between">
    <div>
        <h3 class="mb-0">Communication Wallet Oversight</h3>
        <small class="text-muted">Platform-wide WA/SMS wallet reconciliation</small>
    </div>
    <a href="{{ route('superadmin.comms.rates.index') }}" class="btn tpl-btn-ghost">
        <i class="fas fa-tags mr-1"></i> Rate Cards
    </a>
</div>
@stop

@section('content')

@if (session('success'))<div class="tpl-banner is-success mb-3"><i class="fas fa-check-circle"></i> {{ session('success') }}</div>@endif
@if (session('error'))<div class="tpl-banner is-danger mb-3"><i class="fas fa-ban"></i> {{ session('error') }}</div>@endif

{{-- Platform-wide reconciliation --}}
<div class="row tpl-stats mb-2">
    <div class="col-lg-2 col-md-4 col-6 mb-3">
        <div class="tpl-stat">
            <span class="tpl-ico is-blue"><i class="fas fa-coins"></i></span>
            <div><div class="tpl-stat-num">{{ $symbol }}{{ number_format($summary['credited'], 2) }}</div><div class="tpl-stat-label">Sold (credited)</div></div>
        </div>
    </div>
    <div class="col-lg-2 col-md-4 col-6 mb-3">
        <div class="tpl-stat">
            <span class="tpl-ico is-red"><i class="fas fa-paper-plane"></i></span>
            <div><div class="tpl-stat-num">{{ $symbol }}{{ number_format($summary['spent'], 2) }}</div><div class="tpl-stat-label">Consumed</div></div>
        </div>
    </div>
    <div class="col-lg-2 col-md-4 col-6 mb-3">
        <div class="tpl-stat">
            <span class="tpl-ico is-gray"><i class="fas fa-undo"></i></span>
            <div><div class="tpl-stat-num">{{ $symbol }}{{ number_format($summary['refunded'], 2) }}</div><div class="tpl-stat-label">Refunded</div></div>
        </div>
    </div>
    <div class="col-lg-2 col-md-4 col-6 mb-3">
        <div class="tpl-stat">
            <span class="tpl-ico is-amber"><i class="fas fa-wallet"></i></span>
            <div><div class="tpl-stat-num">{{ $symbol }}{{ number_format($summary['liability'], 2) }}</div><div class="tpl-stat-label">Liability (balances)</div></div>
        </div>
    </div>
    <div class="col-lg-2 col-md-4 col-6 mb-3">
        <div class="tpl-stat">
            <span class="tpl-ico is-violet"><i class="fas fa-industry"></i></span>
            <div><div class="tpl-stat-num">{{ $symbol }}{{ number_format($summary['est_cost'], 2) }}</div><div class="tpl-stat-label">Est. wholesale cost</div></div>
        </div>
    </div>
    <div class="col-lg-2 col-md-4 col-6 mb-3">
        <div class="tpl-stat">
            <span class="tpl-ico {{ $summary['est_margin'] >= 0 ? 'is-green' : 'is-red' }}"><i class="fas fa-chart-line"></i></span>
            <div><div class="tpl-stat-num">{{ $symbol }}{{ number_format($summary['est_margin'], 2) }}</div><div class="tpl-stat-label">Est. margin</div></div>
        </div>
    </div>
</div>

<div class="tpl-card no-hover">
    <div class="tpl-card-head">
        <h3 class="tpl-card-title"><i class="fas fa-wallet"></i> School Wallets</h3>
    </div>
    <div class="table-responsive">
        <table class="table tpl-table mb-0">
            <thead>
                <tr>
                    <th>School</th>
                    <th class="text-right">Balance</th>
                    <th class="text-center">Platform WA / SMS</th>
                    <th class="text-right">Credited</th>
                    <th class="text-right">Spent</th>
                    <th class="text-right">Refunded</th>
                    <th>Last Activity</th>
                    <th class="text-center" style="width:70px;">Adjust</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($wallets as $wallet)
                    @php $t = $totals->get($wallet->school_id); @endphp
                    <tr>
                        <td class="cw-school">{{ $wallet->school->name ?? 'School #' . $wallet->school_id }}</td>
                        <td class="text-right font-weight-bold {{ $wallet->isLow() ? 'text-danger' : '' }}">
                            {{ $symbol }}{{ number_format((float) $wallet->balance, 2) }}
                        </td>
                        <td class="text-center text-nowrap">
                            <span class="tpl-chip {{ $wallet->use_platform_whatsapp ? 'is-green' : 'is-muted' }}">WA</span>
                            <span class="tpl-chip {{ $wallet->use_platform_sms ? 'is-green' : 'is-muted' }}">SMS</span>
                        </td>
                        <td class="text-right" style="color: var(--tpl-green);">{{ $symbol }}{{ number_format((float) ($t->total_credited ?? 0), 2) }}</td>
                        <td class="text-right" style="color: var(--tpl-red);">{{ $symbol }}{{ number_format((float) ($t->total_spent ?? 0), 2) }}</td>
                        <td class="text-right">{{ $symbol }}{{ number_format((float) ($t->total_refunded ?? 0), 2) }}</td>
                        <td class="text-nowrap text-muted">{{ optional($t)->last_activity ? \Carbon\Carbon::parse($t->last_activity)->format('d M Y, H:i') : '—' }}</td>
                        <td class="text-center">
                            <button type="button" class="tpl-icon-btn" data-toggle="modal" data-target="#adjust-{{ $wallet->school_id }}" title="Adjust wallet">
                                <i class="fas fa-sliders-h"></i>
                            </button>
                        </td>
                    </tr>

                    {{-- Manual adjustment modal --}}
                    <div class="modal fade" id="adjust-{{ $wallet->school_id }}" tabindex="-1" role="dialog">
                        <div class="modal-dialog" role="document">
                            <form action="{{ route('superadmin.comms.wallets.adjust', $wallet->school_id) }}" method="POST" class="tpl-form">
                                @csrf
                                <div class="modal-content">
                                    <div class="modal-header">
                                        <h5 class="modal-title">Adjust Wallet — {{ $wallet->school->name ?? 'School #' . $wallet->school_id }}</h5>
                                        <button type="button" class="close" data-dismiss="modal">&times;</button>
                                    </div>
                                    <div class="modal-body">
                                        <p class="text-muted">Current balance: <strong>{{ $symbol }}{{ number_format((float) $wallet->balance, 2) }}</strong></p>
                                        <div class="form-group">
                                            <label>Amount ({{ $symbol }})</label>
                                            <input type="number" step="0.01" name="amount" class="form-control" placeholder="Positive to credit, negative to debit" required>
                                            <small class="text-muted">e.g. 100 to add, -50 to remove.</small>
                                        </div>
                                        <div class="form-group mb-0">
                                            <label>Reason (audited)</label>
                                            <input type="text" name="notes" class="form-control" maxlength="255" required>
                                        </div>
                                    </div>
                                    <div class="modal-footer">
                                        <button type="button" class="btn tpl-btn-ghost" data-dismiss="modal">Cancel</button>
                                        <button type="submit" class="btn tpl-btn-primary">Apply Adjustment</button>
                                    </div>
                                </div>
                            </form>
                        </div>
                    </div>
                @empty
                    <tr>
                        <td colspan="8">
                            <div class="tpl-empty">
                                <div class="tpl-empty-ico"><i class="fas fa-wallet"></i></div>
                                <div class="tpl-empty-title">No wallets yet</div>
                                <div class="tpl-empty-sub">Schools create one on their first top-up.</div>
                            </div>
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@stop

@section('css')
<style>
    .tpl-stat {
        display: flex; align-items: center; gap: 12px;
        background: #fff; border: 1px solid var(--tpl-border);
        border-radius: var(--tpl-radius); padding: 14px; height: 100%;
    }
    .tpl-stat .tpl-ico { width: 42px; height: 42px; font-size: 1.05rem; }
    .tpl-stat-num { font-size: 1.15rem; font-weight: 800; line-height: 1.15; color: var(--tpl-text); }
    .tpl-stat-label { font-size: 11px; font-weight: 600; text-transform: uppercase; letter-spacing: .3px; color: var(--tpl-text-3); }
    .cw-school { font-weight: 600; color: var(--tpl-text); }
</style>
@stop
