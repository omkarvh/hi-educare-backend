@extends('adminlte::page')

@section('title', 'Manage Periods')

@section('content')
@include('school.academics.partials.header', ['activeTab' => 'time-slots'])
@include('school.partials._alerts')

<style>
    .ps-intro { background: var(--tpl-primary-soft); border: 1px solid var(--tpl-border); border-radius: var(--tpl-radius); padding: 14px 18px; margin-bottom: 20px; display: flex; align-items: flex-start; gap: 12px; }
    .ps-intro i { color: var(--tpl-primary); font-size: 1.1rem; margin-top: 2px; }
    .ps-intro p { margin: 0; color: var(--tpl-text-2); font-size: 0.9rem; }

    .ps-set { margin-bottom: 22px; }
    .ps-set-head { display: flex; flex-wrap: wrap; align-items: center; gap: 10px; }
    .ps-set-title { font-weight: 700; font-size: 1.1rem; color: var(--tpl-text); margin: 0; }
    .ps-set-desc { color: var(--tpl-text-3); font-size: 0.82rem; }
    .ps-set-actions { margin-left: auto; display: flex; flex-wrap: wrap; gap: 6px; }

    .ps-classes { margin: 10px 0 4px; display: flex; flex-wrap: wrap; gap: 6px; align-items: center; }
    .ps-classes .tpl-chip { cursor: default; }

    .ps-periods { list-style: none; margin: 8px 0 0; padding: 0; }
    .ps-period { display: flex; align-items: center; gap: 12px; padding: 10px 12px; border: 1px solid var(--tpl-border); border-radius: var(--tpl-radius-sm); margin-bottom: 8px; background: var(--tpl-bg); }
    .ps-period.ps-break { background: var(--tpl-bg-soft); }
    .ps-drag { color: var(--tpl-text-3); cursor: grab; }
    .ps-drag:active { cursor: grabbing; }
    .ps-period-name { font-weight: 600; color: var(--tpl-text); min-width: 120px; }
    .ps-period-time { color: var(--tpl-text-2); font-variant-numeric: tabular-nums; font-size: 0.88rem; }
    .ps-period-actions { margin-left: auto; display: flex; gap: 6px; }
    .ps-empty-periods { color: var(--tpl-text-3); font-size: 0.86rem; padding: 8px 2px; }

    .ps-addrow { margin-top: 10px; padding-top: 12px; border-top: 1px dashed var(--tpl-border); }
    .ps-addrow .form-control, .ps-addrow .custom-select { height: calc(1.8rem + 8px); font-size: 0.85rem; }
    .ps-sortable-ghost { opacity: 0.5; }
</style>

<div class="d-flex flex-wrap align-items-center mb-2" style="gap: 10px;">
    <div class="mr-auto"></div>
    <button type="button" class="btn tpl-btn-primary" data-toggle="modal" data-target="#wizard-modal">
        <i class="fas fa-magic mr-1"></i> Quick Setup
    </button>
    <button type="button" class="btn tpl-btn-ghost" data-toggle="modal" data-target="#create-set-modal">
        <i class="fas fa-plus mr-1"></i> New (empty) Set
    </button>
</div>

<div class="ps-intro">
    <i class="fas fa-lightbulb"></i>
    <p><strong>Period sets are shifts.</strong> Create a set (e.g. <em>Morning Shift</em>, <em>Evening Shift</em>, or <em>Primary Wing</em>), give it its own periods, then assign the {{ terms('class', lower: true) }} that follow it. A {{ term('class', lower: true) }} with no set assigned uses the <strong>Default</strong> set. Drag the handle to reorder periods.</p>
</div>

