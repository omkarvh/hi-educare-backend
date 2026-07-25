<div class="alert alert-info">
    <i class="fas fa-info-circle"></i> Add multiple slides for your Hero Carousel. Each slide can have a background image, title, and call-to-action.
</div>

{{-- Repeater for Slides --}}
<div class="card card-secondary">
    <div class="card-header">
        <h3 class="card-title">Carousel Slides</h3>
    </div>
    <div class="card-body p-0">
        <div id="slides_container">
            @php
                $slides = $section->content['slides'] ?? [];
            @endphp
            @foreach($slides as $index => $slide)
                <div class="slide-item card m-3 border">
                    <div class="card-body bg-light">
                        <div class="row">
                            <div class="col-md-4">
                                <label>Background Image</label>
                                <div class="input-group mb-2">
                                    <input type="text" name="content[slides][{{ $index }}][image]" id="slide_img_{{ $index }}" class="form-control form-control-sm" placeholder="Image URL" value="{{ $slide['image'] ?? '' }}">
                                    <div class="input-group-append">
                                        <div class="custom-file">
                                            <input type="file" class="custom-file-input image-uploader-input" id="upload_{{ $index }}" data-target="#slide_img_{{ $index }}">
                                            <label class="custom-file-label" for="upload_{{ $index }}"><i class="fas fa-upload"></i></label>
                                        </div>
                                    </div>
                                </div>
                                <small class="text-muted">Recommended: 1920x800px</small>
                            </div>
                            <div class="col-md-8">
                                <div class="row">
                                    <div class="col-md-6 mb-2">
                                        <label>Slide Title</label>
                                        <input type="text" name="content[slides][{{ $index }}][title]" class="form-control form-control-sm" placeholder="Main Heading" value="{{ $slide['title'] ?? '' }}">
                                    </div>
                                    <div class="col-md-6 mb-2">
                                        <label>Subtitle / Description</label>
                                        <input type="text" name="content[slides][{{ $index }}][subtitle]" class="form-control form-control-sm" placeholder="Short description" value="{{ $slide['subtitle'] ?? '' }}">
                                    </div>
                                    <div class="col-md-6 mb-2">
                                        <label>Primary CTA Text</label>
                                        <input type="text" name="content[slides][{{ $index }}][cta_text]" class="form-control form-control-sm" placeholder="e.g. Get Started" value="{{ $slide['cta_text'] ?? '' }}">
                                    </div>
                                    <div class="col-md-6 mb-2">
                                        <label>Primary CTA Link</label>
                                        <input type="text" name="content[slides][{{ $index }}][cta_link]" class="form-control form-control-sm" placeholder="e.g. /register" value="{{ $slide['cta_link'] ?? '' }}">
                                    </div>
                                    <div class="col-md-6">
                                        <label>Secondary CTA Text</label>
                                        <input type="text" name="content[slides][{{ $index }}][cta2_text]" class="form-control form-control-sm" placeholder="e.g. Book Demo" value="{{ $slide['cta2_text'] ?? '' }}">
                                    </div>
                                    <div class="col-md-6">
                                        <label>Secondary CTA Link</label>
                                        <input type="text" name="content[slides][{{ $index }}][cta2_link]" class="form-control form-control-sm" placeholder="e.g. /contact" value="{{ $slide['cta2_link'] ?? '' }}">
                                    </div>
                                </div>
                            </div>
                        </div>
                        <button type="button" class="btn btn-danger btn-sm remove-slide mt-2 float-right"><i class="fas fa-trash"></i> Remove Slide</button>
                    </div>
                </div>
            @endforeach
        </div>
    </div>
    <div class="card-footer">
        <button type="button" class="btn btn-success btn-sm" id="add_slide_btn"><i class="fas fa-plus"></i> Add New Slide</button>
    </div>
</div>

<script>
    document.addEventListener("DOMContentLoaded", function() {
        let slideIndex = {{ count($slides) }};
        
        $('#add_slide_btn').click(function() {
            const row = `
                <div class="slide-item card m-3 border">
                     <div class="card-body bg-light">
                        <div class="row">
                            <div class="col-md-4">
                                <label>Background Image</label>
                                <div class="input-group mb-2">
                                    <input type="text" name="content[slides][${slideIndex}][image]" id="slide_img_${slideIndex}" class="form-control form-control-sm" placeholder="Image URL">
                                    <div class="input-group-append">
                                        <div class="custom-file">
                                            <input type="file" class="custom-file-input image-uploader-input" id="upload_${slideIndex}" data-target="#slide_img_${slideIndex}">
                                            <label class="custom-file-label" for="upload_${slideIndex}"><i class="fas fa-upload"></i></label>
                                        </div>
                                    </div>
                                </div>
                                <small class="text-muted">Recommended: 1920x800px</small>
                            </div>
                            <div class="col-md-8">
                                <div class="row">
                                    <div class="col-md-6 mb-2">
                                        <label>Slide Title</label>
                                        <input type="text" name="content[slides][${slideIndex}][title]" class="form-control form-control-sm" placeholder="Main Heading">
                                    </div>
                                    <div class="col-md-6 mb-2">
                                        <label>Subtitle / Description</label>
                                        <input type="text" name="content[slides][${slideIndex}][subtitle]" class="form-control form-control-sm" placeholder="Short description">
                                    </div>
                                    <div class="col-md-6 mb-2">
                                        <label>Primary CTA Text</label>
                                        <input type="text" name="content[slides][${slideIndex}][cta_text]" class="form-control form-control-sm" placeholder="e.g. Get Started">
                                    </div>
                                    <div class="col-md-6 mb-2">
                                        <label>Primary CTA Link</label>
                                        <input type="text" name="content[slides][${slideIndex}][cta_link]" class="form-control form-control-sm" placeholder="e.g. /register">
                                    </div>
                                    <div class="col-md-6">
                                        <label>Secondary CTA Text</label>
                                        <input type="text" name="content[slides][${slideIndex}][cta2_text]" class="form-control form-control-sm" placeholder="e.g. Book Demo">
                                    </div>
                                    <div class="col-md-6">
                                        <label>Secondary CTA Link</label>
                                        <input type="text" name="content[slides][${slideIndex}][cta2_link]" class="form-control form-control-sm" placeholder="e.g. /contact">
                                    </div>
                                </div>
                            </div>
                        </div>
                        <button type="button" class="btn btn-danger btn-sm remove-slide mt-2 float-right"><i class="fas fa-trash"></i> Remove Slide</button>
                    </div>
                </div>
            `;
            $('#slides_container').append(row);
            slideIndex++;
        });

        $(document).on('click', '.remove-slide', function() {
            $(this).closest('.slide-item').remove();
        });
    });
</script>
