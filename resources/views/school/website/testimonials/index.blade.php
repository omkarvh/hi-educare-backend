@extends('adminlte::page')
@section('title', 'Testimonials')

@section('content_header')
    <div class="swb-page-head d-flex justify-content-between align-items-center">
        <div><h1><i class="fas fa-quote-right mr-2" style="color:var(--tpl-primary)"></i> Testimonials</h1><p>Reviews shown in Testimonial sections.</p></div>
        <a href="{{ route('school.website.dashboard') }}" class="btn swb-btn-ghost"><i class="fas fa-arrow-left"></i> Dashboard</a>
    </div>
@stop

@section('content')
@include('school.website._flash')

<div class="row">
    <div class="col-lg-4">
        <div class="swb-card">
            <div class="swb-card-head"><h3><i class="fas fa-plus mr-1" style="color:var(--tpl-primary)"></i> Add Testimonial</h3></div>
            <form action="{{ route('school.website.testimonials.store') }}" method="POST" enctype="multipart/form-data">
                @csrf
                <div class="swb-card-pad">
                    <div class="form-group"><label>Name <span class="text-danger">*</span></label><input type="text" name="name" class="form-control" required></div>
                    <div class="form-group"><label>Role</label><input type="text" name="role" class="form-control" placeholder="Parent / Alumnus"></div>
                    <div class="form-group"><label>Quote <span class="text-danger">*</span></label><textarea name="content" class="form-control" rows="4" required></textarea></div>
                    <div class="form-group"><label>Photo (optional)</label><input type="file" name="image" class="form-control-file" accept="image/*"></div>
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
        @forelse($testimonials as $t)
            <div class="swb-card mb-3">
                <form action="{{ route('school.website.testimonials.update', $t->id) }}" method="POST" enctype="multipart/form-data">
                    @csrf @method('PUT')
                    <div class="swb-card-pad d-flex" style="gap:16px">
                        @if($t->image)<img src="{{ \App\Support\Media::url($t->image) }}" style="width:56px;height:56px;border-radius:50%;object-fit:cover;flex-shrink:0">
                        @else<span style="width:56px;height:56px;border-radius:50%;background:var(--tpl-primary-soft);color:var(--tpl-primary);display:grid;place-items:center;font-weight:700;flex-shrink:0">{{ strtoupper(mb_substr($t->name,0,1)) }}</span>@endif
                        <div style="flex:1">
                            <div class="form-row">
                                <div class="form-group col-md-6"><label>Name <span class="text-danger">*</span></label><input type="text" name="name" class="form-control" value="{{ $t->name }}" required></div>
                                <div class="form-group col-md-6"><label>Role</label><input type="text" name="role" class="form-control" value="{{ $t->role }}" placeholder="Parent / Alumnus"></div>
                            </div>
                            <div class="form-group"><label>Quote <span class="text-danger">*</span></label><textarea name="content" class="form-control" rows="3" required>{{ $t->content }}</textarea></div>
                            <div class="form-group"><label>{{ $t->image ? 'Replace photo' : 'Add photo' }}</label><input type="file" name="image" class="form-control-file" accept="image/*"></div>
                            <div class="d-flex align-items-center justify-content-between">
                                <div class="custom-control custom-switch">
                                    <input type="checkbox" class="custom-control-input" id="pub{{ $t->id }}" name="is_published" value="1" @checked($t->is_published)>
                                    <label class="custom-control-label" for="pub{{ $t->id }}">Published</label>
                                </div>
                                <div class="d-flex align-items-center" style="gap:8px">
                                    <button class="btn swb-btn"><i class="fas fa-save"></i> Save</button>
                                    <button type="button" class="swb-icon-btn is-danger" title="Delete"
                                            onclick="if(confirm('Delete this testimonial?'))document.getElementById('delTes{{ $t->id }}').submit()">
                                        <i class="fas fa-trash"></i>
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>
                </form>
            </div>
        @empty
            <div class="swb-empty"><i class="fas fa-quote-right d-block"></i>No testimonials yet. Add one on the left.</div>
        @endforelse
    </div>
</div>

{{-- Hidden delete forms (forms cannot nest inside the edit forms) --}}
@foreach($testimonials as $t)
    <form id="delTes{{ $t->id }}" action="{{ route('school.website.testimonials.destroy', $t->id) }}" method="POST" class="d-none">
        @csrf @method('DELETE')
    </form>
@endforeach
@stop

@section('css')
    @include('school.website._styles')
@stop
