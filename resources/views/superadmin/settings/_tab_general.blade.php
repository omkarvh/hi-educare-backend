<form action="{{ route('superadmin.settings.update') }}" method="POST" enctype="multipart/form-data">
    @csrf
    {{-- Hidden fields to ensure partial submit works - only general fields --}}
    <h5 class="section-header"><i class="fas fa-paint-brush"></i> General & Branding</h5>

    <div class="row">
        <div class="col-md-6">
            <div class="form-group">
                <label>Site Name</label>
                <input type="text" name="app_name" class="form-control @error('app_name') is-invalid @enderror" value="{{ old('app_name', $settings['app_name'] ?? '') }}">
                @error('app_name')<span class="invalid-feedback">{{ $message }}</span>@enderror
            </div>
        </div>
        <div class="col-md-6">
            <div class="form-group">
                <label>Platform Country</label>
                <select name="platform_country" class="form-control select2 @error('platform_country') is-invalid @enderror">
                    <option value="">Select Country...</option>
                    @foreach(config('countries', []) as $code => $country)
                        <option value="{{ $code }}" {{ old('platform_country', $settings['platform_country'] ?? '') === $code ? 'selected' : '' }}>
                            {{ $country['name'] }} ({{ $country['dial_code'] }})
                        </option>
                    @endforeach
                </select>
                @error('platform_country')<span class="invalid-feedback">{{ $message }}</span>@enderror
            </div>
        </div>
    </div>
    
    <div class="form-group">
        <label>Footer Text</label>
        <input type="text" name="footer_text" class="form-control @error('footer_text') is-invalid @enderror" value="{{ old('footer_text', $settings['footer_text'] ?? '') }}">
        @error('footer_text')<span class="invalid-feedback">{{ $message }}</span>@enderror
    </div>
    <div class="row">
        <div class="col-md-6">
            <div class="form-group">
                <label>Site Logo (PNG, JPG)</label>
                @if(isset($settings['app_logo']))<img src="{{ \App\Support\Media::url($settings['app_logo']) }}" height="40" class="d-block my-2 border p-1">@endif
                <x-adminlte-input-file name="app_logo" igroup-size="sm" placeholder="Choose a file..." />
                @error('app_logo')<span class="invalid-feedback d-block">{{ $message }}</span>@enderror
            </div>
        </div>
        <div class="col-md-6">
            <div class="form-group">
                <label>Site Favicon (.ico, .png)</label>
                @if(isset($settings['favicon']))<img src="{{ \App\Support\Media::url($settings['favicon']) }}" height="40" class="d-block my-2 border p-1">@endif
                <x-adminlte-input-file name="favicon" igroup-size="sm" placeholder="Choose a file..." />
                @error('favicon')<span class="invalid-feedback d-block">{{ $message }}</span>@enderror
            </div>
        </div>
    </div>

    <div class="tab-save-bar text-right">
        <button type="submit" class="btn btn-primary"><i class="fas fa-save mr-1"></i> Save Branding</button>
    </div>
</form>
