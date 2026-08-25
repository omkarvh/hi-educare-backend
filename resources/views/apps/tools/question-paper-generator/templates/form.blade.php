@extends('adminlte::page')
@section('title', isset($template) ? 'Edit Template' : 'New Template')

@section('content_header')
<div class="row mb-2">
    <div class="col-sm-6"><h1 class="m-0"><i class="fas fa-palette mr-2"></i>{{ isset($template) ? 'Edit' : 'Create' }} Template</h1></div>
    <div class="col-sm-6"><ol class="breadcrumb float-sm-right"><li class="breadcrumb-item"><a href="{{ route('school.apps.qpg.templates.index') }}">Templates</a></li><li class="breadcrumb-item active">{{ isset($template) ? 'Edit' : 'Create' }}</li></ol></div>
</div>
@stop

@section('content')
<a href="{{ route('school.apps.qpg.templates.index') }}" class="btn btn-outline-secondary btn-sm mb-3"><i class="fas fa-arrow-left mr-1"></i> Back</a>

@if(isset($template) && $template->school_id === null)
<div class="alert alert-info"><i class="fas fa-info-circle mr-1"></i> This is a <strong>system template</strong>. Saving will create a custom copy for your school — the original won't be modified.</div>
@endif

<form method="POST" action="{{ isset($template) ? route('school.apps.qpg.templates.update', $template) : route('school.apps.qpg.templates.store') }}">
    @csrf
    @if(isset($template)) @method('PUT') @endif

    <div class="row">
        {{-- Left: Form --}}
        <div class="col-md-7">
            {{-- Basic Info --}}
            <div class="card card-primary">
                <div class="card-header"><h3 class="card-title"><i class="fas fa-info-circle mr-1"></i> Basic Info</h3></div>
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-8">
                            <div class="form-group">
                                <label>Template Name *</label>
                                <input type="text" name="name" class="form-control" value="{{ old('name', $template->name ?? '') }}" required placeholder="e.g. My School Annual Exam">
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="form-group">
                                <label>Style *</label>
                                <select name="style_type" class="form-control" required>
                                    <option value="cbse" {{ old('style_type', $template->style_type ?? 'cbse') == 'cbse' ? 'selected' : '' }}>CBSE / Formal</option>
                                    <option value="unit_test" {{ old('style_type', $template->style_type ?? '') == 'unit_test' ? 'selected' : '' }}>Unit Test / Compact</option>
                                </select>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            {{-- Colors --}}
            <div class="card card-info">
                <div class="card-header"><h3 class="card-title"><i class="fas fa-fill-drip mr-1"></i> Colors</h3></div>
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label>Header Background</label>
                                <div class="input-group">
                                    <input type="color" name="color_header_bg" value="{{ old('color_header_bg', $config['colors']['header_bg'] ?? '#1a3c5e') }}" class="form-control form-control-color" style="width:50px; padding:2px;" id="color_header_bg">
                                    <input type="text" class="form-control" value="{{ $config['colors']['header_bg'] ?? '#1a3c5e' }}" id="color_header_bg_text" readonly>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label>Header Text</label>
                                <div class="input-group">
                                    <input type="color" name="color_header_text" value="{{ old('color_header_text', $config['colors']['header_text'] ?? '#ffffff') }}" class="form-control form-control-color" style="width:50px; padding:2px;" id="color_header_text">
                                    <input type="text" class="form-control" value="{{ $config['colors']['header_text'] ?? '#ffffff' }}" id="color_header_text_text" readonly>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label>Section Divider</label>
                                <div class="input-group">
                                    <input type="color" name="color_section_divider" value="{{ old('color_section_divider', $config['colors']['section_divider'] ?? '#1a3c5e') }}" class="form-control form-control-color" style="width:50px; padding:2px;" id="color_section_divider">
                                    <input type="text" class="form-control" value="{{ $config['colors']['section_divider'] ?? '#1a3c5e' }}" id="color_section_divider_text" readonly>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label>Body Text</label>
                                <div class="input-group">
                                    <input type="color" name="color_body_text" value="{{ old('color_body_text', $config['colors']['body_text'] ?? '#000000') }}" class="form-control form-control-color" style="width:50px; padding:2px;" id="color_body_text">
                                    <input type="text" class="form-control" value="{{ $config['colors']['body_text'] ?? '#000000' }}" id="color_body_text_text" readonly>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            {{-- Typography --}}
            <div class="card card-warning">
                <div class="card-header"><h3 class="card-title"><i class="fas fa-font mr-1"></i> Typography</h3></div>
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label>Font Family</label>
                                <select name="typography_font" class="form-control" id="typography_font">
                                    @foreach(['Times New Roman', 'Arial', 'Helvetica', 'Courier New', 'Georgia', 'Verdana'] as $f)
                                        <option value="{{ $f }}" {{ ($config['typography']['font_family'] ?? 'Times New Roman') == $f ? 'selected' : '' }}>{{ $f }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label>Line Spacing</label>
                                <select name="typography_line_spacing" class="form-control" id="typography_line_spacing">
                                    @foreach([1.0, 1.2, 1.3, 1.5, 1.8, 2.0] as $s)
                                        <option value="{{ $s }}" {{ ($config['typography']['line_spacing'] ?? 1.5) == $s ? 'selected' : '' }}>{{ $s }}x</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label>Question Font Size (pt)</label>
                                <input type="number" name="typography_question_size" class="form-control" value="{{ $config['typography']['question_font_size'] ?? 11 }}" min="8" max="16" id="typography_question_size">
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label>Heading Font Size (pt)</label>
                                <input type="number" name="typography_heading_size" class="form-control" value="{{ $config['typography']['heading_font_size'] ?? 13 }}" min="10" max="20" id="typography_heading_size">
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            {{-- Layout Options --}}
            <div class="card card-secondary">
                <div class="card-header"><h3 class="card-title"><i class="fas fa-sliders-h mr-1"></i> Layout Options</h3></div>
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label>Logo Position</label>
                                <select name="cover_page_logo_position" class="form-control">
                                    @foreach(['left' => 'Left', 'center' => 'Center', 'right' => 'Right'] as $k => $v)
                                        <option value="{{ $k }}" {{ ($config['cover_page']['logo_position'] ?? 'left') == $k ? 'selected' : '' }}>{{ $v }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label>Bilingual Layout</label>
                                <select name="language_layout" class="form-control">
                                    <option value="stacked" {{ ($config['language']['bilingual_layout'] ?? 'stacked') == 'stacked' ? 'selected' : '' }}>Stacked (Hindi below English)</option>
                                    <option value="side_by_side" {{ ($config['language']['bilingual_layout'] ?? '') == 'side_by_side' ? 'selected' : '' }}>Side by Side</option>
                                </select>
                            </div>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-4"><div class="form-check"><input type="checkbox" name="cover_page_show" value="1" class="form-check-input" {{ ($config['cover_page']['show'] ?? true) ? 'checked' : '' }}><label class="form-check-label">Show Cover/Header</label></div></div>
                        <div class="col-md-4"><div class="form-check"><input type="checkbox" name="sections_show_marks" value="1" class="form-check-input" {{ ($config['sections']['show_marks_breakup_header'] ?? true) ? 'checked' : '' }}><label class="form-check-label">Marks Breakup Header</label></div></div>
                        <div class="col-md-4"><div class="form-check"><input type="checkbox" name="sections_show_instructions" value="1" class="form-check-input" {{ ($config['sections']['show_per_section_instructions'] ?? true) ? 'checked' : '' }}><label class="form-check-label">Section Instructions</label></div></div>
                        <div class="col-md-4 mt-2"><div class="form-check"><input type="checkbox" name="sections_page_break" value="1" class="form-check-input" {{ ($config['sections']['page_break_between_sections'] ?? false) ? 'checked' : '' }}><label class="form-check-label">Page Break Between Sections</label></div></div>
                        <div class="col-md-4 mt-2"><div class="form-check"><input type="checkbox" name="cover_page_watermark" value="1" class="form-check-input" {{ ($config['cover_page']['show_watermark'] ?? false) ? 'checked' : '' }}><label class="form-check-label">Show Watermark</label></div></div>
                        <div class="col-md-4 mt-2"><div class="form-check"><input type="checkbox" name="student_info_show" value="1" class="form-check-input" {{ ($config['student_info']['show'] ?? true) ? 'checked' : '' }}><label class="form-check-label">Candidate Info (Roll No / Name / Date)</label></div></div>
                        <div class="col-md-4 mt-2"><div class="form-check"><input type="checkbox" name="footer_page_numbers" value="1" class="form-check-input" {{ ($config['footer']['show_page_numbers'] ?? true) ? 'checked' : '' }}><label class="form-check-label">Page Numbers in Footer</label></div></div>
                        <div class="col-md-4 mt-2"><div class="form-check"><input type="checkbox" name="sections_answer_space" value="1" class="form-check-input" {{ ($config['sections']['answer_space'] ?? false) ? 'checked' : '' }}><label class="form-check-label">Answer Space (ruled lines for written answers)</label></div></div>
                    </div>
                </div>
            </div>

            <button type="submit" class="btn btn-primary btn-lg mb-3"><i class="fas fa-save mr-1"></i> {{ isset($template) && $template->school_id === null ? 'Save as Custom Copy' : 'Save Template' }}</button>
        </div>

        {{-- Right: Live Preview --}}
        <div class="col-md-5">
            <div class="card" style="position: sticky; top: 70px;">
                <div class="card-header bg-dark text-white"><h3 class="card-title"><i class="fas fa-eye mr-1"></i> Live Preview</h3></div>
                <div class="card-body p-0" id="live-preview">
                    <div style="transform: scale(0.7); transform-origin: top left; width: 142.8%; border: 1px solid #ddd; background: #fff; box-shadow: 0 2px 8px rgba(0,0,0,0.1);">
                        {{-- Header --}}
                        <div id="preview-header" style="background: {{ $config['colors']['header_bg'] ?? '#1a3c5e' }}; color: {{ $config['colors']['header_text'] ?? '#fff' }}; padding: 12px 20px;">
                            @php $school = auth()->user()->school; @endphp
                            <table style="width:100%;"><tr>
                                @if($school && $school->logo)
                                    <td style="width:45px; vertical-align:middle;"><img src="{{ \App\Support\Media::url($school->logo) }}" alt="Logo" style="max-height:35px; max-width:35px; border-radius:3px;"></td>
                                @endif
                                <td style="vertical-align:middle;">
                                    <h3 style="margin:0; font-size: 16pt;">{{ $school->name ?? 'Your School Name' }}</h3>
                                    @if($school && $school->address)<div style="font-size:7pt; opacity:0.8;">{{ Str::limit($school->address, 60) }}</div>@endif
                                    <p style="margin: 3px 0 0; font-size: 11pt;">Mathematics — Class X | Max Marks: 80 | Time: 3 hours</p>
                                </td>
                            </tr></table>
                        </div>
                        {{-- Meta --}}
                        <table style="width:100%; border-collapse:collapse; font-size:9pt; margin:0;">
                            <tr><td style="padding:4px 8px; border:1px solid #ccc; font-weight:bold; background:#f5f5f5; width:25%;">Subject</td><td style="padding:4px 8px; border:1px solid #ccc;">Mathematics</td><td style="padding:4px 8px; border:1px solid #ccc; font-weight:bold; background:#f5f5f5; width:25%;">Class</td><td style="padding:4px 8px; border:1px solid #ccc;">X</td></tr>
                            <tr><td style="padding:4px 8px; border:1px solid #ccc; font-weight:bold; background:#f5f5f5;">Date</td><td style="padding:4px 8px; border:1px solid #ccc;">___________</td><td style="padding:4px 8px; border:1px solid #ccc; font-weight:bold; background:#f5f5f5;">Roll No.</td><td style="padding:4px 8px; border:1px solid #ccc;">___________</td></tr>
                        </table>
                        {{-- Instructions --}}
                        <div style="background:#f9f9f9; border:1px solid #ddd; padding:6px 10px; margin:8px 10px; font-size:9pt;">
                            <strong>General Instructions:</strong> All questions are compulsory. Internal choices are provided.
                        </div>
                        {{-- Section --}}
                        <div id="preview-section" style="background: {{ $config['colors']['section_divider'] ?? '#1a3c5e' }}; color:#fff; padding:4px 12px; margin:8px 0 4px; font-weight:bold; font-size:11pt;">
                            Section A — Multiple Choice Questions [1 × 10 = 10 marks]
                        </div>
                        {{-- Questions --}}
                        <div id="preview-body" style="padding: 4px 15px; font-family: '{{ $config['typography']['font_family'] ?? 'Times New Roman' }}'; font-size: {{ $config['typography']['question_font_size'] ?? 11 }}pt; line-height: {{ $config['typography']['line_spacing'] ?? 1.5 }}; color: {{ $config['colors']['body_text'] ?? '#000' }};">
                            <p style="margin:4px 0;"><strong>Q1.</strong> What is the value of sin 30°? <span style="float:right; color:#999; font-size:9pt;">[1]</span></p>
                            <p style="margin:0 0 6px 15px; color:#555; font-size:9pt;">(a) 0 &nbsp;&nbsp; (b) ½ &nbsp;&nbsp; (c) 1 &nbsp;&nbsp; (d) √3/2</p>
                            <p style="margin:4px 0;"><strong>Q2.</strong> Find the HCF of 12 and 18. <span style="float:right; color:#999; font-size:9pt;">[1]</span></p>
                            <p style="margin:0 0 6px 15px; color:#555; font-size:9pt;">(a) 2 &nbsp;&nbsp; (b) 4 &nbsp;&nbsp; (c) 6 &nbsp;&nbsp; (d) 12</p>

                            <div id="preview-section2" style="background: {{ $config['colors']['section_divider'] ?? '#1a3c5e' }}; color:#fff; padding:4px 12px; margin:10px -15px 4px; font-weight:bold; font-size:11pt;">
                                Section B — Short Answer [3 × 5 = 15 marks]
                            </div>
                            <p style="margin:4px 0;"><strong>Q11.</strong> Prove that √2 is irrational. <span style="float:right; color:#999; font-size:9pt;">[3]</span></p>
                            <p style="margin:4px 0;"><strong>Q12.</strong> Find the zeroes of the polynomial p(x) = x² – 3x + 2. <span style="float:right; color:#999; font-size:9pt;">[3]</span></p>
                        </div>
                        <div style="text-align:center; padding:8px; font-size:9pt; color:#999; border-top:1px solid #eee;">— End of Paper —</div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</form>
@stop

@section('js')
<script>
$(function() {
    // Sync color pickers to text display
    $('input[type="color"]').on('input', function() {
        $(this).closest('.input-group').find('input[type="text"]').val($(this).val());
        updatePreview();
    });

    // Live preview updates
    $('select, input').on('change input', function() { updatePreview(); });

    function updatePreview() {
        var hBg = $('#color_header_bg').val();
        var hText = $('#color_header_text').val();
        var sDivider = $('#color_section_divider').val();
        var bText = $('#color_body_text').val();
        var font = $('#typography_font').val();
        var fontSize = $('#typography_question_size').val() + 'pt';
        var lineSpacing = $('#typography_line_spacing').val();

        $('#preview-header').css({ background: hBg, color: hText });
        $('#preview-section, #preview-section2').css({ background: sDivider });
        $('#preview-body').css({
            'font-family': "'" + font + "'",
            'font-size': fontSize,
            'line-height': lineSpacing,
            color: bText
        });
    }
});
</script>
@stop
