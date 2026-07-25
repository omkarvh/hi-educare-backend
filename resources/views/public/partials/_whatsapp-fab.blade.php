{{-- Floating WhatsApp chat button — currently disabled (anchor commented out,
     superseded by the global chatbot FAB). Kept for easy re-enabling; the
     style block only ships when $waEnabled and the anchor is restored. --}}
@php
    $waNumber = $navSettings['front_whatsapp_number'] ?? '916263056779';
    $waMessage = $navSettings['front_whatsapp_message'] ?? 'Hi! I\'m interested in your Multi School ERP. Can you share more details?';
    $waEnabled = false; // flip to ($navSettings['front_whatsapp_enabled'] ?? false) when re-enabling
@endphp

@if($waEnabled)
    <a href="https://wa.me/{{ $waNumber }}?text={{ urlencode($waMessage) }}"
       target="_blank"
       rel="noopener noreferrer"
       class="wa-float-btn"
       id="whatsapp-chat-btn"
       aria-label="Chat on WhatsApp">
        <svg viewBox="0 0 32 32" class="wa-icon">
            <path d="M16.004 0h-.008C7.174 0 0 7.176 0 16c0 3.5 1.128 6.744 3.046 9.378L1.054 31.29l6.118-1.958A15.9 15.9 0 0016.004 32C24.826 32 32 24.822 32 16S24.826 0 16.004 0zm9.302 22.602c-.388 1.094-1.938 2.002-3.168 2.266-.842.178-1.94.32-5.638-1.212-4.734-1.96-7.78-6.756-8.016-7.07-.226-.314-1.9-2.532-1.9-4.828s1.2-3.428 1.628-3.898c.428-.47.936-.588 1.248-.588.312 0 .624.002.898.016.288.014.674-.11 1.054.804.388.936 1.322 3.228 1.438 3.462.116.234.194.508.038.82-.156.312-.234.508-.468.782-.234.274-.49.612-.702.822-.234.234-.478.488-.204.956.274.468 1.218 2.012 2.616 3.26 1.798 1.604 3.312 2.1 3.782 2.334.468.234.742.196 1.016-.118.274-.314 1.172-1.37 1.484-1.84.312-.468.624-.39 1.054-.234.43.156 2.724 1.286 3.192 1.52.468.234.78.352.896.546.118.196.118 1.128-.27 2.222z" fill="currentColor"/>
        </svg>
        <span class="wa-tooltip">Chat with us</span>
    </a>

    <style>
        .wa-float-btn {
            position: fixed;
            bottom: 28px;
            right: 28px;
            z-index: 99990;
            width: 60px;
            height: 60px;
            border-radius: 50%;
            background: #25D366;
            color: #fff;
            display: flex;
            align-items: center;
            justify-content: center;
            box-shadow: 0 4px 15px rgba(37, 211, 102, 0.4), 0 2px 6px rgba(0, 0, 0, 0.15);
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
            text-decoration: none;
            animation: wa-entrance 0.6s cubic-bezier(0.4, 0, 0.2, 1) 1.5s both;
        }
        .wa-float-btn:hover {
            transform: scale(1.1);
            box-shadow: 0 6px 25px rgba(37, 211, 102, 0.5), 0 3px 10px rgba(0, 0, 0, 0.2);
            color: #fff;
        }
        .wa-float-btn:active { transform: scale(0.95); }
        .wa-float-btn::before {
            content: '';
            position: absolute;
            inset: -4px;
            border-radius: 50%;
            border: 2px solid rgba(37, 211, 102, 0.4);
            animation: wa-pulse 2s ease-in-out infinite;
        }
        @keyframes wa-pulse {
            0%, 100% { transform: scale(1); opacity: 1; }
            50% { transform: scale(1.15); opacity: 0; }
        }
        @keyframes wa-entrance {
            from { opacity: 0; transform: scale(0.3) translateY(20px); }
            to { opacity: 1; transform: scale(1) translateY(0); }
        }
        .wa-icon { width: 30px; height: 30px; flex-shrink: 0; }
        .wa-tooltip {
            position: absolute;
            right: 72px;
            background: var(--dark);
            color: #fff;
            font-size: 0.82rem;
            font-weight: 600;
            padding: 6px 14px;
            border-radius: 8px;
            white-space: nowrap;
            opacity: 0;
            pointer-events: none;
            transition: all 0.3s ease;
            transform: translateX(8px);
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.2);
        }
        .wa-tooltip::after {
            content: '';
            position: absolute;
            right: -6px;
            top: 50%;
            transform: translateY(-50%);
            border: 6px solid transparent;
            border-left-color: var(--dark);
        }
        .wa-float-btn:hover .wa-tooltip { opacity: 1; transform: translateX(0); }
        @media (max-width: 576px) {
            .wa-float-btn { width: 52px; height: 52px; bottom: 20px; right: 20px; }
            .wa-icon { width: 26px; height: 26px; }
        }
    </style>
@endif
