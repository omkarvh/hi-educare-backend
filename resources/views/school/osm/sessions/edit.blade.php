@extends('adminlte::page')

@section('title', 'OSM — Edit Session')

@section('content_header')@stop

@section('content')
@include('school.osm.partials.header', ['activeTab' => 'sessions'])

<div class="card shadow-sm">
    <div class="card-header bg-white"><h3 class="card-title font-weight-bold">Edit Session</h3></div>
    <form action="{{ route('school.osm.sessions.update', $session) }}" method="POST">
        @csrf @method('PUT')
        <div class="card-body">
            @include('school.osm.sessions._form')
        </div>
        <div class="card-footer text-right bg-white">
            <a href="{{ route('school.osm.sessions.show', $session) }}" class="btn btn-default">Cancel</a>
            <button type="submit" class="btn btn-osm-primary"><i class="fas fa-save mr-1"></i> Save Changes</button>
        </div>
    </form>
</div>
@stop
