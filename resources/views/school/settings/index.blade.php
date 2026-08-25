@extends('adminlte::page')
@section('title', 'School Settings')

@section('plugins.Select2', true)
@section('plugins.BootstrapSwitch', true)

@section('css')
<style>
    /* Add some custom styles for the vertical tabs to look premium */
    .nav-pills-custom .nav-link {
        color: #495057;
        background: #fff;
        border: 1px solid #dee2e6;
        border-radius: 0.25rem;
        margin-bottom: 0.5rem;
        padding: 1rem;
        font-weight: 500;
        transition: all 0.2s ease;
    }
    .nav-pills-custom .nav-link:hover {
        background: #f8f9fa;
        transform: translateX(3px);
    }
    .nav-pills-custom .nav-link.active {
        color: #fff;
        background: #007bff;
        border-color: #007bff;
        box-shadow: 0 0.25rem 0.5rem rgba(0,123,255,.25);
        transform: translateX(5px);
    }
    .nav-pills-custom .nav-link i {
        width: 24px;
        text-align: center;
        margin-right: 10px;
    }
    .tab-content-custom {
        padding: 0;
        max-height: calc(100vh - 160px);
        overflow-y: auto;
    }
    .tab-content {
        padding-bottom: 120px; /* Increased space for the sticky save bar */
    }
    /* Sticky save button area */
    .sticky-save-bar {
        position: sticky;
        bottom: 0;
        background: rgba(255, 255, 255, 0.95);
        padding: 15px 20px;
        border-top: 1px solid #eee;
        z-index: 1000;
        box-shadow: 0 -2px 10px rgba(0,0,0,0.05);
        border-radius: 0 0 0.25rem 0.25rem;
    }
    /* Theme Selector Cards */
    .theme-selector-grid {
        display: grid;
        grid-template-columns: repeat(auto-fill, minmax(200px, 1fr));
        gap: 15px;
    }
    .theme-card-radio {
        cursor: pointer;
        margin: 0;
        display: block;
    }
    .theme-card-radio input[type="radio"] {
        display: none;
    }
    .theme-card {
        border: 2px solid #e9ecef;
        border-radius: 8px;
        overflow: hidden;
        transition: all 0.2s;
        background: #fff;
    }
    .theme-card-radio input[type="radio"]:checked + .theme-card {
        border-color: #007bff;
        box-shadow: 0 0 0 3px rgba(0,123,255,0.2);
    }
    .theme-preview {
        height: 100px;
        background: #f4f6f9;
        position: relative;
        border-bottom: 1px solid #e9ecef;
    }
    .theme-thumbnail {
        width: 100%;
        height: 100%;
        object-fit: cover;
        position: absolute;
        top: 0;
        left: 0;
        z-index: 2;
    }
    .theme-wireframe {
        width: 100%;
        height: 100%;
        padding: 10px;
        display: flex;
        flex-wrap: wrap;
        gap: 4px;
        position: relative;
        z-index: 1;
    }
    .theme-wireframe::before {
        content: '';
        position: absolute;
        left: 0; top: 0; bottom: 0;
        width: 30px;
        background: #343a40;
    }
    .theme-wireframe::after {
        content: '';
        position: absolute;
        left: 30px; top: 0; right: 0;
        height: 15px;
        background: #fff;
        box-shadow: 0 1px 2px rgba(0,0,0,0.1);
    }
    .tp-box {
        background: #e9ecef;
        height: 20px;
        border-radius: 3px;
        margin-left: 25px; /* clear sidebar */
        margin-top: 15px; /* clear navbar */
        flex: 1 1 40%;
    }
    .theme-name {
        padding: 12px;
        font-size: 13px;
        font-weight: 600;
        text-align: center;
        color: #495057;
    }
    .bg-modern_colorful .theme-wireframe::before { background: #6f42c1; }
    .bg-analytics .theme-preview { background: #1f2d3d; }
    .bg-analytics .theme-wireframe::before { background: #111; }
    .bg-analytics .tp-box { background: #343a40; }
    .bg-macos .theme-wireframe::after { background: #f8f9fa; border-radius: 5px 5px 0 0; }
    .bg-macos .theme-wireframe::before { width: 0; }
    .bg-macos .tp-box { margin-left: 0; }
    
    /* Styled Section Headers */
    .section-header {
        background: #f4f6f9;
        padding: 12px 18px;
        border-radius: 6px;
        border-left: 5px solid #007bff;
        color: #007bff;
        font-weight: 700;
        text-transform: uppercase;
        font-size: 1.05rem;
        margin-bottom: 1.5rem;
        display: flex;
        align-items: center;
        box-shadow: 0 1px 3px rgba(0,0,0,0.05);
    }
    .section-header i {
        margin-right: 12px;
        font-size: 1.25rem;
        opacity: 0.8;
    }
    .section-header.header-warning {
        border-left-color: #ffc107;
        color: #d39e00;
        background: #fff8e5;
    }
    .section-header.header-info {
        border-left-color: #17a2b8;
        color: #117a8b;
        background: #eaf8fa;
    }
</style>
<link rel="stylesheet" href="{{ asset('local-cdn-cache/cdnjs-cloudflare-com-bootstrap-switch.min.css') }}">
@stop

@section('content_header')
<h1>School Settings</h1>
@stop

@section('content')

@if(session('success'))
<x-adminlte-alert theme="success" title="Success" dismissable>
    {{ session('success') }}
</x-adminlte-alert>
@endif

@if($errors->any())
<div class="alert alert-danger alert-dismissible fade show">
    <button type="button" class="close" data-dismiss="alert">&times;</button>
    <h5><i class="icon fas fa-exclamation-triangle"></i> Please fix the following errors:</h5>
    <ul class="mb-0">
        @foreach($errors->all() as $error)
        <li>{{ $error }}</li>
        @endforeach
    </ul>
</div>
@endif

<form action="{{ route('school.settings.update') }}" method="POST" enctype="multipart/form-data">
    @csrf
    
    <div class="row">
        {{-- Navigation Tabs --}}
        <div class="col-md-3">
            <div class="nav flex-column nav-pills nav-pills-custom" id="settings-tab" role="tablist" aria-orientation="vertical">
                <a class="nav-link active" id="tab-profile" data-toggle="pill" href="#content-profile" role="tab" aria-controls="content-profile" aria-selected="true">
                    <i class="fas fa-university"></i> School Profile
                </a>
                <a class="nav-link" id="tab-finance" data-toggle="pill" href="#content-finance" role="tab" aria-controls="content-finance" aria-selected="false">
                    <i class="fas fa-sliders-h"></i> System & Formats
                </a>
                <a class="nav-link" id="tab-attendance" data-toggle="pill" href="#content-attendance" role="tab" aria-controls="content-attendance" aria-selected="false">
                    <i class="fas fa-clock"></i> Attendance
                </a>
                <a class="nav-link" id="tab-security" data-toggle="pill" href="#content-security" role="tab" aria-controls="content-security" aria-selected="false">
                    <i class="fas fa-shield-alt"></i> Security
                </a>
                <a class="nav-link" id="tab-integrations" data-toggle="pill" href="#content-integrations" role="tab" aria-controls="content-integrations" aria-selected="false">
                    <i class="fas fa-plug"></i> Integrations
                </a>

                <hr class="my-2">
                <small class="text-muted px-3 mb-2 d-block text-uppercase font-weight-bold" style="font-size: 0.7rem;">External Channels</small>

                <a class="nav-link" href="{{ route('school.settings.social-media') }}">
                    <i class="fab fa-facebook"></i> Social Media
                    <i class="fas fa-external-link-alt float-right mt-1" style="font-size: 0.7rem; opacity: 0.5;"></i>
                </a>
                <a class="nav-link" href="{{ route('school.settings.telegram') }}">
                    <i class="fab fa-telegram-plane"></i> Telegram Bot
                    <i class="fas fa-external-link-alt float-right mt-1" style="font-size: 0.7rem; opacity: 0.5;"></i>
                </a>
                <a class="nav-link" href="{{ route('school.settings.notifications') }}">
                    <i class="fas fa-bell"></i> Notifications
                    <i class="fas fa-external-link-alt float-right mt-1" style="font-size: 0.7rem; opacity: 0.5;"></i>
                </a>
            </div>
            
            {{-- Quick Guide Panel --}}
            <div class="card card-outline card-info shadow-sm mt-4">
                <div class="card-header bg-white border-bottom-0 pb-0">
                    <h3 class="card-title text-info font-weight-bold"><i class="fas fa-book-open mr-2"></i> Quick Guide</h3>
                </div>
                <div class="card-body" id="dynamic-guide">
                    <!-- This content will change based on active tab via JS -->
                    <div class="guide-content active" id="guide-profile">
                        <p class="text-sm text-muted mb-1"><strong>Acronyms:</strong> Short names (e.g. "YIS") are used heavily in automated SMS templates to save character limits and reduce carrier costs.</p>
                        <p class="text-sm text-muted mb-0"><strong>Images:</strong> Always use transparent PNGs. The system automatically forces the Favicon to 16x16. The Principal Signature is stamped directly onto Report Cards.</p>
                    </div>
                    <div class="guide-content d-none" id="guide-finance">
                        <p class="text-sm text-muted mb-1"><strong>Currency Locks:</strong> Changing the currency code here will instantly update the symbol across all historical and future financial receipts. Do this before your first transaction.</p>
                        <p class="text-sm text-muted mb-1"><strong>Receipt Engine:</strong> You can hot-swap the physical printing layout of fee receipts. Existing financial data remains completely unharmed.</p>
                        <hr>
                        <p class="text-sm text-muted mb-1"><strong>Custom Receipt Format:</strong> Define how your fee receipt numbers look. Combine a prefix, academic session, date, and a sequential counter with your choice of separator.</p>
                        <p class="text-sm text-muted mb-1"><strong>Auto-Reset:</strong> The counter automatically resets to 1 when the active academic session changes.</p>
                        <p class="text-sm text-muted mb-0"><strong>Legacy Mode:</strong> If no custom format is configured, the system uses <code>RCPT-XXXXXXXX</code> (random unique IDs).</p>
                    </div>
                    <div class="guide-content d-none" id="guide-attendance">
                        <p class="text-sm text-muted mb-1"><strong>Smart Attendance:</strong> If enabled, staff members attempting to punch-in via their smartphone are mathematically verified against the <strong>Global Radius</strong> provided. They must physically be inside the campus GPS geofence to successfully log attendance.</p>
                        <p class="text-sm text-muted mb-1"><strong>Punch Windows:</strong> Staff cannot clock-in before the 'Start' time or after the 'End' time, strictly enforcing shift discipline.</p>
                        <hr>
                        <p class="text-sm text-muted mb-0"><strong>Hardware Biometrics:</strong> Hardware scanners send thousands of raw "punches". The system uses the <strong>School Start Time</strong> and <strong>Grace Period</strong> to automatically decide if the first punch of the morning should be labeled <span class="badge badge-danger px-1">Late</span>.</p>
                    </div>
                    <div class="guide-content d-none" id="guide-security">
                        <p class="text-sm text-muted mb-1"><strong>Maintenance Mode:</strong> A 'Panic Button'. Instantly drops all active sessions for Parents and Students and locks them out. Use this when running massive grading algorithms or financial rollouts.</p>
                        @if($isOtpFeatureEnabled)
                        <p class="text-sm text-muted mb-0"><strong>OTP Enforcement:</strong> Forces a 6-digit cryptographic code via SMS/Email on absolutely every system login attempt.</p>
                        @endif
                        <hr>
                        <p class="text-sm"><strong>Account:</strong> Change admin login password in <a href="{{ route('school.my-settings.edit') }}">My Settings</a>.</p>
                    </div>
                    <div class="guide-content d-none" id="guide-integrations">
                        <p class="text-sm text-muted mb-0"><strong>API Key:</strong> Never share this key. It is the cryptographic handshake that allows your physical Windows terminal to sync securely directly into this cloud database.</p>
                    </div>
                </div>
            </div>
        </div>
        
        {{-- Tab Content --}}
        <div class="col-md-9">
            <div class="card shadow-sm">
                <div class="card-body tab-content-custom">
                    <div class="tab-content" id="settings-tabContent">
                        
                        {{-- TAB: PROFILE --}}
                        <div class="tab-pane fade show active p-4" id="content-profile" role="tabpanel" aria-labelledby="tab-profile">
                            <h5 class="section-header"><i class="fas fa-info-circle"></i> General Information</h5>
                            <div class="row">
                                <div class="col-md-6 form-group">
                                    <label for="name">School Name <span class="text-danger">*</span></label>
                                    <input type="text" name="name" id="name" class="form-control @error('name') is-invalid @enderror" value="{{ old('name', $school->name) }}" required>
                                    @error('name')<span class="invalid-feedback">{{ $message }}</span>@enderror
                                </div>
                                <div class="col-md-6 form-group">
                                    <label for="short_name">Short Name / Acronym</label>
                                    <input type="text" name="short_name" id="short_name" class="form-control @error('short_name') is-invalid @enderror" value="{{ old('short_name', $school->short_name) }}" placeholder="e.g., CCHS">
                                    @error('short_name')<span class="invalid-feedback">{{ $message }}</span>@enderror
                                </div>
                            </div>
                            <div class="row">
                                <div class="col-md-6 form-group">
                                    <label for="email">School Email <span class="text-danger">*</span></label>
                                    <input type="email" name="email" id="email" class="form-control @error('email') is-invalid @enderror" value="{{ old('email', $school->email) }}" required>
                                    @error('email')<span class="invalid-feedback">{{ $message }}</span>@enderror
                                </div>
                                <div class="col-md-6 form-group">
                                    <label for="phone">Phone Number</label>
                                    <input type="text" name="phone" id="phone" class="form-control @error('phone') is-invalid @enderror" value="{{ old('phone', $school->phone) }}">
                                    @error('phone')<span class="invalid-feedback">{{ $message }}</span>@enderror
                                </div>
                            </div>
                            <div class="row">
                                <div class="col-md-6 form-group">
                                    <label for="principal_name">Principal Name</label>
                                    <input type="text" name="principal_name" id="principal_name" class="form-control @error('principal_name') is-invalid @enderror" value="{{ old('principal_name', $school->principal_name) }}">
                                    @error('principal_name')<span class="invalid-feedback">{{ $message }}</span>@enderror
                                </div>
                                <div class="col-md-6 form-group">
                                    <label for="country_code">Country</label>
                                    <select name="country_code" id="country_code" class="form-control select2 @error('country_code') is-invalid @enderror" style="width: 100%;">
                                        <option value="">-- Select Country --</option>
                                        @foreach(config('countries') as $code => $country)
                                        <option value="{{ $code }}" {{ old('country_code', $school->country_code) == $code ? 'selected' : '' }}>{{ $country['name'] }} ({{ $country['dial_code'] }})</option>
                                        @endforeach
                                    </select>
                                    @error('country_code')<span class="invalid-feedback">{{ $message }}</span>@enderror
                                </div>
                            </div>
                            <div class="form-group">
                                <label for="address">Address</label>
                                <textarea name="address" id="address" class="form-control @error('address') is-invalid @enderror">{{ old('address', $school->address) }}</textarea>
                                @error('address')<span class="invalid-feedback">{{ $message }}</span>@enderror
                            </div>
                            
                            <h5 class="section-header mt-4"><i class="fas fa-paint-brush"></i> Branding & Appearance</h5>
                            <div class="row">
                                <div class="col-md-4 text-center"><label>School Logo</label>@if($school->logo)<img src="{{ \App\Support\Media::url($school->logo) }}" class="img-thumbnail my-2" style="max-height: 80px; display: block; margin: 0 auto;">@endif<x-adminlte-input-file name="logo" placeholder="Choose a file..." igroup-size="sm" /></div>
                                <div class="col-md-4 text-center"><label>Favicon (.ico, .png)</label>@if($school->favicon)<img src="{{ \App\Support\Media::url($school->favicon) }}" class="img-thumbnail my-2" style="max-height: 80px; display: block; margin: 0 auto;">@endif<x-adminlte-input-file name="favicon" placeholder="Choose a file..." igroup-size="sm" /></div>
                                <div class="col-md-4 text-center"><label>Principal Signature</label>@if($school->signature)<img src="{{ \App\Support\Media::url($school->signature) }}" class="img-thumbnail my-2" style="background-color: #f0f0f0; max-height: 80px; display: block; margin: 0 auto;">@endif<x-adminlte-input-file name="signature" placeholder="Choose a file..." igroup-size="sm" /></div>
                            </div>
                        </div>

                        {{-- TAB: FINANCE --}}
                        <div class="tab-pane fade p-4" id="content-finance" role="tabpanel" aria-labelledby="tab-finance">
                            <h5 class="section-header"><i class="fas fa-cogs"></i> System & Academic Settings</h5>
                            <div class="row">
                                <div class="col-md-6 form-group"><label>School Code / UDISE</label><input type="text" name="school_code" class="form-control" value="{{ old('school_code', $school->school_code) }}"></div>
                                <div class="col-md-6 form-group"><label>Affiliated By</label><input type="text" name="affiliated_by" class="form-control" value="{{ old('affiliated_by', $school->affiliated_by) }}"></div>
                            </div>
                            
                            <div class="form-group mb-4">
                                <label>Dashboard Design Theme</label>
                                <small class="d-block text-muted mb-3">Choose the visual layout of your administration dashboard.</small>
                                <div class="theme-selector-grid">
                                    @foreach($availableThemes as $key => $label)
                                    <label class="theme-card-radio">
                                        <input type="radio" name="dashboard_style" value="{{ $key }}" {{ old('dashboard_style', $school->dashboard_style) == $key ? 'checked' : '' }}>
                                        <div class="theme-card shadow-sm">
                                            <div class="theme-preview bg-{{ $key }}">
                                                <img src="{{ asset('assets/images/themes/' . $key . '.png') }}" alt="{{ $label }}" class="theme-thumbnail" onerror="this.style.display='none'; this.nextElementSibling.style.display='flex';">
                                                <div class="theme-wireframe" style="display: none;">
                                                    <div class="tp-box"></div>
                                                    <div class="tp-box"></div>
                                                    <div class="tp-box" style="flex: 1 1 100%"></div>
                                                </div>
                                            </div>
                                            <div class="theme-name">{{ $label }}</div>
                                        </div>
                                    </label>
                                    @endforeach
                                </div>
                            </div>
                            
                            <div class="row">
                                <div class="col-md-6 form-group"><label>Currency <span class="text-danger">*</span></label><select name="currency_code" id="currency_selector" class="form-control select2" required style="width: 100%;">@foreach(config('currencies') as $code => $currency)<option value="{{ $code }}" data-symbol="{{ $currency['symbol'] }}" {{ old('currency_code', $school->currency_code) == $code ? 'selected' : '' }}>{{ $currency['name'] }} ({{ $currency['symbol'] }})</option>@endforeach</select><input type="hidden" name="currency_symbol" id="currency_symbol_input" value="{{ old('currency_symbol', $school->currency_symbol) }}"></div>
                                <div class="col-md-6 form-group"><label>Default Fee Receipt Template</label><select name="fee_receipt_template_id" class="form-control select2" style="width: 100%;">
                                        <option value="">-- Select Template --</option>@foreach($feeReceiptTemplates as $template)<option value="{{ $template->id }}" {{ $school->fee_receipt_template_id == $template->id ? 'selected' : '' }}>{{ $template->name }}</option>@endforeach
                                    </select><small class="text-muted">Used for printed receipts in the web panel (office / student copies).</small></div>
                            </div>
                            <div class="row">
                                <div class="col-md-6 form-group"><label>Mobile App Receipt Template</label><select name="mobile_fee_receipt_template_id" class="form-control select2" style="width: 100%;">
                                        <option value="">-- Same as default (auto) --</option>@foreach($feeReceiptTemplates as $template)<option value="{{ $template->id }}" {{ $school->mobile_fee_receipt_template_id == $template->id ? 'selected' : '' }}>{{ $template->name }}</option>@endforeach
                                    </select><small class="text-muted">PDF shown to parents/students in the mobile app. Choose a single-copy, phone-optimized template here. Leave blank to reuse the default.</small></div>
                            </div>
                            
                            <h5 class="section-header mt-4"><i class="fas fa-boxes"></i> Inventory Tax Settings</h5>
                            <div class="row">
                                <div class="col-md-6 form-group">
                                    <label>Tax Label (e.g. GST, VAT, Tax)</label>
                                    <input type="text" name="inventory_tax_name" class="form-control" value="{{ old('inventory_tax_name', $school->inventory_tax_name ?? 'GST') }}">
                                    <small class="text-muted">Used as the column header for taxes in the inventory module.</small>
                                </div>
                                <div class="col-md-6 form-group">
                                    <label>Tax ID Label (e.g. GSTIN, VAT No.)</label>
                                    <input type="text" name="inventory_tax_id_name" class="form-control" value="{{ old('inventory_tax_id_name', $school->inventory_tax_id_name ?? 'GSTIN') }}">
                                    <small class="text-muted">Used on supplier forms and invoices.</small>
                                </div>
                            </div>
                            
                            <h5 class="section-header mt-4"><i class="fas fa-file-invoice-dollar"></i> Fee Receipt Numbering</h5>
                            @php $rc = $school->fee_receipt_config ?? []; @endphp
                            <div class="alert alert-light border mb-4 py-3">
                                <strong>Live Preview:</strong>
                                <span id="receipt-preview" class="font-weight-bold text-primary ml-2" style="font-family: 'Courier New', monospace; font-size: 18px;">---</span>
                            </div>
                            <div class="row">
                                <div class="col-md-6 form-group">
                                    <label>Receipt Prefix</label>
                                    <input type="text" name="receipt_prefix" id="receipt_prefix" class="form-control" value="{{ old('receipt_prefix', $rc['prefix'] ?? '') }}" placeholder="e.g. YIS/FEE/">
                                    <small class="text-muted">Letters, numbers, and separators. Leave blank for no prefix.</small>
                                </div>
                                <div class="col-md-3 form-group">
                                    <label>Separator</label>
                                    <select name="receipt_separator" id="receipt_separator" class="form-control">
                                        <option value="/" {{ ($rc['separator'] ?? '/') === '/' ? 'selected' : '' }}>/  (Slash)</option>
                                        <option value="-" {{ ($rc['separator'] ?? '/') === '-' ? 'selected' : '' }}>-  (Dash)</option>
                                    </select>
                                </div>
                                <div class="col-md-3 form-group">
                                    <label>Number Padding</label>
                                    <select name="receipt_padding" id="receipt_padding" class="form-control">
                                        @for($p = 2; $p <= 8; $p++)
                                        <option value="{{ $p }}" {{ ($rc['padding'] ?? 4) == $p ? 'selected' : '' }}>{{ $p }} digits ({{ str_pad('1', $p, '0', STR_PAD_LEFT) }})</option>
                                        @endfor
                                    </select>
                                </div>
                            </div>
                            <div class="row">
                                <div class="col-md-3 form-group">
                                    <x-adminlte-input-switch name="receipt_include_session" id="receipt_include_session" label="Include Academic Session" data-on-text="YES" data-off-text="NO" data-on-color="info" data-off-color="secondary" :is-checked="(bool)old('receipt_include_session', $rc['include_session'] ?? false)" />
                                </div>
                                <div class="col-md-3 form-group">
                                    <label>Session Format</label>
                                    <select name="receipt_session_format" id="receipt_session_format" class="form-control">
                                        <option value="short" {{ ($rc['session_format'] ?? 'short') === 'short' ? 'selected' : '' }}>Short (26-27)</option>
                                        <option value="full" {{ ($rc['session_format'] ?? 'short') === 'full' ? 'selected' : '' }}>Full (2026-2027)</option>
                                    </select>
                                </div>
                                <div class="col-md-3 form-group">
                                    <x-adminlte-input-switch name="receipt_include_date" id="receipt_include_date" label="Include Payment Date" data-on-text="YES" data-off-text="NO" data-on-color="info" data-off-color="secondary" :is-checked="(bool)old('receipt_include_date', $rc['include_date'] ?? false)" />
                                </div>
                                <div class="col-md-3 form-group">
                                    <label>Date Format</label>
                                    <select name="receipt_date_format" id="receipt_date_format" class="form-control">
                                        <option value="MY" {{ ($rc['date_format'] ?? 'MY') === 'MY' ? 'selected' : '' }}>APR26 (Month + Year)</option>
                                        <option value="Y" {{ ($rc['date_format'] ?? 'MY') === 'Y' ? 'selected' : '' }}>2026 (Year Only)</option>
                                        <option value="mY" {{ ($rc['date_format'] ?? 'MY') === 'mY' ? 'selected' : '' }}>04-26 (MM-YY)</option>
                                    </select>
                                </div>
                            </div>
                            <div class="row">
                                <div class="col-md-4 form-group">
                                    <label>Next Receipt Number <span class="text-danger">*</span></label>
                                    <input type="number" name="receipt_next_number" id="receipt_next_number" class="form-control" value="{{ old('receipt_next_number', $rc['next_number'] ?? 1) }}" min="1">
                                    <small class="text-muted">The sequential counter. Auto-increments with each payment. Resets when academic session changes.</small>
                                </div>
                            </div>

                            <h5 class="section-header mt-4"><i class="fas fa-id-card"></i> Student Admission Numbering</h5>
                            @php $ac = $school->admission_no_config ?? []; @endphp
                            @include('school.settings._admission-prefix-notice')
                            <div class="alert alert-light border mb-4 py-3">
                                <strong>Live Preview:</strong>
                                <span id="admission-preview" class="font-weight-bold text-success ml-2" style="font-family: 'Courier New', monospace; font-size: 18px;">---</span>
                            </div>
                            <div class="row">
                                <div class="col-md-6 form-group">
                                    <label>Admission Prefix</label>
                                    <input type="text" name="admission_prefix" id="admission_prefix" class="form-control" value="{{ old('admission_prefix', $ac['prefix'] ?? '') }}" placeholder="e.g. {{ $school->school_code ?? 'ADM' }}">
                                    <small class="text-muted">
                                        Use a prefix unique to your school — your school code works well.
                                        Admission numbers also generate the student's login, so a prefix keeps
                                        your logins from clashing with another school's.
                                    </small>
                                </div>
                                <div class="col-md-3 form-group">
                                    <label>Separator</label>
                                    <select name="admission_separator" id="admission_separator" class="form-control">
                                        <option value="/" {{ ($ac['separator'] ?? '/') === '/' ? 'selected' : '' }}>/  (Slash)</option>
                                        <option value="-" {{ ($ac['separator'] ?? '/') === '-' ? 'selected' : '' }}>-  (Dash)</option>
                                    </select>
                                </div>
                                <div class="col-md-3 form-group">
                                    <label>Number Padding</label>
                                    <select name="admission_padding" id="admission_padding" class="form-control">
                                        @for($p = 2; $p <= 8; $p++)
                                        <option value="{{ $p }}" {{ ($ac['padding'] ?? 4) == $p ? 'selected' : '' }}>{{ $p }} digits ({{ str_pad('1', $p, '0', STR_PAD_LEFT) }})</option>
                                        @endfor
                                    </select>
                                </div>
                            </div>
                            <div class="row">
                                <div class="col-md-3 form-group">
                                    <x-adminlte-input-switch name="admission_include_session" id="admission_include_session" label="Include Academic Session" data-on-text="YES" data-off-text="NO" data-on-color="info" data-off-color="secondary" :is-checked="(bool)old('admission_include_session', $ac['include_session'] ?? false)" />
                                </div>
                                <div class="col-md-3 form-group">
                                    <label>Session Format</label>
                                    <select name="admission_session_format" id="admission_session_format" class="form-control">
                                        <option value="short" {{ ($ac['session_format'] ?? 'short') === 'short' ? 'selected' : '' }}>Short (26-27)</option>
                                        <option value="full" {{ ($ac['session_format'] ?? 'short') === 'full' ? 'selected' : '' }}>Full (2026-2027)</option>
                                    </select>
                                </div>
                                <div class="col-md-3 form-group">
                                    <x-adminlte-input-switch name="admission_include_date" id="admission_include_date" label="Include Year" data-on-text="YES" data-off-text="NO" data-on-color="info" data-off-color="secondary" :is-checked="(bool)old('admission_include_date', $ac['include_date'] ?? false)" />
                                </div>
                                <div class="col-md-3 form-group">
                                    <label>Date Format</label>
                                    <select name="admission_date_format" id="admission_date_format" class="form-control">
                                        <option value="Y" {{ ($ac['date_format'] ?? 'Y') === 'Y' ? 'selected' : '' }}>2026 (Year Only)</option>
                                        <option value="MY" {{ ($ac['date_format'] ?? 'Y') === 'MY' ? 'selected' : '' }}>APR26 (Month + Year)</option>
                                        <option value="mY" {{ ($ac['date_format'] ?? 'Y') === 'mY' ? 'selected' : '' }}>04-26 (MM-YY)</option>
                                    </select>
                                </div>
                            </div>
                            <div class="row">
                                <div class="col-md-4 form-group">
                                    <label>Next Admission Number <span class="text-danger">*</span></label>
                                    <input type="number" name="admission_next_number" id="admission_next_number" class="form-control" value="{{ old('admission_next_number', $ac['next_number'] ?? 1) }}" min="1">
                                    <small class="text-muted">The global sequential counter.</small>
                                </div>
                            </div>

                            <h5 class="section-header mt-4"><i class="fas fa-list-ol"></i> Roll Number Formatting</h5>
                            @php $rlc = $school->roll_number_config ?? []; @endphp
                            <div class="alert alert-light border mb-4 py-3">
                                <strong>Live Preview:</strong>
                                <span id="roll-preview" class="font-weight-bold text-info ml-2" style="font-family: 'Courier New', monospace; font-size: 18px;">---</span>
                            </div>
                            <div class="row">
                                <div class="col-md-4 form-group">
                                    <label>Roll Prefix</label>
                                    <input type="text" name="roll_prefix" id="roll_prefix" class="form-control" value="{{ old('roll_prefix', $rlc['prefix'] ?? '') }}" placeholder="e.g. ROLL-">
                                </div>
                                <div class="col-md-4 form-group">
                                    <label>Separator</label>
                                    <select name="roll_separator" id="roll_separator" class="form-control">
                                        <option value="-" {{ ($rlc['separator'] ?? '-') === '-' ? 'selected' : '' }}>-  (Dash)</option>
                                        <option value="/" {{ ($rlc['separator'] ?? '-') === '/' ? 'selected' : '' }}>/  (Slash)</option>
                                        <option value="" {{ ($rlc['separator'] ?? '-') === '' ? 'selected' : '' }}>None</option>
                                    </select>
                                </div>
                                <div class="col-md-4 form-group">
                                    <label>Number Padding</label>
                                    <select name="roll_padding" id="roll_padding" class="form-control">
                                        @for($p = 1; $p <= 6; $p++)
                                        <option value="{{ $p }}" {{ ($rlc['padding'] ?? 3) == $p ? 'selected' : '' }}>{{ $p }} digits ({{ str_pad('1', $p, '0', STR_PAD_LEFT) }})</option>
                                        @endfor
                                    </select>
                                </div>
                            </div>
                            <div class="row">
                                <div class="col-md-4 form-group">
                                    <x-adminlte-input-switch name="roll_include_session" id="roll_include_session" label="Include Academic Session" data-on-text="YES" data-off-text="NO" data-on-color="info" data-off-color="secondary" :is-checked="(bool)old('roll_include_session', $rlc['include_session'] ?? false)" />
                                </div>
                                <div class="col-md-4 form-group">
                                    <label>Session Format</label>
                                    <select name="roll_session_format" id="roll_session_format" class="form-control">
                                        <option value="short" {{ ($rlc['session_format'] ?? 'short') === 'short' ? 'selected' : '' }}>Short (26-27)</option>
                                        <option value="full" {{ ($rlc['session_format'] ?? 'short') === 'full' ? 'selected' : '' }}>Full (2026-2027)</option>
                                    </select>
                                </div>
                            </div>
                            <div class="alert alert-info py-2 mt-2">
                                <i class="fas fa-info-circle mr-1"></i> Roll Numbers are dynamically incremented <strong>@term('class')-wise</strong>.
                            </div>
                        </div>

                        {{-- TAB: ATTENDANCE --}}
                        <div class="tab-pane fade p-4" id="content-attendance" role="tabpanel" aria-labelledby="tab-attendance">
                            <h5 class="section-header"><i class="fas fa-map-marker-alt"></i> Staff Geolocation & Time Settings</h5>
                            <div class="form-group mb-4">
                                <x-adminlte-input-switch name="staff_attendance_geolocation_enabled" label="Enable Geolocation Restrictions for Staff App Punch In/Out" data-on-text="ON" data-off-text="OFF" data-on-color="success" data-off-color="danger" :is-checked="(bool)old('staff_attendance_geolocation_enabled', $school->staff_attendance_geolocation_enabled)" />
                                <small class="form-text text-muted">Toggle whether mobile app attendance relies on physical GPS distance to the school.</small>
                            </div>
                            
                            <h6 class="font-weight-bold border-bottom pb-2">Global Campus Coordinates</h6>
                            <div class="row">
                                <div class="col-md-4 form-group">
                                    <label>Latitude</label>
                                    <input type="text" name="latitude" class="form-control" value="{{ old('latitude', $school->latitude) }}" placeholder="e.g. 28.7041">
                                </div>
                                <div class="col-md-4 form-group">
                                    <label>Longitude</label>
                                    <input type="text" name="longitude" class="form-control" value="{{ old('longitude', $school->longitude) }}" placeholder="e.g. 77.1025">
                                </div>
                                <div class="col-md-4 form-group">
                                    <label>Radius (Meters)</label>
                                    <input type="number" name="attendance_radius" class="form-control" value="{{ old('attendance_radius', $school->attendance_radius) }}" placeholder="e.g. 500">
                                </div>
                            </div>

                            <h6 class="font-weight-bold border-bottom pb-2 mt-3">Allowed Punch Time Windows</h6>
                            <div class="row">
                                <div class="col-md-3 form-group">
                                    <label>Punch In Start</label>
                                    <input type="time" name="staff_punch_in_start" class="form-control" value="{{ old('staff_punch_in_start', $school->staff_punch_in_start ? \Carbon\Carbon::parse($school->staff_punch_in_start)->format('H:i') : '') }}">
                                </div>
                                <div class="col-md-3 form-group">
                                    <label>Punch In End</label>
                                    <input type="time" name="staff_punch_in_end" class="form-control" value="{{ old('staff_punch_in_end', $school->staff_punch_in_end ? \Carbon\Carbon::parse($school->staff_punch_in_end)->format('H:i') : '') }}">
                                </div>
                                <div class="col-md-3 form-group">
                                    <label>Punch Out Start</label>
                                    <input type="time" name="staff_punch_out_start" class="form-control" value="{{ old('staff_punch_out_start', $school->staff_punch_out_start ? \Carbon\Carbon::parse($school->staff_punch_out_start)->format('H:i') : '') }}">
                                </div>
                                <div class="col-md-3 form-group">
                                    <label>Punch Out End</label>
                                    <input type="time" name="staff_punch_out_end" class="form-control" value="{{ old('staff_punch_out_end', $school->staff_punch_out_end ? \Carbon\Carbon::parse($school->staff_punch_out_end)->format('H:i') : '') }}">
                                </div>
                            </div>
                            
                            <h5 class="section-header mt-4"><i class="fas fa-fingerprint"></i> Biometric Attendance Settings</h5>
                            <small class="form-text text-muted mb-3 d-block">Choose how a punch's Check-In / Check-Out is decided. A device set to "Check-IN only" / "Check-OUT only" on its own page always overrides this.</small>

                            @php $punchMode = old('biometric_punch_mode', $school->biometric_punch_mode ?? ''); @endphp
                            <h6 class="font-weight-bold border-bottom pb-2">Punch Direction Mode</h6>
                            <div class="row">
                                <div class="col-md-6 form-group">
                                    <select name="biometric_punch_mode" id="biometric_punch_mode" class="form-control">
                                        <option value="" {{ $punchMode === '' ? 'selected' : '' }}>Automatic (recommended) — first punch = in, last = out</option>
                                        <option value="device" {{ $punchMode === 'device' ? 'selected' : '' }}>Device decides — trust the In/Out the machine sends</option>
                                        <option value="window" {{ $punchMode === 'window' ? 'selected' : '' }}>Time windows — classify by the times below</option>
                                    </select>
                                    <small class="form-text text-muted" id="punchModeHint"></small>
                                </div>
                            </div>

                            <script>
                                document.addEventListener('DOMContentLoaded', function () {
                                    var sel = document.getElementById('biometric_punch_mode');
                                    var hint = document.getElementById('punchModeHint');
                                    var heading = document.getElementById('punchWindowsHeading');
                                    if (!sel) return;
                                    var hints = {
                                        '': 'Best for most schools — no operator action needed on the device.',
                                        'device': 'Operators must press Check-In / Check-Out (F-keys) on the machine; we record exactly what it sends.',
                                        'window': 'Punches before/after the times below are classified as In/Out.'
                                    };
                                    function sync() {
                                        hint.textContent = hints[sel.value] || '';
                                        var windowRow = heading ? heading.nextElementSibling : null;
                                        var dim = sel.value !== 'window';
                                        if (heading) heading.style.opacity = dim ? '0.5' : '1';
                                        if (windowRow) { windowRow.style.opacity = dim ? '0.5' : '1'; }
                                    }
                                    sel.addEventListener('change', sync);
                                    sync();
                                });
                            </script>

                            <h6 class="font-weight-bold border-bottom pb-2 mt-2" id="punchWindowsHeading">Biometric Punch Time Windows <small class="text-muted font-weight-normal">(used only in Time-windows mode)</small></h6>
                            <div class="row">
                                <div class="col-md-3 form-group">
                                    <label>Punch In Start</label>
                                    <input type="time" name="biometric_punch_in_start" class="form-control" value="{{ old('biometric_punch_in_start', $school->biometric_punch_in_start ? \Carbon\Carbon::parse($school->biometric_punch_in_start)->format('H:i') : '') }}">
                                </div>
                                <div class="col-md-3 form-group">
                                    <label>Punch In End</label>
                                    <input type="time" name="biometric_punch_in_end" class="form-control" value="{{ old('biometric_punch_in_end', $school->biometric_punch_in_end ? \Carbon\Carbon::parse($school->biometric_punch_in_end)->format('H:i') : '') }}">
                                </div>
                                <div class="col-md-3 form-group">
                                    <label>Punch Out Start</label>
                                    <input type="time" name="biometric_punch_out_start" class="form-control" value="{{ old('biometric_punch_out_start', $school->biometric_punch_out_start ? \Carbon\Carbon::parse($school->biometric_punch_out_start)->format('H:i') : '') }}">
                                </div>
                                <div class="col-md-3 form-group">
                                    <label>Punch Out End</label>
                                    <input type="time" name="biometric_punch_out_end" class="form-control" value="{{ old('biometric_punch_out_end', $school->biometric_punch_out_end ? \Carbon\Carbon::parse($school->biometric_punch_out_end)->format('H:i') : '') }}">
                                </div>
                            </div>

                            <h6 class="font-weight-bold border-bottom pb-2 mt-3">Late Detection</h6>
                            <div class="row">
                                <div class="col-md-4 form-group">
                                    <label>School Start Time</label>
                                    <input type="time" name="school_start_time" class="form-control" value="{{ old('school_start_time', $school->school_start_time ? \Carbon\Carbon::parse($school->school_start_time)->format('H:i') : '') }}">
                                    <small class="form-text text-muted">Used to auto-detect "Late" status for biometric attendance.</small>
                                </div>
                                <div class="col-md-4 form-group">
                                    <label>Grace Period (Minutes)</label>
                                    <input type="number" name="late_grace_minutes" class="form-control" value="{{ old('late_grace_minutes', $school->late_grace_minutes ?? 30) }}" min="0" max="120" placeholder="30">
                                    <small class="form-text text-muted">Minutes after school start time before marking as Late.</small>
                                </div>
                            </div>
                        </div>

                        {{-- TAB: SECURITY --}}
                        <div class="tab-pane fade p-4" id="content-security" role="tabpanel" aria-labelledby="tab-security">
                            
                            <h5 class="section-header header-info"><i class="fas fa-user-shield"></i> Admin Account Security</h5>
                            <div class="d-flex align-items-center bg-light p-3 rounded mb-4 border">
                                <div class="mr-3">
                                    <i class="fas fa-user-shield fa-2x text-info"></i>
                                </div>
                                <div>
                                    <h6 class="mb-1 font-weight-bold">Administrator Password & Profile</h6>
                                    <p class="text-muted mb-2 text-sm">Update your personal login password, profile picture, and account details.</p>
                                    <a href="{{ route('school.my-settings.edit') }}" class="btn btn-sm btn-info shadow-sm">Manage My Account</a>
                                </div>
                            </div>

                            @if($isOtpFeatureEnabled)
                            <h5 class="section-header mt-4"><i class="fas fa-key"></i> Login Security (OTP)</h5>
                            <div class="form-group mb-4">
                                <x-adminlte-input-switch name="otp_enabled" label="Enable OTP on Login for All Users" data-on-text="YES" data-off-text="NO" data-on-color="success" data-off-color="danger" :is-checked="(bool)old('otp_enabled', $school->otp_enabled)" />
                                <small class="form-text text-muted">If enabled, all users (staff, students, parents) will need to enter an OTP sent to their email/phone to log in.</small>
                            </div>
                            @endif

                            <h5 class="section-header header-warning mt-4"><i class="fas fa-exclamation-triangle"></i> Portal Status (Maintenance Mode)</h5>
                            <div class="form-group">
                                <x-adminlte-input-switch name="maintenance_mode" label="Enable Maintenance Mode" data-on-text="ON" data-off-text="OFF" data-on-color="warning" data-off-color="success" :is-checked="(bool)old('maintenance_mode', $school->maintenance_mode)" />
                                <p class="form-text text-muted mt-2">When active, <strong>Students and Parents</strong> will be blocked from accessing the portal and mobile app. Staff and Admins still have access to the panel.</p>
                            </div>
                        </div>

                        {{-- TAB: INTEGRATIONS --}}
                        <div class="tab-pane fade p-4" id="content-integrations" role="tabpanel" aria-labelledby="tab-integrations">
                            <h5 class="section-header"><i class="fas fa-plug"></i> Biometric API Access</h5>
                            <p class="text-muted">This API Key is used by the Windows Biometric Sync Agent to communicate with the server. Keep it secret.</p>

                            <div class="form-group mt-4">
                                <label>Current API Key</label>
                                <div class="input-group">
                                    <input type="text" id="biometric_api_key" class="form-control" value="{{ $school->api_key ? '********************************' : 'No Key Generated' }}" readonly>
                                    <div class="input-group-append">
                                        <button type="button" class="btn btn-outline-secondary" onclick="toggleApiKeyVisibility()">
                                            <i class="fas fa-eye" id="api_key_eye"></i>
                                        </button>
                                        <button type="button" class="btn btn-primary" onclick="generateApiKey()">
                                            <i class="fas fa-sync-alt mr-1"></i> Generate New Key
                                        </button>
                                    </div>
                                </div>
                                <div id="api_key_display" class="mt-2 text-success font-weight-bold" style="display:none; word-break: break-all;"></div>
                            </div>

                            <div class="alert alert-warning py-3 mt-4">
                                <i class="fas fa-exclamation-triangle mr-2"></i> <strong>Warning:</strong> Generating a new key will instantly disconnect any Windows Agents using the old key. You must update the <code>appsettings.json</code> file on your Windows machine immediately.
                            </div>
                        </div>
                        
                    </div> {{-- /.tab-content --}}
                    
                    {{-- Sticky Save Bar --}}
                    <div class="sticky-save-bar text-right">
                        <button type="submit" class="btn btn-primary btn-lg px-5 shadow-sm"><i class="fas fa-save mr-2"></i> Save Settings</button>
                    </div>
                </div>
            </div>
        </div>
    </div>
</form>
@stop

@section('js')
<script src="{{ asset('local-cdn-cache/cdnjs-cloudflare-com-bootstrap-switch.min.js') }}"></script>
<script src="{{ asset('local-cdn-cache/cdn-jsdelivr-net-bs-custom-file-input.min.js') }}"></script>
<script>
    $(document).ready(function() {
        bsCustomFileInput.init();

        // Initialize Select2 correctly inside tabs (they need width: 100% which is added inline now)
        $('.select2').select2({
            theme: 'bootstrap4',
            width: '100%'
        });
        
        $('#currency_selector').on('change', function() {
            const selectedSymbol = $(this).find('option:selected').data('symbol');
            $('#currency_symbol_input').val(selectedSymbol);
        });

        // Tab to Guide synchronization
        $('.nav-link').on('shown.bs.tab', function (e) {
            // Hide all guides
            $('.guide-content').addClass('d-none').removeClass('active');
            
            // Get target id (e.g., content-profile)
            let targetId = $(e.target).attr('href').replace('#content-', '#guide-');
            
            // Show corresponding guide
            $(targetId).removeClass('d-none').addClass('active');
            
            // Force re-initialization of switches in the shown tab
            // (Necessary because bootstrapSwitch often fails to render correctly if initialized while hidden)
            $($(e.target).attr('href')).find('input[data-bootstrap-switch]').each(function() {
                $(this).bootstrapSwitch('state', $(this).prop('checked'));
            });

            // Re-trigger preview update if finance tab is shown so it formats correctly if it was hidden
            if ($(e.target).attr('href') === '#content-finance') {
                updateReceiptPreview();
                updateAdmissionPreview();
                updateRollPreview();
            }
        });
        
        // Error handling - open tab with error
        @if($errors->any())
            // Very simple check to try to open the right tab based on common fields
            let hasError = false;
            if ($('#name').hasClass('is-invalid') || $('#email').hasClass('is-invalid')) {
                $('#tab-profile').tab('show');
                hasError = true;
            } else if ($('#currency_selector').hasClass('is-invalid')) {
                $('#tab-finance').tab('show');
                hasError = true;
            }
            // Add more specific checks if needed
        @endif
        
        // Initial preview render
        updateReceiptPreview();
        updateAdmissionPreview();
        updateRollPreview();
    });

    let rawApiKey = "{{ $school->api_key }}";
    let isKeyVisible = false;

    function toggleApiKeyVisibility() {
        const input = document.getElementById('biometric_api_key');
        const eye = document.getElementById('api_key_eye');
        const display = document.getElementById('api_key_display');

        if (!rawApiKey) {
            alert("No key generated yet.");
            return;
        }

        if (isKeyVisible) {
            input.value = "********************************";
            eye.classList.remove('fa-eye-slash');
            eye.classList.add('fa-eye');
            display.style.display = 'none';
        } else {
            input.value = rawApiKey;
            eye.classList.remove('fa-eye');
            eye.classList.add('fa-eye-slash');
            display.innerText = "Full Key for copying: " + rawApiKey;
            display.style.display = 'block';
        }
        isKeyVisible = !isKeyVisible;
    }

    function generateApiKey() {
        if (!confirm("Are you sure? This will invalidate your existing Biometric Sync Agent connection.")) {
            return;
        }

        $.ajax({
            url: "{{ route('school.settings.regenerate-api-key') }}",
            type: "POST",
            data: {
                _token: "{{ csrf_token() }}"
            },
            success: function(response) {
                if (response.status === 'success') {
                    rawApiKey = response.api_key;
                    document.getElementById('biometric_api_key').value = rawApiKey;
                    const display = document.getElementById('api_key_display');
                    display.innerText = "Full Key for copying: " + rawApiKey;
                    display.style.display = 'block';
                    isKeyVisible = true;
                    document.getElementById('api_key_eye').classList.remove('fa-eye');
                    document.getElementById('api_key_eye').classList.add('fa-eye-slash');

                    toastr.success(response.message);
                }
            },
            error: function(xhr) {
                alert("Error regenerating API key. Please try again.");
            }
        });
    }

    // ─── Receipt Number Live Preview ───
    const currentSessionName = @json($school->currentSession() ? $school->currentSession()->name : '2026-2027');
    const months = ['JAN','FEB','MAR','APR','MAY','JUN','JUL','AUG','SEP','OCT','NOV','DEC'];

    function formatSessionSegment(sessionName, format) {
        if (!sessionName) return '';
        const parts = sessionName.split(/[-\/]/);
        if (format === 'full') return sessionName;
        if (parts.length >= 2) {
            return parts[0].trim().slice(-2) + '-' + parts[1].trim().slice(-2);
        }
        return sessionName.slice(-2);
    }

    function formatDateSegment(fmt) {
        const now = new Date();
        const m = months[now.getMonth()];
        const yy = String(now.getFullYear()).slice(-2);
        const yyyy = String(now.getFullYear());
        const mm = String(now.getMonth() + 1).padStart(2, '0');
        if (fmt === 'MY') return m + yy;
        if (fmt === 'Y') return yyyy;
        if (fmt === 'mY') return mm + '-' + yy;
        return m + yy;
    }

    function updateReceiptPreview() {
        const prefix = ($('#receipt_prefix').val() || '').trim();
        const sep = $('#receipt_separator').val() || '/';
        const padding = parseInt($('#receipt_padding').val()) || 4;
        const nextNum = parseInt($('#receipt_next_number').val()) || 1;
        const includeSession = $('input[name="receipt_include_session"]').is(':checked');
        const sessionFormat = $('#receipt_session_format').val() || 'short';
        const includeDate = $('input[name="receipt_include_date"]').is(':checked');
        const dateFormat = $('#receipt_date_format').val() || 'MY';

        const segments = [];
        if (prefix) segments.push(prefix.replace(new RegExp(sep.replace(/[.*+?^${}()|[\]\\]/g, '\\$&') + '+$'), ''));
        if (includeSession && currentSessionName) {
            const s = formatSessionSegment(currentSessionName, sessionFormat);
            if (s) segments.push(s);
        }
        if (includeDate) {
            const d = formatDateSegment(dateFormat);
            if (d) segments.push(d);
        }
        segments.push(String(nextNum).padStart(padding, '0'));

        const preview = segments.join(sep);
        $('#receipt-preview').text(preview || '---');
    }

    // A school that has never saved this section has no admission_no_config at
    // all, and the server then falls through to deriveNextAdmissionNo() — which
    // issues {SCHOOL_CODE}-ADM-0001, not the bare 0001 this preview would build
    // from the empty inputs. Showing the real thing matters most here, because
    // these are exactly the schools whose numbers can clash.
    const admissionHasConfig = @json(!empty($school->admission_no_config));
    const schoolCodePrefix = @json(strtoupper(trim((string) ($school->school_code ?? ''))));

    function updateAdmissionPreview() {
        const prefix = ($('#admission_prefix').val() || '').trim();

        if (!admissionHasConfig && !prefix) {
            $('#admission-preview').text((schoolCodePrefix ? schoolCodePrefix + '-' : '') + 'ADM-0001');
            return;
        }

        const sep = $('#admission_separator').val() || '/';
        const padding = parseInt($('#admission_padding').val()) || 4;
        const nextNum = parseInt($('#admission_next_number').val()) || 1;
        const includeSession = $('input[name="admission_include_session"]').is(':checked');
        const sessionFormat = $('#admission_session_format').val() || 'short';
        const includeDate = $('input[name="admission_include_date"]').is(':checked');
        const dateFormat = $('#admission_date_format').val() || 'Y';

        const segments = [];
        if (prefix) segments.push(prefix.replace(new RegExp(sep.replace(/[.*+?^${}()|[\]\\]/g, '\\$&') + '+$'), ''));
        if (includeSession && currentSessionName) {
            const s = formatSessionSegment(currentSessionName, sessionFormat);
            if (s) segments.push(s);
        }
        if (includeDate) {
            const d = formatDateSegment(dateFormat);
            if (d) segments.push(d);
        }
        segments.push(String(nextNum).padStart(padding, '0'));

        const preview = segments.join(sep);
        $('#admission-preview').text(preview || '---');
    }

    function updateRollPreview() {
        const prefix = ($('#roll_prefix').val() || '').trim();
        const sep = $('#roll_separator').val() || '/';
        const padding = parseInt($('#roll_padding').val()) || 3;
        const includeSession = $('input[name="roll_include_session"]').is(':checked');
        const sessionFormat = $('#roll_session_format').val() || 'short';

        const segments = [];
        if (prefix) segments.push(prefix.replace(new RegExp(sep.replace(/[.*+?^${}()|[\]\\]/g, '\\$&') + '+$'), ''));
        if (includeSession && currentSessionName) {
            const s = formatSessionSegment(currentSessionName, sessionFormat);
            if (s) segments.push(s);
        }
        segments.push(String(1).padStart(padding, '0')); // Preview with roll number 1

        // If sep is empty, join without separator
        const preview = sep ? segments.join(sep) : segments.join('');
        $('#roll-preview').text(preview || '---');
    }

    // Bind to all relevant inputs
    $(document).on('input change', '#receipt_prefix, #receipt_separator, #receipt_padding, #receipt_next_number, #receipt_session_format, #receipt_date_format', updateReceiptPreview);
    $(document).on('input change', '#admission_prefix, #admission_separator, #admission_padding, #admission_next_number, #admission_session_format, #admission_date_format', updateAdmissionPreview);
    $(document).on('input change', '#roll_prefix, #roll_separator, #roll_padding, #roll_session_format', updateRollPreview);
    
    // BootstrapSwitch fires switchChange.bootstrapSwitch
    $(document).on('switchChange.bootstrapSwitch', 'input[name="receipt_include_session"], input[name="receipt_include_date"]', updateReceiptPreview);
    $(document).on('switchChange.bootstrapSwitch', 'input[name="admission_include_session"], input[name="admission_include_date"]', updateAdmissionPreview);
    $(document).on('switchChange.bootstrapSwitch', 'input[name="roll_include_session"]', updateRollPreview);

</script>
@stop