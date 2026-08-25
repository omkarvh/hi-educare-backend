@extends('adminlte::page')

@section('title', 'Module Management')

@section('content_header')
<div class="d-flex flex-wrap align-items-center justify-content-between tpl-page-head">
    <div>
        <h3 class="mb-0">Module Management</h3>
        <small class="text-muted">Enable or disable features for your school</small>
    </div>
    <button type="submit" form="modulesForm" class="btn tpl-btn-primary">
        <i class="fas fa-save mr-1"></i> Save Configuration
    </button>
</div>
@stop

@section('content')
@include('school.partials._alerts')

<div class="row">
    <div class="col-lg-8 mb-3">
        <form action="{{ route('school.modules.update') }}" method="POST" id="modulesForm">
            @csrf
            @method('PUT')

            <div class="tpl-banner mb-3">
                <i class="fas fa-info-circle"></i> Disable modules that your school doesn't use to keep the side menu clean.
            </div>

            <div class="mod-grid">
                @foreach($modules as $key => $module)
                @php
                    $isDisabled = in_array($key, $disabledModules);
                    $inPlan = in_array($key, $planFeatures);
                    $isRestricted = in_array($key, $restrictedModules);
                @endphp
                <div class="tpl-card mod-card">
                    <div class="mod-card-top">
                        <div class="tpl-ico"><i class="{{ $module['icon'] }}"></i></div>
                        <div class="mod-name">{{ $module['name'] }}</div>
                    </div>

                    @if($module['is_core'])
                        <div><span class="tpl-chip is-green"><i class="fas fa-check-circle mr-1"></i>Core Module</span></div>
                        <div class="mod-note">This is an essential system component and cannot be disabled.</div>
                    @elseif($isRestricted)
                        <div><span class="tpl-chip is-red"><i class="fas fa-ban mr-1"></i>Restricted by Admin</span></div>
                        <div class="mod-note">This module has been disabled by the system administrator.</div>
                        <div class="mod-toggle">
                            <label class="tpl-switch">
                                <input type="checkbox" disabled>
                                <span class="slider"></span>
                            </label>
                            <span class="mod-state">Disabled</span>
                        </div>
                    @elseif(!$inPlan)
                        <div><span class="tpl-chip is-amber"><i class="fas fa-lock mr-1"></i>Not in Plan</span></div>
                        <div class="mod-note">Please upgrade your subscription to enable this feature.</div>
                    @else
                        <div class="mod-toggle">
                            <label class="tpl-switch">
                                <input type="checkbox" id="switch_{{ $key }}" name="enabled_modules[]" value="{{ $key }}" {{ !$isDisabled ? 'checked' : '' }}>
                                <span class="slider"></span>
                            </label>
                            <span class="mod-state">{{ !$isDisabled ? 'Active' : 'Disabled' }}</span>
                        </div>
                    @endif
                </div>
                @endforeach
            </div>

            <div class="mt-3">
                <button type="submit" class="btn tpl-btn-primary">
                    <i class="fas fa-save mr-1"></i> Save Configuration
                </button>
            </div>
        </form>

        {{-- Parent app visibility -------------------------------------------------
             A separate form on purpose: this one writes parent_hidden_features only.
             The form above owns disabled_modules, which is school-wide and also
             drives the staff sidebar. --}}
        <form action="{{ route('school.modules.parent-visibility.update') }}" method="POST" id="parentVisibilityForm" class="mt-4">
            @csrf
            @method('PUT')

            <div class="tpl-card no-hover mb-3">
                <div class="tpl-card-head">
                    <h5 class="tpl-card-title"><i class="fas fa-mobile-alt"></i> Parent App Visibility</h5>
                </div>
                <div class="tpl-card-body">
                    <div class="tpl-banner mb-3">
                        <i class="fas fa-info-circle"></i>
                        Switch off anything you don't want <strong>parents</strong> to see. Your staff keep full access &mdash; this does not disable the module.
                    </div>

                    <div class="mod-grid">
                        @foreach($parentGatedKeys as $key)
                            @php
                                $module = $modules[$key] ?? null;
                                $inPlan = in_array($key, $planFeatures);
                                $isRestricted = in_array($key, $restrictedModules);
                                $isDisabled = in_array($key, $disabledModules);
                                $available = $module && $inPlan && !$isRestricted && !$isDisabled;
                                $isHidden = in_array($key, $parentHidden);
                            @endphp
                            @continue(!$module)

                            <div class="tpl-card mod-card {{ $available ? '' : 'pv-unavailable' }}">
                                <div class="mod-card-top">
                                    <div class="tpl-ico"><i class="{{ $module['icon'] }}"></i></div>
                                    <div class="mod-name">{{ $module['name'] }}</div>
                                </div>

                                @if(!$inPlan)
                                    <div><span class="tpl-chip is-amber"><i class="fas fa-lock mr-1"></i>Not in Plan</span></div>
                                @elseif($isRestricted)
                                    <div><span class="tpl-chip is-red"><i class="fas fa-ban mr-1"></i>Restricted by Admin</span></div>
                                @elseif($isDisabled)
                                    <div><span class="tpl-chip is-red"><i class="fas fa-power-off mr-1"></i>Module Off</span></div>
                                    <div class="mod-note">Switched off for the whole school above, so parents can't see it either.</div>
                                @else
                                    <div class="mod-toggle">
                                        <label class="tpl-switch">
                                            <input type="checkbox"
                                                   name="parent_visible_modules[]"
                                                   value="{{ $key }}"
                                                   {{ !$isHidden ? 'checked' : '' }}>
                                            <span class="slider"></span>
                                        </label>
                                        <span class="mod-state">{{ $isHidden ? 'Hidden from parents' : 'Visible to parents' }}</span>
                                    </div>
                                @endif
                            </div>
                        @endforeach
                    </div>

                    <div class="mt-3">
                        <button type="submit" class="btn tpl-btn-primary">
                            <i class="fas fa-save mr-1"></i> Save Parent Visibility
                        </button>
                    </div>
                </div>
            </div>
        </form>
    </div>

    <div class="col-lg-4">
        <div class="tpl-card no-hover">
            <div class="tpl-card-head">
                <h5 class="tpl-card-title"><i class="fas fa-info-circle"></i> Help &amp; Guidance</h5>
            </div>
            <div class="tpl-card-body">
                <div class="mod-help-block">
                    <div class="mod-help-title">Why disable modules?</div>
                    <p class="mod-help-text">Disabling unused modules keeps your sidebar clean and improves the focus of your staff. You can re-enable them at any time.</p>
                </div>
                <div class="mod-help-block">
                    <div class="mod-help-title">Impact on data</div>
                    <p class="mod-help-text">Disabling a module only hides the interface. Existing data remains safe in the database but will not be accessible until the module is re-enabled.</p>
                </div>
                <div class="mod-help-block">
                    <div class="mod-help-title">Subscription impact</div>
                    <p class="mod-help-text">Modules marked as "Not in Plan" are restricted based on your current subscription. Contact support to upgrade your plan.</p>
                </div>
                <div class="mod-help-block mb-0">
                    <div class="mod-help-title">Staff vs parents</div>
                    <p class="mod-help-text mb-0">Switching a module off above removes it for <strong>everyone</strong>, staff included. To keep a module for your team but hide it from families, leave it on and use <strong>Parent App Visibility</strong> instead.</p>
                </div>
            </div>
        </div>
    </div>
