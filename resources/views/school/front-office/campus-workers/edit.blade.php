@extends('adminlte::page')

@section('title', 'Edit Campus Worker')

@section('content_header')
<div class="tpl-page-head d-flex justify-content-between align-items-center flex-wrap">
    <div>
        <h3 class="mb-0">{{ $worker->name }}</h3>
        <small class="text-muted">{{ $worker->worker_code }} · {{ $worker->categoryLabel() }}</small>
    </div>
    <span class="badge badge-{{ $worker->stateColor() }} p-2">{{ $worker->stateLabel() }}</span>
</div>
@stop

@section('content')
@include('school.partials._alerts')

<div class="tpl-card no-hover tpl-form">
    <div class="tpl-card-head">
        <h5 class="tpl-card-title"><i class="fas fa-hard-hat"></i> Worker Details</h5>
    </div>
    <form action="{{ route('school.front-office.campus-workers.update', $worker) }}" method="POST" enctype="multipart/form-data">
        @csrf
        @method('PUT')
        @include('school.front-office.campus-workers._form', ['worker' => $worker, 'categories' => $categories])
        <div class="tpl-card-foot">
            <a href="{{ route('school.front-office.campus-workers.index') }}" class="btn tpl-btn-ghost">Cancel</a>
            <a href="{{ route('school.front-office.campus-workers.badge', $worker) }}" target="_blank" class="btn tpl-btn-ghost">
                <i class="fas fa-id-badge mr-1"></i> Print badge
            </a>
            <button type="submit" class="btn tpl-btn-primary"><i class="fas fa-save mr-1"></i> Save Changes</button>
        </div>
    </form>
</div>
@stop
