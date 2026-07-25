@extends('adminlte::page')
@section('title', 'Add New Role')
@section('content_header')<h3>Add New Role</h3>@stop
@section('content')
<form method="POST" action="{{ route('school.roles.store') }}">
    <div class="tpl-card">
        <div class="tpl-card-head">
            <div class="tpl-card-title"><i class="fas fa-user-shield"></i> New Role</div>
        </div>
        <div class="tpl-card-body tpl-form">
            @include('school.roles._form')
        </div>
    </div>
</form>
@stop
