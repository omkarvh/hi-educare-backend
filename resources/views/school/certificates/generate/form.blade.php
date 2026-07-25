@extends('adminlte::page')

@section('title', 'Generate Documents')

@section('content_header')
<div class="d-flex flex-wrap align-items-center justify-content-between">
    <div>
        <h3 class="mb-0">Generate Documents</h3>
        <small class="text-muted">Print certificates &amp; ID cards for your students</small>
    </div>
    <a href="{{ route('school.certificate-templates.index') }}" class="btn gen-btn-ghost">
        <i class="fas fa-arrow-left mr-1"></i> Back to Templates
    </a>
</div>
@stop

@section('content')
@include('school.partials._alerts')

<form action="{{ route('school.generate-document.generate') }}" method="POST" target="_blank" id="gen-form">
    @csrf
    <input type="hidden" name="output_type" id="output_type" value="preview">

    {{-- ============ STEPS 1 & 2 — Controls (left) + large preview (right) ============ --}}
    <section class="gen-section">
        <div class="gen-section-body pt-3">
            <div class="row">
                {{-- Left column: all the selections --}}
                <div class="col-lg-7">
                    {{-- Step 1 --}}
                    <div class="gen-substep-head">
                        <span class="gen-step">1</span>
                        <div>
                            <h4 class="gen-section-title">Who is this for?</h4>
                            <p class="gen-section-sub">Pick a class &amp; section, then a single student or the whole section.</p>
                        </div>
                    </div>
                    <div class="row">
                        <div class="form-group col-sm-6">
                            <label class="gen-label">@term('class')</label>
                            <select id="class_id" class="form-control gen-select">
                                <option value="">Select class…</option>
                                @foreach($classes as $class)
                                    <option value="{{ $class->id }}">{{ $class->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="form-group col-sm-6">
                            <label class="gen-label">@term('section')</label>
                            <select name="section_id" id="section_id" class="form-control gen-select" disabled>
                                <option value="">Select a class first</option>
                            </select>
                        </div>
                        <div class="form-group col-12">
                            <label class="gen-label">Student</label>
                            <select name="student_id" id="student_id" class="form-control gen-select" disabled>
                                <option value="">Select a section first</option>
                            </select>
                        </div>
                    </div>

                    <hr class="gen-divider">

                    {{-- Step 2 --}}
                    <div class="gen-substep-head">
                        <span class="gen-step">2</span>
                        <div>
                            <h4 class="gen-section-title">Choose a design</h4>
                            <p class="gen-section-sub">Select a template and how it should be laid out.</p>
                        </div>
                    </div>
                    <div class="row">
                        <div class="form-group col-sm-7">
                            <label class="gen-label">Template</label>
                            <select name="template_id" id="template_id" class="form-control gen-select">
                                <option value="">Select template…</option>
                                @foreach($templates as $template)
                                    @php
                                        $t = $template->effective_thumbnail;
                                        $maxDim = max((float) $template->card_width_mm, (float) $template->card_height_mm);
                                        $isCert = $maxDim >= 150
                                            || \Illuminate\Support\Str::contains(strtolower($template->type . ' ' . $template->name), 'cert');
                                        $docType = $isCert ? 'certificate_page' : 'id_card_grid';
                                        $isInteractive = \Illuminate\Support\Str::contains($template->content ?? '', '[input:');
                                    @endphp
                                    <option value="{{ $template->id }}"
                                            data-w="{{ $template->card_width_mm }}"
                                            data-h="{{ $template->card_height_mm }}"
                                            data-has-back="{{ ($template->back_content || $template->back_content_json) ? 1 : 0 }}"
                                            data-thumb="{{ $t ? ($t['url'] ?? '') : '' }}"
                                            data-doctype="{{ $docType }}"
                                            data-interactive="{{ $isInteractive ? 1 : 0 }}"
                                            data-typelabel="{{ $template->type === 'student' ? 'Student' : \Illuminate\Support\Str::title(str_replace('_',' ',$template->type)) }}">
                                        {{ $template->name }}{{ $isInteractive ? ' ✎' : '' }}
                                    </option>
                                @endforeach
                            </select>
                            <small id="gen-tpl-note" class="gen-tpl-note" style="display:none;"></small>
                        </div>
                        <div class="form-group col-sm-5">
                            <label class="gen-label">Layout</label>
                            <select name="generation_mode" id="generation_mode" class="form-control gen-select">
                                <option value="id_card_grid">ID Card Grid</option>
                                <option value="certificate_page">Certificate</option>
                            </select>
                        </div>
                    </div>
                    <div class="gen-switch">
                        <div class="custom-control custom-switch custom-switch-off-danger custom-switch-on-success">
                            <input type="checkbox" class="custom-control-input" id="archive_document" name="archive_document" value="1">
                            <label class="custom-control-label" for="archive_document">Archive a digital copy</label>
                        </div>
                        <small class="text-muted d-block">Saves an exact replica to the system for future auditing and re-downloads.</small>
                    </div>
                </div>

                {{-- Right column: large live preview --}}
                <div class="col-lg-5">
                    <div class="gen-preview-wrap">
                        <div class="gen-preview-head">
                            <i class="far fa-eye mr-1"></i> Live preview
                        </div>
                        <div class="gen-preview" id="gen-preview">
                            <div class="gen-preview-empty" id="gen-preview-empty">
                                <i class="far fa-image"></i>
                                <span>Select a template to preview it here</span>
                            </div>
                            <img id="gen-preview-img" src="" alt="" style="display:none;">
                            <iframe id="gen-preview-frame" frameborder="0" scrolling="no" style="display:none;"></iframe>
                        </div>
                        <div class="gen-preview-caption" id="gen-preview-caption" style="display:none;">
                            <span class="gen-preview-name" id="gen-preview-name"></span>
                            <span class="gen-preview-chip" id="gen-preview-chip"></span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    {{-- ============ STEP 3 — Print layout (id_card_grid only) ============ --}}
    <section class="gen-section" id="gen-step-3">
        <div class="gen-section-head">
            <span class="gen-step">3</span>
            <div>
                <h4 class="gen-section-title">Sheet &amp; cutting setup</h4>
                <p class="gen-section-sub">Fine-tune the paper, card size and cut marks. Sensible defaults are ready to go.</p>
            </div>
        </div>
        <div class="gen-section-body">
            <div class="row">
                @include('school.certificates.generate._print_layout_panel')
            </div>
        </div>
    </section>

    {{-- ============ Action bar ============ --}}
    <div class="gen-actionbar">
        <div class="gen-actionbar-info">
            <div id="gen-error" class="gen-error" style="display:none;"></div>
            <div class="gen-actionbar-hint">
                <span id="gen-count" class="gen-count" style="display:none;"></span>
                <span id="gen-hint-text"><i class="fas fa-info-circle mr-1"></i> Opens in a new tab — nothing is saved unless you enable archiving.</span>
            </div>
        </div>
        <div class="gen-actionbar-btns">
            <button type="submit" onclick="document.getElementById('output_type').value='preview';" class="btn gen-btn-secondary">
                <i class="fas fa-eye mr-1"></i> Print Preview
            </button>
            <button type="submit" onclick="document.getElementById('output_type').value='pdf';" class="btn gen-btn-primary">
                <i class="fas fa-file-pdf mr-1"></i> Generate PDF
            </button>
        </div>
    </div>
</form>

{{-- HTML preview fallback: for templates without a saved thumbnail, render their
     placeholder-substituted markup in an iframe (same approach as the library). --}}
@php
    $genSearch = [
        '[student_name]', '[father_name]', '[admission_no]', '[roll_no]', '[class_section]', '[dob]', '[school_name]', '[staff_name]', '[designation]',
        '[school_logo_url]', '[logo]',
        '[staff_photo_url]', '[student_photo_url]', '[father_photo_url]', '[mother_photo_url]', '[photo]', '[avatar]', '[principal_signature_url]', '[signature_url]',
        '[qr_code_url]', '[barcode_url]', '[qr_code]', '[barcode]',
    ];
    $genReplace = [
        'STUDENT NAME', 'FATHER NAME', 'ADM-XXXX', 'ROLL-XX', 'Class X (A)', 'dd-mm-yyyy', 'School Name', 'STAFF NAME', 'DESIGNATION',
        '/local-cdn-cache/images/placeholder-logo.svg', '/local-cdn-cache/images/placeholder-logo.svg',
        '/local-cdn-cache/images/placeholder-avatar.svg', '/local-cdn-cache/images/placeholder-avatar.svg', '/local-cdn-cache/images/placeholder-avatar.svg', '/local-cdn-cache/images/placeholder-avatar.svg', '/local-cdn-cache/images/placeholder-avatar.svg', '/local-cdn-cache/images/placeholder-avatar.svg', '/local-cdn-cache/images/placeholder-avatar.svg', '/local-cdn-cache/images/placeholder-avatar.svg',
        '/local-cdn-cache/images/placeholder-qr.svg', '/local-cdn-cache/images/placeholder-qr.svg', '/local-cdn-cache/images/placeholder-qr.svg', '/local-cdn-cache/images/placeholder-qr.svg',
    ];
    $genPreviewHtml = [];
    foreach ($templates as $tpl) {
        if ($tpl->effective_thumbnail || empty($tpl->content)) {
            continue;
        }
        $body = str_replace($genSearch, $genReplace, html_entity_decode($tpl->content, ENT_QUOTES, 'UTF-8'));
        $genPreviewHtml[$tpl->id] = '<style>html,body{margin:0}body{padding:8px;display:flex;justify-content:center;align-items:center;min-height:100vh;box-sizing:border-box;zoom:.6;}</style>' . $body;
    }
@endphp
<script>window.genPreviewHtml = @json($genPreviewHtml);</script>
@stop

@section('css')
<style>
    /* ---- Buttons (mirrors Templates Library) ---- */
    .gen-btn-ghost {
        background: #fff; color: #4b5563 !important;
        border: 1px solid #d1d5db; border-radius: 8px; padding: 8px 14px;
        transition: background-color .15s ease, border-color .15s ease;
    }
    .gen-btn-ghost:hover { background: #f9fafb; border-color: #9ca3af; }
    .gen-btn-primary {
        background: linear-gradient(135deg, var(--tpl-primary-2), var(--tpl-primary));
        color: #fff !important; border: none; font-weight: 600; border-radius: 8px;
        padding: 9px 22px; box-shadow: 0 2px 8px color-mix(in srgb, var(--tpl-primary) 30%, transparent);
        transition: box-shadow .15s ease, filter .15s ease;
    }
    .gen-btn-primary:hover { filter: brightness(1.06); box-shadow: 0 4px 14px color-mix(in srgb, var(--tpl-primary) 40%, transparent); }
    .gen-btn-secondary {
        background: #fff; color: var(--tpl-primary) !important; border: 1px solid var(--tpl-primary-border);
        font-weight: 600; border-radius: 8px; padding: 9px 18px;
        transition: background-color .15s ease, border-color .15s ease;
    }
    .gen-btn-secondary:hover { background: var(--tpl-primary-soft); border-color: var(--tpl-primary-border); }

    /* ---- Section cards ---- */
    #gen-form { padding-bottom: 6px; }
    .gen-section {
        background: #fff; border: 1px solid var(--tpl-border); border-radius: 10px;
        margin-bottom: 10px; overflow: hidden;
        transition: box-shadow .18s ease, border-color .18s ease;
    }
    .gen-section:hover { border-color: var(--tpl-primary-border); box-shadow: 0 6px 20px rgba(17,24,39,.06); }
    .gen-section-head {
        display: flex; align-items: center; gap: 10px;
        padding: 9px 16px; border-bottom: 1px solid #f3f4f6;
    }
    .gen-step {
        flex-shrink: 0; width: 24px; height: 24px; border-radius: 999px;
        background: var(--tpl-primary-soft); color: var(--tpl-primary); font-weight: 700; font-size: 12px;
        display: inline-flex; align-items: center; justify-content: center;
    }
    .gen-section-title { font-size: .95rem; font-weight: 600; color: #111827; margin: 0; line-height: 1.2; }
    .gen-section-sub { font-size: .78rem; color: #6b7280; margin: 1px 0 0; line-height: 1.2; }
    .gen-section-body { padding: 12px 16px 0; }
    .gen-section-body .form-group { margin-bottom: 10px; }

    /* Sub-step headers inside the combined left column */
    .gen-substep-head { display: flex; align-items: center; gap: 10px; margin-bottom: 12px; }
    .gen-divider { border: 0; border-top: 1px solid #f0f1f3; margin: 14px 0; }

    /* ---- Inputs ---- */
    .gen-label {
        font-size: .74rem; font-weight: 600; color: #374151;
        text-transform: uppercase; letter-spacing: .02em; margin-bottom: 4px;
    }
    .gen-select.form-control {
        border-radius: 8px; border-color: #d1d5db; height: calc(2.5rem + 2px);
    }
    .gen-select.form-control:focus { border-color: var(--tpl-primary-border); box-shadow: 0 0 0 3px color-mix(in srgb, var(--tpl-primary-2) 12%, transparent); }

    /* Select2 to match the rounded look */
    .select2-container--bootstrap4 .select2-selection {
        border-radius: 8px !important; border-color: #d1d5db !important;
        height: calc(2.5rem + 2px) !important;
    }
    .select2-container--bootstrap4 .select2-selection__rendered { line-height: 2.4rem !important; }
    .select2-container--bootstrap4 .select2-selection__arrow { height: 100% !important; }
    .select2-container--bootstrap4.select2-container--focus .select2-selection {
        border-color: var(--tpl-primary-border) !important; box-shadow: 0 0 0 3px color-mix(in srgb, var(--tpl-primary-2) 12%, transparent) !important;
    }

    .gen-tpl-note {
        display: block; margin-top: 6px; font-size: .76rem; line-height: 1.35;
        color: #92400e; background: #fffbeb; border: 1px solid #fde68a;
        border-radius: 6px; padding: 6px 9px;
    }

    .gen-switch {
        display: flex; align-items: baseline; flex-wrap: wrap; gap: 4px 12px;
        padding: 9px 12px; background: #f9fafb; border: 1px solid #f3f4f6; border-radius: 8px;
    }
    .gen-switch .custom-switch { margin-bottom: 0; }

    /* ---- Live preview (large, right column) ---- */
    .gen-preview-wrap { position: sticky; top: 12px; }
    .gen-preview-head {
        font-size: .74rem; font-weight: 600; text-transform: uppercase; letter-spacing: .02em;
        color: #6b7280; margin-bottom: 6px;
    }
    .gen-preview {
        height: 400px; border: 1px dashed #d1d5db; border-radius: 10px;
        background: #f9fafb; display: flex; flex-direction: column;
        align-items: center; justify-content: center; padding: 14px; position: relative; overflow: hidden;
    }
    .gen-preview-empty { text-align: center; color: #9ca3af; }
    .gen-preview-empty i { font-size: 2.4rem; display: block; margin-bottom: 8px; }
    .gen-preview-empty span { font-size: .82rem; }
    #gen-preview-img { max-width: 100%; max-height: 100%; object-fit: contain; border-radius: 6px; }
    #gen-preview-frame { width: 100%; height: 100%; border: none; pointer-events: none; background: #fff; border-radius: 6px; }
    .gen-preview-caption {
        display: flex; align-items: center; gap: 8px; margin-top: 10px; flex-wrap: wrap; justify-content: center;
    }

    @media (max-width: 991px) {
        .gen-preview-wrap { position: static; margin-top: 6px; }
        .gen-preview { height: 300px; }
    }
    .gen-preview-name { font-size: .85rem; font-weight: 600; color: #111827; }
    .gen-preview-chip {
        font-size: .68rem; border-radius: 999px; padding: 2px 9px;
        background: #ecfdf5; color: #047857;
    }

    /* ---- Restyle the nested print-layout panel to fit the premium look ---- */
    #print-layout-panel { padding: 0; }
    #print-layout-panel > .card {
        border: 1px solid var(--tpl-border) !important; border-radius: 10px; box-shadow: none !important;
        margin-bottom: 0 !important;
    }
    #print-layout-panel > .card > .card-header {
        background: #f9fafb; border-bottom: 1px solid #f3f4f6; border-radius: 10px 10px 0 0;
    }
    #print-layout-panel > .card > .card-body { padding-top: .5rem; padding-bottom: .1rem; }
    #print-layout-panel .form-group { margin-bottom: .5rem; }

    /* ---- Action bar ---- */
    .gen-actionbar {
        display: flex; flex-wrap: wrap; gap: 12px; align-items: center; justify-content: space-between;
        background: #fff; border: 1px solid var(--tpl-border); border-radius: 10px; padding: 10px 18px;
        position: sticky; bottom: 10px; box-shadow: 0 6px 20px rgba(17,24,39,.1);
    }
    .gen-actionbar-info { display: flex; flex-direction: column; gap: 4px; min-width: 0; }
    .gen-actionbar-hint { font-size: .8rem; color: #6b7280; display: flex; align-items: center; gap: 10px; flex-wrap: wrap; }
    .gen-actionbar-btns { display: flex; gap: 10px; }
    .gen-count {
        display: inline-flex; align-items: center; font-size: .78rem; font-weight: 600;
        color: var(--tpl-primary-deep); background: var(--tpl-primary-soft); border-radius: 999px; padding: 2px 10px;
    }
    .gen-error {
        font-size: .82rem; font-weight: 500; color: #b91c1c;
        background: #fef2f2; border: 1px solid #fecaca; border-radius: 8px; padding: 6px 12px;
    }
    /* Invalid field highlight (works with the Select2 wrapper) */
    .has-gen-error .select2-selection,
    .has-gen-error .form-control { border-color: #dc2626 !important; }

    @media (max-width: 767px) {
        .gen-actionbar { position: static; }
        .gen-actionbar-btns { width: 100%; }
        .gen-actionbar-btns .btn { flex: 1; }
    }
</style>
@stop

@section('js')
<script>
    $(document).ready(function () {
        // Searchable, consistent dropdowns
        $('.gen-select').select2({ theme: 'bootstrap4', width: '100%' });

        // --- Class → Section ---
        $('#class_id').on('change', function () {
            var classId = $(this).val();
            var $section = $('#section_id');
            var $student = $('#student_id');

            $student.prop('disabled', true)
                    .html('<option value="">Select a section first</option>').trigger('change.select2');

            if (!classId) {
                $section.prop('disabled', true)
                        .html('<option value="">Select a class first</option>').trigger('change.select2');
                return;
            }

            $section.prop('disabled', true)
                    .html('<option value="">Loading…</option>').trigger('change.select2');

            var url = '{{ route("school.get-sections", ["class_id" => ":class_id"]) }}'.replace(':class_id', classId);
            $.getJSON(url, function (data) {
                if (data.length > 0) {
                    var opts = '<option value="">Select section…</option>';
                    $.each(data, function (i, v) { opts += '<option value="' + v.id + '">' + v.name + '</option>'; });
                    $section.prop('disabled', false).html(opts).trigger('change.select2');
                } else {
                    $section.prop('disabled', true)
                            .html('<option value="">No sections found</option>').trigger('change.select2');
                }
            });
        });

        // --- Section → Student ---
        var studentCount = 0; // total students in the loaded section

        $('#section_id').on('change', function () {
            var sectionId = $(this).val();
            var $student = $('#student_id');
            studentCount = 0;

            if (!sectionId) {
                $student.prop('disabled', true)
                        .html('<option value="">Select a section first</option>').trigger('change.select2');
                updateStudentCount();
                return;
            }

            $student.prop('disabled', true)
                    .html('<option value="">Loading…</option>').trigger('change.select2');
            updateStudentCount();

            var url = '{{ route("school.get-students-by-section", ["section_id" => ":section_id"]) }}'.replace(':section_id', sectionId);
            $.getJSON(url, function (data) {
                studentCount = data.length;
                var opts = '<option value="all">All students in section</option>';
                $.each(data, function (i, s) {
                    var name = [s.first_name, s.last_name].filter(Boolean).join(' ');
                    opts += '<option value="' + s.id + '">' + s.roll_no + ' — ' + name + '</option>';
                });
                $student.prop('disabled', false).html(opts).trigger('change.select2');
                updateStudentCount(); // defaults to "All students"
            });
        });

        // --- Live count of who will be generated ---
        function updateStudentCount() {
            var v = $('#student_id').val();
            var $c = $('#gen-count');
            if (!v) { $c.hide(); return; }
            var n = (v === 'all') ? studentCount : 1;
            var label = (n === 1) ? '1 student' : n + ' students';
            $c.html('<i class="fas fa-users mr-1"></i>' + label + ' selected').show();
        }
        $('#student_id').on('change', function () {
            updateStudentCount();
            $(this).closest('.form-group').removeClass('has-gen-error');
            maybeClearError();
        });

        // --- Show the sheet-setup step only for the grid layout ---
        function toggleStep3() {
            $('#gen-step-3').toggle($('#generation_mode').val() === 'id_card_grid');
        }
        $('#generation_mode').on('change', toggleStep3);
        toggleStep3();

        // --- Template live preview + smart layout default ---
        var htmlMap = window.genPreviewHtml || {};
        $('#template_id').on('change', function () {
            var opt = this.options[this.selectedIndex];
            var thumb = opt ? opt.getAttribute('data-thumb') : '';
            var html = opt ? htmlMap[opt.value] : '';
            var $img = $('#gen-preview-img'), $frame = $('#gen-preview-frame'),
                $empty = $('#gen-preview-empty'), $cap = $('#gen-preview-caption');

            // Smart-default the Layout from the template's shape (still overridable).
            var doctype = opt ? opt.getAttribute('data-doctype') : '';
            if (doctype) {
                $('#generation_mode').val(doctype).trigger('change.select2');
                toggleStep3();
            }

            // Interactive templates (fill-in fields) need a single student.
            var interactive = opt && opt.getAttribute('data-interactive') === '1';
            var $note = $('#gen-tpl-note');
            if (interactive) {
                $note.html('<i class="fas fa-i-cursor mr-1"></i>This design has fill-in fields — pick a single student (not “All”); you’ll enter the details on the next step.').show();
            } else {
                $note.hide().empty();
            }

            // Clear any prior validation state on this field.
            $(this).closest('.form-group').removeClass('has-gen-error');
            maybeClearError();

            function showCaption() {
                $('#gen-preview-name').text(opt.textContent.trim());
                $('#gen-preview-chip').text(opt.getAttribute('data-typelabel') || '');
                $cap.css('display', 'flex');
            }

            if (opt && opt.value && thumb) {
                $frame.hide().removeAttr('srcdoc');
                $img.attr('src', thumb).show();
                $empty.hide();
                showCaption();
            } else if (opt && opt.value && html) {
                $img.hide();
                $frame.attr('srcdoc', html).show();
                $empty.hide();
                showCaption();
            } else if (opt && opt.value) {
                $img.hide(); $frame.hide().removeAttr('srcdoc'); $cap.hide();
                $empty.show().find('span').text('No preview available for this template');
            } else {
                $img.hide(); $frame.hide().removeAttr('srcdoc'); $cap.hide();
                $empty.show().find('span').text('Select a template to preview it here');
            }
        });

        // --- Validation (Select2 hides the native control, so we gate submit ourselves) ---
        function showError(msg) {
            var $e = $('#gen-error');
            if (!msg) { $e.hide().empty(); return; }
            $e.html('<i class="fas fa-exclamation-circle mr-1"></i>' + msg).show();
        }
        function maybeClearError() {
            if ($('#student_id').val() && $('#template_id').val()) showError(null);
        }
        $('#gen-form').on('submit', function (e) {
            var missing = [];
            $('.gen-select').closest('.form-group').removeClass('has-gen-error');

            if (!$('#student_id').val()) missing.push('#student_id');
            if (!$('#template_id').val()) missing.push('#template_id');

            if (missing.length) {
                e.preventDefault();
                missing.forEach(function (sel) { $(sel).closest('.form-group').addClass('has-gen-error'); });
                var what = (missing.length === 2)
                    ? 'a student and a template'
                    : (missing[0] === '#student_id' ? 'a student (or “All students in section”)' : 'a template');
                showError('Please choose ' + what + ' before generating.');
                var top = $(missing[0]).closest('.form-group').offset().top - 90;
                $('html, body').animate({ scrollTop: top }, 250);
                return false;
            }

            // Interactive templates can only be generated for one student at a time.
            var tplOpt = document.getElementById('template_id');
            tplOpt = tplOpt.options[tplOpt.selectedIndex];
            var interactive = tplOpt && tplOpt.getAttribute('data-interactive') === '1';
            if (interactive && $('#student_id').val() === 'all') {
                e.preventDefault();
                $('#student_id').closest('.form-group').addClass('has-gen-error');
                showError('This design has fill-in fields, so it can only be generated for one student at a time — please pick a single student instead of “All”.');
                var top2 = $('#student_id').closest('.form-group').offset().top - 90;
                $('html, body').animate({ scrollTop: top2 }, 250);
                return false;
            }

            showError(null);
        });
    });
</script>
@stop
