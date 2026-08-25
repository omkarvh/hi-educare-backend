@extends('adminlte::page')
@section('title', 'Edit Report Card Setup')
@section('plugins.Select2', true)

@section('content_header')
<h3>Edit Report Card Setup: <strong>{{ $reportCardSetup->name }}</strong></h3>
@stop

@section('content')

{{-- ============================================================
     MAIN SETUP FORM
     ============================================================ --}}
<div class="card">
    <form action="{{ route('school.report-card-setups.update', $reportCardSetup) }}" method="POST" id="setupForm">
        @csrf
        @method('PUT')
        <div class="card-body">
            <div class="form-group">
                <label for="name">Setup Name</label>
                <input type="text" name="name" class="form-control" value="{{ old('name', $reportCardSetup->name) }}" required>
            </div>
            <div class="form-group">
                <label for="template_id">Report Card Template (Header / Branding)</label>
                @if($templates->isEmpty())
                    <div class="alert alert-warning mb-0">
                        <i class="fas fa-exclamation-triangle mr-1"></i>
                        No report card templates found. Create one under
                        <strong>Certificates &amp; ID Cards</strong> — name it with
                        <em>report</em>, <em>marksheet</em> or <em>template</em> — then come back.
                    </div>
                @else
                    @if(!$reportCardSetup->template)
                        <div class="alert alert-warning py-2">
                            <i class="fas fa-exclamation-triangle mr-1"></i>
                            The template this setup used no longer exists. Pick a replacement below.
                        </div>
                    @endif
                    <select name="template_id" class="form-control" required>
                        <option value="">— Select a template —</option>
                        @foreach($templates as $template)
                        <option value="{{ $template->id }}" {{ old('template_id', $reportCardSetup->template_id) == $template->id ? 'selected' : '' }}>
                            {{ $template->name }}
                        </option>
                        @endforeach
                    </select>
                @endif
                @error('template_id')<span class="text-danger small">{{ $message }}</span>@enderror

                {{-- The design is editable, but nothing here used to say so — schools
                     assumed the report card layout was fixed because the only way in
                     was via Certificates → Templates. --}}
                <div class="mt-2 d-flex flex-wrap" style="gap:.5rem;">
                    @if($reportCardSetup->template)
                        <a href="{{ route('school.certificate-templates.edit', $reportCardSetup->template->id) }}"
                           class="btn btn-sm btn-outline-secondary" target="_blank">
                            <i class="fas fa-edit mr-1"></i> Edit this design
                        </a>
                    @endif
                    <a href="{{ route('school.certificate-templates.create', ['category' => 'marksheet']) }}"
                       class="btn btn-sm btn-outline-secondary" target="_blank">
                        <i class="fas fa-plus mr-1"></i> Create a new design
                    </a>
                </div>
            </div>

            <div class="form-group">
                <label for="orientation">Page Orientation</label>
                <select name="orientation" id="setup_orientation" class="form-control">
                    <option value="portrait" {{ old('orientation', $reportCardSetup->orientation) == 'portrait' ? 'selected' : '' }}>Portrait (A4)</option>
                    <option value="landscape" {{ old('orientation', $reportCardSetup->orientation) == 'landscape' ? 'selected' : '' }}>Landscape (A4)</option>
                </select>
                <small class="text-muted">Choose Landscape for board-style templates or wide consolidated tables.</small>
            </div>

            <div class="form-group">
                <label>Exams &amp; Weightages</label>
                <table class="table table-bordered">
                    <thead>
                        <tr>
                            <th>Exam Name</th>
                            <th style="width: 150px;">Weightage (%)</th>
                            <th style="width: 100px;">Action</th>
                        </tr>
                    </thead>
                    <tbody id="exams_table_body">
                        @foreach($reportCardSetup->exams as $exam)
                        <tr>
                            <td>
                                <input type="hidden" name="exams[{{ $loop->index }}][id]" value="{{ $exam->id }}">
                                {{ $exam->name }} ({{ $exam->academicSession->name }})
                            </td>
                            <td>
                                <input type="number" name="exams[{{ $loop->index }}][weightage]" class="form-control weightage-input" value="{{ $exam->pivot->weightage }}" min="0.01" max="100" step="0.01" required>
                            </td>
                            <td><button type="button" class="btn btn-danger btn-sm remove-exam-row">Remove</button></td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div class="form-group">
                <label for="add_exam_select">Add an Exam to the Report Card</label>
                <div class="row align-items-center">
                    <div class="col-md-10">
                        <select id="add_exam_select" class="form-control select2" style="width: 100%;">
                            <option value="">Select an exam to add</option>
                            @foreach($exams as $exam)
                            <option value="{{ $exam->id }}" data-name="{{ $exam->name }} ({{ $exam->academicSession->name }})">{{ $exam->name }} ({{ $exam->academicSession->name }})</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-2 mt-2 mt-md-0">
                        <button type="button" class="btn btn-success btn-block" id="add_exam_btn" data-exam-count="{{ $reportCardSetup->exams->count() }}">
                            <i class="fas fa-plus"></i> Add Exam
                        </button>
                    </div>
                </div>
            </div>
        </div>
        <div class="card-footer d-flex justify-content-between align-items-center">
            <button type="submit" class="btn btn-primary">
                <i class="fas fa-save"></i> Update Setup
            </button>
            {{-- Designer trigger --}}
            <button type="button" class="btn btn-dark" id="open-designer-btn">
                <i class="fas fa-paint-brush"></i> Open Column Designer
            </button>
        </div>
    </form>
