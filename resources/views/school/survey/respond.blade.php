@extends('adminlte::page')

@section('title', $survey->title)

@section('content_header')
<div class="tpl-page-head">
    <a href="{{ route('school.survey.mine') }}" class="text-muted" style="font-size:12px;"><i class="fas fa-arrow-left"></i> My surveys</a>
    <h3 class="mb-0">{{ $survey->title }}</h3>
</div>
@stop

@section('content')
    @include('school.survey.partials.flash')

    <div class="row justify-content-center">
        <div class="col-lg-8">
            <div class="tpl-card no-hover">
                <div class="tpl-card-body tpl-form">
                    @if($survey->description)<p class="text-muted">{{ $survey->description }}</p>@endif
                    @if($survey->is_anonymous)<div class="tpl-banner mb-3"><i class="fas fa-user-secret"></i> This survey is anonymous — your answers are not linked to your name.</div>@endif

                    <form method="POST" action="{{ route('school.survey.respond.submit', $invitation->token) }}">
                        @csrf
                        @foreach($survey->questions as $q)
                            @php $type = $q->type->value; @endphp
                            @if($type === 'section_break')
                                <h5 class="sv-section">{{ $q->prompt }}</h5>
                                @continue
                            @endif

                            <div class="form-group mb-4">
                                <label class="sv-qlabel">{{ $q->prompt }}@if($q->is_required)<span class="text-danger"> *</span>@endif</label>
                                @if($q->help_text)<small class="text-muted d-block mb-2">{{ $q->help_text }}</small>@endif

                                @switch($type)
                                    @case('rating')
                                        <div class="sv-scale">
                                            @for($i = $q->scaleMin(); $i <= $q->scaleMax(); $i++)
                                                <label class="sv-scale-opt"><input type="radio" name="answers[{{ $q->id }}]" value="{{ $i }}" @required($q->is_required)><span>{{ $i }}</span></label>
                                            @endfor
                                        </div>
                                        @break
                                    @case('yes_no')
                                        <label class="sv-opt"><input type="radio" name="answers[{{ $q->id }}]" value="yes" @required($q->is_required)> Yes</label>
                                        <label class="sv-opt"><input type="radio" name="answers[{{ $q->id }}]" value="no"> No</label>
                                        @break
                                    @case('single_choice')
                                        @foreach($q->choices() as $choice)
                                            <label class="sv-opt"><input type="radio" name="answers[{{ $q->id }}]" value="{{ $choice['id'] }}" @required($q->is_required)> {{ $choice['label'] }}</label>
                                        @endforeach
                                        @break
                                    @case('multi_choice')
                                        @foreach($q->choices() as $choice)
                                            <label class="sv-opt"><input type="checkbox" name="answers[{{ $q->id }}][]" value="{{ $choice['id'] }}"> {{ $choice['label'] }}</label>
                                        @endforeach
                                        @break
                                    @case('dropdown')
                                        <select name="answers[{{ $q->id }}]" class="form-control" @required($q->is_required)>
                                            <option value="">— Select —</option>
                                            @foreach($q->choices() as $choice)<option value="{{ $choice['id'] }}">{{ $choice['label'] }}</option>@endforeach
                                        </select>
                                        @break
                                    @case('long_text')
                                        <textarea name="answers[{{ $q->id }}]" class="form-control" rows="3" @required($q->is_required)></textarea>
                                        @break
                                    @case('date')
                                        <input type="date" name="answers[{{ $q->id }}]" class="form-control" @required($q->is_required)>
                                        @break
                                    @default
                                        <input type="text" name="answers[{{ $q->id }}]" class="form-control" maxlength="1000" @required($q->is_required)>
                                @endswitch

                                @error('answers.' . $q->id)<small class="text-danger">{{ $message }}</small>@enderror
                            </div>
                        @endforeach

                        <button type="submit" class="btn tpl-btn-primary btn-block"><i class="fas fa-paper-plane mr-1"></i> Submit</button>
                    </form>
                </div>
            </div>
        </div>
    </div>
@stop

@section('css')
<style>
    /* Layout only — colors from the global tpl theme. */
    .sv-qlabel { font-weight: 600; color: var(--tpl-text); display: block; margin-bottom: 4px; }
    .sv-section { color: var(--tpl-primary); border-bottom: 1px solid var(--tpl-border); padding-bottom: 6px; margin: 24px 0 12px; }
    .sv-opt { display: block; padding: 8px 12px; border: 1px solid var(--tpl-border); border-radius: 8px; margin-bottom: 6px; cursor: pointer; }
    .sv-opt:hover { border-color: var(--tpl-primary-border); background: var(--tpl-primary-soft); }
    .sv-scale { display: flex; flex-wrap: wrap; gap: 8px; }
    .sv-scale-opt { border: 1px solid var(--tpl-border); border-radius: 8px; min-width: 46px; text-align: center; padding: 10px 0; cursor: pointer; margin: 0; }
    .sv-scale-opt input { display: none; }
    .sv-scale-opt:has(input:checked) { border-color: var(--tpl-primary); background: var(--tpl-primary-soft); font-weight: 700; }
</style>
@stop
