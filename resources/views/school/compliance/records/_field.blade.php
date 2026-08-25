{{-- Renders one compliance field input. Expects: $f (field array), $value --}}
@php($name = 'values[' . $f['key'] . ']')
@php($id = 'f_' . $f['key'])
<div class="col-md-4 form-group">
    <label for="{{ $id }}">
        {{ $f['label'] }}
        @if($f['required'])<span class="text-danger">*</span>@endif
        @if($f['sensitive'])<span class="badge badge-warning ml-1">PII</span>@endif
    </label>

    @if($f['type'] === 'select')
        <select name="{{ $name }}" id="{{ $id }}" class="form-control">
            <option value="">—</option>
            @foreach($f['options'] as $ok => $ol)
                <option value="{{ $ok }}" @selected((string) old($name, $value) === (string) $ok)>{{ $ol }}</option>
            @endforeach
        </select>
    @elseif($f['type'] === 'boolean')
        <div class="d-flex align-items-center mt-2" style="gap:.5rem;">
            <input type="hidden" name="{{ $name }}" value="0">
            <label class="tpl-switch mb-0">
                <input type="checkbox" id="{{ $id }}" name="{{ $name }}" value="1" @checked((string) old($name, $value) === '1')>
                <span class="slider"></span>
            </label>
            <span>Yes</span>
        </div>
    @elseif($f['type'] === 'date')
        <input type="date" name="{{ $name }}" id="{{ $id }}" class="form-control" value="{{ old($name, $value) }}">
    @elseif($f['type'] === 'number')
        <input type="number" name="{{ $name }}" id="{{ $id }}" class="form-control" value="{{ old($name, $value) }}">
    @elseif($f['type'] === 'textarea')
        <textarea name="{{ $name }}" id="{{ $id }}" class="form-control" rows="2">{{ old($name, $value) }}</textarea>
    @else
        <input type="text" name="{{ $name }}" id="{{ $id }}" class="form-control" value="{{ old($name, $value) }}">
    @endif

    @if(!empty($f['help']))<small class="tpl-card-meta d-block">{{ $f['help'] }}</small>@endif
    @error($name)<div class="text-danger small">{{ $message }}</div>@enderror
</div>
