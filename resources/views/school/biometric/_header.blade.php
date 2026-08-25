{{--
    Biometric module header — title + tab bar, shared by every page in the
    module so its four pages read as one product rather than four screens.

    Expects $activeTab: devices | logs | monitoring | agent
    Optional $headerActions: rendered right of the title (the Devices page keeps
    its Integration Guide / Add Device buttons there).
--}}
<style>
    .bmh-title-area { margin-bottom: 18px; }
    .bmh-title-area h3 { font-weight: 700; color: var(--tpl-text); font-size: 1.5rem; margin-bottom: 2px; }
    .bmh-title-area p { color: var(--tpl-text-3); font-size: .9rem; margin-bottom: 0; }
    .bmh-tabs {
        display: flex; flex-wrap: wrap; align-items: stretch; gap: 0 20px;
        border-bottom: 1px solid var(--tpl-border); margin-bottom: 22px;
    }
    .bmh-tab {
        padding: 10px 4px; color: var(--tpl-text-3); font-weight: 500; font-size: .9rem;
        text-decoration: none; position: relative; display: flex; align-items: center; white-space: nowrap;
    }
    .bmh-tab:hover { color: var(--tpl-primary); text-decoration: none; }
    .bmh-tab.active { color: var(--tpl-primary); font-weight: 600; }
    .bmh-tab.active::after {
        content: ''; position: absolute; bottom: -1px; left: 0; right: 0;
        height: 2px; background-color: var(--tpl-primary);
    }
</style>

<div class="d-flex flex-wrap align-items-center justify-content-between pt-4">
    <div class="bmh-title-area">
        <h3><i class="fas fa-fingerprint mr-2" style="color: var(--tpl-primary);"></i>Biometric Devices</h3>
        <p>Fingerprint, face and IP-camera hardware — connect, sync and monitor it from one place.</p>
    </div>
    @isset($headerActions)
        <div class="bm-head-actions">{!! $headerActions !!}</div>
    @endisset
</div>

<div class="bmh-tabs">
    <a href="{{ route('school.biometric.devices.index') }}" class="bmh-tab {{ ($activeTab ?? '') === 'devices' ? 'active' : '' }}">
        <i class="fas fa-microchip mr-1"></i> All Devices
    </a>
    <a href="{{ route('school.biometric.logs.index') }}" class="bmh-tab {{ ($activeTab ?? '') === 'logs' ? 'active' : '' }}">
        <i class="fas fa-clipboard-list mr-1"></i> Attendance Logs
    </a>
    @can('reports.view.student')
    {{-- The unified live feed (biometric + QR + manual) lives under Reports; it
         is the same subject as this module, so it is reachable from here too. --}}
    <a href="{{ route('school.reports.attendance.live-log.index', ['module' => 'biometric']) }}"
       class="bmh-tab {{ ($activeTab ?? '') === 'livelog' ? 'active' : '' }}">
        <i class="fas fa-satellite-dish mr-1"></i> Live Log
    </a>
    @endcan
    <a href="{{ route('school.biometric.monitoring_logs') }}" class="bmh-tab {{ ($activeTab ?? '') === 'monitoring' ? 'active' : '' }}">
        <i class="fas fa-shield-alt mr-1"></i> Face Monitoring
    </a>
    <a href="{{ route('school.biometric.logs.system') }}" class="bmh-tab {{ ($activeTab ?? '') === 'agent' ? 'active' : '' }}">
        <i class="fas fa-terminal mr-1"></i> Agent Logs
    </a>
</div>
