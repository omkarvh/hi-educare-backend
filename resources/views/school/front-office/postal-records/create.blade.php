@extends('adminlte::page')
@section('title', 'Add Postal Record')

@section('content_header')
<div class="tpl-page-head">
    <h3 class="mb-0">Add Postal Record</h3>
    <small class="text-muted">Log an incoming or outgoing dispatch</small>
</div>
@stop

@section('content')
@include('school.partials._alerts')

<div class="tpl-card no-hover tpl-form">
    <div class="tpl-card-head">
        <h5 class="tpl-card-title"><i class="fas fa-mail-bulk"></i> New Postal Record</h5>
    </div>
    <form action="{{ route('school.front-office.postal-records.store') }}" method="POST">
        @csrf
        <div class="tpl-card-body">
            <div class="row">
                <div class="col-md-6 form-group">
                    <label>Record Type <span class="text-danger">*</span></label>
                    <select name="type" class="form-control" required>
                        <option value="receive" {{ old('type') == 'receive' ? 'selected' : '' }}>Receive</option>
                        <option value="dispatch" {{ old('type') == 'dispatch' ? 'selected' : '' }}>Dispatch</option>
                    </select>
                </div>
                <div class="col-md-6 form-group">
                    <label>Date <span class="text-danger">*</span></label>
                    <input type="date" name="date" class="form-control" value="{{ old('date', now()->format('Y-m-d')) }}" required>
                </div>
                <div class="col-md-6 form-group">
                    <label>From Name <span class="text-danger">*</span></label>
                    <input type="text" name="from_name" class="form-control" value="{{ old('from_name') }}" required>
                </div>
                <div class="col-md-6 form-group">
                    <label>To Name <span class="text-danger">*</span></label>
                    <input type="text" name="to_name" class="form-control" value="{{ old('to_name') }}" required>
                </div>
                <div class="col-12 form-group">
                    <label>To Address <span class="text-danger">*</span></label>
                    <textarea name="to_address" class="form-control" rows="2" required>{{ old('to_address') }}</textarea>
                </div>
                <div class="col-md-6 form-group">
                    <label>Reference Number</label>
                    <input type="text" name="reference_number" class="form-control" value="{{ old('reference_number') }}">
                </div>
                 <div class="col-md-12 form-group mb-0">
                    <label>Notes</label>
                    <textarea name="notes" class="form-control" rows="3">{{ old('notes') }}</textarea>
                </div>
            </div>
        </div>
        <div class="tpl-card-foot">
            <a href="{{ route('school.front-office.postal-records.index') }}" class="btn tpl-btn-ghost">Cancel</a>
            <button type="submit" class="btn tpl-btn-primary"><i class="fas fa-save mr-1"></i> Save Record</button>
        </div>
    </form>
</div>
@stop
