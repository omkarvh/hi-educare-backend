@extends('adminlte::page')
@section('title', $template ? 'Edit: ' . $template->name : 'Create Template')

@section('content_header')
    <div class="d-flex justify-content-between align-items-center">
        <h1>
            <i class="fas fa-code mr-2"></i>
            {{ $template ? 'Edit Template: ' . $template->name : 'Create New Template' }}
        </h1>
        <a href="{{ route('school.landing-page.templates.index') }}" class="btn btn-secondary">
            <i class="fas fa-arrow-left mr-1"></i> Back to Templates
        </a>
    </div>
@stop

@section('content')
<form id="template-form"
      action="{{ $template ? route('school.landing-page.templates.update', $template->id) : route('school.landing-page.templates.store') }}"
      method="POST">
    @csrf
    @if($template)
        @method('PUT')
    @endif

    <div class="row">
        {{-- LEFT: Settings --}}
        <div class="col-lg-3">
            <div class="card card-primary card-outline">
                <div class="card-header"><h3 class="card-title"><i class="fas fa-cog mr-1"></i> Settings</h3></div>
                <div class="card-body">
                    <div class="form-group">
                        <label>Template Name <span class="text-danger">*</span></label>
                        <input type="text" name="name" class="form-control" value="{{ old('name', $template->name ?? '') }}" placeholder="e.g. School Modern Landing" required>
                    </div>
                    <div class="form-group">
                        <label>Description</label>
                        <textarea name="description" class="form-control" rows="3" placeholder="Brief description...">{{ old('description', $template->description ?? '') }}</textarea>
                    </div>

                    @if($template && $template->is_active)
                        <div class="alert alert-success mb-0">
                            <i class="fas fa-check-circle mr-1"></i> This template is <strong>active</strong> and currently displayed on your school website.
                        </div>
                    @elseif($template)
                        <form action="{{ route('school.landing-page.templates.activate', $template->id) }}" method="POST">
                            @csrf
                            <button type="submit" class="btn btn-success btn-block">
                                <i class="fas fa-bolt mr-1"></i> Activate This Template
                            </button>
                        </form>
                    @endif
                </div>
                <div class="card-footer">
                    <button type="submit" class="btn btn-primary btn-block btn-lg">
                        <i class="fas fa-save mr-1"></i> Save Template
                    </button>
                </div>
            </div>

            {{-- School Variables Reference --}}
            <div class="card card-outline card-info collapsed-card">
                <div class="card-header">
                    <h3 class="card-title"><i class="fas fa-magic mr-1"></i> School Variables</h3>
                    <div class="card-tools">
                        <button type="button" class="btn btn-tool" data-card-widget="collapse"><i class="fas fa-plus"></i></button>
                    </div>
                </div>
                <div class="card-body p-0">
                    <table class="table table-sm table-striped mb-0">
                        <thead><tr><th>Placeholder</th><th>Output</th></tr></thead>
                        <tbody>
                            <tr><td><code>@{{ $schoolName }}</code></td><td>School name</td></tr>
                            <tr><td><code>@{{ $schoolLogo }}</code></td><td>Logo URL</td></tr>
                            <tr><td><code>@{{ $schoolPhone }}</code></td><td>Phone number</td></tr>
                            <tr><td><code>@{{ $schoolEmail }}</code></td><td>Email address</td></tr>
                            <tr><td><code>@{{ $schoolAddress }}</code></td><td>Address</td></tr>
                            <tr><td><code>@{{ $loginUrl }}</code></td><td>Login page URL</td></tr>
                            <tr><td><code>@{{ $currentYear }}</code></td><td>Current year</td></tr>
                        </tbody>
                    </table>
                    <div class="px-3 py-2">
                        <small class="text-muted">
                            <i class="fas fa-info-circle mr-1"></i>
                            Use these placeholders in your HTML. They'll be automatically replaced with your school's actual data when visitors view the website.
                        </small>
                    </div>
                </div>
            </div>

            {{-- Keyboard Shortcuts --}}
            <div class="card card-outline card-secondary collapsed-card">
                <div class="card-header">
                    <h3 class="card-title"><i class="fas fa-keyboard mr-1"></i> Shortcuts</h3>
                    <div class="card-tools">
                        <button type="button" class="btn btn-tool" data-card-widget="collapse"><i class="fas fa-plus"></i></button>
                    </div>
                </div>
                <div class="card-body">
                    <p class="mb-1"><kbd>Ctrl+S</kbd> — Save template</p>
                    <p class="mb-1"><kbd>F11</kbd> — Toggle fullscreen editor</p>
                    <p class="mb-1"><kbd>Ctrl+F</kbd> — Find & Replace</p>
                    <p class="mb-0"><kbd>Ctrl+Shift+F</kbd> — Auto-format</p>
                </div>
            </div>
        </div>

        {{-- RIGHT: Editor + Preview --}}
        <div class="col-lg-9">
            <div class="card card-outline card-dark">
                <div class="card-header p-0 pt-1 border-bottom-0">
                    <ul class="nav nav-tabs" id="editor-tabs" role="tablist">
                        <li class="nav-item">
                            <a class="nav-link active" id="code-tab" data-toggle="pill" href="#tab-code" role="tab">
                                <i class="fas fa-code mr-1"></i> HTML Editor
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" id="preview-tab" data-toggle="pill" href="#tab-preview" role="tab">
                                <i class="fas fa-eye mr-1"></i> Live Preview
                            </a>
                        </li>
                    </ul>
                </div>
                <div class="card-body p-0">
                    <div class="tab-content">
                        {{-- CODE EDITOR TAB --}}
                        <div class="tab-pane fade show active" id="tab-code" role="tabpanel">
                            <textarea name="html_content" id="html-editor" style="display:none;">{{ old('html_content', $template->html_content ?? $defaultHtml) }}</textarea>
                            <div id="codemirror-wrapper" style="height: 80vh; border: 1px solid #dee2e6;"></div>
                        </div>

                        {{-- PREVIEW TAB --}}
                        <div class="tab-pane fade" id="tab-preview" role="tabpanel">
                            <div class="d-flex justify-content-between align-items-center px-3 py-2 bg-light border-bottom">
                                <div class="btn-group btn-group-sm">
                                    <button type="button" class="btn btn-outline-secondary active" id="preview-desktop" title="Desktop">
                                        <i class="fas fa-desktop"></i>
                                    </button>
                                    <button type="button" class="btn btn-outline-secondary" id="preview-tablet" title="Tablet">
                                        <i class="fas fa-tablet-alt"></i>
                                    </button>
                                    <button type="button" class="btn btn-outline-secondary" id="preview-mobile" title="Mobile">
                                        <i class="fas fa-mobile-alt"></i>
                                    </button>
                                </div>
                                <button type="button" class="btn btn-sm btn-outline-primary" id="refresh-preview">
                                    <i class="fas fa-sync-alt mr-1"></i> Refresh
                                </button>
                            </div>
                            <div id="preview-container" style="display: flex; justify-content: center; background: #f4f6f9; padding: 16px;">
                                <iframe id="preview-iframe" style="width: 100%; height: 80vh; border: 1px solid #dee2e6; background: #fff; border-radius: 4px;" src="about:blank"></iframe>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</form>
