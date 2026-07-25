@extends('adminlte::page')
@section('title', 'Appraisal Cycles')

@section('content_header')@stop

@section('content')
@include('school.human-resource.partials.header', ['activeTab' => 'appraisal-cycles'])
@include('school.partials._alerts')

<div class="d-flex flex-wrap justify-content-between align-items-center mb-3" style="gap: 8px;">
    <h4 class="m-0 text-dark font-weight-bold">Appraisal Cycles</h4>
    <button class="btn tpl-btn-primary" data-toggle="modal" data-target="#cycleModal" onclick="resetCycleForm()">
        <i class="fas fa-plus mr-1"></i> New Cycle
    </button>
</div>

<div class="tpl-card">
    <div class="tpl-card-head">
        <div class="tpl-card-title"><i class="fas fa-calendar-check"></i> Review Windows</div>
    </div>
    <div class="tpl-card-body">
        @if($cycles->isEmpty())
            <div class="tpl-empty">
                <div class="tpl-empty-ico"><i class="fas fa-calendar-check"></i></div>
                <div class="tpl-empty-title">No appraisal cycles yet. Create one (e.g. "2026 Annual Review").</div>
            </div>
        @else
        <table class="table tpl-table tpl-table-stack" style="width:100%">
            <thead>
                <tr>
                    <th class="tpl-td-num">#</th>
                    <th>Name</th>
                    <th>Window</th>
                    <th class="text-center">Status</th>
                    <th class="text-center">Appraisals</th>
                    <th class="text-right">Actions</th>
                </tr>
            </thead>
            <tbody>
                @foreach($cycles as $cycle)
                <tr>
                    <td class="tpl-td-num">{{ $loop->iteration }}</td>
                    <td class="tpl-cell-primary" data-th="Name">{{ $cycle->name }}</td>
                    <td data-th="Window">{{ optional($cycle->start_date)->format('d M Y') ?? '—' }} – {{ optional($cycle->end_date)->format('d M Y') ?? '—' }}</td>
                    <td class="text-center" data-th="Status">
                        @php $chip = ['draft' => 'is-muted', 'open' => 'is-green', 'closed' => 'is-indigo'][$cycle->status] ?? 'is-muted'; @endphp
                        <span class="tpl-chip {{ $chip }}">{{ \App\Models\AppraisalCycle::STATUSES[$cycle->status] ?? ucfirst($cycle->status) }}</span>
                    </td>
                    <td class="text-center" data-th="Appraisals">
                        <a href="{{ route('school.appraisals.index', ['cycle_id' => $cycle->id]) }}">{{ $cycle->appraisals_count }}</a>
                    </td>
                    <td class="text-right tpl-cell-actions text-nowrap">
                        <a href="{{ route('school.appraisals.index', ['cycle_id' => $cycle->id]) }}" class="tpl-icon-btn" title="Manage appraisals"><i class="fas fa-users"></i></a>
                        <button type="button" class="tpl-icon-btn" title="Edit" data-toggle="modal" data-target="#cycleModal" onclick='editCycle(@json($cycle))'><i class="fas fa-pen"></i></button>
                        <form action="{{ route('school.appraisal-cycles.destroy', $cycle) }}" method="POST" class="d-inline">
                            @csrf @method('DELETE')
                            <button class="tpl-icon-btn is-danger" title="Delete" onclick="return confirm('Delete this cycle and its appraisals?')"><i class="fas fa-trash"></i></button>
                        </form>
                    </td>
                </tr>
                @endforeach
            </tbody>
        </table>
        @endif
    </div>
</div>

<div class="modal fade" id="cycleModal" tabindex="-1" role="dialog">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <form id="cycleForm" method="POST">
                @csrf
                <input type="hidden" name="_method" id="cycleMethod" value="POST">
                <div class="modal-header tpl-modal-head">
                    <h5 class="modal-title" id="cycleModalTitle">New Cycle</h5>
                    <button type="button" class="close" data-dismiss="modal">&times;</button>
                </div>
                <div class="modal-body tpl-form">
                    <div class="form-group"><label>Cycle Name <span class="text-danger">*</span></label><input type="text" name="name" id="cy_name" class="form-control" placeholder="2026 Annual Review" required></div>
                    <div class="row">
                        <div class="form-group col-md-6"><label>Start Date</label><input type="date" name="start_date" id="cy_start" class="form-control"></div>
                        <div class="form-group col-md-6"><label>End Date</label><input type="date" name="end_date" id="cy_end" class="form-control"></div>
                    </div>
                    <div class="form-group"><label>Status <span class="text-danger">*</span></label>
                        <select name="status" id="cy_status" class="form-control" required>
                            @foreach(\App\Models\AppraisalCycle::STATUSES as $val => $label)
                            <option value="{{ $val }}">{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn tpl-btn-ghost" data-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn tpl-btn-primary">Save</button>
                </div>
            </form>
        </div>
    </div>
</div>
@stop

@section('js')
<script>
    const cycleStoreUrl = "{{ route('school.appraisal-cycles.store') }}";
    function resetCycleForm() {
        const f = document.getElementById('cycleForm');
        f.reset();
        f.action = cycleStoreUrl;
        document.getElementById('cycleMethod').value = 'POST';
        document.getElementById('cycleModalTitle').innerText = 'New Cycle';
    }
    function editCycle(c) {
        const f = document.getElementById('cycleForm');
        f.action = "{{ url('school/appraisal-cycles') }}/" + c.id;
        document.getElementById('cycleMethod').value = 'PUT';
        document.getElementById('cycleModalTitle').innerText = 'Edit Cycle';
        document.getElementById('cy_name').value = c.name ?? '';
        document.getElementById('cy_start').value = c.start_date ? c.start_date.substring(0,10) : '';
        document.getElementById('cy_end').value = c.end_date ? c.end_date.substring(0,10) : '';
        document.getElementById('cy_status').value = c.status ?? 'draft';
    }
</script>
@stop
