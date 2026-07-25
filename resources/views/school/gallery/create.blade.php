@extends('adminlte::page')
@section('title', 'Create Album')

@section('content_header')
<div class="tpl-page-head">
    <h3 class="mb-0">Create New Album</h3>
    <small class="text-muted">Set up the album first, then upload photos into it</small>
</div>
@stop

@section('content')
@include('school.partials._alerts')

<div class="row">
    <div class="col-lg-7 mb-3">
        <div class="tpl-card no-hover tpl-form">
            <div class="tpl-card-head">
                <h5 class="tpl-card-title"><i class="fas fa-images"></i> Album Details</h5>
            </div>
            <form action="{{ route('school.gallery.store') }}" method="POST" enctype="multipart/form-data">
                @csrf
                @include('school.gallery._form')
            </form>
        </div>
    </div>
    <div class="col-lg-5 mb-3">
        <div class="tpl-card no-hover">
            <div class="tpl-card-body">
                <div class="tpl-aside-title"><div class="tpl-ico is-violet"><i class="fas fa-lightbulb"></i></div> How albums work</div>
                <ul class="tpl-tips">
                    <li><strong>Two steps</strong> &mdash; creating the album gets you an empty shell; you upload the photos from the album page afterwards.</li>
                    <li><strong>Cover image</strong> &mdash; optional. Leave it blank and the first photo you upload becomes the cover.</li>
                    <li><strong>Draft first</strong> &mdash; turn Published off while you are still adding photos, then switch it on when the album is ready.</li>
                </ul>
            </div>
        </div>
    </div>
</div>
@stop

@section('js')
<script>
    // Show chosen filename in custom file input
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
