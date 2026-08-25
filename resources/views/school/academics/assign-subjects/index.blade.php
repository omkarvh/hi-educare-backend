@extends('adminlte::page')
@section('title', 'Assign ' . terms('subject') . ' to ' . terms('class'))

@section('content')
@include('school.academics.partials.header', ['activeTab' => 'assign-subjects'])
@include('school.partials._alerts')

<form action="{{ route('school.assign-subjects.store') }}" method="POST">
    @csrf
    <div class="d-flex flex-wrap justify-content-between align-items-center mb-3" style="gap: 10px;">
        <div>
            <h5 class="mb-0" style="font-weight: 700; color: var(--tpl-text);">Which @terms('subject', lower: true) are taught in each @term('class', lower: true)?</h5>
            <small class="text-muted">Tick the @terms('subject', lower: true) offered by each @term('class', lower: true), then save. Each @term('class', lower: true) only lists @terms('subject', lower: true) marked <em>available</em> for it — set that when creating or editing a @term('subject', lower: true).</small>
        </div>
        <button type="submit" class="btn tpl-btn-primary"><i class="fas fa-save mr-1"></i> Save All Assignments</button>
    </div>

    <div class="tpl-grid-cards">
        @forelse ($classes as $class)
            <div class="tpl-card no-hover">
                <div class="tpl-card-head">
                    <h5 class="tpl-card-title"><i class="fas fa-chalkboard"></i> {{ $class->name }}</h5>
                </div>
                <div class="tpl-card-body">
                    @php $assignedSubjectIds = $class->subjects->pluck('id'); @endphp
                    @php
                        // Show a subject in this class column only when it's meant for the
                        // class (applyToClass, empty = all) OR it's already assigned here.
                        // The "already assigned" clause is a safety net: the save uses
                        // sync(), so a hidden-but-assigned subject would otherwise be
                        // silently removed. This keeps existing assignments intact.
                        $visibleSubjects = $subjects->filter(function ($subject) use ($class, $assignedSubjectIds) {
                            return $subject->appliesToClass($class->id)
                                || $assignedSubjectIds->contains($subject->id);
                        });
                    @endphp
                    @forelse ($visibleSubjects as $subject)
                        @php $offTarget = ! $subject->appliesToClass($class->id); @endphp
                        <div class="custom-control custom-checkbox mb-2">
                            <input class="custom-control-input" type="checkbox"
                                   name="assignments[{{ $class->id }}][]"
                                   value="{{ $subject->id }}"
                                   id="subject-{{ $class->id }}-{{ $subject->id }}"
                                   {{ $assignedSubjectIds->contains($subject->id) ? 'checked' : '' }}>
                            <label class="custom-control-label" for="subject-{{ $class->id }}-{{ $subject->id }}">
                                <strong>{{ $subject->name }}</strong>
                                @if($offTarget)
                                    <span class="badge badge-light border text-muted" title="Assigned here but not in this subject's available-for list">off-list</span>
                                @endif
                                <span class="text-muted small d-block">{{ $subject->subject_code ?: '—' }} · {{ ucfirst($subject->type) }}</span>
                            </label>
                        </div>
                    @empty
                        <p class="text-muted small mb-0">No @terms('subject', lower: true) available for this @term('class', lower: true).</p>
                    @endforelse
                </div>
            </div>
        @empty
            <div class="tpl-card no-hover">
                <div class="tpl-empty">
                    <div class="tpl-empty-ico"><i class="fas fa-chalkboard"></i></div>
                    <div class="tpl-empty-title">No @terms('class') found</div>
                    <div class="tpl-empty-sub">Create @terms('class', lower: true) first, then assign @terms('subject', lower: true) here.</div>
                </div>
            </div>
        @endforelse
    </div>

    @if($classes->isNotEmpty())
    <div class="mt-3 text-right">
        <button type="submit" class="btn tpl-btn-primary"><i class="fas fa-save mr-1"></i> Save All Assignments</button>
    </div>
    @endif
</form>
@stop
