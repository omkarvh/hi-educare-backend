@extends('adminlte::page')

@php
    $cfg = [
        'update' => ['color' => 'warning', 'icon' => 'edit',  'verb' => 'Update'],
        'insert' => ['color' => 'primary', 'icon' => 'plus',  'verb' => 'Insert'],
        'delete' => ['color' => 'danger',  'icon' => 'trash', 'verb' => 'Delete'],
    ][$mode];
    $hasErrors = !empty($errors_list);
    $noChanges = $mode === 'update' && empty($changed) && !$hasErrors;
    $blocked = $hasErrors || $noChanges;
    $commitRoute = $mode === 'insert'
        ? route('superadmin.schools.explorer.create.store', [$school->id, $table])
        : ($mode === 'delete'
            ? route('superadmin.schools.explorer.delete', [$school->id, $table, $id])
            : route('superadmin.schools.explorer.edit.update', [$school->id, $table, $id]));
    $backRoute = $mode === 'insert'
        ? route('superadmin.schools.explorer.create', [$school->id, $table])
        : ($mode === 'delete'
            ? route('superadmin.schools.explorer.record', [$school->id, $table, $id])
            : route('superadmin.schools.explorer.edit', [$school->id, $table, $id]));
@endphp

@section('title', $cfg['verb'] . ' confirm - ' . $table)

@section('content_header')
<h1><i class="fas fa-{{ $cfg['icon'] }} text-{{ $cfg['color'] }}"></i> Confirm {{ $cfg['verb'] }}: <span class="text-muted">{{ $table }}@if($id) #{{ $id }} @endif</span></h1>
<small class="text-muted">School: {{ $school->name }} (ID: {{ $school->id }})</small>
@stop

@section('content')
@include('superadmin.schools.explorer.edit._flash')

@if($hasErrors)
<div class="alert alert-danger">
    <h5><i class="fas fa-ban"></i> Cannot proceed — fix these first:</h5>
    <ul class="mb-0">@foreach($errors_list as $e)<li>{{ $e }}</li>@endforeach</ul>
</div>
@elseif($noChanges)
<div class="alert alert-info"><i class="fas fa-info-circle"></i> No changes detected — nothing to update.</div>
@endif

<div class="card card-{{ $cfg['color'] }} card-outline">
    <div class="card-header"><h3 class="card-title">
        @if($mode === 'update') Fields that will change
        @elseif($mode === 'insert') New row values
        @else Row that will be permanently deleted @endif
    </h3></div>
    <div class="card-body table-responsive p-0">
        <table class="table table-sm mb-0">
            @if($mode === 'update')
                <thead><tr><th>Column</th><th>From</th><th>To</th></tr></thead>
                <tbody>
                    @forelse($changed as $col => $ch)
                        <tr>
                            <th>{{ $col }}</th>
                            <td class="text-muted"><del>{{ $ch['from'] ?? 'NULL' }}</del></td>
                            <td class="text-success font-weight-bold">{{ $ch['to'] ?? 'NULL' }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="3" class="text-muted text-center py-3">No changes.</td></tr>
                    @endforelse
                </tbody>
            @elseif($mode === 'insert')
                <thead><tr><th>Column</th><th>Value</th></tr></thead>
                <tbody>
                    @foreach($after as $col => $val)
                        <tr><th>{{ $col }}</th><td>{{ $val ?? 'NULL' }}</td></tr>
                    @endforeach
                </tbody>
            @else
                <thead><tr><th>Column</th><th>Value</th></tr></thead>
                <tbody>
                    @foreach($before as $col => $val)
                        <tr><th>{{ $col }}</th><td>{{ $val ?? 'NULL' }}</td></tr>
                    @endforeach
                </tbody>
            @endif
        </table>
    </div>
</div>

<form method="POST" action="{{ $commitRoute }}">
    @csrf
    {{-- Carry the proposed values through so the server re-validates authoritatively. --}}
    @foreach($input as $col => $val)
        <input type="hidden" name="f[{{ $col }}]" value="{{ $val }}">
    @endforeach

    <div class="card card-{{ $cfg['color'] }}">
        <div class="card-body">
            <div class="form-group">
                <label>Reason for this change <span class="text-danger">*</span></label>
                <textarea name="reason" rows="2" class="form-control" required minlength="3"
                          placeholder="Why are you making this change? (recorded in the audit log)">{{ old('reason') }}</textarea>
            </div>
            <div class="form-group">
                <label>Type <code>{{ $table }}</code> to confirm <span class="text-danger">*</span></label>
                <input type="text" name="confirm_table" class="form-control" autocomplete="off" placeholder="{{ $table }}" required>
            </div>
            @if($needsPassword)
                <div class="form-group">
                    <label><i class="fas fa-lock text-danger"></i> Your password (required to delete) <span class="text-danger">*</span></label>
                    <input type="password" name="password" class="form-control" autocomplete="off" required>
                </div>
            @endif
        </div>
        <div class="card-footer d-flex justify-content-between">
            <a href="{{ $backRoute }}" class="btn btn-secondary"><i class="fas fa-arrow-left"></i> Back</a>
            <button type="submit" class="btn btn-{{ $cfg['color'] }}" @if($blocked) disabled @endif
                    onclick="return confirm('{{ $cfg['verb'] }} {{ $table }}@if($id) #{{ $id }}@endif — proceed?');">
                <i class="fas fa-{{ $cfg['icon'] }}"></i> Confirm {{ $cfg['verb'] }}
            </button>
        </div>
    </div>
</form>
@stop
