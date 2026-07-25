{{-- Native panel: General. Posts to superadmin.settings.update (existing endpoint). --}}
<div class="pw-hub-panel-head">
    <h2><i class="fas fa-sliders-h text-primary"></i> General</h2>
    <p>Platform identity, footer and default currency shown across the system.</p>
</div>

<form data-hub-form action="{{ route('superadmin.settings.update') }}" method="POST" enctype="multipart/form-data">
    @csrf

    <div class="card card-outline card-primary">
        <div class="card-header"><h3 class="card-title font-weight-bold"><i class="fas fa-id-card"></i> Platform Identity</h3></div>
        <div class="card-body">
            <div class="form-group">
                <label>Platform Name</label>
                <input type="text" name="app_name" class="form-control" maxlength="255"
                       value="{{ $settings['app_name'] ?? '' }}" placeholder="e.g. Multi School ERP">
            </div>
            <div class="form-group">
                <label>Footer Text</label>
                <input type="text" name="footer_text" class="form-control" maxlength="255"
                       value="{{ $settings['footer_text'] ?? '' }}" placeholder="© Your Company">
            </div>
            <div class="row">
                <div class="col-md-6 form-group">
                    <label>Web Logo <small class="text-muted">(PNG/JPG, ≤ 2MB)</small></label>
                    <input type="file" name="app_logo" class="form-control-file" accept="image/png,image/jpeg">
                    @if(!empty($settings['app_logo']))
                        <div class="mt-2"><img src="{{ \App\Support\Media::url($settings['app_logo']) }}" alt="logo" style="height:38px;"></div>
                    @endif
                </div>
                <div class="col-md-6 form-group">
                    <label>Favicon <small class="text-muted">(ICO/PNG, ≤ 512KB)</small></label>
                    <input type="file" name="favicon" class="form-control-file" accept="image/x-icon,image/png,.ico">
                </div>
            </div>
        </div>
    </div>

    <div class="card card-outline card-success">
        <div class="card-header"><h3 class="card-title font-weight-bold"><i class="fas fa-globe"></i> Locale &amp; Currency</h3></div>
        <div class="card-body">
            <div class="row">
                <div class="col-md-4 form-group">
                    <label>Country</label>
                    <input type="text" name="platform_country" class="form-control"
                           value="{{ $settings['platform_country'] ?? '' }}" placeholder="e.g. IN">
                </div>
                <div class="col-md-4 form-group">
                    <label>Currency Code</label>
                    <input type="text" name="currency_code" class="form-control"
                           value="{{ $settings['currency_code'] ?? '' }}" placeholder="e.g. INR">
                </div>
                <div class="col-md-4 form-group">
                    <label>Currency Symbol</label>
                    <input type="text" name="currency_symbol" class="form-control" maxlength="5"
                           value="{{ $settings['currency_symbol'] ?? '' }}" placeholder="e.g. ₹">
                </div>
            </div>
        </div>
    </div>

    <div class="pw-hub-savebar">
        <span class="text-muted small mr-auto"><i class="fas fa-info-circle"></i> Changes take effect immediately.</span>
        <button type="submit" class="btn btn-primary px-4"><i class="fas fa-save"></i> Save settings</button>
    </div>
</form>
