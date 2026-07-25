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
            <small class="text-muted">Tick the @terms('subject', lower: true) offered by each @term('class', lower: true), then save.</small>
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
                    @forelse ($subjects as $subject)
                        <div class="custom-control custom-checkbox mb-2">
                            <input class="custom-control-input" type="checkbox"
                                   name="assignments[{{ $class->id }}][]"
                                   value="{{ $subject->id }}"
                                   id="subject-{{ $class->id }}-{{ $subject->id }}"
                                   {{ $assignedSubjectIds->contains($subject->id) ? 'checked' : '' }}>
                            <label class="custom-control-label" for="subject-{{ $class->id }}-{{ $subject->id }}">
                                <strong>{{ $subject->name }}</strong>
                                <span class="text-muted small d-block">{{ $subject->subject_code ?: '—' }} · {{ ucfirst($subject->type) }}</span>
                            </label>
                        </div>
                    @empty
                        <p class="text-muted small mb-0">No @terms('subject', lower: true) created yet.</p>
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
