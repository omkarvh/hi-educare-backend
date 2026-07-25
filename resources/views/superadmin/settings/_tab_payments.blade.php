<form action="{{ route('superadmin.settings.update') }}" method="POST">
    @csrf
    <h5 class="section-header header-success"><i class="fas fa-credit-card"></i> Subscription Payment Settings</h5>

    <div class="form-group">
        <label>Default Currency for Subscriptions</label>
        <select name="currency_code" id="currency_selector" class="form-control select2 @error('currency_code') is-invalid @enderror" style="width:100%">
            @foreach($currencies as $code => $currency)
            <option value="{{ $code }}" data-symbol="{{ $currency['symbol'] }}" {{ (old('currency_code', $settings['currency_code'] ?? platform_currency_code())) == $code ? 'selected' : '' }}>
                {{ $currency['name'] }} ({{ $currency['symbol'] }})
            </option>
            @endforeach
        </select>
        <input type="hidden" name="currency_symbol" id="currency_symbol_input" value="{{ old('currency_symbol', $settings['currency_symbol'] ?? '₹') }}">
        @error('currency_code')<span class="invalid-feedback">{{ $message }}</span>@enderror
    </div>
    <div class="form-group">
        <label>Platform Payment Mode</label>
        <select name="platform_payment_mode" class="form-control @error('platform_payment_mode') is-invalid @enderror">
            <option value="sandbox" {{ (old('platform_payment_mode', $settings['platform_payment_mode'] ?? 'sandbox')) == 'sandbox' ? 'selected' : '' }}>Sandbox (Test Mode)</option>
            <option value="live" {{ (old('platform_payment_mode', $settings['platform_payment_mode'] ?? '')) == 'live' ? 'selected' : '' }}>Live (Accept Real Payments)</option>
        </select>
        @error('platform_payment_mode')<span class="invalid-feedback">{{ $message }}</span>@enderror
    </div>

    <div class="tab-save-bar text-right">
        <button type="submit" class="btn btn-primary"><i class="fas fa-save mr-1"></i> Save Payments</button>
    </div>
</form>
