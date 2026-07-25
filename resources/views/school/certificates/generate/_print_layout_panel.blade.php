{{--
    Print Layout — Sheet & Card Setup panel, shared by the student generate
    form and the staff ID-card form. Self-contained (vanilla JS): expects the
    surrounding form to have a select[name=generation_mode] and a
    select[name=template_id] whose options may carry data-w / data-h /
    data-has-back attributes.
--}}
<div class="col-md-12" id="print-layout-panel">
    <div class="card card-outline card-secondary mb-2">
        <div class="card-header py-2">
            <h3 class="card-title" style="font-size: 0.95rem;"><i class="fas fa-th mr-1"></i> Print Layout — Sheet &amp; Card Setup</h3>
        </div>
        <div class="card-body py-2">
            <div class="row">
                <div class="form-group col-md-3">
                    <label class="small mb-1">Card Size</label>
                    <select name="card_size" id="card_size" class="form-control form-control-sm">
                        <option value="template" id="card-size-template-opt">Use template size</option>
                        <option value="cr80_portrait">CR80 Portrait — 54 × 85.6 mm</option>
                        <option value="cr80_landscape">CR80 Landscape — 85.6 × 54 mm</option>
                        <option value="a7_portrait">A7 Badge — 74 × 105 mm</option>
                        <option value="a6_portrait">A6 Portrait — 105 × 148 mm</option>
                        <option value="a6_landscape">A6 Landscape — 148 × 105 mm</option>
                        <option value="custom">Custom…</option>
                    </select>
                </div>
                <div class="form-group col-md-1" id="custom-size-w" style="display:none;">
                    <label class="small mb-1">W (mm)</label>
                    <input type="number" step="0.1" min="20" max="500" name="custom_card_width_mm" class="form-control form-control-sm" value="54">
                </div>
                <div class="form-group col-md-1" id="custom-size-h" style="display:none;">
                    <label class="small mb-1">H (mm)</label>
                    <input type="number" step="0.1" min="20" max="500" name="custom_card_height_mm" class="form-control form-control-sm" value="85.6">
                </div>
                <div class="form-group col-md-2">
                    <label class="small mb-1">Paper</label>
                    <select name="paper" class="form-control form-control-sm">
                        <option value="a4" selected>A4 (210 × 297 mm)</option>
                        <option value="a3">A3 (297 × 420 mm)</option>
                        <option value="letter">Letter (8.5 × 11 in)</option>
                        <option value="legal">Legal (8.5 × 14 in)</option>
                    </select>
                </div>
                <div class="form-group col-md-2">
                    <label class="small mb-1">Sheet Orientation</label>
                    <select name="paper_orientation" class="form-control form-control-sm">
                        <option value="portrait" selected>Portrait</option>
                        <option value="landscape">Landscape</option>
                    </select>
                </div>
                <div class="form-group col-md-1">
                    <label class="small mb-1">Margin (mm)</label>
                    <input type="number" step="0.5" min="0" max="50" name="margin_mm" class="form-control form-control-sm" value="10">
                </div>
                <div class="form-group col-md-1">
                    <label class="small mb-1">Gap (mm)</label>
                    <input type="number" step="0.5" min="0" max="30" name="gap_mm" class="form-control form-control-sm" value="3">
                </div>
                <div class="form-group col-md-2 pt-3">
                    <div class="custom-control custom-checkbox">
                        <input type="checkbox" class="custom-control-input" id="cut_marks" name="cut_marks" value="1" checked>
                        <label class="custom-control-label small" for="cut_marks">Cut marks</label>
                    </div>
                    <div class="custom-control custom-checkbox">
                        <input type="checkbox" class="custom-control-input" id="align_center" name="align_center" value="1" checked>
                        <label class="custom-control-label small" for="align_center">Align center</label>
                    </div>
                    <div class="custom-control custom-checkbox">
                        <input type="checkbox" class="custom-control-input" id="cut_stack" name="cut_stack" value="1">
                        <label class="custom-control-label small" for="cut_stack" title="Order cards so each cut pile is sequential">Cut &amp; stack order</label>
                    </div>
                </div>
                <div class="form-group col-md-3" id="back-side-group" style="display:none;">
                    <label class="small mb-1">Back Side <span class="badge badge-info" style="font-size:.6rem;">template has one</span></label>
                    <select name="back_mode" id="back_mode" class="form-control form-control-sm">
                        <option value="none">Front only</option>
                        <option value="duplex">Duplex — flip on long edge (interleaved sheets)</option>
                        <option value="side_by_side">Side by side — fold / glue</option>
                    </select>
                    <small class="text-muted" style="font-size:.72rem;">Duplex emits front/back sheet pairs with mirrored backs and centers the grid automatically.</small>
                </div>
            </div>
            <small class="text-muted d-block" id="layout-hint"><i class="fas fa-info-circle mr-1"></i>Cards are tiled edge-accurate on the sheet at the physical size above; content auto-scales to fit each card.</small>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    var panel = document.getElementById('print-layout-panel');
    var form = panel.closest('form');
    var modeSel = form.querySelector('select[name=generation_mode]');
    var tplSel = form.querySelector('select[name=template_id]');
    var cardSize = document.getElementById('card_size');

    function togglePanel() {
        panel.style.display = (!modeSel || modeSel.value === 'id_card_grid') ? '' : 'none';
    }
    if (modeSel) modeSel.addEventListener('change', togglePanel);
    togglePanel();

    function toggleCustom() {
        var show = cardSize.value === 'custom' ? '' : 'none';
        document.getElementById('custom-size-w').style.display = show;
        document.getElementById('custom-size-h').style.display = show;
    }
    cardSize.addEventListener('change', toggleCustom);
    toggleCustom();

    function onTemplate() {
        if (!tplSel) return;
        var opt = tplSel.options[tplSel.selectedIndex];
        var w = opt ? parseFloat(opt.getAttribute('data-w')) : null;
        var h = opt ? parseFloat(opt.getAttribute('data-h')) : null;
        var label = document.getElementById('card-size-template-opt');
        label.textContent = (w && h)
            ? 'Use template size — ' + w + ' × ' + h + ' mm'
            : 'Use template size (not set — defaults to CR80 Portrait)';

        var hasBack = opt && opt.getAttribute('data-has-back') === '1';
        document.getElementById('back-side-group').style.display = hasBack ? '' : 'none';
        if (!hasBack) document.getElementById('back_mode').value = 'none';
    }
    if (tplSel) tplSel.addEventListener('change', onTemplate);
    onTemplate();
});
</script>