@forelse($sets as $set)
    @php $count = $assignedCounts[$set->id] ?? 0; @endphp
    <div class="tpl-card no-hover ps-set">
        <div class="tpl-card-body">
            <div class="ps-set-head">
                <div>
                    <h5 class="ps-set-title">
                        <i class="fas fa-clock text-muted mr-1"></i>{{ $set->name }}
                        @if($set->is_default)<span class="tpl-chip is-green ml-1">Default</span>@endif
                    </h5>
                    @if($set->description)<div class="ps-set-desc">{{ $set->description }}</div>@endif
                </div>
                <div class="ps-set-actions">
                    <button type="button" class="btn btn-sm tpl-btn-ghost js-assign-classes"
                        data-set-id="{{ $set->id }}" data-set-name="{{ $set->name }}"
                        data-action="{{ route('school.period-sets.assign-classes', $set) }}">
                        <i class="fas fa-users mr-1"></i> Assign {{ terms('class') }}
                        @if($set->is_default)<span class="text-muted">({{ $count + $unassignedCount }})</span>@else<span class="text-muted">({{ $count }})</span>@endif
                    </button>
                    <button type="button" class="btn btn-sm tpl-btn-ghost js-edit-set"
                        data-action="{{ route('school.period-sets.update', $set) }}"
                        data-name="{{ $set->name }}" data-description="{{ $set->description }}"
                        data-default="{{ $set->is_default ? 1 : 0 }}">
                        <i class="fas fa-pen"></i>
                    </button>
                    <form action="{{ route('school.period-sets.duplicate', $set) }}" method="POST" class="d-inline">
                        @csrf
                        <button type="submit" class="btn btn-sm tpl-btn-ghost" title="Duplicate this set and its periods">
                            <i class="fas fa-copy"></i>
                        </button>
                    </form>
                    @unless($set->is_default)
                    <form action="{{ route('school.period-sets.destroy', $set) }}" method="POST" class="d-inline"
                        onsubmit="return confirm('Delete period set \'{{ $set->name }}\'? Classes on it will fall back to the Default set.');">
                        @csrf @method('DELETE')
                        <button type="submit" class="btn btn-sm tpl-btn-ghost text-danger"><i class="fas fa-trash"></i></button>
                    </form>
                    @endunless
                </div>
            </div>

            @if($count || $set->is_default)
            <div class="ps-classes">
                <span class="text-muted small mr-1">Used by:</span>
                @foreach($classes->where('period_set_id', $set->id) as $c)
                    <span class="tpl-chip is-blue">{{ $c->name }}</span>
                @endforeach
                @if($set->is_default)
                    @foreach($classes->whereNull('period_set_id') as $c)
                        <span class="tpl-chip is-blue">{{ $c->name }}</span>
                    @endforeach
                    @if($count === 0 && $unassignedCount === 0)<span class="text-muted small">no {{ terms('class', lower: true) }} yet</span>@endif
                @elseif($count === 0)
                    <span class="text-muted small">no {{ terms('class', lower: true) }} assigned</span>
                @endif
            </div>
            @endif

            <ul class="ps-periods js-sortable" data-reorder-url="{{ route('school.period-sets.reorder', $set) }}">
                @forelse($set->timeSlots as $slot)
                    <li class="ps-period {{ $slot->type === 'break' ? 'ps-break' : '' }}" data-id="{{ $slot->id }}">
                        <span class="ps-drag js-drag"><i class="fas fa-grip-vertical"></i></span>
                        <span class="ps-period-name">{{ $slot->name }}</span>
                        <span class="tpl-chip {{ $slot->type === 'break' ? 'is-amber' : 'is-blue' }}">{{ $slot->type === 'break' ? 'Break' : 'Teaching' }}</span>
                        <span class="ps-period-time">{{ \Carbon\Carbon::parse($slot->start_time)->format('h:i A') }} – {{ \Carbon\Carbon::parse($slot->end_time)->format('h:i A') }}</span>
                        <span class="ps-period-actions">
                            <button type="button" class="btn btn-xs tpl-btn-ghost js-edit-period"
                                data-action="{{ route('school.time-slots.update', $slot->id) }}"
                                data-name="{{ $slot->name }}" data-type="{{ $slot->type }}"
                                data-start="{{ \Carbon\Carbon::parse($slot->start_time)->format('H:i') }}"
                                data-end="{{ \Carbon\Carbon::parse($slot->end_time)->format('H:i') }}">
                                <i class="fas fa-pen"></i>
                            </button>
                            <form action="{{ route('school.time-slots.destroy', $slot->id) }}" method="POST" class="d-inline"
                                onsubmit="return confirm('Delete period \'{{ $slot->name }}\'?');">
                                @csrf @method('DELETE')
                                <button type="submit" class="btn btn-xs tpl-btn-ghost text-danger"><i class="fas fa-trash"></i></button>
                            </form>
                        </span>
                    </li>
                @empty
                    <li class="ps-empty-periods">No periods yet — add the first one below.</li>
                @endforelse
            </ul>

            <div class="ps-addrow">
                <form action="{{ route('school.time-slots.store') }}" method="POST">
                    @csrf
                    <input type="hidden" name="period_set_id" value="{{ $set->id }}">
                    <div class="form-row align-items-end">
                        <div class="col-md-3 mb-2">
                            <label class="small mb-1">Period name</label>
                            <input type="text" name="name" class="form-control" placeholder="e.g. Period 1" required>
                        </div>
                        <div class="col-md-2 mb-2">
                            <label class="small mb-1">Type</label>
                            <select name="type" class="custom-select">
                                <option value="teaching">Teaching</option>
                                <option value="break">Break</option>
                            </select>
                        </div>
                        <div class="col-md-2 mb-2">
                            <label class="small mb-1">Start</label>
                            <input type="time" name="start_time" class="form-control" required>
                        </div>
                        <div class="col-md-2 mb-2">
                            <label class="small mb-1">End</label>
                            <input type="time" name="end_time" class="form-control" required>
                        </div>
                        <div class="col-md-3 mb-2">
                            <button type="submit" class="btn btn-sm tpl-btn-primary btn-block"><i class="fas fa-plus mr-1"></i> Add period</button>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    </div>
