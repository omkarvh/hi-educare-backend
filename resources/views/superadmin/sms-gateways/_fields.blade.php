{{-- Schema-driven credential fields for one gateway (SMS or WhatsApp).
     Expects: $schema (from a registry's schemaFor), $c (saved credentials array),
     optional $prefix for input-id uniqueness when several fieldsets share a page,
     optional $fieldPrefix for the input NAME root (default "credentials" →
     credentials[key]; e.g. "whatsapp_config[credentials]"). --}}
@php
    $prefix = $prefix ?? '';
    $fieldPrefix = $fieldPrefix ?? 'credentials';
    $c = $c ?? [];
    $steps = $schema['setup_steps'] ?? [];
    $docs = $schema['docs_url'] ?? null;
    // Server-rendered disabled state for inactive fieldsets on multi-provider
    // pages (only the active provider may submit its credentials[...] names).
    $disabledAttr = !empty($disabled) ? 'disabled' : '';
@endphp

@if(!empty($steps) || $docs)
    <div class="alert alert-info small">
        @foreach($steps as $step)
            <div>{{ $step }}</div>
        @endforeach
        @if($docs)
            <div class="mt-1"><a href="{{ $docs }}" target="_blank" rel="noopener">Provider documentation <i class="fas fa-external-link-alt fa-xs"></i></a></div>
        @endif
    </div>
@endif

@foreach($schema['fields'] ?? [] as $field)
    @php
        $key = $field['key'];
        $value = $c[$key] ?? ($field['default'] ?? '');
        $id = 'smsf_' . $prefix . $key;
    @endphp
    <div class="form-group">
        <label for="{{ $id }}">{{ $field['label'] }}
            @if(!empty($field['required']))
                <span class="text-danger">*</span>
            @else
                <small class="text-muted">(optional)</small>
            @endif
        </label>

        @if($field['type'] === 'select')
            <select name="{{ $fieldPrefix }}[{{ $key }}]" id="{{ $id }}" class="form-control" {{ $disabledAttr }}>
                @foreach($field['options'] ?? [] as $optValue => $optLabel)
                    <option value="{{ $optValue }}" {{ (string) $value === (string) $optValue ? 'selected' : '' }}>{{ $optLabel }}</option>
                @endforeach
            </select>
        @elseif($field['type'] === 'textarea')
            <textarea name="{{ $fieldPrefix }}[{{ $key }}]" id="{{ $id }}" class="form-control" rows="3" {{ $disabledAttr }}>{{ $value }}</textarea>
        @else
            <input type="{{ $field['type'] === 'password' ? 'password' : 'text' }}"
                   name="{{ $fieldPrefix }}[{{ $key }}]" id="{{ $id }}" class="form-control"
                   value="{{ $value }}" autocomplete="off" {{ $disabledAttr }}>
        @endif

        @if(!empty($field['help']))
            <small class="form-text text-muted">{{ $field['help'] }}</small>
        @endif
    </div>
@endforeach
