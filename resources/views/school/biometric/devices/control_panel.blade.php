@extends('adminlte::page')

@section('title', 'Device Control Panel - ' . $device->name)

@section('content_header')
    <div class="d-flex justify-content-between align-items-center">
        <h1 class="mb-0">
            <i class="fas fa-satellite-dish text-warning mr-2"></i> {{ $device->name }}
            @php $protoLabels = ['iclock' => 'ADMS · iclock', 'json_push' => 'JSON Webhook', 'agent' => 'Local Agent', 'camera' => 'IP Camera']; @endphp
            <span class="badge badge-info align-middle" style="font-size:.6em;vertical-align:middle;">{{ $protoLabels[$device->effective_protocol] ?? ucfirst($device->effective_protocol) }}</span>
        </h1>
        <div>
            <a href="{{ route('school.biometric.devices.edit', $device->id) }}" class="btn btn-warning btn-sm mr-1">
                <i class="fas fa-edit mr-1"></i> Edit
            </a>
            <a href="{{ route('school.biometric.devices.index') }}" class="btn btn-default btn-sm">
                <i class="fas fa-arrow-left mr-1"></i> All Devices
            </a>
        </div>
    </div>
@stop

@section('content')

    @if($device->push_mode === 'agent')
        @include('school.biometric.devices.partials.mode_agent')
    @elseif($device->push_mode === 'push')
        @include('school.biometric.devices.partials.mode_push')
    @elseif($device->push_mode === 'camera')
        @include('school.biometric.devices.partials.mode_ip_camera')
    @else
        <div class="alert alert-warning">
            <i class="fas fa-exclamation-triangle"></i> Unknown push mode configured for this device.
        </div>
    @endif

@stop

@section('js')
<script>
    $(document).ready(function() {
        @if($device->push_mode === 'agent')
        setInterval(function() { refreshLogs(); }, 5000);
        $('#refreshLogBtn').click(function() { refreshLogs(); });
        function refreshLogs() {
            $.get("{{ route('school.biometric.devices.control_panel_logs', $device->id) }}", function(data) {
                $('#logContainer').html(data);
            });
        }
        @endif
    });

    function copyToClipboard(elementId) {
        var el = document.getElementById(elementId);
        el.select();
        el.setSelectionRange(0, 99999);
        navigator.clipboard.writeText(el.value).then(function() {
            toastr.success('Copied to clipboard!');
        });
    }

    function selectDevice(element, deviceId) {
        // Remove active class from all brands
        document.querySelectorAll('.device-brand').forEach(el => el.classList.remove('active'));
        // Add active class to clicked brand
        element.classList.add('active');
        
        // Hide all config panels
        document.querySelectorAll('.device-config-panel').forEach(el => el.classList.remove('show'));
        // Show selected config panel
        const panel = document.getElementById('config-' + deviceId);
        if(panel) panel.classList.add('show');
    }
</script>
@stop

