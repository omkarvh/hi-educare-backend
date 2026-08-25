{{--
    Step 5 — Schedules.

    A schedule is one sitting: a window plus who it's for. Multiple schedules let
    the SAME paper run for 4A on Monday and 4B on Tuesday without duplicating it,
    which is also what keeps their results comparable. Eligibility reads these,
    not the paper's own class/section.
--}}
<p class="text-muted mb-3">
    Add a window for each group that should sit this paper. A student is eligible when a schedule
    targeting their @term('class')/@term('section') is active and open.
</p>

@forelse($exam->schedules as $schedule)
    @php
        $selected = $schedule->targets->map(fn ($t) => $t->section_id ? $t->school_class_id . ':' . $t->section_id : (string) $t->school_class_id)->all();
        $state = $schedule->windowState();
        $chip  = ['upcoming' => 'is-amber', 'active' => 'is-blue', 'completed' => 'is-green'][$state] ?? 'is-muted';
    @endphp
    <div class="tpl-card no-hover tpl-form mb-3">
        <form action="{{ route('school.online-exam.builder.schedules.update', [$exam, $schedule]) }}" method="POST">
            @csrf @method('PUT')
            <div class="tpl-card-head d-flex justify-content-between align-items-center">
                <h5 class="tpl-card-title mb-0">
                    <i class="fas fa-calendar-alt"></i> {{ $schedule->title ?: 'Schedule' }}
                    <span class="tpl-chip {{ $chip }} ml-1">{{ ucfirst($state) }}</span>
                    @unless($schedule->is_active)<span class="tpl-chip is-muted ml-1">inactive</span>@endunless
                </h5>
                <button type="submit" form="oe-del-sch-{{ $schedule->id }}" class="tpl-icon-btn is-danger" title="Delete schedule">
                    <i class="fas fa-trash"></i>
                </button>
            </div>
            <div class="tpl-card-body">
                <div class="row">
                    <div class="col-md-4 form-group">
                        <label>Label</label>
                        <input type="text" name="title" class="form-control" value="{{ $schedule->title }}" placeholder="e.g. Class 4A sitting">
                    </div>
                    <div class="col-md-4 form-group">
                        <label>Opens <span class="text-danger">*</span></label>
                        <input type="datetime-local" name="starts_at" class="form-control"
                               value="{{ optional($schedule->starts_at)->format('Y-m-d\TH:i') }}" required>
                    </div>
                    <div class="col-md-4 form-group">
                        <label>Closes <span class="text-danger">*</span></label>
                        <input type="datetime-local" name="ends_at" class="form-control"
                               value="{{ optional($schedule->ends_at)->format('Y-m-d\TH:i') }}" required>
                    </div>
                </div>
                <div class="row">
                    <div class="col-md-3 form-group">
                        <label>Duration override (min)</label>
                        <input type="number" min="1" name="duration_minutes" class="form-control"
                               value="{{ $schedule->duration_minutes }}" placeholder="paper default">
                    </div>
                    <div class="col-md-3 form-group">
                        <label>Max attempts</label>
                        <input type="number" min="1" name="max_attempts" class="form-control"
                               value="{{ $schedule->max_attempts }}" placeholder="from settings">
                    </div>
                    <div class="col-md-3 form-group">
                        <label>Access code</label>
                        <input type="text" name="access_code" class="form-control" value="{{ $schedule->access_code }}" placeholder="optional">
                    </div>
                    <div class="col-md-3 form-group d-flex align-items-end">
                        <div class="custom-control custom-switch mb-2">
                            <input type="checkbox" class="custom-control-input" id="oe-sch-active-{{ $schedule->id }}" name="is_active"
                                   value="1" @checked($schedule->is_active)>
                            <label class="custom-control-label" for="oe-sch-active-{{ $schedule->id }}">Active</label>
                        </div>
                    </div>
                </div>
                <label>Who sits it <span class="text-danger">*</span></label>
                @include('school.exams.online_exam.builder._target_picker', ['selected' => $selected])
            </div>
            <div class="tpl-card-foot">
                <button type="submit" class="btn tpl-btn-primary btn-sm"><i class="fas fa-save mr-1"></i> Save schedule</button>
            </div>
        </form>
        <form id="oe-del-sch-{{ $schedule->id }}" action="{{ route('school.online-exam.builder.schedules.destroy', [$exam, $schedule]) }}"
              method="POST" class="d-none" onsubmit="return confirm('Delete this schedule?')">
            @csrf @method('DELETE')
        </form>
    </div>
@empty
    <div class="alert alert-warning">No schedules yet — add one below. A paper can't be published without an active schedule.</div>
@endforelse

{{-- Add a schedule --}}
<div class="tpl-card no-hover tpl-form" style="border-style:dashed;">
    <div class="tpl-card-head">
        <h5 class="tpl-card-title"><i class="fas fa-plus"></i> Add a schedule</h5>
    </div>
    <form action="{{ route('school.online-exam.builder.schedules.store', $exam) }}" method="POST">
        @csrf
        <div class="tpl-card-body">
            <div class="row">
                <div class="col-md-4 form-group">
                    <label>Label</label>
                    <input type="text" name="title" class="form-control" placeholder="e.g. Class 4A sitting">
                </div>
                <div class="col-md-4 form-group">
                    <label>Opens <span class="text-danger">*</span></label>
                    <input type="datetime-local" name="starts_at" class="form-control" required>
                </div>
                <div class="col-md-4 form-group">
                    <label>Closes <span class="text-danger">*</span></label>
                    <input type="datetime-local" name="ends_at" class="form-control" required>
                </div>
            </div>
            <div class="row">
                <div class="col-md-4 form-group">
                    <label>Access code</label>
                    <input type="text" name="access_code" class="form-control" placeholder="optional">
                </div>
            </div>
            <label>Who sits it <span class="text-danger">*</span></label>
            @include('school.exams.online_exam.builder._target_picker', ['selected' => []])
        </div>
        <div class="tpl-card-foot">
            <button type="submit" class="btn tpl-btn-primary"><i class="fas fa-plus mr-1"></i> Add schedule</button>
        </div>
    </form>
</div>

@push('css')
<style>
    .oe-targets { display:grid; grid-template-columns:repeat(auto-fill,minmax(200px,1fr)); gap:12px; margin:6px 0 4px; }
    .oe-target-class { border:1px solid #eef2f7; border-radius:10px; padding:10px 12px; background:#f8fafc; }
    .oe-target-line { display:block; margin:0 0 4px; font-size:.86rem; cursor:pointer; }
    .oe-target-line input { margin-right:6px; }
    .oe-target-sec { padding-left:16px; color:#475569; }
    .oe-target-all { border-bottom:1px solid #eef2f7; padding-bottom:5px; margin-bottom:6px; }
</style>
@endpush
