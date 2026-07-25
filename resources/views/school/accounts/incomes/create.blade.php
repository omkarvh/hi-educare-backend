@extends('adminlte::page')

@section('title', 'Record New Income')

@section('content_header')
<div class="tpl-page-head">
    <h3 class="mb-0">Record New Income</h3>
    <small class="text-muted">Log money received into the school books</small>
</div>
@stop

@section('content')
@include('school.partials._alerts')

<div class="row">
<div class="col-lg-8 mb-3">
<div class="tpl-card no-hover tpl-form">
    <div class="tpl-card-head">
        <h5 class="tpl-card-title"><i class="fas fa-arrow-down"></i> New Income Record</h5>
    </div>
    <form action="{{ route('school.accounts.incomes.store') }}" method="POST" enctype="multipart/form-data">
        @include('school.accounts.incomes._form', ['buttonText' => 'Record Income'])
    </form>
</div>
</div>
<div class="col-lg-4 mb-3">
    <div class="tpl-card no-hover">
        <div class="tpl-card-body">
            <div class="tpl-aside-title"><div class="tpl-ico is-violet"><i class="fas fa-info-circle"></i></div> Recording income</div>
            <ul class="tpl-tips">
                <li>Pick the right <strong>Income Head</strong> — it drives your reports and ledgers.</li>
                <li>Link a <strong>Bank Account</strong> if the money was deposited; leave blank for cash.</li>
                <li>Attach the receipt or invoice to keep your books <strong>audit-ready</strong>.</li>
            </ul>
        </div>
    </div>
</div>
</div>
@stop