@empty
    <div class="tpl-card no-hover">
        <div class="tpl-card-body text-center py-5">
            <div class="tpl-ico is-violet mx-auto mb-3" style="width:56px;height:56px;font-size:1.4rem;"><i class="fas fa-clock"></i></div>
            <h5 class="mb-1">No period sets yet</h5>
            <p class="text-muted mb-3">Create your first set to define the daily periods your {{ terms('class', lower: true) }} follow.</p>
            <button type="button" class="btn tpl-btn-primary" data-toggle="modal" data-target="#create-set-modal">
                <i class="fas fa-plus mr-1"></i> Create Period Set
            </button>
        </div>
    </div>
@endforelse

{{-- ===== Quick Setup wizard modal ===== --}}
<div class="modal fade" id="wizard-modal" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-lg" role="document">
        <form class="modal-content" action="{{ route('school.period-sets.generate') }}" method="POST">
            @csrf
            <div class="modal-header">
                <h5 class="modal-title"><i class="fas fa-magic mr-1 text-primary"></i> Quick Period Setup</h5>
                <button type="button" class="close" data-dismiss="modal">&times;</button>
            </div>
            <div class="modal-body">
                <p class="text-muted small">Generate a full set of periods in one go. You can fine-tune any timing afterwards by editing individual periods.</p>
                <div class="form-row">
                    <div class="form-group col-md-8">
                        <label>Set name <span class="text-danger">*</span></label>
                        <input type="text" name="name" class="form-control" placeholder="e.g. Morning Shift" required>
                    </div>
                    <div class="form-group col-md-4">
                        <label>Day starts at <span class="text-danger">*</span></label>
                        <input type="time" name="start_time" class="form-control" value="08:00" required>
                    </div>
                </div>
                <div class="form-group">
                    <label>Description <small class="text-muted">(optional)</small></label>
                    <input type="text" name="description" class="form-control" placeholder="Who follows this shift?">
                </div>
                <div class="form-row">
                    <div class="form-group col-md-6">
                        <label>Number of periods <span class="text-danger">*</span></label>
                        <input type="number" name="period_count" class="form-control" min="1" max="15" value="8" required>
                    </div>
                    <div class="form-group col-md-6">
                        <label>Each period lasts (minutes) <span class="text-danger">*</span></label>
                        <input type="number" name="period_minutes" class="form-control" min="5" max="240" value="45" required>
                    </div>
                </div>

                <div class="tpl-card no-hover" style="background: var(--tpl-bg-soft); margin-top: 6px;">
                    <div class="tpl-card-body">
                        <div class="tpl-aside-title mb-2"><div class="tpl-ico is-amber"><i class="fas fa-coffee"></i></div> Breaks <small class="text-muted ml-1">(optional)</small></div>
                        <div class="form-row align-items-end">
                            <div class="form-group col-md-4">
                                <label class="small mb-1">Break 1 label</label>
                                <input type="text" name="break1_label" class="form-control form-control-sm" placeholder="Short Break">
                            </div>
                            <div class="form-group col-md-4">
                                <label class="small mb-1">After period #</label>
                                <input type="number" name="break1_after" class="form-control form-control-sm" min="1" max="15" placeholder="2">
                            </div>
                            <div class="form-group col-md-4">
                                <label class="small mb-1">Length (min)</label>
                                <input type="number" name="break1_minutes" class="form-control form-control-sm" min="1" max="120" placeholder="15">
                            </div>
                        </div>
                        <div class="form-row align-items-end mb-0">
                            <div class="form-group col-md-4 mb-0">
                                <label class="small mb-1">Break 2 label</label>
                                <input type="text" name="break2_label" class="form-control form-control-sm" placeholder="Lunch Break">
                            </div>
                            <div class="form-group col-md-4 mb-0">
                                <label class="small mb-1">After period #</label>
                                <input type="number" name="break2_after" class="form-control form-control-sm" min="1" max="15" placeholder="4">
                            </div>
                            <div class="form-group col-md-4 mb-0">
                                <label class="small mb-1">Length (min)</label>
                                <input type="number" name="break2_minutes" class="form-control form-control-sm" min="1" max="120" placeholder="30">
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn tpl-btn-ghost" data-dismiss="modal">Cancel</button>
                <button type="submit" class="btn tpl-btn-primary"><i class="fas fa-magic mr-1"></i> Generate periods</button>
            </div>
        </form>
    </div>