</div>

{{-- ============================================================
     ALPINE.JS COLUMN DESIGNER PANEL
     (Hidden by default, revealed when "Open Designer" is clicked)
     ============================================================ --}}
@php
$designerDataUrl = route('school.report-card-setups.designer-data', $reportCardSetup);
$saveColumnCfgUrl = route('school.report-card-setups.save-column-config', $reportCardSetup);
@endphp
<div id="designer-panel" style="display:none;">
    <div x-data="columnDesigner({{ $reportCardSetup->id }}, '{{ $designerDataUrl }}', '{{ $saveColumnCfgUrl }}')"
        class="card card-dark mt-3">
        <div class="card-header d-flex justify-content-between align-items-center">
            <h4 class="mb-0"><i class="fas fa-columns"></i> Marks Table Column Designer</h4>
            <div>
                <span x-show="loading" class="badge badge-warning">Loading context data...</span>
                <span x-show="saved" class="badge badge-success">Saved!</span>
            </div>
        </div>

        <div class="card-body" x-show="!loading">

            {{-- PRESET PICKER --}}
            <div class="mb-3 p-3 bg-light rounded">
                <label class="font-weight-bold"><i class="fas fa-layer-group"></i> Quick Start - Apply a Preset Template:</label>
                <div class="d-flex flex-wrap gap-2 mt-2">
                    <template x-for="preset in presets" :key="preset.id">
                        <button type="button"
                            class="btn btn-outline-secondary btn-sm"
                            @click="applyPreset(preset)"
                            :title="preset.description">
                            <span x-text="preset.name"></span>
                        </button>
                    </template>
                    <button type="button" class="btn btn-outline-danger btn-sm" @click="resetToAuto()">
                        <i class="fas fa-undo"></i> Reset to Auto-Detect
                    </button>
                </div>
                <small class="text-muted">Applying a preset will replace your current column config. Your data is not affected.</small>
            </div>

            {{-- COLUMN EDITOR --}}
            <div class="mb-3">
                <label class="font-weight-bold"><i class="fas fa-list-ul"></i> Column Configuration <small class="text-muted">(drag rows to reorder)</small>:</label>
                <div class="table-responsive">
                    <table class="table table-bordered table-sm">
                        <thead class="thead-dark">
                            <tr>
                                <th width="30px"></th>
                                <th>Column Type</th>
                                <th>Display Label</th>
                                <th>Exam</th>
                                <th>Component</th>
                                <th width="80px">Visible</th>
                                <th width="80px">Remove</th>
                            </tr>
                        </thead>
                        <tbody id="sortable-columns">
                            <template x-for="(col, idx) in columns" :key="idx">
                                <tr :class="col.visible ? '' : 'table-secondary text-muted'" :data-col-index="idx" style="cursor:grab;">
                                    <td class="text-center handle" style="cursor:grab;"><i class="fas fa-grip-vertical text-muted"></i></td>
                                    <td>
                                        <select class="form-control form-control-sm" x-model="col.type">
                                            <option value="subject_name">@term('subject') Name</option>
                                            <option value="exam_component">Exam Component Marks</option>
                                            <option value="exam_total">Exam Sub-Total</option>
                                            <option value="exam_components">All Components (auto)</option>
                                            <option value="grand_total">Grand Total (weighted)</option>
                                            <option value="full_marks">Full / Max Marks</option>
                                            <option value="total_marks">Total Marks (Sum)</option>
                                            <option value="total_full_marks">Total Full Marks (Sum)</option>
                                            <option value="highest_marks">Highest Marks (class topper)</option>
                                            <option value="percentage">Percentage %</option>
                                            <option value="grade">Grade</option>
                                            <option value="rank">Rank</option>
                                        </select>
                                    </td>
                                    <td>
                                        <input type="text" class="form-control form-control-sm" x-model="col.label" placeholder="Header text">
                                    </td>
                                    <td>
                                        <select class="form-control form-control-sm" x-model.number="col.exam_index"
                                            x-show="['exam_component','exam_total','exam_components','highest_marks'].includes(col.type)">
                                            <option value="">-- Select Exam --</option>
                                            <template x-for="(exam, ei) in exams" :key="ei">
                                                <option :value="ei" x-text="exam.name + ' (' + exam.weightage + '%)'"></option>
                                            </template>
                                        </select>
                                        <div x-show="['exam_component','exam_total','exam_components','highest_marks'].includes(col.type) && (col.exam_index === null || col.exam_index === '')"
                                            class="text-danger small mt-1">
                                            <i class="fas fa-exclamation-triangle"></i> Choice Required
                                        </div>
                                        <span x-show="!['exam_component','exam_total','exam_components','highest_marks'].includes(col.type)" class="text-muted">-</span>
                                    </td>
                                    <td>
                                        <input type="text" class="form-control form-control-sm" x-model="col.component_name"
                                            x-show="['exam_component','highest_marks','full_marks'].includes(col.type)"
                                            placeholder="e.g. Theory">
                                        <span x-show="!['exam_component','highest_marks','full_marks'].includes(col.type)" class="text-muted">-</span>
                                    </td>
                                    <td class="text-center">
                                        <input type="checkbox" x-model="col.visible" style="width:18px;height:18px;">
                                    </td>
                                    <td class="text-center">
                                        <button type="button" class="btn btn-danger btn-xs" @click="removeColumn(idx)"
                                            :disabled="col.locked">
                                            <i class="fas fa-times"></i>
                                        </button>
                                    </td>
                                </tr>
                            </template>
                        </tbody>
                    </table>
                </div>

                {{-- Add Column Buttons --}}
                <div class="mt-2">
                    <span class="font-weight-bold text-muted small">Add column:</span>
                    <button type="button" class="btn btn-xs btn-outline-secondary ml-1" @click="addColumn('exam_component', 'Component Marks')">+ Component</button>
                    <button type="button" class="btn btn-xs btn-outline-secondary ml-1" @click="addColumn('exam_total', 'Total')">+ Exam Total</button>
                    <button type="button" class="btn btn-xs btn-outline-secondary ml-1" @click="addColumn('grand_total', 'Grand Total')">+ Grand Total</button>
                    <button type="button" class="btn btn-xs btn-outline-secondary ml-1" @click="addColumn('percentage', '%')">+ Percentage</button>
                    <button type="button" class="btn btn-xs btn-outline-secondary ml-1" @click="addColumn('grade', 'Grade')">+ Grade</button>
                    <button type="button" class="btn btn-xs btn-outline-secondary ml-1" @click="addColumn('rank', 'Rank')">+ Rank</button>
                    <button type="button" class="btn btn-xs btn-outline-secondary ml-1" @click="addColumn('highest_marks', 'Highest')">+ Highest</button>
                    <button type="button" class="btn btn-xs btn-outline-secondary ml-1" @click="addColumn('total_marks', 'Aggregate Total')">+ Total Marks (Sum)</button>
                    <button type="button" class="btn btn-xs btn-outline-secondary ml-1" @click="addColumn('full_marks', 'Max Marks')">+ Max Marks</button>
                </div>
            </div>

            {{-- STYLE CONFIG --}}
            <div class="mb-3 p-3 border rounded">
                <label class="font-weight-bold"><i class="fas fa-palette"></i> Table Style:</label>
                <div class="row mt-2">
                    <div class="col-md-2">
                        <label>Header Background</label>
                        <input type="color" class="form-control" x-model="styleConfig.header_bg">
                    </div>
                    <div class="col-md-2">
                        <label>Header Text</label>
                        <input type="color" class="form-control" x-model="styleConfig.header_color">
                    </div>
                    <div class="col-md-2">
                        <label>Border Color</label>
                        <input type="color" class="form-control" x-model="styleConfig.border_color">
                    </div>
                    <div class="col-md-2">
                        <label>Alt Row BG</label>
                        <input type="color" class="form-control" x-model="styleConfig.row_alt_bg">
                    </div>
                    <div class="col-md-2">
                        <label>Font Size</label>
                        <select class="form-control" x-model="styleConfig.font_size">
                            <option value="10px">10px (Very Compact)</option>
                            <option value="11px">11px (Compact)</option>
                            <option value="12px">12px (Normal)</option>
                            <option value="13px">13px (Large)</option>
                        </select>
                    </div>
                    <div class="col-md-2">
                        <label>Orientation</label>
                        <select class="form-control" x-model="orientation">
                            <option value="portrait">Portrait</option>
                            <option value="landscape">Landscape</option>
                        </select>
                    </div>
                </div>
            </div>

            {{-- SECTION CONFIG --}}
            <div class="mb-3 p-3 border rounded">
                <label class="font-weight-bold"><i class="fas fa-th-large"></i> Sections to Include:</label>
                <div class="row mt-2">
                    <div class="col-md-2"><label><input type="checkbox" x-model="sectionConfig.show_school_header"> School Header</label></div>
                    <div class="col-md-2"><label><input type="checkbox" x-model="sectionConfig.show_student_info"> Student Info</label></div>
                    <div class="col-md-2"><label><input type="checkbox" x-model="sectionConfig.show_photo"> Student Photo</label></div>
                    <div class="col-md-2"><label><input type="checkbox" x-model="sectionConfig.show_attendance"> Attendance</label></div>
                    <div class="col-md-2"><label><input type="checkbox" x-model="sectionConfig.show_qr_code"> QR Code</label></div>
                    <div class="col-md-2"><label><input type="checkbox" x-model="sectionConfig.show_cocurricular"> Co-Scholastic</label></div>
                    <div class="col-md-2"><label><input type="checkbox" x-model="sectionConfig.show_grading_scale"> Grading Scale</label></div>
                    <div class="col-md-2"><label><input type="checkbox" x-model="sectionConfig.show_signatures"> Signatures</label></div>
                    <div class="col-md-2"><label><input type="checkbox" x-model="sectionConfig.show_health_status"> Health Status</label></div>
                    <div class="col-md-2"><label><input type="checkbox" x-model="sectionConfig.show_personal_qualities"> Pers. Qualities</label></div>
                    <div class="col-md-2"><label><input type="checkbox" x-model="sectionConfig.show_abbreviations"> Abbreviations</label></div>
                </div>
                <div class="row mt-2">
                    <div class="col-md-3">
                        <label class="font-weight-bold"><i class="fas fa-calculator"></i> Marks Display:</label>
                        <select class="form-control form-control-sm" x-model="sectionConfig.marks_decimal">
                            <option value="round">Rounded (No Decimal)</option>
                            <option value="decimal_1">1 Decimal Place (24.5)</option>
                            <option value="decimal_2">2 Decimal Places (24.50)</option>
                        </select>
                    </div>
                </div>
            </div>

            {{-- LIVE PREVIEW --}}
            <div class="mb-3">
                <div class="d-flex justify-content-between align-items-center mb-1">
                    <label class="font-weight-bold mb-0"><i class="fas fa-eye"></i> Live Preview <small class="text-muted">(sample data)</small>:</label>
                    <div x-show="columns.filter(c => c.visible).length > 8 && orientation === 'portrait'" class="alert alert-warning py-1 px-2 mb-0 small">
                        <i class="fas fa-info-circle"></i> <strong>Tip:</strong> High column count. <strong>Landscape</strong> recommended.
                    </div>
                </div>
                <div class="table-responsive mt-2 border rounded p-2 bg-white" style="overflow-x:auto;">
                    <div x-html="livePreviewHtml()" style="font-size:12px;"></div>
                </div>
            </div>

            {{-- SAVE BUTTON --}}
            <div class="text-right">
                <button type="button"
                    class="btn btn-success btn-lg"
                    @click="saveConfig()"
                    :disabled="saving">
                    <i class="fas fa-save"></i>
                    <span x-text="saving ? 'Saving...' : 'Save Column Config'"></span>
                </button>
            </div>

        </div>{{-- /card-body --}}
    </div>{{-- /alpine x-data --}}
