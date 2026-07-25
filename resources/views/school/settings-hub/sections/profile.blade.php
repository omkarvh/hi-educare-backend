{{-- Native "Profile & Branding" panel. Posts to school.settings.panel.profile,
     saved via the shell's fetch->toast. Plain controls only (injected HTML can't
     run inline <script>, so no Select2 / bootstrap-switch). --}}
<div class="sch-hub-panel-head">
    <h2><i class="{{ $section['icon'] ?? 'fas fa-university' }} text-primary"></i> {{ $section['label'] }}</h2>
    @if(!empty($section['blurb']))<p>{{ $section['blurb'] }}</p>@endif
</div>

<form action="{{ route('school.settings.panel.profile') }}" method="POST" enctype="multipart/form-data">
    @csrf
    <div class="sch-hub-reused">
        <div class="section-header"><i class="fas fa-info-circle"></i> General Information</div>

        <div class="row">
            <div class="col-md-6 form-group">
                <label>School Name <span class="text-danger">*</span></label>
                <input type="text" name="name" class="form-control" value="{{ old('name', $school->name) }}" required>
            </div>
            <div class="col-md-6 form-group">
                <label>Short Name / Acronym</label>
                <input type="text" name="short_name" class="form-control" value="{{ old('short_name', $school->short_name) }}" placeholder="e.g., CCHS">
            </div>
        </div>
        <div class="row">
            <div class="col-md-6 form-group">
                <label>School Email <span class="text-danger">*</span></label>
                <input type="email" name="email" class="form-control" value="{{ old('email', $school->email) }}" required>
            </div>
            <div class="col-md-6 form-group">
                <label>Phone Number</label>
                <input type="text" name="phone" class="form-control" value="{{ old('phone', $school->phone) }}">
            </div>
        </div>
        <div class="row">
            <div class="col-md-6 form-group">
                <label>Principal Name</label>
                <input type="text" name="principal_name" class="form-control" value="{{ old('principal_name', $school->principal_name) }}">
            </div>
            <div class="col-md-6 form-group">
                <label>Country</label>
                <select name="country_code" class="form-control">
                    <option value="">-- Select Country --</option>
                    @foreach($countries as $code => $country)
                        <option value="{{ $code }}" {{ old('country_code', $school->country_code) == $code ? 'selected' : '' }}>{{ $country['name'] }} ({{ $country['dial_code'] }})</option>
                    @endforeach
                </select>
            </div>
        </div>
        <div class="form-group">
            <label>Address</label>
            <textarea name="address" class="form-control" rows="2">{{ old('address', $school->address) }}</textarea>
        </div>

        <div class="section-header"><i class="fas fa-paint-brush"></i> Branding &amp; Appearance</div>
        <div class="row">
            <div class="col-md-4 text-center form-group">
                <label class="d-block">School Logo</label>
                @if($school->logo)<img src="{{ \App\Support\Media::url($school->logo) }}" class="img-thumbnail my-2" style="max-height:70px;">@endif
                <input type="file" name="logo" class="form-control-file" accept=".png,.jpg,.jpeg">
            </div>
            <div class="col-md-4 text-center form-group">
                <label class="d-block">Favicon (.ico, .png)</label>
                @if($school->favicon)<img src="{{ \App\Support\Media::url($school->favicon) }}" class="img-thumbnail my-2" style="max-height:70px;">@endif
                <input type="file" name="favicon" class="form-control-file" accept=".ico,.png">
            </div>
            <div class="col-md-4 text-center form-group">
                <label class="d-block">Principal Signature</label>
                @if($school->signature)<img src="{{ \App\Support\Media::url($school->signature) }}" class="img-thumbnail my-2" style="max-height:70px;background:#f0f0f0;">@endif
                <input type="file" name="signature" class="form-control-file" accept=".png">
            </div>
        </div>
        <small class="text-muted"><i class="fas fa-info-circle mr-1"></i> Use transparent PNGs. Favicon is auto-resized; the signature is stamped onto report cards.</small>
    </div>

    <div class="sch-hub-savebar">
        <button type="submit" class="btn btn-primary"><i class="fas fa-save mr-2"></i> Save Profile</button>
    </div>
</form>
