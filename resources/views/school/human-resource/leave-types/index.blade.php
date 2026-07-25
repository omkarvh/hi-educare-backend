@extends('adminlte::page')

@section('title', 'Leave Types')

{{-- Enable the Datatables plugin --}}
@section('plugins.Datatables', true)

@section('content_header')@stop

@section('content')
    @include('school.human-resource.partials.header', ['activeTab' => 'leave-types'])
    @include('school.partials._alerts')

    <div class="d-flex flex-wrap justify-content-end align-items-center mb-3" style="gap: 8px;">
        <a href="{{ route('school.leave-types.create') }}" class="btn tpl-btn-primary"><i class="fas fa-plus mr-1"></i> Add New Leave Type</a>
    </div>

    <table id="leave-types-table" class="table tpl-table" style="width:100%">
        <thead>
            <tr>
                <th class="tpl-td-num">#</th>
                <th>Name</th>
                <th>Type</th>
                <th class="text-center">Yearly Quota</th>
                <th>Accrual Frequency</th>
                <th>Carry Forward</th>
                <th>Description</th>
                <th>Actions</th>
            </tr>
        </thead>
        <tbody>
        @foreach ($leaveTypes as $type)
            <tr>
                <td class="tpl-td-num">{{ $loop->iteration }}</td>
                <td><strong>{{ $type->name }}</strong></td>
                <td>
                    @if($type->is_paid)
                        <span class="tpl-chip is-green"><i class="fas fa-money-bill-wave mr-1"></i>Paid</span>
                    @else
                        <span class="tpl-chip is-muted"><i class="fas fa-exclamation-circle mr-1"></i>Unpaid (LOP)</span>
                    @endif
                </td>
                <td class="text-center font-weight-bold">{{ number_format((float) $type->default_yearly_quota, 1) }} Days</td>
                <td>
                    @if($type->accrual_frequency === 'accrued_monthly_pro_rata')
                        <span class="tpl-chip is-indigo">Monthly Pro-Rata</span>
                    @else
                        <span class="tpl-chip is-blue">Fully Granted</span>
                    @endif
                </td>
                <td>
                    @if($type->enable_carry_forward)
                        <span class="text-success font-weight-bold">
                            <i class="fas fa-check mr-1"></i>Yes
                            @if($type->max_carry_forward_days !== null)
                                (Max: {{ number_format((float) $type->max_carry_forward_days, 1) }} Days)
                            @else
                                (Unlimited)
                            @endif
                        </span>
                    @else
                        <span class="text-muted"><i class="fas fa-times mr-1"></i>No</span>
                    @endif
                </td>
                <td>{{ $type->description }}</td>
                <td class="text-nowrap">
                    <a href="{{ route('school.leave-types.edit', $type->id) }}" class="tpl-icon-btn" title="Edit"><i class="fas fa-pen"></i></a>
                    <form action="{{ route('school.leave-types.destroy', $type->id) }}" method="POST" class="d-inline">
                        @csrf @method('DELETE')
                        <button type="submit" class="tpl-icon-btn is-danger" title="Delete" onclick="return confirm('Are you sure?')"><i class="fas fa-trash"></i></button>
                    </form>
                </td>
            </tr>
        @endforeach
        </tbody>
    </table>
@stop

@section('js')
<script>
$(document).ready(function() {
    tplDataTable('#leave-types-table', {
        tplTitle: '<i class="fas fa-list-ul"></i> All Leave Types',
        columnDefs: [
            { targets: 0, className: 'tpl-td-num', orderable: false, searchable: false }
        ],
        autoWidth: false,
        responsive: true,
        language: { searchPlaceholder: 'Search leave types…' }
    });
});
</script>
@stop
