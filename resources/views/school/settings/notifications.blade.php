@extends('adminlte::page')

@section('title', 'Notification Center')

{{-- Loads the Toastr plugin so the template-save success shows a toast instead
     of the raw browser alert() fallback. --}}
@section('plugins.Toastr', true)

@section('css')
<style>
/* ═══════════════════════════════════════════════════════════════════════════
   NOTIFICATION CENTER – Fully Scoped under .ncenter-page
   This ensures ZERO CSS leakage to other pages.
   ═══════════════════════════════════════════════════════════════════════════ */
.ncenter-page {
    --nc-primary: #1e3a5f;
    --nc-primary-light: #e8eef6;
    --nc-accent: #2563eb;
    --nc-accent-hover: #1d4ed8;
    --nc-success: #059669;
    --nc-success-bg: #ecfdf5;
    --nc-warning: #d97706;
    --nc-warning-bg: #fffbeb;
    --nc-danger: #dc2626;
    --nc-danger-bg: #fef2f2;
    --nc-info: #0891b2;
    --nc-info-bg: #ecfeff;
    --nc-gray-50: #f9fafb;
    --nc-gray-100: #f3f4f6;
    --nc-gray-200: #e5e7eb;
    --nc-gray-300: #d1d5db;
    --nc-gray-400: #9ca3af;
    --nc-gray-500: #6b7280;
    --nc-gray-600: #4b5563;
    --nc-gray-700: #374151;
    --nc-gray-800: #1f2937;
    --nc-radius: 12px;
    --nc-radius-sm: 8px;
    --nc-shadow: 0 1px 3px rgba(0,0,0,0.08), 0 1px 2px rgba(0,0,0,0.06);
    --nc-shadow-md: 0 4px 6px -1px rgba(0,0,0,0.1), 0 2px 4px -1px rgba(0,0,0,0.06);
    --nc-shadow-lg: 0 10px 15px -3px rgba(0,0,0,0.1), 0 4px 6px -2px rgba(0,0,0,0.05);
    --nc-transition: all 0.2s cubic-bezier(0.4, 0, 0.2, 1);
}

/* ── Page Header ───────────────────────────────────────────────────────── */
.ncenter-page .nc-page-header {
    display: flex;
    align-items: center;
    justify-content: space-between;
    flex-wrap: wrap;
    gap: 16px;
    margin-bottom: 24px;
}
.ncenter-page .nc-page-header-left {
    display: flex;
    align-items: center;
    gap: 16px;
}
.ncenter-page .nc-page-icon {
    width: 52px;
    height: 52px;
    border-radius: var(--nc-radius);
    background: linear-gradient(135deg, var(--nc-accent), #7c3aed);
    display: flex;
    align-items: center;
    justify-content: center;
    color: #fff;
    font-size: 22px;
    box-shadow: 0 4px 14px rgba(37, 99, 235, 0.35);
    flex-shrink: 0;
}
.ncenter-page .nc-page-title {
    font-size: 1.6rem;
    font-weight: 700;
    color: var(--nc-gray-800);
    margin: 0;
    line-height: 1.2;
}
.ncenter-page .nc-page-subtitle {
    font-size: 0.85rem;
    color: var(--nc-gray-500);
    margin: 2px 0 0;
}
.ncenter-page .nc-page-header-right {
    display: flex;
    align-items: center;
    gap: 10px;
    flex-wrap: wrap;
}
.ncenter-page .nc-search-box {
    position: relative;
}
.ncenter-page .nc-search-box input {
    border: 1px solid var(--nc-gray-300);
    border-radius: var(--nc-radius-sm);
    padding: 8px 14px 8px 36px;
    font-size: 0.85rem;
    width: 220px;
    transition: var(--nc-transition);
    background: #fff;
    color: var(--nc-gray-700);
}
.ncenter-page .nc-search-box input:focus {
    border-color: var(--nc-accent);
    box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.12);
    outline: none;
}
.ncenter-page .nc-search-box i {
    position: absolute;
    left: 12px;
    top: 50%;
    transform: translateY(-50%);
    color: var(--nc-gray-400);
    font-size: 14px;
}
.ncenter-page .nc-btn {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    padding: 8px 16px;
    border-radius: var(--nc-radius-sm);
    font-size: 0.85rem;
    font-weight: 600;
    border: 1px solid transparent;
    cursor: pointer;
    transition: var(--nc-transition);
    text-decoration: none;
    white-space: nowrap;
}
.ncenter-page .nc-btn-outline {
    background: #fff;
    border-color: var(--nc-gray-300);
    color: var(--nc-gray-700);
}
.ncenter-page .nc-btn-outline:hover {
    background: var(--nc-gray-50);
    border-color: var(--nc-gray-400);
    color: var(--nc-gray-800);
    text-decoration: none;
}
.ncenter-page .nc-btn-primary {
    background: var(--nc-accent);
    color: #fff;
    border-color: var(--nc-accent);
}
.ncenter-page .nc-btn-primary:hover {
    background: var(--nc-accent-hover);
    border-color: var(--nc-accent-hover);
    color: #fff;
    text-decoration: none;
}
.ncenter-page .nc-btn-success {
    background: var(--nc-success);
    color: #fff;
    border-color: var(--nc-success);
}
.ncenter-page .nc-btn-success:hover {
    background: #047857;
    border-color: #047857;
    color: #fff;
    text-decoration: none;
}

/* ── Stats Cards Row ──────────────────────────────────────────────────── */
.ncenter-page .nc-stats-row {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
    gap: 16px;
    margin-bottom: 24px;
}
.ncenter-page .nc-stat-card {
    background: #fff;
    border-radius: var(--nc-radius);
    padding: 20px;
    border: 1px solid var(--nc-gray-200);
    display: flex;
    align-items: center;
    gap: 16px;
    transition: var(--nc-transition);
    box-shadow: var(--nc-shadow);
}
.ncenter-page .nc-stat-card:hover {
    box-shadow: var(--nc-shadow-md);
    transform: translateY(-2px);
}
.ncenter-page .nc-stat-icon {
    width: 48px;
    height: 48px;
    border-radius: var(--nc-radius-sm);
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 20px;
    flex-shrink: 0;
}
.ncenter-page .nc-stat-icon.nc-stat-total {
    background: var(--nc-primary-light);
    color: var(--nc-primary);
}
.ncenter-page .nc-stat-icon.nc-stat-active {
    background: var(--nc-success-bg);
    color: var(--nc-success);
}
.ncenter-page .nc-stat-icon.nc-stat-sms {
    background: var(--nc-danger-bg);
    color: var(--nc-danger);
}
.ncenter-page .nc-stat-icon.nc-stat-wa {
    background: var(--nc-info-bg);
    color: var(--nc-info);
}
.ncenter-page .nc-stat-value {
    font-size: 1.75rem;
    font-weight: 800;
    color: var(--nc-gray-800);
    line-height: 1;
}
.ncenter-page .nc-stat-label {
    font-size: 0.78rem;
    color: var(--nc-gray-500);
    margin-top: 2px;
}

/* ── Toolbar ──────────────────────────────────────────────────────────── */
.ncenter-page .nc-toolbar {
    display: flex;
    align-items: center;
    justify-content: space-between;
    flex-wrap: wrap;
    gap: 12px;
    margin-bottom: 20px;
}
.ncenter-page .nc-category-filter {
    display: flex;
    align-items: center;
    gap: 8px;
    flex-wrap: wrap;
}
.ncenter-page .nc-cat-btn {
    padding: 6px 14px;
    border-radius: 20px;
    font-size: 0.8rem;
    font-weight: 600;
    border: 1px solid var(--nc-gray-300);
    background: #fff;
    color: var(--nc-gray-600);
    cursor: pointer;
    transition: var(--nc-transition);
}
.ncenter-page .nc-cat-btn:hover {
    background: var(--nc-gray-50);
    border-color: var(--nc-gray-400);
}
.ncenter-page .nc-cat-btn.active {
    background: var(--nc-accent);
    color: #fff;
    border-color: var(--nc-accent);
}

/* ── Alerts Table ─────────────────────────────────────────────────────── */
.ncenter-page .nc-alerts-card {
    background: #fff;
    border-radius: var(--nc-radius);
    border: 1px solid var(--nc-gray-200);
    box-shadow: var(--nc-shadow);
    overflow: hidden;
}
.ncenter-page .nc-alerts-table {
    width: 100%;
    border-collapse: separate;
    border-spacing: 0;
}
.ncenter-page .nc-alerts-table thead th {
    background: var(--nc-gray-50);
    padding: 12px 16px;
    font-size: 0.78rem;
    font-weight: 700;
    color: var(--nc-gray-500);
    text-transform: uppercase;
    letter-spacing: 0.5px;
    border-bottom: 1px solid var(--nc-gray-200);
    white-space: nowrap;
}
.ncenter-page .nc-alerts-table thead th:first-child {
    padding-left: 24px;
}
.ncenter-page .nc-alerts-table tbody tr {
    transition: var(--nc-transition);
}
.ncenter-page .nc-alerts-table tbody tr:hover {
    background: var(--nc-gray-50);
}
.ncenter-page .nc-alerts-table tbody td {
    padding: 16px;
    vertical-align: middle;
    border-bottom: 1px solid var(--nc-gray-100);
    font-size: 0.88rem;
    color: var(--nc-gray-700);
}
.ncenter-page .nc-alerts-table tbody td:first-child {
    padding-left: 24px;
}
.ncenter-page .nc-alerts-table tbody tr:last-child td {
    border-bottom: none;
}

/* Alert Info Cell */
.ncenter-page .nc-alert-info {
    display: flex;
    align-items: center;
    gap: 14px;
}
.ncenter-page .nc-alert-icon-wrap {
    width: 42px;
    height: 42px;
    border-radius: 10px;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 16px;
    flex-shrink: 0;
}
.ncenter-page .nc-alert-icon-wrap.nc-icon-blue {
    background: #dbeafe;
    color: #2563eb;
}
.ncenter-page .nc-alert-icon-wrap.nc-icon-green {
    background: #d1fae5;
    color: #059669;
}
.ncenter-page .nc-alert-icon-wrap.nc-icon-orange {
    background: #ffedd5;
    color: #ea580c;
}
.ncenter-page .nc-alert-icon-wrap.nc-icon-red {
    background: #fee2e2;
    color: #dc2626;
}
.ncenter-page .nc-alert-icon-wrap.nc-icon-purple {
    background: #ede9fe;
    color: #7c3aed;
}
.ncenter-page .nc-alert-icon-wrap.nc-icon-teal {
    background: #ccfbf1;
    color: #0d9488;
}
.ncenter-page .nc-alert-icon-wrap.nc-icon-pink {
    background: #fce7f3;
    color: #db2777;
}
.ncenter-page .nc-alert-name {
    font-weight: 700;
    color: var(--nc-gray-800);
    font-size: 0.9rem;
}
.ncenter-page .nc-alert-desc {
    font-size: 0.78rem;
    color: var(--nc-gray-500);
    margin-top: 2px;
}

