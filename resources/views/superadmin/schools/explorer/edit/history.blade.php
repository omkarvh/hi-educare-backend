@extends('adminlte::page')

@section('title', 'Edit history - ' . $school->name)

@section('content_header')
<div class="d-flex justify-content-between align-items-center">
    <h1><i class="fas fa-history text-info"></i> Edit History: {{ $school->name }}</h1>
    <a href="{{ route('superadmin.schools.explorer.index', $school->id) }}" class="btn btn-secondary"><i class="fas fa-arrow-left"></i> Explorer</a>
</div>
<small class="text-muted">Every manual change made through the Data Explorer for this school.</small>
@stop

@section('content')
@php $badge = ['update' => 'warning', 'insert' => 'primary', 'delete' => 'danger']; @endphp
<div class="card card-info card-outline">
    <div class="card-body table-responsive p-0">
        <table class="table table-hover table-sm">
            <thead>
                <tr>
                    <th>#</th><th>When</th><th>Op</th><th>Table</th><th>PK</th>
                    <th>Changed</th><th>Reason</th><th>By</th><th></th>
                </tr>
            </thead>
            <tbody>
                @forelse($edits as $edit)
                    <tr>
                        <td>{{ $edit->id }}</td>
                        <td><small>{{ $edit->created_at?->format('d M Y H:i') }}</small></td>
                        <td><span class="badge badge-{{ $badge[$edit->operation] ?? 'secondary' }}">{{ $edit->operation }}</span></td>
                        <td><strong>{{ $edit->target_table }}</strong></td>
                        <td>#{{ $edit->target_pk }}</td>
                        <td><small>{{ implode(', ', array_slice($edit->changed_columns ?? [], 0, 6)) }}{{ count($edit->changed_columns ?? []) > 6 ? '…' : '' }}</small></td>
                        <td><small>{{ \Illuminate\Support\Str::limit($edit->reason, 60) }}</small></td>
                        <td><small>{{ $edit->performer->name ?? ('#' . $edit->performed_by) }}</small></td>
                        <td>
                            <button class="btn btn-xs btn-outline-info" type="button" data-toggle="collapse" data-target="#diff{{ $edit->id }}">
                                <i class="fas fa-code"></i>
                            </button>
                        </td>
                    </tr>
                    <tr class="collapse" id="diff{{ $edit->id }}">
                        <td colspan="9" class="bg-light">
                            <div class="row">
                                <div class="col-md-6">
                                    <strong class="text-muted">Before</strong>
                                    <pre class="m-0 p-2" style="max-height:240px;overflow:auto;font-size:11px;">{{ $edit->before ? json_encode($edit->before, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) : '—' }}</pre>
                                </div>
                                <div class="col-md-6">
                                    <strong class="text-muted">After</strong>
                                    <pre class="m-0 p-2" style="max-height:240px;overflow:auto;font-size:11px;">{{ $edit->after ? json_encode($edit->after, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) : '—' }}</pre>
                                </div>
                            </div>
                            <small class="text-muted">IP {{ $edit->ip }} · {{ \Illuminate\Support\Str::limit($edit->user_agent, 80) }}</small>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="9" class="text-center py-4 text-muted">No edits recorded yet.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="card-footer">{{ $edits->links('pagination::bootstrap-4') }}</div>
</div>
@stop