</div>{{-- /designer-panel --}}

@stop

@push('css')
<style>
    #sortable-columns tr {
        transition: background 0.15s;
    }

    #sortable-columns tr.sortable-ghost {
        opacity: 0.4;
    }

    .btn-xs {
        padding: 2px 7px;
        font-size: 11px;
    }
</style>
@endpush

@push('js')
{{-- SortableJS --}}
<script src="{{ asset('local-cdn-cache/cdn-jsdelivr-net-Sortable.min.js') }}"></script>

{{-- Alpine.js component registration (MUST run before Alpine boots) --}}
<script>
    document.addEventListener('alpine:init', function() {
        Alpine.data('columnDesigner', function(setupId, dataUrl, saveUrl) {
            return {
                setupId: setupId,
                dataUrl: dataUrl,
                saveUrl: saveUrl,

                loading: true,
                saving: false,
                saved: false,

                exams: [],
                subjects: [],
                grades: [],
                presets: [],
                columns: [],
                styleConfig: {
                    header_bg: '#1a5c1a',
                    header_color: '#ffffff',
                    border_color: '#999999',
                    font_size: '12px',
                    row_alt_bg: '#f9f9f9'
                },
                orientation: 'portrait',
                sectionConfig: {
                    show_school_header: true,
                    show_student_info: true,
                    show_photo: true,
                    show_attendance: true,
                    show_cocurricular: true,
                    show_grading_scale: true,
                    show_signatures: true,
                    show_qr_code: true,
                    marks_decimal: 'round'
                },

                init: function() {
                    var self = this;
                    fetch(self.dataUrl, {
                            headers: {
                                'X-Requested-With': 'XMLHttpRequest'
                            }
                        })
                        .then(function(r) {
                            return r.json();
                        })
                        .then(function(data) {
                            self.exams = data.exams || [];
                            self.subjects = data.subjects || [];
                            self.grades = data.grades || [];
                            self.presets = data.presets || [];

                            self.columns = data.current_column_config || self.autoDetectColumns();
                            self.styleConfig = Object.assign(self.styleConfig, data.current_style_config || {});
                            self.sectionConfig = Object.assign(self.sectionConfig, data.current_section_config || {});
                            self.orientation = data.orientation || 'portrait';
                            self.loading = false;
                            self.$nextTick(function() {
                                self.initSortable();
                            });
                        })
                        .catch(function(err) {
                            console.error('Designer data load failed:', err);
                            self.loading = false;
                        });
                },

                autoDetectColumns: function() {
                    var cols = [{
                        type: 'subject_name',
                        label: '@term('subject')',
                        visible: true,
                        locked: true
                    }];
                    var self = this;
                    self.exams.forEach(function(exam, examIdx) {
                        exam.components.forEach(function(comp) {
                            cols.push({
                                type: 'exam_component',
                                label: comp.abbreviation || comp.name,
                                visible: true,
                                exam_index: examIdx,
                                component_name: comp.name
                            });
                        });
                        cols.push({
                            type: 'exam_total',
                            label: exam.name + ' Total',
                            visible: true,
                            exam_index: examIdx
                        });
                    });
                    if (self.exams.length > 1) cols.push({
                        type: 'grand_total',
                        label: 'Grand Total',
                        visible: true
                    });
                    cols.push({
                        type: 'percentage',
                        label: '%',
                        visible: true
                    });
                    cols.push({
                        type: 'grade',
                        label: 'Grade',
                        visible: true
                    });
                    cols.push({
                        type: 'rank',
                        label: 'Rank',
                        visible: true
                    });
                    return cols;
                },

                applyPreset: function(preset) {
                    if (!confirm('Apply preset "' + preset.name + '"? Your current column config will be replaced.')) return;
                    this.columns = JSON.parse(JSON.stringify(preset.column_config));
                    if (preset.style_config) this.styleConfig = JSON.parse(JSON.stringify(preset.style_config));
                    if (preset.section_config) this.sectionConfig = JSON.parse(JSON.stringify(preset.section_config));
                    if (preset.orientation) this.orientation = preset.orientation;
                    else if (preset.name.toLowerCase().includes('landscape')) this.orientation = 'landscape';
                },

                resetToAuto: function() {
                    if (!confirm('Reset to auto-detected columns?')) return;
                    this.columns = this.autoDetectColumns();
                },

                addColumn: function(type, label) {
                    this.columns.push({
                        type: type,
                        label: label,
                        visible: true
                    });
                },

                removeColumn: function(idx) {
                    if (this.columns[idx] && this.columns[idx].locked) return;
                    this.columns.splice(idx, 1);
                },

                livePreviewHtml: function() {
                    if (!this.columns.length || !this.subjects.length) {
                        return '<p class="text-muted p-3">Add exams and configure columns to see a live preview.</p>';
                    }
                    var visibleCols = this.columns.filter(function(c) {
                        return c.visible;
                    });
                    var previewSubjects = this.subjects.slice(0, 4);
                    var bg = this.styleConfig.header_bg || '#1a5c1a';
                    var color = this.styleConfig.header_color || '#ffffff';
                    var border = this.styleConfig.border_color || '#999';
                    var fs = this.styleConfig.font_size || '11px';
                    var altBg = this.styleConfig.row_alt_bg || '#f9f9f9';
                    var tdS = 'border:1px solid ' + border + ';padding:4px 6px;font-size:' + fs + ';';
                    var thS = 'border:1px solid ' + border + ';padding:5px 7px;font-size:' + fs + ';background:' + bg + ';color:' + color + ';font-weight:bold;text-align:center;';
                    var self = this;

                    var html = '<table style="width:100%;border-collapse:collapse;"><thead><tr>';
                    visibleCols.forEach(function(col) {
                        var lbl = col.label || col.type;
                        if (col.exam_index !== undefined && col.exam_index !== '' && self.exams[col.exam_index]) {
                            lbl = self.exams[col.exam_index].name + '<br><small>' + lbl + '</small>';
                        }
                        html += '<th style="' + thS + '">' + lbl + '</th>';
                    });
                    html += '</tr></thead><tbody>';
                    previewSubjects.forEach(function(subj, si) {
                        html += '<tr style="background:' + (si % 2 ? altBg : '#fff') + '">';
                        visibleCols.forEach(function(col) {
                            var val = '-';
                            switch (col.type) {
                                case 'subject_name':
                                    val = '<b>' + subj.name + '</b>';
                                    break;
                                case 'exam_component':
                                    val = Math.floor(55 + Math.random() * 35);
                                    break;
                                case 'exam_total':
                                case 'exam_components':
                                    val = '<b>' + Math.floor(70 + Math.random() * 25) + '</b>';
                                    break;
                                case 'grand_total':
                                    val = '<b>' + (65 + Math.random() * 30).toFixed(2) + '</b>';
                                    break;
                                case 'full_marks':
                                    val = 100;
                                    break;
                                case 'highest_marks':
                                    val = Math.floor(85 + Math.random() * 14);
                                    break;
                                case 'percentage':
                                    val = (65 + Math.random() * 30).toFixed(1) + '%';
                                    break;
                                case 'grade':
                                    val = ['A+', 'A', 'B+', 'B'][Math.floor(Math.random() * 4)];
                                    break;
                                case 'rank':
                                    val = si + 1;
                                    break;
                            }
                            html += '<td style="' + tdS + 'text-align:center;">' + val + '</td>';
                        });
                        html += '</tr>';
                    });
                    html += '</tbody><tfoot><tr>';
                    visibleCols.forEach(function(col) {
                        var val = '';
                        if (col.type === 'subject_name') val = '<b>TOTAL</b>';
                        else if (col.type === 'exam_total' || col.type === 'grand_total') val = '<b>-</b>';
                        else if (col.type === 'percentage') val = '<b>76.4%</b>';
                        else if (col.type === 'grade') val = '<b>B+</b>';
                        html += '<td style="' + tdS + 'text-align:center;font-weight:bold;">' + val + '</td>';
                    });
                    html += '</tr></tfoot></table>';
                    return html;
                },

                saveConfig: function() {
                    var self = this;
                    self.saving = true;
                    var csrfToken = document.querySelector('meta[name="csrf-token"]').getAttribute('content');
                    fetch(self.saveUrl, {
                            method: 'POST',
                            headers: {
                                'Content-Type': 'application/json',
                                'X-CSRF-TOKEN': csrfToken,
                                'X-Requested-With': 'XMLHttpRequest'
                            },
                            body: JSON.stringify({
                                column_config: self.columns,
                                style_config: self.styleConfig,
                                section_config: self.sectionConfig,
                                orientation: self.orientation,
                                _token: '{{ csrf_token() }}'
                            })
                        })
                        .then(function(r) {
                            return r.json();
                        })
                        .then(function(data) {
                            self.saving = false;
                            if (data.success) {
                                self.saved = true;
                                setTimeout(function() {
                                    self.saved = false;
                                }, 3000);
                            } else {
                                alert('Save failed: ' + (data.message || 'Unknown error'));
                            }
                        })
                        .catch(function(err) {
                            self.saving = false;
                            alert('Network error: ' + err.message);
                        });
                },

                initSortable: function() {
                    var el = document.getElementById('sortable-columns');
                    if (!el || typeof Sortable === 'undefined') return;
                    var self = this;
                    Sortable.create(el, {
                        handle: '.handle',
                        animation: 150,
                        onEnd: function() {
                            var snapshot = self.columns.slice();
                            var newOrder = [];
                            el.querySelectorAll('tr[data-col-index]').forEach(function(tr) {
                                var idx = parseInt(tr.getAttribute('data-col-index'));
                                if (!isNaN(idx) && snapshot[idx]) newOrder.push(snapshot[idx]);
                            });
                            if (newOrder.length === snapshot.length) self.columns = newOrder;
                        }
                    });
                }
            };
        });
    });
