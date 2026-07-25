<div class="alert alert-info">
    <i class="fas fa-info-circle"></i> Add images for your gallery. These will be displayed in a masonry grid layout.
</div>

<div class="card card-secondary">
    <div class="card-header">
        <h3 class="card-title">Gallery Images</h3>
    </div>
    <div class="card-body">
        <div id="gallery_repeater">
            <!-- Container for slides -->
            <div id="gallery_container"></div>
            
            <button type="button" class="btn btn-success btn-sm mt-2" id="add-gallery-item"><i class="fas fa-plus"></i> Add Image</button>
        </div>
    </div>
</div>

<div class="card card-secondary">
    <div class="card-header">
        <h3 class="card-title">Section Headings</h3>
    </div>
    <div class="card-body">
        <div class="form-group">
            <label>Subtitle / Description</label>
            <textarea name="content[subtitle]" class="form-control" rows="2" placeholder="e.g. A glimpse into our school life.">{{ $section->content['subtitle'] ?? '' }}</textarea>
        </div>
    </div>
</div>

@push('js')
<script>
    $(document).ready(function() {
        let itemIndex = 1000; // Start high to avoid conflicts if needed, or just iterate
        // Load existing items
        const existingItems = @json($section->content['images'] ?? []);

        function addGalleryItem(data = {}) {
            const index = itemIndex++;
            const imageUrl = data.image || '';
            const caption = data.caption || '';
            
            const row = `
                <div class="gallery-item card m-2 border">
                    <div class="card-body bg-light p-2">
                        <div class="row align-items-center">
                            <div class="col-md-4">
                                <div class="input-group input-group-sm">
                                    <input type="text" name="content[images][${index}][image]" id="gal_img_${index}" class="form-control" placeholder="Image URL" value="${imageUrl}">
                                    <div class="input-group-append">
                                        <div class="custom-file">
                                            <input type="file" class="custom-file-input image-uploader-input" id="upload_gal_${index}" data-target="#gal_img_${index}">
                                            <label class="custom-file-label" for="upload_gal_${index}"><i class="fas fa-upload"></i></label>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <input type="text" name="content[images][${index}][caption]" class="form-control form-control-sm" placeholder="Caption (Optional)" value="${caption}">
                            </div>
                            <div class="col-md-2 text-right">
                                <button type="button" class="btn btn-danger btn-sm remove-gallery-item"><i class="fas fa-trash"></i></button>
                            </div>
                        </div>
                    </div>
                </div>
            `;
            $('#gallery_container').append(row);
        }

        // Initialize existing
        if (Array.isArray(existingItems) && existingItems.length > 0) {
            existingItems.forEach(item => addGalleryItem(item));
        } else if (typeof existingItems === 'object' && existingItems !== null) {
            // Handle object key-value pair if saved that way
             Object.values(existingItems).forEach(item => addGalleryItem(item));
        } else {
            // Add one empty if none
            addGalleryItem();
        }

        $('#add-gallery-item').click(function() {
            addGalleryItem();
        });

        $(document).on('click', '.remove-gallery-item', function() {
            $(this).closest('.gallery-item').remove();
        });
    });
</script>
@endpush