@stop

@section('css')
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/codemirror/5.65.16/codemirror.min.css">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/codemirror/5.65.16/theme/dracula.min.css">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/codemirror/5.65.16/addon/fold/foldgutter.min.css">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/codemirror/5.65.16/addon/dialog/dialog.min.css">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/codemirror/5.65.16/addon/search/matchesonscrollbar.min.css">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/codemirror/5.65.16/addon/hint/show-hint.min.css">
<style>
    .CodeMirror {
        height: 100%;
        font-size: 13px;
        font-family: 'JetBrains Mono', 'Fira Code', 'Consolas', monospace;
    }
    .CodeMirror-fullscreen {
        position: fixed !important;
        top: 0; left: 0; right: 0; bottom: 0;
        z-index: 9999;
    }
    #codemirror-wrapper { position: relative; }
</style>
@stop

@section('js')
<script src="https://cdnjs.cloudflare.com/ajax/libs/codemirror/5.65.16/codemirror.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/codemirror/5.65.16/mode/xml/xml.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/codemirror/5.65.16/mode/javascript/javascript.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/codemirror/5.65.16/mode/css/css.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/codemirror/5.65.16/mode/htmlmixed/htmlmixed.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/codemirror/5.65.16/addon/edit/closetag.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/codemirror/5.65.16/addon/edit/matchtags.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/codemirror/5.65.16/addon/fold/foldcode.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/codemirror/5.65.16/addon/fold/foldgutter.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/codemirror/5.65.16/addon/fold/xml-fold.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/codemirror/5.65.16/addon/fold/brace-fold.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/codemirror/5.65.16/addon/search/search.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/codemirror/5.65.16/addon/search/searchcursor.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/codemirror/5.65.16/addon/search/jump-to-line.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/codemirror/5.65.16/addon/dialog/dialog.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/codemirror/5.65.16/addon/display/fullscreen.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/codemirror/5.65.16/addon/hint/show-hint.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/codemirror/5.65.16/addon/hint/html-hint.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/codemirror/5.65.16/addon/hint/xml-hint.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/codemirror/5.65.16/addon/hint/css-hint.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/codemirror/5.65.16/addon/hint/javascript-hint.min.js"></script>
<script>
$(document).ready(function() {
    // Initialize CodeMirror
    const textarea = document.getElementById('html-editor');
    const wrapper = document.getElementById('codemirror-wrapper');

    const editor = CodeMirror(wrapper, {
        value: textarea.value,
        mode: 'htmlmixed',
        theme: 'dracula',
        lineNumbers: true,
        lineWrapping: false,
        autoCloseTags: true,
        matchTags: { bothTags: true },
        foldGutter: true,
        gutters: ['CodeMirror-linenumbers', 'CodeMirror-foldgutter'],
        indentUnit: 2,
        tabSize: 2,
        indentWithTabs: false,
        extraKeys: {
            'Ctrl-Space': 'autocomplete',
            'F11': function(cm) {
                cm.setOption('fullScreen', !cm.getOption('fullScreen'));
            },
            'Esc': function(cm) {
                if (cm.getOption('fullScreen')) cm.setOption('fullScreen', false);
            },
            'Ctrl-S': function(cm) {
                // Sync and submit form
                textarea.value = cm.getValue();
                document.getElementById('template-form').submit();
            }
        }
    });

    // Sync CodeMirror content back to textarea before form submit
    document.getElementById('template-form').addEventListener('submit', function() {
        textarea.value = editor.getValue();
    });

    // Preview functionality
    function updatePreview() {
        const iframe = document.getElementById('preview-iframe');
        const doc = iframe.contentDocument || iframe.contentWindow.document;
        doc.open();
        doc.write(editor.getValue());
        doc.close();
    }

    // Update preview when switching to Preview tab
    $('a[data-toggle="pill"]').on('shown.bs.tab', function(e) {
        if (e.target.id === 'preview-tab') {
            updatePreview();
        }
        if (e.target.id === 'code-tab') {
            editor.refresh();
        }
    });

    // Manual refresh
    $('#refresh-preview').click(function() {
        updatePreview();
    });

    // Device preview toggles
    $('#preview-desktop').click(function() {
        $('#preview-iframe').css({ width: '100%', maxWidth: 'none' });
        $('.btn-group-sm .btn').removeClass('active');
        $(this).addClass('active');
    });

    $('#preview-tablet').click(function() {
        $('#preview-iframe').css({ width: '768px', maxWidth: '100%' });
        $('.btn-group-sm .btn').removeClass('active');
        $(this).addClass('active');
    });

    $('#preview-mobile').click(function() {
        $('#preview-iframe').css({ width: '375px', maxWidth: '100%' });
        $('.btn-group-sm .btn').removeClass('active');
        $(this).addClass('active');
    });

    // Refresh editor on window resize
    window.addEventListener('resize', function() {
        editor.refresh();
    });
});
</script>
@stop
