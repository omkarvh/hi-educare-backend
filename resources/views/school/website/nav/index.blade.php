@extends('adminlte::page')
@section('title', 'Navigation Menu')

@section('content_header')
    <div class="swb-page-head d-flex justify-content-between align-items-center">
        <div><h1><i class="fas fa-bars mr-2" style="color:var(--tpl-primary)"></i> Navigation Menu</h1><p>The links in your website's header and footer. Drag to reorder.</p></div>
        <a href="{{ route('school.website.dashboard') }}" class="btn swb-btn-ghost"><i class="fas fa-arrow-left"></i> Dashboard</a>
    </div>
@stop

@section('content')
@include('school.website._flash')

<div class="row">
    <div class="col-lg-7">
        <div class="swb-card">
            <div class="swb-card-head"><h3><i class="fas fa-grip-vertical mr-1" style="color:var(--tpl-primary)"></i> Menu Items <span class="text-muted" style="font-weight:400;font-size:.8rem">— drag to reorder</span></h3></div>
            <div class="swb-card-pad">
                <div id="navList">
                    @forelse($items as $item)
                        <div class="swb-srow" draggable="true" data-id="{{ $item->id }}" style="align-items:stretch">
                            <form action="{{ route('school.website.nav.update', $item->id) }}" method="POST" class="d-flex align-items-center flex-wrap m-0" style="gap:10px;flex:1">
                                @csrf @method('PUT')
                                <i class="fas fa-grip-vertical swb-grip"></i>
                                <input type="text" name="label" value="{{ $item->label }}" class="form-control" style="max-width:190px" required maxlength="80">
                                @if($item->type === 'url')
                                    <input type="text" name="target" value="{{ $item->target }}" class="form-control" style="max-width:220px" placeholder="/page or https://…">
                                @else
                                    <span class="swb-chip swb-chip-gray" title="Linked page">{{ $item->target }}</span>
                                @endif
                                <span class="swb-chip {{ $item->type === 'page' ? 'swb-chip-indigo' : 'swb-chip-green' }}">{{ $item->type === 'page' ? 'Page' : 'Link' }}</span>
                                <div class="custom-control custom-switch">
                                    <input type="checkbox" class="custom-control-input" id="vis{{ $item->id }}" name="is_visible" value="1" @checked($item->is_visible)>
                                    <label class="custom-control-label" for="vis{{ $item->id }}">Visible</label>
                                </div>
                                <button class="swb-icon-btn" title="Save"><i class="fas fa-save"></i></button>
                            </form>
                            <form action="{{ route('school.website.nav.destroy', $item->id) }}" method="POST" class="d-flex align-items-center m-0" onsubmit="return confirm('Remove this menu item?')">
                                @csrf @method('DELETE')
                                <button class="swb-icon-btn is-danger" title="Remove"><i class="fas fa-trash"></i></button>
                            </form>
                        </div>
                    @empty
                        <div class="swb-empty"><i class="fas fa-bars d-block"></i>No menu items yet. Add one on the right.</div>
                    @endforelse
                </div>
            </div>
        </div>
    </div>

    <div class="col-lg-5">
        <div class="swb-card mb-3">
            <div class="swb-card-head"><h3><i class="fas fa-plus mr-1" style="color:var(--tpl-primary)"></i> Add Menu Item</h3></div>
            <form action="{{ route('school.website.nav.store') }}" method="POST">
                @csrf
                <div class="swb-card-pad">
                    <div class="form-group">
                        <label>Label</label>
                        <input type="text" name="label" class="form-control" required maxlength="80" placeholder="e.g. Admissions">
                    </div>
                    <div class="form-group">
                        <label>Links to</label>
                        <select name="type" class="form-control" id="navType">
                            <option value="page">A website page</option>
                            <option value="url">A custom link / URL</option>
                        </select>
                    </div>
                    <div class="form-group" id="navPagePick">
                        <label>Page</label>
                        <select name="page_id" class="form-control">
                            @foreach($pages as $p)
                                <option value="{{ $p->id }}">{{ $p->title }} (/{{ $p->slug }})</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="form-group" id="navUrlPick" style="display:none">
                        <label>URL</label>
                        <input type="text" name="target" class="form-control" placeholder="/mandatory-disclosure or https://…">
                        <small class="text-muted">Internal paths (like /notices) stay on your site; full URLs open external pages.</small>
                    </div>
                </div>
                <div class="swb-card-foot"><button class="btn swb-btn btn-block"><i class="fas fa-plus"></i> Add to Menu</button></div>
            </form>
        </div>
        <div class="alert" style="background:var(--tpl-primary-soft);border:1px solid var(--tpl-primary-border);color:#3730a3;border-radius:12px;font-size:.86rem">
            <i class="fas fa-info-circle mr-1"></i> Pages with <strong>"Show in navigation"</strong> enabled appear here automatically. Hiding an item removes it from the header and footer without deleting the page.
        </div>
    </div>
</div>
@stop

@section('css')
    @include('school.website._styles')
@stop

@section('js')
<script>
(function () {
    document.getElementById('navType').addEventListener('change', function () {
        var isUrl = this.value === 'url';
        document.getElementById('navPagePick').style.display = isUrl ? 'none' : '';
        document.getElementById('navUrlPick').style.display = isUrl ? '' : 'none';
    });

    // Drag-to-reorder (same pattern as the section builder).
    var list = document.getElementById('navList');
    if (!list) return;
    var dragged = null;
    list.querySelectorAll('.swb-srow').forEach(function (row) {
        row.addEventListener('dragstart', function () { dragged = row; row.style.opacity = .4; });
        row.addEventListener('dragend', function () { dragged = null; row.style.opacity = 1; });
        row.addEventListener('dragover', function (e) {
            e.preventDefault();
            if (!dragged || dragged === row) return;
            var rect = row.getBoundingClientRect();
            var after = (e.clientY - rect.top) > rect.height / 2;
            row.parentNode.insertBefore(dragged, after ? row.nextSibling : row);
        });
        row.addEventListener('drop', function () {
            var order = Array.from(list.querySelectorAll('.swb-srow')).map(function (r) { return +r.dataset.id; });
            fetch(@json(route('school.website.nav.reorder')), {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': @json(csrf_token()) },
                body: JSON.stringify({ order: order })
            });
        });
    });
})();
</script>
@stop
