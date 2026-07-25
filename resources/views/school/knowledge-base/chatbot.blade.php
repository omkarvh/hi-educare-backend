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
        --toggle-border: rgba(0,0,0,0.1);
    }

    .content-wrapper { background: var(--bg-primary) !important; }
    .content-header { padding: 0 !important; margin: 0 !important; }
    .content { padding: 0 !important; }
    * { font-family: 'Inter', sans-serif; }

    .ai-bg {
        position: fixed; top: 0; left: 0; right: 0; bottom: 0;
        z-index: 0; overflow: hidden; pointer-events: none;
    }
    .ai-bg .orb {
        position: absolute; border-radius: 50%;
        filter: blur(80px); opacity: var(--orb-opacity);
        animation: orbFloat 12s ease-in-out infinite;
    }
    .ai-bg .orb-1 { width: 400px; height: 400px; background: radial-gradient(circle, #6c63ff, #3b2fd4); top: -100px; right: -80px; animation-duration: 14s; }
    .ai-bg .orb-2 { width: 300px; height: 300px; background: radial-gradient(circle, #00d4ff, #0091ff); bottom: -50px; left: -60px; animation-duration: 16s; animation-delay: -4s; }
    .ai-bg .orb-3 { width: 200px; height: 200px; background: radial-gradient(circle, #a855f7, var(--tpl-primary-2)); top: 40%; left: 30%; animation-duration: 18s; animation-delay: -8s; }
    @keyframes orbFloat { 0%, 100% { transform: translate(0, 0) scale(1); } 33% { transform: translate(30px, -40px) scale(1.1); } 66% { transform: translate(-20px, 20px) scale(0.95); } }

    .chat-wrapper { position: relative; z-index: 1; display: flex; height: calc(100vh - 57px); min-height: 500px; }
    .chat-sidebar { width: 270px; background: var(--bg-sidebar); backdrop-filter: blur(20px); border-right: 1px solid var(--border-main); display: flex; flex-direction: column; flex-shrink: 0; }
    .sidebar-top { padding: 16px; border-bottom: 1px solid var(--border-main); }
    .btn-new-chat { width: 100%; padding: 10px; border: 1px solid rgba(108, 99, 255, 0.4); border-radius: 12px; background: linear-gradient(135deg, rgba(108,99,255,0.15), color-mix(in srgb, var(--tpl-primary-2) 10%, transparent)); color: #c4b5fd; font-size: 0.88rem; font-weight: 500; cursor: pointer; transition: all 0.3s; display: flex; align-items: center; justify-content: center; gap: 8px; }
    .btn-new-chat:hover { background: linear-gradient(135deg, rgba(108,99,255,0.3), color-mix(in srgb, var(--tpl-primary-2) 25%, transparent)); border-color: rgba(108, 99, 255, 0.7); color: #fff; box-shadow: 0 0 20px rgba(108,99,255,0.2); }
    .conversation-list { flex: 1; overflow-y: auto; padding: 8px; }
    .conversation-item { padding: 10px 14px; border-radius: 10px; cursor: pointer; margin-bottom: 3px; transition: all 0.2s; }
    .conversation-item:hover { background: var(--bg-conv-hover); }
    .conversation-item.active { background: var(--bg-conv-active); border: 1px solid var(--border-conv-active); }
    .conv-title { font-size: 0.82rem; font-weight: 500; color: var(--text-conv-title); white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
    .conv-time { font-size: 0.7rem; color: var(--text-muted); margin-top: 2px; }
    .sidebar-bottom { padding: 12px 16px; border-top: 1px solid var(--border-main); text-align: center; }
    .mode-badge { display: inline-flex; align-items: center; gap: 6px; padding: 4px 12px; border-radius: 20px; background: var(--mode-badge-bg); border: 1px solid var(--mode-badge-border); color: #a78bfa; font-size: 0.72rem; font-weight: 500; }
    .mode-badge .pulse-dot { width: 6px; height: 6px; border-radius: 50%; background: #10b981; animation: pulse 2s infinite; }
    @keyframes pulse { 0%, 100% { opacity: 1; transform: scale(1); } 50% { opacity: 0.5; transform: scale(0.8); } }

    .chat-main { flex: 1; display: flex; flex-direction: column; position: relative; overflow: hidden; }
    .chat-messages { flex: 1; overflow-y: auto; padding: 24px 20px; }
    .chat-topbar { padding: 10px 20px; display: flex; align-items: center; justify-content: space-between; border-bottom: 1px solid var(--border-main); background: var(--bg-topbar); backdrop-filter: blur(20px); }
    .topbar-left { display: flex; align-items: center; gap: 10px; }
    .topbar-left .ai-icon { width: 32px; height: 32px; border-radius: 10px; background: linear-gradient(135deg, #7c3aed, #6d28d9); display: flex; align-items: center; justify-content: center; color: #fff; font-size: 0.85rem; }
    .topbar-title { font-size: 0.95rem; font-weight: 600; color: var(--text-primary); }
    .topbar-status { font-size: 0.72rem; color: #10b981; }
    .topbar-actions { display: flex; align-items: center; gap: 8px; }
    .btn-theme-toggle { width: 36px; height: 36px; border-radius: 10px; border: 1px solid var(--toggle-border); background: var(--toggle-bg); color: var(--toggle-color); cursor: pointer; display: flex; align-items: center; justify-content: center; font-size: 0.9rem; transition: all 0.25s; }
    .btn-theme-toggle:hover { background: rgba(108,99,255,0.15); color: #a78bfa; border-color: rgba(108,99,255,0.3); }
    .btn-kb-link { padding: 6px 14px; border-radius: 10px; border: 1px solid var(--toggle-border); background: var(--toggle-bg); color: var(--text-secondary); font-size: 0.8rem; text-decoration: none; transition: all 0.2s; display: flex; align-items: center; gap: 6px; }
    .btn-kb-link:hover { background: rgba(108,99,255,0.1); color: var(--text-primary); text-decoration: none; }

    .welcome-screen { display: flex; flex-direction: column; align-items: center; justify-content: center; padding: 40px 20px; animation: fadeInUp 0.6s ease; }
    @keyframes fadeInUp { from { opacity: 0; transform: translateY(20px); } to { opacity: 1; transform: translateY(0); } }
    .ai-avatar-ring { width: 100px; height: 100px; border-radius: 50%; background: conic-gradient(from 0deg, #6c63ff, #00d4ff, #a855f7, #6c63ff); display: flex; align-items: center; justify-content: center; animation: ringRotate 4s linear infinite; margin-bottom: 24px; position: relative; }
    @keyframes ringRotate { from { filter: hue-rotate(0deg); } to { filter: hue-rotate(360deg); } }
    .ai-avatar-ring::after { content: ''; position: absolute; inset: 3px; border-radius: 50%; background: var(--avatar-bg); }
    .ai-avatar-inner { position: relative; z-index: 1; font-size: 2.2rem; color: #c4b5fd; }
    .welcome-title { font-size: 1.6rem; font-weight: 600; background: linear-gradient(135deg, #c4b5fd, var(--tpl-primary-2), #60a5fa); -webkit-background-clip: text; -webkit-text-fill-color: transparent; background-clip: text; margin-bottom: 8px; }
    .welcome-subtitle { color: var(--text-welcome-sub); font-size: 0.9rem; margin-bottom: 28px; }
    .suggestion-chips { display: flex; flex-wrap: wrap; gap: 10px; justify-content: center; max-width: 600px; }
    .suggestion-chip { padding: 10px 18px; border: 1px solid var(--border-chip); border-radius: 24px; background: var(--bg-chip); color: var(--text-chip); font-size: 0.84rem; cursor: pointer; transition: all 0.25s; }
    .suggestion-chip:hover { background: var(--bg-chip-hover); border-color: rgba(108,99,255,0.5); color: #fff; transform: translateY(-2px); box-shadow: 0 4px 15px rgba(108,99,255,0.15); }

    .message { display: flex; gap: 12px; margin-bottom: 20px; animation: msgFadeIn 0.3s ease; }
    @keyframes msgFadeIn { from { opacity: 0; transform: translateY(8px); } to { opacity: 1; transform: translateY(0); } }
    .message.user-msg { flex-direction: row-reverse; }
    .msg-avatar { width: 36px; height: 36px; border-radius: 12px; display: flex; align-items: center; justify-content: center; font-size: 0.85rem; flex-shrink: 0; }
    .message.user-msg .msg-avatar { background: linear-gradient(135deg, #3b82f6, #2563eb); color: #fff; }
    .message.assistant-msg .msg-avatar { background: linear-gradient(135deg, #7c3aed, #6d28d9); color: #fff; box-shadow: 0 0 12px rgba(124,58,237,0.3); }
    .msg-bubble { max-width: 70%; padding: 12px 16px; font-size: 0.9rem; line-height: 1.6; word-wrap: break-word; }
    .message.user-msg .msg-bubble { background: linear-gradient(135deg, #3b82f6, #2563eb); color: #fff; border-radius: 16px 16px 4px 16px; }
    .message.assistant-msg .msg-bubble { background: var(--bg-msg-ai); border: 1px solid var(--border-input); color: var(--text-primary); border-radius: 16px 16px 16px 4px; backdrop-filter: blur(10px); }

    .msg-bubble p { margin: 0 0 8px 0; }
    .msg-bubble p:last-child { margin-bottom: 0; }
    .msg-bubble table { width: 100%; border-collapse: collapse; margin: 10px 0; font-size: 12px; }
    .msg-bubble th, .msg-bubble td { padding: 6px 8px; border: 1px solid var(--border-input); text-align: left; }
    .msg-bubble th { background: rgba(0,0,0,0.1); font-weight: 600; }
    .light-mode .msg-bubble th { background: rgba(0,0,0,0.05); }
    .msg-bubble ul, .msg-bubble ol { margin: 0 0 8px 0; padding-left: 20px; }
    .msg-bubble pre { background: rgba(0,0,0,0.2); padding: 8px; border-radius: 6px; overflow-x: auto; margin: 8px 0; }
    .msg-bubble code { font-family: monospace; font-size: 11px; background: rgba(0,0,0,0.1); padding: 2px 4px; border-radius: 4px; }
    .light-mode .msg-bubble pre { background: rgba(0,0,0,0.05); }

    .typing-area { padding: 0 24px 4px; min-height: 30px; }
    .typing-indicator { display: none; align-items: center; gap: 12px; }
    .typing-indicator.show { display: inline-flex; }
    .typing-avatar { width: 28px; height: 28px; border-radius: 10px; background: linear-gradient(135deg, #7c3aed, #6d28d9); display: flex; align-items: center; justify-content: center; font-size: 0.7rem; color: #fff; }
    .typing-dots { display: flex; gap: 4px; background: var(--bg-typing); padding: 8px 14px; border-radius: 12px; border: 1px solid var(--border-main); }
    .typing-dots span { width: 7px; height: 7px; border-radius: 50%; background: #6c63ff; animation: typingBounce 1.4s ease-in-out infinite; }
    .typing-dots span:nth-child(2) { animation-delay: 0.15s; }
    .typing-dots span:nth-child(3) { animation-delay: 0.3s; }
    @keyframes typingBounce { 0%, 60%, 100% { transform: translateY(0); opacity: 0.4; } 30% { transform: translateY(-6px); opacity: 1; } }

    .chat-input-area { padding: 16px 20px 20px; background: var(--bg-input-area); backdrop-filter: blur(20px); border-top: 1px solid var(--border-main); }
    .input-wrapper { display: flex; align-items: flex-end; gap: 10px; max-width: 800px; margin: 0 auto; background: var(--bg-input); border: 1px solid var(--border-input); border-radius: 16px; padding: 6px 6px 6px 18px; transition: all 0.3s; }
    .input-wrapper:focus-within { border-color: rgba(108,99,255,0.4); box-shadow: 0 0 20px rgba(108,99,255,0.1); background: var(--bg-input-focus); }
    .input-wrapper textarea { flex: 1; background: transparent; border: none; outline: none; color: var(--text-input); font-size: 0.9rem; resize: none; padding: 8px 0; font-family: 'Inter', sans-serif; max-height: 120px; }
    .btn-send-ai { width: 40px; height: 40px; border-radius: 12px; border: none; background: linear-gradient(135deg, #6c63ff, var(--tpl-primary)); color: #fff; cursor: pointer; display: flex; align-items: center; justify-content: center; transition: all 0.2s; flex-shrink: 0; }
    
    .msg-timing { display: inline-block; margin-top: 6px; padding: 2px 8px; background: rgba(108,99,255,0.1); border: 1px solid rgba(108,99,255,0.2); border-radius: 10px; font-size: 0.7rem; color: var(--text-muted); }
    .model-selector select { background: var(--bg-input); border: 1px solid var(--border-input); border-radius: 8px; padding: 6px 28px 6px 10px; color: var(--text-secondary); font-size: 0.78rem; cursor: pointer; outline: none; transition: all 0.2s; -webkit-appearance: none; -moz-appearance: none; appearance: none; background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='12' height='12' fill='%239ca3af' viewBox='0 0 16 16'%3E%3Cpath d='M8 11L3 6h10l-5 5z'/%3E%3C/svg%3E"); background-repeat: no-repeat; background-position: right 8px center; }

    .img-preview-container { display: none; padding: 0 20px 10px; background: var(--bg-input-area); }
    .img-preview { position: relative; display: inline-block; }
    .img-preview img { max-height: 80px; border-radius: 8px; border: 1px solid var(--border-input); }
    .img-preview .btn-remove-img { position: absolute; top: -8px; right: -8px; background: #ef4444; color: #fff; border-radius: 50%; width: 20px; height: 20px; font-size: 12px; display: flex; align-items: center; justify-content: center; cursor: pointer; border: 2px solid var(--bg-input-area); }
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
        <p>The AI assistant has been disabled by the platform administrator.</p>
    </div>
@else
<div class="chat-wrapper">
    <div class="chat-sidebar">
        <div class="sidebar-top">
            <button class="btn-new-chat" id="btn-new-chat" onclick="location.reload()"><i class="fas fa-plus"></i> New Chat</button>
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
            <div class="usage-stats" id="usage-stats" style="margin-bottom: 10px; font-size: 0.75rem; color: var(--text-muted); text-align: center;">
                <!-- Usage loaded via JS -->
            </div>
            <div class="mode-badge"><div class="pulse-dot"></div> <span id="model-display-name">{{ ucfirst($aiMode) }} Mode</span></div>
        </div>
    </div>

    <div class="chat-main">
        <div class="chat-topbar">
            <div class="topbar-left">
                @if(!empty($chatbotLogo))
                    <div class="ai-icon"><img src="{{ \App\Support\Media::url($chatbotLogo) }}" style="width:100%;height:100%;border-radius:50%;object-fit:cover;"></div>
                @else
                    <div class="ai-icon"><i class="{{ $chatbotIcon }}"></i></div>
                @endif
                <div>
                    <div class="topbar-title">{{ $chatbotName }}</div>
                    <div class="topbar-status">● Online</div>
                </div>
            </div>
            <div class="topbar-actions">

                <button class="btn-theme-toggle" id="btn-theme-toggle">
                    <i class="fas fa-sun" id="theme-icon"></i>
                </button>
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
                <div class="welcome-subtitle">I can check attendance, fees, and student enrollment for you.</div>
                <div class="suggestion-chips">
                    <div class="suggestion-chip" onclick="sendSuggestion(this)">📊 Today's attendance summary</div>
                    <div class="suggestion-chip" onclick="sendSuggestion(this)">💰 Fee collection this month</div>
                    <div class="suggestion-chip" onclick="sendSuggestion(this)">👨‍🎓 Total student enrollment</div>
                    <div class="suggestion-chip" onclick="sendSuggestion(this)">🏫 School admission process</div>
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
                <span style="color:var(--text-muted);font-size:0.75rem;margin-left:8px;" id="typing-status">Thinking...</span>
            </div>
        </div>

        <div class="chat-input-area">
            <div class="img-preview-container" id="img-preview-container">
                <div class="img-preview">
                    <img id="img-preview-el" src="" alt="Preview">
                    <div class="btn-remove-img" onclick="removeImage()">×</div>
                </div>
            </div>
            <div class="input-wrapper">
                <textarea id="chat-input" rows="1" placeholder="Ask about school data..." maxlength="2000"></textarea>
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
<script src="https://cdn.jsdelivr.net/npm/marked/marked.min.js"></script>
<script>
    const aiMode = '{{ $aiMode }}';
    let currentConversationId = null;
    let currentImageFile = null;
    const csrfToken = '{{ csrf_token() }}';
    const chatbotAvatarHtml = `
        @if(!empty($chatbotLogo))
            <img src="{{ \App\Support\Media::url($chatbotLogo) }}" style="width:100%;height:100%;border-radius:12px;object-fit:cover;" alt="">
        @else
            <i class="{{ $chatbotIcon }}"></i>
        @endif
    `;
    const chatInput = document.getElementById('chat-input');
    const chatMessages = document.getElementById('chat-messages');
    const typingIndicator = document.getElementById('typing-indicator');
    const typingStatus = document.getElementById('typing-status');
    const welcomeScreen = document.getElementById('welcome-screen');
    const imgPreviewContainer = document.getElementById('img-preview-container');
    const imgPreviewEl = document.getElementById('img-preview-el');

    // Theme Toggle
    const btnThemeToggle = document.getElementById('btn-theme-toggle');
    const themeIcon = document.getElementById('theme-icon');
    
    if (localStorage.getItem('theme') === 'light') {
        document.body.classList.add('light-mode');
        themeIcon.className = 'fas fa-moon';
    }

    btnThemeToggle.addEventListener('click', () => {
        document.body.classList.toggle('light-mode');
        const isLight = document.body.classList.contains('light-mode');
        localStorage.setItem('theme', isLight ? 'light' : 'dark');
        themeIcon.className = isLight ? 'fas fa-moon' : 'fas fa-sun';
    });



    // Load Usage Stats
    async function loadUsage() {
        try {
            const res = await fetch('{{ route("school.knowledge-base.chatbot.usage") }}');
            const data = await res.json();
            if (data.success) {
                const stats = data.data;
                const percent = stats.daily_limit ? Math.min(100, Math.round((stats.total_tokens_today / stats.daily_limit) * 100)) : 0;
                
                let html = `
                    <div style="display:flex;justify-content:space-between;margin-bottom:4px;">
                        <span>Daily Limit</span>
                        <span>${stats.is_unlimited ? '∞' : Math.round(percent) + '%'}</span>
                    </div>
                    <div style="height:4px;background:rgba(255,255,255,0.1);border-radius:2px;overflow:hidden;">
                        <div style="width:${percent}%;height:100%;background:${percent > 90 ? '#ef4444' : '#10b981'};transition:width 0.5s;"></div>
                    </div>
                    <div style="margin-top:4px;font-size:0.7rem;">${stats.total_tokens_today.toLocaleString()} tokens used</div>
                `;
                document.getElementById('usage-stats').innerHTML = html;
            }
        } catch (e) {
            console.error('Failed to load usage', e);
        }
    }
    loadUsage();

    // Auto-send pending dashboard queries
    const pendingFullQuery = localStorage.getItem('pending_full_ai_query');
    if (pendingFullQuery) {
        localStorage.removeItem('pending_full_ai_query');
        setTimeout(() => {
            chatInput.value = pendingFullQuery;
            sendMessage();
        }, 500);
    }

    // Load Conversation History
    document.getElementById('conversation-list').addEventListener('click', async (e) => {
        const item = e.target.closest('.conversation-item');
        if (!item) return;

        // Highlight active
        document.querySelectorAll('.conversation-item').forEach(el => el.classList.remove('active'));
        item.classList.add('active');

        const convId = item.dataset.id;
        currentConversationId = convId;
        
        // Clear current messages
        chatMessages.innerHTML = '';
        if (welcomeScreen) welcomeScreen.style.display = 'none';
        
        // Show loader
        showTyping('Loading history...');

        try {
            const historyUrl = "{{ route('school.knowledge-base.chatbot.history', ['conversation' => '__ID__']) }}";
            const res = await fetch(historyUrl.replace('__ID__', convId));
            const json = await res.json();
            hideTyping();

            if (json.data) {
                json.data.forEach(msg => {
                    // Map 'model' role to 'assistant' for UI
                    const role = (msg.role === 'model' || msg.role === 'assistant') ? 'assistant' : 'user';
                    appendMessage(role, msg.content, false); // false = no scroll animation
                });
                chatMessages.scrollTop = chatMessages.scrollHeight;
            }
        } catch (e) {
            hideTyping();
            appendMessage('assistant', '⚠️ Failed to load history.');
        }
    });

    // Handle Paste (Images)
    chatInput.addEventListener('paste', (e) => {
        const items = (e.clipboardData || e.originalEvent.clipboardData).items;
        for (let i = 0; i < items.length; i++) {
            if (items[i].type.indexOf('image') !== -1) {
                const blob = items[i].getAsFile();
                handleImageSelect(blob);
                e.preventDefault(); // Prevent pasting the image binary string
                return;
            }
        }
    });

    function handleImageSelect(file) {
        if (!file.type.startsWith('image/')) return;
        
        // Validate size (5MB)
        if (file.size > 5 * 1024 * 1024) {
            alert('Image size exceeds 5MB limit.');
            return;
        }

        currentImageFile = file;
        
        const reader = new FileReader();
        reader.onload = (e) => {
            imgPreviewEl.src = e.target.result;
            imgPreviewContainer.style.display = 'block';
            chatInput.focus();
        };
        reader.readAsDataURL(file);
    }

    window.removeImage = function() {
        currentImageFile = null;
        imgPreviewContainer.style.display = 'none';
        imgPreviewEl.src = '';
    };

    function appendMessage(role, text, scrollToBottom = true, simulateTyping = false) {
        if (welcomeScreen) welcomeScreen.style.display = 'none';
        
        const div = document.createElement('div');
        div.className = `message ${role === 'user' ? 'user-msg' : 'assistant-msg'}`;
        
        const avatarContent = role === 'user' ? '<i class="fas fa-user"></i>' : chatbotAvatarHtml;
        
        // Simple Markdown parsing
        let html;
        if (typeof marked !== 'undefined') {
            html = marked.parse(text);
        } else {
            html = text
                .replace(/\*\*(.*?)\*\*/g, '<strong>$1</strong>')
                .replace(/`([^`]+)`/g, '<code>$1</code>')
                .replace(/\n/g, '<br>');
        }

        // Create inner content with avatar and bubble
        div.innerHTML = `
            <div class="msg-avatar" ${role === 'assistant' && avatarContent.includes('<img') ? 'style="background:none;"' : ''}>${avatarContent}</div>
            <div class="msg-bubble"></div>
        `;
        
        // Append correctly - handle typing indicator position
        if (typingIndicator && typingIndicator.parentNode === chatMessages) {
            chatMessages.insertBefore(div, typingIndicator);
        } else {
            chatMessages.appendChild(div);
        }

        const bubble = div.querySelector('.msg-bubble');

        if (simulateTyping && role !== 'user') {
            let i = 0;
            let currentHTML = '';
            
            function typeWriter() {
                if (i < html.length) {
                    let char = html.charAt(i);
                    currentHTML += char;
                    i++;
                    
                    if (char === '<') {
                        while (i < html.length && html.charAt(i - 1) !== '>') {
                            currentHTML += html.charAt(i);
                            i++;
                        }
                        bubble.innerHTML = currentHTML;
                        setTimeout(typeWriter, 0); // instantly continue
                        return;
                    }
                    
                    bubble.innerHTML = currentHTML;
                    if (scrollToBottom) chatMessages.scrollTop = chatMessages.scrollHeight;
                    setTimeout(typeWriter, 15);
                } else {
                    if (scrollToBottom) chatMessages.scrollTop = chatMessages.scrollHeight;
                }
            }
            typeWriter();
        } else {
            bubble.innerHTML = html;
            if (scrollToBottom) chatMessages.scrollTop = chatMessages.scrollHeight;
        }
    }

    function showTyping(text = 'Thinking...') {
        typingStatus.textContent = text;
        typingIndicator.classList.add('show');
        chatMessages.scrollTop = chatMessages.scrollHeight;
    }

    function hideTyping() {
        typingIndicator.classList.remove('show');
    }

    async function sendMessage() {
        const text = chatInput.value.trim();
        if (!text && !currentImageFile) return;

        chatInput.value = '';
        
        // Optimistically show user message (handle image logic for UI)
        if (currentImageFile) {
            // Show text + "Attached Image" indication or the image itself
            // For now, let's just show text and a clear indicator
             const displayText = text ? text : '<i>[Sent an image]</i>';
             // We could render the image in the chat blob too, but for speed let's just show text
             appendMessage('user', displayText);
        } else {
             appendMessage('user', text);
        }

        const imageFileToSend = currentImageFile; // Store ref
        removeImage(); // UI clear immediately
        
        // Advanced status messages for tool usage
        if (text.toLowerCase().includes('attendance') || text.toLowerCase().includes('fee') || text.toLowerCase().includes('student')) {
            showTyping('Analyzing school data...');
        } else {
            showTyping('Thinking...');
        }

        try {
            const formData = new FormData();
            formData.append('message', text || 'Analyze this image'); // Fallback text if empty
            if (currentConversationId) formData.append('conversation_id', currentConversationId);
            if (currentConversationId) formData.append('conversation_id', currentConversationId);
            
            if (imageFileToSend) {
                formData.append('image', imageFileToSend);
            }

            const res = await fetch('{{ route("school.knowledge-base.chatbot.proxy") }}', {
                method: 'POST',
                headers: { 'X-CSRF-TOKEN': csrfToken },
                body: formData
            });

            const data = await res.json();
            hideTyping();

            if (data.error) {
                appendMessage('assistant', '⚠️ ' + data.message);
            } else {
                const aiReply = data.data && data.data.reply ? data.data.reply : data.reply;
                const convId = data.data && data.data.conversation_id ? data.data.conversation_id : data.conversation_id;
                
                appendMessage('assistant', aiReply, true, true);
                if (convId && convId !== currentConversationId) {
                    currentConversationId = convId;
                }
            }

        } catch (e) {
            hideTyping();
            appendMessage('assistant', '⚠️ Network error. Please try again.');
        }
    }

    window.sendSuggestion = function(el) {
        const text = el.innerText.replace(/^[^\s]+ /, ''); 
        chatInput.value = text;
        sendMessage();
    };

    chatInput.addEventListener('keypress', (e) => {
        if (e.key === 'Enter' && !e.shiftKey) {
            e.preventDefault();
            sendMessage();
        }
    });
</script>
@stop
