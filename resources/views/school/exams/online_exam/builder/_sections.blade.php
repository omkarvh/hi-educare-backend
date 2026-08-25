{{--
    Step 3 — Sections.

    A paper is always at least one section. A section can serve its whole pool,
    a flat random subset (`pick_count`), or a difficulty blueprint — the last is
    what makes randomised variants comparable, because the pick happens WITHIN
    each band. The blueprint's per-band counts also drive the shortfall warning.
--}}
<p class="text-muted mb-3">
    Group the paper into sections. A section can hand every student its whole pool, or serve a
    random subset — set a <strong>blueprint</strong> below to keep every randomised variant at the
    same difficulty.
</p>

@foreach($exam->sections as $section)
    @php $short = $shortfalls[$section->id]['bands'] ?? []; @endphp
    <div class="tpl-card no-hover tpl-form mb-3">
        <form action="{{ route('school.online-exam.builder.sections.update', [$exam, $section]) }}" method="POST">
            @csrf @method('PUT')
            <div class="tpl-card-head d-flex justify-content-between align-items-center">
                <h5 class="tpl-card-title mb-0">
                    <i class="fas fa-layer-group"></i> {{ $section->name }}
                    <span class="text-muted small">· {{ $section->examQuestions->count() }} in pool</span>
                    @if($section->isRandomised())
                        <span class="tpl-chip is-blue ml-1">serves {{ $section->targetCount() ?? 'subset' }}</span>
                    @endif
                    @if($section->is_optional)
                        <span class="tpl-chip is-amber ml-1">optional</span>
                    @endif
                </h5>
                @if($exam->sections->count() > 1)
                    <button type="submit" form="oe-del-sec-{{ $section->id }}" class="tpl-icon-btn is-danger"
                            title="Remove section" onclick="return confirm('Remove this section? Its questions move to the first section.')">
                        <i class="fas fa-trash"></i>
                    </button>
                @endif
            </div>
            <div class="tpl-card-body">
                <div class="row">
                    <div class="col-md-4 form-group">
                        <label>Name <span class="text-danger">*</span></label>
                        <input type="text" name="name" class="form-control" value="{{ $section->name }}" required>
                    </div>
                    <div class="col-md-2 form-group">
                        <label>Time limit (min)</label>
                        <input type="number" min="1" name="duration_minutes" class="form-control" value="{{ $section->duration_minutes }}" placeholder="—">
                    </div>
                    <div class="col-md-3 form-group">
                        <label>Marks / question</label>
                        <input type="number" step="0.25" min="0" name="marks_per_question" class="form-control"
                               value="{{ $section->marks_per_question }}" placeholder="inherit">
                        <small class="form-text text-muted">Overrides each question's own marks.</small>
                    </div>
                    <div class="col-md-3 form-group">
                        <label>Cut-off %</label>
                        <input type="number" step="0.5" min="0" max="100" name="cutoff_percentage" class="form-control"
                               value="{{ $section->cutoff_percentage }}" placeholder="—">
                        <small class="form-text text-muted">Applies only if cut-offs are enabled in Settings.</small>
                    </div>
                </div>

                <div class="form-group">
                    <label>Instructions for this section</label>
                    <textarea name="instructions_html" class="form-control" rows="2">{{ $section->instructions_html }}</textarea>
                </div>

                <div class="custom-control custom-switch mb-3">
                    <input type="checkbox" class="custom-control-input" id="oe-opt-{{ $section->id }}" name="is_optional"
                           value="1" @checked($section->is_optional)>
                    <label class="custom-control-label" for="oe-opt-{{ $section->id }}">Optional section (not every student must attempt it)</label>
                </div>

                {{-- Random pick + blueprint --}}
                <div class="oe-blueprint">
                    <div class="row align-items-end">
                        <div class="col-md-3 form-group mb-2">
                            <label class="small mb-1">Serve a random subset</label>
                            <input type="number" min="1" name="pick_count" class="form-control form-control-sm"
                                   value="{{ $section->pick_count }}" placeholder="whole pool">
                            <small class="form-text text-muted">Leave blank to serve every question.</small>
                        </div>
                        <div class="col-md-9 mb-2">
                            <label class="small mb-1">…or split the subset by difficulty (blueprint)</label>
                            <div class="oe-band-grid">
                                @foreach($bandOptions as $key => $label)
                                    @php
                                        $req  = $section->difficulty_blueprint[$key] ?? null;
                                        $band = $short[$key] ?? null;
                                    @endphp
                                    <div class="oe-band-cell {{ ($band['short'] ?? 0) > 0 ? 'is-short' : '' }}">
                                        <span class="oe-band-lbl">{{ $label }}</span>
                                        <input type="number" min="0" name="blueprint[{{ $key }}]" class="form-control form-control-sm"
                                               value="{{ $req }}" placeholder="0">
                                        @if($band && $band['short'] > 0)
                                            <span class="oe-band-warn" title="Only {{ $band['available'] }} tagged {{ $label }} in this pool">
                                                {{ $band['short'] }} short
                                            </span>
                                        @endif
                                    </div>
                                @endforeach
                            </div>
                            <small class="form-text text-muted">
                                A blueprint picks within each band, so every variant has the same difficulty profile.
                            </small>
                        </div>
                    </div>
                </div>
            </div>
            <div class="tpl-card-foot">
                <button type="submit" class="btn tpl-btn-primary btn-sm"><i class="fas fa-save mr-1"></i> Save section</button>
            </div>
        </form>
        @if($exam->sections->count() > 1)
            <form id="oe-del-sec-{{ $section->id }}" action="{{ route('school.online-exam.builder.sections.destroy', [$exam, $section]) }}" method="POST" class="d-none">
                @csrf @method('DELETE')
            </form>
        @endif
    </div>
@endforeach

{{-- Add a section --}}
<div class="tpl-card no-hover tpl-form" style="border-style:dashed;">
    <div class="tpl-card-head">
        <h5 class="tpl-card-title"><i class="fas fa-plus"></i> Add a section</h5>
    </div>
    <form action="{{ route('school.online-exam.builder.sections.store', $exam) }}" method="POST">
        @csrf
        <div class="tpl-card-body">
            <div class="row align-items-end">
                <div class="col-md-5 form-group mb-0">
                    <label>Name <span class="text-danger">*</span></label>
                    <input type="text" name="name" class="form-control" placeholder="e.g. Section B — Reasoning" required>
                </div>
                <div class="col-md-3 form-group mb-0">
                    <label>Marks / question</label>
                    <input type="number" step="0.25" min="0" name="marks_per_question" class="form-control" placeholder="inherit">
                </div>
                <div class="col-md-4">
                    <button type="submit" class="btn tpl-btn-primary"><i class="fas fa-plus mr-1"></i> Add section</button>
                </div>
            </div>
        </div>
    </form>
</div>

@push('css')
<style>
    .oe-blueprint { background:#f8fafc; border:1px solid #eef2f7; border-radius:10px; padding:12px 14px; }
    .oe-band-grid { display:flex; flex-wrap:wrap; gap:10px; }
    .oe-band-cell { position:relative; width:120px; }
    .oe-band-lbl { display:block; font-size:.72rem; font-weight:600; color:#64748b; margin-bottom:3px; }
    .oe-band-cell.is-short input { border-color:#f0a5a0; background:#fff6f5; }
    .oe-band-warn { position:absolute; right:4px; top:26px; font-size:.62rem; color:#c0392b; font-weight:700; pointer-events:none; }
</style>
@endpush
