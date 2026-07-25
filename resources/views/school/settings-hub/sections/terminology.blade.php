{{-- Native "Academic Wording" panel. Posts to school.settings.panel.terminology. --}}
@php
    use App\Services\TerminologyService;

    $currentPreset = $terms['preset'] ?? TerminologyService::DEFAULT_PRESET;
    // A school that typed its own words is on 'custom'; the radio reflects that.
    $hasCustomWords = (bool) array_intersect(array_keys($terms), TerminologyService::KEYS);
@endphp

<div class="sch-hub-panel-head">
    <h2><i class="{{ $section['icon'] ?? 'fas fa-language' }} text-primary"></i> {{ $section['label'] }}</h2>
    @if(!empty($section['blurb']))<p>{{ $section['blurb'] }}</p>@endif
</div>

@unless($isTerminologyEnabled)
<div class="alert alert-warning">
    <i class="fas fa-exclamation-triangle mr-1"></i>
    <strong>Not active yet.</strong> Custom wording is switched off platform-wide, so your choice here is saved
    but everyone still sees <em>Class / Section / Subject</em>. Ask your administrator to enable it.
</div>
@endunless

<form action="{{ route('school.settings.panel.terminology') }}" method="POST" id="term-form">
    @csrf
    <div class="sch-hub-reused">

        <div class="section-header"><i class="fas fa-list-ul"></i> Choose a vocabulary</div>
        <small class="form-text text-muted mb-3 d-block">
            This only changes the <strong>words</strong> — not your data or how anything works. Your existing
            classes, sections and subjects stay exactly as they are.
        </small>

        <div class="row">
            @foreach($presets as $key => $preset)
            <div class="col-md-6 mb-3">
                <label class="term-preset-card {{ $currentPreset === $key && !$hasCustomWords ? 'is-active' : '' }}" for="preset_{{ $key }}">
                    <input type="radio" name="preset" id="preset_{{ $key }}" value="{{ $key }}"
                           class="term-preset-radio" {{ $currentPreset === $key ? 'checked' : '' }}
                           data-class="{{ $preset['class'] }}"
                           data-section="{{ $preset['section'] }}"
                           data-subject="{{ $preset['subject'] }}">
                    <span class="term-preset-name">{{ $preset['label'] }}</span>
                    <span class="term-preset-words">
                        {{ $preset['class'] }} &middot; {{ $preset['section'] }} &middot; {{ $preset['subject'] }}
                    </span>
                </label>
            </div>
            @endforeach
        </div>

        <div class="section-header"><i class="fas fa-pen"></i> Or use your own words <span class="text-muted" style="font-weight:400;">(optional)</span></div>
        <small class="form-text text-muted mb-3 d-block">
            Leave blank to use the vocabulary above. Plurals are worked out automatically
            &mdash; &ldquo;Year&rdquo; becomes &ldquo;Years&rdquo;.
        </small>

        <div class="row">
            @foreach(TerminologyService::KEYS as $key)
            <div class="col-md-4 form-group">
                <label for="term_{{ $key }}">Instead of &ldquo;{{ ucfirst($key) }}&rdquo;</label>
                <input type="text" class="form-control term-custom" id="term_{{ $key }}" name="{{ $key }}"
                       data-key="{{ $key }}" maxlength="30"
                       value="{{ old($key, $terms[$key] ?? '') }}"
                       placeholder="{{ $presets[$currentPreset][$key] ?? ucfirst($key) }}">
            </div>
            @endforeach
        </div>

        <div class="section-header"><i class="fas fa-eye"></i> Preview</div>
        <div class="term-preview" id="term-preview">
            <div class="term-preview-row"><span class="term-preview-where">Menu</span> <b data-slot="class-plural">Classes</b> &middot; <b data-slot="section-plural">Sections</b> &middot; <b data-slot="subject-plural">Subjects</b></div>
            <div class="term-preview-row"><span class="term-preview-where">Button</span> Add New <b data-slot="class">Class</b></div>
            <div class="term-preview-row"><span class="term-preview-where">Form</span> Select <b data-slot="class">Class</b> &amp; <b data-slot="section">Section</b></div>
            <div class="term-preview-row"><span class="term-preview-where">Message</span> <b data-slot="section">Section</b> created successfully.</div>
        </div>
    </div>

    {{--
      Reset travels as a hidden field, NOT as the submit button's own value.
      The hub shell serialises with `new FormData(form)` and passes no submitter
      (settings-hub/_shell.blade.php), so a <button name="reset" value="1"> would
      be dropped and "Reset" would silently perform an ordinary save instead.
    --}}
    <input type="hidden" name="reset" id="term-reset" value="0">

    <div class="sch-hub-savebar">
        <button type="submit" class="btn btn-primary"><i class="fas fa-save mr-2"></i> Save Wording</button>
        <button type="submit" class="btn btn-link text-muted" id="term-reset-btn">Reset to default</button>
    </div>
