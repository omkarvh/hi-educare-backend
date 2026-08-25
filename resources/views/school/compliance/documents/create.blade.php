@extends('adminlte::page')

@section('title', 'Add Document')

@section('content_header')
@stop

@section('content')
    @include('school.compliance._styles')
    @include('school.partials._alerts')

    <div class="d-flex flex-wrap align-items-center justify-content-between tpl-page-head">
        <div><h3 class="mb-0"><i class="fas fa-plus mr-2"></i>Add Document</h3></div>
        <div class="tpl-head-actions">
            <a href="{{ route('school.compliance.documents.index', ['owner_type' => $ownerType]) }}" class="btn tpl-btn-ghost"><i class="fas fa-arrow-left mr-1"></i> Back</a>
        </div>
    </div>

    <form method="POST" action="{{ route('school.compliance.documents.store') }}" enctype="multipart/form-data" class="tpl-form">
        @csrf
        <div class="tpl-card no-hover mb-3">
            <div class="tpl-card-body">
                @include('school.compliance.documents._form', ['isEdit' => false])
            </div>
        </div>
        <button class="btn tpl-btn-primary"><i class="fas fa-save mr-1"></i> Save Document</button>
    </form>
@stop
