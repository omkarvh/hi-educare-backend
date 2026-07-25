@extends('adminlte::page')
@section('title', 'Appraisal Criteria')

@section('content_header')@stop

@section('content')
@include('school.human-resource.partials.header', ['activeTab' => 'appraisal-criteria'])
@include('school.partials._alerts')

<div class="d-flex flex-wrap justify-content-between align-items-center mb-3" style="gap: 8px;">
    <h4 class="m-0 text-dark font-weight-bold">Appraisal Criteria</h4>
    <button class="btn tpl-btn-primary" data-toggle="modal" data-target="#criterionModal" onclick="resetCriterionForm()">
        <i class="fas fa-plus mr-1"></i> Add Criterion
    </button>
</div>

<div class="tpl-card">
    <div class="tpl-card-head">
        <div class="tpl-card-title"><i class="fas fa-tasks"></i> Rubric Items</div>
    </div>
    <div class="tpl-card-body">
        @if($criteria->isEmpty())
            <div class="tpl-empty">
                <div class="tpl-empty-ico"><i class="fas fa-tasks"></i></div>
                <div class="tpl-empty-title">No criteria yet. Add rubric items like "Punctuality", "Lesson Quality", "Teamwork".</div>
            </div>
        @else
        <table class="table tpl-table tpl-table-stack" style="width:100%">
            <thead>
                <tr>
                    <th class="tpl-td-num">#</th>
                    <th>Name</th>
                    <th>Category</th>
                    <th class="text-center">Weight</th>
                    <th class="text-center">Max Score</th>
                    <th class="text-center">Active</th>
                    <th class="text-right">Actions</th>
                </tr>
            </thead>
            <tbody>
                @foreach($criteria as $c)
                <tr>
                    <td class="tpl-td-num">{{ $c->sort_order }}</td>
                    <td class="tpl-cell-primary" data-th="Name">{{ $c->name }}<div class="text-muted small">{{ \Illuminate\Support\Str::limit($c->description, 60) }}</div></td>
                    <td data-th="Category">{{ $c->category ?? '—' }}</td>
                    <td class="text-center" data-th="Weight">{{ rtrim(rtrim(number_format($c->weight, 2), '0'), '.') }}</td>
                    <td class="text-center" data-th="Max Score">{{ $c->max_score }}</td>
                    <td class="text-center" data-th="Active">
                        <span class="tpl-chip {{ $c->is_active ? 'is-green' : 'is-muted' }}">{{ $c->is_active ? 'Active' : 'Inactive' }}</span>
                    </td>
                    <td class="text-right tpl-cell-actions text-nowrap">
                        <button type="button" class="tpl-icon-btn" title="Edit"
                            data-toggle="modal" data-target="#criterionModal"
                            onclick='editCriterion(@json($c))'><i class="fas fa-pen"></i></button>
                        <form action="{{ route('school.appraisal-criteria.destroy', $c) }}" method="POST" class="d-inline">
                            @csrf @method('DELETE')
                            <button class="tpl-icon-btn is-danger" title="Delete" onclick="return confirm('Delete this criterion?')"><i class="fas fa-trash"></i></button>
                        </form>
                    </td>
                </tr>
                @endforeach
            </tbody>
        </table>
        @endif
    </div>
</div>

<div class="modal fade" id="criterionModal" tabindex="-1" role="dialog">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <form id="criterionForm" method="POST">
                @csrf
                <input type="hidden" name="_method" id="criterionMethod" value="POST">
                <div class="modal-header tpl-modal-head">
                    <h5 class="modal-title" id="criterionModalTitle">Add Criterion</h5>
                    <button type="button" class="close" data-dismiss="modal">&times;</button>
                </div>
                <div class="modal-body tpl-form">
                    <div class="form-group"><label>Name <span class="text-danger">*</span></label><input type="text" name="name" id="c_name" class="form-control" required></div>
                    <div class="form-group"><label>Description</label><textarea name="description" id="c_description" class="form-control" rows="2"></textarea></div>
                    <div class="row">
                        <div class="form-group col-md-6"><label>Category</label><input type="text" name="category" id="c_category" class="form-control" placeholder="e.g. Teaching"></div>
                        <div class="form-group col-md-6"><label>Sort Order</label><input type="number" name="sort_order" id="c_sort_order" class="form-control" value="0" min="0"></div>
                    </div>
                    <div class="row">
                        <div class="form-group col-md-6"><label>Weight <span class="text-danger">*</span></label><input type="number" step="0.1" min="0.1" name="weight" id="c_weight" class="form-control" value="1" required></div>
                        <div class="form-group col-md-6"><label>Max Score <span class="text-danger">*</span></label><input type="number" min="1" name="max_score" id="c_max_score" class="form-control" value="5" required></div>
                    </div>
                    <div class="form-group">
                        <div class="custom-control custom-switch">
                            <input type="checkbox" class="custom-control-input" name="is_active" id="c_is_active" value="1" checked>
                            <label class="custom-control-label" for="c_is_active">Active (included when generating appraisals)</label>
                        </div>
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
    const storeUrl = "{{ route('school.appraisal-criteria.store') }}";
    function resetCriterionForm() {
        const f = document.getElementById('criterionForm');
        f.reset();
        f.action = storeUrl;
        document.getElementById('criterionMethod').value = 'POST';
        document.getElementById('criterionModalTitle').innerText = 'Add Criterion';
        document.getElementById('c_is_active').checked = true;
    }
    function editCriterion(c) {
        const f = document.getElementById('criterionForm');
        f.action = "{{ url('school/appraisal-criteria') }}/" + c.id;
        document.getElementById('criterionMethod').value = 'PUT';
        document.getElementById('criterionModalTitle').innerText = 'Edit Criterion';
        document.getElementById('c_name').value = c.name ?? '';
        document.getElementById('c_description').value = c.description ?? '';
        document.getElementById('c_category').value = c.category ?? '';
        document.getElementById('c_sort_order').value = c.sort_order ?? 0;
        document.getElementById('c_weight').value = c.weight ?? 1;
        document.getElementById('c_max_score').value = c.max_score ?? 5;
        document.getElementById('c_is_active').checked = !!c.is_active;
    }
</script>
@stop
