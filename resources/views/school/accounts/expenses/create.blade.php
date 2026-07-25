@extends('adminlte::page')

@section('title', 'Record New Expense')

@section('content_header')
<div class="tpl-page-head">
    <h3 class="mb-0">Record New Expense</h3>
    <small class="text-muted">Log money spent from the school books</small>
</div>
@stop

@section('content')
@include('school.partials._alerts')

<div class="row">
<div class="col-lg-8 mb-3">
<div class="tpl-card no-hover tpl-form">
    <div class="tpl-card-head">
        <h5 class="tpl-card-title"><i class="fas fa-arrow-up"></i> New Expense Record</h5>
    </div>
    <form action="{{ route('school.accounts.expenses.store') }}" method="POST" enctype="multipart/form-data">
        @include('school.accounts.expenses._form', ['buttonText' => 'Record Expense'])
    </form>
</div>
</div>
<div class="col-lg-4 mb-3">
    <div class="tpl-card no-hover">
        <div class="tpl-card-body">
            <div class="tpl-aside-title"><div class="tpl-ico is-violet"><i class="fas fa-info-circle"></i></div> Recording expense</div>
            <ul class="tpl-tips">
                <li>Pick the right <strong>Expense Head</strong> — it drives your reports and ledgers.</li>
                <li>Link a <strong>Bank Account</strong> if paid from the bank; leave blank for cash.</li>
                <li>Attach the bill or invoice to keep your books <strong>audit-ready</strong>.</li>
            </ul>
        </div>
    </div>
</div>
</div>
@stop
