<div class="alert alert-info">
    <i class="fas fa-info-circle"></i> Customize the contact details and form header. Form submissions will be sent to the School Admin Email.
</div>

<div class="card card-secondary">
    <div class="card-header">
        <h3 class="card-title">Contact Information</h3>
    </div>
    <div class="card-body">
        <div class="row">
            <div class="col-md-6 mb-3">
                <label>Phone Number</label>
                <input type="text" name="content[phone]" class="form-control" value="{{ $section->content['phone'] ?? '' }}" placeholder="+91 1234 567 890">
            </div>
            
            <div class="col-md-6 mb-3">
                <label>Email Address</label>
                <input type="text" name="content[email]" class="form-control" value="{{ $section->content['email'] ?? '' }}" placeholder="contact@yourschool.com">
            </div>
            
            <div class="col-md-12 mb-3">
                <label>Address</label>
                <textarea name="content[address]" class="form-control" rows="2" placeholder="School Address">{{ $section->content['address'] ?? '' }}</textarea>
            </div>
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
            <textarea name="content[subtitle]" class="form-control" rows="2" placeholder="e.g. Have questions? Reach out to us.">{{ $section->content['subtitle'] ?? '' }}</textarea>
        </div>
    </div>
</div>

<div class="card card-secondary">
    <div class="card-header">
        <h3 class="card-title">Background Styling</h3>
    </div>
    <div class="card-body">
        <div class="form-group">
            <label>Section Background Image (Optional)</label>
            @if($section->background_image)
                <div class="mb-2">
                    <img src="{{ \App\Support\Media::url($section->background_image) }}" alt="Current Background" class="img-thumbnail" style="max-height: 150px;">
                </div>
            @endif
            <input type="file" name="background_image" class="form-control-file">
            <small class="text-muted">Upload an image to show behind the contact form. Recommended size: 1920x1080px.</small>
        </div>
    </div>
</div>