@section('css')
<style>
    /* Agent Mode Buttons */
    .btn-app {
        height: 80px;
        font-size: 14px;
        padding: 15px 5px;
        color: white !important;
        border: none;
        box-shadow: 0 2px 5px rgba(0,0,0,0.2);
    }
    .btn-app i {
        font-size: 24px;
        display: block;
        margin-bottom: 5px;
    }
    .bg-black { background-color: #1e1e1e !important; color: #00ff00; }

    /* ═══════════════════════════════════════════ */
    /* Premium Push Integration UI                 */
    /* ═══════════════════════════════════════════ */
    .premium-push-wrapper {
        font-family: 'Inter', -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, "Helvetica Neue", Arial, sans-serif;
        color: #1f2937;
    }
    .premium-push-wrapper .text-muted { color: #6b7280 !important; }
    
    /* Status Cards */
    .status-cards-row {
        display: flex;
        gap: 1.5rem;
        margin-bottom: 2rem;
        flex-wrap: wrap;
        align-items: stretch; /* Ensures all cards stretch to the same height */
    }
    .status-card {
        background: #ffffff;
        border: 1px solid var(--tpl-border);
        border-radius: 0.75rem;
        padding: 1.25rem 1.5rem;
        flex: 1;
        min-width: 200px;
        box-shadow: 0 1px 2px 0 rgba(0, 0, 0, 0.05);
        border-left: 4px solid #9ca3af;
        opacity: 0.75;
        transition: all 0.3s ease;
        display: flex;
        flex-direction: column;
        justify-content: space-between;
    }
    .status-card:hover {
        opacity: 1;
        transform: translateY(-4px);
        box-shadow: 0 12px 20px -5px rgba(0, 0, 0, 0.08);
    }
    .status-card.offline { border-left-color: #ef4444; }
    .status-card.online { border-left-color: #10b981; }
    .status-card.info { border-left-color: #3b82f6; }
    
    .status-label {
        font-size: 0.75rem;
        font-weight: 600;
        text-transform: uppercase;
        color: #6b7280;
        letter-spacing: 0.05em;
        display: flex;
        align-items: center;
        gap: 0.5rem;
        margin-bottom: 0.5rem;
    }
    .status-value {
        font-size: 1.125rem;
        font-weight: 700;
        color: #111827;
        word-break: break-all;
    }

    .status-badge {
        display: inline-flex;
        align-items: center;
        padding: 0.25rem 0.75rem;
        border-radius: 9999px;
        font-size: 0.875rem;
        font-weight: 600;
        width: fit-content;
    }
    .status-badge.offline { background: #fee2e2; color: #b91c1c; }
    .status-badge.online { background: #d1fae5; color: #047857; }
    .status-badge .dot {
        width: 8px; height: 8px; border-radius: 50%; margin-right: 8px;
    }
    .status-badge.offline .dot { background: #ef4444; }
    .status-badge.online .dot { background: #10b981; }

    /* Step Cards */
    .step-card {
        background: #ffffff;
        border: 1px solid var(--tpl-border);
        border-radius: 0.75rem;
        padding: 2rem;
        margin-bottom: 1.5rem;
        box-shadow: 0 1px 3px 0 rgba(0, 0, 0, 0.1), 0 1px 2px 0 rgba(0, 0, 0, 0.06);
    }
    .step-header {
        display: flex;
        align-items: center;
        gap: 1rem;
        margin-bottom: 1rem;
    }
    .step-number {
        background: #3b82f6;
        color: white;
        width: 32px;
        height: 32px;
        display: flex;
        align-items: center;
        justify-content: center;
        border-radius: 0.5rem;
        font-weight: 600;
        font-size: 1rem;
    }
    .step-title {
        font-size: 1.25rem;
        font-weight: 700;
        margin: 0;
        color: #111827;
    }
    .step-description {
        color: #6b7280;
        font-size: 0.95rem;
        margin-bottom: 1.5rem;
    }

    /* Endpoint Bar */
    .endpoint-bar {
        background: #111827;
        border-radius: 0.5rem;
        padding: 0.5rem 0.5rem 0.5rem 1rem;
        display: flex;
        align-items: center;
        gap: 1rem;
    }
    .endpoint-method {
        background: #10b981;
        color: white;
        padding: 0.25rem 0.75rem;
        border-radius: 0.375rem;
        font-weight: 700;
        font-size: 0.875rem;
        letter-spacing: 0.05em;
    }
    .endpoint-url {
        color: #e5e7eb;
        font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace;
        font-size: 0.9rem;
        flex-grow: 1;
        background: transparent;
        border: none;
        outline: none;
    }
    .endpoint-copy {
        background: rgba(255,255,255,0.1);
        border: 1px solid rgba(255,255,255,0.2);
        color: white;
        padding: 0.5rem 1rem;
        border-radius: 0.375rem;
        font-size: 0.875rem;
        font-weight: 500;
        cursor: pointer;
        transition: background 0.2s;
    }
    .endpoint-copy:hover { background: rgba(255,255,255,0.2); }

    /* Auth Cards */
    .auth-cards-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
        gap: 1.5rem;
    }
    .auth-card {
        border: 1px solid var(--tpl-border);
        border-radius: 0.75rem;
        padding: 1.5rem;
        position: relative;
        background: #f9fafb;
    }
    .auth-card.recommended {
        background: #eff6ff;
        border-color: #bfdbfe;
    }
    .auth-card.recommended .auth-title { color: #1e3a8a; }
    .auth-badge {
        position: absolute;
        top: 0;
        right: 1.5rem;
        transform: translateY(-50%);
        background: #3b82f6;
        color: white;
        font-size: 0.7rem;
        font-weight: 700;
        padding: 0.25rem 0.75rem;
        border-radius: 0.25rem;
        letter-spacing: 0.05em;
    }
    .auth-title {
        font-weight: 700;
        font-size: 1.1rem;
        margin-bottom: 0.5rem;
        color: #111827;
    }
    .auth-desc {
        font-size: 0.875rem;
        color: #6b7280;
        margin-bottom: 1.25rem;
    }
    .code-block-dark {
        background: #1f2937;
        color: #10b981;
        padding: 1rem;
        border-radius: 0.5rem;
        font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace;
        font-size: 0.85rem;
        word-break: break-all;
    }
    .code-block-dark .key { color: #60a5fa; }
    .code-block-dark .string { color: #34d399; }
    .code-block-dark .punct { color: #9ca3af; }
    .auth-hint {
        font-size: 0.8rem;
        color: #9ca3af;
        margin-top: 1rem;
        display: flex;
        gap: 0.5rem;
        align-items: flex-start;
    }

    /* Tabs */
    .custom-tabs {
        display: flex;
        border-bottom: 1px solid var(--tpl-border);
        margin-bottom: 2rem;
        gap: 2rem;
    }
    .custom-tab {
        padding: 1rem 0;
        font-weight: 600;
        color: #6b7280;
        border-bottom: 2px solid transparent;
        border-radius: 0;
        background: transparent !important;
    }
    .custom-tab:hover {
        border-bottom-color: #d1d5db;
        color: #374151;
    }
    .custom-tab.active {
        color: #2563eb !important;
        border-bottom-color: #2563eb !important;
    }
    .custom-tab .badge {
        background: #dbeafe;
        color: #2563eb;
        font-size: 0.7rem;
        padding: 0.2rem 0.5rem;
        border-radius: 0.25rem;
    }

    /* Payload Grid */
    .payload-grid {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 2rem;
    }
    .payload-section-title {
        font-size: 0.8rem;
        font-weight: 700;
        color: #6b7280;
        text-transform: uppercase;
        letter-spacing: 0.05em;
        margin-bottom: 1rem;
    }
    .field-ref-list {
        display: flex;
        flex-direction: column;
        gap: 1.25rem;
    }
    .field-ref-item {
        display: flex;
        justify-content: space-between;
        border-bottom: 1px solid #f3f4f6;
        padding-bottom: 0.75rem;
    }
    .field-ref-name {
        font-weight: 600;
        color: #3b82f6;
        font-family: ui-monospace, SFMono-Regular, monospace;
        font-size: 0.9rem;
        margin-bottom: 0.25rem;
    }
    .field-ref-desc {
        color: #6b7280;
        font-size: 0.85rem;
    }
    .field-ref-type {
        color: #9ca3af;
        font-size: 0.85rem;
    }

    /* Flow Diagram */
    .flow-container {
        display: flex;
        align-items: center;
        justify-content: center;
        gap: 1.5rem;
        margin: 3rem 0;
        flex-wrap: wrap;
    }
    .flow-node {
        display: flex;
        flex-direction: column;
        align-items: center;
        gap: 1rem;
        width: 140px;
        cursor: pointer;
    }
    .flow-icon-box {
        width: 72px;
        height: 72px;
        border-radius: 1rem;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 2rem;
        box-shadow: 0 10px 15px -3px rgba(0,0,0,0.1), 0 4px 6px -2px rgba(0,0,0,0.05);
        transition: all 0.4s cubic-bezier(0.34, 1.56, 0.64, 1);
    }
    .flow-node:hover .flow-icon-box {
        transform: translateY(-8px) scale(1.05);
        box-shadow: 0 20px 25px -5px rgba(0,0,0,0.15), 0 8px 10px -6px rgba(0,0,0,0.1);
    }
    .flow-icon-box i {
        transition: transform 0.3s ease;
    }
    .flow-node:hover .flow-icon-box i {
        transform: scale(1.15) rotate(5deg);
    }
    .flow-icon-box.yellow { background: linear-gradient(135deg, #fef3c7, #fde68a); color: #d97706; }
    .flow-icon-box.blue { background: linear-gradient(135deg, var(--tpl-primary-soft), var(--tpl-primary-border)); color: var(--tpl-primary); }
    .flow-icon-box.green { background: linear-gradient(135deg, #d1fae5, #a7f3d0); color: #059669; }
    .flow-icon-box.purple { background: linear-gradient(135deg, #f3e8ff, #e9d5ff); color: #9333ea; }
    
    .flow-label {
        font-weight: 700;
        font-size: 0.9rem;
        color: #111827;
        text-align: center;
        transition: color 0.3s ease;
    }
    .flow-node:hover .flow-label {
        color: #3b82f6;
    }
    .flow-arrow {
        color: #9ca3af;
        font-size: 1.5rem;
    }

    .flow-details-grid {
        display: grid;
        grid-template-columns: repeat(3, 1fr);
        gap: 2rem;
        margin-top: 2rem;
        padding-top: 2rem;
        border-top: 1px solid #f3f4f6;
    }
    .flow-detail-item {
        display: flex;
        gap: 1rem;
    }
    .flow-detail-icon {
        width: 40px;
        height: 40px;
        border-radius: 0.5rem;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 1.25rem;
        flex-shrink: 0;
    }
    .flow-detail-icon.blue { background: #eff6ff; color: #3b82f6; }
    .flow-detail-icon.purple { background: #f5f3ff; color: #8b5cf6; }
    .flow-detail-icon.green { background: #f0fdf4; color: #10b981; }

    .flow-detail-title {
        font-weight: 700;
        font-size: 0.95rem;
        color: #111827;
        margin-bottom: 0.25rem;
    }
    .flow-detail-desc {
        font-size: 0.85rem;
        color: #6b7280;
        line-height: 1.5;
    }

    /* Responsive adjustments */
    @media (max-width: 1024px) {
        .payload-grid { grid-template-columns: 1fr; }
        .flow-details-grid { grid-template-columns: 1fr; }
    }
    @media (max-width: 768px) {
        .auth-cards-grid { grid-template-columns: 1fr; }
        .flow-container { flex-direction: column; }
        .flow-arrow { transform: rotate(90deg); }
        .devices-grid { grid-template-columns: repeat(2, 1fr); }
    }

    /* ═══════════════════════════════════════════ */
    /* Supported Devices Banner UI                 */
    /* ═══════════════════════════════════════════ */
    .devices-banner {
        background: linear-gradient(135deg, #1e3a8a 0%, #3730a3 100%);
        border-radius: 0.75rem;
        padding: 2rem;
        color: white;
        margin-bottom: 2rem;
        position: relative;
        overflow: hidden;
    }
    .devices-banner::before {
        content: "";
        position: absolute;
        top: -50%;
        right: -10%;
        width: 400px;
        height: 400px;
        background: rgba(255,255,255,0.03);
        border-radius: 50%;
    }
    .devices-banner-title {
        font-size: 1.25rem;
        font-weight: 700;
        margin-bottom: 0.5rem;
        display: flex;
        align-items: center;
        gap: 0.75rem;
    }
    .devices-banner-subtitle {
        color: rgba(255,255,255,0.8);
        font-size: 0.95rem;
        margin-bottom: 1.5rem;
        max-width: 600px;
    }
    .devices-grid {
        display: grid;
        grid-template-columns: repeat(auto-fill, minmax(140px, 1fr));
        gap: 1rem;
        position: relative;
        z-index: 1;
    }
    .device-brand {
        background: rgba(255,255,255,0.1);
        backdrop-filter: blur(10px);
        border: 1px solid rgba(255,255,255,0.2);
        border-radius: 10px;
        padding: 1.25rem 0.75rem;
        text-align: center;
        cursor: pointer;
        transition: all 0.3s ease;
        position: relative;
    }
    .device-brand:hover, .device-brand.active {
        background: rgba(255,255,255,0.2);
        border-color: rgba(255,255,255,0.4);
        transform: translateY(-3px);
        box-shadow: 0 10px 25px -5px rgba(0,0,0,0.2);
    }
    .device-brand.active {
        background: white;
        color: #111827;
    }
    .device-brand.active .brand-name {
        color: #111827;
        font-weight: 700;
    }
    .device-brand.active .brand-icon {
        transform: scale(1.1);
    }
    .brand-icon {
        font-size: 2rem;
        margin-bottom: 0.5rem;
        transition: transform 0.2s;
    }
    .brand-name {
        font-size: 0.875rem;
        font-weight: 600;
        color: white;
    }
    .brand-tag {
        position: absolute;
        top: -8px;
        right: -8px;
        background: #10b981;
        color: white;
        font-size: 0.65rem;
        font-weight: 700;
        padding: 0.25rem 0.5rem;
        border-radius: 999px;
        text-transform: uppercase;
        letter-spacing: 0.05em;
    }

    /* Device Config Panel */
    .device-config-panel {
        background: #eff6ff;
        border: 1px solid #bfdbfe;
        border-radius: 10px;
        padding: 1.5rem;
        margin-top: 1.5rem;
        display: none;
        animation: slideDown 0.3s ease;
    }
    .device-config-panel.show {
        display: block;
    }
    @keyframes slideDown {
        from { opacity: 0; transform: translateY(-10px); }
        to { opacity: 1; transform: translateY(0); }
    }
    .config-panel-title {
        font-weight: 700;
        color: #1e40af;
        margin-bottom: 1rem;
        display: flex;
        align-items: center;
        gap: 0.5rem;
    }
    .config-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
        gap: 1.5rem;
    }
    .config-item {
        background: white;
        padding: 1rem;
        border-radius: 8px;
        border: 1px solid #bfdbfe;
    }
    .config-label {
        font-size: 0.75rem;
        font-weight: 700;
        text-transform: uppercase;
        color: #6b7280;
        margin-bottom: 0.25rem;
        letter-spacing: 0.05em;
    }
    .config-value {
        font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace;
        font-size: 0.9rem;
        color: #1f2937;
        word-break: break-all;
    }
    .config-hint {
        font-size: 0.8125rem;
        color: #4b5563;
        line-height: 1.4;
    }

    /* ═══════════════════════════════════════════ */
    /* Virtual Physical Device UI                  */
    /* ═══════════════════════════════════════════ */
    .virtual-device-container {
        display: flex;
        justify-content: center;
        margin: 2rem 0;
    }
    .virtual-device {
        background: #2a2a2a;
        border-radius: 28px;
        padding: 35px 45px;
        box-shadow: 
            inset 0 0 15px rgba(255,255,255,0.1),
            0 25px 50px -12px rgba(0,0,0,0.5),
            0 0 0 4px #1a1a1a,
            0 0 0 6px #3a3a3a;
        width: 100%;
        max-width: 850px;
        position: relative;
        border: 1px solid #111;
    }
    .virtual-device::before {
        content: '';
        position: absolute;
        top: 0; left: 0; right: 0; bottom: 0;
        background-image: radial-gradient(#333 1.5px, transparent 1.5px);
        background-size: 6px 6px;
        opacity: 0.3;
        pointer-events: none;
        border-radius: 24px;
    }
    .device-screen {
        background: #000;
        border: 12px solid #111;
        border-radius: 8px;
        padding: 30px 40px;
        box-shadow: inset 0 0 30px rgba(0,0,0,0.9);
        position: relative;
        z-index: 2;
    }
    .device-screen::after {
        content: '';
        position: absolute;
        top: 0; left: 0; right: 0; bottom: 50%;
        background: linear-gradient(to bottom, rgba(255,255,255,0.03), transparent);
        pointer-events: none;
    }
    .device-grid {
        display: grid;
        grid-template-columns: repeat(4, 1fr);
        gap: 20px 15px;
    }
    .device-app-form {
        margin: 0;
    }
    .device-app {
        background: transparent;
        border: 2px solid transparent;
        color: white;
        display: flex;
        flex-direction: column;
        align-items: center;
        justify-content: center;
        padding: 10px 5px;
        cursor: pointer;
        transition: all 0.1s;
        width: 100%;
    }
    .device-app:hover {
        border-color: #10b981;
        background: rgba(16, 185, 129, 0.1);
    }
    .device-app-icon {
        font-size: 2.2rem;
        margin-bottom: 8px;
        filter: drop-shadow(0 4px 4px rgba(0,0,0,0.8));
    }
    .device-app-label {
        font-size: 0.75rem;
        font-weight: 600;
        font-family: Arial, sans-serif;
        text-shadow: 0 1px 2px #000;
        white-space: nowrap;
    }
    .device-keypad {
        display: flex;
        justify-content: center;
        gap: 30px;
        margin-top: 35px;
        position: relative;
        z-index: 2;
    }
    .device-key {
        background: linear-gradient(180deg, #3a3a3a 0%, #1a1a1a 100%);
        border: 1px solid #000;
        border-radius: 12px;
        color: #ddd;
        font-family: Arial, sans-serif;
        font-weight: bold;
        font-size: 0.9rem;
        padding: 10px 25px;
        box-shadow: 0 4px 0 #0a0a0a, 0 6px 15px rgba(0,0,0,0.5);
        cursor: pointer;
    }
    .device-key:active {
        transform: translateY(4px);
        box-shadow: 0 0 0 #0a0a0a, 0 2px 5px rgba(0,0,0,0.5);
    }

    /* ═══════════════════════════════════════════ */
    /* System Navigation Links                     */
    /* ═══════════════════════════════════════════ */
    .nav-action-btn {
        display: flex;
        align-items: center;
        justify-content: center;
        padding: 1.25rem;
        background: white;
        border-radius: 12px;
        font-weight: 600;
        font-size: 1.1rem;
        transition: all 0.3s ease;
        text-decoration: none !important;
        box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.05);
    }
    .nav-action-btn.mapping {
        border: 2px solid #e2e8f0;
        color: #64748b;
    }
    .nav-action-btn.mapping:hover {
        background: #eff6ff;
        border-color: #93c5fd;
        transform: translateY(-3px);
        box-shadow: 0 10px 15px -3px rgba(37, 99, 235, 0.1);
        color: #1d4ed8;
    }
    .nav-action-btn.logs {
        border: 2px solid #e2e8f0;
        color: #64748b;
    }
    .nav-action-btn.logs:hover {
        background: #ecfeff;
        border-color: #67e8f9;
        transform: translateY(-3px);
        box-shadow: 0 10px 15px -3px rgba(8, 145, 178, 0.1);
        color: #0e7490;
    }

</style>
@stop

