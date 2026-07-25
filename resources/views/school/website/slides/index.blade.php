@extends('adminlte::page')
@section('title', 'Hero Slides')

@section('content_header')
    <div class="swb-page-head d-flex justify-content-between align-items-center">
        <div><h1><i class="fas fa-images mr-2" style="color:var(--tpl-primary)"></i> Hero Slides</h1><p>Slides shown in the homepage hero carousel. Drag to reorder — the first slide shows first.</p></div>
        <a href="{{ route('school.website.dashboard') }}" class="btn swb-btn-ghost"><i class="fas fa-arrow-left"></i> Dashboard</a>
    </div>
@stop

@section('content')
    @include('school.website._flash')

    <div class="row">
        {{-- Add slide --}}
        <div class="col-lg-4">
            <div class="swb-card">
                <div class="swb-card-head"><h3><i class="fas fa-plus mr-1" style="color:var(--tpl-primary)"></i> Add Slide</h3></div>
                <form action="{{ route('school.website.slides.store') }}" method="POST" enctype="multipart/form-data">
                    @csrf
                    <div class="swb-card-pad">
                        <div class="form-group">
                            <label>Photo</label>
                            <input type="file" name="image" class="form-control-file" accept="image/*">
                            <small class="text-muted">Optional — without a photo the slide uses the built-in themed artwork.</small>
                        </div>
                        <div class="form-group"><label>Title</label><input type="text" name="title" class="form-control" placeholder="e.g. Admissions Open 2026–27"></div>
                        <div class="form-group"><label>Subtitle</label><input type="text" name="subtitle" class="form-control"></div>
                        <div class="form-row">
                            <div class="form-group col-6"><label>Button text</label><input type="text" name="cta_text" class="form-control"></div>
                            <div class="form-group col-6"><label>Button link</label><input type="text" name="cta_link" class="form-control" placeholder="/admission"></div>
                        </div>
                        <div class="custom-control custom-switch">
                            <input type="checkbox" class="custom-control-input" id="is_active" name="is_active" value="1" checked>
                            <label class="custom-control-label" for="is_active">Active</label>
                        </div>
                    </div>
                    <div class="swb-card-foot"><button class="btn swb-btn"><i class="fas fa-plus"></i> Add Slide</button></div>
                </form>
            </div>
        </div>

        {{-- Existing slides: full inline editing + drag reorder --}}
        <div class="col-lg-8">
            <div id="slideList">
                @forelse($slides as $slide)
                    <div class="swb-card mb-3 swb-slide" draggable="true" data-id="{{ $slide->id }}">
                        <div class="swb-slide-media" @if($slide->image) style="background-image:url('{{ \App\Support\Media::url($slide->image) }}')" @endif>
                            <i class="fas fa-grip-vertical swb-slide-grip" title="Drag to reorder"></i>
                            @unless($slide->image)
                                <span class="swb-slide-ph"><i class="fas fa-palette mr-1"></i> Using built-in artwork — upload a photo below</span>
                            @endunless
                            @unless($slide->is_active)<span class="swb-chip swb-chip-gray swb-slide-flag">Inactive</span>@endunless
                        </div>
                        <form action="{{ route('school.website.slides.update', $slide->id) }}" method="POST" enctype="multipart/form-data">
                            @csrf @method('PUT')
                            <div class="swb-card-pad">
                                <div class="form-row">
                                    <div class="form-group col-md-6">
                                        <label>Title</label>
                                        <input type="text" name="title" class="form-control" value="{{ $slide->title }}">
                                    </div>
                                    <div class="form-group col-md-6">
                                        <label>Subtitle</label>
                                        <input type="text" name="subtitle" class="form-control" value="{{ $slide->subtitle }}">
                                    </div>
                                </div>
                                <div class="form-row">
                                    <div class="form-group col-md-3">
                                        <label>Button text</label>
                                        <input type="text" name="cta_text" class="form-control" value="{{ $slide->cta_text }}">
                                    </div>
                                    <div class="form-group col-md-3">
                                        <label>Button link</label>
                                        <input type="text" name="cta_link" class="form-control" value="{{ $slide->cta_link }}" placeholder="/admission">
                                    </div>
                                    <div class="form-group col-md-6">
                                        <label>{{ $slide->image ? 'Replace photo' : 'Add photo' }}</label>
                                        <input type="file" name="image" class="form-control-file" accept="image/*">
                                    </div>
                                </div>
                                <div class="d-flex align-items-center justify-content-between">
                                    <div class="custom-control custom-switch">
                                        <input type="checkbox" class="custom-control-input" id="act{{ $slide->id }}" name="is_active" value="1" @checked($slide->is_active)>
                                        <label class="custom-control-label" for="act{{ $slide->id }}">Active</label>
                                    </div>
                                    <div class="d-flex align-items-center" style="gap:8px">
                                        <button class="btn swb-btn"><i class="fas fa-save"></i> Save</button>
                                        <button type="button" class="swb-icon-btn is-danger" title="Delete"
                                                onclick="if(confirm('Delete this slide?'))document.getElementById('delSlide{{ $slide->id }}').submit()">
                                            <i class="fas fa-trash"></i>
                                        </button>
                                    </div>
                                </div>
                            </div>
                        </form>
                    </div>
                @empty
                    <div class="swb-empty"><i class="fas fa-images d-block"></i>No slides yet. Add one on the left.</div>
                @endforelse
            </div>
        </div>
    </div>

    {{-- Hidden delete forms (outside the edit forms — forms cannot nest) --}}
    @foreach($slides as $slide)
        <form id="delSlide{{ $slide->id }}" action="{{ route('school.website.slides.destroy', $slide->id) }}" method="POST" class="d-none">
            @csrf @method('DELETE')
        </form>
    @endforeach
