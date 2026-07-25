@extends('adminlte::page')

@section('title', 'Edit Expense Head')

@section('content_header')
<div class="tpl-page-head">
    <h3 class="mb-0">Edit Expense Head</h3>
    <small class="text-muted">Update head details</small>
</div>
@stop

@section('content')
@include('school.partials._alerts')

<div class="row">
<div class="col-lg-7 mb-3">
<div class="tpl-card no-hover tpl-form">
    <div class="tpl-card-head">
        <h5 class="tpl-card-title"><i class="fas fa-tags"></i> Edit Head: {{ $expenseHead->name }}</h5>
    </div>
    <form action="{{ route('school.accounts.expense-heads.update', $expenseHead) }}" method="POST">
        @method('PUT')
        @include('school.accounts.expense-heads._form', ['buttonText' => 'Update Head'])
    </form>
</div>
</div>
<div class="col-lg-5 mb-3">
    <div class="tpl-card no-hover">
        <div class="tpl-card-body">
            <div class="tpl-aside-title"><div class="tpl-ico is-violet"><i class="fas fa-info-circle"></i></div> Renaming a head</div>
            <ul class="tpl-tips">
                <li>Renaming updates the head for <strong>all expense records</strong> already using it.</li>
                <li>A head can't be deleted while expense entries are linked to it.</li>
                <li>Keep names consistent with your accountant's chart of accounts.</li>
            </ul>
        </div>
    </div>
</div>
</div>
@stop
