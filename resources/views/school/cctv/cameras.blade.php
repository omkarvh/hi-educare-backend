@extends('adminlte::page')

@section('title', 'CCTV Cameras')

@section('content_header')
<div class="d-flex flex-wrap align-items-center justify-content-between">
    <div>
        <h3 class="mb-0">CCTV Cameras</h3>
        <small class="text-muted">Assign each camera to a room and decide who may look through it</small>
    </div>
    <div class="tpl-head-actions">
        <a href="{{ route('school.cctv.wall') }}" class="btn tpl-btn-ghost">
            <i class="fas fa-th-large mr-1"></i> Camera Wall
        </a>
        @can('cctv.logs.view')
        <a href="{{ route('school.cctv.logs.index') }}" class="btn tpl-btn-ghost">
            <i class="fas fa-user-clock mr-1"></i> Access Log
        </a>
        @endcan
    </div>
</div>
@stop

@push('css')
<style>
    /* Layout only — every colour comes from tpl tokens. */
    .cam-policy { border-left: 3px solid var(--tpl-primary); }
    .cam-policy-row { display: flex; align-items: flex-start; gap: 12px; padding: 10px 0; }
    .cam-policy-row + .cam-policy-row { border-top: 1px solid var(--tpl-border); }
    .cam-policy-row .cam-policy-text { min-width: 0; }
    .cam-policy-row strong { display: block; font-size: 13.5px; color: var(--tpl-text-2); }
    .cam-policy-row small { color: var(--tpl-text-3); font-size: 12px; line-height: 1.45; display: block; }

    .cam-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(320px, 1fr)); gap: 14px; }
    .cam-card-head { display: flex; align-items: center; gap: 10px; padding: 12px 14px; border-bottom: 1px solid var(--tpl-border); }
    .cam-card-head .cam-name { font-weight: 600; color: var(--tpl-text-2); min-width: 0; }
    .cam-card-body { padding: 12px 14px; }
    .cam-fact { display: flex; justify-content: space-between; gap: 10px; font-size: 12.5px; padding: 4px 0; }
    .cam-fact span:first-child { color: var(--tpl-text-3); }
    .cam-fact span:last-child { color: var(--tpl-text-2); font-weight: 500; text-align: right; }
    .cam-card-foot { padding: 10px 14px; border-top: 1px solid var(--tpl-border); display: flex; justify-content: flex-end; gap: 8px; }

    .cam-flag { display: inline-flex; align-items: center; gap: 5px; font-size: 11px; font-weight: 700; letter-spacing: .3px; text-transform: uppercase; }
    .cam-flag.is-on { color: #b45309; }
    .cam-flag.is-off { color: var(--tpl-text-3); }

    .cam-warn { background: #fff8ed; border: 1px solid #fcd9a4; color: #92400e; border-radius: var(--tpl-radius-sm); padding: 10px 12px; font-size: 12.5px; line-height: 1.5; }
</style>
@endpush

@section('content')
@include('school.partials._alerts')

{{--
    The school-wide master switch. A parent needs BOTH this and the per-camera
    flag, so leaving this off is the safe default and the school's kill switch:
    turning it off ends every parent session already in flight.
--}}
<div class="tpl-manage-card cam-policy mb-3">
    <div class="cam-card-head">
        <i class="fas fa-user-shield" style="color: var(--tpl-primary);"></i>
        <div class="cam-name">Parent viewing policy</div>
    </div>
    <form method="POST" action="{{ route('school.cctv.cameras.policy') }}" class="tpl-form">
        @csrf @method('PUT')
        <div class="cam-card-body">
            <div class="cam-policy-row">
                <label class="tpl-switch mt-1">
                    <input type="checkbox" name="cctv_parent_view_enabled" value="1"
                           {{ $school?->cctv_parent_view_enabled ? 'checked' : '' }}>
                    <span class="slider"></span>
                </label>
                <div class="cam-policy-text">
                    <strong>Allow parents to view live cameras</strong>
                    <small>
                        Master switch. While this is off no parent can open any camera, whatever the
                        individual camera settings say. Turning it off also ends any parent session
                        currently running.
                    </small>
                </div>
            </div>
            <div class="cam-policy-row">
                <label class="tpl-switch mt-1">
                    <input type="checkbox" name="cctv_parent_consent_required" value="1"
                           {{ $school === null || $school->cctv_parent_consent_required ? 'checked' : '' }}>
                    <span class="slider"></span>
                </label>
                <div class="cam-policy-text">
                    <strong>Require parents to accept the viewing policy first</strong>
                    <small>
                        Each parent acknowledges — once — that viewing is live only, is never
                        recordable or downloadable by them, and that every view is logged.
                        Recommended: a classroom camera also shows other families' children.
                    </small>
                </div>
            </div>
        </div>
        <div class="cam-card-foot">
            <button type="submit" class="btn tpl-btn-primary"><i class="fas fa-save mr-1"></i> Save policy</button>
        </div>
    </form>
</div>

@if($cameras->isEmpty())
    <div class="tpl-manage-card">
        <div class="tpl-empty">
            <div class="tpl-empty-ico"><i class="fas fa-video-slash"></i></div>
            <div class="tpl-empty-title">No cameras yet</div>
            <p class="tpl-empty-sub mb-4">Add an IP camera under Biometric Devices and it will appear here.</p>
            <a href="{{ route('school.biometric.devices.index') }}" class="btn tpl-btn-primary">
                <i class="fas fa-plus mr-1"></i> Add a Camera
            </a>
        </div>
    </div>
@else
<div class="cam-grid">
    @foreach($cameras as $camera)
    <div class="tpl-manage-card d-flex flex-column">
        <div class="cam-card-head">
            <i class="fas fa-video" style="color: var(--tpl-primary);"></i>
            <div class="cam-name text-truncate" title="{{ $camera->name }}">{{ $camera->cctv_label }}</div>
            <span class="tpl-chip ml-auto {{ $camera->is_cctv_enabled ? 'is-green' : 'is-red' }}">
                {{ $camera->is_cctv_enabled ? 'In CCTV' : 'Excluded' }}
            </span>
        </div>
        <div class="cam-card-body">
            <div class="cam-fact"><span>Covers</span>
                <span>
                    @if($camera->schoolClass)
                        {{ $camera->schoolClass->name }}@if($camera->section) &middot; {{ $camera->section->name }}@endif
                    @else
                        <em class="text-muted">Common area</em>
                    @endif
                </span>
            </div>
            <div class="cam-fact"><span>Zone</span><span>{{ $camera->zone ?: '—' }}</span></div>
            <div class="cam-fact"><span>Parents</span>
                <span>
                    @if($camera->is_parent_viewable)
                        <span class="cam-flag is-on"><i class="fas fa-eye"></i> Can view</span>
                    @else
                        <span class="cam-flag is-off"><i class="fas fa-eye-slash"></i> Closed</span>
                    @endif
                </span>
            </div>
            <div class="cam-fact"><span>Hours</span>
                <span>{{ $camera->is_parent_viewable ? ($camera->parent_window_label ?? 'Any time') : '—' }}</span>
            </div>
        </div>
        <div class="cam-card-foot mt-auto">
            <button type="button" class="btn tpl-btn-primary btn-sm cam-edit"
                    data-camera="{{ json_encode([
                        'id' => $camera->id,
                        'name' => $camera->name,
                        'school_class_id' => $camera->school_class_id,
                        'section_id' => $camera->section_id,
                        'location' => $camera->location,
                        'zone' => $camera->zone,
                        'is_cctv_enabled' => (bool) $camera->is_cctv_enabled,
                        'is_parent_viewable' => (bool) $camera->is_parent_viewable,
                        'parent_view_start' => $camera->parent_view_start ? substr($camera->parent_view_start, 0, 5) : '',
                        'parent_view_end' => $camera->parent_view_end ? substr($camera->parent_view_end, 0, 5) : '',
                    ]) }}">
                <i class="fas fa-sliders-h mr-1"></i> Settings
            </button>
        </div>
    </div>
    @endforeach
