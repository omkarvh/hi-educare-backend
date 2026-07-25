@extends('adminlte::page')

@section('title', 'Comms Rate Cards')

@section('content_header')
<div class="d-flex flex-wrap align-items-center justify-content-between">
    <div>
        <h3 class="mb-0">Communication Rate Cards</h3>
        <small class="text-muted">Per-message WhatsApp &amp; SMS pricing</small>
    </div>
    <a href="{{ route('superadmin.comms.wallets.index') }}" class="btn tpl-btn-ghost">
        <i class="fas fa-wallet mr-1"></i> Wallet Oversight
    </a>
</div>
@stop

@section('content')

@if (session('success'))<div class="tpl-banner is-success mb-3"><i class="fas fa-check-circle"></i> {{ session('success') }}</div>@endif
@if (session('error'))<div class="tpl-banner is-danger mb-3"><i class="fas fa-ban"></i> {{ session('error') }}</div>@endif

<div class="row tpl-form">
    <div class="col-lg-8 mb-3">
        <div class="tpl-card no-hover">
            <div class="tpl-card-head">
                <h3 class="tpl-card-title"><i class="fas fa-tags"></i> Per-message Pricing ({{ platform_currency_symbol() }})</h3>
            </div>
            <div class="table-responsive">
                <table class="table tpl-table mb-0">
                    <thead>
                        <tr>
                            <th>Channel</th>
                            <th>Category</th>
                            <th>Country</th>
                            <th style="width: 130px;">Rate ({{ platform_currency_symbol() }})</th>
                            <th style="width: 130px;">Cost ({{ platform_currency_symbol() }})</th>
                            <th style="width: 90px;">Margin</th>
                            <th style="width: 80px;" class="text-center">Active</th>
                            <th style="width: 110px;" class="text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($rates as $rate)
                            <tr>
                                <form action="{{ route('superadmin.comms.rates.update', $rate) }}" method="POST">
                                    @csrf @method('PUT')
                                    @php $margin = $rate->cost !== null ? (float) $rate->rate - (float) $rate->cost : null; @endphp
                                    <td class="align-middle text-capitalize cw-channel">{{ $rate->channel }}</td>
                                    <td class="align-middle">{{ $rate->category ?? 'Any (fallback)' }}</td>
                                    <td class="align-middle">
                                        @if($rate->country)
                                            <span class="tpl-chip is-blue">{{ $rate->country }}</span>
                                        @else
                                            <span class="text-muted">Any</span>
                                        @endif
                                    </td>
                                    <td><input type="number" step="0.0001" min="0" name="rate" class="form-control form-control-sm" value="{{ $rate->rate }}"></td>
                                    <td><input type="number" step="0.0001" min="0" name="cost" class="form-control form-control-sm" value="{{ $rate->cost }}" placeholder="—"></td>
                                    <td class="align-middle">
                                        @if ($margin !== null)
                                            <span class="tpl-chip {{ $margin >= 0 ? 'is-green' : 'is-red' }}">{{ platform_currency_symbol() }}{{ number_format($margin, 4) }}</span>
                                        @else
                                            <span class="text-muted">—</span>
                                        @endif
                                    </td>
                                    <td class="align-middle text-center">
                                        <label class="tpl-switch mb-0">
                                            <input type="checkbox" id="active-{{ $rate->id }}" name="is_active" value="1" {{ $rate->is_active ? 'checked' : '' }}>
                                            <span class="slider"></span>
                                        </label>
                                    </td>
                                    <td class="align-middle text-right text-nowrap">
                                        <button type="submit" class="tpl-icon-btn is-save" title="Save"><i class="fas fa-save"></i></button>
                                </form>
                                        <form action="{{ route('superadmin.comms.rates.destroy', $rate) }}" method="POST" class="d-inline m-0" onsubmit="return confirm('Delete this rate?')">
                                            @csrf @method('DELETE')
                                            <button type="submit" class="tpl-icon-btn is-danger" title="Delete"><i class="fas fa-trash"></i></button>
                                        </form>
                                    </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="8">
                                    <div class="tpl-empty">
                                        <div class="tpl-empty-ico"><i class="fas fa-tags"></i></div>
                                        <div class="tpl-empty-title">No rates configured</div>
                                        <div class="tpl-empty-sub">Add a rate on the right to get started.</div>
                                    </div>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="col-lg-4 mb-3">
        <div class="tpl-card no-hover">
            <div class="tpl-card-head">
                <h3 class="tpl-card-title"><i class="fas fa-plus-circle"></i> Add Rate</h3>
            </div>
            <form action="{{ route('superadmin.comms.rates.store') }}" method="POST">
                @csrf
                <div class="tpl-card-body">
                    <div class="form-group">
                        <label>Channel</label>
                        <select name="channel" id="channel" class="form-control" required>
                            <option value="whatsapp">WhatsApp</option>
                            <option value="sms">SMS</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Category</label>
                        <select name="category" id="category" class="form-control">
                            <option value="">Any (per-channel fallback)</option>
                            @foreach ($categories as $ch => $cats)
                                @foreach ($cats as $cat)
                                    <option value="{{ $cat }}" data-channel="{{ $ch }}">{{ ucfirst($cat) }}</option>
                                @endforeach
                            @endforeach
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Destination Country</label>
                        <input type="text" name="country" class="form-control text-uppercase" maxlength="2" pattern="[A-Za-z]{2}" placeholder="e.g. IN, US, NG — blank = any">
                        <small class="form-text text-muted">2-letter ISO code. Recipients are matched by their number's dial code (+91 → IN); local-format numbers use the "Any" rate. A country row overrides the generic one — price expensive destinations here.</small>
                    </div>
                    <div class="form-group">
                        <label>Rate ({{ platform_currency_symbol() }} per message)</label>
                        <input type="number" step="0.0001" min="0" name="rate" class="form-control" required>
                    </div>
                    <div class="form-group mb-0">
                        <label>Wholesale Cost ({{ platform_currency_symbol() }}, optional)</label>
                        <input type="number" step="0.0001" min="0" name="cost" class="form-control" placeholder="For margin reporting">
                    </div>
                </div>
                <div class="tpl-card-foot">
                    <button type="submit" class="btn tpl-btn-primary btn-block">Add Rate</button>
                </div>
            </form>
        </div>
    </div>
</div>
@stop

@section('css')
<style>
    .cw-channel { font-weight: 700; color: var(--tpl-text); }
    .tpl-icon-btn.is-save:hover { background: var(--tpl-green-soft); color: var(--tpl-green); }
</style>
@stop

@section('js')
<script>
    // Show only categories valid for the chosen channel.
    var channelSel = document.getElementById('channel');
    var catSel = document.getElementById('category');
    function filterCats() {
        var ch = channelSel.value;
        Array.from(catSel.options).forEach(function (opt) {
            if (!opt.dataset.channel) return; // "Any" always shown
            opt.hidden = opt.dataset.channel !== ch;
        });
        catSel.value = '';
    }
    channelSel.addEventListener('change', filterCats);
    filterCats();
</script>
@stop
