@extends('adminlte::page')

@section('title', 'New Audit Session')

@section('content_header')@stop

@section('content')
@include('school.asset.partials.header', ['activeTab' => 'audits'])

@if($errors->any())<div class="alert alert-danger"><ul class="mb-0">@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul></div>@endif

<div class="row justify-content-center">
    <div class="col-lg-7">
        <div class="card card-outline card-indigo">
            <div class="card-header"><h3 class="card-title"><i class="fas fa-clipboard-check mr-1"></i> Start a Physical Verification</h3></div>
            <form action="{{ route('school.assets.audits.store') }}" method="POST">
                @csrf
                <div class="card-body">
                    <div class="form-group">
                        <label>Title <span class="text-danger">*</span></label>
                        <input type="text" name="title" class="form-control" required value="{{ old('title') }}" placeholder="e.g. Q2 Lab block verification">
                    </div>
                    <div class="form-group">
                        <label>Scope <span class="text-danger">*</span></label>
                        <select name="scope" id="scope" class="form-control" required>
                            <option value="all">All assets</option>
                            <option value="category">By category</option>
                            <option value="location">By location</option>
                        </select>
                    </div>
                    <div class="form-group scope-category" style="display:none;">
                        <label>Category</label>
                        <select name="asset_category_id" class="form-control">
                            <option value="">— Select —</option>
                            @foreach($categories as $c)<option value="{{ $c->id }}">{{ $c->name }}</option>@endforeach
                        </select>
                    </div>
                    <div class="form-group scope-location" style="display:none;">
                        <label>Location</label>
                        <select name="location" class="form-control">
                            <option value="">— Select —</option>
                            @foreach($locations as $loc)<option value="{{ $loc }}">{{ $loc }}</option>@endforeach
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Notes</label>
                        <textarea name="notes" class="form-control" rows="2" maxlength="1000">{{ old('notes') }}</textarea>
                    </div>
                    <p class="text-muted small mb-0"><i class="fas fa-info-circle mr-1"></i> A verification line will be created for every matching asset (snapshotting its expected location &amp; holder). Disposed assets are excluded.</p>
                </div>
                <div class="card-footer d-flex justify-content-between">
                    <a href="{{ route('school.assets.audits.index') }}" class="btn btn-secondary">Cancel</a>
                    <button class="btn btn-ast-primary"><i class="fas fa-play mr-1"></i> Start Session</button>
                </div>
            </form>
        </div>
    </div>
</div>
@stop

@section('js')
<script>
(function () {
    var scope = document.getElementById('scope');
    function t() {
        document.querySelector('.scope-category').style.display = (scope.value === 'category') ? '' : 'none';
        document.querySelector('.scope-location').style.display = (scope.value === 'location') ? '' : 'none';
    }
    scope.addEventListener('change', t); t();
})();
</script>
@stop
