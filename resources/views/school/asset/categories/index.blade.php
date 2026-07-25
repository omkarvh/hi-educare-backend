@extends('adminlte::page')

@section('title', 'Asset Categories')

@section('content_header')@stop

@section('content')
@include('school.asset.partials.header', ['activeTab' => 'categories'])

@if(session('success'))
    <div class="alert alert-success alert-dismissible"><button type="button" class="close" data-dismiss="alert">&times;</button>{{ session('success') }}</div>
@endif
@if(session('error'))
    <div class="alert alert-danger alert-dismissible"><button type="button" class="close" data-dismiss="alert">&times;</button>{{ session('error') }}</div>
@endif
@if($errors->any())
    <div class="alert alert-danger alert-dismissible"><button type="button" class="close" data-dismiss="alert">&times;</button>
        <ul class="mb-0">@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul>
    </div>
@endif

<div class="card">
    <div class="card-header d-flex justify-content-between align-items-center">
        <h3 class="card-title">All Categories</h3>
        <button class="btn btn-sm btn-ast-primary" data-toggle="modal" data-target="#addCategoryModal">
            <i class="fas fa-plus mr-1"></i> Add Category
        </button>
    </div>
    <div class="card-body table-responsive">
        <table class="table table-bordered table-hover">
            <thead>
                <tr>
                    <th>Name</th><th>Code</th><th>Depreciation</th><th>Life (mo)</th>
                    <th class="text-right">Assets</th><th>Status</th><th class="text-right">Actions</th>
                </tr>
            </thead>
            <tbody>
                @forelse($categories as $c)
                    <tr>
                        <td>{{ $c->name }}@if($c->description)<br><small class="text-muted">{{ $c->description }}</small>@endif</td>
                        <td>{{ $c->code ?? '—' }}</td>
                        <td>{{ config('asset.depreciation_methods.' . $c->default_depreciation_method) }}</td>
                        <td>{{ $c->default_useful_life_months ?? '—' }}</td>
                        <td class="text-right">{{ $c->assets_count }}</td>
                        <td>
                            <span class="badge {{ $c->is_active ? 'badge-success' : 'badge-secondary' }}">
                                {{ $c->is_active ? 'Active' : 'Inactive' }}
                            </span>
                        </td>
                        <td class="text-right">
                            <button class="btn btn-xs btn-outline-primary edit-cat"
                                data-id="{{ $c->id }}"
                                data-name="{{ $c->name }}"
                                data-code="{{ $c->code }}"
                                data-description="{{ $c->description }}"
                                data-method="{{ $c->default_depreciation_method }}"
                                data-life="{{ $c->default_useful_life_months }}"
                                data-salvage="{{ $c->default_salvage_value_pct }}"
                                data-rate="{{ $c->default_depreciation_rate }}"
                                data-active="{{ $c->is_active ? 1 : 0 }}">
                                <i class="fas fa-edit"></i>
                            </button>
                            <form action="{{ route('school.assets.categories.destroy', $c) }}" method="POST" class="d-inline"
                                  onsubmit="return confirm('Delete this category?');">
                                @csrf @method('DELETE')
                                <button class="btn btn-xs btn-outline-danger"><i class="fas fa-trash"></i></button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="text-center text-muted py-4">No categories yet. Add one to start grouping assets.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

{{-- Add modal --}}
<div class="modal fade" id="addCategoryModal" tabindex="-1">
    <div class="modal-dialog">
        <form action="{{ route('school.assets.categories.store') }}" method="POST">
            @csrf
            <div class="modal-content">
                <div class="modal-header"><h5 class="modal-title">Add Category</h5>
                    <button type="button" class="close" data-dismiss="modal">&times;</button></div>
                <div class="modal-body">
                    @include('school.asset.categories._fields')
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-dismiss="modal">Cancel</button>
                    <button class="btn btn-ast-primary">Save Category</button>
                </div>
            </div>
        </form>
    </div>
</div>

{{-- Edit modal --}}
<div class="modal fade" id="editCategoryModal" tabindex="-1">
    <div class="modal-dialog">
        <form id="editCategoryForm" method="POST">
            @csrf @method('PUT')
            <div class="modal-content">
                <div class="modal-header"><h5 class="modal-title">Edit Category</h5>
                    <button type="button" class="close" data-dismiss="modal">&times;</button></div>
                <div class="modal-body">
                    @include('school.asset.categories._fields', ['edit' => true])
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-dismiss="modal">Cancel</button>
                    <button class="btn btn-ast-primary">Update Category</button>
                </div>
            </div>
        </form>
    </div>
</div>
@stop

@section('js')
<script>
document.querySelectorAll('.edit-cat').forEach(function (btn) {
    btn.addEventListener('click', function () {
        var d = btn.dataset;
        var form = document.getElementById('editCategoryForm');
        form.action = '{{ url('school/assets/categories') }}/' + d.id;
        form.querySelector('[name=name]').value = d.name || '';
        form.querySelector('[name=code]').value = d.code || '';
        form.querySelector('[name=description]').value = d.description || '';
        form.querySelector('[name=default_depreciation_method]').value = d.method || 'straight_line';
        form.querySelector('[name=default_useful_life_months]').value = d.life || '';
        form.querySelector('[name=default_salvage_value_pct]').value = d.salvage || '';
        form.querySelector('[name=default_depreciation_rate]').value = d.rate || '';
        form.querySelector('[name=is_active]').checked = d.active === '1';
        $('#editCategoryModal').modal('show');
    });
});
</script>
@stop
