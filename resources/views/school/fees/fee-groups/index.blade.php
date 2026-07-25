@extends('adminlte::page')
@section('title', 'Fee Groups')
@section('plugins.Datatables', true)
@section('content_header')@stop
@section('content')
@include('school.fees.partials.header', ['activeTab' => 'fee-groups'])
@include('school.partials._alerts')

<h3 class="mb-3 text-dark font-weight-bold">Fee Groups</h3>

<div class="d-flex flex-wrap justify-content-end align-items-center mb-3" style="gap: 8px;">
    <button type="button" class="btn tpl-btn-ghost" data-toggle="modal" data-target="#guideModal">
        <i class="fas fa-question-circle mr-1"></i> How it works
    </button>
    <a href="{{ route('school.fee-groups.create') }}" class="btn tpl-btn-primary">
        <i class="fas fa-plus mr-1"></i> Add New Fee Group
    </a>
</div>

<table id="fees" class="table tpl-table" style="width:100%">
    <thead>
        <tr>
            <th class="tpl-td-num">#</th>
            <th>Name</th>
            <th>Fee Types &amp; Details</th>
            <th class="text-right">Total Amount ({{ school_currency_symbol(Auth::user()->school ?? null) }})</th>
            <th class="text-right">Actions</th>
        </tr>
    </thead>
    <tbody>
        @forelse ($feeGroups as $group)
        <tr>
            <td class="tpl-td-num">{{ $loop->iteration }}</td>
            <td class="align-middle acc-name">{{ $group->name }}</td>
            <td>
                <ul class="list-unstyled mb-0 fg-details">
                    @foreach($group->feeTypes as $feeType)
                    <li class="{{ !$loop->last ? 'fg-item-divider mb-2 pb-2' : '' }}">
                        <strong>{{ $feeType->name }}:</strong> {{ school_currency_symbol(Auth::user()->school ?? null) }}{{ number_format($feeType->pivot->amount, 2) }}<br>
                        <small class="text-muted">
                            <i class="far fa-clock"></i> Due: {{ \Carbon\Carbon::parse($feeType->pivot->due_date)->format('d" "M", "Y') }}
                            @if($feeType->pivot->demand_date)
                            | <i class="far fa-calendar-check"></i> Demand: {{ \Carbon\Carbon::parse($feeType->pivot->demand_date)->format('d" "M", "Y') }}
                            @endif
                            @if(strtolower($feeType->pivot->fine_type) !== 'none')
                            | <i class="fas fa-exclamation-circle text-warning"></i> Fine: {{ ucfirst($feeType->pivot->fine_type) }} ({{ school_currency_symbol(Auth::user()->school ?? null) }}{{ number_format($feeType->pivot->fine_amount, 2) }})
                            @else
                            | Fine: None
                            @endif
                        </small>
                    </li>
                    @endforeach
                </ul>
            </td>
            <td class="align-middle text-right text-nowrap fg-total">{{ school_currency_symbol(Auth::user()->school ?? null) }}{{ number_format($group->feeTypes->sum('pivot.amount'), 2) }}</td>
            <td class="align-middle text-right text-nowrap">
                <a href="{{ route('school.fee-groups.clone', $group->id) }}" class="tpl-icon-btn" title="Clone group"><i class="fas fa-copy"></i></a>
                <a href="{{ route('school.fee-groups.edit', $group->id) }}" class="tpl-icon-btn" title="Edit group"><i class="fas fa-pen"></i></a>
                <form action="{{ route('school.fee-groups.destroy', $group->id) }}" method="POST" class="d-inline m-0" onsubmit="return confirm('Are you sure?')">
                    @csrf @method('DELETE')
                    <button type="submit" class="tpl-icon-btn is-danger" title="Delete group"><i class="fas fa-trash"></i></button>
                </form>
            </td>
        </tr>
        @empty
        <tr>
            <td colspan="5">
                <div class="tpl-empty">
                    <div class="tpl-empty-ico"><i class="fas fa-folder-open"></i></div>
                    <div class="tpl-empty-title">No fee groups yet</div>
                    <div class="tpl-empty-sub">Create one to get started.</div>
                </div>
            </td>
        </tr>
        @endforelse
    </tbody>
