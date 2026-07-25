@extends('adminlte::page')

@section('title', 'Bulk Fee Entry')

@section('content_header')@stop

@section('content')
@include('school.fees.partials.header', ['activeTab' => 'carry-forward'])
@include('school.partials._alerts')

<h3 class="mb-3 text-dark font-weight-bold">Bulk Fee Entry / Carry Forward</h3>

{{-- Criteria --}}
<div class="tpl-card no-hover tpl-form tpl-filter mb-3">
    <form method="GET" action="{{ route('school.fees-carry-forward.index') }}">
        <div class="tpl-card-body">
            <div class="row align-items-end">
                <div class="col-md-4 form-group">
                    <label for="class_id">@term('class') <span class="text-danger">*</span></label>
                    <select name="class_id" id="class_id" class="form-control" required>
                        <option value="">Select @term('class')</option>
                        @foreach($classes as $class)
                            <option value="{{ $class->id }}" {{ request('class_id') == $class->id ? 'selected' : '' }}>{{ $class->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-4 form-group">
                    <label for="section_id">@term('section') <span class="text-danger">*</span></label>
                    <select name="section_id" id="section_id" class="form-control" required>
                        <option value="">Select @term('section')</option>
                    </select>
                </div>
                <div class="col-md-4 form-group">
                    <label for="fee_group_id">Fee Group <span class="text-danger">*</span></label>
                    <select name="fee_group_id" id="fee_group_id" class="form-control" required>
                        <option value="">Select Fee Group</option>
                        @foreach($feeGroups as $group)
                            <option value="{{ $group->id }}" {{ request('fee_group_id') == $group->id ? 'selected' : '' }}>{{ $group->name }}</option>
                        @endforeach
                    </select>
                </div>
            </div>
            <div class="mt-2">
                <button type="submit" class="btn tpl-btn-primary"><i class="fas fa-search mr-1"></i> Search</button>
            </div>
        </div>
    </form>
</div>

@if(isset($students) && $students->isNotEmpty())
    <div class="tpl-card no-hover">
        <div class="tpl-card-head">
            <h5 class="tpl-card-title"><i class="fas fa-layer-group"></i> {{ $selectedFeeGroup->name }}</h5>
            @if($targetFeeType)
            <span class="tpl-chip is-red">Due Date: {{ \Carbon\Carbon::parse($targetFeeType->pivot->due_date)->format('m/d/Y') }}</span>
            @endif
        </div>
        <form action="{{ route('school.fees-carry-forward.store') }}" method="POST" class="tpl-form">
            @csrf
            <input type="hidden" name="fee_group_id" value="{{ $selectedFeeGroup->id }}">
            <div class="table-responsive">
                <table class="table tpl-table mb-0">
                    <thead>
                        <tr>
                            <th class="tpl-td-num">#</th>
                            <th>Student Name</th>
                            <th>Admission No</th>
                            <th>Roll Number</th>
                            <th>Father Name</th>
                            <th style="width: 15%;" class="text-right">{{ $targetFeeType->name ?? 'Balance' }} ({{ config('school.currency_symbol') }})</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($students as $student)
                            @php
                                $itemAmount = 0;
                                $studentFee = $student->studentFees->first();
                                if ($studentFee && $studentFee->items->isNotEmpty()) {
                                    $itemAmount = $studentFee->items->first()->amount;
                                }
                            @endphp
                            <tr>
                                <td class="tpl-td-num">{{ $loop->iteration }}</td>
                                <td class="acc-name">{{ $student->full_name }}</td>
                                <td>{{ $student->admission_no }}</td>
                                <td>{{ $student->roll_no }}</td>
                                <td>{{ $student->father_name }}</td>
                                <td>
                                    <input type="number" step="0.01" name="balances[{{ $student->id }}]" class="form-control form-control-sm text-right" value="{{ old('balances.' . $student->id, number_format($itemAmount, 2, '.', '')) }}">
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <div class="tpl-card-foot">
                <button type="submit" class="btn tpl-btn-primary"><i class="fas fa-save mr-1"></i> Save</button>
            </div>
        </form>
    </div>
@elseif(request()->has('class_id'))
    <div class="tpl-banner is-warning">
        <i class="fas fa-exclamation-triangle"></i> No students found for the selected criteria.
    </div>
@endif
@stop

@section('css')
<style>
    .acc-name { font-weight: 600; color: var(--tpl-text); }
</style>
@stop

@section('js')
<script>
$(document).ready(function() {
    function fetchSections(classId, selectedSectionId = null) {
        if (!classId) {
            $('#section_id').html('<option value="">Select @term('section')</option>');
            return;
        }
        $.ajax({
            url: '{{ url("school/get-sections") }}/' + classId,
            type: 'GET',
            dataType: 'json',
            success: function(data) {
                let sectionSelect = $('#section_id');
                sectionSelect.html('<option value="">Select @term('section')</option>');
                $.each(data, function(key, value) {
                    sectionSelect.append('<option value="' + value.id + '">' + value.name + '</option>');
                });
                if (selectedSectionId) {
                    sectionSelect.val(selectedSectionId);
                }
            }
        });
    }

    $('#class_id').on('change', function() {
        fetchSections($(this).val());
    });

    let initialClassId = $('#class_id').val();
    if (initialClassId) {
        fetchSections(initialClassId, '{{ request("section_id") }}');
    }
});
</script>
@stop
