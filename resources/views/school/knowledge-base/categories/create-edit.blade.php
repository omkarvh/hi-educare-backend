@extends('adminlte::page')

@php $isEdit = isset($category); @endphp

@section('title', $isEdit ? 'Edit Category' : 'Add Category')

@section('content_header')
<div class="tpl-page-head d-flex flex-wrap justify-content-between align-items-center">
    <div>
        <h3 class="mb-0"><i class="fas fa-layer-group mr-2"></i>{{ $isEdit ? 'Edit' : 'Add' }} Category</h3>
        <small class="text-muted">
            {{ $isEdit ? $category->name : 'Group help articles so readers can find them' }}
        </small>
    </div>
    <a href="{{ route('school.knowledge-base.categories.index') }}" class="btn tpl-btn-ghost">
        <i class="fas fa-arrow-left mr-1"></i> Back to Categories
    </a>
</div>
@stop

@section('content')
@include('school.partials._alerts')

<div class="row">
    <div class="col-lg-8 mb-3">
        <div class="tpl-card no-hover tpl-form">
            <div class="tpl-card-head">
                <h5 class="tpl-card-title"><i class="fas fa-layer-group"></i> Category Details</h5>
                @if($isEdit)
                    <span class="tpl-chip {{ $category->is_active ? 'is-green' : 'is-red' }}">
                        {{ $category->is_active ? 'Active' : 'Inactive' }}
                    </span>
                @endif
            </div>
            <form action="{{ $isEdit ? route('school.knowledge-base.categories.update', $category) : route('school.knowledge-base.categories.store') }}" method="POST">
                @csrf
                @if($isEdit) @method('PUT') @endif

                <div class="tpl-card-body">
                    <div class="form-group">
                        <label for="name">Category Name <span class="text-danger">*</span></label>
                        <input type="text" name="name" id="name" class="form-control @error('name') is-invalid @enderror"
                               value="{{ old('name', $category->name ?? '') }}" required>
                        @error('name')<span class="invalid-feedback">{{ $message }}</span>@enderror
                    </div>

                    <div class="row">
                        <div class="col-md-6 form-group">
                            <label for="parent_id">Parent Category</label>
                            <select name="parent_id" id="parent_id" class="form-control @error('parent_id') is-invalid @enderror">
                                <option value="">&mdash; None (Root) &mdash;</option>
                                @foreach($parentCategories as $parent)
                                    <option value="{{ $parent->id }}" {{ old('parent_id', $category->parent_id ?? '') == $parent->id ? 'selected' : '' }}>{{ $parent->name }}</option>
                                @endforeach
                            </select>
                            @error('parent_id')<span class="invalid-feedback">{{ $message }}</span>@enderror
                            <small class="form-text text-muted">Leave as Root unless this sits under another category.</small>
                        </div>
                        <div class="col-md-6 form-group">
                            <label for="icon">Icon Class</label>
                            <div class="input-group">
                                <div class="input-group-prepend">
                                    <span class="input-group-text"><i id="icon-preview" class="{{ old('icon', $category->icon ?? 'fas fa-book') }}"></i></span>
                                </div>
                                <input type="text" name="icon" id="icon" class="form-control @error('icon') is-invalid @enderror"
                                       placeholder="fas fa-book" value="{{ old('icon', $category->icon ?? '') }}">
                                @error('icon')<span class="invalid-feedback">{{ $message }}</span>@enderror
                            </div>
                            <small class="form-text text-muted">Any FontAwesome class &mdash; the preview updates as you type.</small>
                        </div>
                    </div>

                    <div class="form-group">
                        <label for="description">Description</label>
                        <textarea name="description" id="description" rows="3"
                                  class="form-control @error('description') is-invalid @enderror">{{ old('description', $category->description ?? '') }}</textarea>
                        @error('description')<span class="invalid-feedback">{{ $message }}</span>@enderror
                    </div>

                    <div class="row">
                        <div class="col-md-4 form-group mb-0">
                            <label for="visibility">Visibility <span class="text-danger">*</span></label>
                            <select name="visibility" id="visibility" class="form-control @error('visibility') is-invalid @enderror" required>
                                <option value="public" {{ old('visibility', $category->visibility ?? 'public') === 'public' ? 'selected' : '' }}>Public</option>
                                <option value="staff" {{ old('visibility', $category->visibility ?? '') === 'staff' ? 'selected' : '' }}>Staff Only</option>
                                <option value="admin" {{ old('visibility', $category->visibility ?? '') === 'admin' ? 'selected' : '' }}>Admin Only</option>
                            </select>
                            @error('visibility')<span class="invalid-feedback">{{ $message }}</span>@enderror
                        </div>
                        <div class="col-md-4 form-group mb-0">
                            <label for="sort_order">Sort Order</label>
                            <input type="number" name="sort_order" id="sort_order" min="0"
                                   class="form-control @error('sort_order') is-invalid @enderror"
                                   value="{{ old('sort_order', $category->sort_order ?? 0) }}">
                            @error('sort_order')<span class="invalid-feedback">{{ $message }}</span>@enderror
                            <small class="form-text text-muted">Lower numbers appear first.</small>
                        </div>
                        <div class="col-md-4 form-group mb-0">
                            <label>Status</label>
                            <div class="d-flex align-items-center" style="gap:10px;">
                                <input type="hidden" name="is_active" value="0">
                                {{-- mb-0 needed: .tpl-form label outranks .tpl-switch's own margin reset. --}}
                                <label class="tpl-switch mb-0">
                                    <input type="checkbox" id="is_active" name="is_active" value="1"
                                           {{ old('is_active', $category->is_active ?? true) ? 'checked' : '' }}>
                                    <span class="slider"></span>
                                </label>
                                <label for="is_active" class="mb-0 font-weight-normal" style="cursor:pointer;">Active</label>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="tpl-card-foot">
                    <a href="{{ route('school.knowledge-base.categories.index') }}" class="btn tpl-btn-ghost">Cancel</a>
                    <button type="submit" class="btn tpl-btn-primary">
                        <i class="fas fa-save mr-1"></i> {{ $isEdit ? 'Update' : 'Create' }}
                    </button>
                </div>
            </form>
        </div>
    </div>

    <div class="col-lg-4 mb-3">
        <div class="tpl-card no-hover">
            <div class="tpl-card-body">
                <div class="tpl-aside-title"><div class="tpl-ico is-violet"><i class="fas fa-lightbulb"></i></div> About visibility</div>
                <ul class="tpl-tips">
                    <li><strong>Public</strong> &mdash; visible to everyone, including parents in the app.</li>
                    <li><strong>Staff Only</strong> &mdash; hidden from parents; useful for internal how-tos.</li>
                    <li><strong>Admin Only</strong> &mdash; restricted to administrators.</li>
                    <li><strong>Inactive</strong> categories keep their articles but stop appearing in the knowledge base.</li>
                </ul>
            </div>
        </div>
    </div>
</div>
@stop

@section('js')
<script>
$(function () {
    // Live-preview the FontAwesome class next to the field.
    $('#icon').on('input', function () {
        var cls = this.value.trim() || 'fas fa-book';
        $('#icon-preview').attr('class', cls);
    });
});
</script>
@stop
