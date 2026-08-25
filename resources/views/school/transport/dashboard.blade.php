@extends('adminlte::page')

@section('title', 'Transport Dashboard')

@section('css')
<link rel="stylesheet" href="{{ asset('local-cdn-cache/unpkg-com-leaflet.css') }}" integrity="sha256-p4NxAoJBhIIN+hmNHrzRCf9tD/miZyoHS5obTRR9BMY=" crossorigin=""/>
<style>
    .ts-card {
        font-family: 'Inter', sans-serif;
        background: #ffffff;
        border-radius: 12px;
        border: 1px solid #e2e8f0;
        box-shadow: 0 1px 3px rgba(0,0,0,0.05);
        margin-bottom: 20px;
    }
    
    .ts-stat-card {
        display: flex;
        flex-direction: row;
        justify-content: flex-start;
        align-items: center;
        position: relative;
        padding: 20px;
    }
    
    .ts-stat-icon {
        width: 48px;
        height: 48px;
        border-radius: 8px;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 1.4rem;
        margin-bottom: 0;
        margin-right: 15px;
        flex-shrink: 0;
    }

    .ts-stat-icon.bg-light-gray { background-color: #f1f5f9; color: #64748b; }
    .ts-stat-icon.bg-light-yellow { background-color: #fef3c7; color: #d97706; }
    .ts-stat-icon.bg-light-blue { background-color: #e0f2fe; color: #0284c7; }
    .ts-stat-icon.bg-light-indigo { background-color: var(--tpl-primary-soft); color: var(--tpl-primary); }
    
    .ts-stat-content {
        display: flex;
        flex-direction: column;
        justify-content: center;
    }

    .ts-stat-value {
        font-size: 1.8rem;
        font-weight: 800;
        color: #0f172a;
        line-height: 1;
        margin-bottom: 0;
        margin-top: 5px;
    }
    
    .ts-stat-label {
        font-size: 0.75rem;
        color: #64748b;
        font-weight: 600;
        text-transform: uppercase;
        letter-spacing: 0.5px;
        margin-bottom: 0;
    }
    
    .ts-section-title {
        font-size: 1.1rem;
        font-weight: 700;
        color: #0f172a;
        padding: 20px;
        border-bottom: 1px solid #e2e8f0;
        display: flex;
        justify-content: space-between;
        align-items: center;
    }
    
    .ts-table {
        width: 100%;
        margin-bottom: 0;
    }
    .ts-table th {
        background-color: #0f172a;
        color: #ffffff;
        font-weight: 600;
        font-size: 0.85rem;
        text-transform: uppercase;
        padding: 15px 20px;
        border: none;
    }
    .ts-table td {
        padding: 15px 20px;
        vertical-align: middle;
        border-bottom: 1px solid #f1f5f9;
        color: #334155;
        font-size: 0.95rem;
    }
    .ts-table tr:last-child td {
        border-bottom: none;
    }
    
    .badge-status {
        padding: 5px 10px;
        border-radius: 20px;
        font-size: 0.75rem;
        font-weight: 600;
    }
    .badge-status.active { background-color: #dcfce7; color: #166534; }
    .badge-status.maintenance { background-color: #fef9c3; color: #854d0e; }

    .ts-alert-item {
        padding: 15px 0;
        border-bottom: 1px solid #f1f5f9;
        display: flex;
        gap: 15px;
    }
    .ts-alert-item:last-child {
        border-bottom: none;
        padding-bottom: 0;
    }
    .ts-alert-icon {
        width: 30px;
        height: 30px;
        border-radius: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 0.85rem;
        flex-shrink: 0;
    }
    .ts-alert-icon.danger { background-color: #fee2e2; color: #dc2626; }
    .ts-alert-icon.warning { background-color: #fef3c7; color: #d97706; }
    .ts-alert-icon.success { background-color: #dcfce7; color: #166534; }
    
    .ts-alert-content h4 {
        font-size: 0.95rem;
        font-weight: 600;
        color: #0f172a;
        margin: 0 0 4px 0;
    }
    .ts-alert-content p {
        font-size: 0.85rem;
        color: #64748b;
        margin: 0 0 5px 0;
    }
    .ts-alert-time {
        font-size: 0.75rem;
        color: #94a3b8;
        font-weight: 500;
        text-transform: uppercase;
    }

    .ts-dark-card {
        background-color: #0f172a;
        color: #ffffff;
    }
    .ts-dark-card .ts-section-title {
        color: #ffffff;
    }
    .ts-progress-label {
        font-size: 0.85rem;
        color: #cbd5e1;
        margin-bottom: 8px;
        display: flex;
        justify-content: space-between;
    }
    .ts-progress {
        height: 6px;
        background-color: #334155;
        border-radius: 3px;
        margin-bottom: 20px;
        overflow: hidden;
    }
    .ts-progress-bar.yellow { background-color: #f59e0b; }
    .ts-progress-bar.green { background-color: #10b981; }

    #fleet-map {
        height: 400px;
        border-radius: 8px;
        background-color: #f1f5f9;
        /* Dot grid pattern for when map tiles are loading or transparent */
        background-image: radial-gradient(#cbd5e1 1px, transparent 1px);
        background-size: 20px 20px;
    }
    
    .leaflet-popup-content-wrapper {
        border-radius: 8px;
        box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1);
    }
    .leaflet-popup-content {
        font-family: 'Inter', sans-serif;
        margin: 12px 16px;
    }
</style>
@stop

@section('content')
@include('school.transport.partials.header', ['activeTab' => 'dashboard'])

<div class="pt-2 pb-4">
    <!-- Stats Row -->
    <div class="row mb-4">
        <div class="col-md-3">
            <div class="ts-card ts-stat-card h-100">
                <div class="ts-stat-icon bg-light-gray"><i class="fas fa-bus"></i></div>
                <div class="ts-stat-content">
                    <div class="ts-stat-label">Total Vehicles</div>
                    <div class="ts-stat-value">{{ $totalVehicles }}</div>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="ts-card ts-stat-card h-100">
                <div class="ts-stat-icon bg-light-yellow"><i class="fas fa-route"></i></div>
                <div class="ts-stat-content">
                    <div class="ts-stat-label">Active Routes</div>
                    <div class="ts-stat-value">{{ $activeRoutes }}</div>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="ts-card ts-stat-card h-100">
                <div class="ts-stat-icon bg-light-indigo"><i class="fas fa-users"></i></div>
                <div class="ts-stat-content">
                    <div class="ts-stat-label">Students Using Transport</div>
                    <div class="ts-stat-value">{{ $studentsUsingTransport }}</div>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="ts-card ts-stat-card h-100">
                <div class="ts-stat-icon bg-light-blue"><i class="far fa-clock"></i></div>
                <div class="ts-stat-content">
                    <div class="ts-stat-label">Vehicles On Duty</div>
                    <div class="ts-stat-value">{{ $vehiclesOnDuty }}</div>
                </div>
            </div>
        </div>
    </div>

    <!-- Middle Row -->
    <div class="row mb-4">
        <div class="col-md-8">
            <div class="ts-card">
                <div class="ts-section-title">
                    <span>Vehicle Inventory & Status</span>
                    <a href="{{ route('school.transport.vehicles.create') }}" class="btn btn-sm text-warning font-weight-bold"><i class="fas fa-plus mr-1"></i> Add New Vehicle</a>
                </div>
                <div class="table-responsive">
                    <table class="table ts-table">
                        <thead>
                            <tr>
                                <th>Vehicle No</th>
                                <th>Driver Name</th>
                                <th>Route Name</th>
                                <th>Capacity</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($inventoryVehicles as $v)
                            <tr>
                                <td class="font-weight-bold">{{ $v->vehicle_number }}</td>
                                <td>{{ $v->driver_name ?? 'N/A' }}</td>
                                {{-- A vehicle can serve several routes (e.g. AM pickup + PM drop) --}}
                                <td>{{ $v->transportRoutes->pluck('name')->filter()->implode(', ') ?: 'Unassigned' }}</td>
                                <td>{{ $v->capacity }} Seater</td>
                                <td>
                                    <span class="badge-status active">IN SERVICE</span>
                                </td>
                            </tr>
                            @empty
                            <tr>
                                <td colspan="5" class="text-center text-muted py-4">No vehicles found in inventory.</td>
                            </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
        <div class="col-md-4 mb-4">
            <div class="ts-card h-100">
                <div class="ts-section-title">
                    <span>Upcoming Maintenance</span>
                    <i class="far fa-calendar-alt text-muted"></i>
                </div>
                <div class="text-center p-4">
                    <div class="text-muted mb-3"><i class="fas fa-tools fa-3x" style="opacity:0.2;"></i></div>
                    <p class="text-muted text-sm">No upcoming maintenance scheduled for the fleet.</p>
                </div>
            </div>
        </div>
    </div>

    <!-- Bottom Row -->
    <div class="row">
        <div class="col-md-8 mb-4">
            <div class="ts-card h-100 d-flex flex-column mb-0">
                <div class="ts-section-title" style="border-bottom: 1px solid #e2e8f0;">
                    <span>Live Fleet Tracking</span>
                    <span class="badge badge-success px-2 py-1" style="border-radius: 20px;"><i class="fas fa-circle" style="font-size:8px;vertical-align:middle;"></i> <span id="online-count">{{ $vehiclesOnDuty }}</span> Online</span>
                </div>
                <div id="fleet-map" class="flex-grow-1" style="min-height: 400px; border-bottom-left-radius: 12px; border-bottom-right-radius: 12px;"></div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="ts-card mb-4">
                <div class="ts-section-title">
                    <span>Recent Route Alerts</span>
                    <i class="fas fa-exclamation-triangle text-danger" style="opacity: 0.8;"></i>
                </div>
                <div class="p-3">
                    @foreach($recentAlerts as $alert)
                    <div class="ts-alert-item">
                        <div class="ts-alert-icon {{ $alert->type }}">
                            @if($alert->type == 'danger') <i class="far fa-clock"></i>
                            @elseif($alert->type == 'warning') <i class="fas fa-code-branch"></i>
                            @else <i class="fas fa-check"></i> @endif
                        </div>
                        <div class="ts-alert-content">
                            <h4>{{ $alert->title }}</h4>
                            <p>{{ $alert->desc }}</p>
                            <span class="ts-alert-time">{{ $alert->time }}</span>
                        </div>
                    </div>
                    @endforeach
                </div>
            </div>

            <div class="ts-card ts-dark-card mb-4">
                <div class="ts-section-title" style="border-bottom: 1px solid rgba(255,255,255,0.1);">
                    <span>Weekly Efficiency</span>
                    <span class="badge badge-secondary text-xs" style="font-weight: 500; letter-spacing: 0;">PREVIEW / DUMMY DATA</span>
                </div>
                <div class="p-4">
                    <p class="text-xs text-muted mb-4" style="line-height: 1.2;">This widget displays simulated mock data. Future updates will connect this to real fuel and adherence tracking.</p>
                    
                    <div class="ts-progress-label">
                        <span>Fuel Consumption</span>
                        <span class="font-weight-bold text-white">82%</span>
                    </div>
                    <div class="ts-progress">
                        <div class="ts-progress-bar yellow" style="width: 82%"></div>
                    </div>

                    <div class="ts-progress-label">
                        <span>Route Adherence</span>
                        <span class="font-weight-bold text-white">96%</span>
                    </div>
                    <div class="ts-progress">
                        <div class="ts-progress-bar green" style="width: 96%"></div>
                    </div>
                    
                    <div class="mt-4 p-3 rounded text-center" style="background-color: rgba(255,255,255,0.05);">
                        <div class="text-uppercase text-muted text-xs font-weight-bold mb-1">TOTAL SAVINGS</div>
                        <h3 class="mb-0 font-weight-bold">$1,240.00 <span class="text-success text-sm ml-2"><i class="fas fa-arrow-up"></i> 12%</span></h3>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@stop

@push('js')
<script src="{{ asset('local-cdn-cache/unpkg-com-leaflet.js') }}" integrity="sha256-20nQCchB9co0qIjJZRGuk2/Z9VM+kNiyxNV1lvTlZBo=" crossorigin=""></script>
<script>
    document.addEventListener('DOMContentLoaded', function() {
        // Initialize the map, initially centered somewhere generic (will pan to bounds of markers)
        const map = L.map('fleet-map').setView([0, 0], 2);

        // Standard OSM tile layer
        L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
            attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a> contributors'
        }).addTo(map);

        // Store markers by vehicle ID so we can update them
        const fleetMarkers = {};
        
        // Custom bus icon
        const busIcon = L.icon({
            iconUrl: 'https://img.icons8.com/plasticine/100/bus.png',
            iconSize: [40, 40],
            iconAnchor: [20, 40],
            popupAnchor: [0, -35]
        });

        function fetchFleetLocations() {
            fetch('{{ route("school.transport.fleet-locations") }}')
                .then(res => res.json())
                .then(data => {
                    if(!Array.isArray(data)) return;
                    
                    document.getElementById('online-count').innerText = data.length;
                    
                    let bounds = L.latLngBounds();
                    let hasValidLocation = false;

                    data.forEach(vehicle => {
                        const latLng = new L.LatLng(vehicle.latitude, vehicle.longitude);
                        const popupHtml = `
                            <div style="min-width:150px;">
                                <h6 class="mb-1 font-weight-bold text-primary">${vehicle.vehicle_number}</h6>
                                <div class="text-sm text-muted mb-2">Driver: ${vehicle.driver_name || 'N/A'}</div>
                                <div class="d-flex justify-content-between align-items-center">
                                    <span class="badge badge-success">Online</span>
                                    <span class="font-weight-bold">${vehicle.speed || 0} km/h</span>
                                </div>
                            </div>
                        `;

                        if (fleetMarkers[vehicle.id]) {
                            // Update existing marker
                            fleetMarkers[vehicle.id].setLatLng(latLng);
                            fleetMarkers[vehicle.id].setPopupContent(popupHtml);
                        } else {
                            // Create new marker
                            const marker = L.marker(latLng, {icon: busIcon}).addTo(map);
                            marker.bindPopup(popupHtml);
                            fleetMarkers[vehicle.id] = marker;
                        }

                        bounds.extend(latLng);
                        hasValidLocation = true;
                    });

                    // Remove markers for vehicles that are no longer active/returned in the payload
                    const currentIds = data.map(v => v.id.toString());
                    Object.keys(fleetMarkers).forEach(id => {
                        if (!currentIds.includes(id)) {
                            map.removeLayer(fleetMarkers[id]);
                            delete fleetMarkers[id];
                        }
                    });

                    // Fit map bounds to show all markers on the first load if we have valid locations
                    if (hasValidLocation && !window.mapInitialized) {
                        map.fitBounds(bounds, { padding: [50, 50] });
                        window.mapInitialized = true;
                    }
                })
                .catch(err => console.error("Error fetching fleet locations:", err));
        }

        // Initial fetch
        fetchFleetLocations();

        // Poll every 10 seconds
        setInterval(fetchFleetLocations, 10000);
    });
</script>
@endpush
