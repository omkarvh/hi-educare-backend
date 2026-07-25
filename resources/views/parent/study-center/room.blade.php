@extends('adminlte::page')

@section('title', 'Live Classroom: ' . $liveClass->title)

@section('content')
<div class="container-fluid p-0">
    <div class="row m-0 bg-dark text-white py-2 px-3 align-items-center justify-content-between" style="border-radius: 8px 8px 0 0;">
        <div>
            <h5 class="m-0 font-weight-bold">
                <span class="badge badge-danger mr-2 blink-effect">LIVE</span>
                {{ $liveClass->title }} 
                <small class="text-light">({{ optional($liveClass->subject)->name ?? 'N/A' }} - Teacher: {{ optional(optional($liveClass->staff)->user)->name ?? 'Unassigned' }})</small>
            </h5>
        </div>
        <div class="d-flex align-items-center">
            <div id="class-timer" class="mr-4 font-weight-bold text-warning" style="font-size: 1.1rem;">
                Duration: 00:00:00
            </div>
            <a href="{{ route('parent.study-center.live-classes') }}" class="btn btn-secondary btn-sm" onclick="leaveConference(); return false;">
                <i class="fas fa-sign-out-alt mr-1"></i> Exit Class
            </a>
        </div>
    </div>

    <div class="position-relative" style="height: 78vh; background-color: #1e1e24; border-radius: 0 0 8px 8px; overflow: hidden;">
        <div id="jitsi-container" style="width: 100%; height: 100%;"></div>
        
        {{-- Custom loading overlay --}}
        <div id="loading-overlay" class="position-absolute w-100 h-100 d-flex flex-column justify-content-center align-items-center text-white" style="top: 0; left: 0; background: rgba(30, 30, 36, 0.95); z-index: 10;">
            <div class="spinner-border text-primary mb-3" style="width: 3rem; height: 3rem;" role="status"></div>
            <h4>Connecting to Live Classroom...</h4>
            <p class="text-muted">Setting up secure connection</p>
        </div>
    </div>
</div>

<style>
.blink-effect {
    animation: blinker 1.5s linear infinite;
}
@keyframes blinker {
    50% { opacity: 0; }
}
</style>
@stop

@section('js')
<script src="https://{{ $domain }}/external_api.js"></script>
<script src="https://cdn.jsdelivr.net/npm/axios/dist/axios.min.js"></script>
<script>
    document.addEventListener("DOMContentLoaded", function() {
        const domain = "{{ $domain }}";
        const options = {
            roomName: "{{ $liveClass->room_name }}",
            width: "100%",
            height: "100%",
            parentNode: document.querySelector('#jitsi-container'),
            jwt: "{{ $jwt }}",
            userInfo: {
                email: "{{ auth()->user()->email }}",
                displayName: "{{ $user->name }} (Student)"
            },
            configOverwrite: {
                startWithAudioMuted: false,
                startWithVideoMuted: false,
                prejoinPageEnabled: false,
                disableDeepLinking: true
            },
            interfaceConfigOverwrite: {
                SHOW_JITSI_WATERMARK: false,
                SHOW_BRAND_WATERMARK: false,
                DEFAULT_BACKGROUND: '#1e1e24',
                TOOLBAR_BUTTONS: [
                    'microphone', 'camera', 'closedcaptions', 'desktop', 'fullscreen',
                    'fodeviceselection', 'hangup', 'profile', 'info', 'chat',
                    'settings', 'raisehand', 'videoquality', 'filmstrip', 'shortcuts',
                    'tileview', 'videobackgroundblur', 'help'
                ]
            }
        };

        // Initialize Jitsi Meet IFrame API
        const api = new JitsiMeetExternalAPI(domain, options);
        let hasJoined = false;

        api.addEventListener('videoConferenceJoined', function(event) {
            hasJoined = true;
            document.getElementById('loading-overlay').style.display = 'none';
            
            // Record Join to Backend via AJAX
            axios.post("{{ route('parent.study-center.live-classes.attendance.join', $liveClass) }}")
                .then(response => {
                    console.log('Join event logged:', response.data);
                })
                .catch(error => {
                    console.error('Failed to log join event:', error);
                });
        });

        api.addEventListener('videoConferenceLeft', function(event) {
            leaveConference();
        });

        // Track duration timer
        let startTime = new Date();
        setInterval(function() {
            let now = new Date();
            let elapsed = Math.floor((now - startTime) / 1000);
            let hours = String(Math.floor(elapsed / 3600)).padStart(2, '0');
            let minutes = String(Math.floor((elapsed % 3600) / 60)).padStart(2, '0');
            let seconds = String(elapsed % 60).padStart(2, '0');
            document.getElementById('class-timer').innerText = `Duration: ${hours}:${minutes}:${seconds}`;
        }, 1000);

        // Define leave handler
        window.leaveConference = function() {
            if (hasJoined) {
                axios.post("{{ route('parent.study-center.live-classes.attendance.leave', $liveClass) }}")
                    .then(response => {
                        console.log('Leave event logged:', response.data);
                        window.location.href = "{{ route('parent.study-center.live-classes') }}";
                    })
                    .catch(error => {
                        console.error('Failed to log leave event:', error);
                        window.location.href = "{{ route('parent.study-center.live-classes') }}";
                    });
            } else {
                window.location.href = "{{ route('parent.study-center.live-classes') }}";
            }
        };

        // Handle window unload (reliable fallbacks)
        window.addEventListener('beforeunload', function() {
            if (hasJoined) {
                const url = "{{ route('parent.study-center.live-classes.attendance.leave', $liveClass) }}";
                const fd = new FormData();
                fd.append('_token', "{{ csrf_token() }}");
                navigator.sendBeacon(url, fd);
            }
        });
    });
</script>
@stop
