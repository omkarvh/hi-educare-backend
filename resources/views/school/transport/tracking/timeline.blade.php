@extends('adminlte::page')

@section('title', 'Trip Timeline')

@section('content_header')
    <div class="d-flex justify-content-between align-items-center">
        <h3 class="font-weight-bold"><i class="fas fa-route text-primary mr-2"></i>Trip Timeline</h3>
        <div>
            @if($selectedVehicle && $selectedDate === now()->toDateString())
            <span class="badge badge-success p-2 mr-2" id="liveBadge" style="font-size:.8rem;cursor:pointer;" onclick="toggleAutoRefresh()" title="Click to pause/resume">
                <span class="live-pulse-dot"></span> Live — Auto-refreshing
            </span>
            @endif
            <a href="{{ route('school.transport.tracking.index') }}" class="btn btn-sm btn-secondary">
                <i class="fas fa-arrow-left mr-1"></i> Back to Tracking
            </a>
        </div>
    </div>
@stop

@section('css')
    <link rel="stylesheet" href="{{ asset('local-cdn-cache/unpkg-com-leaflet.css') }}" integrity="sha256-p4NxAoJBhIIN+hmNHrzRCf9tD/miZyoHS5obTRR9BMY=" crossorigin=""/>
    <style>
        #map { height: 70vh; border-radius: .5rem; border: 2px solid #dee2e6; }
        .timeline-sidebar { max-height: 70vh; overflow-y: auto; }
        .timeline-point { cursor: pointer; transition: all .15s; border-left: 3px solid transparent; }
        .timeline-point:hover, .timeline-point.active { background-color: #e8f4fd; border-left-color: #007bff; }
        .summary-card { background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: #fff; border-radius: .75rem; }
        .summary-card .stat-value { font-size: 1.4rem; font-weight: 700; }
        .summary-card .stat-label { font-size: .75rem; opacity: .85; text-transform: uppercase; letter-spacing: .5px; }
        .stop-badge { display: inline-block; background: #28a745; color: #fff; padding: 2px 8px; border-radius: 12px; font-size: .7rem; font-weight: 600; }
        .speed-badge { font-size: .7rem; padding: 1px 6px; border-radius: 8px; }
        .speed-low { background: #d4edda; color: #155724; }
        .speed-medium { background: #fff3cd; color: #856404; }
        .speed-high { background: #f8d7da; color: #721c24; }
        .playback-controls { position: absolute; bottom: 20px; left: 50%; transform: translateX(-50%); z-index: 1000; background: rgba(0,0,0,.75); backdrop-filter: blur(8px); padding: 8px 20px; border-radius: 30px; display: none; }
        .playback-controls.show { display: flex; }
        .playback-controls button { background: none; border: none; color: #fff; font-size: 1.2rem; cursor: pointer; padding: 0 10px; }
        .playback-controls button:hover { color: #4fc3f7; }
        .no-data-illustration { text-align: center; padding: 60px 20px; }
        .no-data-illustration i { font-size: 4rem; color: #dee2e6; }
        .live-pulse-dot { display:inline-block; width:8px; height:8px; border-radius:50%; background:#fff; margin-right:5px; animation:livePulse 1.5s ease-in-out infinite; }
        @keyframes livePulse { 0%,100%{opacity:1;transform:scale(1)} 50%{opacity:.3;transform:scale(.6)} }
        .new-point-flash { animation: flashNew .6s ease; }
        @keyframes flashNew { 0%{background:#d4edda} 100%{background:transparent} }
    </style>
@stop

@section('content')
{{-- Vehicle & Date Selector --}}
<div class="card card-primary card-outline shadow-sm mb-3">
    <div class="card-body py-3">
        <form method="GET" action="{{ route('school.transport.tracking.timeline') }}" class="row align-items-end">
            <div class="col-md-5">
                <label class="font-weight-bold mb-1"><i class="fas fa-bus mr-1"></i> Vehicle</label>
                <select name="vehicle_id" class="form-control" required>
                    <option value="">-- Select Vehicle --</option>
                    @foreach($vehicles as $v)
                        <option value="{{ $v->id }}" {{ ($selectedVehicle && $selectedVehicle->id == $v->id) ? 'selected' : '' }}>
                            {{ $v->vehicle_number }} {{ $v->model ? '- '.$v->model : '' }} ({{ $v->driver_name ?? 'No Driver' }})
                        </option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-4">
                <label class="font-weight-bold mb-1"><i class="fas fa-calendar-day mr-1"></i> Date</label>
                <input type="date" name="date" class="form-control" value="{{ $selectedDate }}" max="{{ now()->toDateString() }}">
            </div>
            <div class="col-md-3">
                <button type="submit" class="btn btn-primary btn-block">
                    <i class="fas fa-search mr-1"></i> View Timeline
                </button>
            </div>
        </form>
    </div>
</div>

@if($selectedVehicle && $trackingData->count() > 0)
    {{-- Trip Summary Cards --}}
    @php
        $first = $trackingData->first();
        $last = $trackingData->last();
        $maxSpeed = $trackingData->max('speed');
        $avgSpeed = round($trackingData->avg('speed'), 1);
        $durationMinutes = $first->recorded_at->diffInMinutes($last->recorded_at);
        $hours = intdiv($durationMinutes, 60);
        $mins = $durationMinutes % 60;
        
        $totalDistance = 0;
        for ($i = 1; $i < $trackingData->count(); $i++) {
            $lat1 = deg2rad($trackingData[$i-1]->latitude);
            $lon1 = deg2rad($trackingData[$i-1]->longitude);
            $lat2 = deg2rad($trackingData[$i]->latitude);
            $lon2 = deg2rad($trackingData[$i]->longitude);
            $dlat = $lat2 - $lat1;
            $dlon = $lon2 - $lon1;
            $a = sin($dlat/2)**2 + cos($lat1)*cos($lat2)*sin($dlon/2)**2;
            $totalDistance += 6371 * 2 * atan2(sqrt($a), sqrt(1-$a));
        }
    @endphp
    <div class="summary-card p-3 mb-3">
        <div class="row text-center">
            <div class="col">
                <div class="stat-value">{{ $first->recorded_at->format('h:i A') }}</div>
                <div class="stat-label">Trip Start</div>
            </div>
            <div class="col">
                <div class="stat-value">{{ $last->recorded_at->format('h:i A') }}</div>
                <div class="stat-label">Trip End</div>
            </div>
            <div class="col">
                <div class="stat-value">{{ $hours > 0 ? $hours.'h ' : '' }}{{ $mins }}m</div>
                <div class="stat-label">Duration</div>
            </div>
            <div class="col">
                <div class="stat-value">{{ round($totalDistance, 1) }} km</div>
                <div class="stat-label">Distance</div>
            </div>
            <div class="col">
                <div class="stat-value">{{ $avgSpeed }} km/h</div>
                <div class="stat-label">Avg Speed</div>
            </div>
            <div class="col">
                <div class="stat-value">{{ $trackingData->count() }}</div>
                <div class="stat-label">GPS Points</div>
            </div>
        </div>
    </div>

    {{-- Stop Arrivals --}}
    @if($stopArrivals->count() > 0)
    <div class="card card-outline card-success shadow-sm mb-3">
        <div class="card-header py-2">
            <h6 class="card-title mb-0"><i class="fas fa-map-marker-alt mr-1"></i> Stop Arrivals ({{ $stopArrivals->count() }})</h6>
        </div>
        <div class="card-body p-0">
            <table class="table table-sm table-striped mb-0">
                <thead class="thead-light">
                    <tr>
                        <th>#</th>
                        <th>Stop Name</th>
                        <th>Arrived</th>
                        <th>Departed</th>
                        <th>Wait Time</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($stopArrivals as $arrival)
                    <tr>
                        <td>{{ $arrival->routeStop->stop_order ?? '-' }}</td>
                        <td><strong>{{ $arrival->routeStop->name ?? 'Unknown' }}</strong></td>
                        <td><span class="badge badge-success">{{ $arrival->arrived_at->format('h:i:s A') }}</span></td>
                        <td>
                            @if($arrival->departed_at)
                                <span class="badge badge-secondary">{{ $arrival->departed_at->format('h:i:s A') }}</span>
                            @else
                                <span class="badge badge-warning">Still at stop</span>
                            @endif
                        </td>
                        <td>
                            @if($arrival->departed_at)
                                {{ $arrival->arrived_at->diffInMinutes($arrival->departed_at) }} min
                            @else
                                —
                            @endif
                        </td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
    @endif

    {{-- Proximity Alerts --}}
    @if($proximityAlerts->count() > 0)
    <div class="card card-outline card-warning shadow-sm mb-3">
        <div class="card-header py-2">
            <h6 class="card-title mb-0"><i class="fas fa-bell mr-1"></i> Parent Notifications Sent ({{ $proximityAlerts->count() }})</h6>
        </div>
        <div class="card-body p-0">
            <table class="table table-sm table-striped mb-0">
                <thead class="thead-light">
                    <tr>
                        <th>Student</th>
                        <th>Stop</th>
                        <th>Distance</th>
                        <th>Notified At</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($proximityAlerts as $alert)
                    <tr>
                        <td><strong>{{ $alert->student->first_name ?? '' }} {{ $alert->student->last_name ?? '' }}</strong></td>
                        <td>{{ $alert->routeStop->name ?? 'Unknown' }}</td>
                        <td><span class="badge badge-info">{{ $alert->distance_km }} km</span></td>
                        <td><span class="badge badge-warning">{{ $alert->notified_at->format('h:i:s A') }}</span></td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
    @endif

    {{-- Map + Timeline Sidebar --}}
    <div class="row">
        <div class="col-md-8">
            <div class="card shadow-sm">
                <div class="card-body p-2 position-relative">
                    <div id="map"></div>
                    {{-- Playback Controls --}}
                    <div class="playback-controls" id="playbackControls">
                        <button onclick="playbackPrev()" title="Previous"><i class="fas fa-step-backward"></i></button>
                        <button onclick="togglePlayback()" id="playPauseBtn" title="Play/Pause"><i class="fas fa-play"></i></button>
                        <button onclick="playbackNext()" title="Next"><i class="fas fa-step-forward"></i></button>
                        <span id="playbackTime" style="color:#fff; margin-left:10px; font-size:.85rem;"></span>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card shadow-sm">
                <div class="card-header bg-white d-flex justify-content-between align-items-center py-2">
                    <h6 class="mb-0 font-weight-bold"><i class="fas fa-clock mr-1"></i> Timeline Events</h6>
                    <button class="btn btn-xs btn-outline-primary" onclick="togglePlaybackUI()">
                        <i class="fas fa-play mr-1"></i> Replay
                    </button>
                </div>
                <div class="card-body p-0 timeline-sidebar">
                    <div class="list-group list-group-flush">
                        @foreach($trackingData as $index => $point)
                            <a href="javascript:void(0)" 
                               class="list-group-item list-group-item-action timeline-point py-2 px-3" 
                               data-index="{{ $index }}"
                               data-lat="{{ $point->latitude }}" 
                               data-lng="{{ $point->longitude }}"
                               onclick="focusPoint({{ $index }})">
                                <div class="d-flex justify-content-between align-items-center">
                                    <div>
                                        <i class="fas fa-map-pin text-primary mr-1" style="font-size:.7rem;"></i>
                                        <strong style="font-size:.85rem;">{{ $point->recorded_at->format('h:i:s A') }}</strong>
                                    </div>
                                    @php
                                        $speed = round($point->speed, 1);
                                        $speedClass = $speed < 20 ? 'speed-low' : ($speed < 50 ? 'speed-medium' : 'speed-high');
                                    @endphp
                                    <span class="speed-badge {{ $speedClass }}">{{ $speed }} km/h</span>
                                </div>
                                <small class="text-muted" style="font-size:.7rem;">
                                    {{ number_format($point->latitude, 5) }}, {{ number_format($point->longitude, 5) }}
                                </small>
                            </a>
                        @endforeach
                    </div>
                </div>
            </div>
        </div>
    </div>

@elseif($selectedVehicle)
    {{-- No data for this date --}}
    <div class="card shadow-sm">
        <div class="card-body no-data-illustration">
            <i class="fas fa-map-marked-alt mb-3"></i>
            <h5 class="text-muted">No tracking data for {{ \Carbon\Carbon::parse($selectedDate)->format('d M Y') }}</h5>
            <p class="text-muted">This vehicle didn't have any active trips on this date. Try selecting a different date.</p>
        </div>
    </div>
@else
    {{-- Initial state --}}
    <div class="card shadow-sm">
        <div class="card-body no-data-illustration">
            <i class="fas fa-route mb-3"></i>
            <h5 class="text-muted">Select a vehicle and date to view trip history</h5>
            <p class="text-muted">View the complete journey of any school bus on any date — like Google Timeline</p>
        </div>
    </div>
@endif
@stop

@push('js')
<script src="{{ asset('local-cdn-cache/unpkg-com-leaflet.js') }}" integrity="sha256-20nQCchB9co0qIjJZRGuk2/Z9VM+kNiyxNV1lvTlZBo=" crossorigin=""></script>
<script>
@if($selectedVehicle && $trackingData->count() > 0)
    // ─── Tracking Data ────────────────────────────────────
    @php
        $pointsJson = $trackingData->map(function($p) {
            return [
                'lat' => (float)$p->latitude,
                'lng' => (float)$p->longitude,
                'speed' => (float)$p->speed,
                'time' => $p->recorded_at->format('h:i:s A'),
            ];
        })->values();

        $stopsJson = $routeStops->map(function($s) {
            return [
                'name' => $s->name,
                'lat' => (float)$s->latitude,
                'lng' => (float)$s->longitude,
                'order' => $s->stop_order,
                'route' => optional($s->route)->name,
            ];
        })->values();
    @endphp
    const points = {!! json_encode($pointsJson) !!};
    const stops = {!! json_encode($stopsJson) !!};

    // ─── Map Setup ──────────────────────────────────────
    const latlngs = points.map(p => [p.lat, p.lng]);
    const map = L.map('map').fitBounds(L.latLngBounds(latlngs).pad(0.1));

    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
        attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a>'
    }).addTo(map);

    // ─── Trip Polyline (gradient effect using segments) ────
    const polyline = L.polyline(latlngs, {
        color: '#4a90d9',
        weight: 4,
        opacity: 0.85,
        smoothFactor: 1
    }).addTo(map);

    // ─── Start & End Markers ──────────────────────────────
    const startIcon = L.divIcon({
        html: '<div style="background:#28a745;color:#fff;border-radius:50%;width:30px;height:30px;display:flex;align-items:center;justify-content:center;font-size:14px;font-weight:bold;border:2px solid #fff;box-shadow:0 2px 6px rgba(0,0,0,.3);">S</div>',
        iconSize: [30, 30],
        iconAnchor: [15, 15],
        className: ''
    });

    const endIcon = L.divIcon({
        html: '<div style="background:#dc3545;color:#fff;border-radius:50%;width:30px;height:30px;display:flex;align-items:center;justify-content:center;font-size:14px;font-weight:bold;border:2px solid #fff;box-shadow:0 2px 6px rgba(0,0,0,.3);">E</div>',
        iconSize: [30, 30],
        iconAnchor: [15, 15],
        className: ''
    });

    L.marker(latlngs[0], {icon: startIcon}).addTo(map)
        .bindPopup(`<b>Trip Start</b><br>${points[0].time}`);
    L.marker(latlngs[latlngs.length - 1], {icon: endIcon}).addTo(map)
        .bindPopup(`<b>Trip End</b><br>${points[points.length - 1].time}`);

    // ─── Route Stop Markers ──────────────────────────────
    stops.forEach(stop => {
        const stopIcon = L.divIcon({
            html: `<div style="background:#ff9800;color:#fff;border-radius:50%;width:24px;height:24px;display:flex;align-items:center;justify-content:center;font-size:11px;font-weight:bold;border:2px solid #fff;box-shadow:0 2px 4px rgba(0,0,0,.2);">${stop.order}</div>`,
            iconSize: [24, 24],
            iconAnchor: [12, 12],
            className: ''
        });
        L.marker([stop.lat, stop.lng], {icon: stopIcon}).addTo(map)
            .bindPopup(`<b>Stop #${stop.order}:</b> ${stop.name}` + (stop.route ? `<br><small>${stop.route}</small>` : ''));
    });

    // ─── Moving Bus Marker (for focus & playback) ─────────
    const busIcon = L.icon({
        iconUrl: 'https://img.icons8.com/plasticine/100/bus.png',
        iconSize: [40, 40],
        iconAnchor: [20, 40],
        popupAnchor: [0, -35]
    });
    const busMarker = L.marker(latlngs[0], {icon: busIcon, zIndexOffset: 1000}).addTo(map);
    busMarker.bindPopup('').openPopup();

    let currentIndex = 0;

    function focusPoint(index) {
        currentIndex = index;
        const p = points[index];
        busMarker.setLatLng([p.lat, p.lng]);
        busMarker.setPopupContent(`<b>${p.time}</b><br>Speed: ${p.speed} km/h`).openPopup();
        map.panTo([p.lat, p.lng]);

        // Highlight sidebar
        document.querySelectorAll('.timeline-point').forEach(el => el.classList.remove('active'));
        const activeEl = document.querySelector(`.timeline-point[data-index="${index}"]`);
        if (activeEl) {
            activeEl.classList.add('active');
            activeEl.scrollIntoView({behavior: 'smooth', block: 'nearest'});
        }
    }

    // ─── Playback Controls ────────────────────────────────
    let playbackInterval = null;
    let isPlaying = false;

    function togglePlaybackUI() {
        document.getElementById('playbackControls').classList.toggle('show');
    }

    function togglePlayback() {
        if (isPlaying) {
            clearInterval(playbackInterval);
            document.getElementById('playPauseBtn').innerHTML = '<i class="fas fa-play"></i>';
        } else {
            playbackInterval = setInterval(() => {
                if (currentIndex < points.length - 1) {
                    focusPoint(currentIndex + 1);
                    document.getElementById('playbackTime').textContent = points[currentIndex].time;
                } else {
                    togglePlayback(); // Auto-stop at end
                }
            }, 300);
            document.getElementById('playPauseBtn').innerHTML = '<i class="fas fa-pause"></i>';
        }
        isPlaying = !isPlaying;
    }

    function playbackNext() {
        if (currentIndex < points.length - 1) focusPoint(currentIndex + 1);
    }

    function playbackPrev() {
        if (currentIndex > 0) focusPoint(currentIndex - 1);
    }

    // Initialize
    focusPoint(0);

    // ─── AJAX Auto-Refresh (10s) ─────────────────────────
    @if($selectedDate === now()->toDateString())
    (function() {
        let autoRefreshEnabled = true;
        let lastPointCount = points.length;
        const vehicleId = {{ $selectedVehicle->id }};
        const dateStr = '{{ $selectedDate }}';
        const dataUrl = '{{ route("school.transport.tracking.timeline.data") }}';

        // Expose toggle for the badge click
        window.toggleAutoRefresh = function() {
            autoRefreshEnabled = !autoRefreshEnabled;
            const badge = document.getElementById('liveBadge');
            if (autoRefreshEnabled) {
                badge.className = 'badge badge-success p-2 mr-2';
                badge.innerHTML = '<span class="live-pulse-dot"></span> Live — Auto-refreshing';
            } else {
                badge.className = 'badge badge-secondary p-2 mr-2';
                badge.innerHTML = '<i class="fas fa-pause mr-1"></i> Paused — Click to resume';
            }
        };

        setInterval(function() {
            if (!autoRefreshEnabled) return;

            $.ajax({
                url: dataUrl,
                data: { vehicle_id: vehicleId, date: dateStr },
                dataType: 'json',
                success: function(resp) {
                    if (!resp.tracking || resp.tracking.length <= lastPointCount) return;

                    // New points arrived
                    const newPoints = resp.tracking.slice(lastPointCount);
                    lastPointCount = resp.tracking.length;

                    newPoints.forEach(function(np) {
                        const lat = parseFloat(np.latitude);
                        const lng = parseFloat(np.longitude);
                        const speed = parseFloat(np.speed || 0).toFixed(1);
                        const time = new Date(np.recorded_at).toLocaleTimeString('en-US', {hour:'2-digit', minute:'2-digit', second:'2-digit'});
                        const speedClass = speed < 20 ? 'speed-low' : (speed < 50 ? 'speed-medium' : 'speed-high');

                        // Add to map polyline
                        const newLatLng = [lat, lng];
                        polyline.addLatLng(newLatLng);
                        latlngs.push(newLatLng);
                        points.push({ lat: lat, lng: lng, speed: parseFloat(speed), time: time });

                        // Move bus marker to latest point
                        busMarker.setLatLng(newLatLng);
                        busMarker.setPopupContent('<b>' + time + '</b><br>Speed: ' + speed + ' km/h').openPopup();

                        // Move end marker
                        map.eachLayer(function(layer) {
                            if (layer instanceof L.Marker && layer !== busMarker) {
                                const html = layer.options.icon && layer.options.icon.options ? layer.options.icon.options.html : '';
                                if (typeof html === 'string' && html.includes('>E<')) {
                                    layer.setLatLng(newLatLng);
                                    layer.setPopupContent('<b>Trip End</b><br>' + time);
                                }
                            }
                        });

                        // Add to timeline sidebar
                        const idx = points.length - 1;
                        const html = '<a href="javascript:void(0)" ' +
                            'class="list-group-item list-group-item-action timeline-point py-2 px-3 new-point-flash" ' +
                            'data-index="' + idx + '" ' +
                            'data-lat="' + lat + '" data-lng="' + lng + '" ' +
                            'onclick="focusPoint(' + idx + ')">' +
                            '<div class="d-flex justify-content-between align-items-center">' +
                            '<div><i class="fas fa-map-pin text-primary mr-1" style="font-size:.7rem;"></i>' +
                            '<strong style="font-size:.85rem;">' + time + '</strong></div>' +
                            '<span class="speed-badge ' + speedClass + '">' + speed + ' km/h</span>' +
                            '</div>' +
                            '<small class="text-muted" style="font-size:.7rem;">' +
                            lat.toFixed(5) + ', ' + lng.toFixed(5) + '</small></a>';
                        $('.timeline-sidebar .list-group').append(html);
                    });

                    // Scroll to bottom of timeline
                    const sidebar = document.querySelector('.timeline-sidebar');
                    if (sidebar) sidebar.scrollTop = sidebar.scrollHeight;

                    // Update summary cards if present
                    if (resp.summary) {
                        const s = resp.summary;
                        const statValues = document.querySelectorAll('.summary-card .stat-value');
                        if (statValues.length >= 6) {
                            statValues[1].textContent = s.end_time;
                            statValues[2].textContent = s.duration;
                            statValues[3].textContent = s.total_distance_km + ' km';
                            statValues[4].textContent = s.avg_speed + ' km/h';
                            statValues[5].textContent = s.total_points;
                        }
                    }

                    // Pan map to latest
                    map.panTo([points[points.length - 1].lat, points[points.length - 1].lng]);
                },
                error: function() {
                    console.log('[Timeline] Auto-refresh fetch failed, will retry...');
                }
            });
        }, 10000); // every 10 seconds
    })();
    @endif
@endif
</script>
@endpush
