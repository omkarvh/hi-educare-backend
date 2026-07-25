@extends('adminlte::page')

@section('title', 'Transport Tracking')

@section('content_header')
    <h1>Transport Tracking</h1>
@stop

@section('css')
    <link rel="stylesheet" href="{{ asset('local-cdn-cache/unpkg-com-leaflet.css') }}" />
    <style>
        .tracking-container {
            font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, "Helvetica Neue", Arial, sans-serif;
            margin-bottom: 20px;
        }

        /* --- Vehicle Header Card --- */
        .vehicle-header-card {
            background: linear-gradient(135deg, #a46d50, #835237);
            color: white;
            padding: 24px;
            border-radius: 20px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.1);
            margin-bottom: 20px;
        }
        .v-top-row {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
        }
        .v-icon-box {
            background: rgba(255,255,255,0.2);
            width: 50px;
            height: 50px;
            border-radius: 14px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 24px;
        }
        .v-info-box {
            flex-grow: 1;
            margin-left: 15px;
        }
        .v-number {
            font-size: 1.2rem;
            font-weight: 700;
            margin: 0;
            line-height: 1.2;
        }
        .v-model {
            font-size: 0.85rem;
            opacity: 0.8;
            margin: 0;
        }
        .v-status-badge {
            background: #4ade80;
            color: #064e3b;
            padding: 4px 12px;
            border-radius: 20px;
            font-size: 0.75rem;
            font-weight: 700;
            display: flex;
            align-items: center;
            gap: 6px;
        }
        .v-status-badge .dot {
            width: 6px;
            height: 6px;
            background-color: #064e3b;
            border-radius: 50%;
        }
        .v-status-badge.offline {
            background: #f87171;
            color: #450a0a;
        }
        .v-status-badge.offline .dot { background-color: #450a0a; }

        .v-bottom-row {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-top: 15px;
            border-top: 1px solid rgba(255,255,255,0.1);
            padding-top: 12px;
        }
        .driver-info {
            display: flex;
            align-items: center;
            gap: 10px;
        }
        .driver-avatar {
            background: rgba(255,255,255,0.2);
            width: 36px;
            height: 36px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        .driver-text .d-name {
            margin: 0;
            font-weight: 600;
            font-size: 0.9rem;
        }
        .driver-text .d-time {
            margin: 0;
            font-size: 0.75rem;
            opacity: 0.8;
        }
        .v-actions {
            display: flex;
            gap: 10px;
        }
        .v-speed {
            background: rgba(0,0,0,0.2);
            padding: 6px 12px;
            border-radius: 8px;
            font-size: 0.8rem;
            font-weight: 600;
            display: flex;
            align-items: center;
            gap: 6px;
        }
        .v-call {
            background: rgba(255,255,255,0.2);
            width: 34px;
            height: 34px;
            border-radius: 8px;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            text-decoration: none;
        }

        /* --- Map Container --- */
        .map-wrapper {
            background: white;
            padding: 15px;
            border-radius: 20px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.05);
            height: 100%;
            min-height: 500px; /* Base height for mobile */
            display: flex;
            flex-direction: column;
        }
        #map { 
            flex-grow: 1;
            width: 100%;
            border-radius: 16px;
            background: #d4d4d4;
            min-height: 500px; /* Ensure map holds height */
        }
        @media (min-width: 992px) {
            .map-wrapper { min-height: 700px; }
            #map { min-height: 100%; }
        }

        /* --- Route Section --- */
        .route-section {
            background: white;
            border-radius: 20px;
            padding: 24px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.05);
        }
        .route-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
            padding-bottom: 10px;
            border-bottom: 1px dashed #e2e8f0;
        }
        .route-title {
            font-size: 1rem;
            font-weight: 700;
            color: #1e293b;
            margin: 0;
            display: flex;
            align-items: center;
            gap: 8px;
        }
        .route-stops-count {
            font-size: 0.85rem;
            color: #64748b;
        }

        /* --- Timeline --- */
        .timeline {
            position: relative;
            padding-left: 20px;
        }
        .timeline::before {
            content: '';
            position: absolute;
            top: 15px;
            bottom: 20px;
            left: 25px;
            width: 2px;
            background: #cbd5e1;
            z-index: 1;
        }
        .stop-item {
            position: relative;
            margin-bottom: 15px;
            padding-left: 30px;
            z-index: 2;
        }
        .stop-item:last-child { margin-bottom: 0; }
        
        .stop-dot {
            position: absolute;
            left: 1px;
            top: 12px;
            width: 10px;
            height: 10px;
            border-radius: 50%;
            background: #64748b;
            border: 2px solid white;
            box-shadow: 0 0 0 2px #f1f5f9;
        }
        .stop-item.is-your-stop .stop-dot {
            background: #10b981;
            box-shadow: 0 0 0 3px rgba(16, 185, 129, 0.2);
        }

        .stop-card {
            padding: 12px 16px;
            border-radius: 12px;
            background: transparent;
            display: flex;
            justify-content: space-between;
            align-items: center;
            transition: all 0.2s;
        }
        .stop-item.is-your-stop .stop-card {
            background: #ecfdf5;
            border: 1px solid #a7f3d0;
        }

        .stop-info .s-name {
            font-weight: 600;
            color: #334155;
            margin: 0 0 4px 0;
            font-size: 0.95rem;
        }
        .stop-item.is-your-stop .s-name { color: #065f46; }

        .stop-times {
            display: flex;
            gap: 12px;
            font-size: 0.75rem;
            color: #64748b;
        }
        .s-time {
            display: flex;
            align-items: center;
            gap: 4px;
        }
        .s-time.pickup { color: #d97706; }
        .s-time.drop { color: #2563eb; }

        .stop-meta {
            display: flex;
            align-items: center;
            gap: 12px;
        }
        .your-stop-badge {
            background: #10b981;
            color: white;
            font-size: 0.65rem;
            font-weight: 800;
            padding: 3px 8px;
            border-radius: 12px;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        .stop-order {
            width: 24px;
            height: 24px;
            background: #f1f5f9;
            color: #94a3b8;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 0.75rem;
            font-weight: 700;
        }
        .stop-item.is-your-stop .stop-order {
            background: #d1fae5;
            color: #059669;
        }

    </style>
@stop

@section('content')

@php
    $isLive = false;
    $timeString = 'Updating...';
    $speed = 0;
    
    if ($latestLocation) {
        $lastPing = \Carbon\Carbon::parse($latestLocation->recorded_at);
        // Consider offline if no ping in last 5 minutes
        $isLive = $lastPing->diffInMinutes(now()) <= 5;
        $timeString = 'Updated ' . $lastPing->format('h:i A');
        $speed = round($latestLocation->speed ?? 0);
    }
@endphp

<div class="tracking-container">
    <div class="row g-4">
        
        <!-- LEFT COLUMN: INFO & ROUTE -->
        <div class="col-lg-4 col-md-5 order-2 order-md-1">
            
            <!-- HEADER CARD -->
            <div class="vehicle-header-card">
                <div class="v-top-row">
                    <div style="display: flex;">
                        <div class="v-icon-box">
                            <i class="fas fa-bus"></i>
                        </div>
                        <div class="v-info-box">
                            <h3 class="v-number">{{ $vehicle->vehicle_number }}</h3>
                            <p class="v-model">{{ $vehicle->model ?? 'School Bus' }}</p>
                        </div>
                    </div>
                    
                    <div class="v-status-badge {{ $isLive ? 'live' : 'offline' }}" id="statusBadge">
                        <span class="dot"></span>
                        <span id="statusText">{{ $isLive ? 'LIVE' : 'OFFLINE' }}</span>
                    </div>
                </div>
                
                <div class="v-bottom-row">
                    <div class="driver-info">
                        <div class="driver-avatar">
                            <i class="fas fa-user"></i>
                        </div>
                        <div class="driver-text">
                            <p class="d-name">{{ $vehicle->driver_name ?? 'Driver Not Assigned' }}</p>
                            <p class="d-time" id="lastUpdated">{{ $timeString }}</p>
                        </div>
                    </div>
                    
                    <div class="v-actions">
                        <div class="v-speed">
                            <i class="fas fa-tachometer-alt"></i> <span id="speedVal">{{ $speed }} km/h</span>
                        </div>
                        @if($vehicle->driver_phone)
                        <a href="tel:{{ $vehicle->driver_phone }}" class="v-call" title="Call Driver">
                            <i class="fas fa-phone-alt"></i>
                        </a>
                        @endif
                    </div>
                </div>
            </div>

            <!-- ROUTE LIST -->
            <div class="route-section">
                <div class="route-header">
                    <h4 class="route-title"><i class="fas fa-route" style="color:#a46d50;"></i> Route: {{ $transportRoute->name ?? 'Unknown' }}</h4>
                    <span class="route-stops-count">{{ count($routeStops) }} stops</span>
                </div>

                <div class="timeline">
                    @foreach($routeStops as $stop)
                        @php 
                            $isYourStop = $studentAssignedStop && $studentAssignedStop->id == $stop['id']; 
                        @endphp
                        <div class="stop-item {{ $isYourStop ? 'is-your-stop' : '' }}" data-lat="{{ $stop['latitude'] }}" data-lng="{{ $stop['longitude'] }}">
                            <div class="stop-dot"></div>
                            <div class="stop-card">
                                <div class="stop-info">
                                    <h5 class="s-name">{{ $stop['name'] }}</h5>
                                    <div class="stop-times">
                                        @if($stop['pickup_time'])
                                            <span class="s-time pickup" title="Pickup"><i class="fas fa-arrow-up"></i> {{ $stop['pickup_time'] }}</span>
                                        @endif
                                        @if($stop['drop_time'])
                                            <span class="s-time drop" title="Drop"><i class="fas fa-arrow-down"></i> {{ $stop['drop_time'] }}</span>
                                        @endif
                                    </div>
                                </div>
                                <div class="stop-meta">
                                    @if($isYourStop)
                                        <span class="your-stop-badge">YOUR STOP</span>
                                    @endif
                                    <div class="stop-order">{{ $stop['stop_order'] }}</div>
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>

        </div>

        <!-- RIGHT COLUMN: MAP AREA -->
        <div class="col-lg-8 col-md-7 order-1 order-md-2 mb-4 mb-md-0">
            <div class="map-wrapper">
                <div id="map"></div>
            </div>
        </div>

    </div>
</div>

@stop

@push('js')
<script src="{{ asset('local-cdn-cache/unpkg-com-leaflet.js') }}"></script>
<script>
    document.addEventListener('DOMContentLoaded', function() {
        
        // --- 1. Map Initialization ---
        // Default center (can be overridden if location exists)
        let mapCenter = [21.251, 81.629]; // Raipur approximate center fallback
        
        @if($latestLocation && $latestLocation->latitude && $latestLocation->longitude)
            mapCenter = [{{ $latestLocation->latitude }}, {{ $latestLocation->longitude }}];
        @elseif(count($routeStops) > 0)
            mapCenter = [{{ $routeStops[0]['latitude'] }}, {{ $routeStops[0]['longitude'] }}];
        @endif

        const map = L.map('map', {
            zoomControl: false // Cleaner look
        }).setView(mapCenter, 13);

        L.control.zoom({ position: 'topright' }).addTo(map);

        // Map styling (Google Maps like look)
        L.tileLayer('https://{s}.basemaps.cartocdn.com/rastertiles/voyager/{z}/{x}/{y}{r}.png', {
            attribution: '&copy; OpenStreetMap &copy; CARTO'
        }).addTo(map);

        // --- 2. Draw Route Stops & Line ---
        const routeStops = @json($routeStops);
        const latLngs = [];
        
        // Determine "Your Stop" ID to style marker differently
        const yourStopId = {{ $studentAssignedStop ? $studentAssignedStop->id : 'null' }};

        // Custom HTML markers for stops
        routeStops.forEach(stop => {
            latLngs.push([stop.latitude, stop.longitude]);
            
            const isYours = stop.id === yourStopId;
            const iconBg = isYours ? '#10b981' : '#475569';
            const iconContent = isYours ? '<i class="fas fa-user"></i>' : '<i class="fas fa-map-marker-alt"></i>';
            
            const stopIcon = L.divIcon({
                className: 'custom-stop-marker',
                html: `<div style="background-color: ${iconBg}; color: white; width: 28px; height: 28px; border-radius: 50%; display: flex; align-items: center; justify-content: center; border: 2px solid white; box-shadow: 0 2px 5px rgba(0,0,0,0.3); font-size: 12px; position:relative; top:-14px; left:-14px;">
                        ${iconContent}
                       </div>
                       <div style="position:absolute; top: 18px; left:-25px; width: 80px; text-align:center; font-size: 10px; font-weight: bold; text-shadow: 1px 1px 0px #fff, -1px -1px 0px #fff, 1px -1px 0px #fff, -1px 1px 0px #fff;">
                        ${isYours ? '<span style="background:#10b981; border-radius:4px; padding:1px 4px; color:white; font-size:9px;">Your Stop</span>' : 'Stop ' + stop.stop_order}
                       </div>`,
                iconSize: [0, 0] // Anchor is handled inside HTML
            });

            L.marker([stop.latitude, stop.longitude], {icon: stopIcon}).addTo(map);
        });

        // Draw connecting polyline
        if (latLngs.length > 1) {
            const polyline = L.polyline(latLngs, {
                color: '#3b82f6', // Bright blue path
                weight: 4,
                opacity: 0.8,
                dashArray: '10, 8' // Dashed line for clean look
            }).addTo(map);
            
            // Auto fit bounds except if we actively want to track the bus
            // map.fitBounds(polyline.getBounds(), { padding: [30, 30] });
        }


        // --- 3. Bus Marker & Tracking ---
        @if($latestLocation)
            const busHtml = `<div style="background-color: #facc15; border-radius: 8px; border: 2px solid white; width: 36px; height: 36px; display: flex; align-items: center; justify-content: center; box-shadow: 0 4px 10px rgba(0,0,0,0.4); position:relative; top:-18px; left:-18px;">
                                <i class="fas fa-bus" style="color: #1e293b; font-size: 18px;"></i>
                            </div>`;
            const busIcon = L.divIcon({
                className: 'bus-marker',
                html: busHtml,
                iconSize: [0, 0]
            });

            const busMarker = L.marker([{{ $latestLocation->latitude }}, {{ $latestLocation->longitude }}], {icon: busIcon}).addTo(map);
            
            // Center map on bus initially
            map.panTo([{{ $latestLocation->latitude }}, {{ $latestLocation->longitude }}]);

            // --- 4. Live Updates ---
            function updateBusLocation() {
                fetch('{{ route("parent.transport.location", $vehicle->id) }}')
                    .then(response => {
                        if(!response.ok) throw new Error("Location API error");
                        return response.json();
                    })
                    .then(data => {
                        if(data.latitude && data.longitude) {
                            const newLatLng = new L.LatLng(data.latitude, data.longitude);
                            busMarker.setLatLng(newLatLng);
                            map.panTo(newLatLng);
                            
                            // Update UI
                            document.getElementById('speedVal').innerText = Math.round(data.speed || 0) + ' km/h';
                            
                            const recorded = new Date(data.recorded_at);
                            let hours = recorded.getHours();
                            let minutes = recorded.getMinutes();
                            const ampm = hours >= 12 ? 'PM' : 'AM';
                            hours = hours % 12;
                            hours = hours ? hours : 12; 
                            minutes = minutes < 10 ? '0'+minutes : minutes;
                            const strTime = hours + ':' + minutes + ' ' + ampm;
                            
                            document.getElementById('lastUpdated').innerText = 'Updated ' + strTime;
                            
                            // Check if live (pinged within last 5 mins)
                            const now = new Date();
                            const diffMins = Math.round((now - recorded) / 60000);
                            
                            const statusBadge = document.getElementById('statusBadge');
                            const statusText = document.getElementById('statusText');
                            
                            if (diffMins <= 5) {
                                statusBadge.className = 'v-status-badge live';
                                statusText.innerText = 'LIVE';
                            } else {
                                statusBadge.className = 'v-status-badge offline';
                                statusText.innerText = 'OFFLINE';
                            }
                        }
                    })
                    .catch(error => console.error('Tracking fetch error:', error));
            }

            // Poll every 10 seconds
            setInterval(updateBusLocation, 10000);
        @endif
    });
</script>
@endpush