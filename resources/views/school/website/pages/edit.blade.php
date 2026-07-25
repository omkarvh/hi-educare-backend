@extends('adminlte::page')
@section('title', 'Edit Page — '.$page->title)

@section('content_header')
    <div class="swb-page-head d-flex flex-wrap align-items-center justify-content-between">
        <div>
            <h1><i class="fas fa-edit mr-2" style="color:var(--tpl-primary)"></i> {{ $page->title }}</h1>
            <p>/{{ $page->slug }} · {{ ucfirst($page->type) }} page</p>
        </div>
        <div class="d-flex align-items-center" style="gap:8px">
            <a href="{{ route('school.website.pages.index') }}" class="btn swb-btn-ghost"><i class="fas fa-arrow-left"></i> Pages</a>
            <button type="button" class="btn swb-btn" data-toggle="modal" data-target="#addSectionModal"><i class="fas fa-plus"></i> Add Section</button>
        </div>
    </div>
@stop

@section('content')
@include('school.website._flash')

<div class="row">
    {{-- Section builder --}}
    <div class="col-lg-8">
        <div class="swb-card">
            <div class="swb-card-head"><h3><i class="fas fa-layer-group mr-1" style="color:var(--tpl-primary)"></i> Sections <span class="text-muted" style="font-weight:400;font-size:.8rem">— drag to reorder</span></h3></div>
            <div class="swb-card-pad">
                <div id="sectionList">
                    @forelse($sections as $section)
                        <div class="swb-srow" draggable="true" data-id="{{ $section->id }}">
                            <div class="d-flex align-items-center">
                                <i class="fas fa-grip-vertical swb-grip mr-3"></i>
                                <div>
                                    <span class="swb-srow-type">{{ ucfirst(str_replace('_',' ',$section->section_type)) }}</span>
                                    <span class="swb-chip swb-chip-indigo ml-1">{{ $section->template->name ?? 'No variant' }}</span>
                                    @unless($section->is_visible)<span class="swb-chip swb-chip-gray ml-1">Hidden</span>@endunless
                                </div>
                            </div>
                            <div class="d-flex align-items-center">
                                <a href="{{ route('school.website.sections.edit', $section->id) }}" class="swb-icon-btn" title="Edit content"><i class="fas fa-pen"></i></a>
                                <form action="{{ route('school.website.sections.destroy', $section->id) }}" method="POST" class="d-inline m-0" onsubmit="return confirm('Remove this section?')">
                                    @csrf @method('DELETE')
                                    <button class="swb-icon-btn is-danger" title="Remove"><i class="fas fa-trash"></i></button>
                                </form>
                            </div>
                        </div>
                    @empty
                        <div class="swb-empty" id="emptyHint"><i class="fas fa-layer-group d-block"></i>No sections yet. Click <strong>Add Section</strong> to start building this page.</div>
                    @endforelse
                </div>
            </div>
        </div>
    </div>

    {{-- Page settings --}}
    <div class="col-lg-4">
        <div class="swb-card">
            <div class="swb-card-head"><h3><i class="fas fa-cog mr-1" style="color:var(--tpl-primary)"></i> Page Settings</h3></div>
            <form action="{{ route('school.website.pages.update', $page->id) }}" method="POST">
                @csrf @method('PUT')
                <div class="swb-card-pad">
                    <div class="form-group"><label>Title</label><input type="text" name="title" class="form-control" value="{{ old('title', $page->title) }}" required></div>
                    <div class="form-group"><label>Nav Label</label><input type="text" name="nav_label" class="form-control" value="{{ old('nav_label', $page->nav_label) }}"></div>
                    <div class="form-group"><label>SEO Title</label><input type="text" name="seo_title" class="form-control" value="{{ old('seo_title', $page->seo_title) }}"></div>
                    <div class="form-group"><label>SEO Description</label><textarea name="seo_description" class="form-control" rows="2">{{ old('seo_description', $page->seo_description) }}</textarea></div>
                    <div class="custom-control custom-switch mb-2">
                        <input type="checkbox" class="custom-control-input" id="show_in_nav" name="show_in_nav" value="1" @checked($page->show_in_nav)>
                        <label class="custom-control-label" for="show_in_nav">Show in navigation</label>
                    </div>
                    <div class="custom-control custom-switch">
                        <input type="checkbox" class="custom-control-input" id="is_published" name="is_published" value="1" @checked($page->is_published)>
                        <label class="custom-control-label" for="is_published">Published</label>
                    </div>
                </div>
                <div class="swb-card-foot"><button class="btn swb-btn"><i class="fas fa-save"></i> Save</button></div>
            </form>
        </div>
    </div>
