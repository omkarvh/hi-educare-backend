@php
    $content = is_array($section->content) ? $section->content : [];
    $slides = $content['slides'] ?? [];
@endphp

<div class="alert alert-info">
    <i class="fas fa-info-circle"></i> <strong>Tech Style Hero Slider</strong> — Dark animated hero with auto-rotating slides. Each slide supports title, description, CTAs, image, and stats.
    <br><small class="text-muted"><strong>Tip:</strong> Use <code>{curly braces}</code> for gradient text. E.g. <code>The {Ultimate} School ERP</code></small>
</div>

<div class="card card-secondary">
    <div class="card-header"><h3 class="card-title">Slider Settings</h3></div>
    <div class="card-body">
        <div class="row">
            <div class="col-md-4">
                <div class="form-group">
                    <label>Autoplay Speed (ms)</label>
                    <input type="number" name="content[autoplay_speed]" class="form-control" value="{{ $content['autoplay_speed'] ?? 5000 }}" min="2000" max="15000" step="500">
                </div>
            </div>
        </div>
    </div>
</div>

<div class="card card-secondary">
    <div class="card-header"><h3 class="card-title"><i class="fas fa-images mr-1"></i> Slides</h3></div>
    <div class="card-body">
        <div id="hts_slides_container"></div>
        <button type="button" class="btn btn-success btn-sm mt-2" id="add-hts-slide"><i class="fas fa-plus"></i> Add Slide</button>
    </div>
</div>

