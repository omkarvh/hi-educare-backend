@extends('adminlte::page')
@section('title', 'Facilities')

@section('content_header')
    <div class="swb-page-head d-flex justify-content-between align-items-center">
        <div><h1><i class="fas fa-building mr-2" style="color:var(--tpl-primary)"></i> Facilities</h1><p>Feature cards shown in Facilities / Features sections.</p></div>
        <a href="{{ route('school.website.dashboard') }}" class="btn swb-btn-ghost"><i class="fas fa-arrow-left"></i> Dashboard</a>
    </div>
@stop

@section('content')
@include('school.website._flash')

<div class="row">
    <div class="col-lg-4">
        <div class="swb-card">
            <div class="swb-card-head"><h3><i class="fas fa-plus mr-1" style="color:var(--tpl-primary)"></i> Add Facility</h3></div>
            <form action="{{ route('school.website.facilities.store') }}" method="POST" enctype="multipart/form-data">
                @csrf
                <div class="swb-card-pad">
                    <div class="form-group"><label>Title <span class="text-danger">*</span></label><input type="text" name="title" class="form-control" required></div>
                    <div class="form-group"><label>Description</label><textarea name="description" class="form-control" rows="3"></textarea></div>
                    <div class="form-group">
                        <label>Icon</label>
                        <div class="swb-iconpick">
                            @foreach(\App\Services\SchoolWebsite\SwIcons::names() as $iconName)
                                <label class="swb-iconpick-item" title="{{ str_replace('-', ' ', $iconName) }}">
                                    <input type="radio" name="icon" value="{{ $iconName }}" @checked($iconName === 'star')>
                                    <span>{!! \App\Services\SchoolWebsite\SwIcons::svg($iconName, 20) !!}</span>
                                </label>
                            @endforeach
                        </div>
                        <small class="text-muted">Shown on the card when no image is uploaded.</small>
                    </div>
                    <div class="form-group"><label>Image (optional)</label><input type="file" name="image" class="form-control-file" accept="image/*"></div>
                    <div class="custom-control custom-switch">
                        <input type="checkbox" class="custom-control-input" id="is_published" name="is_published" value="1" checked>
                        <label class="custom-control-label" for="is_published">Published</label>
                    </div>
                </div>
                <div class="swb-card-foot"><button class="btn swb-btn"><i class="fas fa-plus"></i> Add</button></div>
            </form>
        </div>
    </div>
    <div class="col-lg-8">
        <div class="row">
            @forelse($facilities as $f)
                <div class="col-md-6 mb-3">
                    <div class="swb-card">
                        @if($f->image)<img src="{{ \App\Support\Media::url($f->image) }}" style="height:130px;width:100%;object-fit:cover;border-radius:14px 14px 0 0">@endif
                        <form action="{{ route('school.website.facilities.update', $f->id) }}" method="POST" enctype="multipart/form-data">
                            @csrf @method('PUT')
                            <div class="swb-card-pad">
                                <div class="form-group">
                                    <label>Title <span class="text-danger">*</span> @unless($f->is_published)<span class="swb-chip swb-chip-gray ml-1">Hidden</span>@endunless</label>
                                    <input type="text" name="title" class="form-control" value="{{ $f->title }}" required>
                                </div>
                                <div class="form-group"><label>Description</label><textarea name="description" class="form-control" rows="2">{{ $f->description }}</textarea></div>
                                <div class="form-group">
                                    <label>Icon</label>
                                    <div class="swb-iconpick">
                                        @foreach(\App\Services\SchoolWebsite\SwIcons::names() as $iconName)
                                            <label class="swb-iconpick-item" title="{{ str_replace('-', ' ', $iconName) }}">
                                                <input type="radio" name="icon" value="{{ $iconName }}" @checked($iconName === ($f->icon ?? 'star'))>
                                                <span>{!! \App\Services\SchoolWebsite\SwIcons::svg($iconName, 20) !!}</span>
                                            </label>
                                        @endforeach
                                    </div>
                                </div>
                                <div class="form-group"><label>{{ $f->image ? 'Replace image' : 'Add image' }}</label><input type="file" name="image" class="form-control-file" accept="image/*"></div>
                                <div class="d-flex align-items-center justify-content-between">
                                    <div class="custom-control custom-switch">
                                        <input type="checkbox" class="custom-control-input" id="pub{{ $f->id }}" name="is_published" value="1" @checked($f->is_published)>
                                        <label class="custom-control-label" for="pub{{ $f->id }}">Published</label>
                                    </div>
                                    <div class="d-flex align-items-center" style="gap:8px">
                                        <button class="btn swb-btn"><i class="fas fa-save"></i> Save</button>
                                        <button type="button" class="swb-icon-btn is-danger" title="Delete"
                                                onclick="if(confirm('Delete this facility?'))document.getElementById('delFac{{ $f->id }}').submit()">
                                            <i class="fas fa-trash"></i>
                                        </button>
                                    </div>
                                </div>
                            </div>
                        </form>
                    </div>
                </div>
            @empty
                <div class="col-12"><div class="swb-empty"><i class="fas fa-building d-block"></i>No facilities yet. Add one on the left.</div></div>
            @endforelse
        </div>
    </div>
</div>

{{-- Hidden delete forms (forms cannot nest inside the edit forms) --}}
@foreach($facilities as $f)
    <form id="delFac{{ $f->id }}" action="{{ route('school.website.facilities.destroy', $f->id) }}" method="POST" class="d-none">
        @csrf @method('DELETE')
    </form>
@endforeach
@stop

@section('css')
    @include('school.website._styles')
<style>
    .swb-iconpick{display:grid;grid-template-columns:repeat(7,1fr);gap:6px;max-height:168px;overflow-y:auto;border:1px solid var(--tpl-border);border-radius:10px;padding:8px;background:#fff}
    .swb-iconpick-item{margin:0;display:grid;place-items:center;padding:8px 0;border-radius:8px;cursor:pointer;color:#6b7280;border:1px solid transparent;transition:.12s}
    .swb-iconpick-item:hover{background:#f3f4f6;color:#374151}
    .swb-iconpick-item input{display:none}
    .swb-iconpick-item input:checked + span{color:var(--tpl-primary)}
    .swb-iconpick-item:has(input:checked){background:var(--tpl-primary-soft);border-color:var(--tpl-primary-border)}
    .swb-iconpick-item span{display:grid;place-items:center}
</style>
@stop
