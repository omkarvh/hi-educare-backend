@extends('adminlte::page')

@section('title', 'Manage Cocurricular Areas')

@section('content_header')
<h3>Manage Cocurricular Areas</h3>
@stop

@section('content')
@if(session('success'))
<div class="alert alert-success alert-dismissible fade show" role="alert">
    {{ session('success') }}
    <button type="button" class="close" data-dismiss="alert"><span>&times;</span></button>
</div>
@endif
@if(session('error'))
<div class="alert alert-danger alert-dismissible fade show" role="alert">
    {{ session('error') }}
    <button type="button" class="close" data-dismiss="alert"><span>&times;</span></button>
</div>
@endif

<div class="card">
    <div class="card-header">
        <h3 class="card-title">Activity & Skill Areas</h3>
        <a href="{{ route('school.cocurricular-areas.create') }}" class="btn btn-primary float-right">Add New Area</a>
    </div>
    <div class="card-body table-responsive">
        <table class="table table-bordered table-striped">
            <thead class="bg-info">
                <tr>
                    <th>#</th>
                    <th>Area Name</th>
                    <th>Assigned @terms('class')</th>
                    <th>Action</th>
                </tr>
            </thead>
            <tbody>
                @forelse($cocurricularAreas as $area)
                <tr>
                    <td>{{ $loop->iteration }}</td>
                    <td>{{ $area->name }}</td>
                    <td>
                        @if($area->schoolClasses->isEmpty())
                        <span class="badge badge-secondary">All @terms('class')</span>
                        @else
                        @foreach($area->schoolClasses as $class)
                        <span class="badge badge-primary">{{ $class->name }}</span>
                        @endforeach
                        @endif
                    </td>
                    <td>
                        <a href="{{ route('school.cocurricular-areas.edit', $area) }}" class="btn btn-sm btn-info">Edit</a>
                        <form action="{{ route('school.cocurricular-areas.destroy', $area) }}" method="POST" style="display:inline-block;">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="btn btn-sm btn-danger" onclick="return confirm('Are you sure?')">Delete</button>
                        </form>
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="4" class="text-center">No cocurricular areas defined. Please add one.</td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@stop