</form>

<style>
    .term-preset-card {
        display: block; border: 1px solid #e2e8f0; border-radius: 8px; padding: 12px 14px;
        cursor: pointer; margin: 0; transition: border-color .15s, box-shadow .15s;
    }
    .term-preset-card:hover { border-color: #cbd5e1; }
    .term-preset-card.is-active { border-color: var(--tpl-primary); box-shadow: 0 0 0 1px var(--tpl-primary) inset; }
    .term-preset-radio { margin-right: 8px; }
    .term-preset-name { font-weight: 600; color: #0f172a; }
    .term-preset-words { display: block; margin-left: 22px; color: #64748b; font-size: .85rem; }
    .term-preview {
        background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 8px; padding: 14px 16px;
    }
    .term-preview-row { padding: 4px 0; color: #334155; }
    .term-preview-row b { color: var(--tpl-primary); }
    .term-preview-where {
        display: inline-block; min-width: 74px; font-size: .72rem; text-transform: uppercase;
        letter-spacing: .04em; color: #94a3b8;
    }
</style>

<script>
(function () {
    var form = document.getElementById('term-form');
    if (!form) return;

    // Mirrors TerminologyService::cleanTerm() — strip the quote family, collapse
    // whitespace, cap at 30. The server is still the authority; this only keeps
    // the PREVIEW honest, so what you see is what will be stored.
    function clean(v) {
        return (v || '').replace(/[<>"'`\\]/g, '').replace(/\s+/g, ' ').trim().slice(0, 30);
    }

    // Mirrors Str::plural() for the shapes these words actually take. The server
    // derives the real plural; this is a preview approximation.
    function pluralize(w) {
        if (!w) return '';
        if (/(s|x|z|ch|sh)$/i.test(w)) return w + 'es';
        if (/[^aeiou]y$/i.test(w)) return w.slice(0, -1) + 'ies';
        return w + 's';
    }

    function selectedPreset() {
        return form.querySelector('.term-preset-radio:checked');
    }

    function wordFor(key) {
        var custom = clean(form.querySelector('.term-custom[data-key="' + key + '"]').value);
        if (custom) return custom;
        var p = selectedPreset();
        return p ? p.dataset[key] : key.charAt(0).toUpperCase() + key.slice(1);
    }

    function render() {
        ['class', 'section', 'subject'].forEach(function (key) {
            var word = wordFor(key);
            form.querySelectorAll('[data-slot="' + key + '"]').forEach(function (el) { el.textContent = word; });
            form.querySelectorAll('[data-slot="' + key + '-plural"]').forEach(function (el) { el.textContent = pluralize(word); });
            // Placeholder tracks the chosen preset so "blank = this" stays obvious.
            var p = selectedPreset();
            if (p) form.querySelector('.term-custom[data-key="' + key + '"]').placeholder = p.dataset[key];
        });

        form.querySelectorAll('.term-preset-card').forEach(function (card) {
            card.classList.toggle('is-active', card.querySelector('.term-preset-radio').checked);
        });
    }

    form.addEventListener('change', render);
    form.addEventListener('input', render);

    // Set the hidden flag, then let the shell's own submit listener take over.
    var resetBtn = document.getElementById('term-reset-btn');
    if (resetBtn) {
        resetBtn.addEventListener('click', function (e) {
            if (!confirm('Reset to the default Class / Section / Subject wording?')) {
                e.preventDefault();
                return;
            }
            document.getElementById('term-reset').value = '1';
        });
    }

    render();
})();
</script>
