@extends('adminlte::page')
@section('title', 'Fee Types')
@section('plugins.Datatables', true)
@section('content_header')@stop

@section('content')
@include('school.fees.partials.header', ['activeTab' => 'fee-types'])
@include('school.partials._alerts')

<div class="d-flex flex-wrap justify-content-end align-items-center mb-3" style="gap: 8px;">
    <button type="button" class="btn tpl-btn-ghost" data-toggle="modal" data-target="#guideModal">
        <i class="fas fa-question-circle mr-1"></i> How Fee Types Work
    </button>
    <a href="{{ route('school.fee-types.bulk.create') }}" class="btn tpl-btn-ghost" title="Bulk Import">
        <i class="fas fa-upload mr-1"></i> Import
    </a>
    <a href="{{ route('school.fee-types.bulk.export') }}" class="btn tpl-btn-ghost" title="Export CSV Template">
        <i class="fas fa-file-csv mr-1"></i> Export Template
    </a>
    <a href="{{ route('school.fee-types.create') }}" class="btn tpl-btn-primary">
        <i class="fas fa-plus mr-1"></i> Add New Fee Type
    </a>
</div>

<table id="fees-type" class="table tpl-table" style="width:100%">
    <thead>
        <tr>
            <th class="tpl-td-num">#</th>
            <th>Name</th>
            <th>Fee Code</th>
            <th>Description</th>
            <th class="text-right">Actions</th>
        </tr>
    </thead>
    <tbody>
        @forelse ($feeTypes as $feeType)
        <tr>
            <td class="tpl-td-num">{{ $loop->iteration }}</td>
            <td class="acc-name">{{ $feeType->name }}</td>
            <td>
                @if($feeType->fee_code)
                    <span class="tpl-chip is-indigo">{{ $feeType->fee_code }}</span>
                @else
                    <span class="text-muted">N/A</span>
                @endif
            </td>
            <td class="text-muted">{{ $feeType->description ?: '—' }}</td>
            <td class="text-right text-nowrap">
                <a href="{{ route('school.fee-types.edit', $feeType->id) }}" class="tpl-icon-btn" title="Edit fee type">
                    <i class="fas fa-pen"></i>
                </a>
                <form action="{{ route('school.fee-types.destroy', $feeType->id) }}" method="POST" class="d-inline m-0" onsubmit="return confirm('Are you sure you want to delete this fee type? It must not be attached to any receipts.');">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="tpl-icon-btn is-danger" title="Delete fee type">
                        <i class="fas fa-trash"></i>
                    </button>
                </form>
            </td>
        </tr>
        @empty
        <tr>
            <td colspan="5">
                <div class="tpl-empty">
                    <div class="tpl-empty-ico"><i class="fas fa-folder-open"></i></div>
                    <div class="tpl-empty-title">No fee types yet</div>
                    <div class="tpl-empty-sub">Create one to get started.</div>
                </div>
            </td>
        </tr>
        @endforelse
    </tbody>
</table>

<!-- Documentation Modal -->
<div class="modal fade" id="guideModal" tabindex="-1" role="dialog" aria-hidden="true">
  <div class="modal-dialog modal-lg" role="document">
    <div class="modal-content shadow-lg border-0">
      <div class="modal-header bg-dark text-white">
        <h5 class="modal-title font-weight-bold"><i class="fas fa-tags text-info mr-2"></i> Understanding Fee Types</h5>
        <button type="button" class="close text-white" data-dismiss="modal" aria-label="Close">
          <span aria-hidden="true">&times;</span>
        </button>
      </div>
      <div class="modal-body bg-light p-4">

        <p class="lead text-dark mb-4">A <strong>Fee Type</strong> is the absolute fundamental building block of your financial system. Consider it the atomic "Ledger Head" for all accounting operations.</p>

        <div class="row">
            <div class="col-md-6 mb-3">
                <div class="card border-primary shadow-sm h-100">
                    <div class="card-body">
                        <h6 class="font-weight-bold text-primary border-bottom pb-2"><i class="fas fa-money-bill-wave mr-2"></i> Why are there no amounts?</h6>
                        <p class="text-sm mb-0 text-muted">You will immediately notice there is no specific field for entering a monetary amount ({{ platform_currency_symbol() }}) here. This is intentional architecture! A Fee Type strictly defines the <em>Name</em> of the charge (e.g., "Term 1 Tuition" or "Sports Transport"). The actual monetary amount is dynamically attached to it exclusively when you bundle it into a master <strong>Fee Group</strong> later.</p>
                    </div>
                </div>
            </div>
            <div class="col-md-6 mb-3">
                <div class="card border-info shadow-sm h-100">
                    <div class="card-body">
                        <h6 class="font-weight-bold text-info border-bottom pb-2"><i class="fas fa-barcode mr-2"></i> The Importance of Fee Codes</h6>
                        <p class="text-sm mb-0 text-muted">Always assign a short, recognizable <strong>Fee Code</strong> (e.g., "TUI" for Tuition, "SPRT" for Sports Package). This code is absolutely critical. It acts as the backbone for backend financial filters, CSV bulk exports, and integrations with external accounting software.</p>
                    </div>
                </div>
            </div>
        </div>

        <div class="card border-danger shadow-sm mt-2">
            <div class="card-body bg-white">
                <h6 class="font-weight-bold text-danger border-bottom pb-2"><i class="fas fa-trash-alt mr-2"></i> Crucial Deletion Protocol</h6>
                <p class="text-sm mb-0 text-dark">
                    Yes, you can confidently delete a newly created Fee Type if you entered a typo.
                    <br><br>
                    <strong>HOWEVER:</strong> If that Fee Type has <em>ever</em> been bundled into an active Fee Group or successfully processed inside a paid parent receipt, the system permanently locks the deletion toggle. Our architecture forces this to preserve flawless, auditable historical ledger accuracy. You cannot delete a Fee Type with active financial history.
                </p>
            </div>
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
</style>
@stop

@section('js')
<script>
    $(document).ready(function() {
        tplDataTable('#fees-type', {
            tplTitle: '<i class="fas fa-tags"></i> Fee Types',
            tplView: { key: 'school-fee-types' },
            columnDefs: [
                { targets: 0, orderable: false, searchable: false, className: 'tpl-td-num' },
                { targets: -1, orderable: false, searchable: false }
            ],
            order: [[1, 'asc']],
            language: { searchPlaceholder: 'Search fee types…' }
        });
    });
</script>
@stop