</div>
@endif

{{-- Settings drawer. One form reused for every camera; the action URL is
     rewritten on open so there is no per-camera markup to keep in sync. --}}
<div class="modal fade" id="cam-modal" tabindex="-1" role="dialog">
    <div class="modal-dialog modal-dialog-centered" role="document">
        <form method="POST" id="cam-form" class="modal-content tpl-form">
            @csrf @method('PUT')
            <div class="modal-header">
                <h5 class="modal-title"><i class="fas fa-video mr-2"></i><span id="cam-modal-title">Camera settings</span></h5>
                <button type="button" class="close" data-dismiss="modal">&times;</button>
            </div>
            <div class="modal-body">
                <div class="form-group">
                    <label>Location label</label>
                    <input type="text" name="location" id="f-location" class="form-control" maxlength="120"
                           placeholder="e.g. Class 5A — front wall">
                    <small class="text-muted">Shown on the wall and to parents instead of the device name.</small>
                </div>

                <div class="form-row">
                    <div class="form-group col-6">
                        <label>Class covered</label>
                        <select name="school_class_id" id="f-class" class="form-control">
                            <option value="">Common area (no class)</option>
                            @foreach($classes as $class)
                                <option value="{{ $class->id }}">{{ $class->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="form-group col-6">
                        <label>Section (optional)</label>
                        <select name="section_id" id="f-section" class="form-control">
                            <option value="">Whole class</option>
                            @foreach($sections as $section)
                                <option value="{{ $section->id }}" data-class="{{ $section->school_class_id }}">
                                    {{ $section->name }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <div class="form-group">
                    <label>Zone</label>
                    <input type="text" name="zone" id="f-zone" class="form-control" maxlength="120"
                           placeholder="e.g. Ground Floor, Perimeter">
                </div>

                <hr>

                <div class="cam-policy-row">
                    <label class="tpl-switch mt-1">
                        <input type="checkbox" name="is_cctv_enabled" id="f-enabled" value="1">
                        <span class="slider"></span>
                    </label>
                    <div class="cam-policy-text">
                        <strong>Include in the CCTV module</strong>
                        <small>Uncheck to keep the camera for attendance only and hide it from the wall.</small>
                    </div>
                </div>

                <div class="cam-policy-row">
                    <label class="tpl-switch mt-1">
                        <input type="checkbox" name="is_parent_viewable" id="f-parent" value="1">
                        <span class="slider"></span>
                    </label>
                    <div class="cam-policy-text">
                        <strong>Parents of this class may view</strong>
                        <small>Requires a class above. Parents get live video only — never recording or download.</small>
                    </div>
                </div>

                <div id="f-hours-wrap" style="display:none;">
                    <div class="cam-warn mb-3">
                        <i class="fas fa-exclamation-triangle mr-1"></i>
                        A classroom camera shows other families' children too. Keep the window as narrow
                        as the school can justify — every view is logged either way.
                    </div>
                    <div class="form-row">
                        <div class="form-group col-6">
                            <label>Viewable from</label>
                            <input type="time" name="parent_view_start" id="f-start" class="form-control">
                        </div>
                        <div class="form-group col-6">
                            <label>Viewable until</label>
                            <input type="time" name="parent_view_end" id="f-end" class="form-control">
                        </div>
                    </div>
                    <small class="text-muted d-block" style="margin-top:-6px;">
                        Times are in your school's timezone. Leave both blank for any time of day.
                    </small>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn tpl-btn-ghost" data-dismiss="modal">Cancel</button>
                <button type="submit" class="btn tpl-btn-primary"><i class="fas fa-save mr-1"></i> Save</button>
            </div>
        </form>
    </div>
</div>
@stop

@push('js')
<script>
(function () {
    const form = document.getElementById('cam-form');
    if (!form) return;

    const UPDATE_URL = "{{ route('school.cctv.cameras.update', ['id' => '__ID__']) }}";
    const classSel = document.getElementById('f-class');
    const sectionSel = document.getElementById('f-section');
    const parentToggle = document.getElementById('f-parent');
    const hoursWrap = document.getElementById('f-hours-wrap');

    // Only offer sections that belong to the chosen class — a camera scoped to a
    // section of a different class would never match any child.
    function syncSections(keep) {
        const classId = classSel.value;
        let firstVisible = '';
        Array.from(sectionSel.options).forEach(function (opt) {
            if (!opt.value) return;
            const match = opt.dataset.class === classId;
            opt.hidden = !match;
            opt.disabled = !match;
            if (match && !firstVisible) firstVisible = opt.value;
        });
        if (keep && Array.from(sectionSel.options).some(o => o.value === String(keep) && !o.hidden)) {
            sectionSel.value = String(keep);
        } else if (sectionSel.selectedOptions[0] && sectionSel.selectedOptions[0].hidden) {
            sectionSel.value = '';
        }
    }

    function syncHours() {
        hoursWrap.style.display = parentToggle.checked ? '' : 'none';
    }

    classSel.addEventListener('change', function () { syncSections(null); });
    parentToggle.addEventListener('change', syncHours);

    document.querySelectorAll('.cam-edit').forEach(function (btn) {
        btn.addEventListener('click', function () {
            const c = JSON.parse(btn.dataset.camera);
            form.setAttribute('action', UPDATE_URL.replace('__ID__', c.id));
            document.getElementById('cam-modal-title').textContent = c.location || c.name;
            document.getElementById('f-location').value = c.location || '';
            document.getElementById('f-zone').value = c.zone || '';
            classSel.value = c.school_class_id || '';
            syncSections(c.section_id);
            document.getElementById('f-enabled').checked = !!c.is_cctv_enabled;
            parentToggle.checked = !!c.is_parent_viewable;
            document.getElementById('f-start').value = c.parent_view_start || '';
            document.getElementById('f-end').value = c.parent_view_end || '';
            syncHours();
            $('#cam-modal').modal('show');
        });
    });
})();
</script>
@endpush