@push('js')
<script>
$(document).ready(function() {
    let idx = 1000;
    const existing = @json($slides);

    function addSlide(data) {
        data = data || {};
        const i = idx++;
        const badge = (data.badge || '').replace(/"/g, '&quot;');
        const title = (data.title || '').replace(/"/g, '&quot;');
        const desc = (data.description || '').replace(/"/g, '&quot;');
        const ctaPT = (data.cta_primary_text || '').replace(/"/g, '&quot;');
        const ctaPL = (data.cta_primary_link || '').replace(/"/g, '&quot;');
        const ctaST = (data.cta_secondary_text || '').replace(/"/g, '&quot;');
        const ctaSL = (data.cta_secondary_link || '').replace(/"/g, '&quot;');
        const image = (data.image || '').replace(/"/g, '&quot;');

        // Stats
        let statsHtml = '';
        const stats = data.stats || [];
        stats.forEach(function(st, si) {
            const sn = (st.number || '').replace(/"/g, '&quot;');
            const sl = (st.label || '').replace(/"/g, '&quot;');
            statsHtml += `
                <div class="d-flex gap-2 mb-1 hts-stat-row">
                    <input type="text" name="content[slides][${i}][stats][${si}][number]" class="form-control form-control-sm" style="width:80px" value="${sn}" placeholder="50+">
                    <input type="text" name="content[slides][${i}][stats][${si}][label]" class="form-control form-control-sm" value="${sl}" placeholder="Modules">
                    <button type="button" class="btn btn-danger btn-xs" onclick="$(this).closest('.hts-stat-row').remove();"><i class="fas fa-times"></i></button>
                </div>
            `;
        });

        const html = `
            <div class="hts-slide-item card border mb-3">
                <div class="card-header bg-light py-2 d-flex justify-content-between align-items-center">
                    <span class="text-muted small"><i class="fas fa-grip-vertical mr-1"></i> Slide #${i - 999}</span>
                    <button type="button" class="btn btn-danger btn-xs" onclick="$(this).closest('.hts-slide-item').remove();"><i class="fas fa-trash"></i></button>
                </div>
                <div class="card-body p-3">
                    <div class="row">
                        <div class="col-md-4 mb-2">
                            <label class="small font-weight-bold">Badge Text</label>
                            <input type="text" name="content[slides][${i}][badge]" class="form-control form-control-sm" value="${badge}" placeholder="🚀 Next-Gen School Management">
                        </div>
                        <div class="col-md-8 mb-2">
                            <label class="small font-weight-bold">Title <small class="text-muted">(use {braces} for gradient)</small></label>
                            <input type="text" name="content[slides][${i}][title]" class="form-control form-control-sm" value="${title}" placeholder="The {Ultimate} School ERP">
                        </div>
                    </div>
                    <div class="form-group mb-2">
                        <label class="small font-weight-bold">Description</label>
                        <textarea name="content[slides][${i}][description]" class="form-control form-control-sm" rows="2" placeholder="Multi-school management with 50+ modules...">${desc}</textarea>
                    </div>
                    <div class="row mb-2">
                        <div class="col-md-3">
                            <label class="small font-weight-bold">Primary CTA Text</label>
                            <input type="text" name="content[slides][${i}][cta_primary_text]" class="form-control form-control-sm" value="${ctaPT}" placeholder="Start Free Trial">
                        </div>
                        <div class="col-md-3">
                            <label class="small font-weight-bold">Primary CTA Link</label>
                            <input type="text" name="content[slides][${i}][cta_primary_link]" class="form-control form-control-sm" value="${ctaPL}" placeholder="/register">
                        </div>
                        <div class="col-md-3">
                            <label class="small font-weight-bold">Secondary CTA Text</label>
                            <input type="text" name="content[slides][${i}][cta_secondary_text]" class="form-control form-control-sm" value="${ctaST}" placeholder="View Demo">
                        </div>
                        <div class="col-md-3">
                            <label class="small font-weight-bold">Secondary CTA Link</label>
                            <input type="text" name="content[slides][${i}][cta_secondary_link]" class="form-control form-control-sm" value="${ctaSL}" placeholder="#demo-videos">
                        </div>
                    </div>
                    <div class="form-group mb-2">
                        <label class="small font-weight-bold">Slide Image <small class="text-muted">(optional — shows screenshot on right)</small></label>
                        <div class="input-group input-group-sm">
                            <input type="text" name="content[slides][${i}][image]" id="hts_img_${i}" class="form-control" value="${image}" placeholder="Upload image or paste URL">
                            <div class="input-group-append">
                                <div class="custom-file" style="max-width:80px;">
                                    <input type="file" class="custom-file-input image-uploader-input" id="upload_hts_${i}" data-target="#hts_img_${i}">
                                    <label class="custom-file-label" for="upload_hts_${i}"><i class="fas fa-upload"></i></label>
                                </div>
                            </div>
                        </div>
                    </div>
                    <label class="small font-weight-bold">Stats (optional)</label>
                    <div class="hts-stats-list">${statsHtml}</div>
                    <button type="button" class="btn btn-outline-primary btn-xs mt-1" onclick="addStatRow(this, ${i})"><i class="fas fa-plus"></i> Add Stat</button>
                </div>
            </div>
        `;
        $('#hts_slides_container').append(html);
    }

    window.addStatRow = function(btn, slideIdx) {
        const list = $(btn).siblings('.hts-stats-list');
        const si = Date.now();
        list.append(`
            <div class="d-flex gap-2 mb-1 hts-stat-row">
                <input type="text" name="content[slides][${slideIdx}][stats][${si}][number]" class="form-control form-control-sm" style="width:80px" placeholder="50+">
                <input type="text" name="content[slides][${slideIdx}][stats][${si}][label]" class="form-control form-control-sm" placeholder="Modules">
                <button type="button" class="btn btn-danger btn-xs" onclick="$(this).closest('.hts-stat-row').remove();"><i class="fas fa-times"></i></button>
            </div>
        `);
    };

    (Array.isArray(existing) ? existing : Object.values(existing || {})).forEach(s => addSlide(s));
    if (!existing || (Array.isArray(existing) && existing.length === 0)) addSlide();

    $('#add-hts-slide').click(() => addSlide());
});
</script>
@endpush