</div>

{{-- ===== Create set modal ===== --}}
<div class="modal fade" id="create-set-modal" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog" role="document">
        <form class="modal-content" action="{{ route('school.period-sets.store') }}" method="POST">
            @csrf
            <div class="modal-header">
                <h5 class="modal-title">New Period Set</h5>
                <button type="button" class="close" data-dismiss="modal">&times;</button>
            </div>
            <div class="modal-body">
                <div class="form-group">
                    <label>Name <span class="text-danger">*</span></label>
                    <input type="text" name="name" class="form-control" placeholder="e.g. Morning Shift" required>
                </div>
                <div class="form-group mb-0">
                    <label>Description <small class="text-muted">(optional)</small></label>
                    <input type="text" name="description" class="form-control" placeholder="Who follows this shift?">
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn tpl-btn-ghost" data-dismiss="modal">Cancel</button>
                <button type="submit" class="btn tpl-btn-primary">Create set</button>
            </div>
        </form>
    </div>
</div>

{{-- ===== Edit set modal (shared) ===== --}}
<div class="modal fade" id="edit-set-modal" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog" role="document">
        <form class="modal-content" id="edit-set-form" method="POST">
            @csrf @method('PUT')
            <div class="modal-header">
                <h5 class="modal-title">Edit Period Set</h5>
                <button type="button" class="close" data-dismiss="modal">&times;</button>
            </div>
            <div class="modal-body">
                <div class="form-group">
                    <label>Name <span class="text-danger">*</span></label>
                    <input type="text" name="name" id="edit-set-name" class="form-control" required>
                </div>
                <div class="form-group">
                    <label>Description <small class="text-muted">(optional)</small></label>
                    <input type="text" name="description" id="edit-set-description" class="form-control">
                </div>
                <div class="custom-control custom-switch" id="edit-set-default-wrap">
                    <input type="checkbox" class="custom-control-input" id="edit-set-default" name="is_default" value="1">
                    <label class="custom-control-label" for="edit-set-default">Make this the default set</label>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn tpl-btn-ghost" data-dismiss="modal">Cancel</button>
                <button type="submit" class="btn tpl-btn-primary">Save changes</button>
            </div>
        </form>
    </div>
</div>

{{-- ===== Edit period modal (shared) ===== --}}
<div class="modal fade" id="edit-period-modal" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog" role="document">
        <form class="modal-content" id="edit-period-form" method="POST">
            @csrf @method('PUT')
            <div class="modal-header">
                <h5 class="modal-title">Edit Period</h5>
                <button type="button" class="close" data-dismiss="modal">&times;</button>
            </div>
            <div class="modal-body">
                <div class="form-group">
                    <label>Name <span class="text-danger">*</span></label>
                    <input type="text" name="name" id="edit-period-name" class="form-control" required>
                </div>
                <div class="form-group">
                    <label>Type</label>
                    <select name="type" id="edit-period-type" class="custom-select">
                        <option value="teaching">Teaching period</option>
                        <option value="break">Break (not assignable)</option>
                    </select>
                </div>
                <div class="form-row">
                    <div class="form-group col-6">
                        <label>Start <span class="text-danger">*</span></label>
                        <input type="time" name="start_time" id="edit-period-start" class="form-control" required>
                    </div>
                    <div class="form-group col-6 mb-0">
                        <label>End <span class="text-danger">*</span></label>
                        <input type="time" name="end_time" id="edit-period-end" class="form-control" required>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn tpl-btn-ghost" data-dismiss="modal">Cancel</button>
                <button type="submit" class="btn tpl-btn-primary">Save period</button>
            </div>
        </form>
    </div>
