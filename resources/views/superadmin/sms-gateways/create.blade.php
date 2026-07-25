@extends('adminlte::page')
@section('title', 'Add SMS Gateway')
@section('content_header')<h1>Add SMS Gateway</h1>@stop
@section('content')

@if ($errors->any())
    <div class="alert alert-danger">
        <ul>
            @foreach ($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>
@endif

@if(empty($available))
    <div class="alert alert-info">
        Every registered gateway already has a row. To add a brand-new provider, add its class to
        <code>app/Services/SmsGateways/</code> — it will appear here automatically.
    </div>
@endif

<form method="POST" action="{{ route('superadmin.sms-gateways.store') }}">
    @csrf
    <div class="card card-primary">
        <div class="card-body">
            <div class="form-group">
                <label>Provider</label>
                <select name="name" id="gateway_name_select" class="form-control" required {{ empty($available) ? 'disabled' : '' }}>
                    @foreach($available as $name => $schema)
                        <option value="{{ $name }}" {{ old('name') === $name ? 'selected' : '' }}>
                            {{ $schema['display_name'] }} — {{ ($schema['channel'] ?? 'sms') === 'whatsapp' ? 'WhatsApp' : 'SMS' }} ({{ $schema['region'] ?? 'Global' }})
                        </option>
                    @endforeach
                </select>
                <small class="form-text text-muted">Only providers with a registered gateway class are listed.</small>
            </div>
            <hr>
            <h5>Credentials</h5>

            @php $initialGateway = old('name', array_key_first($available ?: [])); @endphp
            @foreach($available as $name => $schema)
                @php $fsActive = $name === $initialGateway; @endphp
                <div class="gateway-fieldset" data-gateway="{{ $name }}" style="{{ $fsActive ? '' : 'display:none' }}">
                    @include('superadmin.sms-gateways._fields', ['schema' => $schema, 'c' => [], 'prefix' => 'new_' . $name . '_', 'disabled' => !$fsActive])
                </div>
            @endforeach

            <hr>
            <div class="form-group">
                <label>Status</label>
                <select name="is_active" class="form-control">
                    <option value="1">Active</option>
                    <option value="0">Inactive</option>
                </select>
            </div>
        </div>
        <div class="card-footer"><button type="submit" class="btn btn-primary" {{ empty($available) ? 'disabled' : '' }}>Save Gateway</button></div>
    </div>
</form>
@stop

@push('js')
<script>
(function () {
    const select = document.getElementById('gateway_name_select');
    if (!select) return;

    function toggleFieldsets() {
        document.querySelectorAll('.gateway-fieldset').forEach(function (set) {
            const active = set.dataset.gateway === select.value;
            set.style.display = active ? '' : 'none';
            // Only the visible fieldset may submit credential inputs — hidden
            // duplicates share the same credentials[...] names.
            set.querySelectorAll('input, select, textarea').forEach(function (el) {
                el.disabled = !active;
            });
        });
    }

    select.addEventListener('change', toggleFieldsets);
    toggleFieldsets();
})();
</script>
@endpush
