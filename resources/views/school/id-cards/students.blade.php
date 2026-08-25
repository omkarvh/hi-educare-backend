@extends('adminlte::page')

@section('title', 'Student ID Cards')

@section('content_header')@stop

@section('content')
@include('school.id-cards._header', ['activeTab' => 'students'])
@include('school.partials._alerts')

{{-- Step 1 — who --}}
<div class="tpl-card mb-3">
    <div class="tpl-card-head">
        <div class="tpl-card-title"><i class="fas fa-filter"></i> Choose a @term('class')</div>
    </div>
    <form action="{{ route('school.id-cards.students') }}" method="GET" id="filter-form">
        <div class="tpl-card-body tpl-form">
            <div class="row">
                <div class="form-group col-md-4">
                    <label>@term('class')</label>
                    <select name="class_id" class="form-control idc-select" id="class-filter">
                        <option value="">-- Select @term('class') --</option>
                        @foreach($classes as $class)
                        <option value="{{ $class->id }}" {{ request('class_id') == $class->id ? 'selected' : '' }}>{{ $class->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="form-group col-md-4">
                    <label>@term('section')</label>
                    <select name="section_id" class="form-control idc-select" id="section-filter" {{ $sections->isEmpty() ? 'disabled' : '' }}>
                        <option value="">-- All @terms('section') --</option>
                        @foreach($sections as $section)
                        <option value="{{ $section->id }}" {{ request('section_id') == $section->id ? 'selected' : '' }}>{{ $section->name }}</option>
                        @endforeach
                    </select>
                    @if($sections->isEmpty())
                    <small class="text-muted">Pick a @term('class') first — @terms('section') load automatically.</small>
                    @endif
                </div>
                <div class="form-group col-md-4">
                    <label>&nbsp;</label>
                    <div class="text-muted small pt-2" id="filter-loading" style="display:none;">
                        <i class="fas fa-spinner fa-spin mr-1"></i> Loading students…
                    </div>
                </div>
            </div>
        </div>
        <div class="tpl-card-foot">
            <a href="{{ route('school.id-cards.students') }}" class="btn tpl-btn-ghost"><i class="fas fa-redo mr-1"></i>Reset</a>
            <button type="submit" class="btn tpl-btn-primary"><i class="fas fa-search mr-1"></i>Show Students</button>
        </div>
    </form>
</div>

{{-- Step 2 — design + who exactly + print --}}
<div class="tpl-card">
    <div class="tpl-card-head">
        <div class="tpl-card-title"><i class="fas fa-id-card"></i> Print Cards</div>
        <div>
            @if($missingPhotos > 0)
            <span class="tpl-chip is-amber mr-1" title="These students will print with an empty photo box">
                <i class="fas fa-user-slash mr-1"></i>{{ $missingPhotos }} without photo
            </span>
            @endif
            <span class="tpl-chip is-indigo"><span id="selected-count">0</span>&nbsp;selected</span>
        </div>
    </div>

    <form action="{{ route('school.id-cards.students.generate') }}" method="POST" target="_blank" id="generate-form">
        @csrf
        <div class="tpl-card-body tpl-form">
            <div class="row">
                {{-- Left: the choices --}}
                <div class="col-lg-8">
                    <div class="row">
                        <div class="form-group col-md-6">
                            <label>Card Design <span class="text-danger">*</span></label>
                            <select name="template_id" class="form-control" id="template-select">
                                <option value="">-- Select a design --</option>
                                @foreach($templates as $template)
                                @php
                                    $thumb = $template->effective_thumbnail;
                                    $size = ($template->card_width_mm && $template->card_height_mm)
                                        ? rtrim(rtrim(number_format((float) $template->card_width_mm, 1), '0'), '.')
                                          . ' × ' . rtrim(rtrim(number_format((float) $template->card_height_mm, 1), '0'), '.') . ' mm'
                                        : 'Size not set';
                                @endphp
                                <option value="{{ $template->id }}"
                                        data-w="{{ $template->card_width_mm }}"
                                        data-h="{{ $template->card_height_mm }}"
                                        data-has-back="{{ ($template->back_content || $template->back_content_json) ? 1 : 0 }}"
                                        data-thumb="{{ $thumb['url'] ?? '' }}"
                                        data-size="{{ $size }}"
                                        {{ request('template_id') == $template->id ? 'selected' : '' }}>
                                    {{ $template->name }}{{ $template->editor_type === 'fabric' ? ' ✨' : '' }}
                                </option>
                                @endforeach
                            </select>
                            @if($templates->isEmpty())
                            <small class="text-danger">
                                No student card designs yet.
                                @can('certificates.template.manage')
                                <a href="{{ route('school.id-cards.designs') }}">Add one from Card Designs</a>.
                                @endcan
                            </small>
                            @endif
                        </div>
                        <div class="form-group col-md-6">
                            <label>Print As</label>
                            <select name="generation_mode" class="form-control" id="generation-mode">
                                <option value="id_card_grid">Sheet of cards (many per page)</option>
                                <option value="certificate_page">One card per page</option>
                            </select>
                        </div>
                    </div>

                    <div class="gen-switch mb-2">
                        <div class="custom-control custom-switch custom-switch-off-danger custom-switch-on-success">
                            <input type="checkbox" class="custom-control-input" id="archive_document" name="archive_document" value="1">
                            <label class="custom-control-label" for="archive_document">Archive a digital copy</label>
                        </div>
                        <small class="text-muted d-block">Saves an exact replica to the system for auditing and re-downloads.</small>
                    </div>

                    {{-- Same mm-accurate sheet/card setup as every other card flow --}}
                    <div class="row">
                        @include('school.certificates.generate._print_layout_panel')
                    </div>
                </div>

                {{-- Right: live preview --}}
                <div class="col-lg-4">
                    @include('school.id-cards._design_preview')
                </div>
            </div>

            @if(!request()->filled('class_id'))
                <div class="text-center text-muted py-5">
                    <i class="fas fa-users fa-2x mb-2 d-block"></i>
                    Choose a @term('class') above to list students.
                </div>
            @else
                <div class="table-responsive">
                    <table class="table tpl-table table-sm" id="student-table" style="width:100%">
                        <thead>
                            <tr>
                                <th width="40"><input type="checkbox" id="check-all"></th>
                                <th width="50">Photo</th>
                                <th>Name</th>
                                <th>Admission No</th>
                                <th>Roll No</th>
                                <th>@term('section')</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($students as $student)
                            <tr>
                                <td><input type="checkbox" name="student_ids[]" value="{{ $student->id }}" class="student-check"></td>
                                <td>
                                    @if($student->photo)
                                    <img src="{{ \App\Support\Media::url($student->photo) }}" class="img-circle" width="32" height="32" style="object-fit:cover;">
                                    @else
                                    <div title="No photo on file — the card will print with an empty photo box"
                                         style="width:32px;height:32px;border-radius:50%;background:#fef3c7;color:#b45309;display:flex;align-items:center;justify-content:center;font-weight:bold;font-size:14px;">
                                        {{ strtoupper(substr($student->first_name ?? 'S', 0, 1)) }}
                                    </div>
                                    @endif
                                </td>
                                <td>
                                    {{ $student->full_name }}
                                    @unless($student->photo)
                                    <span class="badge badge-warning ml-1" style="font-size:.65rem;">no photo</span>
                                    @endunless
                                </td>
                                <td><code>{{ $student->admission_no ?? 'N/A' }}</code></td>
                                <td>{{ $student->roll_no ?? '-' }}</td>
                                <td>{{ optional($sections->firstWhere('id', $student->enrollment_section_id))->name ?? '-' }}</td>
                            </tr>
                            @empty
                            <tr>
                                <td colspan="6" class="text-center text-muted py-4">
                                    <i class="fas fa-user-slash fa-2x mb-2 d-block"></i>
                                    No students found for the selected @term('class') / @term('section').
                                </td>
                            </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            @endif
        </div>

        <div class="tpl-card-foot flex-wrap">
            <div id="idc-error" class="idc-error mr-auto" style="display:none;"></div>
            <input type="hidden" name="output_type" id="output_type" value="preview">
            {{-- Opens the preview, which builds the per-card image ZIP client-side. --}}
            <input type="hidden" name="auto_images" id="auto_images" value="0">
            <button type="submit" onclick="$('#output_type').val('preview'); $('#auto_images').val('0');" class="btn tpl-btn-ghost">
                <i class="fas fa-eye mr-1"></i>Print Preview
            </button>
            <button type="submit" onclick="$('#output_type').val('pdf');" class="btn tpl-btn-primary">
                <i class="fas fa-file-pdf mr-1"></i>Download PDF
            </button>
            <button type="submit" onclick="$('#output_type').val('preview'); $('#auto_images').val('1');" class="btn tpl-btn-accent"
                    title="For PVC/plastic card printers (Evolis, Zebra, Fargo). Opens the preview and downloads each selected card as a separate high-resolution PNG inside a ZIP.">
                <i class="fas fa-images mr-1"></i>Download as Images (ZIP)
            </button>
        </div>
    </form>
</div>
@stop

@section('css')
<style>
    .tpl-chip.is-amber { background: #fef3c7; color: #b45309; }
    .gen-switch {
        display: flex; align-items: baseline; flex-wrap: wrap; gap: 4px 12px;
        padding: 9px 12px; background: #f9fafb; border: 1px solid #f3f4f6; border-radius: 8px;
    }
    .gen-switch .custom-switch { margin-bottom: 0; }
    .idc-error {
        font-size: .82rem; font-weight: 500; color: #b91c1c;
        background: #fef2f2; border: 1px solid #fecaca; border-radius: 8px; padding: 6px 12px;
    }
    .has-idc-error .select2-selection, .has-idc-error .form-control { border-color: #dc2626 !important; }
    #print-layout-panel { padding: 0; }
    #print-layout-panel > .card { border: 1px solid var(--tpl-border) !important; box-shadow: none !important; border-radius: 10px; }
</style>
@stop

@section('js')
<script>
$(function () {
    // Searchable dropdowns, consistent with the certificate generator.
    if ($.fn.select2) {
        $('.idc-select').select2({ theme: 'bootstrap4', width: '100%' });
    }

    // Changing the class (or section) reloads with that roster — no second click
    // needed just to see the sections.
    $('#class-filter, #section-filter').on('change', function () {
        $('#filter-loading').show();
        $('#filter-form')[0].submit();
    });

    // Select all / count
    $('#check-all').on('click', function () {
        $('.student-check').prop('checked', this.checked);
        updateCount();
    });
    $(document).on('change', '.student-check', function () {
        if (!this.checked) $('#check-all').prop('checked', false);
        if ($('.student-check:checked').length === $('.student-check').length) $('#check-all').prop('checked', true);
        updateCount();
    });
    function updateCount() {
        $('#selected-count').text($('.student-check:checked').length);
    }

    // Inline validation — Select2 hides the native control, so gate submit here.
    function showError(msg) {
        var $e = $('#idc-error');
        if (!msg) { $e.hide().empty(); return; }
        $e.html('<i class="fas fa-exclamation-circle mr-1"></i>' + msg).show();
    }
    $('#template-select').on('change', function () {
        $(this).closest('.form-group').removeClass('has-idc-error');
        if ($(this).val()) showError(null);
    });
    $(document).on('change', '.student-check', function () {
        if ($('.student-check:checked').length) showError(null);
    });

    $('#generate-form').on('submit', function (e) {
        $('#template-select').closest('.form-group').removeClass('has-idc-error');

        if (!$('#template-select').val()) {
            e.preventDefault();
            $('#template-select').closest('.form-group').addClass('has-idc-error');
            showError('Please choose a card design before printing.');
            return false;
        }
        if ($('.student-check:checked').length === 0) {
            e.preventDefault();
            showError('Please tick at least one student.');
            return false;
        }
        showError(null);
    });

    // Search + sort, but NO paging: paged-away rows are removed from the DOM and
    // their checked boxes would silently not post.
    if ($.fn.DataTable) {
        $('#student-table').DataTable({
            paging: false,
            info: false,
            order: [],
            columnDefs: [{ orderable: false, targets: [0, 1] }]
        });
    }
});
</script>
@stop
