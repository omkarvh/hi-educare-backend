@extends('adminlte::page')

@section('title', 'Create Expense Head')

@section('content_header')
<div class="tpl-page-head">
    <h3 class="mb-0">Create New Expense Head</h3>
    <small class="text-muted">Group expense records under a category</small>
</div>
@stop

@section('content')
@include('school.partials._alerts')

<div class="row">
<div class="col-lg-7 mb-3">
<div class="tpl-card no-hover tpl-form">
    <div class="tpl-card-head">
        <h5 class="tpl-card-title"><i class="fas fa-tags"></i> New Expense Head</h5>
    </div>
    <form action="{{ route('school.accounts.expense-heads.store') }}" method="POST">
        @include('school.accounts.expense-heads._form', ['buttonText' => 'Create Head'])
    </form>
</div>
</div>
<div class="col-lg-5 mb-3">
    <div class="tpl-card no-hover">
        <div class="tpl-card-body">
            <div class="tpl-aside-title"><div class="tpl-ico is-violet"><i class="fas fa-lightbulb"></i></div> About expense heads</div>
            <ul class="tpl-tips">
                <li>Heads <strong>group your expenses</strong> for cleaner reports and ledgers.</li>
                <li>Typical values: <strong>Salaries, Utilities, Maintenance, Supplies</strong>.</li>
                <li>Once created, pick a head when recording an expense entry.</li>
            </ul>
        </div>
    </div>
</div>
</div>
@stop