</div>
@stop

@section('css')
<style>
    /* Layout only — all colors come from the global tpl theme (css/tpl-theme.css). */
    .mod-grid {
        display: grid;
        grid-template-columns: repeat(auto-fill, minmax(min(100%, 240px), 1fr));
        gap: 12px;
    }
    .mod-card { padding: 14px; }
    .mod-card-top { display: flex; align-items: center; gap: 10px; margin-bottom: 10px; }
    .mod-name { font-weight: 700; color: var(--tpl-text); font-size: .95rem; min-width: 0; }
    .mod-note { font-size: .78rem; color: var(--tpl-text-3); margin-top: 6px; line-height: 1.45; }
    .mod-toggle { display: flex; align-items: center; gap: 8px; margin-top: 10px; }
    .mod-state { font-size: .8rem; font-weight: 600; color: var(--tpl-text-2); }
    .mod-help-block { margin-bottom: 16px; }
    .mod-help-title { font-weight: 700; font-size: .85rem; color: var(--tpl-text); margin-bottom: 4px; }
    .mod-help-text { font-size: .8rem; color: var(--tpl-text-3); line-height: 1.5; margin-bottom: 0; }
    /* Parent-visibility cards for modules the school can't currently expose read as
       context, not as choices. */
    .pv-unavailable { opacity: .55; }
</style>
@stop

@section('js')
<script>
    document.addEventListener('DOMContentLoaded', function () {
        document.querySelectorAll('.mod-toggle input[type="checkbox"]:not(:disabled)').forEach(function (cb) {
            cb.addEventListener('change', function () {
                var state = this.closest('.mod-toggle').querySelector('.mod-state');
                if (state) state.textContent = this.checked ? 'Active' : 'Disabled';
            });
        });
    });
</script>
@stop
