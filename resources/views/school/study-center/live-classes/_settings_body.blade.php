{{-- Provider settings cards — shared by the full page and the slide-in drawer.
     Requires: $catalog, $configured, $defaultKey, $globalJitsiConfigured

     NOTE: this partial is also fetched over AJAX into the drawer, so it must rely
     only on globally-available tpl-theme.css classes — no @section('css') here. --}}
<p class="text-muted mb-3" style="max-width: 70ch;">
    Choose how your live classes are hosted. Enable one or more providers, set a default, and
    provide any credentials the provider needs. Teachers pick from your enabled providers when
    scheduling a class.
</p>

<div class="row">
    @foreach($catalog as $provider)
        @php
            $key = $provider['key'];
            $schema = $provider['schema'];
            $conf = $configured[$key] ?? ['is_active' => false, 'is_default' => false, 'credentials' => []];
            $creds = $conf['credentials'];
            $fields = $schema['fields'] ?? [];
            $caps = $schema['capabilities'] ?? [];
            $attendance = $caps['auto_attendance'] ?? 'none';
            $isDefault = $conf['is_default'] || ($defaultKey === $key);
        @endphp
        <div class="col-lg-6 mb-3">
            <form action="{{ route('school.study-center.live-classes.settings.update') }}" method="POST" class="lcd-settings-form h-100">
                @csrf
                @method('PUT')
                <input type="hidden" name="provider_key" value="{{ $key }}">

                <div class="tpl-card no-hover tpl-form h-100 d-flex flex-column">
                    <div class="tpl-card-head">
                        <h5 class="tpl-card-title">
                            <i class="fas fa-video"></i>
                            {{ $schema['display_name'] ?? $provider['name'] }}
                            @if($isDefault && $conf['is_active'])
                                <span class="tpl-chip is-indigo">Default</span>
                            @endif
                        </h5>
                        <div class="d-flex align-items-center" style="gap:8px;">
                            <input type="hidden" name="is_active" value="0">
                            {{-- mb-0 needed: .tpl-form label outranks .tpl-switch's own margin reset. --}}
                            <label class="tpl-switch mb-0">
                                <input type="checkbox" id="active_{{ $key }}" name="is_active" value="1" {{ $conf['is_active'] ? 'checked' : '' }}>
                                <span class="slider"></span>
                            </label>
                            <label for="active_{{ $key }}" class="mb-0" style="cursor:pointer;">Enabled</label>
                        </div>
                    </div>

                    <div class="tpl-card-body flex-grow-1">
                        <div class="tpl-card-chips mb-3">
                            <span class="tpl-chip is-muted">
                                <i class="fas fa-sign-in-alt mr-1"></i>{{ ucfirst($schema['flow'] ?? 'embedded') }}
                            </span>
                            @if($attendance === 'none')
                                <span class="tpl-chip is-amber"><i class="fas fa-user-clock mr-1"></i>Manual attendance</span>
                            @else
                                <span class="tpl-chip is-green"><i class="fas fa-user-check mr-1"></i>Auto attendance ({{ $attendance }})</span>
                            @endif
                            @if(($caps['recordings'] ?? 'none') !== 'none')
                                <span class="tpl-chip is-blue"><i class="fas fa-circle mr-1"></i>Recordings: {{ $caps['recordings'] }}</span>
                            @endif
                        </div>

                        @if($key === 'jitsi' && empty($creds['app_id']) && !$globalJitsiConfigured)
                            <div class="tpl-banner is-warning mb-3">
                                <i class="fas fa-exclamation-triangle"></i>
                                Using the shared public Jitsi server (sign-in required, limited). Add a domain &amp; JaaS keys below for reliable rooms.
                            </div>
                        @endif

                        @if(!empty($schema['setup_steps']))
                            <ul class="tpl-tips mb-3">
                                @foreach($schema['setup_steps'] as $step)
                                    <li>{{ $step }}</li>
                                @endforeach
                            </ul>
                        @endif

                        @forelse($fields as $field)
                            @php
                                $fkey = $field['key'];
                                $type = $field['type'] ?? 'text';
                                $stored = $creds[$fkey] ?? '';
                                $isSecret = $type === 'password';
                            @endphp
                            <div class="form-group">
                                <label>{{ $field['label'] }}@if(!empty($field['required'])) <span class="text-danger">*</span>@endif</label>
                                <input type="{{ $isSecret ? 'password' : 'text' }}"
                                       name="credentials[{{ $fkey }}]"
                                       class="form-control"
                                       value="{{ $isSecret ? '' : $stored }}"
                                       autocomplete="off"
                                       placeholder="{{ $isSecret && $stored ? '•••••••• (saved — leave blank to keep)' : '' }}">
                                @if(!empty($field['help']))<small class="form-text text-muted">{{ $field['help'] }}</small>@endif
                            </div>
                        @empty
                            <span class="tpl-chip is-green"><i class="fas fa-check-circle mr-1"></i>No credentials required</span>
                        @endforelse

                        @if(!empty($schema['docs_url']))
                            <div class="mt-3">
                                <a href="{{ $schema['docs_url'] }}" target="_blank" rel="noopener" class="small">
                                    <i class="fas fa-external-link-alt mr-1"></i>Provider documentation
                                </a>
                            </div>
                        @endif
                    </div>

                    <div class="tpl-card-foot justify-content-between">
                        <div class="custom-control custom-checkbox">
                            <input type="hidden" name="is_default" value="0">
                            <input type="checkbox" class="custom-control-input" id="default_{{ $key }}" name="is_default" value="1" {{ $isDefault ? 'checked' : '' }}>
                            <label class="custom-control-label font-weight-normal" for="default_{{ $key }}">Set as default</label>
                        </div>
                        <button type="submit" class="btn tpl-btn-primary">
                            <i class="fas fa-save mr-1"></i> Save
                        </button>
                    </div>
                </div>
            </form>
        </div>
    @endforeach
</div>
