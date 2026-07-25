@extends('adminlte::page')
@section('title', 'Edit Postal Record')

@section('content_header')
<div class="tpl-page-head">
    <h3 class="mb-0">Edit Postal Record</h3>
    <small class="text-muted">Update this dispatch record</small>
</div>
@stop

@section('content')
@include('school.partials._alerts')

<div class="tpl-card no-hover tpl-form">
    <div class="tpl-card-head">
        <h5 class="tpl-card-title"><i class="fas fa-mail-bulk"></i> Edit Postal Record</h5>
    </div>
    <form action="{{ route('school.front-office.postal-records.update', $record) }}" method="POST">
        @csrf
        @method('PUT')
        <div class="tpl-card-body">
            <div class="row">
                <div class="col-md-6 form-group">
                    <label>Record Type <span class="text-danger">*</span></label>
                    <select name="type" class="form-control" required>
                        <option value="receive" {{ old('type', $record->type) == 'receive' ? 'selected' : '' }}>Receive</option>
                        <option value="dispatch" {{ old('type', $record->type) == 'dispatch' ? 'selected' : '' }}>Dispatch</option>
                    </select>
                </div>
                <div class="col-md-6 form-group">
                    <label>Date <span class="text-danger">*</span></label>
                    <input type="date" name="date" class="form-control" value="{{ old('date', $record->date) }}" required>
                </div>
                <div class="col-md-6 form-group"><label>From Name <span class="text-danger">*</span></label><input type="text" name="from_name" class="form-control" value="{{ old('from_name', $record->from_name) }}" required></div>
                <div class="col-md-6 form-group"><label>To Name <span class="text-danger">*</span></label><input type="text" name="to_name" class="form-control" value="{{ old('to_name', $record->to_name) }}" required></div>
                <div class="col-12 form-group"><label>To Address <span class="text-danger">*</span></label><textarea name="to_address" class="form-control" rows="2" required>{{ old('to_address', $record->to_address) }}</textarea></div>
                <div class="col-md-6 form-group"><label>Reference Number</label><input type="text" name="reference_number" class="form-control" value="{{ old('reference_number', $record->reference_number) }}"></div>
                <div class="col-md-12 form-group mb-0"><label>Notes</label><textarea name="notes" class="form-control" rows="3">{{ old('notes', $record->notes) }}</textarea></div>
            </div>
        </div>
        <div class="tpl-card-foot">
            <a href="{{ route('school.front-office.postal-records.index') }}" class="btn tpl-btn-ghost">Cancel</a>
            <button type="submit" class="btn tpl-btn-primary"><i class="fas fa-save mr-1"></i> Update Record</button>
        </div>
    </form>
</div>
@stop
