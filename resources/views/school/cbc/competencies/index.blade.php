@extends('adminlte::page')
@section('title', 'Core Competencies')

@push('css')
<style>
    .competency-card {
        transition: transform 0.2s, box-shadow 0.2s;
        border-radius: 12px;
        border: none;
        overflow: hidden;
    }
    .competency-card:hover {
        transform: translateY(-5px);
        box-shadow: 0 10px 20px rgba(0,0,0,0.1) !important;
    }
    .competency-icon {
        width: 60px;
        height: 60px;
        border-radius: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 24px;
        margin-bottom: 15px;
    }
    .hero-banner {
        background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        border-radius: 15px;
        color: white;
        padding: 30px;
        position: relative;
        overflow: hidden;
    }
    .hero-banner .bg-icon {
        position: absolute;
        right: -20px;
        bottom: -40px;
        font-size: 150px;
        opacity: 0.1;
        transform: rotate(-15deg);
    }
</style>
@endpush

@section('content_header')
    <div class="d-flex justify-content-between align-items-center">
        <h1><i class="fas fa-star text-warning"></i> Core Competencies</h1>
        <a href="{{ route('school.cbc.dashboard') }}" class="btn btn-sm btn-outline-secondary"><i class="fas fa-arrow-left"></i> Back to Dashboard</a>
    </div>
@stop

@section('content')
{{-- Hero Banner for Guidance and Seeding --}}
<div class="hero-banner shadow-lg mb-5">
    <i class="fas fa-lightbulb bg-icon"></i>
    <div class="row align-items-center">
        <div class="col-md-8">
            <h2 class="font-weight-bold mb-3">What are Core Competencies?</h2>
            <p class="lead mb-0">These are the overarching skills and values that students should acquire across all subjects. Examples include <strong>Communication</strong>, <strong>Critical Thinking</strong>, and <strong>Digital Literacy</strong>.</p>
        </div>
        <div class="col-md-4 text-md-right mt-4 mt-md-0">
            <div class="bg-white p-3 rounded shadow-sm text-dark text-left d-inline-block">
                <h6 class="font-weight-bold mb-2 text-primary"><i class="fas fa-magic"></i> Quick Start</h6>
                <p class="small text-muted mb-3">Load standard competencies used in KICD (Kenya) or NERDC (Nigeria) frameworks.</p>
                <form method="POST" action="{{ route('school.cbc.competencies.seed-defaults') }}">
                    @csrf
                    <div class="input-group input-group-sm">
                        <select name="country" class="form-control">
                            <option value="generic">Standard (Global)</option>
                            <option value="ke">Kenya (KICD)</option>
                            <option value="ng">Nigeria (NERDC)</option>
                        </select>
                        <div class="input-group-append">
                            <button type="submit" class="btn btn-primary">Seed Data</button>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<div class="d-flex justify-content-between align-items-center mb-4">
    <h4 class="text-muted font-weight-bold mb-0">Manage Competencies</h4>
    <div>
        <a href="{{ route('school.cbc.competencies.assess-select') }}" class="btn btn-outline-primary shadow-sm rounded-pill px-4 mr-2"><i class="fas fa-clipboard-check"></i> Assess Students</a>
        <button class="btn btn-success shadow-sm rounded-pill px-4" data-toggle="modal" data-target="#addModal"><i class="fas fa-plus"></i> Add Competency</button>
    </div>
</div>

@if($competencies->isEmpty())
    <div class="text-center py-5 bg-white rounded shadow-sm">
        <img src="{{ asset('img/undraw_empty.svg') }}" alt="No Competencies" class="img-fluid mb-4" style="max-height: 150px; opacity: 0.5;">
        <h3 class="text-muted font-weight-light">No competencies found</h3>
        <p class="text-muted">You haven't defined any core competencies yet. Use the Quick Start banner above to load standard ones.</p>
    </div>
@else
    <div class="row">
        @foreach($competencies as $competency)
            <div class="col-md-4 d-flex align-items-stretch">
                <div class="card competency-card shadow-sm w-100 mb-4 bg-white">
                    <div class="card-body position-relative">
                        <div class="d-flex justify-content-between">
                            <div class="competency-icon bg-light text-primary shadow-sm">
                                <i class="{{ $competency->icon ?? 'fas fa-star' }}"></i>
                            </div>
                            <form method="POST" action="{{ route('school.cbc.competencies.destroy', $competency) }}" onsubmit="return confirm('Delete this competency?')">
                                @csrf @method('DELETE')
                                <button class="btn btn-link text-danger p-0" title="Delete"><i class="fas fa-trash-alt"></i></button>
                            </form>
                        </div>
                        <h4 class="font-weight-bold mt-2 text-dark">{{ $competency->name }}</h4>
                        <p class="text-muted mt-3 mb-0" style="font-size: 0.9rem;">
                            {{ $competency->description ?: 'No detailed description provided. This competency serves as a core measurable skill across the curriculum.' }}
                        </p>
                    </div>
                    <div class="card-footer bg-light border-0 text-muted small">
                        Added: {{ $competency->created_at->format('M d, Y') }}
                    </div>
                </div>
            </div>
        @endforeach
    </div>
@endif

{{-- Add Modal --}}
<div class="modal fade" id="addModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow">
            <form method="POST" action="{{ route('school.cbc.competencies.store') }}">
                @csrf
                <div class="modal-header bg-success text-white border-0">
                    <h5 class="modal-title"><i class="fas fa-plus-circle"></i> Add Core Competency</h5>
                    <button type="button" class="close text-white" data-dismiss="modal">&times;</button>
                </div>
                <div class="modal-body p-4">
                    <div class="form-group">
                        <label class="text-muted font-weight-bold">Competency Name <span class="text-danger">*</span></label>
                        <input type="text" name="name" class="form-control form-control-lg bg-light border-0" placeholder="e.g., Critical Thinking" required>
                    </div>
                    <div class="form-group">
                        <label class="text-muted font-weight-bold">Description <span class="text-muted font-weight-normal">(Optional)</span></label>
                        <textarea name="description" class="form-control bg-light border-0" rows="3" placeholder="Briefly describe what this competency entails..."></textarea>
                    </div>
                    <div class="form-group">
                        <label class="text-muted font-weight-bold">Icon Class <span class="text-muted font-weight-normal">(Optional)</span></label>
                        <input type="text" name="icon" class="form-control bg-light border-0" placeholder="e.g., fas fa-brain">
                        <small class="text-muted mt-1 d-block">Uses FontAwesome 5 classes.</small>
                    </div>
                </div>
                <div class="modal-footer border-0 pt-0">
                    <button type="button" class="btn btn-light rounded-pill px-4" data-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-success rounded-pill px-4 shadow-sm">Save Competency</button>
                </div>
            </form>
        </div>
    </div>
</div>
@stop
