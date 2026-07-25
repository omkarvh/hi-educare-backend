@extends('adminlte::page')

@section('title', 'Follow-ups')

@php
    $typeMeta = [
        'note' => ['fa-sticky-note', '#64748b'], 'call' => ['fa-phone', '#0ea5e9'],
        'whatsapp' => ['fa-whatsapp', '#22c55e'], 'sms' => ['fa-sms', '#6366f1'],
        'email' => ['fa-envelope', '#f59e0b'], 'visit' => ['fa-map-marker-alt', '#ec4899'],
        'follow_up' => ['fa-bell', '#b45309'],
    ];
    $renderTask = function ($t) use ($typeMeta) {
        $m = $typeMeta[$t->type] ?? ['fa-bell', '#b45309'];
        $owner = optional(optional(optional($t->enquiry)->assignedStaff)->user)->name;
        ob_start(); ?>
        <div class="d-flex align-items-start py-2 px-1 border-bottom" style="gap:12px">
            <span style="display:inline-flex;align-items:center;justify-content:center;width:30px;height:30px;border-radius:50%;background:<?= $m[1] ?>18;color:<?= $m[1] ?>;flex:0 0 30px"><i class="fas <?= $m[0] ?>"></i></span>
            <div style="flex:1 1 auto;min-width:0">
                <a href="<?= route('school.leads.show', optional($t->enquiry)->id) ?>" style="font-weight:600;color:#0f172a;font-size:.88rem"><?= e(optional($t->enquiry)->student_name ?: 'Lead') ?></a>
                <?php if ($t->subject): ?><span class="text-muted" style="font-size:.8rem"> — <?= e($t->subject) ?></span><?php endif; ?>
                <?php if ($t->body): ?><div class="text-muted" style="font-size:.8rem;white-space:pre-line"><?= e(\Illuminate\Support\Str::limit($t->body, 140)) ?></div><?php endif; ?>
                <div class="d-flex flex-wrap align-items-center mt-1 text-muted" style="gap:12px;font-size:.74rem">
                    <span><i class="far fa-clock mr-1"></i>Due <?= $t->due_at->format('d M Y') ?> (<?= $t->due_at->diffForHumans() ?>)</span>
                    <span><i class="fas fa-user mr-1"></i><?= e($owner ?: 'Unassigned') ?></span>
                    <?php if (optional($t->enquiry)->pipelineStage): ?><span><i class="fas fa-flag mr-1"></i><?= e($t->enquiry->pipelineStage->name) ?></span><?php endif; ?>
                </div>
            </div>
            <div class="text-right" style="flex:0 0 auto">
                <?php if (auth()->user()->can('lead.enquiry.manage')): ?>
                <form action="<?= route('school.leads.activities.complete', [optional($t->enquiry)->id, $t->id]) ?>" method="POST">
                    <?= csrf_field() ?>
                    <button class="btn tpl-btn-ghost btn-sm" title="Mark done"><i class="fas fa-check mr-1"></i>Done</button>
                </form>
                <?php endif; ?>
            </div>
        </div>
        <?php return ob_get_clean();
    };
@endphp

@section('content')
    @include('school.lead.partials.header', ['activeTab' => 'tasks'])
    @include('school.partials._alerts')

    <div class="d-flex justify-content-between align-items-center mb-3 flex-wrap" style="gap:10px">
        <h5 class="mb-0" style="font-weight:700"><i class="fas fa-bell mr-2" style="color:#4f46e5"></i> Follow-up inbox</h5>
        @if($canFilterMine)
            <div class="btn-group btn-group-sm" role="group">
                <a href="{{ route('school.leads.tasks') }}" class="btn {{ $mine ? 'tpl-btn-ghost' : 'tpl-btn-primary' }}">All tasks</a>
                <a href="{{ route('school.leads.tasks', ['mine' => 1]) }}" class="btn {{ $mine ? 'tpl-btn-primary' : 'tpl-btn-ghost' }}">My tasks</a>
            </div>
        @endif
    </div>

    <div class="row">
        {{-- Overdue --}}
        <div class="col-lg-4 mb-3">
            <div class="card tpl-card h-100">
                <div class="card-header bg-white d-flex justify-content-between align-items-center" style="border-bottom:2px solid #fecaca">
                    <span style="font-weight:700;color:#b91c1c;font-size:.9rem"><i class="fas fa-exclamation-circle mr-1"></i> Overdue</span>
                    <span class="badge badge-danger">{{ $overdue->count() }}</span>
                </div>
                <div class="card-body p-2">
                    @forelse($overdue as $t){!! $renderTask($t) !!}@empty<p class="text-muted text-center py-4 mb-0" style="font-size:.83rem">Nothing overdue 🎉</p>@endforelse
                </div>
            </div>
        </div>
        {{-- Due today --}}
        <div class="col-lg-4 mb-3">
            <div class="card tpl-card h-100">
                <div class="card-header bg-white d-flex justify-content-between align-items-center" style="border-bottom:2px solid #fde68a">
                    <span style="font-weight:700;color:#b45309;font-size:.9rem"><i class="fas fa-calendar-day mr-1"></i> Due today</span>
                    <span class="badge badge-warning">{{ $dueToday->count() }}</span>
                </div>
                <div class="card-body p-2">
                    @forelse($dueToday as $t){!! $renderTask($t) !!}@empty<p class="text-muted text-center py-4 mb-0" style="font-size:.83rem">Nothing due today.</p>@endforelse
                </div>
            </div>
        </div>
        {{-- Upcoming --}}
        <div class="col-lg-4 mb-3">
            <div class="card tpl-card h-100">
                <div class="card-header bg-white d-flex justify-content-between align-items-center" style="border-bottom:2px solid #bfdbfe">
                    <span style="font-weight:700;color:#1d4ed8;font-size:.9rem"><i class="fas fa-calendar-alt mr-1"></i> Upcoming</span>
                    <span class="badge badge-primary">{{ $upcoming->count() }}</span>
                </div>
                <div class="card-body p-2">
                    @forelse($upcoming as $t){!! $renderTask($t) !!}@empty<p class="text-muted text-center py-4 mb-0" style="font-size:.83rem">No upcoming tasks.</p>@endforelse
                </div>
            </div>
        </div>
    </div>

    <p class="text-muted" style="font-size:.78rem"><i class="fas fa-info-circle mr-1"></i> Tasks are follow-ups with a due date logged from a lead's timeline. Add one from any lead's <strong>Timeline</strong> tab (type “Follow-up task”).</p>
@stop
