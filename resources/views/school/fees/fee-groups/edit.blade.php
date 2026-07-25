@extends('adminlte::page')
@section('title', 'Edit Fee Group')
@section('content_header')<h3>Edit Fee Group</h3>@stop
@section('content')
<div class="card card-primary">
    <form action="{{ route('school.fee-groups.update', $feeGroup->id) }}" method="POST">
        @csrf
        @method('PUT')
        <div class="card-body">
            <div class="alert alert-info alert-dismissible shadow-sm border-left-info">
                <button type="button" class="close" data-dismiss="alert" aria-hidden="true">×</button>
                <h5><i class="icon fas fa-info-circle"></i> Important Note</h5>
                <p class="mb-0">
                    Modifying this fee group structure (amounts, dates, or types) will <strong>only reflect for future student assignments</strong>. 
                    It does <strong>not</strong> automatically update fees for students who have already been assigned this group.
                </p>
            </div>

            <div class="form-group">
                <label for="name">Group Name <span class="text-danger">*</span></label>
                <input type="text" name="name" class="form-control" id="name" value="{{ $feeGroup->name }}" required>
            </div>
            <div class="form-group">
                <label for="description">Description</label>
                <textarea name="description" id="description" class="form-control" rows="3">{{ $feeGroup->description }}</textarea>
            </div>
            <hr>
            <h4>Assign Fees</h4>
            <table class="table table-bordered">
                <thead>
                    <tr>
                        <th>Fee Type</th>
                        <th>Amount</th>
                        <th>Due Date</th>
                        <th>Demand Date</th>
                        <th>Fine Type</th>
                        <th>Fine Amount</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody id="fee-rows">
                    @foreach($feeGroup->feeTypes as $index => $assignedType)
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
                </tbody>
            </table>
            <button type="button" class="btn btn-success mt-2" id="add-fee-row">Add Fee Row</button>
        </div>
        <div class="card-footer">
            <button type="submit" class="btn btn-primary">Update Fee Group</button>
        </div>
    </form>
</div>
@stop

@section('js')
<script>
    $(document).ready(function () {
        let row_number = {{ $feeGroup->feeTypes->count() }};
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
    });
</script>
@stop