</table>

<!-- Guidance Modal -->
<div class="modal fade" id="guideModal" tabindex="-1" role="dialog" aria-hidden="true">
  <div class="modal-dialog modal-lg" role="document">
    <div class="modal-content shadow-lg border-0">
      <div class="modal-header bg-info text-white">
        <h5 class="modal-title font-weight-bold"><i class="fas fa-book-open mr-2"></i> Understanding Fee Groups</h5>
        <button type="button" class="close text-white" data-dismiss="modal" aria-label="Close">
          <span aria-hidden="true">&times;</span>
        </button>
      </div>
      <div class="modal-body bg-light p-4">

        <p class="lead text-dark">A <strong>Fee Group</strong> is a master package. You bundle several distinct <strong>Fee Types</strong> into one single group so you can assign them all to a student at the exact same time.</p>

        <div class="row mt-4">
            <div class="col-md-4">
                <div class="card border-primary shadow-sm h-100">
                    <div class="card-header bg-white border-bottom-0 pb-0">
                        <h6 class="font-weight-bold text-primary"><i class="fas fa-calendar-alt mr-1"></i> Scenario 1: Monthly</h6>
                    </div>
                    <div class="card-body pt-2 text-sm">
                        Create a group called <strong>"Class 1 Monthly Fees"</strong>. Add 12 rows inside it. Attach "Jan Tuition", "Feb Tuition", etc., each with its own specific due date for that month.
                    </div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="card border-success shadow-sm h-100">
                    <div class="card-header bg-white border-bottom-0 pb-0">
                        <h6 class="font-weight-bold text-success"><i class="fas fa-boxes mr-1"></i> Scenario 2: Term-wise</h6>
                    </div>
                    <div class="card-body pt-2 text-sm">
                        Create a group called <strong>"Term 1 Package"</strong>. Add rows for "Term 1 Tuition", "Books", and "Transport". Assign it once, and all 3 charges attach to the student.
                    </div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="card border-warning shadow-sm h-100">
                    <div class="card-header bg-white border-bottom-0 pb-0">
                        <h6 class="font-weight-bold text-warning"><i class="fas fa-ticket-alt mr-1"></i> Scenario 3: Custom</h6>
                    </div>
                    <div class="card-body pt-2 text-sm">
                        Create a group called <strong>"Annual Picnic 2026"</strong>. Add exactly 1 row ("Trip Fee") with an amount of {{ school_currency_symbol(Auth::user()->school ?? null) }}500. Assign this group only to the students going on the trip!
                    </div>
                </div>
            </div>
        </div>

        <div class="alert alert-danger shadow-sm mt-4 border-left-danger" style="border-left-width: 4px;">
            <h6 class="font-weight-bold mb-1"><i class="fas fa-exclamation-triangle"></i> Important Note for Due Dates</h6>
            <small>Whatever <strong>Due Date</strong> you set on these rows here will dictate when late fines begin calculating. Ensure they are completely accurate before saving!</small>
        </div>

      </div>
      <div class="modal-footer pb-3 border-top-0 d-flex justify-content-center">
        <button type="button" class="btn tpl-btn-primary px-5" data-dismiss="modal">I Understand</button>
      </div>
    </div>
  </div>
</div>
@stop

@section('css')
<style>
    .acc-name { font-weight: 600; color: var(--tpl-text); }
    .fg-total { font-weight: 700; color: var(--tpl-green); }
    .fg-item-divider { border-bottom: 1px solid var(--tpl-divider); }
    .fg-details li strong { color: var(--tpl-text); }
</style>
@stop

@section('js')
<script>
    $(document).ready(function() {
        tplDataTable('#fees', {
            tplTitle: '<i class="fas fa-layer-group"></i> Fee Groups',
            tplView: { key: 'school-fee-groups' },
            columnDefs: [
                { targets: 0, orderable: false, searchable: false, className: 'tpl-td-num' },
                { targets: 2, orderable: false },
                { targets: -1, orderable: false, searchable: false }
            ],
            order: [[1, 'asc']],
            language: { searchPlaceholder: 'Search fee groups…' }
        });
    });
</script>
@stop
