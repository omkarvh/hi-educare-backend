{{-- Native "Payment Gateway" panel. Posts to school.gateways.update (PUT).
     The schema-driven show/enable-only-selected-gateway logic + instructions +
     payment-mode hiding is delegated from the shell JS (enhanceGateway()), since
     injected HTML can't run inline <script>. --}}
@php
    $__gwMeta = collect($gatewaySchemas)->map(fn ($s) => ['flow' => is_array($s) ? ($s['flow'] ?? 'js_modal') : 'js_modal'])->all();
@endphp
<div class="sch-hub-panel-head">
    <h2><i class="{{ $section['icon'] ?? 'fas fa-credit-card' }} text-primary"></i> {{ $section['label'] }}</h2>
    @if(!empty($section['blurb']))<p>{{ $section['blurb'] }}</p>@endif
</div>

<form action="{{ route('school.gateways.update') }}" method="POST" data-gateway-meta='{{ json_encode($__gwMeta) }}'>
    @csrf
    @method('PUT')
    <div class="row">
        <div class="col-lg-8">
            <div class="sch-hub-reused">
                <div class="form-group">
                    <div class="custom-control custom-switch custom-switch-off-danger custom-switch-on-success">
                        <input type="hidden" name="online_fee_payment_enabled" value="0">
                        <input type="checkbox" class="custom-control-input" id="online_fee_payment_enabled" name="online_fee_payment_enabled" value="1" {{ old('online_fee_payment_enabled', $school->online_fee_payment_enabled) ? 'checked' : '' }}>
                        <label class="custom-control-label" for="online_fee_payment_enabled">Allow parents to pay school fees online through the Parent Portal.</label>
                    </div>
                </div>

                <div id="gateway_config_fields" style="{{ old('online_fee_payment_enabled', $school->online_fee_payment_enabled) ? '' : 'display:none;' }}">
                    <hr>
                    <div class="form-group">
                        <label for="gateway_id">Payment Provider</label>
                        <select name="gateway_id" id="gateway_id" class="form-control @error('gateway_id') is-invalid @enderror">
                            <option value="">-- Select a Gateway --</option>
                            @foreach($availableGateways as $gateway)
                                <option value="{{ $gateway->id }}" {{ old('gateway_id', $schoolGateway->id ?? null) == $gateway->id ? 'selected' : '' }}>
                                    {{ $gatewaySchemas[$gateway->id]['display_name'] ?? $gateway->name }}@if(!empty($gatewaySchemas[$gateway->id]['region'])) — {{ $gatewaySchemas[$gateway->id]['region'] }} @endif
                                </option>
                            @endforeach
                        </select>
                        @error('gateway_id')<span class="invalid-feedback d-block">{{ $message }}</span>@enderror
                    </div>

                    <div class="form-group" id="payment_mode_group">
                        <label for="payment_mode">Payment Mode</label>
                        <select name="payment_mode" id="payment_mode" class="form-control @error('payment_mode') is-invalid @enderror">
                            <option value="sandbox" {{ old('payment_mode', $school->payment_mode) == 'sandbox' ? 'selected' : '' }}>Sandbox (Test Mode)</option>
                            <option value="live" {{ old('payment_mode', $school->payment_mode) == 'live' ? 'selected' : '' }}>Live (Accept Real Payments)</option>
                        </select>
                        @error('payment_mode')<span class="invalid-feedback d-block">{{ $message }}</span>@enderror
                    </div>

                    {{-- Schema-driven credential blocks; only the selected gateway's
                         inputs are enabled (the shell JS keeps this in sync). --}}
                    @foreach($availableGateways as $gateway)
                        @php
                            $schema = $gatewaySchemas[$gateway->id] ?? null;
                            $fields = $schema['fields'] ?? [];
                            $isSelected = old('gateway_id', $schoolGateway->id ?? null) == $gateway->id;
                            $storedCreds = ($schoolGateway && $schoolGateway->id == $gateway->id) ? ($schoolGateway->pivot->credentials ?? []) : [];
                            $liveFields = collect($fields)->where('scope', 'live');
                            $sandboxFields = collect($fields)->where('scope', 'sandbox');
                            $sharedFields = collect($fields)->where('scope', 'shared');
                        @endphp
                        <div class="gateway-fields" data-gateway-fields="{{ $gateway->id }}" style="{{ $isSelected ? '' : 'display:none;' }}">
                            @if($liveFields->isNotEmpty())
                                <div class="card card-success mt-3"><div class="card-header"><h3 class="card-title">Live Credentials</h3></div><div class="card-body">
                                    @foreach($liveFields as $field)@include('school.gateways._field', ['field' => $field, 'gatewayId' => $gateway->id, 'isSelected' => $isSelected, 'value' => old('credentials.'.$field['key'], $storedCreds[$field['key']] ?? '')])@endforeach
                                </div></div>
                            @endif
                            @if($sandboxFields->isNotEmpty())
                                <div class="card card-warning"><div class="card-header"><h3 class="card-title">Sandbox / Test Credentials</h3></div><div class="card-body">
                                    @foreach($sandboxFields as $field)@include('school.gateways._field', ['field' => $field, 'gatewayId' => $gateway->id, 'isSelected' => $isSelected, 'value' => old('credentials.'.$field['key'], $storedCreds[$field['key']] ?? '')])@endforeach
                                </div></div>
                            @endif
                            @if($sharedFields->isNotEmpty())
                                <div class="card card-info"><div class="card-header"><h3 class="card-title">Webhook / Shared Settings</h3></div><div class="card-body">
                                    <div class="form-group">
                                        <label>Webhook URL (paste this into your gateway dashboard)</label>
                                        <input type="text" class="form-control" readonly value="{{ route('webhooks.handle', ['provider' => strtolower($gateway->name)]) }}" onclick="this.select()">
                                    </div>
                                    @foreach($sharedFields as $field)@include('school.gateways._field', ['field' => $field, 'gatewayId' => $gateway->id, 'isSelected' => $isSelected, 'value' => old('credentials.'.$field['key'], $storedCreds[$field['key']] ?? '')])@endforeach
                                </div></div>
                            @endif
                        </div>
                    @endforeach

                    <hr>
                    <h5>Online Payment Surcharge (Optional)</h5>
                    <p class="text-muted">Add a surcharge to online payments to cover gateway fees. It is added to the amount the parent pays.</p>
                    <div class="row">
                        <div class="col-md-6 form-group">
                            <label for="charge_type">Charge Type</label>
                            <select name="charge_type" id="charge_type" class="form-control">
                                <option value="percentage" {{ $schoolGateway?->pivot->charge_type == 'percentage' ? 'selected' : '' }}>Percentage (%)</option>
                                <option value="fixed" {{ $schoolGateway?->pivot->charge_type == 'fixed' ? 'selected' : '' }}>Fixed Amount</option>
                            </select>
                        </div>
                        <div class="col-md-6 form-group">
                            <label for="charge_amount">Charge Amount / Percentage</label>
                            <input type="number" step="0.01" name="charge_amount" id="charge_amount" class="form-control" value="{{ $schoolGateway?->pivot->charge_amount ?? 0 }}">
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-lg-4">
            <div class="sch-hub-reused">
                <div class="section-header header-info"><i class="fas fa-info-circle"></i> Setup Instructions</div>
                <div id="instructions_default">
                    <p><strong>Enable Online Payments:</strong> turn on the switch, then choose your Payment Provider. The exact fields and steps for that provider appear here.</p>
                    <p class="mb-0"><strong>Payment Mode:</strong> use <em>Sandbox</em> to test with fake cards, then switch to <em>Live</em> for real money.</p>
                </div>
                @foreach($availableGateways as $gateway)
                    @php $schema = $gatewaySchemas[$gateway->id] ?? null; @endphp
                    <div class="gateway-instructions" data-gateway-instructions="{{ $gateway->id }}" style="display:none;">
                        <h6 class="mb-2 font-weight-bold">{{ $schema['display_name'] ?? $gateway->name }} setup</h6>
                        @if(!empty($schema['setup_steps']))
                            <ol class="pl-3">@foreach($schema['setup_steps'] as $step)<li class="mb-2">{{ $step }}</li>@endforeach</ol>
                        @endif
                        <p class="mb-1"><strong>Webhook URL:</strong></p>
                        <input type="text" class="form-control form-control-sm mb-2" readonly value="{{ route('webhooks.handle', ['provider' => strtolower($gateway->name)]) }}" onclick="this.select()">
                        @if(!empty($schema['docs_url']))<a href="{{ $schema['docs_url'] }}" target="_blank" rel="noopener"><i class="fas fa-external-link-alt"></i> Official documentation</a>@endif
                    </div>
                @endforeach
            </div>
        </div>
    </div>

    <div class="sch-hub-savebar">
        <button type="submit" class="btn btn-primary"><i class="fas fa-save mr-2"></i> Save Payment Gateway</button>
    </div>
</form>
