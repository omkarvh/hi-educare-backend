@extends('adminlte::auth.login')

@section('auth_header')
    <div class="text-center">
        @if(isset($school) && $school->logo)
            <img src="{{ \App\Support\Media::url($school->logo) }}" alt="{{ $school->name }} Logo" style="width: 100px; height: 100px; border-radius: 50%; margin-bottom: 1rem;">
        @endif
        <h2 class="mt-3">{{ isset($school) ? $school->name : config('app.name') }}</h2>
        <p>Admin Portal</p>
    </div>
@endsection