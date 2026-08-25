@extends('adminlte::page')

@section('title', 'Survey Templates')

@section('content_header')
<div class="d-flex flex-wrap align-items-center justify-content-between tpl-page-head">
    <div>
        <a href="{{ route('school.survey.index') }}" class="text-muted" style="font-size:12px;"><i class="fas fa-arrow-left"></i> All surveys</a>
        <h3 class="mb-0">Start from a template</h3>
        <small class="text-muted">Professionally-worded starting points. Pick one, then tweak and publish.</small>
    </div>
    <a href="{{ route('school.survey.create') }}" class="btn tpl-btn-ghost"><i class="fas fa-file mr-1"></i> Start blank</a>
</div>
@stop

@section('content')
    @include('school.survey.partials.flash')

    <div class="tpl-grid-cards">
        @foreach($templates as $template)
            <div class="tpl-card no-hover sv-tpl">
                <div class="tpl-card-body d-flex flex-column">
                    <div class="d-flex align-items-center mb-2">
                        <div class="tpl-ico mr-3"><i class="{{ $template['icon'] }}"></i></div>
                        <div>
                            <h5 class="mb-0 sv-tpl-name">{{ $template['name'] }}</h5>
                            <small class="text-muted">{{ ucfirst(str_replace('_', ' ', $template['kind'])) }}@if($template['is_anonymous']) · Anonymous @endif</small>
                        </div>
                    </div>
                    <p class="text-muted flex-grow-1" style="font-size:13px;">{{ $template['description'] }}</p>
                    <div class="d-flex justify-content-between align-items-center">
                        <span class="tpl-chip is-muted">{{ count($template['questions']) }} questions</span>
                        <form action="{{ route('school.survey.templates.use', $template['key']) }}" method="POST">
                            @csrf
                            <button class="btn tpl-btn-primary btn-sm"><i class="fas fa-magic mr-1"></i> Use template</button>
                        </form>
                    </div>
                </div>
            </div>
        @endforeach
    </div>
@stop

@section('css')
<style>
    /* Layout only — colors from the global tpl theme. */
    .sv-tpl { height: 100%; }
    .sv-tpl-name { font-weight: 600; color: var(--tpl-text); }
</style>
@stop
