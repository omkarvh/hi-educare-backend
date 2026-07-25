<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>AI Assistant</title>
    <link href="{{ asset('local-cdn-cache/cdnjs-cloudflare-com-all.min.css') }}" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600&display=swap" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/marked/marked.min.js"></script>
    <style>
        :root {
            --bg-dark: #0a0a1a;
            --bg-card: #1e1e2d;
            --primary: #6c63ff;
            --text-main: #eef0f6;
            --text-sub: #a1a1aa;
            --border: rgba(255,255,255,0.08);
            --msg-user: linear-gradient(135deg, var(--primary), #5a52e0);
            --msg-ai-bg: transparent;
            --msg-ai-border: 1px solid var(--border);
            --shadow: 0 4px 15px rgba(0,0,0,0.3);
        }

        [data-theme="light"] {
            --bg-dark: #f8f9fa;
            --bg-card: #ffffff;
            --primary: #4f46e5;
            --text-main: #1f2937;
            --text-sub: #6b7280;
            --border: rgba(0,0,0,0.08);
            --msg-user: linear-gradient(135deg, #4f46e5, #6366f1);
            --msg-ai-bg: #f3f4f6;
            --msg-ai-border: 1px solid transparent;
            --shadow: 0 4px 15px rgba(0,0,0,0.05);
        }
        
        body { margin: 0; padding: 0; background: var(--bg-dark); font-family: 'Inter', sans-serif; color: var(--text-main); overflow: hidden; height: 100vh; display: flex; flex-direction: column; transition: background 0.3s, color 0.3s; }
        
        /* Header */
        header { padding: 15px 20px; border-bottom: 1px solid var(--border); background: var(--bg-card); display: flex; align-items: center; justify-content: space-between; z-index: 10; padding-right: 60px; /* Space for close btn */ transition: background 0.3s, border-color 0.3s; }
        .bot-profile { display: flex; align-items: center; gap: 10px; }
        .bot-avatar { width: 32px; height: 32px; background: linear-gradient(135deg, var(--primary), #818cf8); border-radius: 10px; display: flex; align-items: center; justify-content: center; font-size: 14px; color: white; box-shadow: 0 4px 12px rgba(79, 70, 229, 0.3); }
        .bot-info h3 { margin: 0; font-size: 14px; font-weight: 600; }
        .bot-info p { margin: 0; font-size: 11px; color: #10b981; display: flex; align-items: center; gap: 4px; }
        .bot-info p::before { content: ''; width: 6px; height: 6px; background: #10b981; border-radius: 50%; }

        .header-actions { display: flex; gap: 8px; }
        .btn-icon { background: transparent; border: none; color: var(--text-sub); cursor: pointer; font-size: 16px; transition: color 0.2s, background 0.2s; padding: 6px; border-radius: 8px; }
        .btn-icon:hover { color: var(--primary); background: rgba(0,0,0,0.03); }

        /* Main Chat Area */
        main { flex: 1; overflow-y: auto; padding: 20px; scroll-behavior: smooth; position: relative; }
        main::-webkit-scrollbar { width: 5px; }
        main::-webkit-scrollbar-thumb { background: var(--border); border-radius: 3px; }

        /* Welcome Screen */
        .welcome-screen { text-align: center; padding-top: 40px; transition: opacity 0.3s; }
        .welcome-icon { font-size: 40px; color: var(--primary); margin-bottom: 15px; opacity: 0.8; }
        .welcome-text { font-size: 13px; color: var(--text-sub); margin-bottom: 25px; line-height: 1.5; }
        .suggestions { display: flex; flex-direction: column; gap: 10px; }
        .suggestion-btn { background: var(--bg-card); border: 1px solid var(--border); color: var(--text-main); padding: 10px 15px; border-radius: 12px; font-size: 12px; text-align: left; cursor: pointer; transition: all 0.2s; display: flex; align-items: center; justify-content: space-between; box-shadow: var(--shadow); }
        .suggestion-btn:hover { border-color: var(--primary); background: rgba(79, 70, 229, 0.05); transform: translateY(-2px); }
        .suggestion-btn i { color: var(--primary); opacity: 0.7; }

        /* Messages */
        .message-group { display: flex; flex-direction: column; margin-bottom: 18px; width: 100%; }
        .message { max-width: 85%; padding: 12px 16px; font-size: 13px; line-height: 1.5; position: relative; word-wrap: break-word; box-shadow: var(--shadow); }
        
        .ai-message { align-self: flex-start; background: var(--msg-ai-bg); border: var(--msg-ai-border); border-radius: 12px 12px 12px 2px; color: var(--text-main); margin-left: 0; }
        .user-message { align-self: flex-end; background: var(--msg-user); color: white; border-radius: 12px 12px 2px 12px; }
        
        .message-meta { display: block; font-size: 10px; margin-top: 5px; opacity: 0.6; text-align: right; }
        .ai-message .message-meta { text-align: left; }

        /* Markdown Elements within Message */
        .message p { margin: 0 0 8px 0; }
        .message p:last-child { margin-bottom: 0; }
        .message table { width: 100%; border-collapse: collapse; margin: 10px 0; font-size: 12px; }
        .message th, .message td { padding: 6px 8px; border: 1px solid var(--border); text-align: left; }
        .message th { background: rgba(255,255,255,0.05); font-weight: 600; }
        [data-theme="light"] .message th { background: rgba(0,0,0,0.05); }
        .message ul, .message ol { margin: 0 0 8px 0; padding-left: 20px; }
        .message pre { background: rgba(0,0,0,0.2); padding: 8px; border-radius: 6px; overflow-x: auto; margin: 8px 0; }
        .message code { font-family: monospace; font-size: 11px; background: rgba(0,0,0,0.1); padding: 2px 4px; border-radius: 4px; }
        [data-theme="light"] .message pre { background: rgba(0,0,0,0.05); }

        /* Typing Indicator */
        .typing { display: none; align-items: center; gap: 5px; padding: 10px; margin-bottom: 15px; }
        .dot { width: 6px; height: 6px; background: var(--text-sub); border-radius: 50%; opacity: 0.5; animation: bounce 1.4s infinite ease-in-out; }
        .dot:nth-child(1) { animation-delay: -0.32s; }
        .dot:nth-child(2) { animation-delay: -0.16s; }
        @keyframes bounce { 0%, 80%, 100% { transform: scale(0); } 40% { transform: scale(1); } }

        /* Footer Input */
        footer { padding: 15px; background: var(--bg-card); border-top: 1px solid var(--border); transition: background 0.3s; }
        .input-container { background: var(--bg-dark); border: 1px solid var(--border); border-radius: 25px; padding: 5px 5px 5px 15px; display: flex; align-items: center; gap: 10px; transition: border-color 0.2s; }
        .input-container:focus-within { border-color: var(--primary); }
        .input-container textarea { background: transparent; border: none; color: var(--text-main); width: 100%; font-family: inherit; font-size: 13px; resize: none; max-height: 100px; padding: 8px 0; outline: none; }
        
        .btn-attachment { color: var(--text-sub); cursor: pointer; transition: color 0.2s; padding: 5px; }
        .btn-attachment:hover { color: var(--primary); }
        
        .btn-send { background: var(--primary); color: white; border: none; width: 36px; height: 36px; border-radius: 50%; cursor: pointer; display: flex; align-items: center; justify-content: center; transition: transform 0.2s; flex-shrink: 0; box-shadow: 0 2px 5px rgba(0,0,0,0.2); }
        .btn-send:hover { transform: scale(1.1); }

        /* History Panel */
        .history-panel { position: absolute; top: 0; left: 0; width: 100%; height: 100%; background: var(--bg-dark); z-index: 20; transform: translateX(100%); transition: transform 0.3s cubic-bezier(0.4, 0, 0.2, 1); display: flex; flex-direction: column; }
        .history-panel.open { transform: translateX(0); }
        .history-header { padding: 15px; border-bottom: 1px solid var(--border); display: flex; align-items: center; gap: 10px; background: var(--bg-card); }
        .history-list { flex: 1; overflow-y: auto; padding: 10px; }
        .history-item { padding: 12px; border-radius: 10px; margin-bottom: 5px; cursor: pointer; transition: background 0.2s; border: 1px solid transparent; background: var(--bg-card); box-shadow: var(--shadow); }
        .history-item:hover { background: rgba(79, 70, 229, 0.05); border-color: var(--primary); }
        .history-title { font-size: 13px; font-weight: 500; margin-bottom: 4px; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
        .history-date { font-size: 11px; color: var(--text-sub); }

    </style>
</head>
<body>

    <!-- Header -->
    <header>
        <div class="bot-profile">
            <div class="bot-avatar"><i class="{{ $chatbotIcon ?? 'fas fa-robot' }}"></i></div>
            <div class="bot-info">
                <h3>{{ $chatbotName ?? 'AI Assistant' }}</h3>
                <p>Online</p>
            </div>
        </div>
        <div class="header-actions">
            <!-- Theme Toggle -->
            <button class="btn-icon" onclick="toggleTheme()" id="theme-btn" title="Toggle Theme">
                <i class="fas fa-moon"></i>
            </button>
            <!-- New Chat Button -->
            <button class="btn-icon" onclick="startNewChat()" title="New Chat"><i class="fas fa-plus"></i></button>
            <button class="btn-icon" onclick="toggleHistory()" title="History"><i class="fas fa-history"></i></button>
        </div>
    </header>

    <!-- History Panel -->
    <div class="history-panel" id="history-panel">
        <div class="history-header">
            <button class="btn-icon" onclick="toggleHistory()"><i class="fas fa-arrow-left"></i></button>
            <span style="font-weight:600;font-size:14px;">Chat History</span>
        </div>
        <div class="history-list">
            @foreach($conversations as $c)
                <div class="history-item" onclick="loadConversation({{ $c->id }})">
                    <div class="history-title">{{ $c->title }}</div>
                    <div class="history-date">{{ $c->created_at->diffForHumans() }}</div>
                </div>
            @endforeach
        </div>
    </div>

    <!-- Main Chat -->
    <main id="chat-box">
        <!-- New Chat Welcome -->
        <div class="welcome-screen" id="welcome-screen" @if(request('conversation_id')) style="display:none" @endif>
            <div class="welcome-icon"><i class="{{ $chatbotIcon ?? 'fas fa-robot' }}"></i></div>
            <p class="welcome-text">Hi! I'm here to help you with<br>school data and queries.</p>
            
            <div class="suggestions">
                <div class="suggestion-btn" onclick="sendSuggestion('Today attendance summary')">
                    <span>Today attendance summary</span>
                    <i class="fas fa-chevron-right"></i>
                </div>
                <div class="suggestion-btn" onclick="sendSuggestion('Fee collection this month')">
                    <span>Fee collection this month</span>
                    <i class="fas fa-chevron-right"></i>
                </div>
                <div class="suggestion-btn" onclick="sendSuggestion('Upcoming holidays')">
                    <span>Upcoming holidays</span>
                    <i class="fas fa-chevron-right"></i>
                </div>
            </div>
        </div>

        <!-- Messages Container -->
        <div id="messages-container">
            @if(isset($historyMessages) && count($historyMessages) > 0)
                @foreach($historyMessages as $msg)
                     @php
                        $role = $msg['role'] ?? 'user';
                        $content = $msg['content'] ?? '';
                        $time = isset($msg['timestamp']) ? \Carbon\Carbon::parse($msg['timestamp'])->format('h:i A') : '';
                     @endphp
                     <div class="message-group" style="align-items: {{ $role === 'user' ? 'flex-end' : 'flex-start' }}">
                        <div class="message {{ $role === 'user' ? 'user-message' : 'ai-message' }}">
                            {!! \Illuminate\Support\Str::markdown($content) !!}
                            <span class="message-meta">{{ $time }}</span>
                        </div>
                     </div>
                @endforeach
            @endif
        </div>

        <div class="typing" id="typing-indicator">
            <div class="dot"></div><div class="dot"></div><div class="dot"></div>
        </div>
    </main>

    <!-- Footer -->
    <footer>
        <div class="input-container">
            <label for="img-upload" class="btn-attachment"><i class="fas fa-paperclip"></i></label>
            <input type="file" id="img-upload" accept="image/*" style="display:none">
            <textarea id="chat-input" rows="1" placeholder="Type a message..." oninput="autoResize(this)"></textarea>
            <button class="btn-send" onclick="sendMessage()"><i class="fas fa-paper-plane"></i></button>
        </div>
    </footer>

    <script>
        const csrfToken = '{{ csrf_token() }}';
        let currentConversationId = {{ request('conversation_id') ?? 'null' }};
        let currentImageFile = null;

        // --- AUTOLOAD STATE ---
        document.addEventListener('DOMContentLoaded', () => {
            // Theme Init
            const savedTheme = localStorage.getItem('chatbot_theme') || 'dark';
            applyTheme(savedTheme);

            const storedId = localStorage.getItem('chatbot_conversation_id');
            // Only auto-load if we aren't already viewing a specific conversation and one exists in storage
            if (storedId && !currentConversationId) {
                // Determine if we should redirect
                // Since this is an iframe, we can just redirect the window
                window.location.href = "{{ $routeIndex ?? route('school.knowledge-base.chatbot.index') }}?widget=1&conversation_id=" + storedId;
            } else if (currentConversationId) {
                // If we are currently viewing a conversation, update storage
                localStorage.setItem('chatbot_conversation_id', currentConversationId);
                scrollToBottom();
            }
        });

        function toggleTheme() {
            const current = document.documentElement.getAttribute('data-theme') === 'light' ? 'light' : 'dark';
            const next = current === 'dark' ? 'light' : 'dark';
            applyTheme(next);
            localStorage.setItem('chatbot_theme', next);
        }

        function applyTheme(theme) {
            document.documentElement.setAttribute('data-theme', theme);
            const icon = document.querySelector('#theme-btn i');
            if (theme === 'light') {
                icon.classList.remove('fa-moon');
                icon.classList.add('fa-sun');
            } else {
                icon.classList.remove('fa-sun');
                icon.classList.add('fa-moon');
            }
        }

        function startNewChat() {
            localStorage.removeItem('chatbot_conversation_id');
            window.location.href = "{{ $routeIndex ?? route('school.knowledge-base.chatbot.index') }}?widget=1";
        }

        function toggleHistory() {
            document.getElementById('history-panel').classList.toggle('open');
        }

        function autoResize(textarea) {
            textarea.style.height = 'auto';
            textarea.style.height = Math.min(textarea.scrollHeight, 100) + 'px';
        }

        function sendSuggestion(text) {
            document.getElementById('chat-input').value = text;
            sendMessage();
        }
        
        // Image Upload
        document.getElementById('img-upload').addEventListener('change', function(e) {
            if(e.target.files && e.target.files[0]) {
                currentImageFile = e.target.files[0];
                alert('Image selected: ' + currentImageFile.name); // Simple feedback
            }
        });

        function appendMessage(text, sender, simulateTyping = false) {
            document.getElementById('welcome-screen').style.display = 'none';
            const container = document.getElementById('messages-container');
            const msgDiv = document.createElement('div');
            
            // Allow HTML for formatting
            let formattedText;
            if (typeof marked !== 'undefined') {
                formattedText = marked.parse(text);
            } else {
                formattedText = text.replace(/\n/g, '<br>').replace(/\*\*(.*?)\*\*/g, '<strong>$1</strong>');
            }
            
            msgDiv.className = `message ${sender === 'user' ? 'user-message' : 'ai-message'}`;
            msgDiv.innerHTML = `<div class="msg-bubble"></div><span class="message-meta">Just now</span>`;
            
            const wrapper = document.createElement('div');
            wrapper.className = 'message-group';
            wrapper.style.alignItems = sender === 'user' ? 'flex-end' : 'flex-start';
            wrapper.appendChild(msgDiv);
            
            container.appendChild(wrapper);

            const bubble = msgDiv.querySelector('.msg-bubble');

            if (simulateTyping && sender === 'ai') {
                let i = 0;
                let currentHTML = '';
                
                function typeWriter() {
                    if (i < formattedText.length) {
                        let char = formattedText.charAt(i);
                        currentHTML += char;
                        i++;
                        
                        if (char === '<') {
                            while (i < formattedText.length && formattedText.charAt(i - 1) !== '>') {
                                currentHTML += formattedText.charAt(i);
                                i++;
                            }
                            bubble.innerHTML = currentHTML;
                            setTimeout(typeWriter, 0);
                            return;
                        }
                        
                        bubble.innerHTML = currentHTML;
                        scrollToBottom();
                        setTimeout(typeWriter, 15);
                    } else {
                        scrollToBottom();
                    }
                }
                typeWriter();
            } else {
                bubble.innerHTML = formattedText;
                scrollToBottom();
            }
        }

        function scrollToBottom() {
            const box = document.getElementById('chat-box');
            box.scrollTop = box.scrollHeight;
        }

        async function sendMessage() {
            const input = document.getElementById('chat-input');
            const text = input.value.trim();
            if (!text && !currentImageFile) return;
            
            input.value = '';
            input.style.height = 'auto';
            
            if (text) appendMessage(text, 'user');
            
            const typing = document.getElementById('typing-indicator');
            typing.style.display = 'flex';
            scrollToBottom();

            const formData = new FormData();
            formData.append('message', text);
            if (currentConversationId) formData.append('conversation_id', currentConversationId);
            if (currentImageFile) formData.append('image', currentImageFile);

            try {
                // Update to correct route
                const response = await fetch("{{ $routeSend ?? route('school.knowledge-base.chatbot.send') }}", {
                    method: 'POST',
                    headers: { 'X-CSRF-TOKEN': csrfToken },
                    body: formData
                });
                const data = await response.json();
                typing.style.display = 'none';
                
                if (data.status === 'success') {
                    const aiReply = data.data && data.data.reply ? data.data.reply : data.reply;
                    const convId = data.data && data.data.conversation_id ? data.data.conversation_id : data.conversation_id;
                    
                    appendMessage(aiReply, 'ai', true);
                    if (convId) {
                        currentConversationId = convId;
                        localStorage.setItem('chatbot_conversation_id', currentConversationId);
                    }
                } else {
                    // Check for "Not Found" or "No query results" errors indicating stale ID
                    if (data.message && (data.message.includes('No query results') || data.message.includes('not found') || data.message.includes('non-object'))) {
                         localStorage.removeItem('chatbot_conversation_id');
                         currentConversationId = null;
                         appendMessage("Previous session expired. Starting new chat...", 'ai');
                         setTimeout(() => {
                             window.location.href = "{{ $routeIndex ?? route('school.knowledge-base.chatbot.index') }}?widget=1";
                         }, 1000);
                    } else {
                        appendMessage("Error: " + data.message, 'ai');
                    }
                }
            } catch (e) {
                typing.style.display = 'none';
                console.error(e);
                
                // Auto-recover from invalid conversation ID (e.g. after DB wipe)
                if (currentConversationId) {
                     localStorage.removeItem('chatbot_conversation_id');
                     currentConversationId = null;
                     appendMessage("Session expired. Starting new chat...", 'ai');
                     setTimeout(() => {
                         window.location.href = "{{ $routeIndex ?? route('school.knowledge-base.chatbot.index') }}?widget=1";
                     }, 1500);
                     return;
                }

                appendMessage("Connection error. Please try again.", 'ai');
            }
            
            currentImageFile = null;
            document.getElementById('img-upload').value = '';
        }
        
        // Enter key to send
        document.getElementById('chat-input').addEventListener('keypress', function (e) {
            if (e.key === 'Enter' && !e.shiftKey) {
                e.preventDefault();
                sendMessage();
            }
        });

        function loadConversation(id) {
            localStorage.setItem('chatbot_conversation_id', id);
            window.location.href = "{{ $routeIndex ?? route('school.knowledge-base.chatbot.index') }}?widget=1&conversation_id=" + id;
        }
    </script>
</body>
</html>
