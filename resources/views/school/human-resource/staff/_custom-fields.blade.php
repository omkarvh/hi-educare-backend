{{--
    Staff custom-field inputs. Shared by create.blade.php and edit.blade.php.

    Expects: $customFields (Collection<CustomField>), $values (field id => stored value).

    These controls sit on an INACTIVE tab pane. A hidden control carrying the
    HTML5 `required` attribute makes the browser abort the submit without being
    able to show its message ("An invalid form control ... is not focusable"),
    so the Save button silently did nothing the moment a staff custom field was
    marked required. Requiredness is therefore enforced server-side in
    StaffController::customFieldRules(); `data-cf-required` is only the hint the
    page script uses to open this tab and point at the field first.
--}}
@php $values = $values ?? []; @endphp

<div class="row">
    @foreach($customFields as $field)
        @php
            $fieldName  = 'custom_fields[' . $field->id . ']';
            $errorKey   = 'custom_fields.' . $field->id;
            $stored     = $values[$field->id] ?? '';
            // A file input cannot be repopulated, so it shows the stored file as a link instead.
            $fieldValue = old($errorKey, $field->type === 'file' ? '' : $stored);
            $invalid    = $errors->has($errorKey) ? ' is-invalid' : '';
            $flag       = $field->is_required ? '1' : '0';
        @endphp
        <div class="form-group col-md-6">
            <label>{{ $field->name }} @if($field->is_required)<span class="text-danger">*</span>@endif</label>

            @if($field->type == 'textarea')
                <textarea name="{{ $fieldName }}" class="form-control{{ $invalid }}" data-cf-required="{{ $flag }}">{{ $fieldValue }}</textarea>
            @elseif($field->type == 'dropdown')
                <select name="{{ $fieldName }}" class="form-control{{ $invalid }}" data-cf-required="{{ $flag }}">
                    <option value="">Select {{ $field->name }}</option>
                    @if(is_array($field->options))
                        @foreach($field->options as $option)
                            <option value="{{ $option }}" {{ $fieldValue == $option ? 'selected' : '' }}>{{ $option }}</option>
                        @endforeach
                    @endif
                </select>
            @elseif($field->type == 'file')
                {{-- An already-stored file satisfies the requirement; re-uploading is optional. --}}
                <input type="file" name="{{ $fieldName }}" class="form-control-file{{ $invalid }}" data-cf-required="{{ $stored ? '0' : $flag }}">
                @if($stored)
                    <small class="form-text text-muted mt-1">
                        Current: <a href="{{ \App\Support\Media::url($stored) }}" target="_blank">View File</a> — leave blank to keep it.
                    </small>
                @endif
            @else
                <input type="{{ in_array($field->type, ['text', 'number', 'date']) ? $field->type : 'text' }}"
                       name="{{ $fieldName }}" class="form-control{{ $invalid }}"
                       value="{{ $fieldValue }}" data-cf-required="{{ $flag }}">
            @endif

            @error($errorKey)<span class="invalid-feedback d-block">{{ $message }}</span>@enderror
        </div>
    @endforeach
</div>
