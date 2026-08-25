@extends('adminlte::page')

@section('title', 'Government Reports')

@section('content_header')
@stop

@section('content')
    @include('school.compliance._styles')
    @include('school.partials._alerts')

    <div class="tpl-page-head">
        <h3 class="mb-0"><i class="fas fa-file-export mr-2"></i>Government Reports</h3>
        <small class="text-muted">One-click UDISE+ exports. Data is validated first — errors are flagged before you download.</small>
    </div>

    <div class="tpl-banner mb-3">
        <i class="fas fa-info-circle mr-1"></i>
        These are UDISE-<strong>format</strong> exports for you to verify against the current official template.
        Official layouts change each year; this is not a live government submission.
    </div>

    @if(empty($reports))
        <div class="tpl-card no-hover"><div class="tpl-empty">
            <div class="tpl-empty-ico"><i class="fas fa-file-export"></i></div>
            <div class="tpl-empty-title">No government reports enabled</div>
            <div class="tpl-empty-sub"><a href="{{ route('school.compliance.packs.index') }}">Install a pack</a> (e.g. India — CBSE) to enable UDISE+ exports.</div>
        </div></div>
    @else
        <div class="tpl-grid-cards">
            @foreach($reports as $report)
                @php($owner = $report->appliesTo())
                @php($v = $validation[$owner] ?? ['errors' => 0, 'warnings' => 0])
                <div class="tpl-card no-hover">
                    <div class="tpl-card-body d-flex flex-column h-100">
                        <div class="d-flex align-items-center mb-2">
                            <span class="tpl-ico is-blue mr-2"><i class="fas fa-file-csv"></i></span>
                            <strong>{{ $report->label() }}</strong>
                        </div>
                        <div class="tpl-card-meta flex-grow-1">{{ $report->description() }}</div>

                        @if(in_array($owner, ['student','staff']))
                            <div class="my-2">
                                @if($v['errors'] > 0)<span class="tpl-chip is-red">{{ $v['errors'] }} error(s)</span>@endif
                                @if($v['warnings'] > 0)<span class="tpl-chip is-amber">{{ $v['warnings'] }} warning(s)</span>@endif
                                @if($v['errors'] === 0 && $v['warnings'] === 0)<span class="tpl-chip is-green">Clean</span>@endif
                            </div>
                        @endif

                        <div class="mt-2 d-flex flex-wrap" style="gap:.4rem;">
                            <a href="{{ route('school.compliance.reports.download', $report->key()) }}" class="btn tpl-btn-primary btn-sm"><i class="fas fa-download mr-1"></i> Download</a>
                            @if(in_array($owner, ['student','staff']) && $v['errors'] > 0)
                                <a href="{{ route('school.compliance.reports.download', [$report->key(), 'confirm' => 1]) }}"
                                   class="btn tpl-btn-ghost btn-sm text-danger"
                                   onclick="return confirm('Export despite {{ $v['errors'] }} validation error(s)?');">Export anyway</a>
                                <a href="{{ route('school.compliance.validator.index', ['owner_type' => $owner]) }}" class="btn tpl-btn-ghost btn-sm">Fix issues</a>
                            @endif
                        </div>
                    </div>
                </div>
            @endforeach
        </div>
    @endif
@stop
