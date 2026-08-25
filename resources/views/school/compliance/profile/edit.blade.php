@extends('adminlte::page')

@section('title', 'School Compliance Profile')

@section('content_header')
@stop

@section('content')
    @include('school.compliance._styles')
    @include('school.partials._alerts')

    <div class="d-flex flex-wrap align-items-center justify-content-between tpl-page-head">
        <div>
            <h3 class="mb-0"><i class="fas fa-school mr-2"></i>School Compliance Profile</h3>
            <small class="text-muted">Institutional data for UDISE+, SARAS/OASIS and SQAAF. Sections shown depend on your installed pack.</small>
        </div>
        <div class="tpl-head-actions">
            <a href="{{ route('school.compliance.dashboard') }}" class="btn tpl-btn-ghost"><i class="fas fa-arrow-left mr-1"></i> Back</a>
        </div>
    </div>

    @unless($hasPacks)
        <div class="tpl-banner is-warning mb-3">
            <i class="fas fa-exclamation-triangle mr-1"></i>
            No Compliance Pack installed — only basic identity fields are shown.
            <a href="{{ route('school.compliance.packs.index') }}">Install a pack</a> to unlock affiliation, infrastructure and SQAAF.
        </div>
    @endunless

    <form method="POST" action="{{ route('school.compliance.profile.update') }}" class="tpl-form">
        @csrf
        @method('PUT')

        {{-- IDENTITY --}}
        @if(in_array('identity', $sections))
            <div class="tpl-card no-hover mb-3">
                <div class="tpl-card-head"><h5 class="tpl-card-title"><i class="fas fa-id-card"></i> Identity &amp; Recognition</h5></div>
                <div class="tpl-card-body">
                    <div class="row">
                        <div class="col-md-4 form-group">
                            <label>UDISE+ Code</label>
                            <input type="text" name="udise_code" class="form-control" value="{{ old('udise_code', $profile->udise_code) }}">
                        </div>
                        <div class="col-md-4 form-group">
                            <label>Recognition No.</label>
                            <input type="text" name="recognition_no" class="form-control" value="{{ old('recognition_no', $profile->recognition_no) }}">
                        </div>
                        <div class="col-md-4 form-group">
                            <label>Recognition Date</label>
                            <input type="date" name="recognition_date" class="form-control" value="{{ old('recognition_date', optional($profile->recognition_date)->format('Y-m-d')) }}">
                        </div>
                        <div class="col-md-4 form-group">
                            <label>Management Type</label>
                            <select name="management_type" class="form-control">
                                <option value="">—</option>
                                @foreach($ref['management_types'] as $k => $label)
                                    <option value="{{ $k }}" @selected(old('management_type', $profile->management_type) === $k)>{{ $label }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-4 form-group">
                            <label>School Category</label>
                            <select name="school_category" class="form-control">
                                <option value="">—</option>
                                @foreach($ref['school_categories'] as $k => $label)
                                    <option value="{{ $k }}" @selected(old('school_category', $profile->school_category) === $k)>{{ $label }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-4 form-group">
                            <label>Board</label>
                            <select name="board" class="form-control">
                                <option value="">—</option>
                                @foreach($ref['boards'] as $k => $label)
                                    <option value="{{ $k }}" @selected(old('board', $profile->board) === $k)>{{ $label }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-4 form-group">
                            <label>Minority Group</label>
                            <input type="text" name="minority_group" class="form-control" value="{{ old('minority_group', $profile->minority_group) }}">
                        </div>
                        <div class="col-md-4 form-group">
                            <label>Year Established</label>
                            <input type="number" name="established_year" class="form-control" min="1800" max="{{ date('Y') }}" value="{{ old('established_year', $profile->established_year) }}">
                        </div>
                        <div class="col-md-4 form-group">
                            <label>Medium(s) of Instruction</label>
                            @php($selMediums = old('mediums', $profile->mediums ?? []))
                            <div class="d-flex flex-wrap align-items-center" style="gap:1rem;padding-top:.3rem;">
                                @foreach($ref['mediums'] as $k => $label)
                                    <label class="d-flex align-items-center mb-0" style="gap:.35rem;">
                                        <label class="tpl-switch mb-0">
                                            <input type="checkbox" name="mediums[]" value="{{ $k }}" @checked(in_array($k, (array) $selMediums))>
                                            <span class="slider"></span>
                                        </label>
                                        <span>{{ $label }}</span>
                                    </label>
                                @endforeach
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        @endif

        {{-- SOCIETY / TRUST --}}
        @if(in_array('society', $sections))
            <div class="tpl-card no-hover mb-3">
                <div class="tpl-card-head"><h5 class="tpl-card-title"><i class="fas fa-landmark"></i> Society / Trust</h5></div>
                <div class="tpl-card-body">
                    <div class="row">
                        <div class="col-md-4 form-group">
                            <label>Society Name</label>
                            <input type="text" name="society_name" class="form-control" value="{{ old('society_name', $profile->society_name) }}">
                        </div>
                        <div class="col-md-4 form-group">
                            <label>Society Registration No.</label>
                            <input type="text" name="society_reg_no" class="form-control" value="{{ old('society_reg_no', $profile->society_reg_no) }}">
                        </div>
                        <div class="col-md-4 form-group">
                            <label>Trust Name</label>
                            <input type="text" name="trust_name" class="form-control" value="{{ old('trust_name', $profile->trust_name) }}">
                        </div>
                    </div>
                </div>
            </div>
        @endif

        {{-- AFFILIATION --}}
        @if(in_array('affiliation', $sections))
            <div class="tpl-card no-hover mb-3">
                <div class="tpl-card-head"><h5 class="tpl-card-title"><i class="fas fa-certificate"></i> CBSE Affiliation</h5></div>
                <div class="tpl-card-body">
                    <div class="row">
                        <div class="col-md-3 form-group">
                            <label>Affiliation No.</label>
                            <input type="text" name="affiliation_no" class="form-control" value="{{ old('affiliation_no', $profile->affiliation_no) }}">
                        </div>
                        <div class="col-md-3 form-group">
                            <label>Valid From</label>
                            <input type="date" name="affiliation_valid_from" class="form-control" value="{{ old('affiliation_valid_from', optional($profile->affiliation_valid_from)->format('Y-m-d')) }}">
                        </div>
                        <div class="col-md-3 form-group">
                            <label>Valid To</label>
                            <input type="date" name="affiliation_valid_to" class="form-control" value="{{ old('affiliation_valid_to', optional($profile->affiliation_valid_to)->format('Y-m-d')) }}">
                        </div>
                        <div class="col-md-3 form-group">
                            <label>Category</label>
                            <select name="affiliation_category" class="form-control">
                                <option value="">—</option>
                                @foreach($ref['affiliation_categories'] as $k => $label)
                                    <option value="{{ $k }}" @selected(old('affiliation_category', $profile->affiliation_category) === $k)>{{ $label }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                </div>
            </div>
        @endif

        {{-- INFRASTRUCTURE --}}
        @if(in_array('infrastructure', $sections))
            @php($infra = old('infra', $profile->infra ?? []))
            <div class="tpl-card no-hover mb-3">
                <div class="tpl-card-head"><h5 class="tpl-card-title"><i class="fas fa-building"></i> Infrastructure</h5></div>
                <div class="tpl-card-body">
                    @foreach($ref['infrastructure'] as $group => $items)
                        <div class="mb-2 tpl-card-meta text-uppercase" style="font-weight:600;">{{ $group }}</div>
                        <div class="row mb-2">
                            @foreach($items as $key => $meta)
                                <div class="col-md-3 form-group">
                                    @if($meta['type'] === 'bool')
                                        <div class="d-flex align-items-center" style="gap:.5rem;padding-top:.4rem;">
                                            <label class="tpl-switch mb-0">
                                                <input type="hidden" name="infra[{{ $key }}]" value="0">
                                                <input type="checkbox" name="infra[{{ $key }}]" value="1" @checked(!empty($infra[$key]))>
                                                <span class="slider"></span>
                                            </label>
                                            <span>{{ $meta['label'] }}</span>
                                        </div>
                                    @elseif($meta['type'] === 'select')
                                        <label>{{ $meta['label'] }}</label>
                                        <select name="infra[{{ $key }}]" class="form-control">
                                            <option value="">—</option>
                                            @foreach($meta['options'] as $ok => $ol)
                                                <option value="{{ $ok }}" @selected(($infra[$key] ?? null) === $ok)>{{ $ol }}</option>
                                            @endforeach
                                        </select>
                                    @elseif($meta['type'] === 'int')
                                        <label>{{ $meta['label'] }}</label>
                                        <input type="number" min="0" name="infra[{{ $key }}]" class="form-control" value="{{ $infra[$key] ?? '' }}">
                                    @else
                                        <label>{{ $meta['label'] }}</label>
                                        <input type="text" name="infra[{{ $key }}]" class="form-control" value="{{ $infra[$key] ?? '' }}">
                                    @endif
                                </div>
                            @endforeach
                        </div>
                    @endforeach
                </div>
            </div>
        @endif

        {{-- SQAAF --}}
        @if(in_array('sqaaf', $sections))
            @php($sqaaf = old('sqaaf', $profile->sqaaf ?? []))
            <div class="tpl-card no-hover mb-3">
                <div class="tpl-card-head"><h5 class="tpl-card-title"><i class="fas fa-star-half-alt"></i> SQAAF Self-Assessment</h5></div>
                <div class="tpl-card-body">
                    <p class="tpl-card-meta mb-3">Rate each domain 1–4. Drives your CBSE readiness score.</p>
                    <div class="row">
                        @foreach($ref['sqaaf_domains'] as $key => $label)
                            <div class="col-md-6 form-group d-flex align-items-center">
                                <label class="mb-0 mr-2 flex-grow-1">{{ $label }}</label>
                                <select name="sqaaf[{{ $key }}]" class="form-control" style="max-width:180px;">
                                    <option value="">—</option>
                                    @foreach($ref['sqaaf_scale'] as $score => $scoreLabel)
                                        <option value="{{ $score }}" @selected((string)($sqaaf[$key] ?? '') === (string)$score)>{{ $scoreLabel }}</option>
                                    @endforeach
                                </select>
                            </div>
                        @endforeach
                    </div>
                </div>
            </div>
        @endif

        <button class="btn tpl-btn-primary"><i class="fas fa-save mr-1"></i> Save Profile</button>
    </form>
@stop
