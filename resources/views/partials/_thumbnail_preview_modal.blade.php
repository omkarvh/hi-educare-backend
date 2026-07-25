{{-- Thumbnail Full Preview Modal --}}
<div class="modal fade" id="thumbnailPreviewModal" tabindex="-1" role="dialog" aria-labelledby="thumbnailPreviewLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered" role="document">
        <div class="modal-content border-0 shadow-lg" style="border-radius: .75rem; overflow: hidden;">
            <div class="modal-header border-0 bg-dark text-white py-2 px-3">
                <h5 class="modal-title" id="thumbnailPreviewLabel">
                    <i class="fas fa-eye mr-1"></i> <span id="thumbnail-preview-name">Template Preview</span>
                </h5>
                <button type="button" class="close text-white" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body p-0 text-center" style="background: #f0f0f0; max-height: 75vh; overflow-y: auto;">
                <img id="thumbnail-preview-img" src="" alt="Template Preview"
                     style="max-width: 100%; height: auto; display: block; margin: 0 auto;">
            </div>
            <div class="modal-footer border-0 bg-light py-2 justify-content-between">
                <span class="text-muted small" id="thumbnail-preview-badge"></span>
                <div>
                    <a href="#" id="thumbnail-preview-edit-btn" class="btn btn-sm btn-outline-primary mr-1">
                        <i class="fas fa-edit mr-1"></i> Edit Template
                    </a>
                    <button type="button" class="btn btn-sm btn-secondary" data-dismiss="modal">Close</button>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
function openThumbnailPreview(imgUrl, templateName, editUrl, isInherited) {
    $('#thumbnail-preview-img').attr('src', imgUrl);
    $('#thumbnail-preview-name').text(templateName || 'Template Preview');
    if (editUrl) {
        $('#thumbnail-preview-edit-btn').attr('href', editUrl).show();
    } else {
        $('#thumbnail-preview-edit-btn').hide();
    }
    if (isInherited) {
        $('#thumbnail-preview-badge').html('<i class="fas fa-info-circle text-info mr-1"></i> Showing original template preview');
    } else {
        $('#thumbnail-preview-badge').html('');
    }
    $('#thumbnailPreviewModal').modal('show');
}
</script>