</div>

{{-- ===== Assign classes modal (shared) ===== --}}
<div class="modal fade" id="assign-classes-modal" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog" role="document">
        <form class="modal-content" id="assign-classes-form" method="POST">
            @csrf
            <div class="modal-header">
                <h5 class="modal-title">Assign {{ terms('class') }} — <span id="assign-set-name"></span></h5>
                <button type="button" class="close" data-dismiss="modal">&times;</button>
            </div>
            <div class="modal-body">
                <p class="text-muted small">Tick the {{ terms('class', lower: true) }} that follow this shift. Unticking a {{ term('class', lower: true) }} returns it to the Default set.</p>
                <div class="row" id="assign-classes-list">
                    @foreach($classes as $c)
                    <div class="col-6 col-md-4 mb-2">
                        <div class="custom-control custom-checkbox">
                            <input type="checkbox" class="custom-control-input js-assign-class" id="assign-class-{{ $c->id }}"
                                name="class_ids[]" value="{{ $c->id }}" data-current-set="{{ $c->period_set_id ?? '' }}">
                            <label class="custom-control-label" for="assign-class-{{ $c->id }}">{{ $c->name }}</label>
                        </div>
                    </div>
                    @endforeach
                </div>
                @if($classes->isEmpty())<p class="text-muted mb-0">No {{ terms('class', lower: true) }} to assign yet.</p>@endif
            </div>
            <div class="modal-footer">
                <button type="button" class="btn tpl-btn-ghost" data-dismiss="modal">Cancel</button>
                <button type="submit" class="btn tpl-btn-primary">Save assignment</button>
            </div>
        </form>
    </div>
</div>
@stop

@section('js')
<script src="{{ asset('local-cdn-cache/cdn-jsdelivr-net-Sortable.min.js') }}"></script>
<script>
$(function () {
    var csrf = $('meta[name="csrf-token"]').attr('content');

    // Drag-reorder periods within each set.
    document.querySelectorAll('.js-sortable').forEach(function (list) {
        if (typeof Sortable === 'undefined') return;
        Sortable.create(list, {
            animation: 150,
            handle: '.js-drag',
            ghostClass: 'ps-sortable-ghost',
            onEnd: function () {
                var order = Array.prototype.map.call(list.querySelectorAll('.ps-period'), function (li) {
                    return li.getAttribute('data-id');
                });
                if (!order.length) return;
                $.ajax({
                    url: list.getAttribute('data-reorder-url'),
                    method: 'POST',
                    headers: { 'X-CSRF-TOKEN': csrf },
                    data: { order: order },
                    success: function () { if (window.toastr) toastr.success('Period order saved.'); },
                    error: function () { if (window.toastr) toastr.error('Could not save order.'); }
                });
            }
        });
    });

    // Edit set modal.
    $('.js-edit-set').on('click', function () {
        var $b = $(this);
        $('#edit-set-form').attr('action', $b.data('action'));
        $('#edit-set-name').val($b.data('name'));
        $('#edit-set-description').val($b.data('description'));
        var isDefault = String($b.data('default')) === '1';
        $('#edit-set-default').prop('checked', isDefault).prop('disabled', isDefault);
        // A default set can't be un-defaulted here (promote another set instead).
        $('#edit-set-default-wrap').toggle(!isDefault);
        $('#edit-set-modal').modal('show');
    });

    // Edit period modal.
    $('.js-edit-period').on('click', function () {
        var $b = $(this);
        $('#edit-period-form').attr('action', $b.data('action'));
        $('#edit-period-name').val($b.data('name'));
        $('#edit-period-type').val($b.data('type'));
        $('#edit-period-start').val($b.data('start'));
        $('#edit-period-end').val($b.data('end'));
        $('#edit-period-modal').modal('show');
    });

    // Assign classes modal — tick the classes currently on this set.
    $('.js-assign-classes').on('click', function () {
        var $b = $(this);
        var setId = String($b.data('set-id'));
        $('#assign-classes-form').attr('action', $b.data('action'));
        $('#assign-set-name').text($b.data('set-name'));
        $('.js-assign-class').each(function () {
            $(this).prop('checked', String($(this).data('current-set')) === setId);
        });
        $('#assign-classes-modal').modal('show');
    });
});
</script>
@stop
