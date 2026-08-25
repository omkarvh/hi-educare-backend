@extends('adminlte::page')

@section('title', 'Field Settings')

@section('content_header')
@stop

@section('content')
    @include('school.compliance._styles')
    @include('school.partials._alerts')

    <div class="d-flex flex-wrap align-items-center justify-content-between tpl-page-head">
        <div>
            <h3 class="mb-0"><i class="fas fa-sliders-h mr-2"></i>Field Settings</h3>
            <small class="text-muted">Show, hide, require or rename compliance and core fields for your school.</small>
        </div>
        <div class="tpl-head-actions">
            <a href="{{ route('school.compliance.dashboard') }}" class="btn tpl-btn-ghost"><i class="fas fa-arrow-left mr-1"></i> Back</a>
        </div>
    </div>

    {{-- Owner tabs --}}
    <div class="tpl-toolbar mb-3">
        @foreach($ownerTabs as $key => $label)
            <a class="tpl-pill {{ $appliesTo === $key ? 'active' : '' }}"
               href="{{ route('school.compliance.fields.index', ['applies_to' => $key]) }}">{{ $label }}</a>
        @endforeach
    </div>

    @if(!$hasPacks && $packFields->isEmpty())
        <div class="tpl-card no-hover"><div class="tpl-empty">
            <div class="tpl-empty-ico"><i class="fas fa-box-open"></i></div>
            <div class="tpl-empty-title">No pack fields yet</div>
            <div class="tpl-empty-sub">Install a Compliance Pack to manage its fields here. You can still toggle core columns below.</div>
            <a href="{{ route('school.compliance.packs.index') }}" class="btn tpl-btn-primary mt-3">Choose a Pack</a>
        </div></div>
    @endif

    <form method="POST" action="{{ route('school.compliance.fields.update') }}" class="tpl-form">
        @csrf
        @method('PUT')
        <input type="hidden" name="applies_to" value="{{ $appliesTo }}">

        {{-- Pack fields, grouped --}}
        @foreach($packFields as $group => $rows)
            <div class="tpl-card no-hover mb-3">
                <div class="tpl-card-head"><h5 class="tpl-card-title"><i class="fas fa-layer-group"></i> {{ $group }}</h5></div>
                <div class="table-responsive">
                    <table class="table tpl-table mb-0">
                        <thead>
                            <tr>
                                <th style="width:38%">Field</th>
                                <th>Custom label</th>
                                <th class="text-center" style="width:12%">Visible</th>
                                <th class="text-center" style="width:12%">Required</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($rows as $f)
                                <tr>
                                    <td>
                                        <strong>{{ $f['label'] }}</strong>
                                        @if($f['sensitive'])<span class="tpl-chip is-amber ml-1">PII</span>@endif
                                        <div class="tpl-card-meta">
                                            {{ $f['key'] }} · {{ ucfirst($f['type']) }} ·
                                            {{ $f['storage'] === 'column' ? 'Column' : 'Custom field' }}
                                        </div>
                                    </td>
                                    <td>
                                        <input type="text" class="form-control form-control-sm"
                                               name="fields[{{ $f['key'] }}][label]"
                                               placeholder="{{ $f['default_label'] }}"
                                               value="{{ old('fields.'.$f['key'].'.label', $f['label_override']) }}">
                                    </td>
                                    <td class="text-center">
                                        <input type="hidden" name="fields[{{ $f['key'] }}][visible]" value="0">
                                        <label class="tpl-switch mb-0">
                                            <input type="checkbox" name="fields[{{ $f['key'] }}][visible]" value="1" {{ $f['visible'] ? 'checked' : '' }}>
                                            <span class="slider"></span>
                                        </label>
                                    </td>
                                    <td class="text-center">
                                        <input type="hidden" name="fields[{{ $f['key'] }}][required]" value="0">
                                        <label class="tpl-switch mb-0">
                                            <input type="checkbox" name="fields[{{ $f['key'] }}][required]" value="1" {{ $f['required'] ? 'checked' : '' }}>
                                            <span class="slider"></span>
                                        </label>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        @endforeach

        {{-- Core columns --}}
        @if(!empty($coreColumns))
            <div class="tpl-card no-hover mb-3">
                <div class="tpl-card-head"><h5 class="tpl-card-title"><i class="fas fa-columns"></i> Core Columns</h5></div>
                <div class="tpl-card-body">
                    <p class="tpl-card-meta mb-3">Existing built-in fields. Hide the ones your school does not use.</p>
                    <div class="row">
                        @foreach($coreColumns as $col => $meta)
                            <div class="col-md-4 mb-2 d-flex align-items-center">
                                <label class="tpl-switch mb-0 mr-2">
                                    <input type="hidden" name="core[{{ $col }}][visible]" value="0">
                                    <input type="checkbox" name="core[{{ $col }}][visible]" value="1" {{ $meta['visible'] ? 'checked' : '' }}>
                                    <span class="slider"></span>
                                </label>
                                <span>{{ $meta['label'] }}</span>
                            </div>
                        @endforeach
                    </div>
                </div>
            </div>
        @endif

        <button class="btn tpl-btn-primary"><i class="fas fa-save mr-1"></i> Save Field Settings</button>
    </form>
@stop
