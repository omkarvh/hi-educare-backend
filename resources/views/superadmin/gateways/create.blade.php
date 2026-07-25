@extends('adminlte::page')
@section('title', 'Add New Gateway')
@section('content_header')
<h1>Add New Gateway</h1>
@stop

@section('content')
<form method="POST" action="{{ route('superadmin.gateways.store') }}">
    @csrf
    <div class="card card-primary">
        <div class="card-header">
            <h3 class="card-title">Gateway Details</h3>
        </div>
        <div class="card-body">

            <div class="alert alert-info">
                <h5><i class="icon fas fa-info"></i> Current Payment Mode: <strong>{{ strtoupper($currentMode ?? 'SANDBOX') }}</strong></h5>
                Pick a gateway below — its required fields appear automatically. Only gateways that have a matching driver class and aren't added yet are listed.
            </div>

            @if(empty($available))
            <div class="alert alert-warning">
                All available gateway drivers are already added. To add a brand-new gateway, create
                <code>App\Services\Gateways\&lt;Name&gt;Gateway</code> first.
            </div>
            @endif

            <div class="form-group">
                <label>Gateway</label>
                <select name="name" id="gateway_name" class="form-control @error('name') is-invalid @enderror" required>
                    <option value="">-- Select a Gateway --</option>
                    @foreach($available as $name => $schema)
                        <option value="{{ $name }}" {{ old('name') == $name ? 'selected' : '' }}>
                            {{ $schema['display_name'] ?? $name }}@if(!empty($schema['region'])) — {{ $schema['region'] }}@endif
                        </option>
                    @endforeach
                </select>
                @error('name')<span class="invalid-feedback d-block">{{ $message }}</span>@enderror
            </div>

            <input type="hidden" name="type" value="payment">
            <hr>

            @foreach($available as $name => $schema)
                @php
                    $fields = $schema['fields'] ?? [];
                    $isSelected = old('name') == $name;
                    $liveFields = collect($fields)->where('scope', 'live');
                    $sandboxFields = collect($fields)->where('scope', 'sandbox');
                    $sharedFields = collect($fields)->where('scope', 'shared');
                @endphp
                <div class="gateway-fields" data-gateway-fields="{{ $name }}" style="{{ $isSelected ? '' : 'display:none;' }}">
                    @if($liveFields->isNotEmpty())
                    <div class="card card-success"><div class="card-header"><h3 class="card-title">Live Credentials</h3></div><div class="card-body">
                        @foreach($liveFields as $field)
                        <div class="form-group"><label>{{ $field['label'] }}</label>
                            <input type="{{ ($field['type'] ?? 'text') === 'password' ? 'password' : 'text' }}" name="credentials[{{ $field['key'] }}]" class="form-control" value="{{ old('credentials.'.$field['key']) }}" autocomplete="off" {{ $isSelected ? '' : 'disabled' }}>
                            @if(!empty($field['help']))<small class="form-text text-muted">{{ $field['help'] }}</small>@endif
                        </div>
                        @endforeach
                    </div></div>
                    @endif
                    @if($sandboxFields->isNotEmpty())
                    <div class="card card-warning"><div class="card-header"><h3 class="card-title">Sandbox / Test Credentials</h3></div><div class="card-body">
                        @foreach($sandboxFields as $field)
                        <div class="form-group"><label>{{ $field['label'] }}</label>
                            <input type="{{ ($field['type'] ?? 'text') === 'password' ? 'password' : 'text' }}" name="credentials[{{ $field['key'] }}]" class="form-control" value="{{ old('credentials.'.$field['key']) }}" autocomplete="off" {{ $isSelected ? '' : 'disabled' }}>
                            @if(!empty($field['help']))<small class="form-text text-muted">{{ $field['help'] }}</small>@endif
                        </div>
                        @endforeach
                    </div></div>
                    @endif
                    @if($sharedFields->isNotEmpty())
                    <div class="card card-info"><div class="card-header"><h3 class="card-title">Webhook / Shared Settings</h3></div><div class="card-body">
                        @foreach($sharedFields as $field)
                        <div class="form-group"><label>{{ $field['label'] }}</label>
                            <input type="{{ ($field['type'] ?? 'text') === 'password' ? 'password' : 'text' }}" name="credentials[{{ $field['key'] }}]" class="form-control" value="{{ old('credentials.'.$field['key']) }}" autocomplete="off" {{ $isSelected ? '' : 'disabled' }}>
                            @if(!empty($field['help']))<small class="form-text text-muted">{{ $field['help'] }}</small>@endif
                        </div>
                        @endforeach
                    </div></div>
                    @endif
                </div>
            @endforeach

            <hr>
            <div class="form-group">
                <label>Status</label>
                <select name="is_active" class="form-control">
                    <option value="1" {{ old('is_active', '1') == '1' ? 'selected' : '' }}>Active</option>
                    <option value="0" {{ old('is_active') == '0' ? 'selected' : '' }}>Inactive</option>
                </select>
            </div>
        </div>
        <div class="card-footer">
            <button type="submit" class="btn btn-primary">Save Gateway</button>
        </div>
    </div>
</form>
@stop

@section('js')
<script>
    document.addEventListener('DOMContentLoaded', function () {
        const select = document.getElementById('gateway_name');
        function refresh() {
            const name = select.value;
            document.querySelectorAll('.gateway-fields').forEach(function (block) {
                const match = block.getAttribute('data-gateway-fields') === name;
                block.style.display = match ? 'block' : 'none';
                block.querySelectorAll('input, select, textarea').forEach(el => el.disabled = !match);
            });
        }
        select.addEventListener('change', refresh);
        refresh();
    });
</script>
@stop
