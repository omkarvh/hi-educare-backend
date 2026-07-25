<div class="card card-outline card-info">
    <div class="card-header">
        <h3 class="card-title">USP Grid Settings</h3>
    </div>
    <div class="card-body">
        
        <div class="form-group">
            <label>Subtitle (Badge)</label>
            <input type="text" name="subtitle" class="form-control" value="{{ $section->subtitle }}" placeholder="e.g. Our Features">
        </div>

        <div class="form-group">
            <label>Description</label>
            <textarea name="content[description]" class="form-control" rows="3">{{ $section->content['description'] ?? '' }}</textarea>
        </div>

        <div class="form-group">
            <label>Background Image</label>
            @if($section->background_image)
                <div class="mb-2">
                    <img src="{{ \App\Support\Media::url($section->background_image) }}" alt="Current Background" class="img-thumbnail" style="max-height: 150px;">
                </div>
            @endif
            <input type="file" name="background_image" class="form-control-file">
            <small class="text-muted">Recommended size: 1920x1080px. High-quality gradients work best.</small>
        </div>

        <hr>
        <h4>Modules List</h4>
        <div id="modules-wrapper">
            @if(isset($section->content['modules']) && is_array($section->content['modules']))
                @foreach($section->content['modules'] as $index => $module)
                    <div class="module-item border p-3 mb-3 rounded position-relative" style="background: #f9f9f9;">
                        <span class="badge badge-secondary position-absolute" style="top: -10px; left: 10px;">Module {{ $index + 1 }}</span>
                        <button type="button" class="btn btn-danger btn-sm position-absolute remove-module" style="top: 5px; right: 5px;">&times;</button>
                        
                        <div class="row mt-2">
                            <div class="col-md-6">
                                <label>Title</label>
                                <input type="text" name="content[modules][{{ $index }}][title]" class="form-control form-control-sm" value="{{ $module['title'] ?? '' }}" required>
                            </div>
                            <div class="col-md-6">
                                <label>Icon (FontAwesome)</label>
                                <div class="input-group input-group-sm">
                                    <input type="text" name="content[modules][{{ $index }}][icon]" class="form-control icon-input" value="{{ $module['icon'] ?? 'fas fa-star' }}" placeholder="fas fa-star">
                                    <div class="input-group-append">
                                        <span class="input-group-text"><i class="{{ $module['icon'] ?? 'fas fa-star' }}"></i></span>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                @endforeach
            @else
                {{-- Empty State or Default First Item --}}
                <div class="module-item border p-3 mb-3 rounded position-relative" style="background: #f9f9f9;">
                    <span class="badge badge-secondary position-absolute" style="top: -10px; left: 10px;">Module 1</span>
                    <div class="row mt-2">
                        <div class="col-md-6">
                            <label>Title</label>
                            <input type="text" name="content[modules][0][title]" class="form-control form-control-sm" placeholder="Module Name" required>
                        </div>
                        <div class="col-md-6">
                            <label>Icon (FontAwesome)</label>
                            <input type="text" name="content[modules][0][icon]" class="form-control form-control-sm" placeholder="fas fa-check" value="fas fa-check">
                        </div>
                    </div>
                </div>
            @endif
        </div>

        <button type="button" class="btn btn-success btn-sm" id="add-module"><i class="fas fa-plus"></i> Add Module</button>
    </div>
</div>

@push('js')
<script>
    $(document).ready(function() {
        let moduleIndex = {{ isset($section->content['modules']) ? count($section->content['modules']) : 1 }};

        $('#add-module').click(function() {
            let html = `
                <div class="module-item border p-3 mb-3 rounded position-relative animate__animated animate__fadeIn" style="background: #f9f9f9;">
                    <span class="badge badge-secondary position-absolute" style="top: -10px; left: 10px;">New Module</span>
                    <button type="button" class="btn btn-danger btn-sm position-absolute remove-module" style="top: 5px; right: 5px;">&times;</button>
                    
                    <div class="row mt-2">
                        <div class="col-md-6">
                            <label>Title</label>
                            <input type="text" name="content[modules][${moduleIndex}][title]" class="form-control form-control-sm" required>
                        </div>
                        <div class="col-md-6">
                            <label>Icon (FontAwesome)</label>
                            <input type="text" name="content[modules][${moduleIndex}][icon]" class="form-control form-control-sm" value="fas fa-star">
                        </div>
                    </div>
                </div>
            `;
            $('#modules-wrapper').append(html);
            moduleIndex++;
        });

        $(document).on('click', '.remove-module', function() {
            $(this).closest('.module-item').remove();
        });

        // Simple icon preview updater
        $(document).on('input', '.icon-input', function() {
            let iconClass = $(this).val();
            $(this).closest('.input-group').find('i').attr('class', iconClass);
        });
    });
</script>
@endpush
