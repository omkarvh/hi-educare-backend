@extends('adminlte::page')
@section('title', 'Edit Section')

@php
    $c = $section->content ?? [];
    // Custom HTML sections render $content['body'] raw, so they get a dedicated
    // HTML editor instead of the generic hero/about content fields.
    $isHtml = $section->section_type === 'custom_html';
@endphp

@section('content_header')
    <div class="swb-page-head d-flex justify-content-between align-items-center">
        <div>
            <h1><i class="fas fa-pen mr-2" style="color:var(--tpl-primary)"></i> {{ ucfirst(str_replace('_',' ',$section->section_type)) }} Section</h1>
            <p>On page: {{ $section->page->title ?? '' }}</p>
        </div>
        <a href="{{ route('school.website.pages.edit', $section->school_website_page_id) }}" class="btn swb-btn-ghost"><i class="fas fa-arrow-left"></i> Back to Page</a>
    </div>
@stop

@section('content')
    @include('school.website._flash')

    <form action="{{ route('school.website.sections.update', $section->id) }}" method="POST" enctype="multipart/form-data">
        @csrf @method('PUT')
        <div class="row">
            <div class="col-lg-8">
                <div class="swb-card">
                    <div class="swb-card-head"><h3>{{ $isHtml ? 'HTML Content' : 'Content' }}</h3></div>
                    <div class="swb-card-pad">
                        @if($isHtml)
                            <div class="alert alert-info" style="font-size:.9rem">
                                <i class="fas fa-code mr-1"></i>
                                Write and style your block below. Use the <b>&lt;/&gt; Code View</b> button in the toolbar to paste or edit raw HTML.
                            </div>
                            <div class="form-group">
                                <textarea name="content[body]" id="html_editor" class="form-control">{{ $c['body'] ?? '' }}</textarea>
                            </div>
                        @else
                        <div class="form-group">
                            <label>Eyebrow / Small heading</label>
                            <input type="text" name="content[eyebrow]" class="form-control" value="{{ $c['eyebrow'] ?? '' }}" placeholder="e.g. About Us">
                        </div>
                        <div class="form-group">
                            <label>Title</label>
                            <input type="text" name="content[title]" class="form-control" value="{{ $c['title'] ?? '' }}">
                        </div>
                        <div class="form-group">
                            <label>Subtitle</label>
                            <input type="text" name="content[subtitle]" class="form-control" value="{{ $c['subtitle'] ?? '' }}">
                        </div>
                        <div class="form-group">
                            <label>Body text</label>
                            <textarea name="content[body]" class="form-control" rows="5">{{ $c['body'] ?? '' }}</textarea>
                        </div>
                        <div class="form-row">
                            <div class="form-group col-md-4">
                                <label>Badge</label>
                                <input type="text" name="content[badge]" class="form-control" value="{{ $c['badge'] ?? '' }}" placeholder="e.g. Since 1998">
                            </div>
                            <div class="form-group col-md-4">
                                <label>Button text</label>
                                <input type="text" name="content[cta_text]" class="form-control" value="{{ $c['cta_text'] ?? '' }}">
                            </div>
                            <div class="form-group col-md-4">
                                <label>Button link</label>
                                <input type="text" name="content[cta_link]" class="form-control" value="{{ $c['cta_link'] ?? '' }}" placeholder="/admission">
                            </div>
                        </div>
                        <div class="form-group">
                            <label>Image</label>
                            @if(!empty($c['image']))
                                <div class="mb-2"><img src="{{ \App\Support\Media::url($c['image']) }}" style="max-height:120px;border-radius:8px"></div>
                            @endif
                            <input type="file" name="image" class="form-control-file" accept="image/*">
                            <small class="text-muted">Used by hero/about/feature sections. Notices, events, gallery &amp; stats pull live data automatically.</small>
                        </div>
                        @endif
                    </div>
                </div>
            </div>

            <div class="col-lg-4">
                <div class="swb-card">
                    <div class="swb-card-head"><h3>Design &amp; Visibility</h3></div>
                    <div class="swb-card-pad">
                        <div class="custom-control custom-switch mb-3">
                            <input type="checkbox" class="custom-control-input" id="is_visible" name="is_visible" value="1" @checked($section->is_visible)>
                            <label class="custom-control-label" for="is_visible">Visible on site</label>
                        </div>
                        <label>Design variant</label>
                        @foreach($variants as $variant)
                            <div class="custom-control custom-radio mb-1">
                                <input type="radio" class="custom-control-input" id="v{{ $variant->id }}" name="section_template_id" value="{{ $variant->id }}" @checked($section->section_template_id === $variant->id)>
                                <label class="custom-control-label" for="v{{ $variant->id }}">{{ $variant->name }}</label>
                            </div>
                        @endforeach
                    </div>
                    <div class="swb-card-foot">
                        <button class="btn swb-btn btn-block"><i class="fas fa-save"></i> Save Section</button>
                    </div>
                </div>
            </div>
        </div>
    </form>
@stop

@section('css')
    @include('school.website._styles')
    @if($isHtml)
        <link href="{{ asset('local-cdn-cache/cdn-jsdelivr-net-summernote-bs4.min.css') }}" rel="stylesheet">
    @endif
@stop

@if($isHtml)
@section('js')
<script src="{{ asset('local-cdn-cache/cdn-jsdelivr-net-summernote-bs4.min.js') }}"></script>
<script>
    $(function () {
        var $editor = $('#html_editor');
        $editor.summernote({
            height: 380,
            placeholder: 'Write content, or click </> Code View to paste raw HTML…',
            dialogsInBody: true,
            toolbar: [
                ['style', ['style']],
                ['font', ['bold', 'italic', 'underline', 'clear']],
                ['fontsize', ['fontsize']],
                ['color', ['color']],
                ['para', ['ul', 'ol', 'paragraph']],
                ['table', ['table']],
                ['insert', ['link', 'picture', 'video']],
                ['view', ['fullscreen', 'codeview', 'help']]
            ]
        });
        // Sync the editor back into the textarea before submit (covers code-view).
        $editor.closest('form').on('submit', function () {
            $editor.val($editor.summernote('code'));
        });
    });
</script>
@stop
@endif
