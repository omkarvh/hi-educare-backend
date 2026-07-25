@extends('adminlte::page')
@section('title', 'Add Fee Group')
@section('content_header')
<div class="d-flex justify-content-between align-items-center">
    <h3>Add New Fee Group</h3>
    <button type="button" class="btn btn-outline-info bg-white shadow-sm" data-toggle="modal" data-target="#guideModal">
        <i class="fas fa-question-circle mr-1 text-info"></i> How do Fee Groups work?
    </button>
</div>
@stop

@section('content')
<div class="card card-outline card-primary shadow-sm">
    <div class="card-header border-bottom-0 pb-0">
        <h3 class="card-title text-primary font-weight-bold"><i class="fas fa-layer-group mr-2"></i> Configure Group</h3>
    </div>
    <form action="{{ route('school.fee-groups.store') }}" method="POST">
        @csrf
        <div class="card-body pt-3">
            <div class="row">
                <div class="col-md-6">
                    <div class="form-group">
                        <label for="name">Group Name <span class="text-danger">*</span></label>
                        @if($currentSession)
                        <div class="input-group">
                            <input type="text" name="name" class="form-control form-control-lg" id="name" placeholder="e.g. Tuition Fees {{ $currentSession->name }}" value="{{ isset($cloneFeeGroup) ? $cloneFeeGroup->name . ' - Copy' : old('name') }}" required>
                            <div class="input-group-append">
                                <button class="btn btn-outline-info" type="button" id="append-session-btn" title="Append current session name">
                                    <i class="fas fa-calendar-plus"></i> + {{ $currentSession->name }}
                                </button>
                            </div>
                        </div>
                        <small class="text-info mt-1 d-block"><i class="fas fa-lightbulb"></i> <strong>Tip:</strong> Click the button or type the session year in the name to keep fees organized across years.</small>
                        @else
                        <input type="text" name="name" class="form-control form-control-lg" id="name" placeholder="e.g. Nursery Complete Package 2026" value="{{ isset($cloneFeeGroup) ? $cloneFeeGroup->name . ' - Copy' : old('name') }}" required>
                        <small class="text-warning mt-1 d-block"><i class="fas fa-exclamation-circle"></i> No active session found. Add the year manually to avoid confusion later.</small>
                        @endif
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="form-group">
                        <label for="description">Description <span class="text-muted font-weight-normal">(Optional)</span></label>
                        <textarea name="description" id="description" class="form-control" rows="2" placeholder="Internal notes...">{{ isset($cloneFeeGroup) ? $cloneFeeGroup->description : old('description') }}</textarea>
                        @if($currentSession)
                        <small class="text-muted">Active Session: <span class="badge badge-success">{{ $currentSession->name }}</span></small>
                        @endif
                    </div>
                </div>
            </div>

            {{-- Session Naming Best Practice --}}
            <div class="callout callout-info bg-light border-left-info py-2 px-3 mb-3" style="border-left: 4px solid #17a2b8 !important;">
                <div class="d-flex align-items-start">
                    <i class="fas fa-info-circle text-info mt-1 mr-2" style="font-size: 1.2em;"></i>
                    <div>
                        <strong class="text-dark">Why include the session year in the group name?</strong>
                        <p class="text-muted small mb-0 mt-1">
                            When students are <strong>promoted</strong> from Class 1 to Class 2, their old fees stay on their ledger.
                            If you name groups like <em>"Tuition Fees"</em>, you won't know which year's fees are pending.
                            Naming them <em>"Tuition Fees {{ $currentSession->name ?? '2026-2027' }}"</em> makes it instantly clear.
                        </p>
                    </div>
                </div>
            </div>
            
            <hr class="mt-2 mb-4">
            
            <h4 class="text-dark font-weight-bold mb-3"><i class="fas fa-tags text-success mr-2"></i> Assign Fee Types to this Group</h4>
            <div class="table-responsive">
                <table class="table table-bordered table-striped">
                    <thead class="bg-light">
                        <tr>
                            <th width="20%">Fee Type</th>
                            <th width="15%">Amount ({{ school_currency_symbol(Auth::user()->school ?? null) }})</th>
                            <th width="15%">Due Date</th>
                            <th width="15%">Demand Date</th>
                            <th width="15%">Fine Type</th>
                            <th width="12%">Fine Amount</th>
                            <th width="8%" class="text-center">Action</th>
                        </tr>
                    </thead>
                    <tbody id="fee-rows">
                        @if(isset($cloneFeeGroup) && $cloneFeeGroup->feeTypes->count() > 0)
                            @foreach($cloneFeeGroup->feeTypes as $index => $assignedType)
                            <tr>
                                <td>
                                    <select name="fees[{{ $index }}][fee_type_id]" class="form-control" required>
                                        @foreach($feeTypes as $type)
                                            <option value="{{ $type->id }}" {{ $assignedType->id == $type->id ? 'selected' : '' }}>{{ $type->name }}</option>
                                        @endforeach
                                    </select>
                                </td>
                                <td><input type="number" name="fees[{{ $index }}][amount]" class="form-control" value="{{ $assignedType->pivot->amount }}" required></td>
                                <td><input type="date" name="fees[{{ $index }}][due_date]" class="form-control" value="{{ $assignedType->pivot->due_date }}" required></td>
                                <td><input type="date" name="fees[{{ $index }}][demand_date]" class="form-control" value="{{ $assignedType->pivot->demand_date }}"></td>
                                <td>
                                    <select name="fees[{{ $index }}][fine_type]" class="form-control">
                                        <option value="none" {{ $assignedType->pivot->fine_type == 'none' ? 'selected' : '' }}>None</option>
                                        <option value="fixed" {{ $assignedType->pivot->fine_type == 'fixed' ? 'selected' : '' }}>Fixed</option>
                                        <option value="percentage" {{ $assignedType->pivot->fine_type == 'percentage' ? 'selected' : '' }}>Percentage</option>
                                    </select>
                                </td>
                                <td><input type="number" name="fees[{{ $index }}][fine_amount]" class="form-control" value="{{ $assignedType->pivot->fine_amount }}"></td>
                                <td><button class="btn btn-danger remove-row">Remove</button></td>
                            </tr>
                            @endforeach
                        @endif
                    </tbody>
                </table>
            </div>
            <button type="button" class="btn btn-sm btn-outline-success mt-2 font-weight-bold shadow-sm" id="add-fee-row">
                <i class="fas fa-plus-circle mr-1"></i> Add Another Row
            </button>
        </div>
        <div class="card-footer bg-white text-right">
            <button type="submit" class="btn btn-primary btn-lg shadow-sm px-5"><i class="fas fa-save mr-2"></i> Create Fee Group</button>
        </div>
    </form>
