@extends('adminlte::page')
@section('title', 'Student Pathway Selection')

@section('content_header')
    <h1><i class="fas fa-user-graduate"></i> Pathway Selection — {{ $student->first_name }} {{ $student->last_name }}</h1>
@stop

@section('content')
<div class="row justify-content-center">
    <div class="col-md-8">
        <div class="card card-primary card-outline">
            <div class="card-body">
                <form method="POST" action="{{ route('school.cbc.students.pathway.store', $student) }}">
                    @csrf
                    @foreach($pathways as $pathway)
                    <h5><i class="fas fa-route"></i> {{ $pathway->name }}</h5>
                    @foreach($pathway->tracks as $track)
                    <div class="form-check mb-2 ml-3">
                        <input type="radio" name="cbc_track_id" value="{{ $track->id }}" class="form-check-input track-radio"
                            {{ $currentTrack?->cbc_track_id == $track->id ? 'checked' : '' }}
                            data-electives="{{ $track->subjects->where('pivot.is_compulsory', false)->pluck('id')->join(',') }}">
                        <label class="form-check-label">
                            <strong>{{ $track->name }}</strong>
                            <br><small class="text-muted">
                                Compulsory: {{ $track->subjects->where('pivot.is_compulsory', true)->pluck('name')->join(', ') ?: 'None' }}
                            </small>
                        </label>
                    </div>
                    @endforeach
                    <hr>
                    @endforeach

                    <div id="elective-section" class="mt-3" style="display:none;">
                        <h5><i class="fas fa-check-square"></i> Choose Elective @terms('subject')</h5>
                        <div id="elective-checkboxes" class="ml-3"></div>
                    </div>

                    <input type="hidden" name="elective_subject_ids_json" id="elective-json">
                    <button type="submit" class="btn btn-primary btn-block mt-3"><i class="fas fa-save"></i> Save Selection</button>
                </form>
            </div>
        </div>
    </div>
</div>
@stop

@section('js')
<script>
const allSubjects = {!! json_encode(\App\Models\Subject::orderBy('name')->get(['id','name','subject_code','type'])) !!};
const currentElectives = {!! json_encode($currentTrack?->elective_subject_ids ?? []) !!};

document.querySelectorAll('.track-radio').forEach(radio => {
    radio.addEventListener('change', function() {
        const electiveIds = this.dataset.electives.split(',').filter(Boolean).map(Number);
        const section = document.getElementById('elective-section');
        const container = document.getElementById('elective-checkboxes');
        container.innerHTML = '';

        if (electiveIds.length > 0) {
            section.style.display = 'block';
            electiveIds.forEach(id => {
                const subj = allSubjects.find(s => s.id === id);
                if (subj) {
                    const checked = currentElectives.includes(id) ? 'checked' : '';
                    const subjType = subj.type ? subj.type.charAt(0).toUpperCase() + subj.type.slice(1) : '';
                    container.innerHTML += `<div class="form-check"><input type="checkbox" name="elective_subject_ids[]" value="${id}" class="form-check-input" ${checked}><label class="form-check-label">${subj.name} (${subj.subject_code} - ${subjType})</label></div>`;
                }
            });
        } else {
            section.style.display = 'none';
        }
    });
    if (radio.checked) radio.dispatchEvent(new Event('change'));
});
</script>
@stop