</script>

{{-- Alpine.js v3 CDN (defer ensures it runs AFTER the alpine:init listener above) --}}
<script defer src="{{ asset('local-cdn-cache/cdn-jsdelivr-net-cdn.min.js') }}"></script>

{{-- jQuery-based setup form logic --}}
<script>
    $(document).ready(function() {
        $('.select2').select2();
        var rowIndex = $('#add_exam_btn').data('exam-count') || 0;

        $('#add_exam_btn').on('click', function() {
            var select = $('#add_exam_select');
            var selectedOption = select.find('option:selected');
            var examId = selectedOption.val();
            var examName = selectedOption.data('name');
            if (!examId) return;

            var alreadyAdded = false;
            $('input[name^="exams["][name$="[id]"]').each(function() {
                if ($(this).val() == examId) alreadyAdded = true;
            });
            if (alreadyAdded) {
                alert('This exam has already been added.');
                return;
            }

            $('#exams_table_body').append(
                '<tr>' +
                '<td><input type="hidden" name="exams[' + rowIndex + '][id]" value="' + examId + '">' + examName + '</td>' +
                '<td><input type="number" name="exams[' + rowIndex + '][weightage]" class="form-control" value="100" min="0.01" max="100" step="0.01" required></td>' +
                '<td><button type="button" class="btn btn-danger btn-sm remove-exam-row">Remove</button></td>' +
                '</tr>'
            );
            rowIndex++;
        });
        $(document).on('click', '.remove-exam-row', function() {
            $(this).closest('tr').remove();
        });

        $('#open-designer-btn').on('click', function() {
            var panel = $('#designer-panel');
            if (panel.is(':hidden')) {
                panel.slideDown(300);
                $(this).html('<i class="fas fa-times"></i> Close Designer');
            } else {
                panel.slideUp(300);
                $(this).html('<i class="fas fa-paint-brush"></i> Open Column Designer');
            }
        });

        // Auto-detect orientation based on template name
        $('select[name="template_id"]').on('change', function() {
            var templateName = $(this).find('option:selected').text();
            if (templateName.toLowerCase().indexOf('landscape') !== -1) {
                $('#setup_orientation').val('landscape');
                // Trigger change for any listeners
                $('#setup_orientation').trigger('change');
            } else {
                $('#setup_orientation').val('portrait');
                $('#setup_orientation').trigger('change');
            }
        });
    });
</script>
@endpush