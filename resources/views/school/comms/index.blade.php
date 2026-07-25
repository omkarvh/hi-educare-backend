@extends('adminlte::page')

@section('title', 'Communication Wallet')

@section('content_header')
    <div>
        <h1 class="m-0 text-dark" style="font-weight:700;">Communication Wallet</h1>
        <small class="text-muted">Prepaid balance for platform SMS &amp; WhatsApp sends.</small>
    </div>
@stop

@section('content')
<div class="comms-wallet-wrapper">
    @if (session('success'))
        <div class="alert alert-success">{{ session('success') }}</div>
    @endif
    @if (session('message'))
        <div class="alert alert-info">{{ session('message') }}</div>
    @endif
    @if (session('error'))
        <div class="alert alert-danger">{{ session('error') }}</div>
    @endif

    {{-- ── Hero strip: balance + inline stats + actions ── --}}
    <div class="cw-hero mb-3">
        <div class="cw-hero-balance">
            <div class="cw-stat-ico"><i class="fas fa-wallet"></i></div>
            <div>
                <div class="cw-hb-label">Current balance</div>
                <div class="cw-hb-value">{{ $symbol }}{{ number_format((float) $wallet->balance, 2) }}</div>
            </div>
        </div>
        <div class="cw-hero-stats">
            <div class="cw-mini">
                <div class="cw-mini-label">Spent (30 days)</div>
                <div class="cw-mini-value">{{ $symbol }}{{ number_format((float) $totalSpent30d, 2) }}</div>
            </div>
            <div class="cw-mini">
                <div class="cw-mini-label">Total recharged</div>
                <div class="cw-mini-value">{{ $symbol }}{{ number_format((float) $totalRecharge, 2) }}</div>
            </div>
            <div class="cw-mini">
                <div class="cw-mini-label">Messages sent</div>
                <div class="cw-mini-value">{{ number_format($messagesSent) }}</div>
            </div>
        </div>
        <div class="cw-hero-actions">
            <button type="button" class="cw-btn-primary" data-cw-drawer="cwTopupDrawer">
                <i class="fas fa-plus fa-sm mr-1"></i> Add Money
            </button>
            <button type="button" class="cw-btn-ghost" data-cw-drawer="cwSettingsDrawer">
                <i class="fas fa-sliders-h fa-sm mr-1"></i> Settings
            </button>
        </div>
    </div>

    @if ($wallet->isLow())
        <div class="cw-low-banner mb-3">
            <span><i class="fas fa-exclamation-triangle"></i> Low balance — recharge now so platform messages keep sending.</span>
            <a href="#" class="cw-low-link" data-cw-drawer="cwTopupDrawer">Recharge now <i class="fas fa-arrow-right fa-xs"></i></a>
        </div>
    @endif

    {{-- ── Transaction history (full width) ── --}}
    <div class="cw-card">
        <div class="cw-card-head cw-card-head-row">
            <span>Transaction history</span>
            <span class="cw-head-count">{{ $transactions->count() }} shown</span>
        </div>
        <div class="table-responsive" style="max-height: 720px;">
            <table class="table cw-table mb-0">
                <thead>
                    <tr>
                        <th>Date</th>
                        <th>Type</th>
                        <th>Channel</th>
                        <th class="text-right">Amount</th>
                        <th class="text-right">Balance</th>
                        <th>Notes</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($transactions as $txn)
                        @php
                            $isCredit = in_array($txn->type, ['credit', 'refund']);

                            $channelIcon = 'fas fa-question-circle text-muted';
                            if($txn->channel === 'whatsapp') $channelIcon = 'fab fa-whatsapp text-success';
                            if($txn->channel === 'sms') $channelIcon = 'fas fa-sms text-secondary';
                            if($txn->type === 'credit') $channelIcon = 'fas fa-university cw-text-indigo';
                        @endphp
                        <tr>
                            <td>
                                <div class="cw-td-strong">{{ $txn->created_at->format('M d, Y') }}</div>
                                <div class="cw-td-sub">{{ $txn->created_at->format('h:i A') }}</div>
                            </td>
                            <td>
                                <span class="cw-chip {{ $isCredit ? 'is-credit' : 'is-debit' }}">{{ ucfirst($txn->type) }}</span>
                            </td>
                            <td>
                                <i class="{{ $channelIcon }} mr-1"></i>
                                {{ $txn->channel ? ucfirst($txn->channel) : ($isCredit ? 'Top-up' : '—') }}
                                @if($txn->country)
                                    <span class="cw-chip is-muted ml-1">{{ $txn->country }}</span>
                                @endif
                            </td>
                            <td class="text-right cw-td-strong {{ $isCredit ? 'cw-amt-credit' : 'cw-amt-debit' }}">
                                {{ $isCredit ? '+' : '−' }}{{ $symbol }}{{ number_format((float) $txn->amount, 2) }}
                            </td>
                            <td class="text-right cw-td-strong">
                                {{ $symbol }}{{ number_format((float) $txn->balance_after, 2) }}
                            </td>
                            <td class="cw-td-sub">{{ $txn->notes }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6">
                                <div class="cw-empty">
                                    <div class="cw-empty-ico"><i class="fas fa-receipt"></i></div>
                                    <div class="cw-empty-title">No transactions yet</div>
                                    <div class="cw-empty-sub">Add money to the wallet to get started.</div>
                                    <button type="button" class="cw-btn-primary mt-3" data-cw-drawer="cwTopupDrawer">
                                        <i class="fas fa-plus fa-sm mr-1"></i> Add Money
                                    </button>
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    {{-- ── Drawer overlay ── --}}
    <div class="cw-drawer-overlay" id="cwDrawerOverlay"></div>

    {{-- ── Drawer: Add money ── --}}
    <div class="cw-drawer" id="cwTopupDrawer" aria-hidden="true">
        <div class="cw-drawer-head">
            <span><i class="fas fa-wallet mr-2 cw-text-indigo"></i>Add money to wallet</span>
            <button type="button" class="cw-drawer-close" data-cw-close><i class="fas fa-times"></i></button>
        </div>
        <div class="cw-drawer-body">
            <form action="{{ route('school.comms.topup') }}" method="POST">
                @csrf
                <div class="cw-presets mb-3">
                    @foreach ([100, 250, 500, 1000] as $preset)
                        <button type="button" class="cw-preset-btn" data-amount="{{ $preset }}">{{ $symbol }}{{ $preset }}</button>
                    @endforeach
                </div>
                <div class="form-group mb-3">
                    <label class="cw-label">Custom amount</label>
                    <div class="input-group cw-input-group">
                        <div class="input-group-prepend">
                            <span class="input-group-text">{{ $symbol }}</span>
                        </div>
                        <input type="number" step="0.01" min="10" max="100000" name="amount" id="amount"
                               class="form-control" placeholder="Enter amount" required>
                    </div>
                </div>
                @if(count($paymentGateways ?? []) > 1)
                    <div class="form-group mb-3">
                        <label class="cw-label">Pay with</label>
                        <select name="gateway" class="form-control cw-input">
                            @foreach($paymentGateways as $gwName)
                                <option value="{{ $gwName }}">{{ $gwName }}</option>
                            @endforeach
                        </select>
                    </div>
                @endif
                <button type="submit" class="cw-btn-primary btn-block">
                    <i class="fas fa-lock fa-sm mr-1"></i> Proceed to Pay
                </button>
                <p class="cw-note mt-2 mb-0 text-center">Secure checkout — the balance is credited automatically after payment.</p>
            </form>
        </div>
    </div>

    {{-- ── Drawer: Wallet settings ── --}}
    <div class="cw-drawer" id="cwSettingsDrawer" aria-hidden="true">
        <div class="cw-drawer-head">
            <span><i class="fas fa-sliders-h mr-2 cw-text-indigo"></i>Wallet settings</span>
            <button type="button" class="cw-drawer-close" data-cw-close><i class="fas fa-times"></i></button>
        </div>
        <div class="cw-drawer-body">
            <div class="cw-drawer-label">Platform sending
                <span class="cw-head-hint" title="When a channel is ON, platform sends for it are billed to this wallet. When OFF, your own gateway (or nothing) is used.">?</span>
            </div>
            <form action="{{ route('school.comms.channel-source') }}" method="POST" id="channel-form">
                @csrf
                <div class="cw-channel-row">
                    <div class="cw-channel-ico is-wa"><i class="fab fa-whatsapp"></i></div>
                    <div class="cw-channel-txt">
                        <div class="cw-channel-name">WhatsApp (Meta)</div>
                        <div class="cw-channel-sub">Official Meta API</div>
                    </div>
                    <label class="tplw-switch mb-0">
                        <input type="checkbox" name="use_platform_whatsapp" value="1"
                               onchange="document.getElementById('channel-form').submit();"
                               {{ $wallet->use_platform_whatsapp ? 'checked' : '' }}>
                        <span class="slider"></span>
                    </label>
                </div>
                <div class="cw-channel-row">
                    <div class="cw-channel-ico is-sms"><i class="fas fa-sms"></i></div>
                    <div class="cw-channel-txt">
                        <div class="cw-channel-name">Platform SMS (DLT)</div>
                        <div class="cw-channel-sub">Transactional SMS</div>
                    </div>
                    <label class="tplw-switch mb-0">
                        <input type="checkbox" name="use_platform_sms" value="1"
                               onchange="document.getElementById('channel-form').submit();"
                               {{ $wallet->use_platform_sms ? 'checked' : '' }}>
                        <span class="slider"></span>
                    </label>
                </div>
            </form>

            <div class="cw-drawer-label mt-4">Alerts &amp; limits</div>
            <form action="{{ route('school.comms.settings') }}" method="POST">
                @csrf
                <div class="form-group mb-3">
                    <label class="cw-label">Low balance threshold ({{ $symbol }})</label>
                    <input type="number" step="0.01" min="0" name="low_balance_threshold" id="low_balance_threshold"
                           class="form-control cw-input" value="{{ number_format((float) $wallet->low_balance_threshold, 2, '.', '') }}">
                </div>
                <div class="cw-channel-row">
                    <div class="cw-channel-txt">
                        <div class="cw-channel-name">Stop sending at the threshold</div>
                    </div>
                    <label class="tplw-switch mb-0">
                        <input type="checkbox" name="auto_block" value="1" {{ $wallet->auto_block ? 'checked' : '' }}>
                        <span class="slider"></span>
                    </label>
                </div>
                <p class="cw-note">When on, platform sends pause once the balance would drop below your threshold (a reserve). When off, sending continues until the balance can't cover a message.</p>
                <button type="submit" class="cw-btn-ghost btn-block">Save settings</button>
            </form>
        </div>
    </div>
</div>
@stop

@section('css')
<style>
/* Communication Wallet — shared tpl-* admin design language
   (soft white cards, var(--tpl-border) borders, indigo var(--tpl-primary) accent). */
.comms-wallet-wrapper .cw-card {
    background: #fff;
    border: 1px solid var(--tpl-border);
    border-radius: 10px;
    overflow: hidden;
    transition: box-shadow .18s ease, border-color .18s ease;
}
.comms-wallet-wrapper .cw-card:hover { border-color: var(--tpl-primary-border); box-shadow: 0 6px 20px rgba(17, 24, 39, .08); }
.comms-wallet-wrapper .cw-card-head {
    padding: 12px 16px;
    font-weight: 600;
    font-size: 14px;
    color: var(--tpl-text);
    border-bottom: 1px solid var(--tpl-divider);
}
.comms-wallet-wrapper .cw-card-head-row { display: flex; justify-content: space-between; align-items: center; }
.comms-wallet-wrapper .cw-head-count { font-size: 12px; font-weight: 500; color: var(--tpl-text-3); }
.comms-wallet-wrapper .cw-head-hint {
    display: inline-flex; align-items: center; justify-content: center;
    width: 16px; height: 16px; margin-left: 6px;
    border-radius: 50%; background: var(--tpl-primary-soft); color: var(--tpl-primary);
    font-size: 10px; font-weight: 700; cursor: help;
}

/* ── Hero strip ── */
.comms-wallet-wrapper .cw-hero {
    background: #fff;
    border: 1px solid var(--tpl-border);
    border-radius: 10px;
    padding: 14px 16px;
    display: flex;
    align-items: center;
    gap: 18px;
    flex-wrap: wrap;
}
.comms-wallet-wrapper .cw-hero-balance {
    background: var(--tpl-grad);
    border-radius: 10px;
    padding: 12px 18px;
    display: flex;
    align-items: center;
    gap: 12px;
    box-shadow: 0 2px 8px var(--tpl-primary-shadow);
    flex: 0 0 auto;
}
.comms-wallet-wrapper .cw-stat-ico {
    width: 44px; height: 44px; border-radius: 10px; flex-shrink: 0;
    display: flex; align-items: center; justify-content: center;
    font-size: 17px; background: rgba(255,255,255,.18); color: #fff;
}
.comms-wallet-wrapper .cw-hb-label { font-size: 12.5px; font-weight: 500; color: rgba(255,255,255,.85); }
.comms-wallet-wrapper .cw-hb-value { font-size: 24px; font-weight: 700; color: #fff; line-height: 1.2; }
.comms-wallet-wrapper .cw-hero-stats { display: flex; gap: 12px 28px; flex-wrap: wrap; flex: 1; min-width: 0; }
.comms-wallet-wrapper .cw-mini-label { font-size: 12px; font-weight: 500; color: var(--tpl-text-3); white-space: nowrap; }
.comms-wallet-wrapper .cw-mini-value { font-size: 17px; font-weight: 700; color: var(--tpl-text); }
.comms-wallet-wrapper .cw-hero-actions { display: flex; gap: 8px; flex-wrap: wrap; margin-left: auto; }

.comms-wallet-wrapper .cw-low-banner {
    background: var(--tpl-amber-soft);
    border: 1px solid var(--tpl-amber-border);
    color: #92400e;
    border-radius: 10px;
    padding: 10px 14px;
    font-size: 13.5px;
    display: flex;
    align-items: center;
    justify-content: space-between;
    flex-wrap: wrap;
    gap: 8px;
}
.comms-wallet-wrapper .cw-low-banner i { margin-right: 6px; }
.comms-wallet-wrapper .cw-low-link { font-weight: 600; color: #92400e; text-decoration: underline; white-space: nowrap; }
.comms-wallet-wrapper .cw-low-link:hover { color: #78350f; }

/* ── Forms ── */
.comms-wallet-wrapper .cw-label { font-weight: 600; font-size: 13px; color: var(--tpl-text-2); margin-bottom: 5px; }
.comms-wallet-wrapper .cw-presets { display: grid; grid-template-columns: 1fr 1fr; gap: 8px; }
.comms-wallet-wrapper .cw-preset-btn {
    background: #fff;
    color: var(--tpl-text-2);
    border: 1px solid var(--tpl-border-strong);
    border-radius: 8px;
    padding: 8px 0;
    font-weight: 600;
    font-size: 14px;
    cursor: pointer;
    transition: background-color .15s ease, border-color .15s ease, color .15s ease;
}
.comms-wallet-wrapper .cw-preset-btn:hover { background: var(--tpl-bg-soft); border-color: var(--tpl-text-muted); }
.comms-wallet-wrapper .cw-preset-btn.active { background: var(--tpl-primary-soft); border-color: var(--tpl-primary); color: var(--tpl-primary); }
.comms-wallet-wrapper .cw-input,
.comms-wallet-wrapper .cw-input-group .form-control,
.comms-wallet-wrapper .cw-input-group .input-group-text {
    border-color: var(--tpl-border-strong);
    box-shadow: none;
    border-radius: 8px;
}
.comms-wallet-wrapper .cw-input-group .input-group-text { background: var(--tpl-bg-soft); color: var(--tpl-text-3); border-right: 0; border-radius: 8px 0 0 8px; }
.comms-wallet-wrapper .cw-input-group .form-control { border-left: 0; border-radius: 0 8px 8px 0; }
.comms-wallet-wrapper .cw-input-group .form-control:focus,
.comms-wallet-wrapper .cw-input:focus { border-color: var(--tpl-primary); box-shadow: 0 0 0 3px var(--tpl-primary-focus); }

.comms-wallet-wrapper .cw-btn-primary {
    display: inline-block;
    background: var(--tpl-grad);
    color: #fff;
    border: none;
    font-weight: 600;
    border-radius: 8px;
    padding: 9px 18px;
    box-shadow: 0 2px 8px var(--tpl-primary-shadow);
    transition: box-shadow .15s ease, filter .15s ease;
}
.comms-wallet-wrapper .cw-btn-primary:hover { filter: brightness(1.06); box-shadow: 0 4px 14px var(--tpl-primary-shadow-lg); color: #fff; }
.comms-wallet-wrapper .cw-btn-ghost {
    display: inline-block;
    background: #fff;
    color: var(--tpl-text-2);
    border: 1px solid var(--tpl-border-strong);
    border-radius: 8px;
    padding: 8px 14px;
    font-weight: 600;
    font-size: 13.5px;
    transition: background-color .15s ease, border-color .15s ease;
}
.comms-wallet-wrapper .cw-btn-ghost:hover { background: var(--tpl-bg-soft); border-color: var(--tpl-text-muted); color: #374151; }

/* ── Drawers ── */
.comms-wallet-wrapper .cw-drawer-overlay {
    position: fixed;
    inset: 0;
    background: rgba(17, 24, 39, .45);
    z-index: 1055;
    opacity: 0;
    visibility: hidden;
    transition: opacity .22s ease, visibility .22s ease;
}
.comms-wallet-wrapper .cw-drawer-overlay.show { opacity: 1; visibility: visible; }
.comms-wallet-wrapper .cw-drawer {
    position: fixed;
    top: 0;
    right: 0;
    height: 100vh;
    width: 400px;
    max-width: 94vw;
    background: #fff;
    z-index: 1060;
    box-shadow: -8px 0 30px rgba(17, 24, 39, .18);
    display: flex;
    flex-direction: column;
    transform: translateX(105%);
    transition: transform .25s ease;
}
.comms-wallet-wrapper .cw-drawer.open { transform: translateX(0); }
.comms-wallet-wrapper .cw-drawer-head {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 8px;
    padding: 14px 16px;
    border-bottom: 1px solid var(--tpl-divider);
    font-weight: 700;
    font-size: 15px;
    color: var(--tpl-text);
    flex-shrink: 0;
}
.comms-wallet-wrapper .cw-drawer-close {
    width: 32px; height: 32px;
    border: none;
    background: transparent;
    border-radius: 8px;
    color: var(--tpl-text-muted);
    font-size: 14px;
    cursor: pointer;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    transition: background-color .15s ease, color .15s ease;
}
.comms-wallet-wrapper .cw-drawer-close:hover { background: var(--tpl-divider); color: #374151; }
.comms-wallet-wrapper .cw-drawer-body { padding: 16px; overflow-y: auto; flex: 1; }
.comms-wallet-wrapper .cw-drawer-label {
    font-size: 11.5px;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: .5px;
    color: var(--tpl-text-3);
    margin-bottom: 8px;
    display: flex;
    align-items: center;
}
body.cw-drawer-open { overflow: hidden; }

/* ── Channel rows + switches ── */
.comms-wallet-wrapper .cw-channel-row {
    display: flex; align-items: center; gap: 11px;
    padding: 10px 0;
}
.comms-wallet-wrapper .cw-channel-row + .cw-channel-row { border-top: 1px solid var(--tpl-divider); }
.comms-wallet-wrapper .cw-channel-txt { flex: 1; min-width: 0; }
.comms-wallet-wrapper .cw-channel-ico {
    width: 38px; height: 38px; border-radius: 10px; flex-shrink: 0;
    display: flex; align-items: center; justify-content: center; font-size: 16px;
}
.comms-wallet-wrapper .cw-channel-ico.is-wa  { background: var(--tpl-green-soft); color: var(--tpl-green-2); }
.comms-wallet-wrapper .cw-channel-ico.is-sms { background: var(--tpl-primary-soft); color: var(--tpl-primary); }
.comms-wallet-wrapper .cw-channel-name { font-weight: 600; font-size: 13.5px; color: var(--tpl-text); }
.comms-wallet-wrapper .cw-channel-sub { font-size: 12px; color: var(--tpl-text-3); }
.comms-wallet-wrapper .cw-note { font-size: 12px; color: var(--tpl-text-3); margin: 10px 0 12px; }

.comms-wallet-wrapper .tplw-switch { position: relative; display: inline-block; width: 38px; height: 21px; flex-shrink: 0; cursor: pointer; }
.comms-wallet-wrapper .tplw-switch input { opacity: 0; width: 0; height: 0; }
.comms-wallet-wrapper .tplw-switch .slider {
    position: absolute; inset: 0;
    background: var(--tpl-border-strong); border-radius: 999px;
    transition: background-color .15s ease;
}
.comms-wallet-wrapper .tplw-switch .slider:before {
    content: ''; position: absolute;
    height: 17px; width: 17px; left: 2px; top: 2px;
    background: #fff; border-radius: 50%;
    transition: transform .15s ease;
    box-shadow: 0 1px 2px rgba(0,0,0,.2);
}
.comms-wallet-wrapper .tplw-switch input:checked + .slider { background: var(--tpl-primary); }
.comms-wallet-wrapper .tplw-switch input:checked + .slider:before { transform: translateX(17px); }

/* ── Table ── */
.comms-wallet-wrapper .cw-table thead th {
    background: var(--tpl-bg-soft);
    color: var(--tpl-text-3);
    font-size: 11.5px;
    font-weight: 600;
    text-transform: uppercase;
    letter-spacing: .4px;
    border-top: 0;
    border-bottom: 2px solid var(--tpl-border-strong);
    border-right: 1px solid var(--tpl-border);
    padding: 10px 16px;
    position: sticky; top: 0; z-index: 1;
}
.comms-wallet-wrapper .cw-table thead th:last-child { border-right: 0; }
.comms-wallet-wrapper .cw-table tbody td {
    padding: 12px 16px;
    border-top: 0;
    border-bottom: 1px solid var(--tpl-border);
    border-right: 1px solid var(--tpl-border);
    vertical-align: middle;
    font-size: 13.5px;
    color: #374151;
}
.comms-wallet-wrapper .cw-table tbody td:last-child { border-right: 0; }
.comms-wallet-wrapper .cw-table tbody tr { transition: background-color .12s ease; }
.comms-wallet-wrapper .cw-table tbody tr:hover { background: var(--tpl-primary-soft); }
.comms-wallet-wrapper .cw-td-strong { font-weight: 600; color: var(--tpl-text); }
.comms-wallet-wrapper .cw-td-sub { font-size: 12px; color: var(--tpl-text-3); }
.comms-wallet-wrapper .cw-amt-credit { color: var(--tpl-green-2) !important; }
.comms-wallet-wrapper .cw-amt-debit { color: var(--tpl-red) !important; }
.comms-wallet-wrapper .cw-text-indigo { color: var(--tpl-primary); }

.comms-wallet-wrapper .cw-chip {
    display: inline-block;
    font-size: .68rem;
    font-weight: 600;
    border-radius: 999px;
    padding: 2px 9px;
}
.comms-wallet-wrapper .cw-chip.is-credit { background: var(--tpl-green-soft); color: var(--tpl-green-2); }
.comms-wallet-wrapper .cw-chip.is-debit { background: var(--tpl-red-soft); color: var(--tpl-red); }
.comms-wallet-wrapper .cw-chip.is-muted { background: var(--tpl-divider); color: var(--tpl-text-3); }

.comms-wallet-wrapper .cw-empty { text-align: center; padding: 56px 20px; }
.comms-wallet-wrapper .cw-empty-ico {
    width: 52px; height: 52px; margin: 0 auto 12px;
    border-radius: 50%; background: var(--tpl-primary-soft); color: var(--tpl-primary);
    display: flex; align-items: center; justify-content: center; font-size: 20px;
}
.comms-wallet-wrapper .cw-empty-title { font-weight: 600; color: var(--tpl-text); }
.comms-wallet-wrapper .cw-empty-sub { font-size: 13px; color: var(--tpl-text-3); }

/* ── Mobile polish ── */
@media (max-width: 575.98px) {
    .comms-wallet-wrapper .cw-hero-balance { width: 100%; }
    .comms-wallet-wrapper .cw-hero-actions { width: 100%; margin-left: 0; }
    .comms-wallet-wrapper .cw-hero-actions > * { flex: 1 1 auto; text-align: center; }
}
</style>
@stop

@section('js')
<script>
(function () {
    var overlay = document.getElementById('cwDrawerOverlay');
    var openDrawer = null;

    function open(id) {
        var drawer = document.getElementById(id);
        if (!drawer) return;
        if (openDrawer && openDrawer !== drawer) close();
        openDrawer = drawer;
        drawer.classList.add('open');
        drawer.setAttribute('aria-hidden', 'false');
        overlay.classList.add('show');
        document.body.classList.add('cw-drawer-open');
    }

    function close() {
        if (!openDrawer) return;
        openDrawer.classList.remove('open');
        openDrawer.setAttribute('aria-hidden', 'true');
        openDrawer = null;
        overlay.classList.remove('show');
        document.body.classList.remove('cw-drawer-open');
    }

    document.querySelectorAll('[data-cw-drawer]').forEach(function (btn) {
        btn.addEventListener('click', function (e) {
            e.preventDefault();
            open(this.dataset.cwDrawer);
        });
    });
    document.querySelectorAll('[data-cw-close]').forEach(function (btn) {
        btn.addEventListener('click', close);
    });
    overlay.addEventListener('click', close);
    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape') close();
    });

    document.querySelectorAll('.cw-preset-btn').forEach(function (btn) {
        btn.addEventListener('click', function () {
            document.getElementById('amount').value = this.dataset.amount;
            document.querySelectorAll('.cw-preset-btn').forEach(function (b) { b.classList.remove('active'); });
            this.classList.add('active');
        });
    });
})();
</script>
@stop
