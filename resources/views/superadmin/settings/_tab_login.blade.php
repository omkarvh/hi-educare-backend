<form action="{{ route('superadmin.settings.update') }}" method="POST" enctype="multipart/form-data">
    @csrf
    <h5 class="section-header header-warning"><i class="fas fa-door-open"></i> Central Login Page Design</h5>

    <p class="text-muted text-sm mb-3">
        Choose the design of the <strong>main platform login page</strong> (the one on your primary domain).
        Schools with a custom domain keep their own per-school design, set in
        <a href="{{ route('superadmin.schools.index') }}">Schools &rarr; Edit &rarr; Login Design Style</a>.
    </p>

    @include('superadmin.partials._login_style_picker', [
        'name'     => 'platform_login_style',
        'selected' => $settings['platform_login_style'] ?? 'default',
    ])

    @include('superadmin.partials._custom_login_builder', [
        'fieldPrefix' => 'custom_login_config',
        'config'      => json_decode($settings['custom_login_config'] ?? '{}', true),
    ])

    <div class="tab-save-bar text-right mt-3">
        <button type="submit" class="btn btn-primary"><i class="fas fa-save mr-1"></i> Save Login Design</button>
    </div>
</form>
