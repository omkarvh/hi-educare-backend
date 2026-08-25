{{--
    Live design preview, shared by Student and Staff ID Cards.

    Same two-tier approach as the certificate generate form: show the saved
    thumbnail when there is one, otherwise render the template's own markup in an
    iframe with sample values substituted — a design with no thumbnail must still
    be previewable, or picking one is guesswork.

    Expects: $templates (the same collection feeding select[name=template_id]).
    Self-contained: binds itself to that select inside the surrounding form.
--}}
<div class="idc-preview-wrap">
    <div class="idc-preview-head"><i class="far fa-eye mr-1"></i> Live preview</div>
    <div class="idc-preview">
        <div class="idc-preview-empty" id="idc-preview-empty">
            <i class="far fa-image"></i>
            <span>Select a design to preview it here</span>
        </div>
        <img id="idc-preview-img" src="" alt="" style="display:none;">
        <iframe id="idc-preview-frame" frameborder="0" scrolling="no" style="display:none;"></iframe>
    </div>
    <div class="idc-preview-caption" id="idc-preview-caption" style="display:none;">
        <span class="idc-preview-name" id="idc-preview-name"></span>
        <span class="idc-preview-chip" id="idc-preview-chip"></span>
    </div>
</div>

@php
    // Only for designs with no saved thumbnail — everything else uses the image.
    $idcPreviewHtml = [];
    foreach ($templates as $idcTpl) {
        if ($idcTpl->effective_thumbnail) {
            continue;
        }
        $sample = \App\Support\CardPreviewHtml::sample($idcTpl->content, 0.75);
        if ($sample !== null) {
            $idcPreviewHtml[$idcTpl->id] = $sample;
        }
    }
@endphp
<script>window.idcPreviewHtml = @json($idcPreviewHtml);</script>

<style>
    .idc-preview-wrap { position: sticky; top: 12px; }
    .idc-preview-head {
        font-size: .74rem; font-weight: 600; text-transform: uppercase; letter-spacing: .02em;
        color: var(--tpl-text-3); margin-bottom: 6px;
    }
    .idc-preview {
        height: 300px; border: 1px dashed #d1d5db; border-radius: 10px; background: #f9fafb;
        display: flex; align-items: center; justify-content: center;
        padding: 12px; position: relative; overflow: hidden;
    }
    .idc-preview-empty { text-align: center; color: #9ca3af; }
    .idc-preview-empty i { font-size: 2.2rem; display: block; margin-bottom: 8px; }
    .idc-preview-empty span { font-size: .82rem; }
    #idc-preview-img { max-width: 100%; max-height: 100%; object-fit: contain; border-radius: 6px; }
    #idc-preview-frame { width: 100%; height: 100%; border: none; background: #fff; border-radius: 6px; pointer-events: none; }
    .idc-preview-caption {
        display: flex; align-items: center; gap: 8px; margin-top: 10px; flex-wrap: wrap; justify-content: center;
    }
    .idc-preview-name { font-size: .85rem; font-weight: 600; color: var(--tpl-text); }
    .idc-preview-chip { font-size: .68rem; border-radius: 999px; padding: 2px 9px; background: #ecfdf5; color: #047857; }
    @media (max-width: 991px) {
        .idc-preview-wrap { position: static; margin-top: 10px; }
        .idc-preview { height: 240px; }
    }
</style>

{{-- Vanilla JS on purpose: this partial renders inside the content section,
     which is emitted before AdminLTE loads jQuery in the footer. --}}
<script>
document.addEventListener('DOMContentLoaded', function () {
    var sel = document.querySelector('select[name=template_id]');
    if (!sel) return;

    var img = document.getElementById('idc-preview-img');
    var frame = document.getElementById('idc-preview-frame');
    var empty = document.getElementById('idc-preview-empty');
    var cap = document.getElementById('idc-preview-caption');

    function render() {
        var opt = sel.options[sel.selectedIndex];
        var value = opt ? opt.value : '';
        var thumb = opt ? opt.getAttribute('data-thumb') : '';
        var html = (window.idcPreviewHtml || {})[value];

        function caption() {
            document.getElementById('idc-preview-name').textContent = opt.textContent.trim();
            document.getElementById('idc-preview-chip').textContent = opt.getAttribute('data-size') || '';
            cap.style.display = 'flex';
        }
        function reset() {
            img.style.display = 'none';
            frame.style.display = 'none';
            frame.removeAttribute('srcdoc');
            cap.style.display = 'none';
        }

        if (value && thumb) {
            reset();
            img.src = thumb;
            img.style.display = '';
            empty.style.display = 'none';
            caption();
        } else if (value && html) {
            reset();
            frame.setAttribute('srcdoc', html);
            frame.style.display = '';
            empty.style.display = 'none';
            caption();
        } else {
            reset();
            empty.style.display = '';
            empty.querySelector('span').textContent = value
                ? 'No preview available for this design'
                : 'Select a design to preview it here';
        }
    }

    // The design select is deliberately NOT a Select2 control: Select2 emits its
    // change through jQuery, which does not reach native listeners — this one and
    // the print-layout panel's card-size listener would both go dead.
    sel.addEventListener('change', render);
    render();
});
</script>
