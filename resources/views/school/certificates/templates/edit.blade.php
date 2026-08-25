@extends('adminlte::page')
@section('title', 'Edit Template')
@section('content_header')<h3>Edit Document Template</h3>@stop

@section('content')
@include('school.partials._alerts')

<div class="mb-3">
    <a href="{{ route('school.certificate-templates.index') }}" class="btn btn-default btn-sm">
        <i class="fas fa-arrow-left mr-1"></i> Back to Templates
    </a>
    <a href="{{ route('school.certificate-templates.create') }}" class="btn btn-outline-primary btn-sm ml-1">
        <i class="fas fa-th mr-1"></i> Browse Template Gallery
    </a>
</div>

<div class="row">
    {{-- Main Editor Column --}}
    <div class="col-lg-8">
        <div class="card card-primary">
            <div class="card-header">
                <h3 class="card-title"><i class="fas fa-edit mr-1"></i> Design Your Template</h3>
            </div>
            <form action="{{ route('school.certificate-templates.update', $certificateTemplate->id) }}" method="POST" id="templateForm" enctype="multipart/form-data">
                @csrf
                @method('PUT')
                <div class="card-body">
                    <div class="row">
                        <div class="form-group col-md-3">
                            <label>Template Type</label>
                            {{-- Marksheet / receipt / admit-card types must be listed here: with no
                                 matching <option> the browser falls back to the first one, so saving a
                                 marksheet design silently turned it into a student certificate. --}}
                            <select name="type" id="template_type" class="form-control" required>
                                <option value="student" {{ old('type', $certificateTemplate->type) == 'student' ? 'selected' : '' }}>Student Certificate / ID Card</option>
                                <option value="staff_id_card" {{ old('type', $certificateTemplate->type) == 'staff_id_card' ? 'selected' : '' }}>Staff ID Card</option>
                                <option value="marksheet" {{ old('type', $certificateTemplate->type) == 'marksheet' ? 'selected' : '' }}>Report Card / Marksheet</option>
                                <option value="admit_card" {{ old('type', $certificateTemplate->type) == 'admit_card' ? 'selected' : '' }}>Admit Card / Hall Ticket</option>
                                <option value="fee_receipt" {{ old('type', $certificateTemplate->type) == 'fee_receipt' ? 'selected' : '' }}>Fee Receipt</option>
                            </select>
                        </div>
                        <div class="form-group col-md-3">
                            <label>Used For</label>
                            <select name="category" id="template_category" class="form-control">
                                <option value="">Auto-detect from size</option>
                                <option value="id_card" {{ old('category', $certificateTemplate->category) == 'id_card' ? 'selected' : '' }}>ID Card</option>
                                <option value="certificate" {{ old('category', $certificateTemplate->category) == 'certificate' ? 'selected' : '' }}>Certificate / Document</option>
                                <option value="marksheet" {{ old('category', $certificateTemplate->category) == 'marksheet' ? 'selected' : '' }}>Report Card / Marksheet</option>
                                <option value="admit_card" {{ old('category', $certificateTemplate->category) == 'admit_card' ? 'selected' : '' }}>Admit Card / Hall Ticket</option>
                                <option value="fee_receipt" {{ old('category', $certificateTemplate->category) == 'fee_receipt' ? 'selected' : '' }}>Fee Receipt</option>
                            </select>
                            <small class="text-muted">Decides whether this design appears under ID Cards or under Certificates.</small>
                        </div>
                        <div class="form-group col-md-6">
                            <label>Template Name</label>
                            <input type="text" name="name" id="template_name" class="form-control" value="{{ old('name', $certificateTemplate->name) }}" required>
                            <small class="text-danger">Keep a descriptive name (e.g., "Board Marksheet 2025").</small>
                        </div>
                    </div>

                    @include('school.certificates.templates._card_size_fields')

                    @include('school.certificates.templates._exit_document_flag')

                    {{-- Thumbnail Upload / Replace --}}
                    @php $thumb = $certificateTemplate->effective_thumbnail; @endphp
                    <div class="form-group">
                        <label>Thumbnail Preview Image <span class="text-muted">(Optional)</span></label>
                        <div class="d-flex align-items-start">
                            <div class="thumbnail-upload-box mr-3" id="thumbnail-upload-box" style="width: 140px; min-height: 100px; border: 2px dashed {{ $certificateTemplate->thumbnail_path ? '#28a745' : ($thumb ? '#17a2b8' : '#ced4da') }}; border-radius: .5rem; display: flex; align-items: center; justify-content: center; cursor: pointer; background: #f8f9fa; overflow: hidden;" onclick="document.getElementById('thumbnail-input').click()">
                                @if($thumb)
                                    <div id="thumbnail-placeholder" class="text-center p-2" style="display: none;">
                                        <i class="fas fa-cloud-upload-alt fa-2x text-muted"></i>
                                        <p class="small text-muted mb-0 mt-1">Click to upload</p>
                                    </div>
                                    <img id="thumbnail-preview" src="{{ $thumb['url'] }}" alt="{{ $certificateTemplate->name }}" style="width: 100%; height: 100%; object-fit: contain;">
                                @else
                                    <div id="thumbnail-placeholder" class="text-center p-2">
                                        <i class="fas fa-cloud-upload-alt fa-2x text-muted"></i>
                                        <p class="small text-muted mb-0 mt-1">Upload</p>
                                    </div>
                                    <img id="thumbnail-preview" src="" alt="" style="width: 100%; height: 100%; object-fit: contain; display: none;">
                                @endif
                            </div>
                            <div class="flex-grow-1">
                                <input type="file" name="thumbnail" id="thumbnail-input" class="d-none" accept="image/jpeg,image/png,image/webp">
                                @if($thumb && $thumb['inherited'])
                                    <div class="callout callout-info py-2 px-3 mb-2" style="font-size: 0.82rem;">
                                        <i class="fas fa-info-circle mr-1"></i>
                                        This preview is from the original template. If you've customized the design, upload your own thumbnail for an accurate preview.
                                    </div>
                                @endif
                                <small class="text-muted d-block">Accepted: JPG, PNG, WebP — Max 2MB</small>
                                @if($certificateTemplate->thumbnail_path)
                                    <div class="mt-2">
                                        <div class="custom-control custom-checkbox">
                                            <input type="checkbox" class="custom-control-input" id="remove-thumbnail" name="remove_thumbnail" value="1">
                                            <label class="custom-control-label text-danger small" for="remove-thumbnail">
                                                <i class="fas fa-trash-alt mr-1"></i> Remove my thumbnail
                                            </label>
                                        </div>
                                    </div>
                                @endif
                            </div>
                        </div>
                    </div>

                    <div class="form-group">
                        <label>Template Content</label>
                        <input type="hidden" name="content" id="content_hidden">
                        <textarea id="template_editor" class="form-control">{!! old('content', $certificateTemplate->content) !!}</textarea>
                    </div>
                </div>
                <div class="card-footer"><button type="submit" class="btn btn-primary"><i class="fas fa-save mr-1"></i> Update Template</button></div>
            </form>
        </div>

        {{-- Placeholders (collapsed, below editor) --}}
        @include('school.certificates.templates._placeholders')
    </div>

    {{-- Sidebar --}}
    <div class="col-lg-4">
        <div class="card card-outline card-info" style="position: sticky; top: 70px; max-height: calc(100vh - 100px); overflow-y: auto;">
            <div class="card-header">
                <h3 class="card-title"><i class="fas fa-lightbulb mr-1"></i> Quick Guide</h3>
            </div>
            <div class="card-body" style="font-size: 0.88rem;">
                <div class="mb-3">
                    <span class="badge badge-primary badge-pill mr-1">1</span>
                    <strong>Customize Content</strong>
                    <p class="text-muted small pl-4 mb-1">Use the editor to modify text, layout, images, and HTML.</p>
                </div>
                <div class="mb-3">
                    <span class="badge badge-primary badge-pill mr-1">2</span>
                    <strong>Insert Placeholders</strong>
                    <p class="text-muted small pl-4 mb-1">Expand the "Available Placeholders" panel below. Click any <kbd>[tag]</kbd> to insert at cursor.</p>
                </div>
                <div class="mb-3">
                    <span class="badge badge-primary badge-pill mr-1">3</span>
                    <strong>Save & Generate</strong>
                    <p class="text-muted small pl-4 mb-0">Update your template, then generate from Certificates → Generate.</p>
                </div>
                <hr>
                <p class="small text-muted mb-2"><i class="fas fa-magic mr-1 text-info"></i><strong>Pro Tips:</strong></p>
                <ul class="small text-muted pl-3" style="list-style: disc;">
                    <li>Use <kbd>[student_photo_url]</kbd> inside an <code>&lt;img&gt;</code> tag</li>
                    <li>Use <kbd>[qr_code_url]</kbd> for verification QR codes</li>
                    <li><kbd>[consolidated_marks_table]</kbd> auto-generates the full marksheet</li>
                    <li>For ID Cards, set fixed width/height (e.g. 85mm × 54mm)</li>
                </ul>
                <hr>
                <p class="small text-muted mb-1"><i class="fas fa-palette mr-1 text-warning"></i><strong>Want a different design?</strong></p>
                <a href="{{ route('school.certificate-templates.create') }}" class="btn btn-sm btn-outline-info btn-block">
                    <i class="fas fa-th mr-1"></i> Browse Template Gallery
                </a>
            </div>
        </div>
    </div>
