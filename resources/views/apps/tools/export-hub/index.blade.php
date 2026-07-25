@extends('adminlte::page')

@section('title', 'Data Export Hub')

@section('content_header')
    <div class="d-flex flex-column flex-md-row justify-content-between align-items-start align-items-md-center">
        <h1 class="m-0 text-dark h3">
            <i class="fas fa-exchange-alt xh-accent mr-2"></i> Data Export Hub
        </h1>
        <ol class="breadcrumb mt-2 mt-md-0 mb-0 d-none d-md-flex">
            <li class="breadcrumb-item"><a href="{{ route('school.apps.index') }}">Apps Center</a></li>
            <li class="breadcrumb-item active">Export Hub</li>
        </ol>
    </div>
@stop

@section('content')
<div class="xh-wrap">

    {{-- ─────────────── Source cards ─────────────── --}}
    <div class="row">
        @foreach($sources as $source)
            <div class="col-md-6 col-xl-4 mb-3">
                <div class="xh-card">
                    <div class="xh-card-icon"><i class="{{ $source->icon() }}"></i></div>
                    <div class="xh-card-body">
                        <div class="xh-card-title">{{ $source->label() }}</div>
                        <div class="xh-card-desc">{{ $source->description() }}</div>
                    </div>
                    <a href="{{ route('school.apps.export.builder', $source->key()) }}" class="btn xh-btn-primary btn-block mt-3">
                        <i class="fas fa-sliders-h mr-1"></i> Open Export Builder
                    </a>
                </div>
            </div>
        @endforeach

        <div class="col-md-6 col-xl-4 mb-3">
            <div class="xh-card xh-card-soon">
                <div class="xh-card-icon"><i class="fas fa-layer-group"></i></div>
                <div class="xh-card-body">
                    <div class="xh-card-title">More data sources</div>
                    <div class="xh-card-desc">Fee payments, dues, attendance, and exam marks exports are on the way.</div>
                </div>
                <span class="xh-soon-pill mt-3"><i class="far fa-clock mr-1"></i> Coming Soon</span>
            </div>
        </div>
    </div>

    {{-- ─────────────── Recent exports ─────────────── --}}
    <div class="card xh-panel mt-2">
        <div class="card-header border-0 pb-0">
            <h3 class="card-title font-weight-bold"><i class="fas fa-history text-muted mr-2"></i>Recent Exports</h3>
        </div>
        <div class="card-body p-0">
            @if($recentLogs->isEmpty())
                <div class="text-center text-muted py-5">
                    <i class="fas fa-file-export fa-2x mb-2 d-block" style="opacity:.35"></i>
                    No exports yet. Open a builder above to create your first export.
                </div>
            @else
                <div class="table-responsive">
                    <table class="table table-hover mb-0 xh-table">
                        <thead>
                            <tr>
                                <th>When</th>
                                <th>Data</th>
                                <th>By</th>
                                <th class="text-center">Format</th>
                                <th class="text-right">Rows</th>
                                <th class="text-right">Columns</th>
                                <th class="text-center">Sensitive Data</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($recentLogs as $log)
                                <tr>
                                    <td>
                                        {{ $log->created_at->format('d M Y, h:i A') }}
                                        <small class="text-muted d-block">{{ $log->created_at->diffForHumans() }}</small>
                                    </td>
                                    <td>{{ $sourceLabels[$log->source_key] ?? $log->source_key }}</td>
                                    <td>{{ $log->user->name ?? '—' }}</td>
                                    <td class="text-center"><span class="badge xh-badge">{{ strtoupper($log->format) }}</span></td>
                                    <td class="text-right">{{ number_format($log->row_count) }}</td>
                                    <td class="text-right">{{ $log->column_count }}</td>
                                    <td class="text-center">
                                        @if($log->contains_sensitive)
                                            <span class="badge badge-warning"><i class="fas fa-shield-alt mr-1"></i>Yes</span>
                                        @else
                                            <span class="text-muted">No</span>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>
    </div>
</div>
@stop

@section('css')
<style>
    .xh-accent { color: var(--tpl-primary); }
    .xh-wrap .xh-card {
        background: #fff; border: 1px solid #EEF0F4; border-radius: 14px;
        padding: 1.4rem; height: 100%; display: flex; flex-direction: column;
        box-shadow: 0 1px 3px rgba(17, 24, 39, .04); transition: box-shadow .15s, transform .15s;
    }
    .xh-wrap .xh-card:hover { box-shadow: 0 8px 24px rgba(17, 24, 39, .08); transform: translateY(-2px); }
    .xh-card-icon {
        width: 52px; height: 52px; border-radius: 12px; display: flex; align-items: center; justify-content: center;
        background: var(--tpl-primary-soft); color: var(--tpl-primary); font-size: 1.3rem; margin-bottom: .9rem;
    }
    .xh-card-title { font-weight: 700; font-size: 1.05rem; color: #111827; }
    .xh-card-desc { color: #6B7280; font-size: .875rem; margin-top: .25rem; }
    .xh-card-body { flex: 1; }
    .xh-btn-primary { background: var(--tpl-primary); color: #fff; border-radius: 9px; font-weight: 600; }
    .xh-btn-primary:hover { background: var(--tpl-primary-deep); color: #fff; }
    .xh-card-soon { opacity: .75; }
    .xh-card-soon .xh-card-icon { background: #F3F4F6; color: #9CA3AF; }
    .xh-soon-pill {
        display: inline-block; text-align: center; background: #F3F4F6; color: #6B7280;
        border-radius: 9px; padding: .45rem; font-size: .85rem; font-weight: 600;
    }
    .xh-panel { border: 1px solid #EEF0F4; border-radius: 14px; box-shadow: 0 1px 3px rgba(17, 24, 39, .04); }
    .xh-table thead th { border-top: 0; font-size: .78rem; text-transform: uppercase; letter-spacing: .03em; color: #6B7280; }
    .xh-badge { background: var(--tpl-primary-soft); color: var(--tpl-primary); }
</style>
@stop
