{{-- Native "System & Formats" panel. Posts to school.settings.panel.finance.
     Live previews + currency-symbol sync are delegated from the shell JS
     (see enhance()/updatePreview()); the form carries data-session-name. --}}
@php $rc = $school->fee_receipt_config ?? []; $ac = $school->admission_no_config ?? []; $rlc = $school->roll_number_config ?? []; @endphp
<div class="sch-hub-panel-head">
    <h2><i class="{{ $section['icon'] ?? 'fas fa-sliders-h' }} text-primary"></i> {{ $section['label'] }}</h2>
    @if(!empty($section['blurb']))<p>{{ $section['blurb'] }}</p>@endif
</div>

<form action="{{ route('school.settings.panel.finance') }}" method="POST" data-session-name="{{ optional($school->currentSession())->name }}">
    @csrf
    <div class="sch-hub-reused">
        <div class="section-header"><i class="fas fa-cogs"></i> System &amp; Academic</div>
        <div class="row">
            <div class="col-md-6 form-group"><label>School Code / UDISE</label><input type="text" name="school_code" class="form-control" value="{{ old('school_code', $school->school_code) }}"></div>
            <div class="col-md-6 form-group"><label>Affiliated By</label><input type="text" name="affiliated_by" class="form-control" value="{{ old('affiliated_by', $school->affiliated_by) }}"></div>
        </div>

        <div class="form-group">
            <label>Dashboard Design Theme</label>
            <div class="sch-hub-theme-grid">
                @foreach($availableThemes as $key => $label)
                    <label>
                        <input type="radio" name="dashboard_style" value="{{ $key }}" class="sch-hub-preset-radio" {{ old('dashboard_style', $school->dashboard_style) == $key ? 'checked' : '' }}>
                        <span class="sch-hub-theme">
                            <span class="sch-hub-theme-thumb">
                                <img src="{{ asset('assets/images/themes/' . $key . '.png') }}" alt="{{ $label }}" loading="lazy" onerror="this.style.display='none';this.parentNode.classList.add('is-empty');">
                                <i class="fas fa-image"></i>
                            </span>
                            <span class="sch-hub-theme-name">{{ $label }}</span>
                        </span>
                    </label>
                @endforeach
            </div>
        </div>

        <div class="row">
            <div class="col-md-6 form-group">
                <label>Currency <span class="text-danger">*</span></label>
                <select name="currency_code" id="sch_currency" class="form-control" required>
                    @foreach($currencies as $code => $currency)
                        <option value="{{ $code }}" data-symbol="{{ $currency['symbol'] }}" {{ old('currency_code', $school->currency_code) == $code ? 'selected' : '' }}>{{ $currency['name'] }} ({{ $currency['symbol'] }})</option>
                    @endforeach
                </select>
                <input type="hidden" name="currency_symbol" id="sch_currency_symbol" value="{{ old('currency_symbol', $school->currency_symbol) }}">
            </div>
            <div class="col-md-6 form-group">
                <label>Default Fee Receipt Template</label>
                <select name="fee_receipt_template_id" class="form-control">
                    <option value="">-- Select Template --</option>
                    @foreach($feeReceiptTemplates as $t)<option value="{{ $t->id }}" {{ $school->fee_receipt_template_id == $t->id ? 'selected' : '' }}>{{ $t->name }}</option>@endforeach
                </select>
            </div>
        </div>
        <div class="row">
            <div class="col-md-6 form-group">
                <label>Mobile App Receipt Template</label>
                <select name="mobile_fee_receipt_template_id" class="form-control">
                    <option value="">-- Same as default (auto) --</option>
                    @foreach($feeReceiptTemplates as $t)<option value="{{ $t->id }}" {{ $school->mobile_fee_receipt_template_id == $t->id ? 'selected' : '' }}>{{ $t->name }}</option>@endforeach
                </select>
            </div>
        </div>

        <div class="section-header"><i class="fas fa-boxes"></i> Inventory Tax</div>
        <div class="row">
            <div class="col-md-6 form-group"><label>Tax Label (GST, VAT…)</label><input type="text" name="inventory_tax_name" class="form-control" value="{{ old('inventory_tax_name', $school->inventory_tax_name ?? 'GST') }}"></div>
            <div class="col-md-6 form-group"><label>Tax ID Label (GSTIN, VAT No.…)</label><input type="text" name="inventory_tax_id_name" class="form-control" value="{{ old('inventory_tax_id_name', $school->inventory_tax_id_name ?? 'GSTIN') }}"></div>
        </div>

        {{-- ── Fee receipt numbering ── --}}
        <div class="section-header"><i class="fas fa-file-invoice-dollar"></i> Fee Receipt Numbering</div>
        <div class="sch-hub-preview-wrap"><strong>Live Preview:</strong> <span id="receipt-preview" class="sch-hub-preview ml-2">---</span></div>
        <div class="row">
            <div class="col-md-6 form-group"><label>Prefix</label><input type="text" id="receipt_prefix" name="receipt_prefix" class="form-control" value="{{ old('receipt_prefix', $rc['prefix'] ?? '') }}" placeholder="e.g. YIS/FEE/"></div>
            <div class="col-md-3 form-group"><label>Separator</label>
                <select id="receipt_separator" name="receipt_separator" class="form-control">
                    <option value="/" {{ ($rc['separator'] ?? '/') === '/' ? 'selected' : '' }}>/ (Slash)</option>
                    <option value="-" {{ ($rc['separator'] ?? '/') === '-' ? 'selected' : '' }}>- (Dash)</option>
                </select>
            </div>
            <div class="col-md-3 form-group"><label>Padding</label>
                <select id="receipt_padding" name="receipt_padding" class="form-control">
                    @for($p = 2; $p <= 8; $p++)<option value="{{ $p }}" {{ ($rc['padding'] ?? 4) == $p ? 'selected' : '' }}>{{ $p }} digits</option>@endfor
                </select>
            </div>
        </div>
        <div class="row">
            <div class="col-md-3 form-group"><div class="custom-control custom-switch"><input type="checkbox" class="custom-control-input" id="receipt_include_session" name="receipt_include_session" value="1" {{ ($rc['include_session'] ?? false) ? 'checked' : '' }}><label class="custom-control-label" for="receipt_include_session">Include Session</label></div></div>
            <div class="col-md-3 form-group"><label>Session Format</label>
                <select id="receipt_session_format" name="receipt_session_format" class="form-control">
                    <option value="short" {{ ($rc['session_format'] ?? 'short') === 'short' ? 'selected' : '' }}>Short (26-27)</option>
                    <option value="full" {{ ($rc['session_format'] ?? 'short') === 'full' ? 'selected' : '' }}>Full (2026-2027)</option>
                </select>
            </div>
            <div class="col-md-3 form-group"><div class="custom-control custom-switch"><input type="checkbox" class="custom-control-input" id="receipt_include_date" name="receipt_include_date" value="1" {{ ($rc['include_date'] ?? false) ? 'checked' : '' }}><label class="custom-control-label" for="receipt_include_date">Include Date</label></div></div>
            <div class="col-md-3 form-group"><label>Date Format</label>
                <select id="receipt_date_format" name="receipt_date_format" class="form-control">
                    <option value="MY" {{ ($rc['date_format'] ?? 'MY') === 'MY' ? 'selected' : '' }}>APR26</option>
                    <option value="Y" {{ ($rc['date_format'] ?? 'MY') === 'Y' ? 'selected' : '' }}>2026</option>
                    <option value="mY" {{ ($rc['date_format'] ?? 'MY') === 'mY' ? 'selected' : '' }}>04-26</option>
                </select>
            </div>
        </div>
        <div class="row"><div class="col-md-4 form-group"><label>Next Receipt Number <span class="text-danger">*</span></label><input type="number" id="receipt_next_number" name="receipt_next_number" class="form-control" value="{{ old('receipt_next_number', $rc['next_number'] ?? 1) }}" min="1"><small class="text-muted">Auto-increments; resets when the session changes.</small></div></div>

        {{-- ── Admission numbering ── --}}
        <div class="section-header"><i class="fas fa-id-card"></i> Admission Numbering</div>
        @include('school.settings._admission-prefix-notice')
        <div class="sch-hub-preview-wrap"><strong>Live Preview:</strong> <span id="admission-preview" class="sch-hub-preview ml-2">---</span></div>
        <div class="row">
            <div class="col-md-6 form-group">
                <label>Prefix</label>
                <input type="text" id="admission_prefix" name="admission_prefix" class="form-control" value="{{ old('admission_prefix', $ac['prefix'] ?? '') }}" placeholder="e.g. {{ $school->school_code ?? 'ADM' }}">
                <small class="text-muted">Unique to your school — the admission number also generates the student's login.</small>
            </div>
            <div class="col-md-3 form-group"><label>Separator</label>
                <select id="admission_separator" name="admission_separator" class="form-control">
                    <option value="/" {{ ($ac['separator'] ?? '/') === '/' ? 'selected' : '' }}>/ (Slash)</option>
                    <option value="-" {{ ($ac['separator'] ?? '/') === '-' ? 'selected' : '' }}>- (Dash)</option>
                </select>
            </div>
            <div class="col-md-3 form-group"><label>Padding</label>
                <select id="admission_padding" name="admission_padding" class="form-control">
                    @for($p = 2; $p <= 8; $p++)<option value="{{ $p }}" {{ ($ac['padding'] ?? 4) == $p ? 'selected' : '' }}>{{ $p }} digits</option>@endfor
                </select>
            </div>
        </div>
        <div class="row">
            <div class="col-md-3 form-group"><div class="custom-control custom-switch"><input type="checkbox" class="custom-control-input" id="admission_include_session" name="admission_include_session" value="1" {{ ($ac['include_session'] ?? false) ? 'checked' : '' }}><label class="custom-control-label" for="admission_include_session">Include Session</label></div></div>
            <div class="col-md-3 form-group"><label>Session Format</label>
                <select id="admission_session_format" name="admission_session_format" class="form-control">
                    <option value="short" {{ ($ac['session_format'] ?? 'short') === 'short' ? 'selected' : '' }}>Short (26-27)</option>
                    <option value="full" {{ ($ac['session_format'] ?? 'short') === 'full' ? 'selected' : '' }}>Full (2026-2027)</option>
                </select>
            </div>
            <div class="col-md-3 form-group"><div class="custom-control custom-switch"><input type="checkbox" class="custom-control-input" id="admission_include_date" name="admission_include_date" value="1" {{ ($ac['include_date'] ?? false) ? 'checked' : '' }}><label class="custom-control-label" for="admission_include_date">Include Year</label></div></div>
            <div class="col-md-3 form-group"><label>Date Format</label>
                <select id="admission_date_format" name="admission_date_format" class="form-control">
                    <option value="Y" {{ ($ac['date_format'] ?? 'Y') === 'Y' ? 'selected' : '' }}>2026</option>
                    <option value="MY" {{ ($ac['date_format'] ?? 'Y') === 'MY' ? 'selected' : '' }}>APR26</option>
                    <option value="mY" {{ ($ac['date_format'] ?? 'Y') === 'mY' ? 'selected' : '' }}>04-26</option>
                </select>
            </div>
        </div>
        <div class="row"><div class="col-md-4 form-group"><label>Next Admission Number <span class="text-danger">*</span></label><input type="number" id="admission_next_number" name="admission_next_number" class="form-control" value="{{ old('admission_next_number', $ac['next_number'] ?? 1) }}" min="1"></div></div>

        {{-- ── Roll numbering ── --}}
        <div class="section-header"><i class="fas fa-list-ol"></i> Roll Number Formatting</div>
        <div class="sch-hub-preview-wrap"><strong>Live Preview:</strong> <span id="roll-preview" class="sch-hub-preview ml-2">---</span></div>
        <div class="row">
            <div class="col-md-4 form-group"><label>Prefix</label><input type="text" id="roll_prefix" name="roll_prefix" class="form-control" value="{{ old('roll_prefix', $rlc['prefix'] ?? '') }}" placeholder="e.g. ROLL-"></div>
            <div class="col-md-4 form-group"><label>Separator</label>
                <select id="roll_separator" name="roll_separator" class="form-control">
                    <option value="-" {{ ($rlc['separator'] ?? '-') === '-' ? 'selected' : '' }}>- (Dash)</option>
                    <option value="/" {{ ($rlc['separator'] ?? '-') === '/' ? 'selected' : '' }}>/ (Slash)</option>
                </select>
            </div>
            <div class="col-md-4 form-group"><label>Padding</label>
                <select id="roll_padding" name="roll_padding" class="form-control">
                    @for($p = 1; $p <= 6; $p++)<option value="{{ $p }}" {{ ($rlc['padding'] ?? 3) == $p ? 'selected' : '' }}>{{ $p }} digits</option>@endfor
                </select>
            </div>
        </div>
        <div class="row">
            <div class="col-md-4 form-group"><div class="custom-control custom-switch"><input type="checkbox" class="custom-control-input" id="roll_include_session" name="roll_include_session" value="1" {{ ($rlc['include_session'] ?? false) ? 'checked' : '' }}><label class="custom-control-label" for="roll_include_session">Include Session</label></div></div>
            <div class="col-md-4 form-group"><label>Session Format</label>
                <select id="roll_session_format" name="roll_session_format" class="form-control">
                    <option value="short" {{ ($rlc['session_format'] ?? 'short') === 'short' ? 'selected' : '' }}>Short (26-27)</option>
                    <option value="full" {{ ($rlc['session_format'] ?? 'short') === 'full' ? 'selected' : '' }}>Full (2026-2027)</option>
                </select>
            </div>
        </div>
        <small class="text-muted"><i class="fas fa-info-circle mr-1"></i> Roll numbers increment class-wise.</small>
    </div>

    <div class="sch-hub-savebar">
        <button type="submit" class="btn btn-primary"><i class="fas fa-save mr-2"></i> Save System &amp; Formats</button>
    </div>
</form>
