@extends('adminlte::page')

@section('title', 'Chat Transcript')

@section('content_header')
    <div class="d-flex justify-content-between align-items-center flex-wrap">
        <h1 class="m-0" style="font-size:1.4rem;">
            <a href="{{ route('school.chat.index') }}" class="text-muted mr-1"><i class="fas fa-arrow-left"></i></a>
            Transcript
        </h1>
        <div>
            @if ($thread->is_frozen)
                <form method="POST" action="{{ route('school.chat.unfreeze', $thread) }}" class="d-inline">
                    @csrf
                    <button class="btn btn-sm btn-outline-success"><i class="fas fa-lock-open mr-1"></i> Unlock conversation</button>
                </form>
            @else
                <form method="POST" action="{{ route('school.chat.freeze', $thread) }}" class="d-inline"
                      onsubmit="return confirm('Lock this conversation? Participants can still read it but no longer send messages.');">
                    @csrf
                    <button class="btn btn-sm btn-outline-warning"><i class="fas fa-lock mr-1"></i> Lock conversation</button>
                </form>
            @endif
        </div>
    </div>
@stop

@section('content')
    @include('school.chat._flash')

    <div class="card mb-3">
        <div class="card-body py-2 d-flex flex-wrap" style="gap:2rem;">
            <div><small class="text-muted d-block">Teacher</small><strong>{{ $thread->teacher->name ?? '—' }}</strong></div>
            <div>
                <small class="text-muted d-block">{{ $thread->type === 'teacher_parent' ? 'Parent' : 'Student' }}</small>
                <strong>{{ $thread->counterpart->name ?? '—' }}</strong>
            </div>
            <div>
                <small class="text-muted d-block">About student</small>
                <strong>{{ trim(($thread->student->first_name ?? '') . ' ' . ($thread->student->last_name ?? '')) }}</strong>
            </div>
            <div>
                <small class="text-muted d-block">Section (at creation)</small>
                <strong>{{ $thread->section ? trim(($thread->section->schoolClass->name ?? '') . ' - ' . $thread->section->name, ' -') : '—' }}</strong>
            </div>
            <div><small class="text-muted d-block">Started</small><strong>{{ $thread->created_at->format('d M Y') }}</strong></div>
        </div>
    </div>

    <div class="card">
        <div class="card-body" style="background:#f8fafc;">
            @forelse ($messages as $message)
                @php $fromTeacher = $message->sender_id === $thread->teacher_id; @endphp
                <div class="d-flex mb-2 {{ $fromTeacher ? 'justify-content-end' : '' }}">
                    <div style="max-width:70%;border-radius:10px;padding:8px 12px;
                                background:{{ $fromTeacher ? '#e0e7ff' : '#ffffff' }};
                                border:1px solid {{ in_array($message->id, $reportedIds) ? '#dc2626' : '#e2e8f0' }};">
                        <div class="d-flex align-items-baseline mb-1" style="gap:.5rem;">
                            <strong style="font-size:.8rem;">{{ $message->sender->name ?? '—' }}</strong>
                            <small class="text-muted">{{ $message->created_at->format('d M, h:i A') }}</small>
                            @if (in_array($message->id, $reportedIds))
                                <span class="badge badge-danger">Reported</span>
                            @endif
                        </div>
                        @if ($message->trashed())
                            <em class="text-muted" style="font-size:.85rem;">Message removed by sender (kept for audit)</em>
                            @if ($message->body)
                                <div class="text-muted mt-1" style="font-size:.85rem;border-left:3px solid #cbd5e1;padding-left:8px;">{{ $message->body }}</div>
                            @endif
                        @else
                            @if ($message->attachment_path)
                                <div class="mb-1">
                                    <a href="{{ \App\Support\Media::url($message->attachment_path) }}" target="_blank" rel="noopener">
                                        <i class="fas {{ $message->attachment_type === 'image' ? 'fa-image' : 'fa-file-pdf' }} mr-1"></i>{{ $message->attachment_name ?? 'Attachment' }}
                                    </a>
                                </div>
                            @endif
                            @if ($message->body)
                                <div style="font-size:.9rem;white-space:pre-wrap;">{{ $message->body }}</div>
                            @endif
                        @endif
                    </div>
                </div>
            @empty
                <p class="text-center text-muted py-4 mb-0">No messages in this conversation.</p>
            @endforelse
        </div>
        @if ($messages->hasPages())
            <div class="card-footer py-2">{{ $messages->links() }}</div>
        @endif
    </div>
@stop
