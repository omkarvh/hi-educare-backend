@extends('adminlte::page')
@section('title', $chatbotName)

@section('content_header')
@stop

@section('css')
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
<style>
    /* ─── Theme Variables ─── */
    :root {
        --bg-primary: #0a0a1a;
        --bg-sidebar: rgba(15, 15, 35, 0.8);
        --bg-topbar: rgba(15,15,35,0.6);
        --bg-input-area: rgba(15,15,35,0.5);
        --bg-input: rgba(255,255,255,0.04);
        --bg-input-focus: rgba(255,255,255,0.06);
        --bg-msg-ai: rgba(255,255,255,0.05);
        --bg-conv-hover: rgba(255,255,255,0.05);
        --bg-conv-active: rgba(108,99,255,0.15);
        --bg-chip: rgba(108,99,255,0.06);
        --bg-chip-hover: rgba(108,99,255,0.2);
        --bg-feedback: rgba(255,255,255,0.06);
        --bg-typing: rgba(255,255,255,0.05);
        --border-main: rgba(255,255,255,0.06);
        --border-input: rgba(255,255,255,0.08);
        --border-chip: rgba(108,99,255,0.25);
        --border-conv-active: rgba(108,99,255,0.2);
        --text-primary: #e5e7eb;
        --text-secondary: #9ca3af;
        --text-muted: #6b7280;
        --text-conv-title: #d1d5db;
        --text-input: #e5e7eb;
        --text-placeholder: #4b5563;
        --text-welcome-sub: #6b7280;
        --text-chip: var(--tpl-primary-border);
        --avatar-bg: #0a0a1a;
        --orb-opacity: 0.25;
        --scrollbar-thumb: rgba(255,255,255,0.08);
        --mode-badge-bg: rgba(108,99,255,0.1);
        --mode-badge-border: rgba(108,99,255,0.2);
        --toggle-bg: rgba(255,255,255,0.06);
        --toggle-border: rgba(255,255,255,0.12);
        --toggle-color: #9ca3af;
    }

    .light-mode {
        --bg-primary: #f0f2f5;
        --bg-sidebar: rgba(255, 255, 255, 0.95);
        --bg-topbar: rgba(255,255,255,0.9);
        --bg-input-area: rgba(255,255,255,0.8);
        --bg-input: rgba(0,0,0,0.03);
        --bg-input-focus: rgba(0,0,0,0.05);
        --bg-msg-ai: rgba(0,0,0,0.04);
        --bg-conv-hover: rgba(0,0,0,0.04);
        --bg-conv-active: rgba(108,99,255,0.1);
        --bg-chip: rgba(108,99,255,0.06);
        --bg-chip-hover: rgba(108,99,255,0.12);
        --bg-feedback: rgba(0,0,0,0.05);
        --bg-typing: rgba(0,0,0,0.04);
        --border-main: rgba(0,0,0,0.08);
        --border-input: rgba(0,0,0,0.1);
        --border-chip: rgba(108,99,255,0.2);
        --border-conv-active: rgba(108,99,255,0.25);
        --text-primary: #1f2937;
        --text-secondary: #6b7280;
        --text-muted: #9ca3af;
        --text-conv-title: #374151;
        --text-input: #1f2937;
        --text-placeholder: #9ca3af;
        --text-welcome-sub: #6b7280;
        --text-chip: var(--tpl-primary);
        --avatar-bg: #f0f2f5;
        --orb-opacity: 0.12;
        --scrollbar-thumb: rgba(0,0,0,0.1);
        --mode-badge-bg: rgba(108,99,255,0.08);
        --mode-badge-border: rgba(108,99,255,0.15);
        --toggle-bg: rgba(0,0,0,0.04);
        --toggle-border: rgba(0,0,0,0.1);
        --toggle-color: #6b7280;
    }

    /* Reset AdminLTE defaults */
    .content-wrapper { background: var(--bg-primary) !important; }
    .content-header { padding: 0 !important; margin: 0 !important; }
    .content { padding: 0 !important; }
    * { font-family: 'Inter', sans-serif; }

    /* ─── Animated background ─── */
    .ai-bg {
        position: fixed; top: 0; left: 0; right: 0; bottom: 0;
        z-index: 0; overflow: hidden; pointer-events: none;
    }
    .ai-bg .orb {
        position: absolute; border-radius: 50%;
        filter: blur(80px); opacity: var(--orb-opacity);
        animation: orbFloat 12s ease-in-out infinite;
    }
    .ai-bg .orb-1 {
        width: 400px; height: 400px;
        background: radial-gradient(circle, #6c63ff, #3b2fd4);
        top: -100px; right: -80px; animation-duration: 14s;
    }
    .ai-bg .orb-2 {
        width: 300px; height: 300px;
        background: radial-gradient(circle, #00d4ff, #0091ff);
        bottom: -50px; left: -60px; animation-duration: 16s; animation-delay: -4s;
    }
    .ai-bg .orb-3 {
        width: 200px; height: 200px;
        background: radial-gradient(circle, #a855f7, var(--tpl-primary-2));
        top: 40%; left: 30%; animation-duration: 18s; animation-delay: -8s;
    }
    @keyframes orbFloat {
        0%, 100% { transform: translate(0, 0) scale(1); }
        33% { transform: translate(30px, -40px) scale(1.1); }
        66% { transform: translate(-20px, 20px) scale(0.95); }
    }

    /* ─── Chat container ─── */
    .chat-wrapper {
        position: relative; z-index: 1; display: flex;
        height: calc(100vh - 57px); min-height: 500px;
    }

    /* ─── Sidebar ─── */
    .chat-sidebar {
        width: 270px; background: var(--bg-sidebar);
        backdrop-filter: blur(20px);
        border-right: 1px solid var(--border-main);
        display: flex; flex-direction: column; flex-shrink: 0;
    }
    .sidebar-top {
        padding: 16px; border-bottom: 1px solid var(--border-main);
    }
    .btn-new-chat {
        width: 100%; padding: 10px;
        border: 1px solid rgba(108, 99, 255, 0.4); border-radius: 12px;
        background: linear-gradient(135deg, rgba(108,99,255,0.15), color-mix(in srgb, var(--tpl-primary-2) 10%, transparent));
        color: #c4b5fd; font-size: 0.88rem; font-weight: 500;
        cursor: pointer; transition: all 0.3s;
        display: flex; align-items: center; justify-content: center; gap: 8px;
    }
    .btn-new-chat:hover {
        background: linear-gradient(135deg, rgba(108,99,255,0.3), color-mix(in srgb, var(--tpl-primary-2) 25%, transparent));
        border-color: rgba(108, 99, 255, 0.7); color: #fff;
        box-shadow: 0 0 20px rgba(108,99,255,0.2);
    }
    .conversation-list {
        flex: 1; overflow-y: auto; padding: 8px;
    }
    .conversation-list::-webkit-scrollbar { width: 4px; }
    .conversation-list::-webkit-scrollbar-thumb { background: var(--scrollbar-thumb); border-radius: 4px; }
    .conversation-item {
        padding: 10px 14px; border-radius: 10px;
        cursor: pointer; margin-bottom: 3px; transition: all 0.2s;
    }
    .conversation-item:hover { background: var(--bg-conv-hover); }
    .conversation-item.active {
        background: var(--bg-conv-active);
        border: 1px solid var(--border-conv-active);
    }
    .conv-title {
        font-size: 0.82rem; font-weight: 500; color: var(--text-conv-title);
        white-space: nowrap; overflow: hidden; text-overflow: ellipsis;
    }
    .conv-time { font-size: 0.7rem; color: var(--text-muted); margin-top: 2px; }
    .sidebar-bottom {
        padding: 12px 16px; border-top: 1px solid var(--border-main); text-align: center;
    }
    .mode-badge {
        display: inline-flex; align-items: center; gap: 6px;
        padding: 4px 12px; border-radius: 20px;
        background: var(--mode-badge-bg); border: 1px solid var(--mode-badge-border);
        color: #a78bfa; font-size: 0.72rem; font-weight: 500;
    }
    .mode-badge .pulse-dot {
        width: 6px; height: 6px; border-radius: 50%;
        background: #10b981; animation: pulse 2s infinite;
    }
    @keyframes pulse {
        0%, 100% { opacity: 1; transform: scale(1); }
        50% { opacity: 0.5; transform: scale(0.8); }
    }

    /* ─── Main chat ─── */
    .chat-main {
        flex: 1; display: flex; flex-direction: column;
        position: relative; overflow: hidden;
    }
    .chat-messages { flex: 1; overflow-y: auto; padding: 24px 20px; }
    .chat-messages::-webkit-scrollbar { width: 5px; }
    .chat-messages::-webkit-scrollbar-thumb { background: var(--scrollbar-thumb); border-radius: 5px; }

    /* ─── Top bar ─── */
    .chat-topbar {
        padding: 10px 20px; display: flex; align-items: center; justify-content: space-between;
        border-bottom: 1px solid var(--border-main);
        background: var(--bg-topbar); backdrop-filter: blur(20px);
    }
    .topbar-left { display: flex; align-items: center; gap: 10px; }
    .topbar-left .ai-icon {
        width: 32px; height: 32px; border-radius: 10px;
        background: linear-gradient(135deg, #7c3aed, #6d28d9);
        display: flex; align-items: center; justify-content: center;
        color: #fff; font-size: 0.85rem;
    }
    .topbar-title { font-size: 0.95rem; font-weight: 600; color: var(--text-primary); }
    .topbar-status { font-size: 0.72rem; color: #10b981; }

    .topbar-actions { display: flex; align-items: center; gap: 8px; }
    .btn-theme-toggle {
        width: 36px; height: 36px; border-radius: 10px;
        border: 1px solid var(--toggle-border);
        background: var(--toggle-bg); color: var(--toggle-color);
        cursor: pointer; display: flex; align-items: center; justify-content: center;
        font-size: 0.9rem; transition: all 0.25s;
    }
    .btn-theme-toggle:hover {
        background: rgba(108,99,255,0.15); color: #a78bfa;
        border-color: rgba(108,99,255,0.3);
    }
    .btn-kb-link {
        padding: 6px 14px; border-radius: 10px;
        border: 1px solid var(--toggle-border);
        background: var(--toggle-bg); color: var(--text-secondary);
        font-size: 0.8rem; text-decoration: none; transition: all 0.2s;
        display: flex; align-items: center; gap: 6px;
    }
    .btn-kb-link:hover {
        background: rgba(108,99,255,0.1); color: var(--text-primary); text-decoration: none;
    }

    /* ─── Welcome screen ─── */
    .welcome-screen {
        display: flex; flex-direction: column; align-items: center;
        justify-content: center; padding: 40px 20px; animation: fadeInUp 0.6s ease;
    }
    @keyframes fadeInUp {
        from { opacity: 0; transform: translateY(20px); }
        to { opacity: 1; transform: translateY(0); }
    }
    .ai-avatar-ring {
        width: 100px; height: 100px; border-radius: 50%;
        background: conic-gradient(from 0deg, #6c63ff, #00d4ff, #a855f7, #6c63ff);
        display: flex; align-items: center; justify-content: center;
        animation: ringRotate 4s linear infinite;
        margin-bottom: 24px; position: relative;
    }
    @keyframes ringRotate { from { filter: hue-rotate(0deg); } to { filter: hue-rotate(360deg); } }
    .ai-avatar-ring::after {
        content: ''; position: absolute; inset: 3px; border-radius: 50%;
        background: var(--avatar-bg);
    }
    .ai-avatar-inner {
        position: relative; z-index: 1; font-size: 2.2rem; color: #c4b5fd;
    }
    .welcome-title {
        font-size: 1.6rem; font-weight: 600;
        background: linear-gradient(135deg, #c4b5fd, var(--tpl-primary-2), #60a5fa);
        -webkit-background-clip: text; -webkit-text-fill-color: transparent;
        background-clip: text; margin-bottom: 8px;
    }
    .welcome-subtitle { color: var(--text-welcome-sub); font-size: 0.9rem; margin-bottom: 28px; }
    .suggestion-chips {
        display: flex; flex-wrap: wrap; gap: 10px;
        justify-content: center; max-width: 600px;
    }
    .suggestion-chip {
        padding: 10px 18px; border: 1px solid var(--border-chip);
        border-radius: 24px; background: var(--bg-chip);
        color: var(--text-chip); font-size: 0.84rem;
        cursor: pointer; transition: all 0.25s;
    }
    .suggestion-chip:hover {
        background: var(--bg-chip-hover); border-color: rgba(108,99,255,0.5);
        color: #fff; transform: translateY(-2px);
        box-shadow: 0 4px 15px rgba(108,99,255,0.15);
    }
    .light-mode .suggestion-chip:hover { color: var(--tpl-primary); }

    /* ─── Messages ─── */
    .message { display: flex; gap: 12px; margin-bottom: 20px; animation: msgFadeIn 0.3s ease; }
    @keyframes msgFadeIn {
        from { opacity: 0; transform: translateY(8px); }
        to { opacity: 1; transform: translateY(0); }
    }
    .message.user-msg { flex-direction: row-reverse; }
    .msg-avatar {
        width: 36px; height: 36px; border-radius: 12px;
        display: flex; align-items: center; justify-content: center;
        font-size: 0.85rem; flex-shrink: 0;
    }
    .message.user-msg .msg-avatar {
        background: linear-gradient(135deg, #3b82f6, #2563eb); color: #fff;
    }
    .message.assistant-msg .msg-avatar {
        background: linear-gradient(135deg, #7c3aed, #6d28d9); color: #fff;
        box-shadow: 0 0 12px rgba(124,58,237,0.3);
    }
    .msg-bubble {
        max-width: 70%; padding: 12px 16px; font-size: 0.9rem;
        line-height: 1.6; word-wrap: break-word;
    }
    .message.user-msg .msg-bubble {
        background: linear-gradient(135deg, #3b82f6, #2563eb); color: #fff;
        border-radius: 16px 16px 4px 16px;
    }
    .message.assistant-msg .msg-bubble {
        background: var(--bg-msg-ai);
        border: 1px solid var(--border-input); color: var(--text-primary);
        border-radius: 16px 16px 16px 4px; backdrop-filter: blur(10px);
    }
    .feedback-row { margin-top: 8px; display: flex; gap: 4px; }
    .feedback-row button {
        border: none; background: var(--bg-feedback);
        padding: 3px 8px; border-radius: 6px; cursor: pointer;
        font-size: 0.78rem; opacity: 0.5; transition: all 0.2s;
    }
    .feedback-row button:hover { opacity: 1; background: rgba(108,99,255,0.2); }

    /* ─── Typing indicator ─── */
    .typing-area { padding: 0 24px 4px; min-height: 30px; }
    .typing-indicator { display: none; align-items: center; gap: 12px; }
    .typing-indicator.show { display: inline-flex; }
    .typing-indicator .typing-avatar {
        width: 28px; height: 28px; border-radius: 10px;
        background: linear-gradient(135deg, #7c3aed, #6d28d9);
        display: flex; align-items: center; justify-content: center;
        font-size: 0.7rem; color: #fff;
    }
    .typing-dots {
        display: flex; gap: 4px; background: var(--bg-typing);
        padding: 8px 14px; border-radius: 12px; border: 1px solid var(--border-main);
    }
    .typing-dots span {
        width: 7px; height: 7px; border-radius: 50%;
        background: #6c63ff; animation: typingBounce 1.4s ease-in-out infinite;
    }
    .typing-dots span:nth-child(2) { animation-delay: 0.15s; }
    .typing-dots span:nth-child(3) { animation-delay: 0.3s; }
    @keyframes typingBounce {
        0%, 60%, 100% { transform: translateY(0); opacity: 0.4; }
        30% { transform: translateY(-6px); opacity: 1; }
    }

    /* ─── Input area ─── */
    .chat-input-area {
        padding: 16px 20px 20px; background: var(--bg-input-area);
        backdrop-filter: blur(20px); border-top: 1px solid var(--border-main);
    }
    .input-wrapper {
        display: flex; align-items: flex-end; gap: 10px;
        max-width: 800px; margin: 0 auto;
        background: var(--bg-input); border: 1px solid var(--border-input);
        border-radius: 16px; padding: 6px 6px 6px 18px; transition: all 0.3s;
    }
    .input-wrapper:focus-within {
        border-color: rgba(108,99,255,0.4);
        box-shadow: 0 0 20px rgba(108,99,255,0.1);
        background: var(--bg-input-focus);
    }
    .input-wrapper textarea {
        flex: 1; background: transparent; border: none; outline: none;
        color: var(--text-input); font-size: 0.9rem; resize: none;
        padding: 8px 0; font-family: 'Inter', sans-serif; max-height: 120px;
    }
    .input-wrapper textarea::placeholder { color: var(--text-placeholder); }
    .btn-send-ai {
        width: 40px; height: 40px; border-radius: 12px; border: none;
        background: linear-gradient(135deg, #6c63ff, var(--tpl-primary)); color: #fff;
        cursor: pointer; display: flex; align-items: center; justify-content: center;
        transition: all 0.2s; flex-shrink: 0;
    }
    .btn-send-ai:hover { transform: scale(1.05); box-shadow: 0 0 20px rgba(108,99,255,0.4); }
    .btn-send-ai:active { transform: scale(0.95); }

    /* ─── AI Disabled ─── */
    .ai-disabled-notice {
        display: flex; flex-direction: column; align-items: center;
        justify-content: center; height: calc(100vh - 57px); color: var(--text-muted);
    }
    .ai-disabled-notice i { font-size: 3.5rem; margin-bottom: 20px; }
    .ai-disabled-notice h3 { color: var(--text-secondary); font-weight: 600; }
    .ai-disabled-notice a { color: var(--tpl-primary-2); }

    @media (max-width: 768px) { .chat-sidebar { display: none; } }

    /* ─── Model Selector ─── */
    .model-selector {
        display: flex; align-items: center; gap: 8px;
    }
    .model-selector select {
        background: var(--bg-input); border: 1px solid var(--border-input);
        border-radius: 8px; padding: 6px 28px 6px 10px; color: var(--text-secondary);
        font-size: 0.78rem; cursor: pointer; outline: none; transition: all 0.2s;
        -webkit-appearance: none; -moz-appearance: none; appearance: none;
        background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='12' height='12' fill='%239ca3af' viewBox='0 0 16 16'%3E%3Cpath d='M8 11L3 6h10l-5 5z'/%3E%3C/svg%3E");
        background-repeat: no-repeat; background-position: right 8px center;
    }
    .model-selector select:focus {
        border-color: rgba(108,99,255,0.5); background-color: var(--bg-input-focus);
    }
    .model-selector-label {
        font-size: 0.72rem; color: var(--text-muted);
    }

    /* ─── Usage Widget ─── */
    .usage-widget {
        display: flex; align-items: center; gap: 12px; padding: 8px 16px;
        background: var(--bg-input-area); border-top: 1px solid var(--border-main);
        max-width: 800px; margin: 0 auto; font-size: 0.75rem;
    }
    .usage-widget-item {
        display: flex; align-items: center; gap: 8px; flex: 1;
    }
    .usage-widget-label { color: var(--text-muted); white-space: nowrap; }
    .usage-progress {
        flex: 1; height: 6px; background: var(--bg-input);
        border-radius: 3px; overflow: hidden; min-width: 60px;
    }
    .usage-progress-bar {
        height: 100%; border-radius: 3px; transition: width 0.3s;
        background: linear-gradient(90deg, #10b981, #34d399);
    }
    .usage-progress-bar.warning { background: linear-gradient(90deg, #f59e0b, #fbbf24); }
    .usage-progress-bar.danger { background: linear-gradient(90deg, #ef4444, #f87171); }
    .usage-text { color: var(--text-secondary); white-space: nowrap; }
    .usage-widget-hidden { display: none; }
</style>
@stop

@section('content')
<div class="ai-bg">
    <div class="orb orb-1"></div>
    <div class="orb orb-2"></div>
    <div class="orb orb-3"></div>
</div>

@if($aiEnabled !== 'true' && $aiEnabled !== '1')
    <div class="ai-disabled-notice">
        <i class="fas fa-robot"></i>
        <h3>{{ $chatbotName }} is Offline</h3>
        <p>The AI assistant is currently unavailable.<br>Browse the <a href="{{ route('parent.knowledge-base.index') }}">Knowledge Base</a> for help.</p>
    </div>
@else
<div class="chat-wrapper">
    <div class="chat-sidebar">
        <div class="sidebar-top">
            <button class="btn-new-chat" id="btn-new-chat"><i class="fas fa-plus"></i> New Chat</button>
        </div>
        <div class="conversation-list" id="conversation-list">
            @foreach($conversations as $conv)
                <div class="conversation-item" data-id="{{ $conv->id }}">
                    <div class="conv-title">{{ $conv->title }}</div>
                    <div class="conv-time">{{ $conv->created_at->diffForHumans() }}</div>
                </div>
            @endforeach
        </div>
        <div class="sidebar-bottom">
            <div class="mode-badge"><div class="pulse-dot"></div> {{ ucfirst($aiMode) }} Mode</div>
        </div>
    </div>

    <div class="chat-main">
        <div class="chat-topbar">
            <div class="topbar-left">
                @if(!empty($chatbotLogo))
                    <div class="ai-icon"><img src="{{ \App\Support\Media::url($chatbotLogo) }}" alt="" style="width:100%;height:100%;border-radius:50%;object-fit:cover;"></div>
                @else
                    <div class="ai-icon"><i class="{{ $chatbotIcon }}"></i></div>
                @endif
                <div>
                    <div class="topbar-title">{{ $chatbotName }}</div>
                    <div class="topbar-status">● Online</div>
                </div>
            </div>
            <div class="topbar-actions">

                <button class="btn-theme-toggle" id="btn-theme-toggle" title="Toggle Light/Dark Mode">
                    <i class="fas fa-sun" id="theme-icon"></i>
                </button>
                <a href="{{ route('parent.knowledge-base.index') }}" class="btn-kb-link">
                    <i class="fas fa-book"></i> Knowledge Base
                </a>
            </div>
        </div>

        <div class="chat-messages" id="chat-messages">
            <div class="welcome-screen" id="welcome-screen">
                <div class="ai-avatar-ring">
                    @if(!empty($chatbotLogo))
                        <div class="ai-avatar-inner"><img src="{{ \App\Support\Media::url($chatbotLogo) }}" alt="" style="width:100%;height:100%;border-radius:50%;object-fit:cover;"></div>
                    @else
                        <div class="ai-avatar-inner"><i class="{{ $chatbotIcon }}"></i></div>
                    @endif
                </div>
                <div class="welcome-title">How can I help you today?</div>
                <div class="welcome-subtitle">Ask about fees, attendance, homework, or anything school-related</div>
                <div class="suggestion-chips">
                    <div class="suggestion-chip" onclick="sendSuggestion(this)">💰 My child's pending fees</div>
                    <div class="suggestion-chip" onclick="sendSuggestion(this)">📊 Today's attendance status</div>
                    <div class="suggestion-chip" onclick="sendSuggestion(this)">📖 How to pay fees online?</div>
                    <div class="suggestion-chip" onclick="sendSuggestion(this)">📝 How to submit homework?</div>
                </div>
            </div>
        </div>

        <div class="typing-area">
            <div class="typing-indicator" id="typing-indicator">
                @if(!empty($chatbotLogo))
                    <div class="typing-avatar" style="background:none;"><img src="{{ \App\Support\Media::url($chatbotLogo) }}" alt="" style="width:100%;height:100%;border-radius:10px;object-fit:cover;"></div>
                @else
                    <div class="typing-avatar"><i class="{{ $chatbotIcon }}"></i></div>
                @endif
                <div class="typing-dots"><span></span><span></span><span></span></div>
            </div>
        </div>

        <div class="usage-widget usage-widget-hidden" id="usage-widget">
            <div class="usage-widget-item">
                <span class="usage-widget-label">Today:</span>
                <div class="usage-progress">
                    <div class="usage-progress-bar" id="usage-progress-bar" style="width: 0%;"></div>
                </div>
                <span class="usage-text" id="usage-text">-- / -- tokens</span>
            </div>
        </div>
        <div class="chat-input-area">
            <div class="input-wrapper">
                <textarea id="chat-input" rows="1" placeholder="Ask me anything..." maxlength="2000"></textarea>
                <button class="btn-send-ai" id="btn-send" onclick="sendMessage()">
                    <i class="fas fa-paper-plane"></i>
                </button>
            </div>
        </div>
    </div>
</div>
@endif
@stop

@section('js')
<script>
    const aiMode = '{{ $aiMode }}';
    let currentConversationId = null;
    const csrfToken = '{{ csrf_token() }}';
    const chatbotAvatarHtml = `
        @if(!empty($chatbotLogo))
            <img src="{{ \App\Support\Media::url($chatbotLogo) }}" style="width:100%;height:100%;border-radius:12px;object-fit:cover;" alt="">
        @else
            <i class="{{ $chatbotIcon }}"></i>
        @endif
    `;

    // ── Load Available Models ──
    function loadModels() {
        fetch('{{ route("parent.chatbot.available-models") }}', {
            headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': csrfToken }
        })
        .then(res => res.json())
        .then(data => {
            if (data.success && data.data.length > 0) {
                const select = document.getElementById('model-select');
                select.innerHTML = '';
                data.data.forEach((model, index) => {
                    const opt = document.createElement('option');
                    opt.value = model.model_id;
                    opt.textContent = model.display_name;
                    if (index === 0) {
                        opt.selected = true;
                        selectedModelId = model.model_id;
                    }
                    select.appendChild(opt);
                });
            }
        })
        .catch(err => console.warn('Failed to load models', err));
    }

    // ── Load Usage Stats ──
    function loadUsage() {
        fetch('{{ route("parent.chatbot.my-usage") }}', {
            headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': csrfToken }
        })
        .then(res => res.json())
        .then(data => {
            if (data.success) {
                const widget = document.getElementById('usage-widget');
                const bar = document.getElementById('usage-progress-bar');
                const text = document.getElementById('usage-text');
                const used = data.data.total_tokens_today || 0;
                const limit = data.data.daily_limit || 50000;
                const remaining = data.data.remaining_tokens || (limit - used);
                const pct = Math.min((used / limit) * 100, 100);
                
                bar.style.width = pct + '%';
                bar.classList.remove('warning', 'danger');
                if (pct >= 90) bar.classList.add('danger');
                else if (pct >= 70) bar.classList.add('warning');
                
                const formatK = n => n >= 1000 ? (n/1000).toFixed(1) + 'K' : n;
                text.textContent = formatK(used) + ' / ' + formatK(limit) + ' tokens';
                widget.classList.remove('usage-widget-hidden');
            }
        })
        .catch(err => console.warn('Failed to load usage', err));
    }



    // Initialize on page load
    loadModels();
    loadUsage();

    // ── Theme Toggle ──
    function initTheme() {
        const saved = localStorage.getItem('chatbot_theme') || 'dark';
        applyTheme(saved);
    }
    function applyTheme(theme) {
        const wrapper = document.querySelector('.content-wrapper');
        const icon = document.getElementById('theme-icon');
        if (theme === 'light') {
            wrapper?.classList.add('light-mode');
            if (icon) { icon.className = 'fas fa-moon'; }
        } else {
            wrapper?.classList.remove('light-mode');
            if (icon) { icon.className = 'fas fa-sun'; }
        }
        localStorage.setItem('chatbot_theme', theme);
    }
    document.getElementById('btn-theme-toggle')?.addEventListener('click', function () {
        const current = localStorage.getItem('chatbot_theme') || 'dark';
        applyTheme(current === 'dark' ? 'light' : 'dark');
    });
    initTheme();

    // ── Messaging ──
    function sendMessage() {
        const input = document.getElementById('chat-input');
        const message = input.value.trim();
        if (!message) return;

        const welcome = document.getElementById('welcome-screen');
        if (welcome) welcome.style.display = 'none';

        appendMessage('user', message);
        input.value = '';
        input.style.height = 'auto';

        document.getElementById('typing-indicator').classList.add('show');

        fetch('{{ route("parent.chatbot.send") }}', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrfToken, 'Accept': 'application/json' },
            body: JSON.stringify({ message: message, conversation_id: currentConversationId }),
        })
        .then(res => {
            if (!res.ok) {
                return res.json().then(err => {
                    document.getElementById('typing-indicator').classList.remove('show');
                    appendMessage('assistant', '⚠️ ' + (err.message || 'Request failed.'));
                    throw new Error('handled');
                });
            }
            return res.json();
        })
        .then(data => {
            document.getElementById('typing-indicator').classList.remove('show');
            if (data.error) { appendMessage('assistant', '⚠️ ' + data.message); return; }
            currentConversationId = data.data.conversation_id;
            if (data.data.reply) appendMessage('assistant', data.data.reply, data.data.message_id);
            else if (data.data.mode === 'local') appendMessage('assistant', 'ℹ️ Local mode — client-side AI not yet available.');
            loadUsage(); // Refresh usage after each message
        })
        .catch(err => {
            if (err.message === 'handled') return;
            document.getElementById('typing-indicator').classList.remove('show');
            appendMessage('assistant', '⚠️ Something went wrong. Please try again.');
        });
    }

    function appendMessage(role, content, messageId) {
        const container = document.getElementById('chat-messages');
        const msgDiv = document.createElement('div');
        msgDiv.className = `message ${role}-msg`;
        const avatarContent = role === 'user' ? '<i class="fas fa-user"></i>' : chatbotAvatarHtml;
        let feedbackHtml = '';
        if (role === 'assistant' && messageId) {
            feedbackHtml = `<div class="feedback-row">
                <button onclick="sendFeedback(${messageId}, 5)" title="Helpful">👍</button>
                <button onclick="sendFeedback(${messageId}, 1)" title="Not helpful">👎</button>
            </div>`;
        }
        msgDiv.innerHTML = `<div class="msg-avatar" ${role === 'assistant' && avatarContent.includes('<img') ? 'style="background:none;"' : ''}>${avatarContent}</div>
            <div class="msg-bubble">${escapeHtml(content)}${feedbackHtml}</div>`;
        container.appendChild(msgDiv);
        container.scrollTop = container.scrollHeight;
    }

    function sendSuggestion(chip) {
        const text = chip.textContent.replace(/^[\p{Emoji_Presentation}\p{Extended_Pictographic}\uFE0F]+\s*/u, '').trim();
        document.getElementById('chat-input').value = text;
        sendMessage();
    }

    function loadConversation(convId) {
        currentConversationId = convId;
        const container = document.getElementById('chat-messages');
        container.innerHTML = '<div style="text-align:center;padding:40px;color:var(--text-muted);"><i class="fas fa-spinner fa-spin"></i> Loading...</div>';
        document.querySelectorAll('.conversation-item').forEach(el => el.classList.remove('active'));
        document.querySelector(`.conversation-item[data-id="${convId}"]`)?.classList.add('active');

        fetch(`{{ url('parent/chatbot') }}/${convId}/history`, { headers: { 'Accept': 'application/json' } })
        .then(res => res.json())
        .then(data => {
            container.innerHTML = '';
            if (data.data?.length > 0) {
                data.data.forEach(msg => { if (msg.role !== 'system') appendMessage(msg.role === 'assistant' ? 'assistant' : 'user', msg.content, msg.id); });
            } else {
                container.innerHTML = '<div style="text-align:center;padding:40px;color:var(--text-muted);">No messages yet.</div>';
            }
        })
        .catch(() => { container.innerHTML = '<div style="text-align:center;padding:40px;color:#ef4444;">Failed to load.</div>'; });
    }

    document.getElementById('btn-new-chat')?.addEventListener('click', function () {
        fetch('{{ route("parent.chatbot.new") }}', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrfToken, 'Accept': 'application/json' },
        })
        .then(res => res.json())
        .then(data => {
            currentConversationId = data.data.conversation_id;
            const container = document.getElementById('chat-messages');
            container.innerHTML = '';
            const welcome = document.getElementById('welcome-screen');
            if (welcome) { welcome.style.display = 'flex'; container.appendChild(welcome); }
            const list = document.getElementById('conversation-list');
            const item = document.createElement('div');
            item.className = 'conversation-item active';
            item.dataset.id = data.data.conversation_id;
            item.innerHTML = `<div class="conv-title">${data.data.title}</div><div class="conv-time">Just now</div>`;
            item.addEventListener('click', function () { loadConversation(this.dataset.id); });
            list.prepend(item);
            document.querySelectorAll('.conversation-item').forEach(el => el.classList.remove('active'));
            item.classList.add('active');
        });
    });

    document.querySelectorAll('.conversation-item').forEach(item => {
        item.addEventListener('click', function () { loadConversation(this.dataset.id); });
    });

    function sendFeedback(messageId, rating) {
        fetch('{{ route("parent.chatbot.feedback") }}', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrfToken, 'Accept': 'application/json' },
            body: JSON.stringify({ message_id: messageId, rating: rating }),
        }).then(() => alert(rating >= 4 ? 'Thanks! 👍' : 'We\'ll improve! 🙏'));
    }

    const chatInput = document.getElementById('chat-input');
    chatInput?.addEventListener('input', function () {
        this.style.height = 'auto';
        this.style.height = Math.min(this.scrollHeight, 120) + 'px';
    });
    chatInput?.addEventListener('keydown', function (e) {
        if (e.key === 'Enter' && !e.shiftKey) { e.preventDefault(); sendMessage(); }
    });

    function escapeHtml(text) {
        const div = document.createElement('div');
        div.textContent = text;
        return div.innerHTML;
    }
</script>
@stop
