@extends('adminlte::page')

@section('title', 'Live Tracking: ' . $vehicle->vehicle_number)

@section('content_header')
    <div class="d-flex justify-content-between align-items-center">
        <h3 class="font-weight-bold">Live Tracking: <span class="text-primary">{{ $vehicle->vehicle_number }}</span></h3>
        <div>
            <a href="{{ route('school.transport.tracking.timeline', ['vehicle_id' => $vehicle->id, 'date' => now()->toDateString()]) }}" class="btn btn-sm btn-primary">
                <i class="fas fa-route mr-1"></i> Trip Timeline
            </a>
            <a href="{{ route('school.transport.tracking.index') }}" class="btn btn-sm btn-secondary">
                <i class="fas fa-arrow-left mr-1"></i> Back
            </a>
        </div>
    </div>
@stop

@section('css')
    <link rel="stylesheet" href="{{ asset('local-cdn-cache/unpkg-com-leaflet.css') }}" integrity="sha256-p4NxAoJBhIIN+hmNHrzRCf9tD/miZyoHS5obTRR9BMY=" crossorigin=""/>
    <style>
        #map { height: 65vh; border-radius: .25rem; }
    </style>
@stop

@section('content')
<div class="card card-primary card-outline shadow">
    <div class="card-body p-2">
        @if($latestLocation)
            <div id="map"></div>
        @else
            <div class="alert alert-warning m-3">
                This vehicle's location is not available at the moment. Please check back later or ensure the GPS device is active.
            </div>
        @endif
    </div>
     <div class="card-footer text-muted">
        <i class="fas fa-user-circle mr-1"></i> Driver: <strong>{{ $vehicle->driver_name ?? 'N/A' }}</strong> 
        <span class="mx-3">|</span> 
        <i class="fas fa-phone mr-1"></i> Phone: <strong>{{ $vehicle->driver_phone ?? 'N/A' }}</strong>
    </div>
</div>
@stop

@push('js')
<script src="{{ asset('local-cdn-cache/unpkg-com-leaflet.js') }}" integrity="sha256-20nQCchB9co0qIjJZRGuk2/Z9VM+kNiyxNV1lvTlZBo=" crossorigin=""></script>
<script>
    @if($latestLocation)
        const map = L.map('map').setView([{{ $latestLocation->latitude }}, {{ $latestLocation->longitude }}], 16);

        L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
            attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a> contributors'
        }).addTo(map);

        const busIcon = L.icon({
            iconUrl: 'https://img.icons8.com/plasticine/100/bus.png',
            iconSize: [50, 50],
            iconAnchor: [25, 50],
            popupAnchor: [0, -40]
        });

        const busMarker = L.marker([{{ $latestLocation->latitude }}, {{ $latestLocation->longitude }}], {icon: busIcon}).addTo(map)
            .bindPopup('<b>Vehicle:</b> {{ $vehicle->vehicle_number }}')
            .openPopup();

        function updateBusLocation() {
            fetch('{{ route("school.transport.tracking.location", $vehicle->id) }}')
                .then(response => {
                    if (!response.ok) throw new Error('Location not found');
                    return response.json();
                })
                .then(data => {
                    const newLatLng = new L.LatLng(data.latitude, data.longitude);
                    const popupContent = `<b>Vehicle:</b> {{ $vehicle->vehicle_number }}<br><b>Speed:</b> ${data.speed || 0} km/h`;
                    busMarker.setLatLng(newLatLng).setPopupContent(popupContent);
                    map.panTo(newLatLng); // Smoothly pan the map to the new location
                })
                .catch(error => console.error('Error fetching location:', error.message));
        }

        setInterval(updateBusLocation, 10000); // Update every 10 seconds
    @endif
</script>
@endpush
