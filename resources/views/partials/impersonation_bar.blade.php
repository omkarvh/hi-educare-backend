@if(session()->has('impersonate_superadmin_id'))
{{-- Critical positioning CSS — MUST precede the markup. This partial is the
     first thing in <body>; without these rules the widget paints as plain
     in-flow content at the top of every page until the full <style> below
     is parsed. Values mirror the main block. --}}
<style>
    .imp-tab-widget{position:fixed;top:50%;left:0;transform:translateY(-50%);z-index:99999;}
    .imp-tab-panel{position:absolute;top:50%;left:0;transform:translateY(-50%) translateX(-100%);opacity:0;pointer-events:none;overflow:hidden;}
</style>

{{-- Left-edge Arrow Tab: Support Mode --}}
<div class="imp-tab-widget" id="impTabWidget">
    {{-- Collapsed: Arrow tab on left edge --}}
    <button type="button" class="imp-tab-trigger" id="impTabToggle" title="Support Mode">
        <i class="fas fa-chevron-right imp-tab-arrow"></i>
        <span class="imp-tab-label">SUPPORT</span>
        <span class="imp-tab-dot"></span>
    </button>

    {{-- Expanded: Slide-out panel --}}
    <div class="imp-tab-panel" id="impTabPanel">
        <div class="imp-tab-panel-head">
            <div class="imp-tab-head-left">
                <span class="imp-tab-badge">
                    <i class="fas fa-user-shield"></i>
                    SUPPORT MODE
                </span>
            </div>
            <button type="button" class="imp-tab-collapse" id="impTabClose" title="Collapse">
                <i class="fas fa-chevron-left"></i>
            </button>
        </div>
        <div class="imp-tab-panel-body">
            <div class="imp-tab-row">
                <i class="fas fa-user-circle"></i>
                <span>{{ auth()->user()->name }}</span>
            </div>
            <div class="imp-tab-row">
                <i class="fas fa-school"></i>
                <span>{{ auth()->user()->school->name ?? 'School Admin' }}</span>
            </div>
        </div>
        <form action="{{ route('stop-impersonation') }}" method="POST" class="imp-tab-panel-foot">
            @csrf
            <button type="submit" class="imp-tab-back-btn">
                <i class="fas fa-arrow-left"></i>
                Back to Super Admin
            </button>
        </form>
    </div>
</div>

