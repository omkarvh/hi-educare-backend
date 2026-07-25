{{-- Single schema-driven credential input for the superadmin gateway form. --}}
<div class="form-group">
    <label>{{ $field['label'] }}</label>
    <input type="{{ ($type ?? 'text') === 'password' ? 'password' : 'text' }}"
           name="credentials[{{ $key }}]"
           class="form-control @error('credentials.'.$key) is-invalid @enderror"
           value="{{ $val }}"
           autocomplete="off">
    @if(!empty($field['help']))<small class="form-text text-muted">{{ $field['help'] }}</small>@endif
    @error('credentials.'.$key)<span class="invalid-feedback">{{ $message }}</span>@enderror
</div>
