{{--
    Physical card size fields for print imposition.
    Expects optional $certificateTemplate (edit mode) with card_width_mm / card_height_mm.
--}}
@php
    $curW = old('card_width_mm', isset($certificateTemplate) ? $certificateTemplate->card_width_mm : null);
    $curH = old('card_height_mm', isset($certificateTemplate) ? $certificateTemplate->card_height_mm : null);
    $presets = \App\Services\CardImpositionService::CARD_PRESETS;
    $presetLabels = [
        'cr80_portrait'  => 'ID Card — CR80 Portrait (54 × 85.6 mm)',
        'cr80_landscape' => 'ID Card — CR80 Landscape (85.6 × 54 mm)',
        'a7_portrait'    => 'Large Badge — A7 (74 × 105 mm)',
        'a6_portrait'    => 'A6 Portrait (105 × 148 mm)',
        'a6_landscape'   => 'A6 Landscape (148 × 105 mm)',
        'a5_portrait'    => 'A5 Portrait (148 × 210 mm)',
    ];
    // Figure out which preset (if any) matches the stored size
    $activePreset = '';
    if ($curW && $curH) {
        $activePreset = 'custom';
        foreach ($presets as $key => [$w, $h]) {
            if (abs($w - $curW) < 0.05 && abs($h - $curH) < 0.05) { $activePreset = $key; break; }
        }
    }
@endphp
<div class="row align-items-end">
    <div class="form-group col-md-5">
        <label>Physical Card Size <span class="text-muted small">(used by the ID-card print grid)</span></label>
        <select id="card_size_preset" class="form-control">
            <option value="">None — flow document (certificate / letter)</option>
            @foreach($presetLabels as $key => $label)
                <option value="{{ $key }}" {{ $activePreset === $key ? 'selected' : '' }}>{{ $label }}</option>
            @endforeach
            <option value="custom" {{ $activePreset === 'custom' ? 'selected' : '' }}>Custom size…</option>
        </select>
        <small class="text-muted">Sets the real printed size so multiple cards are tiled accurately on an A4/A3 sheet with cut marks.</small>
    </div>
    <div class="form-group col-md-2">
        <label class="small mb-1">Width (mm)</label>
        <input type="number" step="0.1" min="20" max="500" name="card_width_mm" id="card_width_mm" class="form-control" value="{{ $curW }}">
    </div>
    <div class="form-group col-md-2">
        <label class="small mb-1">Height (mm)</label>
        <input type="number" step="0.1" min="20" max="500" name="card_height_mm" id="card_height_mm" class="form-control" value="{{ $curH }}">
    </div>
</div>
<script>
document.addEventListener('DOMContentLoaded', function () {
    var presets = @json($presets);
    var sel = document.getElementById('card_size_preset');
    var wIn = document.getElementById('card_width_mm');
    var hIn = document.getElementById('card_height_mm');

    function sync() {
        var v = sel.value;
        if (v === '') {
            wIn.value = ''; hIn.value = '';
            wIn.readOnly = true; hIn.readOnly = true;
        } else if (v === 'custom') {
            wIn.readOnly = false; hIn.readOnly = false;
        } else if (presets[v]) {
            wIn.value = presets[v][0]; hIn.value = presets[v][1];
            wIn.readOnly = true; hIn.readOnly = true;
        }
    }
    sel.addEventListener('change', sync);
    // Initialize readonly state without wiping stored values
    if (sel.value !== 'custom') { wIn.readOnly = true; hIn.readOnly = true; }
    if (sel.value === '') { wIn.value = ''; hIn.value = ''; }
});
</script>
