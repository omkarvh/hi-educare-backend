@extends('adminlte::page')
@section('title', 'Pathways & Tracks')

@push('css')
<style>
    .track-card {
        border-left: 4px solid #17a2b8;
        background-color: #f8f9fa;
        transition: all 0.2s;
    }
    .track-card:hover {
        background-color: #fff;
        box-shadow: 0 5px 15px rgba(0,0,0,0.05);
    }
    .subject-badge {
        font-size: 0.85rem;
        padding: 5px 10px;
        margin: 2px;
        border: 1px solid transparent;
    }
    .subject-badge.compulsory {
        background-color: #e8f4f8;
        color: #0c5460;
        border-color: #b8daff;
    }
    .subject-badge.elective {
        background-color: #fdfdfe;
        color: #6c757d;
        border-color: #e9ecef;
    }
</style>
@endpush

@section('content_header')
    <div class="d-flex justify-content-between align-items-center">
        <h1><i class="fas fa-route text-primary"></i> Senior Pathways & Tracks</h1>
        <a href="{{ route('school.cbc.dashboard') }}" class="btn btn-sm btn-outline-secondary"><i class="fas fa-arrow-left"></i> Back to Dashboard</a>
    </div>
@stop

@section('content')
{{-- Guidance Alert --}}
<div class="alert alert-light shadow-sm mb-4 border-left-primary">
    <h5><i class="icon fas fa-info-circle text-primary"></i> Understanding Pathways</h5>
    In Senior High School, students choose a <strong>Pathway</strong> (e.g., Arts & Sports). Within that pathway, they select a specialized <strong>Track</strong> (e.g., Visual Arts). Each track has compulsory subjects and optional electives.
</div>

