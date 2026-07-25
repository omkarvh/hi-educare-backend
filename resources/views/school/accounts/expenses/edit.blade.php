@extends('adminlte::page')

@section('title', 'Edit Expense Record')

@section('content_header')
<div class="tpl-page-head">
    <h3 class="mb-0">Edit Expense Record</h3>
    <small class="text-muted">Update this expense entry</small>
</div>
@stop

@section('content')
@include('school.partials._alerts')

<div class="row">
<div class="col-lg-8 mb-3">
<div class="tpl-card no-hover tpl-form">
    <div class="tpl-card-head">
        <h5 class="tpl-card-title"><i class="fas fa-arrow-up"></i> Edit Expense: {{ $expense->name }}</h5>
    </div>
    <form action="{{ route('school.accounts.expenses.update', $expense) }}" method="POST" enctype="multipart/form-data">
        @method('PUT')
        @include('school.accounts.expenses._form', ['buttonText' => 'Update Record'])
    </form>
</div>
</div>
<div class="col-lg-4 mb-3">
    <div class="tpl-card no-hover">
        <div class="tpl-card-body">
            <div class="tpl-aside-title"><div class="tpl-ico is-violet"><i class="fas fa-info-circle"></i></div> Editing expense</div>
            <ul class="tpl-tips">
                <li>Changing the <strong>amount or head</strong> updates your reports and ledgers instantly.</li>
                <li>Uploading a new attachment <strong>replaces</strong> the previous file.</li>
                <li>Leave the attachment blank to keep the existing one.</li>
            </ul>
        </div>
    </div>
</div>
</div>
@stop
