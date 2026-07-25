@extends('adminlte::page')
@section('title', 'Strand: ' . $strand->name)

@section('content_header')
    <h1><i class="fas fa-stream"></i> {{ $strand->name }} <small class="text-muted">{{ $strand->subject->name }}</small></h1>
@stop

@section('content')
<div class="row">
    <div class="col-md-8">
        <div class="card">
            <div class="card-header"><h3 class="card-title">Sub-Strands</h3></div>
            <div class="card-body p-0">
                <table class="table table-striped">
                    <thead><tr><th>Name</th><th>Learning Outcome</th><th>Lvl 4 (Exceeding)</th><th>Lvl 3 (Meeting)</th><th>Lvl 2 (Approaching)</th><th>Lvl 1 (Below)</th></tr></thead>
                    <tbody>
                        @forelse($strand->subStrands as $sub)
                        <tr>
                            <td><strong>{{ $sub->name }}</strong></td>
                            <td>{{ $sub->learning_outcome }}</td>
                            <td><small class="text-success">{{ $sub->rubric_4 }}</small></td>
                            <td><small class="text-info">{{ $sub->rubric_3 }}</small></td>
                            <td><small class="text-warning">{{ $sub->rubric_2 }}</small></td>
                            <td><small class="text-danger">{{ $sub->rubric_1 }}</small></td>
                        </tr>
                        @empty
                        <tr><td colspan="6" class="text-center text-muted">No sub-strands.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="col-md-4">
        <div class="card card-success card-outline">
            <div class="card-header"><h3 class="card-title"><i class="fas fa-plus"></i> Add Sub-Strand</h3></div>
            <div class="card-body">
                <form method="POST" action="{{ route('school.cbc.strands.add-sub-strand', $strand) }}">
                    @csrf
                    <div class="form-group">
                        <label>Sub-Strand Name <span class="text-danger">*</span></label>
                        <input type="text" name="name" class="form-control" required>
                    </div>
                    <div class="form-group">
                        <label>Learning Outcome</label>
                        <textarea name="learning_outcome" class="form-control" rows="2"></textarea>
                    </div>
                    <div class="form-group">
                        <label>Level 4 — Exceeding Expectation</label>
                        <input type="text" name="rubric_4" class="form-control" placeholder="Descriptor">
                    </div>
                    <div class="form-group">
                        <label>Level 3 — Meeting Expectation</label>
                        <input type="text" name="rubric_3" class="form-control" placeholder="Descriptor">
                    </div>
                    <div class="form-group">
                        <label>Level 2 — Approaching Expectation</label>
                        <input type="text" name="rubric_2" class="form-control" placeholder="Descriptor">
                    </div>
                    <div class="form-group">
                        <label>Level 1 — Below Expectation</label>
                        <input type="text" name="rubric_1" class="form-control" placeholder="Descriptor">
                    </div>
                    <button type="submit" class="btn btn-success btn-block"><i class="fas fa-save"></i> Add Sub-Strand</button>
                </form>
            </div>
        </div>
    </div>
</div>
@stop
