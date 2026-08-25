{{--
    "Show" scope filter for the exam screens — chooses between the full register
    (default; includes promoted / passed-out pupils so their marks can still be
    finished) and currently-studying only (matches the Student List default).

    Params:
      $scope  current value: 'register' (default) | 'active'
      $name   input name (default 'enrollment_scope')
      $class  extra CSS classes for the <select> (optional)
--}}
<div class="form-group mb-0">
    <label class="font-weight-bold d-block">Show</label>
    <select name="{{ $name ?? 'enrollment_scope' }}" class="form-control {{ $class ?? '' }}">
        <option value="register" {{ ($scope ?? 'register') !== 'active' ? 'selected' : '' }}>
            Full register (incl. promoted)
        </option>
        <option value="active" {{ ($scope ?? '') === 'active' ? 'selected' : '' }}>
            Currently studying only
        </option>
    </select>
</div>
