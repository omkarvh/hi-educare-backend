<div class="card card-outline card-info">
    <div class="card-header">
        <h3 class="card-title">App Download Grid Settings</h3>
    </div>
    <div class="card-body">
        
        <div class="form-group">
            <label>Subtitle (Badge)</label>
            <input type="text" name="subtitle" class="form-control" value="{{ $section->subtitle }}" placeholder="e.g. Mobile & Desktop">
        </div>

        <div class="form-group">
            <label>Description</label>
            <textarea name="content[description]" class="form-control" rows="2">{{ $section->content['description'] ?? '' }}</textarea>
        </div>

        <div class="form-group">
            <label>Background Image</label>
            <input type="file" name="background_image" class="form-control">
            @if($section->background_image)
                <p class="text-muted mt-2 small">Current: <a href="{{ \App\Support\Media::url($section->background_image) }}" target="_blank">{{ basename($section->background_image) }}</a></p>
            @endif
        </div>

        <hr>
        <h5>App Items (4 Columns Recommendation)</h5>
        <div id="apps-wrapper">
            @if(isset($section->content['apps']) && is_array($section->content['apps']))
                @foreach($section->content['apps'] as $index => $app)
                    <div class="app-item border p-3 mb-3 rounded position-relative" style="background: #f9f9f9;">
                        <span class="badge badge-secondary position-absolute" style="top: -10px; left: 10px;">App {{ $index + 1 }}</span>
                        <button type="button" class="btn btn-danger btn-sm position-absolute remove-app" style="top: 5px; right: 5px;">&times;</button>
                        
                        <div class="row mt-2">
                            <div class="col-md-6 mb-2">
                                <label>App Name</label>
                                <input type="text" name="content[apps][{{ $index }}][name]" class="form-control form-control-sm" value="{{ $app['name'] ?? '' }}" required>
                            </div>
                            <div class="col-md-6 mb-2">
                                <label>Icon (FontAwesome)</label>
                                <div class="input-group input-group-sm">
                                    <input type="text" name="content[apps][{{ $index }}][icon]" class="form-control icon-input" value="{{ $app['icon'] ?? 'fas fa-mobile-alt' }}">
                                    <div class="input-group-append">
                                        <span class="input-group-text"><i class="{{ $app['icon'] ?? 'fas fa-mobile-alt' }}"></i></span>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-12 mb-2">
                                <label>Short Description</label>
                                <input type="text" name="content[apps][{{ $index }}][desc]" class="form-control form-control-sm" value="{{ $app['desc'] ?? '' }}">
                            </div>
                            <div class="col-md-12">
                                <label>Download Link</label>
                                <input type="text" name="content[apps][{{ $index }}][link]" class="form-control form-control-sm" value="{{ $app['link'] ?? '#' }}" placeholder="https://...">
                            </div>
                        </div>
                    </div>
                @endforeach
            @endif
        </div>

        <button type="button" class="btn btn-success btn-sm" id="add-app"><i class="fas fa-plus"></i> Add App Item</button>
    </div>
</div>

@push('js')
<script>
    $(document).ready(function() {
        let appIndex = {{ isset($section->content['apps']) ? count($section->content['apps']) : 0 }};

        $('#add-app').click(function() {
            let html = `
                <div class="app-item border p-3 mb-3 rounded position-relative animate__animated animate__fadeIn" style="background: #f9f9f9;">
                    <span class="badge badge-secondary position-absolute" style="top: -10px; left: 10px;">New App</span>
                    <button type="button" class="btn btn-danger btn-sm position-absolute remove-app" style="top: 5px; right: 5px;">&times;</button>
                    
                    <div class="row mt-2">
                        <div class="col-md-6 mb-2">
                            <label>App Name</label>
                            <input type="text" name="content[apps][${appIndex}][name]" class="form-control form-control-sm" required>
                        </div>
                        <div class="col-md-6 mb-2">
                            <label>Icon (FontAwesome)</label>
                            <div class="input-group input-group-sm">
                                <input type="text" name="content[apps][${appIndex}][icon]" class="form-control icon-input" value="fas fa-mobile-alt">
                                <div class="input-group-append">
                                    <span class="input-group-text"><i class="fas fa-mobile-alt"></i></span>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-12 mb-2">
                            <label>Short Description</label>
                            <input type="text" name="content[apps][${appIndex}][desc]" class="form-control form-control-sm">
                        </div>
                        <div class="col-md-12">
                            <label>Download Link</label>
                            <input type="text" name="content[apps][${appIndex}][link]" class="form-control form-control-sm" value="#" placeholder="https://...">
                        </div>
                    </div>
                </div>
            `;
            $('#apps-wrapper').append(html);
            appIndex++;
        });

        $(document).on('click', '.remove-app', function() {
            $(this).closest('.app-item').remove();
        });

        $(document).on('input', '.icon-input', function() {
            let iconClass = $(this).val();
            $(this).closest('.input-group').find('i').attr('class', iconClass);
        });
    });
</script>
@endpush
