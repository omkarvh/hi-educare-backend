@extends('adminlte::page')

@section('title', 'Edit Document')

@section('content_header')
@stop

@section('content')
    @include('school.compliance._styles')
    @include('school.partials._alerts')

    <div class="d-flex flex-wrap align-items-center justify-content-between tpl-page-head">
        <div><h3 class="mb-0"><i class="fas fa-pen mr-2"></i>Edit Document</h3></div>
        <div class="tpl-head-actions">
            <a href="{{ route('school.compliance.documents.index', ['owner_type' => $document->owner_type]) }}" class="btn tpl-btn-ghost"><i class="fas fa-arrow-left mr-1"></i> Back</a>
        </div>
    </div>

    <form method="POST" action="{{ route('school.compliance.documents.update', $document) }}" enctype="multipart/form-data" class="tpl-form">
        @csrf
        @method('PUT')
        <div class="tpl-card no-hover mb-3">
            <div class="tpl-card-body">
                @include('school.compliance.documents._form', ['isEdit' => true])
            </div>
        </div>
        <button class="btn tpl-btn-primary"><i class="fas fa-save mr-1"></i> Update Document</button>
    </form>
@stop
