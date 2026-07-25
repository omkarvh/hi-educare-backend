<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Live Kiosk Monitor - {{ $device->name }}</title>
    <style>
        body, html {
            margin: 0;
            padding: 0;
            height: 100%;
            background-color: #000;
            overflow: hidden;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            color: white;
        }
        .header {
            position: absolute;
            bottom: 30px;
            left: 30px;
            z-index: 10;
            background: rgba(0,0,0,0.5);
            padding: 10px 20px;
            border-radius: 8px;
            backdrop-filter: blur(5px);
        }
        .header h2 {
            margin: 0;
            font-size: 1.5rem;
            color: #ffc107;
        }
        .header p {
            margin: 5px 0 0 0;
            font-size: 0.9rem;
            color: #ddd;
        }
        .close-btn {
            display: block;
            text-align: center;
            background: rgba(220, 53, 69, 0.8);
            color: white;
            text-decoration: none;
            padding: 15px;
            font-weight: bold;
            transition: 0.3s;
            margin-top: auto;
            border-top: 1px solid rgba(255,255,255,0.1);
            transition: 0.3s;
        }
        .close-btn:hover {
            background: #c82333;
        }
        .iframe-container {
            position: absolute;
            top: 0;
            left: 0;
            width: calc(100% - 300px); /* Leave room for sidebar */
            height: 100%;
            z-index: 1;
        }
        iframe {
            width: 100%;
            height: 100%;
            border: none;
        }

        /* Ticker Sidebar Styles */
        .ticker-sidebar {
            position: absolute;
            top: 0;
            right: 0;
            width: 300px;
            height: 100%;
            background: #1a1a2e;
            border-left: 2px solid #333;
            z-index: 5;
            display: flex;
            flex-direction: column;
            box-shadow: -5px 0 15px rgba(0,0,0,0.5);
        }
        .ticker-header {
            padding: 20px;
            background: #16213e;
            text-align: center;
            border-bottom: 2px solid #0f3460;
        }
        .ticker-header h3 {
            margin: 0;
            color: #4cce59;
            font-size: 1.2rem;
            text-transform: uppercase;
            letter-spacing: 1px;
        }
        .ticker-list {
            flex: 1;
            overflow-y: auto;
            padding: 15px;
            display: flex;
            flex-direction: column;
            gap: 10px;
        }
        /* Custom Scrollbar for sidebar */
        .ticker-list::-webkit-scrollbar { width: 5px; }
        .ticker-list::-webkit-scrollbar-track { background: #1a1a2e; }
        .ticker-list::-webkit-scrollbar-thumb { background: #0f3460; border-radius: 5px; }

        .ticker-item {
            background: rgba(255,255,255,0.05);
            border-radius: 8px;
            padding: 12px;
            border-left: 4px solid #4cce59;
            animation: slideIn 0.4s cubic-bezier(0.25, 0.8, 0.25, 1);
            transition: transform 0.2s;
        }
        .ticker-item:first-child {
            background: rgba(76, 206, 89, 0.15); /* Highlight the newest entry */
            border-left: 4px solid #ffeb3b; 
        }
        
        @keyframes slideIn {
            from { opacity: 0; transform: translateX(50px); }
            to { opacity: 1; transform: translateX(0); }
        }

        .t-name {
            font-weight: bold;
            font-size: 1.1rem;
            color: #fff;
            margin-bottom: 4px;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }
        .t-meta {
            display: flex;
            justify-content: space-between;
            font-size: 0.8rem;
            color: #aaa;
        }
        .t-status {
            color: #4cce59;
            font-weight: 600;
        }
    </style>
</head>
<body>

    <div class="header">
        <h2>{{ $device->name }}</h2>
        <p>Live Attendance Monitor <span style="color: #28a745;">● LIVE</span></p>
    </div>

    <div class="iframe-container">
        <!-- Replaced volatile WebRTC with robust HLS (HTTP Live Streaming) for YouTube-level smoothness -->
        @php
            // Build the URL to go through the aaPanel reverse proxy to avoid Mixed Content (HTTP inside HTTPS)
            $parsed = parse_url($device->rtmp_server_url ?: config('app.url'));
            $host = $parsed['host'] ?? request()->getHost();
            // Pointing to /live/ so it goes through aaPanel's secure reverse proxy
            $hlsUrl = 'https://' . $host . '/live';
            $streamUrl = $hlsUrl . '/' . $device->stream_key . '/index.m3u8';
        @endphp
        
        <video id="hls-video" autoplay muted style="width: 100%; height: 100%; object-fit: contain; background: black;"></video>
    </div>

    <!-- Right Sidebar Ticker -->
    <div class="ticker-sidebar">
        <div class="ticker-header">
            <h3><span style="color: #ff3b30;">●</span> Live Punches</h3>
        </div>
        <div class="ticker-list" id="tickerList">
            <!-- Ticker items will be injected here via JS -->
            <div style="text-align:center; color:#666; margin-top:20px; font-size:0.9rem;">
                Waiting for scans...
            </div>
        </div>
        <a href="{{ route('school.biometric.devices.index') }}" class="close-btn">Exit Monitor</a>
    </div>

    <script src="{{ asset('local-cdn-cache/code-jquery-com-jquery-3.6.0.min.js') }}"></script>
    <script src="{{ asset('local-cdn-cache/cdn-jsdelivr-net-hls.js') }}@latest"></script>
    <script>
        // Initialize HLS for smooth YouTube-style buffering
        const video = document.getElementById('hls-video');
        const streamUrl = "{{ $streamUrl }}";
        
        if (Hls.isSupported()) {
            const hls = new Hls({
                lowLatencyMode: true,
                backBufferLength: 90
            });
            hls.loadSource(streamUrl);
            hls.attachMedia(video);
            hls.on(Hls.Events.MANIFEST_PARSED, function() {
                video.play().catch(e => console.log("Autoplay prevented:", e));
            });
            // Auto-recover from network errors
            hls.on(Hls.Events.ERROR, function (event, data) {
                if (data.fatal) {
                    switch(data.type) {
                        case Hls.ErrorTypes.NETWORK_ERROR:
                            hls.startLoad();
                            break;
                        case Hls.ErrorTypes.MEDIA_ERROR:
                            hls.recoverMediaError();
                            break;
                    }
                }
            });
        } else if (video.canPlayType('application/vnd.apple.mpegurl')) {
            video.src = streamUrl;
            video.addEventListener('loadedmetadata', function() {
                video.play().catch(e => console.log("Autoplay prevented:", e));
            });
        }

        $(document).ready(function() {
            let lastLogId = 0;

            function fetchLiveLogs() {
                $.ajax({
                    url: "{{ route('school.biometric.devices.monitor.data', $device->id) }}",
                    method: 'GET',
                    success: function(response) {
                        if(response.logs && response.logs.length > 0) {
                            
                            // Check if the newest log is newer than what we have
                            if (response.logs[0].id > lastLogId) {
                                // We have new logs!
                                
                                // Play a soft beep sound for the newest log (optional, requires user interaction first usually)
                                // let audio = new Audio('/sounds/success.mp3'); audio.play().catch(e=>{});
                                
                                renderTicker(response.logs);
                                lastLogId = response.logs[0].id;
                            }
                        }
                    },
                    error: function(err) {
                        console.error('Failed to fetch live logs', err);
                    }
                });
            }

            function renderTicker(logs) {
                let html = '';
                logs.forEach(log => {
                    html += `
                        <div class="ticker-item">
                            <div class="t-name">${log.name}</div>
                            <div class="t-meta">
                                <span>ID: ${log.biometric_id}</span>
                                <span class="t-status">${log.time}</span>
                            </div>
                        </div>
                    `;
                });
                $('#tickerList').html(html);
            }

            // Poll every 2 seconds
            setInterval(fetchLiveLogs, 2000);
            
            // Initial fetch
            fetchLiveLogs();
        });
    </script>
</body>
</html>
