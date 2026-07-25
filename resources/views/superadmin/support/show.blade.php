@extends('adminlte::page')
@section('title', 'Ticket ' . $ticket->reference)

@php
    $statusTone = ['open' => 'is-amber', 'in_progress' => 'is-blue', 'resolved' => 'is-green', 'closed' => 'is-gray'];
    $prioTone   = ['low' => 'is-gray', 'normal' => 'is-blue', 'high' => 'is-amber', 'urgent' => 'is-red'];
@endphp

@section('content_header')
<div class="tpl-page-head">
    <div>
        <h3 class="mb-0">{{ $ticket->subject }}</h3>
        <small class="text-muted">{{ $ticket->reference }} · {{ $ticket->school->name ?? '—' }} · opened {{ $ticket->created_at->format('d M Y') }}</small>
    </div>
    <div class="tpl-head-actions">
        <a href="{{ route('superadmin.support.index') }}" class="btn tpl-btn-ghost"><i class="fas fa-arrow-left mr-1"></i> All tickets</a>
    </div>
</div>
@stop

@section('content')
@if(session('success'))
    <div class="alert alert-success">{{ session('success') }}</div>
@endif
@if($errors->any())
    <div class="alert alert-danger">{{ $errors->first() }}</div>
@endif

<div class="row">
    <div class="col-lg-8 mb-3">
        <div class="tpl-card no-hover">
            <div class="tpl-card-head d-flex align-items-center" style="gap:8px;flex-wrap:wrap;">
                <span class="tpl-chip {{ $statusTone[$ticket->status] ?? 'is-gray' }}">{{ ucfirst(str_replace('_',' ',$ticket->status)) }}</span>
                <span class="tpl-chip {{ $prioTone[$ticket->priority] ?? 'is-gray' }}">{{ ucfirst($ticket->priority) }} priority</span>
                <span class="tpl-chip is-gray">{{ $ticket->categoryLabel() }}</span>
            </div>
            <div class="tpl-card-body">
                @include('support._thread', ['viewer' => 'superadmin', 'downloadRoute' => 'superadmin.support.attachment'])
            </div>
        </div>

        {{-- Reply --}}
        <div class="tpl-card no-hover tpl-form mt-3">
            <div class="tpl-card-head">
                <h5 class="tpl-card-title"><i class="fas fa-reply"></i> Reply to {{ $ticket->school->name ?? 'school' }}</h5>
            </div>
            <form action="{{ route('superadmin.support.reply', $ticket) }}" method="POST" enctype="multipart/form-data">
                @csrf
                <div class="tpl-card-body">
                    <div class="form-group">
                        <textarea name="body" class="form-control" rows="5" maxlength="5000" placeholder="Write your response…" required>{{ old('body') }}</textarea>
                    </div>
                    <div class="form-row align-items-end">
                        <div class="form-group col-md-7 mb-2">
                            <label class="text-muted small"><i class="fas fa-paperclip mr-1"></i> Attach a file (optional)</label>
                            <input type="file" name="attachment" class="form-control-file">
                        </div>
                        <div class="form-group col-md-5 mb-2">
                            <label class="text-muted small">Set status on send</label>
                            <select name="status" class="form-control">
                                <option value="">— Keep current —</option>
                                @foreach($statuses as $s)
                                    <option value="{{ $s }}">{{ ucfirst(str_replace('_',' ',$s)) }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                </div>
                <div class="tpl-card-foot">
                    <button type="submit" class="btn tpl-btn-primary"><i class="fas fa-paper-plane mr-1"></i> Send Reply</button>
                </div>
            </form>
        </div>
    </div>

    <div class="col-lg-4 mb-3">
        <div class="tpl-card no-hover sticky-top" style="top:20px;">
            <div class="tpl-card-head">
                <h5 class="tpl-card-title"><i class="fas fa-sliders-h"></i> Manage</h5>
            </div>
            <div class="tpl-card-body">
                <dl class="mb-2" style="line-height:1.7;">
                    <dt class="text-muted small">School</dt><dd>{{ $ticket->school->name ?? '—' }}</dd>
                    <dt class="text-muted small">Raised by</dt><dd>{{ $ticket->user->name ?? '—' }} <span class="text-muted small">{{ $ticket->user->email ?? '' }}</span></dd>
                    <dt class="text-muted small">Reference</dt><dd>{{ $ticket->reference }}</dd>
                </dl>
                <hr>
                <form action="{{ route('superadmin.support.status', $ticket) }}" method="POST">
                    @csrf
                    <label class="text-muted small mb-1">Change status</label>
                    <div class="input-group">
                        <select name="status" class="form-control">
                            @foreach($statuses as $s)
                                <option value="{{ $s }}" {{ $ticket->status === $s ? 'selected' : '' }}>{{ ucfirst(str_replace('_',' ',$s)) }}</option>
                            @endforeach
                        </select>
                        <div class="input-group-append">
                            <button type="submit" class="btn tpl-btn-primary">Update</button>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
@stop
