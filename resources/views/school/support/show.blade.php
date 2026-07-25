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
        <small class="text-muted">{{ $ticket->reference }} · opened {{ $ticket->created_at->format('d M Y') }}</small>
    </div>
    <div class="tpl-head-actions">
        <a href="{{ route('school.support.index') }}" class="btn tpl-btn-ghost"><i class="fas fa-arrow-left mr-1"></i> All tickets</a>
    </div>
</div>
@stop

@section('content')
@include('school.partials._alerts')

<div class="row">
    <div class="col-lg-8 mb-3">
        <div class="tpl-card no-hover">
            <div class="tpl-card-head d-flex align-items-center" style="gap:8px;flex-wrap:wrap;">
                <span class="tpl-chip {{ $statusTone[$ticket->status] ?? 'is-gray' }}">{{ ucfirst(str_replace('_',' ',$ticket->status)) }}</span>
                <span class="tpl-chip {{ $prioTone[$ticket->priority] ?? 'is-gray' }}">{{ ucfirst($ticket->priority) }} priority</span>
                <span class="tpl-chip is-gray">{{ $ticket->categoryLabel() }}</span>
            </div>
            <div class="tpl-card-body">
                @include('support._thread', ['viewer' => 'school', 'downloadRoute' => 'school.support.attachment'])
            </div>
        </div>

        {{-- Reply / reopen --}}
        <div class="tpl-card no-hover tpl-form mt-3">
            <div class="tpl-card-head">
                <h5 class="tpl-card-title"><i class="fas fa-reply"></i> {{ in_array($ticket->status, ['resolved','closed']) ? 'Reopen with a reply' : 'Add a reply' }}</h5>
            </div>
            <form action="{{ route('school.support.reply', $ticket) }}" method="POST" enctype="multipart/form-data">
                @csrf
                <div class="tpl-card-body">
                    <div class="form-group">
                        <textarea name="body" class="form-control" rows="4" maxlength="5000" placeholder="Type your reply…" required>{{ old('body') }}</textarea>
                    </div>
                    <div class="form-group mb-0">
                        <label class="text-muted small"><i class="fas fa-paperclip mr-1"></i> Attach a file (optional)</label>
                        <input type="file" name="attachment" class="form-control-file">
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
                <h5 class="tpl-card-title"><i class="fas fa-info-circle"></i> Ticket info</h5>
            </div>
            <div class="tpl-card-body">
                <dl class="mb-0" style="line-height:1.8;">
                    <dt class="text-muted small">Reference</dt><dd>{{ $ticket->reference }}</dd>
                    <dt class="text-muted small">Status</dt><dd><span class="tpl-chip {{ $statusTone[$ticket->status] ?? 'is-gray' }}">{{ ucfirst(str_replace('_',' ',$ticket->status)) }}</span></dd>
                    <dt class="text-muted small">Last update</dt><dd>{{ optional($ticket->last_reply_at)->format('d M Y, h:i A') ?? '—' }}</dd>
                </dl>
                @if(!in_array($ticket->status, ['closed']))
                    <hr>
                    <form action="{{ route('school.support.close', $ticket) }}" method="POST"
                          onsubmit="return confirm('Close this ticket? You can reopen it by replying.');">
                        @csrf
                        <button type="submit" class="btn btn-block tpl-btn-ghost"><i class="fas fa-check-circle mr-1"></i> Mark as closed</button>
                    </form>
                @endif
            </div>
        </div>
    </div>
</div>
@stop