/* Category Badge */
.ncenter-page .nc-badge {
    display: inline-flex;
    align-items: center;
    padding: 4px 12px;
    border-radius: 6px;
    font-size: 0.75rem;
    font-weight: 700;
    letter-spacing: 0.3px;
    white-space: nowrap;
}
.ncenter-page .nc-badge-finance { background: #dbeafe; color: #1d4ed8; }
.ncenter-page .nc-badge-academics { background: #d1fae5; color: #047857; }
.ncenter-page .nc-badge-student { background: #ffedd5; color: #c2410c; }
.ncenter-page .nc-badge-admission { background: #ede9fe; color: #6d28d9; }
.ncenter-page .nc-badge-transport { background: #fef3c7; color: #92400e; }
.ncenter-page .nc-badge-attendance { background: #ccfbf1; color: #0d9488; }
.ncenter-page .nc-badge-leave { background: #fce7f3; color: #9d174d; }
.ncenter-page .nc-badge-general { background: var(--nc-gray-100); color: var(--nc-gray-600); }

/* Status Indicator */
.ncenter-page .nc-status {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    font-size: 0.82rem;
    font-weight: 600;
}
.ncenter-page .nc-status-dot {
    width: 8px;
    height: 8px;
    border-radius: 50%;
    flex-shrink: 0;
}
.ncenter-page .nc-status-active .nc-status-dot { background: var(--nc-success); }
.ncenter-page .nc-status-active { color: var(--nc-success); }
.ncenter-page .nc-status-inactive .nc-status-dot { background: var(--nc-gray-400); }
.ncenter-page .nc-status-inactive { color: var(--nc-gray-500); }

/* Toggle Switches – Custom */
.ncenter-page .nc-toggle {
    position: relative;
    display: inline-block;
    width: 44px;
    height: 24px;
    flex-shrink: 0;
}
.ncenter-page .nc-toggle input {
    opacity: 0;
    width: 0;
    height: 0;
    position: absolute;
}
.ncenter-page .nc-toggle-slider {
    position: absolute;
    cursor: pointer;
    top: 0; left: 0; right: 0; bottom: 0;
    background: var(--nc-gray-300);
    border-radius: 24px;
    transition: var(--nc-transition);
}
.ncenter-page .nc-toggle-slider::before {
    content: '';
    position: absolute;
    height: 18px;
    width: 18px;
    left: 3px;
    bottom: 3px;
    background: #fff;
    border-radius: 50%;
    transition: var(--nc-transition);
    box-shadow: 0 1px 3px rgba(0,0,0,0.15);
}
.ncenter-page .nc-toggle input:checked + .nc-toggle-slider {
    background: var(--nc-accent);
}
.ncenter-page .nc-toggle input:checked + .nc-toggle-slider::before {
    transform: translateX(20px);
}
.ncenter-page .nc-toggle input:disabled + .nc-toggle-slider {
    opacity: 0.4;
    cursor: not-allowed;
}

/* Locked Indicator */
.ncenter-page .nc-locked {
    display: inline-flex;
    align-items: center;
    gap: 4px;
    font-size: 0.75rem;
    color: var(--nc-gray-400);
    font-weight: 600;
}
.ncenter-page .nc-locked i {
    font-size: 12px;
}

/* Channel Cell */
.ncenter-page .nc-channel-cell {
    text-align: center;
}

/* Actions Cell */
.ncenter-page .nc-action-btn {
    display: inline-flex;
    align-items: center;
    gap: 4px;
    padding: 5px 12px;
    border-radius: 6px;
    font-size: 0.78rem;
    font-weight: 600;
    border: 1px solid var(--nc-accent);
    background: transparent;
    color: var(--nc-accent);
    cursor: pointer;
    transition: var(--nc-transition);
}
.ncenter-page .nc-action-btn:hover {
    background: var(--nc-accent);
    color: #fff;
}

/* ── Channel Config Panel ─────────────────────────────────────────────── */
.ncenter-page .nc-channel-panel {
    background: #fff;
    border-radius: var(--nc-radius);
    border: 1px solid var(--nc-gray-200);
    box-shadow: var(--nc-shadow);
    margin-bottom: 24px;
    overflow: hidden;
}
.ncenter-page .nc-channel-panel-header {
    display: flex;
    align-items: center;
    justify-content: space-between;
    padding: 16px 24px;
    background: var(--nc-gray-50);
    border-bottom: 1px solid var(--nc-gray-200);
    cursor: pointer;
    transition: var(--nc-transition);
}
.ncenter-page .nc-channel-panel-header:hover {
    background: var(--nc-gray-100);
}
.ncenter-page .nc-channel-panel-title {
    display: flex;
    align-items: center;
    gap: 10px;
    font-size: 0.95rem;
    font-weight: 700;
    color: var(--nc-gray-800);
}
.ncenter-page .nc-channel-panel-icon {
    width: 34px;
    height: 34px;
    border-radius: 8px;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 16px;
    flex-shrink: 0;
}
.ncenter-page .nc-channel-panel-icon.nc-wa-icon { background: #d1fae5; color: #059669; }
.ncenter-page .nc-channel-panel-icon.nc-sms-icon { background: #ede9fe; color: #7c3aed; }
.ncenter-page .nc-channel-panel-icon.nc-email-icon { background: #dbeafe; color: #2563eb; }
.ncenter-page .nc-channel-panel-icon.nc-fcm-icon { background: #fee2e2; color: #dc2626; }
.ncenter-page .nc-channel-panel-icon.nc-tg-icon { background: #dbeafe; color: #0891b2; }
.ncenter-page .nc-channel-panel-icon.nc-bus-icon { background: #fef3c7; color: #d97706; }

.ncenter-page .nc-channel-badge {
    font-size: 0.72rem;
    font-weight: 600;
    padding: 3px 10px;
    border-radius: 20px;
}
.ncenter-page .nc-channel-badge-active { background: var(--nc-success-bg); color: var(--nc-success); }
.ncenter-page .nc-channel-badge-inactive { background: var(--nc-gray-100); color: var(--nc-gray-500); }

.ncenter-page .nc-channel-toggle-icon {
    font-size: 14px;
    color: var(--nc-gray-400);
    transition: var(--nc-transition);
}
.ncenter-page .nc-channel-panel.nc-panel-open .nc-channel-toggle-icon {
    transform: rotate(180deg);
}

.ncenter-page .nc-channel-panel-body {
    padding: 24px;
    display: none;
}
.ncenter-page .nc-channel-panel.nc-panel-open .nc-channel-panel-body {
    display: block;
}

/* ── Footer ───────────────────────────────────────────────────────────── */
.ncenter-page .nc-save-footer {
    display: flex;
    align-items: center;
    justify-content: space-between;
    flex-wrap: wrap;
    gap: 12px;
    padding: 16px 24px;
    background: var(--nc-gray-50);
    border-top: 1px solid var(--nc-gray-200);
}
.ncenter-page .nc-save-footer .nc-footer-hints {
    font-size: 0.78rem;
    color: var(--nc-gray-500);
    line-height: 1.6;
}
.ncenter-page .nc-save-footer .nc-footer-hints i {
    margin-right: 4px;
    color: var(--nc-gray-400);
}

/* ── Responsive ───────────────────────────────────────────────────────── */
@media (max-width: 768px) {
    .ncenter-page .nc-page-header {
        flex-direction: column;
        align-items: flex-start;
    }
    .ncenter-page .nc-page-header-right {
        width: 100%;
    }
    .ncenter-page .nc-search-box input {
        width: 100%;
    }
    .ncenter-page .nc-stats-row {
        grid-template-columns: repeat(2, 1fr);
    }
    .ncenter-page .nc-alerts-table {
        font-size: 0.82rem;
    }
    .ncenter-page .nc-alerts-table thead th,
    .ncenter-page .nc-alerts-table tbody td {
        padding: 10px 8px;
    }
    .ncenter-page .nc-alerts-table thead th:first-child,
    .ncenter-page .nc-alerts-table tbody td:first-child {
        padding-left: 12px;
    }
}

/* ── Animations ───────────────────────────────────────────────────────── */
@keyframes ncFadeIn {
    from { opacity: 0; transform: translateY(8px); }
    to { opacity: 1; transform: translateY(0); }
}
.ncenter-page .nc-stat-card,
.ncenter-page .nc-channel-panel,
.ncenter-page .nc-alerts-card {
    animation: ncFadeIn 0.4s ease-out backwards;
}
.ncenter-page .nc-stat-card:nth-child(1) { animation-delay: 0.05s; }
.ncenter-page .nc-stat-card:nth-child(2) { animation-delay: 0.10s; }
.ncenter-page .nc-stat-card:nth-child(3) { animation-delay: 0.15s; }
.ncenter-page .nc-stat-card:nth-child(4) { animation-delay: 0.20s; }

/* Hide the default AdminLTE content header and fix top padding + warm white bg */
.ncenter-page-active .content-header { display: none; }
.ncenter-page-active .content { padding-top: 8px !important; }
.ncenter-page-active.content-wrapper {
    background: #fefcfa !important;
}
.ncenter-page .nc-alerts-card,
.ncenter-page .nc-stat-card,
.ncenter-page .nc-channel-panel {
    background: #fff;
}

/* Render the "Customize Message" Bootstrap modal as a right-side slide-over
   drawer (mirrors the superadmin notification-types editor). No JS change —
   the same modal('show')/modal('hide') calls just slide in from the right. */
#templateEditorModal{padding-right:0!important;}
#templateEditorModal .modal-dialog{
    position:fixed;top:0;right:0;margin:0;height:100%;
    width:100%;max-width:560px;
}
#templateEditorModal.fade .modal-dialog{transform:translateX(100%);transition:transform .28s ease;}
#templateEditorModal.show .modal-dialog{transform:translateX(0);}
#templateEditorModal .modal-content{
    height:100%;display:flex;flex-direction:column;
    border:0;border-radius:0;box-shadow:-4px 0 24px rgba(0,0,0,.15);
}
#templateEditorModal .modal-header,#templateEditorModal .modal-footer{flex:0 0 auto;}
#templateEditorModal .modal-body{flex:1 1 auto;overflow-y:auto;}
@media (max-width:640px){ #templateEditorModal .modal-dialog{max-width:92vw;} }
</style>
@stop

@section('content_header')
@stop

@section('content')
@php
    // ── Build category map from notification type names ──
    $categoryMap = [
        'parent_fee_paid'       => ['category' => 'Finance',    'badge' => 'nc-badge-finance',    'icon_style' => 'nc-icon-blue'],
        'exam_result'           => ['category' => 'Academics',  'badge' => 'nc-badge-academics',  'icon_style' => 'nc-icon-green'],
        'behaviour_incident'    => ['category' => 'Academics',  'badge' => 'nc-badge-academics',  'icon_style' => 'nc-icon-green'],
        'student_leave_apply'   => ['category' => 'Student',    'badge' => 'nc-badge-leave',      'icon_style' => 'nc-icon-pink'],
        'online_admission'      => ['category' => 'Admission',  'badge' => 'nc-badge-admission',  'icon_style' => 'nc-icon-purple'],
        'student_attendance'    => ['category' => 'Attendance', 'badge' => 'nc-badge-attendance', 'icon_style' => 'nc-icon-teal'],
        'student_absent_alert'  => ['category' => 'Attendance', 'badge' => 'nc-badge-attendance', 'icon_style' => 'nc-icon-teal'],
        'bus_proximity_alert'   => ['category' => 'Transport',  'badge' => 'nc-badge-transport',  'icon_style' => 'nc-icon-orange'],
        'fee_reminder'          => ['category' => 'Finance',    'badge' => 'nc-badge-finance',    'icon_style' => 'nc-icon-blue'],
        'staff_leave'           => ['category' => 'Student',    'badge' => 'nc-badge-leave',      'icon_style' => 'nc-icon-pink'],
        'staff_birthday'        => ['category' => 'General',    'badge' => 'nc-badge-general',    'icon_style' => 'nc-icon-pink'],
    ];
    $defaultCat = ['category' => 'General', 'badge' => 'nc-badge-general', 'icon_style' => 'nc-icon-blue'];

    // ── Compute stats ──
    // SMS is unlocked by the superadmin flag OR the school's own Custom SMS
    // gateway (own gateway costs the platform nothing — see School::canSendSms).
    $smsUnlocked = $school->canSendSms();
    // Same rule for email: superadmin platform-SMTP flag OR the school's own SMTP.
    $emailUnlocked = $school->canSendEmail();

    // Whether official-provider credentials exist — the template editor warns
    // when a Meta/360dialog provider is selected without them (silent free-text
    // fallback otherwise).
    $waCfgArr     = json_decode($school->whatsapp_config, true) ?? [];
    $hasMetaCreds = !empty($waCfgArr['meta']['phone_number_id']) && !empty($waCfgArr['meta']['access_token']);
    $has360Creds  = !empty($waCfgArr['threesixty_key']);
    $totalAlerts = $notificationTypes->count();
    $activeAlerts = 0;
    $smsLockedCount = 0;
    $waEnabledCount = 0;
    foreach ($notificationTypes as $nt) {
        $s = $schoolSettings[$nt->id] ?? null;
        if ($s && ($s->send_email || $s->send_sms || $s->send_whatsapp || $s->send_push)) {
            $activeAlerts++;
        }
        if (!$smsUnlocked) {
            $smsLockedCount++;
        }
        if ($s && $s->send_whatsapp) {
            $waEnabledCount++;
        }
    }

    // Unique categories for filter pills
    $categories = collect($notificationTypes)->map(function($nt) use ($categoryMap, $defaultCat) {
        return ($categoryMap[$nt->name] ?? $defaultCat)['category'];
    })->unique()->sort()->values();
@endphp

<div class="ncenter-page">

    {{-- ── Flash Messages ── --}}
    @if(session('success'))
    <div class="alert alert-success alert-dismissible fade show" style="border-radius:var(--nc-radius-sm); border-left: 4px solid var(--nc-success);">
        <button type="button" class="close" data-dismiss="alert">&times;</button>
        <i class="fas fa-check-circle mr-1"></i> {{ session('success') }}
    </div>
    @endif
    @if($errors->any())
    <div class="alert alert-danger alert-dismissible fade show" style="border-radius:var(--nc-radius-sm); border-left: 4px solid var(--nc-danger);">
        <button type="button" class="close" data-dismiss="alert">&times;</button>
        <strong><i class="fas fa-exclamation-triangle mr-1"></i> Please fix the following errors:</strong>
        <ul class="mb-0 mt-1">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
    </div>
    @endif

    {{-- ═══════════════════════════════════════════════════════════════════
         PAGE HEADER
    ═══════════════════════════════════════════════════════════════════ --}}
    <div class="nc-page-header">
        <div class="nc-page-header-left">
            <div class="nc-page-icon">
                <i class="fas fa-bell"></i>
            </div>
            <div>
                <h1 class="nc-page-title">Notification Center</h1>
                <p class="nc-page-subtitle">Manage how and when you receive automated alerts</p>
            </div>
        </div>
        <div class="nc-page-header-right">
            <div class="nc-search-box">
                <i class="fas fa-search"></i>
                <input type="text" id="ncSearchInput" placeholder="Search notifications...">
            </div>
            <button type="button" class="nc-btn nc-btn-outline" data-toggle="modal" data-target="#howItWorksModal">
                <i class="fas fa-question-circle"></i> How it Works
            </button>
        </div>
    </div>

    {{-- ═══════════════════════════════════════════════════════════════════
         STATS CARDS
    ═══════════════════════════════════════════════════════════════════ --}}
    <div class="nc-stats-row">
        <div class="nc-stat-card">
            <div class="nc-stat-icon nc-stat-total"><i class="fas fa-bell"></i></div>
            <div>
                <div class="nc-stat-value">{{ $totalAlerts }}</div>
                <div class="nc-stat-label">Total Alerts</div>
            </div>
        </div>
        <div class="nc-stat-card">
            <div class="nc-stat-icon nc-stat-active"><i class="fas fa-check-circle"></i></div>
            <div>
                <div class="nc-stat-value">{{ $activeAlerts }}</div>
                <div class="nc-stat-label">Active Alerts</div>
            </div>
        </div>
        <div class="nc-stat-card">
            <div class="nc-stat-icon nc-stat-sms"><i class="fas fa-lock"></i></div>
            <div>
                <div class="nc-stat-value">{{ $smsUnlocked ? '0' : $totalAlerts }}</div>
                <div class="nc-stat-label">SMS {{ $smsUnlocked ? 'Available' : 'Locked' }}</div>
            </div>
        </div>
        <div class="nc-stat-card">
            <div class="nc-stat-icon nc-stat-wa"><i class="fab fa-whatsapp"></i></div>
            <div>
                <div class="nc-stat-value">{{ $waEnabledCount }}</div>
                <div class="nc-stat-label">WhatsApp Enabled</div>
            </div>
        </div>
    </div>

    {{-- ═══════════════════════════════════════════════════════════════════
         CHANNEL CONFIGURATION PANELS (Collapsible)
    ═══════════════════════════════════════════════════════════════════ --}}
    <div id="ncChannelConfig" style="display:none;">
        {{-- ── WhatsApp Panel ── --}}
        <div class="nc-channel-panel" id="panelWhatsApp">
            <div class="nc-channel-panel-header" onclick="toggleNcPanel('panelWhatsApp')">
                <div class="nc-channel-panel-title">
                    <div class="nc-channel-panel-icon nc-wa-icon"><i class="fab fa-whatsapp"></i></div>
                    WhatsApp Custom API Configuration
                    <span class="nc-channel-badge {{ $school->whatsapp_enabled ? 'nc-channel-badge-active' : 'nc-channel-badge-inactive' }}">
                        {{ $school->whatsapp_enabled ? '● Active' : '○ Inactive' }}
                    </span>
                </div>
                <i class="fas fa-chevron-down nc-channel-toggle-icon"></i>
            </div>
            <div class="nc-channel-panel-body">
                <form action="{{ route('school.settings.update') }}" method="POST">
                    @csrf
                    <div class="row">
                        <div class="col-md-3">
                            <div class="form-group">
                                <label>Enable WhatsApp</label>
                                <div class="custom-control custom-switch">
                                    <input type="checkbox" class="custom-control-input" id="whatsapp_enabled" name="whatsapp_enabled" value="1" {{ $school->whatsapp_enabled ? 'checked' : '' }}>
                                    <label class="custom-control-label" for="whatsapp_enabled">Active</label>
                                </div>
                                <small class="text-muted">Toggle to enable/disable all WhatsApp alerts.</small>
                            </div>
                        </div>
                        <div class="col-md-9">
                            @php
                                $waConfig = json_decode($school->whatsapp_config, true) ?? [];
                                $waProviders = collect(\App\Services\WhatsAppGateways\WhatsAppGatewayRegistry::all())
                                    ->filter(fn ($s) => in_array('free_text', $s['supports'] ?? [], true))
                                    ->sortBy('display_name');
                                $normalizedWa = $school->whatsAppProviderConfig();
                                $currentWaProvider = $normalizedWa['provider']
                                    ?? ($waConfig['provider'] ?? 'SendWapi');
                                $currentWaCreds = $normalizedWa['credentials']
                                    ?? ($waConfig['credentials'] ?? [
                                        'api_url' => $waConfig['api_url'] ?? '',
                                        'api_key' => $waConfig['api_key'] ?? '',
                                        'sender'  => $waConfig['sender'] ?? '',
                                        'footer'  => $waConfig['footer'] ?? '',
                                    ]);
                            @endphp
                            <div class="row">
                                <div class="col-md-12">
                                    <div class="callout callout-info py-2">
                                        <small><i class="fas fa-info-circle"></i> <strong>Free-text gateway.</strong> Pick your WhatsApp provider and enter its credentials — used for everyday free-text alerts. You can skip this and use only the official Meta Cloud API section further down (approved templates).</small>
                                    </div>
                                </div>
                                <div class="col-md-4">
                                    <div class="form-group">
                                        <label>Provider</label>
                                        <select name="whatsapp_config[provider]" id="wa_provider_select" class="form-control">
                                            @foreach($waProviders as $name => $waSchema)
                                                <option value="{{ $name }}" {{ strcasecmp($currentWaProvider, $name) === 0 ? 'selected' : '' }}>{{ $waSchema['display_name'] }}</option>
                                            @endforeach
                                        </select>
                                    </div>
                                </div>
                                <div class="col-md-8">
                                    @foreach($waProviders as $name => $waSchema)
                                        @php $waFsActive = strcasecmp($currentWaProvider, $name) === 0; @endphp
                                        <div class="wa-provider-fieldset" data-provider="{{ $name }}" style="{{ $waFsActive ? '' : 'display:none' }}">
                                            @include('superadmin.sms-gateways._fields', [
                                                'schema'      => $waSchema,
                                                'c'           => $waFsActive ? $currentWaCreds : [],
                                                'prefix'      => 'wa_' . $name . '_',
                                                'fieldPrefix' => 'whatsapp_config[credentials]',
                                                'disabled'    => !$waFsActive,
                                            ])
                                        </div>
                                    @endforeach
                                    {{-- Self-contained provider swap (vanilla JS, independent
                                         of the page's main script block). --}}
                                    <script>
                                    (function () {
                                        var sel = document.getElementById('wa_provider_select');
                                        if (!sel) return;
                                        function swapWaFieldsets() {
                                            document.querySelectorAll('.wa-provider-fieldset').forEach(function (set) {
                                                var active = set.getAttribute('data-provider') === sel.value;
                                                set.style.display = active ? '' : 'none';
                                                set.querySelectorAll('input, select, textarea').forEach(function (el) { el.disabled = !active; });
                                            });
                                        }
                                        sel.addEventListener('change', swapWaFieldsets);
                                        swapWaFieldsets();
                                    })();
                                    </script>
                                </div>

                                {{-- ── Official providers (approved templates) ── --}}
                                @php $waMeta = $waConfig['meta'] ?? []; @endphp
                                <div class="col-md-12"><hr class="my-2"></div>
                                <div class="col-md-12">
                                    <div class="callout callout-success py-2">
                                        <small><i class="fab fa-whatsapp"></i> <strong>Official Meta Cloud API (optional).</strong>
                                            Fill these to send via your own Meta WhatsApp Business number. They are used when a
                                            "Customize Message" template selects the <strong>Meta Cloud API</strong> provider
                                            (Meta requires pre-approved templates). Free-text alerts keep using the gateway above.</small>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label>Meta Phone Number ID</label>
                                        <input type="text" name="whatsapp_config[meta][phone_number_id]" id="wa_meta_phone_id" class="form-control" placeholder="e.g. 123456789012345" value="{{ $waMeta['phone_number_id'] ?? '' }}">
                                        <small class="text-muted">Meta Business Suite → WhatsApp → API Setup.</small>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label>Meta Permanent Access Token</label>
                                        <input type="password" name="whatsapp_config[meta][access_token]" id="wa_meta_token" class="form-control" placeholder="EAAG..." value="{{ $waMeta['access_token'] ?? '' }}" autocomplete="new-password">
                                        <small class="text-muted">System-user token with <code>whatsapp_business_messaging</code> permission.</small>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label>Default Country Code <small class="text-muted">(for 10-digit numbers)</small></label>
                                        <input type="text" name="whatsapp_config[meta][default_country_code]" class="form-control" placeholder="91" value="{{ $waMeta['default_country_code'] ?? '' }}">
                                    </div>
                                </div>
                                <div class="col-md-6 d-flex align-items-center">
                                    <button type="button" class="nc-btn nc-btn-outline" id="btnVerifyMeta" onclick="verifyMetaWa()">
                                        <i class="fas fa-plug"></i> Verify Meta Connection
                                    </button>
                                </div>
                                <div class="col-md-12"><div id="wa_meta_test_result"></div></div>

                                <div class="col-md-12"><hr class="my-2"></div>
                                <div class="col-md-12">
                                    <div class="callout callout-info py-2">
                                        <small><i class="fas fa-info-circle"></i> <strong>360dialog (optional).</strong>
                                            Alternative official provider — used when a template selects the <strong>360dialog</strong> provider.</small>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label>360dialog API Key</label>
                                        <input type="password" name="whatsapp_config[threesixty_key]" class="form-control" placeholder="D360-API-KEY" value="{{ $waConfig['threesixty_key'] ?? '' }}" autocomplete="new-password">
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label>360dialog Namespace</label>
                                        <input type="text" name="whatsapp_config[threesixty_namespace]" class="form-control" placeholder="e.g. a1b2c3d4_..." value="{{ $waConfig['threesixty_namespace'] ?? '' }}">
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="text-right mt-2">
                        <button type="button" class="nc-btn nc-btn-outline" data-toggle="modal" data-target="#testWaModal">
                            <i class="fas fa-paper-plane"></i> Test Connection
                        </button>
                        <button type="submit" class="nc-btn nc-btn-success ml-2">
                            <i class="fas fa-save"></i> Save API Settings
                        </button>
                    </div>
                </form>
            </div>
        </div>

        {{-- ── Manual WhatsApp Buttons Panel ── --}}
        <div class="nc-channel-panel" id="panelManualWhatsApp">
            <div class="nc-channel-panel-header" onclick="toggleNcPanel('panelManualWhatsApp')">
                <div class="nc-channel-panel-title">
                    <div class="nc-channel-panel-icon nc-wa-icon"><i class="fab fa-whatsapp"></i></div>
                    Manual WhatsApp Buttons (Fee Screens)
                    <span class="nc-channel-badge {{ $school->manual_whatsapp_enabled ? 'nc-channel-badge-active' : 'nc-channel-badge-inactive' }}">
                        {{ $school->manual_whatsapp_enabled ? '● Active' : '○ Inactive' }}
                    </span>
                </div>
                <i class="fas fa-chevron-down nc-channel-toggle-icon"></i>
            </div>
            <div class="nc-channel-panel-body">
                <div class="callout callout-info py-2">
                    <small><i class="fas fa-info-circle"></i> Separate from the WhatsApp API above — no gateway or credentials needed.
                        Adds a <strong>WhatsApp</strong> button next to due fees and transactions that opens <strong>wa.me</strong> with the
                        message pre-typed, so staff send it manually from whatever WhatsApp they're already signed into (Web, Desktop or phone).</small>
                </div>
                <form action="{{ route('school.settings.update') }}" method="POST">
                    @csrf
                    <input type="hidden" name="manual_whatsapp_settings_update" value="1">
                    <div class="form-group mb-0">
                        <label>Show Manual WhatsApp Buttons</label>
                        <div class="custom-control custom-switch custom-switch-off-danger custom-switch-on-success">
                            <input type="checkbox" class="custom-control-input" id="manual_whatsapp_enabled" name="manual_whatsapp_enabled" value="1" {{ $school->manual_whatsapp_enabled ? 'checked' : '' }}>
                            <label class="custom-control-label" for="manual_whatsapp_enabled">Active</label>
                        </div>
                        <small class="text-muted">Turn off to remove these buttons from Due Fees, Transactions and similar screens.</small>
                    </div>
                    <div class="text-right mt-3">
                        <button type="submit" class="nc-btn nc-btn-primary">
                            <i class="fas fa-save"></i> Save
                        </button>
                    </div>
                </form>
            </div>
        </div>

        {{-- ── SMS Panel ── --}}
        <div class="nc-channel-panel" id="panelSms">
            <div class="nc-channel-panel-header" onclick="toggleNcPanel('panelSms')">
                <div class="nc-channel-panel-title">
                    <div class="nc-channel-panel-icon nc-sms-icon"><i class="fas fa-sms"></i></div>
                    Your Own SMS Gateway
                    <span class="nc-channel-badge {{ $school->sms_enabled ? 'nc-channel-badge-active' : 'nc-channel-badge-inactive' }}">
                        {{ $school->sms_enabled ? '● Active' : '○ Inactive' }}
                    </span>
                </div>
                <i class="fas fa-chevron-down nc-channel-toggle-icon"></i>
            </div>
            <div class="nc-channel-panel-body">
                @if(!$smsUnlocked)
                <div class="callout callout-warning py-2">
                    <small><i class="fas fa-lock"></i> Platform SMS is not enabled for your school, so the SMS toggles below are locked.
                        <strong>Activate and save your own gateway here to unlock them</strong> — messages will then be sent through your gateway at your own cost.</small>
                </div>
                @endif
                <form action="{{ route('school.settings.notifications.update-sms') }}" method="POST" id="smsGatewayForm">
                    @csrf
                    @method('PUT')
                    @php
                        // Registered SMS providers (WhatsApp-transport entries excluded),
                        // grouped by region for the picker. Current selection comes from
                        // the normalized config; raw fallback covers incomplete saves.
                        $smsProviders = collect(\App\Services\SmsGateways\SmsGatewayRegistry::all())
                            ->filter(fn ($s) => ($s['channel'] ?? 'sms') === 'sms')
                            ->sortBy([['region', 'asc'], ['display_name', 'asc']]);
                        $rawSmsConfig = $school->sms_config ?? [];
                        $normalizedSms = $school->smsProviderConfig();
                        $currentSmsProvider = $normalizedSms['provider']
                            ?? (is_array($rawSmsConfig) ? ($rawSmsConfig['provider'] ?? 'Custom') : 'Custom');
                        $currentSmsCreds = $normalizedSms['credentials']
                            ?? (is_array($rawSmsConfig) ? ($rawSmsConfig['credentials'] ?? $rawSmsConfig) : []);
                    @endphp
                    <div class="row">
                        <div class="col-md-3">
                            <div class="form-group">
                                <label>Enable Your Own SMS</label>
                                <div class="custom-control custom-switch">
                                    <input type="checkbox" class="custom-control-input" id="sms_enabled" name="sms_enabled" value="1" {{ $school->sms_enabled ? 'checked' : '' }}>
                                    <label class="custom-control-label" for="sms_enabled">Active</label>
                                </div>
                                <small class="text-muted">When active, SMS will be sent using your own gateway (at your own cost) instead of the platform default.</small>
                            </div>
                            <div class="form-group">
                                <label>Provider <span class="text-danger">*</span></label>
                                <select name="sms_provider" id="sms_provider_select" class="form-control">
                                    {{-- preserveKeys: groupBy() would otherwise renumber the
                                         provider-name keys, making every option value "0","1",… --}}
                                    @foreach($smsProviders->groupBy('region', preserveKeys: true) as $region => $providers)
                                        <optgroup label="{{ $region }}">
                                            @foreach($providers as $name => $schema)
                                                <option value="{{ $name }}" {{ strcasecmp($currentSmsProvider, $name) === 0 ? 'selected' : '' }}>{{ $schema['display_name'] }}</option>
                                            @endforeach
                                        </optgroup>
                                    @endforeach
                                </select>
                                <small class="text-muted">Pick your SMS company and enter the credentials from its dashboard. Use <em>Custom (HTTP URL)</em> for any provider not listed.</small>
                            </div>
                        </div>
                        <div class="col-md-9">
                            {{-- The active provider's fieldset is rendered visible+enabled
                                 SERVER-SIDE so the form works before/without JS; the JS
                                 toggle only handles switching providers afterwards. --}}
                            @foreach($smsProviders as $name => $schema)
                                @php $smsFsActive = strcasecmp($currentSmsProvider, $name) === 0; @endphp
                                <div class="sms-provider-fieldset" data-provider="{{ $name }}" style="{{ $smsFsActive ? '' : 'display:none' }}">
                                    @include('superadmin.sms-gateways._fields', [
                                        'schema'   => $schema,
                                        'c'        => $smsFsActive ? $currentSmsCreds : [],
                                        'prefix'   => 'sch_' . $name . '_',
                                        'disabled' => !$smsFsActive,
                                    ])
                                </div>
                            @endforeach
                        </div>
                    </div>
                    {{-- Self-contained provider swap: vanilla JS placed right after the
                         markup so it works even if the page's main script block fails. --}}
                    <script>
                    (function () {
                        var sel = document.getElementById('sms_provider_select');
                        if (!sel) return;
                        function swapSmsFieldsets() {
                            document.querySelectorAll('.sms-provider-fieldset').forEach(function (set) {
                                var active = set.getAttribute('data-provider') === sel.value;
                                set.style.display = active ? '' : 'none';
                                set.querySelectorAll('input, select, textarea').forEach(function (el) { el.disabled = !active; });
                            });
                        }
                        sel.addEventListener('change', swapSmsFieldsets);
                        swapSmsFieldsets();
                    })();
                    </script>
                    <div class="text-right mt-2">
                        <button type="button" class="nc-btn nc-btn-outline" data-toggle="modal" data-target="#testSmsModal">
                            <i class="fas fa-paper-plane"></i> Test SMS
                        </button>
                        <button type="submit" class="nc-btn nc-btn-primary ml-2">
                            <i class="fas fa-save"></i> Save SMS Settings
                        </button>
                    </div>
                </form>
            </div>
        </div>

        {{-- ── Email SMTP Panel ── --}}
        <div class="nc-channel-panel" id="panelEmail">
            <div class="nc-channel-panel-header" onclick="toggleNcPanel('panelEmail')">
                <div class="nc-channel-panel-title">
                    <div class="nc-channel-panel-icon nc-email-icon"><i class="fas fa-envelope"></i></div>
                    Custom SMTP Email Configuration
                    <span class="nc-channel-badge {{ $school->mail_enabled ? 'nc-channel-badge-active' : 'nc-channel-badge-inactive' }}">
                        {{ $school->mail_enabled ? '● Active' : '○ Inactive' }}
                    </span>
                </div>
                <i class="fas fa-chevron-down nc-channel-toggle-icon"></i>
            </div>
            <div class="nc-channel-panel-body">
                @if(!$emailUnlocked)
                <div class="callout callout-warning py-2">
                    <small><i class="fas fa-lock"></i> Platform email is not enabled for your school, so the Email toggles below are locked.
                        <strong>Activate and save your own SMTP here to unlock them</strong> — emails will then be sent through your mail server.
                        Login credentials, OTP and password-reset emails are never blocked.</small>
                </div>
                @endif
                <form action="{{ route('school.settings.notifications.update-mail') }}" method="POST">
                    @csrf
                    @method('PUT')
                    <div class="row">
                        <div class="col-md-3">
                            <div class="form-group">
                                <label>Enable Custom SMTP</label>
                                <div class="custom-control custom-switch">
                                    <input type="checkbox" class="custom-control-input" id="mail_enabled" name="mail_enabled" value="1" {{ $school->mail_enabled ? 'checked' : '' }}>
                                    <label class="custom-control-label" for="mail_enabled">Active</label>
                                </div>
                                <small class="text-muted">When active, all emails will be sent using these settings instead of the system default.</small>
                            </div>
                        </div>
                        <div class="col-md-9">
                            @php $mailConfig = $school->mail_config ?? []; @endphp
                            <div class="row">
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label>SMTP Host <span class="text-danger">*</span></label>
                                        <input type="text" name="mail_config[host]" class="form-control" placeholder="e.g. smtp.gmail.com" value="{{ $mailConfig['host'] ?? '' }}">
                                    </div>
                                </div>
                                <div class="col-md-3">
                                    <div class="form-group">
                                        <label>SMTP Port <span class="text-danger">*</span></label>
                                        <input type="number" name="mail_config[port]" class="form-control" placeholder="e.g. 587" value="{{ $mailConfig['port'] ?? '' }}">
                                    </div>
                                </div>
                                <div class="col-md-3">
                                    <div class="form-group">
                                        <label>Encryption</label>
                                        <select name="mail_config[encryption]" class="form-control">
                                            <option value="">None</option>
                                            <option value="tls" {{ ($mailConfig['encryption'] ?? '') == 'tls' ? 'selected' : '' }}>TLS</option>
                                            <option value="ssl" {{ ($mailConfig['encryption'] ?? '') == 'ssl' ? 'selected' : '' }}>SSL</option>
                                        </select>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label>SMTP Username <span class="text-danger">*</span></label>
                                        <input type="text" name="mail_config[username]" class="form-control" placeholder="e.g. your-email@domain.com" value="{{ $mailConfig['username'] ?? '' }}">
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label>SMTP Password <span class="text-danger">*</span></label>
                                        <input type="password" name="mail_config[password]" class="form-control" placeholder="SMTP Password" value="{{ $mailConfig['password'] ?? '' }}">
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label>From Email <span class="text-danger">*</span></label>
                                        <input type="email" name="mail_config[from_address]" class="form-control" placeholder="e.g. notifications@yourschool.com" value="{{ $mailConfig['from_address'] ?? '' }}">
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label>From Name <span class="text-danger">*</span></label>
                                        <input type="text" name="mail_config[from_name]" class="form-control" placeholder="e.g. Yug International School" value="{{ $mailConfig['from_name'] ?? '' }}">
                                    </div>
                                </div>
                                <div class="col-md-12">
                                    <div class="custom-control custom-checkbox mt-2">
                                        <input type="checkbox" class="custom-control-input" id="allow_insecure" name="mail_config[allow_insecure]" value="1" {{ ($mailConfig['allow_insecure'] ?? false) ? 'checked' : '' }}>
                                        <label class="custom-control-label font-weight-normal" for="allow_insecure">
                                            Skip SSL Verification (Allow insecure connection)
                                        </label>
                                        <br>
                                        <small class="text-danger">
                                            <i class="fas fa-exclamation-triangle"></i> Only enable this if you get "SSL certificate mismatch" or "Peer certificate" errors during testing.
                                        </small>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="text-right mt-3">
                        <button type="button" class="nc-btn nc-btn-outline" data-toggle="modal" data-target="#testMailModal">
                            <i class="fas fa-paper-plane"></i> Test SMTP Connection
                        </button>
                        <button type="submit" class="nc-btn nc-btn-primary ml-2">
                            <i class="fas fa-save"></i> Save SMTP Settings
                        </button>
                    </div>
                </form>
            </div>
        </div>

        {{-- ── Firebase Push Panel ── --}}
        <div class="nc-channel-panel" id="panelFcm">
            <div class="nc-channel-panel-header" onclick="toggleNcPanel('panelFcm')">
                <div class="nc-channel-panel-title">
                    <div class="nc-channel-panel-icon nc-fcm-icon"><i class="fas fa-bell"></i></div>
                    Firebase Push Notifications (Mobile App)
                    @if($isFcmAvailable)
                    <span class="nc-channel-badge {{ $school->fcm_enabled ? 'nc-channel-badge-active' : 'nc-channel-badge-inactive' }}">
                        {{ $school->fcm_enabled ? '● Active' : '○ Inactive' }}
                    </span>
                    @else
                    <span class="nc-channel-badge nc-channel-badge-inactive">○ Not Configured</span>
                    @endif
                </div>
                <i class="fas fa-chevron-down nc-channel-toggle-icon"></i>
            </div>
            <div class="nc-channel-panel-body">
                <form action="{{ route('school.settings.update') }}" method="POST">
                    @csrf
                    <input type="hidden" name="fcm_settings_update" value="1">
                    @if($isFcmAvailable)
                    <div class="row">
                        <div class="col-md-3">
                            <div class="form-group">
                                <label>Enable Push Notifications</label>
                                <div class="custom-control custom-switch custom-switch-off-danger custom-switch-on-success">
                                    <input type="checkbox" class="custom-control-input" id="fcm_enabled" name="fcm_enabled" value="1" {{ $school->fcm_enabled ? 'checked' : '' }}>
                                    <label class="custom-control-label" for="fcm_enabled">Active</label>
                                </div>
                                <small class="text-muted">Toggle to enable/disable mobile app push notifications for your school.</small>
                            </div>
                        </div>
                        <div class="col-md-9">
                            <div class="callout callout-info py-2 mb-0">
                                <small><i class="fas fa-info-circle"></i> Push notifications are configured at the platform level. If enabled here, parents using the mobile app will receive push notifications for the events selected below.</small>
                            </div>
                        </div>
                    </div>
                    <div class="text-right mt-3">
                        <button type="submit" class="nc-btn nc-btn-primary">
                            <i class="fas fa-save"></i> Save Push Settings
                        </button>
                    </div>
                    @else
                    <div class="alert alert-warning mb-0">
                        <h5><i class="icon fas fa-exclamation-triangle"></i> Not Configured</h5>
                        Push Notifications (FCM) have not been configured by the Super Admin. This feature is currently unavailable.
                    </div>
                    @endif
                </form>
            </div>
        </div>

        {{-- ── Telegram Panel ── --}}
        <div class="nc-channel-panel" id="panelTelegram">
            <div class="nc-channel-panel-header" onclick="toggleNcPanel('panelTelegram')">
                <div class="nc-channel-panel-title">
                    <div class="nc-channel-panel-icon nc-tg-icon"><i class="fab fa-telegram-plane"></i></div>
                    Telegram Bot Monitoring
                    <span class="nc-channel-badge {{ $school->telegram_enabled ? 'nc-channel-badge-active' : 'nc-channel-badge-inactive' }}">
                        {{ $school->telegram_enabled ? '● Active' : '○ Inactive' }}
                    </span>
                </div>
                <i class="fas fa-chevron-down nc-channel-toggle-icon"></i>
            </div>
            <div class="nc-channel-panel-body">
                <div class="row align-items-center">
                    <div class="col-md-8">
                        <p class="mb-1">
                            <i class="fab fa-telegram-plane text-info fa-lg mr-2"></i>
                            <strong>Receive real-time alerts on Telegram</strong>
                        </p>
                        <p class="text-muted text-sm mb-0">
                            Get instant notifications for fee collections, attendance, admissions, leave requests, staff logins, and daily summaries — directly on your phone via Telegram.
                        </p>
                    </div>
                    <div class="col-md-4 text-right">
                        <a href="{{ route('school.settings.telegram') }}" class="nc-btn nc-btn-primary">
                            <i class="fas fa-cog"></i> Configure Bot
                        </a>
                    </div>
                </div>
            </div>
        </div>

        {{-- ── Bus Proximity Panel ── --}}
        <div class="nc-channel-panel" id="panelBus">
            <div class="nc-channel-panel-header" onclick="toggleNcPanel('panelBus')">
                <div class="nc-channel-panel-title">
                    <div class="nc-channel-panel-icon nc-bus-icon"><i class="fas fa-bus"></i></div>
                    Bus Proximity Alert Distance
                </div>
                <i class="fas fa-chevron-down nc-channel-toggle-icon"></i>
            </div>
            <div class="nc-channel-panel-body">
                <form action="{{ route('school.settings.update') }}" method="POST">
                    @csrf
                    <div class="row align-items-center">
                        <div class="col-md-6">
                            <div class="form-group mb-0">
                                <label>Notification Distance (km)</label>
                                <div class="input-group">
                                    <input type="number" name="proximity_alert_distance_km" class="form-control"
                                        value="{{ $school->proximity_alert_distance_km ?? 2.0 }}"
                                        min="0.5" max="10" step="0.5">
                                    <div class="input-group-append">
                                        <span class="input-group-text">km</span>
                                    </div>
                                </div>
                                <small class="text-muted">Parents will be notified when the bus is within this distance of their child's stop. Default: 2 km</small>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="callout callout-warning py-2 mb-0">
                                <small><i class="fas fa-info-circle"></i> Lower values = later alert (bus is closer). Higher values = earlier alert (more time for parents to prepare).</small>
                            </div>
                        </div>
                    </div>
                    <div class="text-right mt-3">
                        <button type="submit" class="nc-btn nc-btn-primary">
                            <i class="fas fa-save"></i> Save Distance
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    {{-- ═══════════════════════════════════════════════════════════════════
         TOOLBAR – Category Filter + Channel Toggle
    ═══════════════════════════════════════════════════════════════════ --}}
    <div class="nc-toolbar" style="justify-content: flex-end;">
        <div>
            <button type="button" class="nc-btn nc-btn-outline" id="ncChannelToggleBtn">
                <i class="fas fa-sliders-h"></i>
                <span id="ncChannelToggleText">Show Channel Configuration</span>
            </button>
        </div>
    </div>

    {{-- ═══════════════════════════════════════════════════════════════════
         ALERTS MATRIX TABLE
    ═══════════════════════════════════════════════════════════════════ --}}
    <form action="{{ route('school.settings.notifications.update') }}" method="POST">
        @csrf
        @method('PUT')
        <div class="nc-alerts-card">
            <div class="table-responsive">
                <table class="nc-alerts-table">
                    <thead>
                        <tr>
                            <th class="text-center" style="width: 42px;">#</th>
                            <th style="width: 38%;">Alert & Description</th>
                            <th style="width: 10%;">Status</th>
                            <th class="text-center" style="width: 10%;"><i class="fas fa-envelope mr-1"></i> Email</th>
                            <th class="text-center" style="width: 10%;"><i class="fas fa-sms mr-1"></i> SMS</th>
                            <th class="text-center" style="width: 10%;"><i class="fab fa-whatsapp mr-1"></i> WhatsApp</th>
                            <th class="text-center" style="width: 10%;"><i class="fas fa-bell mr-1"></i> Push</th>
                            <th class="text-center" style="width: 7%;">Actions</th>
                        </tr>
                    </thead>
                    <tbody id="ncAlertsBody">
                        @forelse($notificationTypes as $type)
                        @php
                            $setting = $schoolSettings[$type->id] ?? null;
                            $meta = $categoryMap[$type->name] ?? $defaultCat;
                            $hasAnyChannel = $setting && ($setting->send_email || $setting->send_sms || $setting->send_whatsapp || $setting->send_push);
                        @endphp
                        <tr class="nc-alert-row" data-name="{{ strtolower(str_replace('_', ' ', $type->name)) }} {{ strtolower($type->description) }}">
                            {{-- Row Number --}}
                            <td class="text-center text-muted" style="font-weight:600;">{{ $loop->iteration }}</td>

                            {{-- Alert Info --}}
                            <td>
                                <div class="nc-alert-info">
                                    <div class="nc-alert-icon-wrap {{ $meta['icon_style'] }}">
                                        <i class="{{ $type->icon ?? 'fas fa-bell' }}"></i>
                                    </div>
                                    <div>
                                        <div class="nc-alert-name">{{ ucwords(str_replace('_', ' ', $type->name)) }}</div>
                                        <div class="nc-alert-desc">{{ $type->description }}</div>
                                    </div>
                                </div>
                            </td>

                            {{-- Status --}}
                            <td>
                                <span class="nc-status {{ $hasAnyChannel ? 'nc-status-active' : 'nc-status-inactive' }}">
                                    <span class="nc-status-dot"></span>
                                    {{ $hasAnyChannel ? 'Active' : 'Inactive' }}
                                </span>
                            </td>

                            {{-- Email Toggle --}}
                            <td class="nc-channel-cell">
                                @if(!$emailUnlocked)
                                    <span class="nc-locked" title="Configure your own SMTP in Channel Configuration above to unlock email, or ask your provider to enable it."><i class="fas fa-lock"></i> Locked</span>
                                @else
                                    <label class="nc-toggle">
                                        <input type="checkbox" name="settings[{{ $type->id }}][email]"
                                            {{ $setting && $setting->send_email ? 'checked' : '' }}>
                                        <span class="nc-toggle-slider"></span>
                                    </label>
                                @endif
                            </td>

                            {{-- SMS Toggle --}}
                            <td class="nc-channel-cell">
                                @if(!$smsUnlocked)
                                    <span class="nc-locked" title="Configure your own SMS gateway in Channel Configuration above to unlock SMS, or ask your provider to enable it."><i class="fas fa-lock"></i> Locked</span>
                                @else
                                    <label class="nc-toggle">
                                        <input type="checkbox" name="settings[{{ $type->id }}][sms]"
                                            {{ $setting && $setting->send_sms ? 'checked' : '' }}>
                                        <span class="nc-toggle-slider"></span>
                                    </label>
                                @endif
                            </td>

                            {{-- WhatsApp Toggle --}}
                            <td class="nc-channel-cell">
                                @if(!$school->whatsapp_enabled)
                                    <label class="nc-toggle">
                                        <input type="checkbox" name="settings[{{ $type->id }}][whatsapp]" disabled
                                            {{ $setting && $setting->send_whatsapp ? 'checked' : '' }}>
                                        <span class="nc-toggle-slider"></span>
                                    </label>
                                @else
                                    <label class="nc-toggle">
                                        <input type="checkbox" name="settings[{{ $type->id }}][whatsapp]"
                                            {{ $setting && $setting->send_whatsapp ? 'checked' : '' }}>
                                        <span class="nc-toggle-slider"></span>
                                    </label>
                                @endif
                            </td>

                            {{-- Push Toggle --}}
                            <td class="nc-channel-cell">
                                @if(!$isFcmAvailable || !$school->fcm_enabled)
                                    <label class="nc-toggle">
                                        <input type="checkbox" name="settings[{{ $type->id }}][push]" disabled
                                            {{ $setting && $setting->send_push ? 'checked' : '' }}>
                                        <span class="nc-toggle-slider"></span>
                                    </label>
                                @else
                                    <label class="nc-toggle">
                                        <input type="checkbox" name="settings[{{ $type->id }}][push]"
                                            {{ $setting && $setting->send_push ? 'checked' : '' }}>
                                        <span class="nc-toggle-slider"></span>
                                    </label>
                                @endif
                            </td>

                            {{-- Actions --}}
                            <td class="nc-channel-cell">
                                @if(in_array($type->name, $templatableTypes ?? []))
                                <button type="button" class="nc-action-btn btn-edit-template"
                                    data-type-id="{{ $type->id }}"
                                    data-type-label="{{ ucwords(str_replace('_', ' ', $type->name)) }}"
                                    title="Customize the message content for this alert">
                                    <i class="fas fa-edit"></i> Edit
                                </button>
                                @else
                                <span class="text-muted" style="font-size: 0.78rem;">—</span>
                                @endif
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="9" class="text-center text-muted py-4">No notification types found. Please contact Super Admin.</td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            {{-- Save Footer --}}
            <div class="nc-save-footer">
                <div class="nc-footer-hints">
                    <i class="fas fa-info-circle"></i> SMS unlocks when you activate your own SMS gateway above, or when the provider enables platform SMS for your school.<br>
                    <i class="fas fa-info-circle"></i> Email unlocks when you activate your own Custom SMTP above, or when the provider enables platform email for your school. Login credentials, OTP and password-reset emails always work.<br>
                    <i class="fas fa-info-circle"></i> WhatsApp requires the API configuration to be active above.<br>
                    <i class="fas fa-info-circle"></i> Push requires Firebase to be enabled above.
                </div>
                <button type="submit" class="nc-btn nc-btn-primary">
                    <i class="fas fa-save"></i> Save Notification Preferences
                </button>
            </div>
        </div>
    </form>

</div>
{{-- End .ncenter-page --}}


<!-- TEST SMTP MODAL -->
<div class="modal fade" id="testMailModal" tabindex="-1" role="dialog" aria-labelledby="testMailModalLabel" aria-hidden="true">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <div class="modal-header bg-info">
                <h5 class="modal-title text-white" id="testMailModalLabel">Test SMTP Configuration</h5>
                <button type="button" class="close text-white" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body">
                <div class="alert alert-warning">
                    <small><i class="fas fa-exclamation-triangle"></i> This uses the values currently entered in the form, even if they aren't saved yet.</small>
                </div>
                <div class="form-group">
                    <label>Recipient Email Address</label>
                    <input type="email" id="mail_test_address" class="form-control" placeholder="e.g. test@example.com" required>
                    <small class="text-muted">Enter a valid email address to receive a test email.</small>
                </div>
                <div id="mail_test_result"></div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-dismiss="modal">Close</button>
                <button type="button" class="btn btn-primary" id="btnSendMailTest" onclick="sendMailTest()">
                    <i class="fas fa-paper-plane"></i> Send Test Email
                </button>
            </div>
        </div>
    </div>
</div>

<!-- TEST WHATSAPP MODAL -->
<div class="modal fade" id="testWaModal" tabindex="-1" role="dialog" aria-labelledby="testWaModalLabel" aria-hidden="true">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <div class="modal-header bg-info">
                <h5 class="modal-title text-white" id="testWaModalLabel">Test WhatsApp Configuration</h5>
                <button type="button" class="close text-white" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body">
                <div class="alert alert-warning">
                    <small><i class="fas fa-exclamation-triangle"></i> This uses the values currently entered in the form, even if they aren't saved yet.</small>
                </div>
                <div class="form-group">
                    <label>Recipient Phone Number</label>
                    <input type="text" id="wa_test_number" class="form-control" placeholder="e.g. 62812345678" required>
                    <small class="text-muted">Enter a number (with country code) to receive a test message.</small>
                </div>
                <div id="wa_test_result"></div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-dismiss="modal">Close</button>
                <button type="button" class="btn btn-primary" id="btnSendWaTest" onclick="sendWaTest()">
                    <i class="fas fa-paper-plane"></i> Send Test Message
                </button>
            </div>
        </div>
    </div>
</div>

<!-- TEST SMS MODAL -->
<div class="modal fade" id="testSmsModal" tabindex="-1" role="dialog" aria-labelledby="testSmsModalLabel" aria-hidden="true">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <div class="modal-header bg-info">
                <h5 class="modal-title text-white" id="testSmsModalLabel">Test SMS Configuration</h5>
                <button type="button" class="close text-white" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body">
                <div class="alert alert-warning">
                    <small><i class="fas fa-exclamation-triangle"></i> This uses the values currently entered in the SMS form, even if they aren't saved yet.</small>
                </div>
                <div class="form-group">
                    <label>Recipient Phone Number</label>
                    <input type="text" id="sms_test_number" class="form-control" placeholder="e.g. +919876543210" required>
                    <small class="text-muted">Enter a number (with country code) to receive a test SMS.</small>
                </div>
                <div class="form-group">
                    <label>DLT Template ID <small class="text-muted">(India — required by DLT providers)</small></label>
                    <input type="text" id="sms_test_dlt" class="form-control" placeholder="e.g. 1234567890123456789">
                    <small class="text-muted">Fills the <code>[dlt_template_id]</code> placeholder in your API URL.</small>
                </div>
                <div class="form-group">
                    <label>Message <small class="text-muted">(optional — must match the registered DLT template wording)</small></label>
                    <textarea id="sms_test_message" class="form-control" rows="2" placeholder="Leave blank for a generic test message"></textarea>
                </div>
                <div id="sms_test_result"></div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-dismiss="modal">Close</button>
                <button type="button" class="btn btn-primary" id="btnSendSmsTest" onclick="sendSmsTest()">
                    <i class="fas fa-paper-plane"></i> Send Test SMS
                </button>
            </div>
        </div>
    </div>
</div>

<!-- HOW IT WORKS MODAL -->
<div class="modal fade" id="howItWorksModal" tabindex="-1" role="dialog" aria-labelledby="howItWorksModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg" role="document">
        <div class="modal-content border-0 shadow-lg">
            <div class="modal-header bg-gradient-info text-white">
                <h5 class="modal-title font-weight-bold" id="howItWorksModalLabel">
                    <i class="fas fa-satellite-dish mr-2"></i> Understanding the Notification Priority Engine
                </h5>
                <button type="button" class="close text-white" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body bg-light">
                <div class="card shadow-sm border-success mb-4">
                    <div class="card-body">
                         <h6 class="font-weight-bold text-dark border-bottom pb-2"><i class="fas fa-cogs text-success mr-2"></i> 1. The Gateway Providers (Top Forms)</h6>
                         <p class="text-sm text-muted mb-2">Before the system can physically send messages, you must configure the "delivery pipes":</p>
                         <ul class="text-sm text-muted pl-3 mb-0">
                             <li><strong>WhatsApp Config:</strong> Requires an active API key from the MPWA/Baileys Gateway to bridge the connection.</li>
                             <li><strong>SMTP Config:</strong> Requires a valid email server (like Gmail App Passwords, Amazon SES, or Mailgun) to dispatch mass emails securely without hitting spam filters.</li>
                         </ul>
                    </div>
                </div>

                <div class="card shadow-sm border-primary mb-4">
                    <div class="card-body">
                         <h6 class="font-weight-bold text-dark border-bottom pb-2"><i class="fas fa-table text-primary mr-2"></i> 2. The Automation Matrix (Bottom Grid)</h6>
                         <p class="text-sm text-muted mb-2">Once Gateways are active, the Matrix controls <strong>when</strong> messages fire. For example, you can configure the system to send an automated <strong>Push Notification</strong> and <strong>WhatsApp</strong> when a student is marked Absent, while totally disabling standard SMS to save carrier money.</p>
                         <p class="text-sm mb-0 text-danger font-weight-bold border p-2 bg-white rounded"><i class="fas fa-lock mr-1"></i> If a toggle in the matrix is locked (grayed out with a padlock), it means the Super Admin has restricted that specific delivery channel for your subscription tier.</p>
                    </div>
                </div>

                <div class="card shadow-sm border-warning mb-0">
                    <div class="card-body">
                         <h6 class="font-weight-bold text-dark border-bottom pb-2"><i class="fas fa-bus text-warning mr-2"></i> 3. Proximity GPS Alerts</h6>
                         <p class="text-sm text-muted mb-0">If the Parent App and Transport Module are active, the system constantly tracks the Driver App's coordinates. When the bus physically breaches the <strong>Distance (km)</strong> radius you define around a given student's home stop, it immediately pushes a 'Bus is Arriving' alert to their parent's smartphone.</p>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline-secondary" data-dismiss="modal">Close Explanation</button>
            </div>
        </div>
    </div>
</div>

<!-- TEMPLATE EDITOR MODAL -->
<div class="modal fade" id="templateEditorModal" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-lg" role="document">
        <div class="modal-content">
            <div class="modal-header bg-primary">
                <h5 class="modal-title text-white">
                    <i class="fas fa-edit mr-1"></i> Customize Message: <span id="tplTypeLabel"></span>
                </h5>
                <button type="button" class="close text-white" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body">
                <div id="tplLoading" class="text-center py-4">
                    <i class="fas fa-spinner fa-spin fa-2x text-muted"></i>
                </div>

                <div id="tplEditorBody" style="display:none;">
                    <div class="callout callout-info py-2">
                        <small><i class="fas fa-info-circle"></i> Click a variable to insert it into the focused message.
                            Leave a message <strong>blank</strong> to revert that channel to the system default.
                            Changes apply only when the channel is set <strong>Active</strong>.</small>
                    </div>

                    <div class="mb-3">
                        <strong class="text-sm">Available variables:</strong><br>
                        <span id="tplVars"></span>
                    </div>

                    <ul class="nav nav-tabs">
                        <li class="nav-item"><a class="nav-link active" data-toggle="tab" href="#tab-sms"><i class="fas fa-sms"></i> SMS</a></li>
                        <li class="nav-item"><a class="nav-link" data-toggle="tab" href="#tab-whatsapp"><i class="fab fa-whatsapp"></i> WhatsApp</a></li>
                        <li class="nav-item"><a class="nav-link" data-toggle="tab" href="#tab-push"><i class="fas fa-bell"></i> Push</a></li>
                    </ul>

                    <div class="tab-content border border-top-0 p-3">
                        {{-- SMS --}}
                        <div class="tab-pane fade show active" id="tab-sms">
                            <div class="custom-control custom-switch mb-2">
                                <input type="checkbox" class="custom-control-input tpl-active" id="active_sms" data-channel="sms">
                                <label class="custom-control-label" for="active_sms">Active (use this custom SMS)</label>
                            </div>
                            <div class="form-group">
                                <label>Message</label>
                                <textarea class="form-control tpl-body" data-channel="sms" rows="4"></textarea>
                            </div>
                            <div class="form-group">
                                <label>DLT Template ID <small class="text-muted">(India regulatory — optional)</small></label>
                                <input type="text" class="form-control tpl-extra" id="dlt_sms" placeholder="e.g. 1234567890123456789">
                            </div>
                            <strong class="text-sm">Preview:</strong>
                            <div class="bg-light p-2 border rounded tpl-preview text-sm" data-for="sms" style="white-space:pre-wrap;"></div>
                        </div>

                        {{-- WhatsApp --}}
                        <div class="tab-pane fade" id="tab-whatsapp">
                            <div class="custom-control custom-switch mb-2">
                                <input type="checkbox" class="custom-control-input tpl-active" id="active_whatsapp" data-channel="whatsapp">
                                <label class="custom-control-label" for="active_whatsapp">Active (use this custom WhatsApp)</label>
                            </div>
                            <div class="form-group">
                                <label>Provider</label>
                                <select class="form-control tpl-extra" id="wa_provider">
                                    <option value="">Default (free text / SendWAPI)</option>
                                    <option value="sendwapi">SendWAPI</option>
                                    <option value="meta_cloud">Meta Cloud API (Official)</option>
                                    <option value="360dialog">360dialog</option>
                                </select>
                            </div>
                            <div class="form-group">
                                <label>Message <small class="text-muted">(free-text body / fallback)</small></label>
                                <textarea class="form-control tpl-body" data-channel="whatsapp" rows="4"></textarea>
                            </div>
                            <div id="waMetaFields" style="display:none;">
                                <div class="callout callout-warning py-2">
                                    <small><i class="fas fa-exclamation-triangle"></i> Meta Official requires a <strong>pre-approved template</strong>.
                                        Enter the exact template name, language code, and the variable→position map.</small>
                                </div>
                                <div id="waMetaCredsStatus">
                                    <div class="alert alert-success py-2 wa-creds-meta" style="display:none;">
                                        <small><i class="fas fa-check-circle"></i> Meta Cloud credentials are configured for your school.</small>
                                    </div>
                                    <div class="alert alert-danger py-2 wa-creds-meta-missing" style="display:none;">
                                        <small><i class="fas fa-exclamation-circle"></i> <strong>No Meta Cloud credentials saved yet</strong> — this template will
                                            silently fall back to the free-text gateway. Add your <strong>Phone Number ID</strong> and <strong>Access Token</strong>
                                            in <em>Channel Configuration → WhatsApp Custom API Configuration</em> on this page.</small>
                                    </div>
                                    <div class="alert alert-success py-2 wa-creds-360" style="display:none;">
                                        <small><i class="fas fa-check-circle"></i> 360dialog API key is configured for your school.</small>
                                    </div>
                                    <div class="alert alert-danger py-2 wa-creds-360-missing" style="display:none;">
                                        <small><i class="fas fa-exclamation-circle"></i> <strong>No 360dialog API key saved yet</strong> — this template will
                                            silently fall back to the free-text gateway. Add it in
                                            <em>Channel Configuration → WhatsApp Custom API Configuration</em> on this page.</small>
                                    </div>
                                </div>
                                <div class="row">
                                    <div class="col-md-6 form-group">
                                        <label>Meta Template Name</label>
                                        <input type="text" class="form-control tpl-extra" id="wa_meta_name" placeholder="e.g. exam_result">
                                    </div>
                                    <div class="col-md-6 form-group">
                                        <label>Template Language</label>
                                        <input type="text" class="form-control tpl-extra" id="wa_meta_lang" placeholder="en">
                                    </div>
                                </div>
                                <div class="form-group">
                                    <label>Components Map (JSON)</label>
                                    <textarea class="form-control tpl-extra" id="wa_meta_components" rows="3" placeholder='{"body":["student_name","exam"]}'></textarea>
                                    <small class="text-muted">Maps each <code>@{{1}},@{{2}}</code> slot to a variable, e.g. <code>{"body":["student_name","exam"]}</code>.</small>
                                </div>
                            </div>
                            <strong class="text-sm">Preview:</strong>
                            <div class="bg-light p-2 border rounded tpl-preview text-sm" data-for="whatsapp" style="white-space:pre-wrap;"></div>
                        </div>

                        {{-- Push --}}
                        <div class="tab-pane fade" id="tab-push">
                            <div class="custom-control custom-switch mb-2">
                                <input type="checkbox" class="custom-control-input tpl-active" id="active_push" data-channel="push">
                                <label class="custom-control-label" for="active_push">Active (use this custom Push)</label>
                            </div>
                            <div class="form-group">
                                <label>Title</label>
                                <input type="text" class="form-control tpl-extra" id="push_subject">
                            </div>
                            <div class="form-group">
                                <label>Body</label>
                                <textarea class="form-control tpl-body" data-channel="push" rows="3"></textarea>
                            </div>
                            <strong class="text-sm">Preview:</strong>
                            <div class="bg-light p-2 border rounded tpl-preview text-sm" data-for="push" style="white-space:pre-wrap;"></div>
                        </div>
                    </div>
                </div>

                <div id="tplError" class="alert alert-danger mt-3" style="display:none;"></div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-dismiss="modal">Close</button>
                <button type="button" class="btn btn-primary" id="btnSaveTemplates">
                    <i class="fas fa-save"></i> Save Templates
                </button>
            </div>
        </div>
    </div>
</div>
@stop

@section('js')
<script>
    // ─── Hide default content header ───
    document.querySelector('.content-wrapper')?.classList.add('ncenter-page-active');

    // ─── Panel Toggle ───
    function toggleNcPanel(panelId) {
        var panel = document.getElementById(panelId);
        if (panel) {
            panel.classList.toggle('nc-panel-open');
        }
    }

    // ─── Channel Config Section Toggle ───
    var ncChannelVisible = false;
    $(document).ready(function() {
        $('#ncChannelToggleBtn').on('click', function(e) {
            e.preventDefault();
            ncChannelVisible = !ncChannelVisible;
            $('#ncChannelToggleText').text(ncChannelVisible ? 'Hide Channel Configuration' : 'Show Channel Configuration');
            $('#ncChannelConfig').slideToggle(300);
        });
    });

    // ─── Category Filter ───
    $(document).on('click', '.nc-cat-btn', function() {
        $('.nc-cat-btn').removeClass('active');
        $(this).addClass('active');
        var cat = $(this).data('category');
        if (cat === 'all') {
            $('.nc-alert-row').show();
        } else {
            $('.nc-alert-row').hide();
            $('.nc-alert-row[data-category="' + cat + '"]').show();
        }
    });

    // ─── Search ───
    $('#ncSearchInput').on('input', function() {
        var query = $(this).val().toLowerCase().trim();
        // Reset category filter to "All"
        if (query.length > 0) {
            $('.nc-cat-btn').removeClass('active');
            $('.nc-cat-btn[data-category="all"]').addClass('active');
        }
        $('.nc-alert-row').each(function() {
            var text = $(this).data('name');
            $(this).toggle(text.indexOf(query) !== -1);
        });
    });

    // ─── Own-WhatsApp/SMS provider fieldset swapping lives in small vanilla
    // scripts right next to the pickers (works even if this block fails). ───
    function activeWaCredentials() {
        var creds = {};
        $('.wa-provider-fieldset[data-provider="' + $('#wa_provider_select').val() + '"]')
            .find('input, select, textarea').each(function () {
                var match = /^whatsapp_config\[credentials\]\[(.+)\]$/.exec($(this).attr('name') || '');
                if (match) { creds[match[1]] = $(this).val(); }
            });
        return creds;
    }

    // ─── Test Functions (preserved from original) ───
    function sendWaTest() {
        let provider = $('#wa_provider_select').val();
        let credentials = activeWaCredentials();
        let testNumber = $('#wa_test_number').val();

        if (!testNumber) {
            $('#wa_test_result').html('<div class="alert alert-danger">Please enter a test number.</div>');
            return;
        }

        let btn = $('#btnSendWaTest');
        let originalText = btn.html();
        btn.prop('disabled', true).html('<i class="fas fa-spinner fa-spin"></i> Sending...');
        $('#wa_test_result').html('');

        $.ajax({
            url: "{{ route('school.settings.notifications.test-whatsapp') }}",
            type: "POST",
            data: {
                _token: "{{ csrf_token() }}",
                provider: provider,
                credentials: credentials,
                test_number: testNumber
            },
            success: function(response) {
                if (response.status === 'success') {
                    $('#wa_test_result').html('<div class="alert alert-success">' + response.message + '</div>');
                } else {
                    $('#wa_test_result').html('<div class="alert alert-danger">' + response.message + '</div>');
                }
            },
            error: function(xhr) {
                let err = xhr.responseJSON ? xhr.responseJSON.message : 'Unknown server error';
                $('#wa_test_result').html('<div class="alert alert-danger">' + err + '</div>');
            },
            complete: function() {
                btn.prop('disabled', false).html(originalText);
            }
        });
    }

    function sendMailTest() {
        let mailConfig = {
            host: $('input[name="mail_config[host]"]').val(),
            port: $('input[name="mail_config[port]"]').val(),
            encryption: $('select[name="mail_config[encryption]"]').val(),
            username: $('input[name="mail_config[username]"]').val(),
            password: $('input[name="mail_config[password]"]').val(),
            from_address: $('input[name="mail_config[from_address]"]').val(),
            from_name: $('input[name="mail_config[from_name]"]').val(),
            allow_insecure: $('#allow_insecure').is(':checked') ? 1 : 0,
        };
        let testEmail = $('#mail_test_address').val();

        if (!mailConfig.host || !mailConfig.port || !mailConfig.username || !mailConfig.password || !testEmail) {
            $('#mail_test_result').html('<div class="alert alert-danger">Please fill in all SMTP fields and the test email.</div>');
            return;
        }

        let btn = $('#btnSendMailTest');
        let originalText = btn.html();
        btn.prop('disabled', true).html('<i class="fas fa-spinner fa-spin"></i> Sending...');
        $('#mail_test_result').html('');

        $.ajax({
            url: "{{ route('school.settings.notifications.test-mail') }}",
            type: "POST",
            data: {
                _token: "{{ csrf_token() }}",
                mail_config: mailConfig,
                test_email: testEmail
            },
            success: function(response) {
                if (response.status === 'success') {
                    $('#mail_test_result').html('<div class="alert alert-success">' + response.message + '</div>');
                } else {
                    $('#mail_test_result').html('<div class="alert alert-danger">' + response.message + '</div>');
                }
            },
            error: function(xhr) {
                let err = xhr.responseJSON ? xhr.responseJSON.message : 'Unknown server error';
                $('#mail_test_result').html('<div class="alert alert-danger">' + err + '</div>');
            },
            complete: function() {
                btn.prop('disabled', false).html(originalText);
            }
        });
    }

    function activeSmsCredentials() {
        var creds = {};
        $('.sms-provider-fieldset[data-provider="' + $('#sms_provider_select').val() + '"]')
            .find('input, select, textarea').each(function () {
                var match = /^credentials\[(.+)\]$/.exec($(this).attr('name') || '');
                if (match) { creds[match[1]] = $(this).val(); }
            });
        return creds;
    }

    function sendSmsTest() {
        let provider = $('#sms_provider_select').val();
        let credentials = activeSmsCredentials();
        let testNumber = $('#sms_test_number').val();

        if (!testNumber) {
            $('#sms_test_result').html('<div class="alert alert-danger">Please enter a test number.</div>');
            return;
        }

        // DLT rule: with a template id, the operator only delivers the EXACT
        // registered wording — a generic test text is silently discarded even
        // though the panel reports success. Force the school to paste it.
        if ($('#sms_test_dlt').val().trim() && !$('#sms_test_message').val().trim()) {
            $('#sms_test_result').html('<div class="alert alert-warning"><small><i class="fas fa-exclamation-triangle"></i> You entered a DLT Template ID but left the Message blank. The operator only delivers the <strong>exact registered template wording</strong> — a generic test message will show "sent" but never arrive. Paste the registered template text into the Message box, then send.</small></div>');
            return;
        }

        let btn = $('#btnSendSmsTest');
        let originalText = btn.html();
        btn.prop('disabled', true).html('<i class="fas fa-spinner fa-spin"></i> Sending...');
        $('#sms_test_result').html('');

        $.ajax({
            url: "{{ route('school.settings.notifications.test-sms') }}",
            type: "POST",
            data: {
                _token: "{{ csrf_token() }}",
                provider: provider,
                credentials: credentials,
                test_number: testNumber,
                dlt_template_id: $('#sms_test_dlt').val(),
                test_message: $('#sms_test_message').val()
            },
            success: function(response) {
                let cls = response.status === 'success' ? 'success' : 'danger';
                $('#sms_test_result').html('<div class="alert alert-' + cls + '">' + response.message + '</div>');
            },
            error: function(xhr) {
                let err = xhr.responseJSON ? xhr.responseJSON.message : 'Unknown server error';
                $('#sms_test_result').html('<div class="alert alert-danger">' + err + '</div>');
            },
            complete: function() {
                btn.prop('disabled', false).html(originalText);
            }
        });
    }

    /* =====================  NOTIFICATION TEMPLATE EDITOR  ===================== */
    const tplEditBase = "{{ url('school/notification-templates') }}";
    // Build placeholder delimiters at runtime so Blade never sees them.
    const TPL_OB = '{' + '{', TPL_CB = '}' + '}';
    let tplCurrentTypeId = null;
    let tplSample = {};
    let tplLastBody = null;

    $(document).on('click', '.btn-edit-template', function () {
        tplCurrentTypeId = $(this).data('type-id');
        $('#tplTypeLabel').text($(this).data('type-label'));
        openTemplateEditor(tplCurrentTypeId);
    });

    function openTemplateEditor(typeId) {
        $('#tplError').hide().text('');
        $('#tplLoading').show();
        $('#tplEditorBody').hide();
        $('#templateEditorModal').modal('show');

        $.get(tplEditBase + '/' + typeId)
            .done(function (res) {
                tplSample = res.sample || {};
                renderTplVariables(res.variables || []);

                fillChannel('sms', res.channels.sms);
                fillChannel('whatsapp', res.channels.whatsapp);
                fillChannel('push', res.channels.push);

                $('#dlt_sms').val(res.channels.sms.dlt_template_id || '');
                $('#wa_provider').val(res.channels.whatsapp.provider || '');
                $('#wa_meta_name').val(res.channels.whatsapp.meta_template_name || '');
                $('#wa_meta_lang').val(res.channels.whatsapp.meta_template_language || '');
                $('#wa_meta_components').val(res.channels.whatsapp.meta_components || '');
                $('#push_subject').val(res.channels.push.subject || '');

                toggleWaMeta();
                updateAllPreviews();
                $('#tplLoading').hide();
                $('#tplEditorBody').show();
            })
            .fail(function (xhr) {
                $('#tplLoading').hide();
                $('#tplError').show().text((xhr.responseJSON && xhr.responseJSON.message) || 'Failed to load templates.');
            });
    }

    function fillChannel(ch, data) {
        data = data || {};
        $('.tpl-body[data-channel="' + ch + '"]').val(data.body || '');
        $('#active_' + ch).prop('checked', !!data.is_active);
    }

    function renderTplVariables(vars) {
        let html = '';
        vars.forEach(function (v) {
            let token = TPL_OB + v.name + TPL_CB;
            html += '<span class="badge badge-info mr-1 mb-1 tpl-var" style="cursor:pointer;" title="' + v.label + '">' + token + '</span> ';
        });
        $('#tplVars').html(html || '<span class="text-muted text-sm">No variables.</span>');
    }

    $(document).on('focus', '.tpl-body', function () { tplLastBody = this; });

    $(document).on('click', '.tpl-var', function () {
        let token = $(this).text();
        let target = tplLastBody || $('.tab-pane.active .tpl-body')[0];
        if (!target) return;
        let start = target.selectionStart, end = target.selectionEnd, val = target.value;
        target.value = val.substring(0, start) + token + val.substring(end);
        target.selectionStart = target.selectionEnd = start + token.length;
        target.focus();
        updateAllPreviews();
    });

    $(document).on('input', '.tpl-body', updateAllPreviews);

    function updateAllPreviews() {
        ['sms', 'whatsapp', 'push'].forEach(function (ch) {
            let body = $('.tpl-body[data-channel="' + ch + '"]').val() || '';
            $('.tpl-preview[data-for="' + ch + '"]').text(renderPreview(body));
        });
    }

    function renderPreview(body) {
        return body.replace(/\{\{\s*([a-zA-Z0-9_]+)\s*\}\}/g, function (m, name) {
            return (tplSample[name] !== undefined) ? tplSample[name] : '';
        });
    }

    $(document).on('change', '#wa_provider', toggleWaMeta);
    // Credential presence, injected server-side so the editor can warn about
    // the silent free-text fallback before the school saves a Meta template.
    const WA_HAS_META_CREDS = {{ $hasMetaCreds ? 'true' : 'false' }};
    const WA_HAS_360_CREDS  = {{ $has360Creds ? 'true' : 'false' }};
    function toggleWaMeta() {
        let p = $('#wa_provider').val();
        $('#waMetaFields').toggle(p === 'meta_cloud' || p === '360dialog');
        $('.wa-creds-meta').toggle(p === 'meta_cloud' && WA_HAS_META_CREDS);
        $('.wa-creds-meta-missing').toggle(p === 'meta_cloud' && !WA_HAS_META_CREDS);
        $('.wa-creds-360').toggle(p === '360dialog' && WA_HAS_360_CREDS);
        $('.wa-creds-360-missing').toggle(p === '360dialog' && !WA_HAS_360_CREDS);
    }

    // Verify Meta Cloud credentials (no message sent — Graph API lookup only).
    function verifyMetaWa() {
        let phoneId = $('#wa_meta_phone_id').val();
        let token = $('#wa_meta_token').val();

        if (!phoneId || !token) {
            $('#wa_meta_test_result').html('<div class="alert alert-danger py-2"><small>Please fill in the Meta Phone Number ID and Access Token first.</small></div>');
            return;
        }

        let btn = $('#btnVerifyMeta');
        let originalText = btn.html();
        btn.prop('disabled', true).html('<i class="fas fa-spinner fa-spin"></i> Verifying...');
        $('#wa_meta_test_result').html('');

        $.ajax({
            url: "{{ route('school.settings.notifications.test-whatsapp-meta') }}",
            type: "POST",
            data: {
                _token: "{{ csrf_token() }}",
                phone_number_id: phoneId,
                access_token: token
            },
            success: function(response) {
                let cls = response.status === 'success' ? 'success' : 'danger';
                $('#wa_meta_test_result').html('<div class="alert alert-' + cls + ' py-2"><small>' + response.message + '</small></div>');
            },
            error: function(xhr) {
                let err = xhr.responseJSON ? (xhr.responseJSON.message || 'Validation error') : 'Unknown server error';
                $('#wa_meta_test_result').html('<div class="alert alert-danger py-2"><small>' + err + '</small></div>');
            },
            complete: function() {
                btn.prop('disabled', false).html(originalText);
            }
        });
    }

    $('#btnSaveTemplates').on('click', function () {
        let btn = $(this), orig = btn.html();
        $('#tplError').hide().text('');

        let channels = {
            sms: {
                body: $('.tpl-body[data-channel="sms"]').val(),
                is_active: $('#active_sms').is(':checked') ? 1 : 0,
                dlt_template_id: $('#dlt_sms').val()
            },
            whatsapp: {
                body: $('.tpl-body[data-channel="whatsapp"]').val(),
                is_active: $('#active_whatsapp').is(':checked') ? 1 : 0,
                provider: $('#wa_provider').val(),
                meta_template_name: $('#wa_meta_name').val(),
                meta_template_language: $('#wa_meta_lang').val(),
                meta_components: $('#wa_meta_components').val()
            },
            push: {
                body: $('.tpl-body[data-channel="push"]').val(),
                is_active: $('#active_push').is(':checked') ? 1 : 0,
                subject: $('#push_subject').val()
            }
        };

        btn.prop('disabled', true).html('<i class="fas fa-spinner fa-spin"></i> Saving...');

        $.ajax({
            url: tplEditBase + '/' + tplCurrentTypeId,
            type: 'PUT',
            data: { _token: "{{ csrf_token() }}", channels: channels },
            success: function (res) {
                btn.prop('disabled', false).html(orig);
                if (res.status === 'success') {
                    $('#templateEditorModal').modal('hide');
                    $('#tplError').hide();
                    (typeof toastr !== 'undefined') ? toastr.success(res.message) : alert(res.message);
                } else {
                    $('#tplError').show().text(res.message);
                }
            },
            error: function (xhr) {
                btn.prop('disabled', false).html(orig);
                $('#tplError').show().text((xhr.responseJSON && xhr.responseJSON.message) || 'Save failed.');
            }
        });
    });
</script>
@stop