<style>
    .imp-tab-widget {
        position: fixed;
        top: 50%;
        left: 0;
        transform: translateY(-50%);
        z-index: 99999;
        font-family: 'Inter', -apple-system, BlinkMacSystemFont, sans-serif;
        display: flex;
        align-items: center;
    }

    /* ── Arrow Tab (collapsed) ── */
    .imp-tab-trigger {
        position: relative;
        display: flex;
        flex-direction: column;
        align-items: center;
        gap: 4px;
        background: linear-gradient(180deg, #d97706 0%, #b45309 100%);
        color: #fff;
        border: none;
        border-radius: 0 8px 8px 0;
        padding: 10px 6px 10px 5px;
        cursor: pointer;
        box-shadow: 3px 0 12px rgba(0,0,0,0.2), inset -1px 0 0 rgba(255,255,255,0.1);
        transition: padding 0.2s ease, background 0.2s ease, box-shadow 0.2s ease;
        writing-mode: vertical-lr;
        text-orientation: mixed;
    }

    .imp-tab-trigger:hover {
        padding-right: 10px;
        background: linear-gradient(180deg, #f59e0b 0%, #d97706 100%);
        box-shadow: 4px 0 18px rgba(245, 158, 11, 0.35);
    }

    .imp-tab-arrow {
        font-size: 10px;
        writing-mode: horizontal-tb;
        animation: imp-arrow-nudge 2s ease-in-out infinite;
    }

    @keyframes imp-arrow-nudge {
        0%, 100% { transform: translateX(0); }
        50% { transform: translateX(3px); }
    }

    .imp-tab-label {
        font-size: 9px;
        font-weight: 800;
        letter-spacing: 2px;
        text-transform: uppercase;
    }

    .imp-tab-dot {
        width: 6px;
        height: 6px;
        border-radius: 50%;
        background: #34d399;
        box-shadow: 0 0 6px rgba(52, 211, 153, 0.6);
        writing-mode: horizontal-tb;
    }

    /* ── Slide-out Panel ── */
    .imp-tab-panel {
        position: absolute;
        top: 50%;
        left: 0;
        transform: translateY(-50%) translateX(-100%);
        width: 260px;
        background: #111827;
        border-radius: 0 12px 12px 0;
        box-shadow: 6px 0 30px rgba(0,0,0,0.35), 0 0 0 1px rgba(255,255,255,0.05);
        overflow: hidden;
        opacity: 0;
        pointer-events: none;
        transition: transform 0.3s cubic-bezier(0.4, 0, 0.2, 1), opacity 0.25s ease;
    }

    .imp-tab-widget.expanded .imp-tab-panel {
        transform: translateY(-50%) translateX(0);
        opacity: 1;
        pointer-events: all;
    }

    .imp-tab-widget.expanded .imp-tab-trigger {
        opacity: 0;
        pointer-events: none;
        transition: opacity 0.15s ease;
    }

    /* Panel Header */
    .imp-tab-panel-head {
        display: flex;
        align-items: center;
        justify-content: space-between;
        padding: 12px 12px 10px;
        border-bottom: 1px solid rgba(255,255,255,0.06);
    }

    .imp-tab-head-left {
        display: flex;
        align-items: center;
    }

    .imp-tab-badge {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        background: linear-gradient(135deg, #f59e0b 0%, #d97706 100%);
        color: #fff;
        font-size: 10px;
        font-weight: 700;
        letter-spacing: 1px;
        padding: 4px 10px;
        border-radius: 6px;
    }

    .imp-tab-badge i {
        font-size: 11px;
    }

    .imp-tab-collapse {
        background: rgba(255,255,255,0.07);
        border: none;
        color: rgba(255,255,255,0.45);
        width: 26px;
        height: 26px;
        border-radius: 6px;
        cursor: pointer;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 11px;
        transition: background 0.15s, color 0.15s;
    }

    .imp-tab-collapse:hover {
        background: rgba(255,255,255,0.12);
        color: #fff;
    }

    /* Panel Body */
    .imp-tab-panel-body {
        padding: 12px;
    }

    .imp-tab-row {
        display: flex;
        align-items: center;
        gap: 8px;
        color: rgba(255,255,255,0.8);
        font-size: 12.5px;
        font-weight: 500;
        padding: 4px 0;
    }

    .imp-tab-row i {
        color: rgba(255,255,255,0.3);
        font-size: 13px;
        width: 16px;
        text-align: center;
        flex-shrink: 0;
    }

    .imp-tab-row span {
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
    }

    /* Panel Footer */
    .imp-tab-panel-foot {
        padding: 6px 12px 12px;
        margin: 0;
    }

    .imp-tab-back-btn {
        width: 100%;
        display: flex;
        align-items: center;
        justify-content: center;
        gap: 7px;
        background: linear-gradient(135deg, #f59e0b 0%, #d97706 100%);
        color: #fff;
        border: none;
        border-radius: 7px;
        padding: 8px 12px;
        font-size: 12.5px;
        font-weight: 600;
        cursor: pointer;
        transition: filter 0.2s, transform 0.1s;
        box-shadow: 0 2px 8px rgba(245, 158, 11, 0.25);
    }

    .imp-tab-back-btn:hover {
        filter: brightness(1.12);
    }

    .imp-tab-back-btn:active {
        transform: scale(0.97);
    }

    /* Mobile */
    @media (max-width: 768px) {
        .imp-tab-panel {
            width: 230px;
        }
    }
</style>

<script>
document.addEventListener('DOMContentLoaded', function() {
    var widget = document.getElementById('impTabWidget');
    var toggleBtn = document.getElementById('impTabToggle');
    var closeBtn = document.getElementById('impTabClose');

    toggleBtn.addEventListener('click', function() {
        widget.classList.add('expanded');
    });

    closeBtn.addEventListener('click', function() {
        widget.classList.remove('expanded');
    });

    document.addEventListener('click', function(e) {
        if (!widget.contains(e.target)) {
            widget.classList.remove('expanded');
        }
    });
});
</script>
@endif