</div>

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
                        Create a group called <strong>"Class 1 Monthly Fees {{ $currentSession->name ?? '2026-2027' }}"</strong>. Add 12 rows inside it — one per month. Each with its own due date.
                        <br><span class="text-info"><i class="fas fa-star"></i> Adding the session year makes it clear during collections!</span>
                    </div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="card border-success shadow-sm h-100">
                    <div class="card-header bg-white border-bottom-0 pb-0">
                        <h6 class="font-weight-bold text-success"><i class="fas fa-boxes mr-1"></i> Scenario 2: Term-wise</h6>
                    </div>
                    <div class="card-body pt-2 text-sm">
                        Create a group called <strong>"Term 1 Package {{ $currentSession->name ?? '2026-2027' }}"</strong>. Add rows for "Tuition", "Books", and "Transport". Assign it once, and all 3 charges attach to the student.
                    </div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="card border-warning shadow-sm h-100">
                    <div class="card-header bg-white border-bottom-0 pb-0">
                        <h6 class="font-weight-bold text-warning"><i class="fas fa-ticket-alt mr-1"></i> Scenario 3: Custom</h6>
                    </div>
                    <div class="card-body pt-2 text-sm">
                        Create a group called <strong>"Annual Picnic {{ now()->year }}"</strong>. Add 1 row ("Trip Fee") — {{ school_currency_symbol(Auth::user()->school ?? null) }}500. Assign only to students going on the trip!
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
        <button type="button" class="btn btn-secondary px-5 shadow-sm" data-dismiss="modal">I Understand</button>
      </div>
    </div>
  </div>
</div>
@stop

@section('js')
<script>
    $(document).ready(function () {
        let row_number = {{ isset($cloneFeeGroup) ? $cloneFeeGroup->feeTypes->count() : 0 }};
        $("#add-fee-row").click(function(e){
            e.preventDefault();
            let new_row_number = row_number++;
            let row = `
                <tr>
                    <td>
                        <select name="fees[${new_row_number}][fee_type_id]" class="form-control" required>
                            <option value="">-- Select --</option>
                            @foreach($feeTypes as $type)
                                <option value="{{ $type->id }}">{{ $type->name }}</option>
                            @endforeach
                        </select>
                    </td>
                    <td><input type="number" name="fees[${new_row_number}][amount]" class="form-control" required></td>
                    <td><input type="date" name="fees[${new_row_number}][due_date]" class="form-control" required></td>
                    <td><input type="date" name="fees[${new_row_number}][demand_date]" class="form-control" ></td>
                    <td>
                        <select name="fees[${new_row_number}][fine_type]" class="form-control">
                            <option value="none">None</option>
                            <option value="fixed">Fixed</option>
                            <option value="percentage">Percentage</option>
                        </select>
                    </td>
                    <td><input type="number" name="fees[${new_row_number}][fine_amount]" class="form-control" value="0"></td>
                    <td><button class="btn btn-danger remove-row">Remove</button></td>
                </tr>`;
            $('#fee-rows').append(row);
        });

        $(document).on('click', '.remove-row', function(e) {
            e.preventDefault();
            $(this).closest('tr').remove();
        });

        // Auto-append session name to group name
        $('#append-session-btn').on('click', function() {
            var nameInput = $('#name');
            var sessionName = '{{ $currentSession->name ?? '' }}';
            var currentVal = nameInput.val().trim();
            
            // Don't append if already contains the session name
            if (currentVal.indexOf(sessionName) !== -1) {
                return;
            }
            
            if (currentVal.length > 0) {
                nameInput.val(currentVal + ' ' + sessionName);
            } else {
                nameInput.val(sessionName);
            }
            nameInput.focus();
        });
    });
</script>
@stop