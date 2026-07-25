@if(isset($__chatbot_fab_show) && $__chatbot_fab_show)
<style>
    /* FAB Button */
    .chatbot-fab {
        position: fixed;
        bottom: 20px;
        right: 20px;
        width: 60px;
        height: 60px;
        background: linear-gradient(135deg, #6c63ff, var(--tpl-primary));
        border-radius: 50%;
        box-shadow: 0 4px 20px rgba(108, 99, 255, 0.4);
        display: flex;
        align-items: center;
        justify-content: center;
        cursor: pointer;
        z-index: 9999;
        transition: all 0.3s cubic-bezier(0.25, 0.8, 0.25, 1);
        color: white;
        font-size: 24px;
    }

    .chatbot-fab:hover {
        transform: scale(1.1) rotate(5deg);
        box-shadow: 0 6px 25px rgba(108, 99, 255, 0.6);
    }

    .chatbot-fab i {
        transition: transform 0.3s;
    }

    .chatbot-fab.active i {
        transform: rotate(135deg);
    }

    /* Widget Container - Headless, just a wrapper for iframe */
    .chatbot-widget-container {
        position: fixed;
        bottom: 90px;
        right: 20px;
        width: 380px;
        height: 600px;
        max-height: 80vh;
        background: #0a0a1a; /* Match widget dark theme */
        border-radius: 20px;
        box-shadow: 0 10px 40px rgba(0, 0, 0, 0.4);
        display: none; /* Hidden by default */
        flex-direction: column;
        overflow: hidden;
        z-index: 9998;
        opacity: 0;
        transform: translateY(20px) scale(0.95);
        transition: opacity 0.3s, transform 0.3s;
        border: 1px solid rgba(255,255,255,0.08);
    }

    .chatbot-widget-container.active {
        display: flex;
        opacity: 1;
        transform: translateY(0) scale(1);
    }

    /* Floating Close Button - Positioned over the iframe */
    .chatbot-widget-close {
        position: absolute;
        top: 15px;
        right: 15px;
        width: 30px;
        height: 30px;
        background: rgba(255, 255, 255, 0.1);
        border-radius: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
        cursor: pointer;
        color: #fff;
        font-size: 14px;
        backdrop-filter: blur(4px);
        z-index: 100002; /* Above iframe content */
        transition: background 0.2s;
        border: 1px solid rgba(255,255,255,0.1);
    }

    .chatbot-widget-close:hover {
        background: rgba(255, 255, 255, 0.2);
    }

    .chatbot-iframe {
        width: 100%;
        height: 100%;
        border: none;
        background: #0a0a1a;
    }

    @media (max-width: 480px) {
        .chatbot-widget-container {
            width: 90%; /* Responsive width */
            right: 5%;
            left: 5%;
            bottom: 85px;
            height: 70vh;
        }
    }
</style>

<!-- Floating Action Button -->
<div class="chatbot-fab" id="chatbot-fab-trigger" style="{{ !empty($__chatbot_fab_logo) ? 'background:transparent;box-shadow:none;' : '' }}">
    @if(!empty($__chatbot_fab_logo))
        <img src="{{ \App\Support\Media::url($__chatbot_fab_logo) }}" alt="Chat" style="width:100%;height:100%;border-radius:50%;object-fit:cover;box-shadow:0 4px 20px rgba(0,0,0,0.3);">
    @else
        <i class="{{ $__chatbot_fab_icon ?? 'fas fa-comment-dots' }}"></i>
    @endif
</div>

<!-- Widget Container -->
<div class="chatbot-widget-container" id="chatbot-widget-container">
    <div class="chatbot-widget-close" id="chatbot-widget-close">
        <i class="fas fa-times"></i>
    </div>
    <iframe class="chatbot-iframe" id="chatbot-iframe" data-src="{{ $__chatbot_fab_url ?? '#' }}" allow="clipboard-read; clipboard-write"></iframe>
</div>

<script>
    document.addEventListener('DOMContentLoaded', function() {
        const trigger = document.getElementById('chatbot-fab-trigger');
        const widget = document.getElementById('chatbot-widget-container');
        const closeBtn = document.getElementById('chatbot-widget-close');
        const iframe = document.getElementById('chatbot-iframe');
        let isLoaded = false;

        // --- RESTORE STATE ON LOAD ---
        // Check if user previously opened the chatbot
        if (localStorage.getItem('chatbot_is_open') === 'true') {
            widget.style.display = 'flex';
            // Use a timeout to ensure transition persistence or instant show
            setTimeout(() => {
                widget.classList.add('active');
                if (!isLoaded) {
                    iframe.src = iframe.dataset.src;
                    isLoaded = true;
                }
            }, 50);
        }

        function toggleWidget() {
            if (widget.classList.contains('active')) {
                // CLOSE
                widget.classList.remove('active');
                localStorage.setItem('chatbot_is_open', 'false');
                setTimeout(() => widget.style.display = 'none', 300); // Waiting for transition
            } else {
                // OPEN
                widget.style.display = 'flex';
                localStorage.setItem('chatbot_is_open', 'true');
                // Small delay to allow display flex to apply before opacity transition
                setTimeout(() => widget.classList.add('active'), 10);
                
                if (!isLoaded) {
                    iframe.src = iframe.dataset.src;
                    isLoaded = true;
                }
            }
        }

        if (trigger) trigger.addEventListener('click', toggleWidget);
        
        if (closeBtn) closeBtn.addEventListener('click', () => {
             widget.classList.remove('active');
             localStorage.setItem('chatbot_is_open', 'false');
             setTimeout(() => widget.style.display = 'none', 300);
        });
    });
</script>
@endif