</div>
@stop

@section('css')
<style>
    .thumbnail-upload-box:hover {
        border-color: #007bff !important;
    }
</style>
@append

@section('js')
<script>
$(document).ready(function() {
    // Thumbnail preview
    $('#thumbnail-input').on('change', function() {
        var file = this.files[0];
        if (file) {
            var reader = new FileReader();
            reader.onload = function(e) {
                $('#thumbnail-preview').attr('src', e.target.result).show();
                $('#thumbnail-placeholder').hide();
                $('#thumbnail-upload-box').css('border-color', '#28a745');
                $('#remove-thumbnail').prop('checked', false);
            };
            reader.readAsDataURL(file);
        }
    });

    // Remove thumbnail checkbox
    $('#remove-thumbnail').on('change', function() {
        if ($(this).is(':checked')) {
            $('#thumbnail-preview').hide();
            $('#thumbnail-placeholder').show();
            $('#thumbnail-upload-box').css('border-color', '#dc3545');
        } else {
            @if($thumb)
                $('#thumbnail-preview').attr('src', '{{ $thumb['url'] }}').show();
                $('#thumbnail-placeholder').hide();
                $('#thumbnail-upload-box').css('border-color', '#28a745');
            @endif
        }
    });
});
</script>
@append

@include('school.certificates.templates._styles_and_scripts')