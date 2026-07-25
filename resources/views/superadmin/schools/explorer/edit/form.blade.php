@extends('adminlte::page')

@section('title', ($mode === 'insert' ? 'New row' : 'Edit') . ' - ' . $table)

@section('content_header')
<div class="d-flex justify-content-between align-items-center">
    <h1>
        <i class="fas fa-{{ $mode === 'insert' ? 'plus' : 'edit' }} text-{{ $mode === 'insert' ? 'primary' : 'warning' }}"></i>
        {{ $mode === 'insert' ? 'New row in' : 'Edit' }} <span class="text-muted">{{ $table }}</span>
        @if($mode !== 'insert') <span class="text-muted">#{{ $id }}</span> @endif
    </h1>
    <a href="{{ $mode === 'insert'
        ? route('superadmin.schools.explorer.table', [$school->id, $table])
        : route('superadmin.schools.explorer.record', [$school->id, $table, $id]) }}"
       class="btn btn-secondary"><i class="fas fa-times"></i> Cancel</a>
</div>
<small class="text-muted">School: {{ $school->name }} (ID: {{ $school->id }})</small>
@stop

@section('content')
@include('superadmin.schools.explorer.edit._flash')

<div class="callout callout-warning">
    <i class="fas fa-exclamation-triangle"></i> You are about to {{ $mode === 'insert' ? 'create a new record' : 'modify a live record' }}.
    Nothing is saved yet — the next screen shows a diff and asks you to confirm. <code>school_id</code> and <code>id</code> are locked.
</div>

<form method="POST" action="{{ $mode === 'insert'
        ? route('superadmin.schools.explorer.create.preview', [$school->id, $table])
        : route('superadmin.schools.explorer.edit.preview', [$school->id, $table, $id]) }}">
    @csrf
    <div class="card card-{{ $mode === 'insert' ? 'primary' : 'warning' }} card-outline">
        <div class="card-body">
            @foreach($columns as $col => $meta)
                @php
                    $isProtected = in_array($col, $protected, true);
                    $isSchool = $col === 'school_id';
                    $isAuto = str_contains($meta['extra'], 'auto_increment');
                    $required = !$meta['null'] && $meta['default'] === null && !$isAuto && !$isSchool;
                    $current = old('f.' . $col, $row[$col] ?? null);
                    $isLong = preg_match('/(text|json|blob)/i', $meta['type']);
                @endphp

                @if($mode === 'insert' && ($isProtected || ($isSchool)))
                    @if($isSchool)
                        <div class="form-group row">
                            <label class="col-sm-3 col-form-label">school_id</label>
                            <div class="col-sm-9">
                                <input type="text" class="form-control" value="{{ $school->id }} ({{ $school->name }})" readonly>
                                <small class="text-muted">Locked to this school.</small>
                            </div>
                        </div>
                    @endif
                    @continue
                @endif

                <div class="form-group row">
                    <label class="col-sm-3 col-form-label">
                        {{ $col }}
                        @if($required) <span class="text-danger">*</span> @endif
                        <br><small class="text-muted">{{ $meta['type'] }}{{ $meta['null'] ? ' · nullable' : '' }}</small>
                    </label>
                    <div class="col-sm-9">
                        @if($isProtected || $isSchool)
                            <input type="text" class="form-control" value="{{ $current }}" readonly>
                            <small class="text-muted">Locked — cannot be changed.</small>
                        @elseif($isLong)
                            <textarea name="f[{{ $col }}]" rows="3" class="form-control">{{ $current }}</textarea>
                        @else
                            <input type="text" name="f[{{ $col }}]" value="{{ $current }}" class="form-control"
                                   @if($required) required @endif>
                        @endif
                    </div>
                </div>
            @endforeach
        </div>
        <div class="card-footer text-right">
            <button type="submit" class="btn btn-{{ $mode === 'insert' ? 'primary' : 'warning' }}">
                <i class="fas fa-eye"></i> Preview changes
            </button>
        </div>
    </div>
</form>
@stop
