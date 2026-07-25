@extends('adminlte::page')

@section('title', 'OSM — New Session')

@section('content_header')@stop

@section('content')
@include('school.osm.partials.header', ['activeTab' => 'sessions'])

<div class="card shadow-sm">
    <div class="card-header bg-white"><h3 class="card-title font-weight-bold">New Evaluation Session</h3></div>
    <form action="{{ route('school.osm.sessions.store') }}" method="POST">
        @csrf
        <div class="card-body">
            @include('school.osm.sessions._form')
        </div>
        <div class="card-footer text-right bg-white">
            <a href="{{ route('school.osm.sessions.index') }}" class="btn btn-default">Cancel</a>
            <button type="submit" class="btn btn-osm-primary"><i class="fas fa-save mr-1"></i> Create Session</button>
        </div>
    </form>
</div>
@stop
