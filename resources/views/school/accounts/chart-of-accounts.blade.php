@extends('adminlte::page')

@section('title', 'Chart of Accounts')

@section('content_header')@stop

@section('css')
<style>
    .coa-card { background:#fff; border-radius:12px; border:1px solid #eae7e1; box-shadow:0 2px 5px rgba(0,0,0,0.04); margin-bottom:20px; }
    .coa-nature { font-size:1rem; font-weight:700; color:#0f172a; padding:14px 20px; border-bottom:1px solid #e2e8f0; display:flex; align-items:center; }
    .coa-nature i { margin-right:10px; }
    .coa-asset { color:#0284c7; } .coa-liability { color:#e11d48; } .coa-equity { color:#7c3aed; }
    .coa-income { color:#059669; } .coa-expense { color:#d97706; }
    .coa-group { padding:8px 20px 8px 24px; font-weight:600; color:#334155; font-size:0.9rem; background:#f8fafc; border-bottom:1px solid #f1f5f9; }
    .coa-ledger { display:flex; justify-content:space-between; align-items:center; padding:8px 20px 8px 44px; border-bottom:1px solid #f4f4f5; font-size:0.88rem; color:#475569; }
    .coa-ledger:hover { background:#fafafa; }
    .coa-ledger .code { color:#94a3b8; font-size:0.75rem; font-family:monospace; margin-left:8px; }
    .coa-sys { font-size:0.65rem; background:var(--tpl-primary-soft); color:var(--tpl-primary-deep); padding:1px 6px; border-radius:10px; margin-left:6px; }
    .coa-bal { font-family:monospace; font-weight:600; color:#0f172a; }
</style>
@stop

@section('content')
@include('school.accounts.partials.header', ['activeTab' => 'coa'])

<p class="text-muted mb-3"><i class="fas fa-info-circle mr-1"></i> Your books are organised into Tally-compatible groups. System accounts (tagged) are used by automatic posting and cannot be removed.</p>

@php
    $natureIcon = ['asset'=>'fa-coins','liability'=>'fa-file-invoice-dollar','equity'=>'fa-landmark','income'=>'fa-arrow-down','expense'=>'fa-arrow-up'];
@endphp

<div class="row">
@foreach($natureLabels as $nature => $label)
    @php $natureRoots = $roots->where('nature', $nature); @endphp
    @if($natureRoots->isNotEmpty())
    <div class="col-lg-6">
        <div class="coa-card">
            <div class="coa-nature coa-{{ $nature }}"><i class="fas {{ $natureIcon[$nature] ?? 'fa-folder' }}"></i> {{ $label }}</div>
            @foreach($natureRoots as $root)
                <div class="coa-group">{{ $root->name }}</div>
                @foreach($root->ledgerAccounts as $ledger)
                    @include('school.accounts.partials._coa-ledger', ['ledger' => $ledger, 'currency' => $currency])
                @endforeach
                @foreach($root->children as $child)
                    <div class="coa-group" style="padding-left:34px;">{{ $child->name }}</div>
                    @foreach($child->ledgerAccounts as $ledger)
                        @include('school.accounts.partials._coa-ledger', ['ledger' => $ledger, 'currency' => $currency])
                    @endforeach
                @endforeach
            @endforeach
        </div>
    </div>
    @endif
@endforeach
</div>
@stop
