@php
    $content = is_array($section->content) ? $section->content : [];
    $socials = $content['socials'] ?? [];
@endphp

<div class="alert alert-info">
    <i class="fas fa-info-circle"></i> <strong>Tech Style Contact</strong> — Dark-themed contact form with info cards, WhatsApp CTA, social links, and optional map embed.
    <br><small class="text-muted"><strong>Tip:</strong> Use <code>{curly braces}</code> in the Title for gradient text.</small>
</div>

<div class="card card-secondary">
    <div class="card-header"><h3 class="card-title">Section Settings</h3></div>
    <div class="card-body">
        <div class="form-group">
            <label>Subtitle</label>
            <textarea name="subtitle" class="form-control" rows="2">{{ old('subtitle', $section->subtitle) }}</textarea>
        </div>
    </div>
</div>

<div class="card card-secondary">
    <div class="card-header"><h3 class="card-title"><i class="fas fa-address-book mr-1"></i> Contact Details</h3></div>
    <div class="card-body">
        <div class="row">
            <div class="col-md-6">
                <div class="form-group">
                    <label>Email</label>
                    <input type="email" name="content[email]" class="form-control" value="{{ $content['email'] ?? '' }}" placeholder="hello@example.com">
                </div>
            </div>
            <div class="col-md-6">
                <div class="form-group">
                    <label>Phone</label>
                    <input type="text" name="content[phone]" class="form-control" value="{{ $content['phone'] ?? '' }}" placeholder="+91 6263056779">
                </div>
            </div>
        </div>
        <div class="row">
            <div class="col-md-6">
                <div class="form-group">
                    <label>WhatsApp Number <small class="text-muted">(with country code, no +)</small></label>
                    <input type="text" name="content[whatsapp]" class="form-control" value="{{ $content['whatsapp'] ?? '' }}" placeholder="916263056779">
                </div>
            </div>
            <div class="col-md-6">
                <div class="form-group">
                    <label>Office Address</label>
                    <input type="text" name="content[address]" class="form-control" value="{{ $content['address'] ?? '' }}" placeholder="City, State, Country">
                </div>
            </div>
        </div>
        <div class="form-group">
            <label>Form Action URL <small class="text-muted">(leave empty for default)</small></label>
            <input type="text" name="content[form_action]" class="form-control" value="{{ $content['form_action'] ?? '' }}" placeholder="Default: /contact">
        </div>
        <div class="form-group">
            <label>Google Maps Embed Code <small class="text-muted">(optional — paste iframe HTML)</small></label>
            <textarea name="content[map_embed]" class="form-control" rows="3" placeholder='<iframe src="https://www.google.com/maps/embed?..." ...></iframe>'>{{ $content['map_embed'] ?? '' }}</textarea>
        </div>
    </div>
</div>

<div class="card card-secondary">
    <div class="card-header"><h3 class="card-title"><i class="fas fa-share-alt mr-1"></i> Social Links</h3></div>
    <div class="card-body">
        <div id="ct_socials_container"></div>
        <button type="button" class="btn btn-success btn-sm mt-2" id="add-ct-social"><i class="fas fa-plus"></i> Add Social Link</button>
    </div>
</div>

@push('js')
<script>
$(document).ready(function() {
    let idx = 1000;
    const existing = @json($socials);

    function addSocial(data) {
        data = data || {};
        const i = idx++;
        const icon = (data.icon || 'fab fa-globe').replace(/"/g, '&quot;');
        const url = (data.url || '').replace(/"/g, '&quot;');
        const label = (data.label || '').replace(/"/g, '&quot;');
        $('#ct_socials_container').append(`
            <div class="ct-social-item d-flex align-items-center mb-2 gap-2">
                <input type="text" name="content[socials][${i}][icon]" class="form-control form-control-sm" style="width:150px" placeholder="fab fa-github" value="${icon}">
                <input type="text" name="content[socials][${i}][url]" class="form-control form-control-sm" placeholder="https://github.com/..." value="${url}">
                <input type="text" name="content[socials][${i}][label]" class="form-control form-control-sm" style="width:120px" placeholder="GitHub" value="${label}">
                <button type="button" class="btn btn-danger btn-xs" onclick="$(this).closest('.ct-social-item').remove();"><i class="fas fa-trash"></i></button>
            </div>
        `);
    }

    (Array.isArray(existing) ? existing : Object.values(existing || {})).forEach(s => addSocial(s));
    if (!existing || (Array.isArray(existing) && existing.length === 0)) {
        addSocial({icon:'fab fa-github',url:'',label:'GitHub'});
        addSocial({icon:'fab fa-youtube',url:'',label:'YouTube'});
    }

    $('#add-ct-social').click(() => addSocial());
});
</script>
@endpush
