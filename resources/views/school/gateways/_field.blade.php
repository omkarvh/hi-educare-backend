{{-- A single schema-driven credential input.
     Disabled unless its gateway is the selected one, so hidden gateways
     never submit their (empty) fields and overwrite saved credentials. --}}
@php
    $type = $field['type'] ?? 'text';
    $key = $field['key'];
@endphp
<div class="form-group">
    <label>{{ $field['label'] }}@if(!empty($field['required'])) <span class="text-danger">*</span>@endif</label>
    @if($type === 'textarea')
        <textarea name="credentials[{{ $key }}]" rows="3" class="form-control @error('credentials.'.$key) is-invalid @enderror" {{ $isSelected ? '' : 'disabled' }}>{{ $value }}</textarea>
    @else
        <input type="{{ $type === 'password' ? 'password' : 'text' }}"
               name="credentials[{{ $key }}]"
               class="form-control @error('credentials.'.$key) is-invalid @enderror"
               value="{{ $value }}"
               autocomplete="off"
               {{ $isSelected ? '' : 'disabled' }}>
    @endif
    @if(!empty($field['help']))<small class="form-text text-muted">{{ $field['help'] }}</small>@endif
    @error('credentials.'.$key)<span class="invalid-feedback d-block">{{ $message }}</span>@enderror
</div>
