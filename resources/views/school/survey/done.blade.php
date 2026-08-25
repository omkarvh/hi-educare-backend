@extends('adminlte::page')

@section('title', 'Thank you')

@section('content_header')@stop

@section('content')
    <div class="row justify-content-center">
        <div class="col-lg-6">
            <div class="tpl-card no-hover">
                <div class="tpl-card-body text-center py-5">
                    <div class="sv-done-ico"><i class="fas fa-check"></i></div>
                    <h4 class="mt-3">{{ ($alreadyDone ?? false) ? 'You have already responded' : 'Thank you!' }}</h4>
                    <p class="text-muted">Your response to “{{ $survey->title }}” has been recorded.</p>
                    <a href="{{ route('school.survey.mine') }}" class="btn tpl-btn-ghost"><i class="fas fa-inbox mr-1"></i> Back to my surveys</a>
                </div>
            </div>
        </div>
    </div>
@stop

@section('css')
<style>
    /* Layout only — colors from the global tpl theme. */
    .sv-done-ico { width: 64px; height: 64px; border-radius: 50%; background: var(--tpl-green-soft); color: var(--tpl-green); font-size: 30px; line-height: 64px; margin: 0 auto; }
</style>
@stop
