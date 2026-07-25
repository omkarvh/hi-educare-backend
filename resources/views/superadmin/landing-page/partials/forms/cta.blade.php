{{-- CTA band form. Title supports one {highlighted} word; subtitle is the supporting line. --}}
<div class="form-group">
    <label>Subtitle (supporting line)</label>
    <textarea name="subtitle" class="form-control" rows="2" placeholder="e.g. Set up your school in minutes — free to try.">{{ old('subtitle', $section->subtitle) }}</textarea>
</div>
<div class="form-group">
    <label>Primary Button Text</label>
    <input type="text" name="content[primary_text]" class="form-control" value="{{ $section->content['primary_text'] ?? 'Start Free Trial' }}">
</div>
<div class="form-group">
    <label>Primary Button Link</label>
    <input type="text" name="content[primary_link]" class="form-control" value="{{ $section->content['primary_link'] ?? '/register' }}" placeholder="/register">
</div>
<div class="form-group">
    <label>Secondary Button Text <small class="text-muted">(empty = hidden)</small></label>
    <input type="text" name="content[secondary_text]" class="form-control" value="{{ $section->content['secondary_text'] ?? '' }}" placeholder="e.g. Talk to Us">
</div>
<div class="form-group">
    <label>Secondary Button Link</label>
    <input type="text" name="content[secondary_link]" class="form-control" value="{{ $section->content['secondary_link'] ?? '/#contact' }}" placeholder="/#contact">
</div>