</div>

{{-- Add Section modal --}}
<div class="modal fade" id="addSectionModal" tabindex="-1">
    <div class="modal-dialog modal-lg modal-dialog-scrollable">
        <div class="modal-content" style="border:none;border-radius:14px;overflow:hidden">
            <div class="modal-header" style="border-bottom:1px solid #f3f4f6">
                <h5 class="modal-title" style="font-weight:700;color:#111827"><i class="fas fa-plus mr-1" style="color:var(--tpl-primary)"></i> Add a Section</h5>
                <button type="button" class="close" data-dismiss="modal">&times;</button>
            </div>
            <div class="modal-body" style="background:#f9fafb">
                <p class="text-muted">Pick a section type, then choose a design variant.</p>
                <div class="accordion" id="sectionCatalog">
                    @foreach($catalog as $type => $variants)
                        <div class="swb-card mb-2">
                            <div class="p-0">
                                <button class="btn btn-block text-left" type="button" data-toggle="collapse" data-target="#cat-{{ $type }}" style="font-weight:600;color:#111827;padding:14px 18px">
                                    <i class="fas fa-cube mr-1" style="color:var(--tpl-primary)"></i> {{ ucfirst(str_replace('_',' ',$type)) }}
                                    <span class="swb-chip swb-chip-gray float-right mt-1">{{ $variants->count() }} designs</span>
                                </button>
                            </div>
                            <div id="cat-{{ $type }}" class="collapse" data-parent="#sectionCatalog">
                                <div class="swb-card-pad" style="border-top:1px solid #f3f4f6">
                                    <div class="row">
                                        @foreach($variants as $variant)
                                            <div class="col-md-6 mb-2">
                                                <form action="{{ route('school.website.sections.store', $page->id) }}" method="POST">
                                                    @csrf
                                                    <input type="hidden" name="section_template_id" value="{{ $variant->id }}">
                                                    <button class="swb-variant btn-block text-left" type="submit">
                                                        <i class="fas fa-plus-circle mr-1" style="color:var(--tpl-primary)"></i> {{ $variant->name }}
                                                    </button>
                                                </form>
                                            </div>
                                        @endforeach
                                    </div>
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>
    </div>
</div>
@stop

@section('css')
    @include('school.website._styles')
@stop

@section('js')
<script>
(function(){
    var list = document.getElementById('sectionList');
    if(!list) return;
    var dragEl = null;
    list.addEventListener('dragstart', function(e){ var row=e.target.closest('.swb-srow'); if(!row)return; dragEl=row; row.classList.add('dragging'); });
    list.addEventListener('dragend', function(){ if(dragEl){ dragEl.classList.remove('dragging'); dragEl=null; persist(); } });
    list.addEventListener('dragover', function(e){ e.preventDefault(); var after=getAfter(list, e.clientY); if(!dragEl)return; if(after==null){list.appendChild(dragEl);}else{list.insertBefore(dragEl, after);} });
    function getAfter(container, y){
        var els=[].slice.call(container.querySelectorAll('.swb-srow:not(.dragging)'));
        return els.reduce(function(closest, child){ var box=child.getBoundingClientRect(); var offset=y-box.top-box.height/2; if(offset<0 && offset>closest.offset){return {offset:offset, element:child};} return closest; }, {offset:Number.NEGATIVE_INFINITY}).element;
    }
    function persist(){
        var order=[].slice.call(list.querySelectorAll('.swb-srow')).map(function(r){return r.dataset.id;});
        fetch("{{ route('school.website.sections.reorder') }}", {method:'POST', headers:{'Content-Type':'application/json','X-CSRF-TOKEN':'{{ csrf_token() }}','Accept':'application/json'}, body:JSON.stringify({order:order})});
    }
})();
</script>
@stop