<div class="row">
    <div class="col-md-4">
        {{-- Add Pathway --}}
        <div class="card shadow-sm border-0 border-top-primary mb-4">
            <div class="card-header bg-white">
                <h3 class="card-title font-weight-bold text-primary"><i class="fas fa-plus-circle"></i> 1. New Pathway</h3>
            </div>
            <div class="card-body bg-light">
                <form method="POST" action="{{ route('school.cbc.pathways.store') }}">
                    @csrf
                    <div class="form-group">
                        <label class="text-muted">Pathway Name <span class="text-danger">*</span></label>
                        <input type="text" name="name" class="form-control" placeholder="e.g. STEM Pathway" required>
                    </div>
                    <div class="form-group">
                        <label class="text-muted">Brief Description</label>
                        <textarea name="description" class="form-control" rows="2" placeholder="What does this pathway focus on?"></textarea>
                    </div>
                    <button type="submit" class="btn btn-primary btn-block shadow-sm"><i class="fas fa-save"></i> Create Pathway</button>
                </form>
            </div>
        </div>

        {{-- Add Track --}}
        @if($pathways->isNotEmpty())
        <div class="card shadow-sm border-0 border-top-info">
            <div class="card-header bg-white">
                <h3 class="card-title font-weight-bold text-info"><i class="fas fa-sitemap"></i> 2. New Track</h3>
            </div>
            <div class="card-body bg-light">
                <form method="POST" action="{{ route('school.cbc.tracks.store') }}">
                    @csrf
                    <div class="form-group">
                        <label class="text-muted">Parent Pathway <span class="text-danger">*</span></label>
                        <select name="cbc_pathway_id" class="form-control" required>
                            @foreach($pathways as $p)
                                <option value="{{ $p->id }}">{{ $p->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="form-group">
                        <label class="text-muted">Track Name <span class="text-danger">*</span></label>
                        <input type="text" name="name" class="form-control" placeholder="e.g. Pure Sciences" required>
                    </div>
                    <div class="form-group">
                        <label class="text-muted">Compulsory @terms('subject')</label>
                        <select name="compulsory_subjects[]" class="form-control select2" multiple data-placeholder="Select subjects...">
                            @foreach($subjects as $s)
                                <option value="{{ $s->id }}">{{ $s->name }} ({{ $s->subject_code }})</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="form-group">
                        <label class="text-muted">Elective @terms('subject')</label>
                        <select name="elective_subjects[]" class="form-control select2" multiple data-placeholder="Select electives...">
                            @foreach($subjects as $s)
                                <option value="{{ $s->id }}">{{ $s->name }} ({{ $s->subject_code }})</option>
                            @endforeach
                        </select>
                    </div>
                    <button type="submit" class="btn btn-info btn-block shadow-sm"><i class="fas fa-save"></i> Create Track</button>
                </form>
            </div>
        </div>
        @endif
    </div>

    <div class="col-md-8">
        <h5 class="text-muted font-weight-bold mb-3 text-uppercase">3. Pathway Structure</h5>
        
        @forelse($pathways as $pathway)
        <div class="card shadow-sm mb-4 border-0">
            <div class="card-header bg-white d-flex justify-content-between align-items-center py-3">
                <div class="d-flex align-items-center">
                    <div class="bg-primary text-white rounded-circle d-flex align-items-center justify-content-center shadow-sm mr-3" style="width: 45px; height: 45px;">
                        <i class="fas fa-route"></i>
                    </div>
                    <div>
                        <h4 class="card-title font-weight-bold text-dark mb-0">{{ $pathway->name }}</h4>
                        @if($pathway->description)
                            <small class="text-muted d-block mt-1">{{ $pathway->description }}</small>
                        @endif
                    </div>
                </div>
                <div class="card-tools">
                    <form method="POST" action="{{ route('school.cbc.pathways.destroy', $pathway) }}" class="d-inline" onsubmit="return confirm('Delete this pathway and all its tracks?')">
                        @csrf @method('DELETE')
                        <button class="btn btn-sm btn-outline-danger rounded-pill"><i class="fas fa-trash"></i> Delete Pathway</button>
                    </form>
                </div>
            </div>
            
            <div class="card-body bg-light p-4">
                @forelse($pathway->tracks as $track)
                <div class="card track-card shadow-sm mb-3">
                    <div class="card-body p-3">
                        <div class="d-flex justify-content-between align-items-center border-bottom pb-2 mb-3">
                            <h5 class="font-weight-bold text-dark mb-0"><i class="fas fa-level-down-alt fa-flip-horizontal text-info mr-2"></i> {{ $track->name }}</h5>
                            <form method="POST" action="{{ route('school.cbc.tracks.destroy', $track) }}" onsubmit="return confirm('Delete this track?')">
                                @csrf @method('DELETE')
                                <button class="btn btn-sm btn-link text-danger p-0"><i class="fas fa-times"></i></button>
                            </form>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-6 border-right">
                                <h6 class="text-muted small font-weight-bold text-uppercase"><i class="fas fa-check-double text-success"></i> Compulsory</h6>
                                <div>
                                    @foreach($track->subjects->where('pivot.is_compulsory', true) as $s)
                                        <span class="badge subject-badge compulsory rounded-pill">{{ $s->name }}</span>
                                    @endforeach
                                    @if($track->subjects->where('pivot.is_compulsory', true)->isEmpty())
                                        <small class="text-muted italic">None assigned</small>
                                    @endif
                                </div>
                            </div>
                            <div class="col-md-6">
                                <h6 class="text-muted small font-weight-bold text-uppercase"><i class="fas fa-list-ul text-secondary"></i> Electives</h6>
                                <div>
                                    @foreach($track->subjects->where('pivot.is_compulsory', false) as $s)
                                        <span class="badge subject-badge elective rounded-pill">{{ $s->name }}</span>
                                    @endforeach
                                    @if($track->subjects->where('pivot.is_compulsory', false)->isEmpty())
                                        <small class="text-muted italic">None assigned</small>
                                    @endif
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                @empty
                    <div class="text-center py-4 text-muted">
                        <i class="fas fa-project-diagram fa-2x mb-2 opacity-50"></i>
                        <p class="mb-0">No specialized tracks defined yet for this pathway.</p>
                    </div>
                @endforelse
            </div>
        </div>
        @empty
        <div class="text-center py-5 bg-white rounded shadow-sm border-0">
            <img src="{{ asset('img/undraw_empty.svg') }}" alt="No Pathways" class="img-fluid mb-4" style="max-height: 150px; opacity: 0.5;">
            <h3 class="text-muted font-weight-light">No Pathways Created</h3>
            <p class="text-muted">Start by creating a broad Pathway (like "STEM") on the left, then you can add specific Tracks inside it.</p>
        </div>
        @endforelse
    </div>
</div>
@stop
