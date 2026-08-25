@extends('adminlte::page')

@section('title', 'Chat Moderation')

@section('content_header')
    <div class="d-flex justify-content-between align-items-center flex-wrap">
        <h1 class="m-0" style="font-size:1.4rem;">Chat Moderation</h1>
        <a href="{{ route('school.chat.reports') }}" class="btn btn-outline-danger btn-sm">
            <i class="fas fa-flag mr-1"></i> Reports
            @if(($stats['open_reports'] ?? 0) > 0)
                <span class="badge badge-danger ml-1">{{ $stats['open_reports'] }}</span>
            @endif
        </a>
    </div>
@stop

@section('content')
    @include('school.chat._flash')

    {{-- Stats --}}
    <div class="row">
        @foreach ([
            ['label' => 'Conversations', 'value' => $stats['threads'], 'icon' => 'fa-comments', 'color' => '#4f46e5'],
            ['label' => 'Messages today', 'value' => $stats['messages_today'], 'icon' => 'fa-paper-plane', 'color' => '#0891b2'],
            ['label' => 'Open reports', 'value' => $stats['open_reports'], 'icon' => 'fa-flag', 'color' => '#dc2626'],
            ['label' => 'Locked threads', 'value' => $stats['frozen'], 'icon' => 'fa-lock', 'color' => '#d97706'],
        ] as $card)
            <div class="col-6 col-md-3">
                <div class="card mb-3">
                    <div class="card-body d-flex align-items-center py-3">
                        <div class="mr-3 d-flex align-items-center justify-content-center"
                             style="width:42px;height:42px;border-radius:8px;background:{{ $card['color'] }}1a;color:{{ $card['color'] }};">
                            <i class="fas {{ $card['icon'] }}"></i>
                        </div>
                        <div>
                            <div style="font-size:1.25rem;font-weight:700;line-height:1;">{{ $card['value'] }}</div>
                            <small class="text-muted">{{ $card['label'] }}</small>
                        </div>
                    </div>
                </div>
            </div>
        @endforeach
    </div>

    {{-- Settings --}}
    <div class="card mb-3">
        <div class="card-header py-2"><strong><i class="fas fa-sliders-h mr-1"></i> Chat Settings</strong></div>
        <div class="card-body py-3">
            <form method="POST" action="{{ route('school.chat.settings') }}" class="d-flex flex-wrap align-items-center" style="gap:1.5rem;">
                @csrf
                <div class="custom-control custom-switch">
                    <input type="checkbox" class="custom-control-input" id="chat_enabled" name="chat_enabled" value="1" @checked($school->chat_enabled)>
                    <label class="custom-control-label" for="chat_enabled">Chat enabled</label>
                </div>
                <div class="custom-control custom-switch">
                    <input type="checkbox" class="custom-control-input" id="chat_ts" name="chat_teacher_student_enabled" value="1" @checked($school->chat_teacher_student_enabled)>
                    <label class="custom-control-label" for="chat_ts">Teacher ↔ Student</label>
                </div>
                <div class="custom-control custom-switch">
                    <input type="checkbox" class="custom-control-input" id="chat_tp" name="chat_teacher_parent_enabled" value="1" @checked($school->chat_teacher_parent_enabled)>
                    <label class="custom-control-label" for="chat_tp">Teacher ↔ Parent</label>
                </div>
                <button type="submit" class="btn btn-primary btn-sm">Save</button>
                <small class="text-muted w-100 mt-1 mb-0">
                    Conversations are always between a teacher and a student (or their parent) of the teacher's own classes.
                    The school can read every transcript — the apps tell users chats are monitored.
                </small>
            </form>
        </div>
    </div>

    {{-- Threads --}}
    <div class="card">
        <div class="card-header py-2">
            <form method="GET" class="form-inline" style="gap:.5rem;">
                <input type="text" name="teacher" value="{{ request('teacher') }}" class="form-control form-control-sm" placeholder="Teacher name">
                <input type="text" name="student" value="{{ request('student') }}" class="form-control form-control-sm" placeholder="Student name">
                <select name="type" class="form-control form-control-sm">
                    <option value="">All types</option>
                    <option value="teacher_student" @selected(request('type') === 'teacher_student')>Teacher ↔ Student</option>
                    <option value="teacher_parent" @selected(request('type') === 'teacher_parent')>Teacher ↔ Parent</option>
                </select>
                <div class="custom-control custom-checkbox mr-2">
                    <input type="checkbox" class="custom-control-input" id="frozen" name="frozen" value="1" @checked(request('frozen') === '1')>
                    <label class="custom-control-label" for="frozen">Locked only</label>
                </div>
                <button class="btn btn-sm btn-outline-primary">Filter</button>
                <a href="{{ route('school.chat.index') }}" class="btn btn-sm btn-outline-secondary">Reset</a>
            </form>
        </div>
        <div class="card-body table-responsive p-0">
            <table class="table table-hover table-sm mb-0">
                <thead>
                    <tr>
                        <th>Teacher</th>
                        <th>With</th>
                        <th>Student</th>
                        <th>Type</th>
                        <th>Last message</th>
                        <th>Last activity</th>
                        <th class="text-right">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($threads as $thread)
                        <tr>
                            <td>{{ $thread->teacher->name ?? '—' }}</td>
                            <td>{{ $thread->counterpart->name ?? '—' }}</td>
                            <td>{{ trim(($thread->student->first_name ?? '') . ' ' . ($thread->student->last_name ?? '')) }}</td>
                            <td>
                                @if ($thread->type === 'teacher_parent')
                                    <span class="badge badge-warning">Parent</span>
                                @else
                                    <span class="badge badge-info">Student</span>
                                @endif
                                @if ($thread->is_frozen)
                                    <span class="badge badge-secondary"><i class="fas fa-lock"></i></span>
                                @endif
                            </td>
                            <td style="max-width:260px;" class="text-truncate">
                                {{ $thread->lastMessage?->trashed() ? 'Message removed' : \Illuminate\Support\Str::limit($thread->lastMessage?->body ?? ($thread->lastMessage?->attachment_name ? '📎 '.$thread->lastMessage->attachment_name : '—'), 60) }}
                            </td>
                            <td><small>{{ $thread->last_message_at?->diffForHumans() ?? '—' }}</small></td>
                            <td class="text-right" style="white-space:nowrap;">
                                <a href="{{ route('school.chat.show', $thread) }}" class="btn btn-xs btn-outline-primary">
                                    <i class="fas fa-eye"></i> Transcript
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="text-center text-muted py-4">No conversations yet.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($threads->hasPages())
            <div class="card-footer py-2">{{ $threads->links() }}</div>
        @endif
    </div>
@stop
