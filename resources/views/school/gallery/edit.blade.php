@extends('adminlte::page')
@section('title', 'Edit Album — ' . $album->title)

@section('content_header')
<div class="tpl-page-head d-flex flex-wrap justify-content-between align-items-center">
    <div>
        <h3 class="mb-0">Edit Album</h3>
        <small class="text-muted">{{ $album->title }}</small>
    </div>
    <a href="{{ route('school.gallery.show', $album) }}" class="btn tpl-btn-ghost">
        <i class="fas fa-eye mr-1"></i> View Album
    </a>
</div>
@stop

@section('content')
@include('school.partials._alerts')

<div class="row">
    <div class="col-lg-7 mb-3">
        <div class="tpl-card no-hover tpl-form">
            <div class="tpl-card-head">
                <h5 class="tpl-card-title"><i class="fas fa-images"></i> Album Details</h5>
                <span class="tpl-chip {{ $album->is_published ? 'is-green' : 'is-muted' }}">
                    {{ $album->is_published ? 'Published' : 'Draft' }}
                </span>
            </div>
            <form action="{{ route('school.gallery.update', $album) }}" method="POST" enctype="multipart/form-data">
                @csrf @method('PUT')
                @include('school.gallery._form')
            </form>
        </div>
    </div>
    <div class="col-lg-5 mb-3">
        <div class="tpl-card no-hover">
            <div class="tpl-card-body">
                <div class="tpl-aside-title"><div class="tpl-ico is-gray"><i class="fas fa-info-circle"></i></div> Notes</div>
                <ul class="tpl-tips">
                    <li><strong>Photos</strong> are managed from the album page, not here &mdash; this form covers the album&rsquo;s own details.</li>
                    <li><strong>Cover image</strong> &mdash; uploading a new one replaces the current cover. Leave the field empty to keep it.</li>
                    <li><strong>Unpublishing</strong> hides the album from other roles without deleting any photos.</li>
                </ul>
            </div>
        </div>
    </div>
</div>
@stop

@section('js')
<script>
    $(document).on('change', '.custom-file-input', function () {
        var fileName = $(this).val().split('\\').pop();
        $(this).siblings('.custom-file-label').addClass('selected').html(fileName);
    });
</script>
@stop

@section('css')
<style>
    .gal-current-cover img { max-height: 120px; border-radius: var(--tpl-radius-sm); border: 1px solid var(--tpl-border); }
</style>
@stop
