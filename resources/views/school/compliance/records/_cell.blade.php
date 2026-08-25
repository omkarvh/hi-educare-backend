{{-- One editable cell in the bulk grid.
     Expects: $f (field array), $recordId, $value.
     data-original carries the rendered value so the dirty tracker can tell a
     real edit from an edit-and-undo. Booleans render as a Yes/No select rather
     than a switch — switches are unreadable at grid density and cannot show
     "not answered yet" as distinct from "no". --}}
@php($name = 'rows[' . $recordId . '][' . $f['key'] . ']')
@php($current = old('rows.' . $recordId . '.' . $f['key'], $value))
@php($current = $current === null ? '' : (string) $current)
@php($hasError = $errors->has('rows.' . $recordId . '.' . $f['key']))

<td class="{{ $hasError ? 'is-dirty' : '' }}">
    @if($f['type'] === 'select')
        <select name="{{ $name }}" class="form-control" data-original="{{ $current }}">
            <option value="">—</option>
            @foreach($f['options'] as $ok => $ol)
                <option value="{{ $ok }}" @selected($current === (string) $ok)>{{ $ol }}</option>
            @endforeach
        </select>
    @elseif($f['type'] === 'boolean')
        <select name="{{ $name }}" class="form-control" data-original="{{ $current }}">
            <option value="">—</option>
            <option value="1" @selected($current === '1')>Yes</option>
            <option value="0" @selected($current === '0')>No</option>
        </select>
    @elseif($f['type'] === 'date')
        <input type="date" name="{{ $name }}" class="form-control" value="{{ $current }}" data-original="{{ $current }}">
    @elseif($f['type'] === 'number')
        <input type="number" name="{{ $name }}" class="form-control" value="{{ $current }}"
               data-original="{{ $current }}" placeholder="—">
    @else
        {{-- The em-dash placeholder is what makes an empty text cell read as a
             FIELD rather than dead space. Without it, borderless text cells look
             blank while the select cells next to them still show their own "—",
             so half the grid looks broken. --}}
        <input type="text" name="{{ $name }}" class="form-control" value="{{ $current }}"
               data-original="{{ $current }}" autocomplete="off" placeholder="—"
               @if($f['sensitive']) spellcheck="false" @endif>
    @endif
</td>
