@extends('adminlte::page')

@section('title', 'Edit Parent')

@section('content_header')
<div class="d-flex flex-wrap align-items-start justify-content-between tpl-page-head">
    <div>
        <h3 class="mb-0">Edit Parent / Guardian</h3>
        <small class="text-muted">{{ $parent->name ?: 'Unnamed parent' }} &middot; {{ $parent->email }}</small>
    </div>
    <a href="{{ route('school.parents.show', $parent->id) }}" class="btn tpl-btn-ghost mt-2 mt-md-0">
        <i class="fas fa-arrow-left mr-1"></i> Back to Profile
    </a>
</div>
@stop

@section('content')
@include('school.partials._alerts')

<form action="{{ route('school.parents.update', $parent->id) }}" method="POST">
    @csrf
    @method('PUT')
    <div class="row">
        {{-- Account section --}}
        <div class="col-lg-6 mb-3">
            <div class="tpl-card no-hover tpl-form h-100">
                <div class="tpl-card-head">
                    <h5 class="tpl-card-title"><i class="fas fa-id-card"></i> Login Account</h5>
                </div>
                <div class="tpl-card-body">
                    <div class="form-group">
                        <label for="name">Parent / Guardian Name <span class="text-danger">*</span></label>
                        <input type="text" name="name" id="name" class="form-control @error('name') is-invalid @enderror"
                               value="{{ old('name', $parent->name) }}" required>
                        @error('name') <span class="invalid-feedback">{{ $message }}</span> @enderror
                    </div>
                    <div class="form-group mb-0">
                        <label for="email">Login Username / Email <span class="text-danger">*</span></label>
                        <input type="text" name="email" id="email" class="form-control @error('email') is-invalid @enderror"
                               value="{{ old('email', $parent->email) }}" required>
                        @error('email') <span class="invalid-feedback">{{ $message }}</span> @enderror
                        <small class="form-text text-muted">
                            Renaming this updates the login <strong>and</strong> re-links every child to the new address automatically.
                        </small>
                    </div>
                </div>
            </div>
        </div>

        {{-- Contact section (propagates to children) --}}
        <div class="col-lg-6 mb-3">
            <div class="tpl-card no-hover tpl-form h-100">
                <div class="tpl-card-head">
                    <h5 class="tpl-card-title"><i class="fas fa-address-book"></i> Family Contact Details</h5>
                </div>
                <div class="tpl-card-body">
                    @if($childCount > 0)
                        <div class="alert alert-info py-2 px-3 mb-3" style="font-size:.85rem;">
                            <i class="fas fa-info-circle mr-1"></i>
                            Saving applies these details to all <strong>{{ $childCount }}</strong> linked
                            {{ \Illuminate\Support\Str::plural('child', $childCount) }}.
                        </div>
                        <div class="form-row">
                            <div class="form-group col-md-6">
                                <label for="father_name">Father's Name</label>
                                <input type="text" name="father_name" id="father_name" class="form-control"
                                       value="{{ old('father_name', $representative->father_name ?? '') }}">
                            </div>
                            <div class="form-group col-md-6">
                                <label for="father_phone">Father's Mobile</label>
                                <input type="text" name="father_phone" id="father_phone" class="form-control"
                                       value="{{ old('father_phone', $representative->father_phone ?? '') }}">
                            </div>
                        </div>
                        <div class="form-group">
                            <label for="father_occupation">Father's Occupation</label>
                            <input type="text" name="father_occupation" id="father_occupation" class="form-control"
                                   value="{{ old('father_occupation', $representative->father_occupation ?? '') }}">
                        </div>
                        <div class="form-row">
                            <div class="form-group col-md-6">
                                <label for="mother_name">Mother's Name</label>
                                <input type="text" name="mother_name" id="mother_name" class="form-control"
                                       value="{{ old('mother_name', $representative->mother_name ?? '') }}">
                            </div>
                            <div class="form-group col-md-6">
                                <label for="mother_phone">Mother's Mobile</label>
                                <input type="text" name="mother_phone" id="mother_phone" class="form-control"
                                       value="{{ old('mother_phone', $representative->mother_phone ?? '') }}">
                            </div>
                        </div>
                        <div class="form-group">
                            <label for="mother_occupation">Mother's Occupation</label>
                            <input type="text" name="mother_occupation" id="mother_occupation" class="form-control"
                                   value="{{ old('mother_occupation', $representative->mother_occupation ?? '') }}">
                        </div>
                        <div class="form-group mb-0">
                            <label for="guardian_address">Address</label>
                            <textarea name="guardian_address" id="guardian_address" class="form-control" rows="2">{{ old('guardian_address', $representative->guardian_address ?? '') }}</textarea>
                        </div>
                    @else
                        <div class="pm-empty-note">
                            <i class="fas fa-info-circle"></i>
                            <p class="mb-0">No children are linked yet. Contact details (father/mother/address) live on the
                            student record, so they become editable here once a child is linked to this parent.</p>
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>

    <div class="d-flex justify-content-end" style="gap:8px;">
        <a href="{{ route('school.parents.show', $parent->id) }}" class="btn tpl-btn-ghost">Cancel</a>
        <button type="submit" class="btn tpl-btn-primary"><i class="fas fa-save mr-1"></i> Save Changes</button>
    </div>
</form>
@stop

@section('css')
<style>
    .pm-empty-note { color:var(--tpl-text-3); font-size:.85rem; display:flex; gap:10px; align-items:flex-start; }
    .pm-empty-note i { margin-top:2px; opacity:.7; }
</style>
@stop
