@extends('adminlte::page')
@section('title', 'New Page')

@section('content_header')
    <div class="swb-page-head"><h1><i class="fas fa-file-medical mr-2" style="color:var(--tpl-primary)"></i> New Page</h1></div>
@stop

@section('content')
    @include('school.website._flash')

    <div class="row">
        <div class="col-md-8 col-lg-6">
            <div class="swb-card">
                <form action="{{ route('school.website.pages.store') }}" method="POST">
                    @csrf
                    <div class="swb-card-pad">
                        <div class="form-group">
                            <label>Page Title <span class="text-danger">*</span></label>
                            <input type="text" name="title" class="form-control" value="{{ old('title') }}" required placeholder="e.g. About Us">
                        </div>
                        <div class="form-group">
                            <label>Page Type</label>
                            <select name="type" class="form-control">
                                @foreach(['custom' => 'Custom', 'about' => 'About', 'academics' => 'Academics', 'facilities' => 'Facilities', 'gallery' => 'Gallery', 'contact' => 'Contact', 'admission' => 'Admission', 'disclosure' => 'Mandatory Disclosure'] as $val => $label)
                                    <option value="{{ $val }}" @selected(old('type') === $val)>{{ $label }}</option>
                                @endforeach
                            </select>
                            <small class="text-muted">Type helps pull the right data. Use "Custom" for a freeform page.</small>
                        </div>
                        <div class="form-group">
                            <label>Navigation Label</label>
                            <input type="text" name="nav_label" class="form-control" value="{{ old('nav_label') }}" placeholder="Shown in the menu (defaults to title)">
                        </div>
                        <div class="custom-control custom-switch">
                            <input type="checkbox" class="custom-control-input" id="show_in_nav" name="show_in_nav" value="1" checked>
                            <label class="custom-control-label" for="show_in_nav">Show in navigation menu</label>
                        </div>
                    </div>
                    <div class="swb-card-foot">
                        <a href="{{ route('school.website.pages.index') }}" class="btn swb-btn-ghost">Cancel</a>
                        <button class="btn swb-btn"><i class="fas fa-check"></i> Create &amp; Add Sections</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
@stop

@section('css')
    @include('school.website._styles')
@stop
