@extends('adminlte::page')

@section('title', 'Accounts Guide')

@section('content_header')@stop

@section('css')
<style>
    .gd-card { background:#fff; border-radius:12px; border:1px solid #eae7e1; box-shadow:0 2px 5px rgba(0,0,0,0.04); margin-bottom:20px; padding:24px; }
    .gd-card h4 { font-weight:700; color:#0f172a; font-size:1.05rem; margin-bottom:12px; }
    .gd-card h4 i { margin-right:8px; color:#0284c7; }
    .gd-step { display:flex; gap:14px; margin-bottom:14px; }
    .gd-num { flex:0 0 30px; height:30px; border-radius:50%; background:#0f172a; color:#fff; display:flex; align-items:center; justify-content:center; font-weight:700; font-size:0.85rem; }
    .gd-step p { margin:0; color:#475569; font-size:0.9rem; }
    .gd-step strong { color:#0f172a; }
    .gd-pill { display:inline-block; background:#f1f5f9; color:#334155; border-radius:6px; padding:2px 8px; font-size:0.8rem; font-family:monospace; }
</style>
@stop

@section('content')
@include('school.accounts.partials.header', ['activeTab' => 'guide'])

<div class="row">
    <div class="col-lg-7">
        <div class="gd-card">
            <h4><i class="fas fa-magic"></i> What happens automatically</h4>
            <p class="text-muted mb-3">You keep using the normal Fee, Income and Expense screens. Behind the scenes, every transaction is recorded as a proper double-entry voucher in the General Ledger — no extra work for you.</p>
            <div class="gd-step"><div class="gd-num">1</div><p><strong>Collect a fee</strong> → a <span class="gd-pill">Receipt</span> voucher is posted: Cash/Bank is debited, Fee Income credited, fines and discounts handled correctly.</p></div>
            <div class="gd-step"><div class="gd-num">2</div><p><strong>Record an income</strong> → a <span class="gd-pill">Receipt</span> voucher: Cash/Bank debited, the income head credited.</p></div>
            <div class="gd-step"><div class="gd-num">3</div><p><strong>Record an expense</strong> → a <span class="gd-pill">Payment</span> voucher: the expense head debited, Cash/Bank credited.</p></div>
            <div class="gd-step"><div class="gd-num">4</div><p><strong>Revert / edit / delete</strong> → the matching voucher is automatically reversed, so your ledgers always stay correct.</p></div>
        </div>

        <div class="gd-card">
            <h4><i class="fas fa-user-tie"></i> Handing books to your accountant / CA</h4>
            <p class="text-muted">When your CA needs the books, use <strong>Tally Export</strong> to download an import-ready file of all vouchers and ledgers. No more manual re-entry — one click feeds Tally perfectly.</p>
        </div>
    </div>

    <div class="col-lg-5">
        <div class="gd-card">
            <h4><i class="fas fa-compass"></i> Where things live</h4>
            <div class="gd-step"><div class="gd-num"><i class="fas fa-tachometer-alt"></i></div><p><strong>Dashboard</strong> — today's collection, monthly money flow, cash &amp; bank position.</p></div>
            <div class="gd-step"><div class="gd-num"><i class="fas fa-book"></i></div><p><strong>Day Book</strong> — every transaction for a day or range, with running totals. Filter by Cash or a specific bank.</p></div>
            <div class="gd-step"><div class="gd-num"><i class="fas fa-sitemap"></i></div><p><strong>Chart of Accounts</strong> — your Tally-style account groups and ledgers with live balances.</p></div>
            <div class="gd-step"><div class="gd-num"><i class="fas fa-university"></i></div><p><strong>Bank Accounts</strong> — each cash/bank account and its statement.</p></div>
        </div>

        <div class="gd-card" style="background:#f0f9ff; border-color:#bae6fd;">
            <h4><i class="fas fa-lightbulb"></i> Good to know</h4>
            <p class="text-muted mb-0">Opening balances are carried in from your existing cash/bank accounts, and the books always balance (Debits = Credits). Historical transactions before the upgrade remain available in your existing Finance reports.</p>
        </div>
    </div>
</div>
@stop