@stop

@section('css')
    @include('school.website._styles')
<style>
    .swb-slide-media{position:relative;height:150px;background:linear-gradient(135deg,var(--tpl-primary-soft),var(--tpl-primary-soft));background-size:cover;background-position:center;border-radius:14px 14px 0 0;display:grid;place-items:center}
    .swb-slide-grip{position:absolute;top:12px;left:14px;color:#fff;background:rgba(17,24,39,.45);padding:7px 9px;border-radius:8px;cursor:grab}
    .swb-slide-ph{color:var(--tpl-primary);font-size:.85rem;font-weight:600;background:rgba(255,255,255,.75);padding:8px 16px;border-radius:999px}
    .swb-slide-flag{position:absolute;top:12px;right:14px}
</style>
@stop

@section('js')
<script>
(function () {
    var list = document.getElementById('slideList');
    if (!list) return;
    var dragged = null;
    list.querySelectorAll('.swb-slide').forEach(function (card) {
        card.addEventListener('dragstart', function (e) {
            // Only drag from the grip, so form inputs stay usable.
            if (!e.target.closest || !document.activeElement.closest) { dragged = card; return; }
            dragged = card; card.style.opacity = .5;
        });
        card.addEventListener('dragend', function () { dragged = null; card.style.opacity = 1; });
        card.addEventListener('dragover', function (e) {
            e.preventDefault();
            if (!dragged || dragged === card) return;
            var rect = card.getBoundingClientRect();
            var after = (e.clientY - rect.top) > rect.height / 2;
            card.parentNode.insertBefore(dragged, after ? card.nextSibling : card);
        });
        card.addEventListener('drop', function () {
            var order = Array.from(list.querySelectorAll('.swb-slide')).map(function (c) { return +c.dataset.id; });
            fetch(@json(route('school.website.slides.reorder')), {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': @json(csrf_token()) },
                body: JSON.stringify({ order: order })
            });
        });
    });
})();
</script>
@stop
