@extends('adminlte::page')

@section('title', 'Inspections')

@section('content_header')
@stop

@section('content')
    @include('school.compliance._styles')
    @include('school.partials._alerts')

    <div class="tpl-page-head">
        <h3 class="mb-0"><i class="fas fa-clipboard-list mr-2"></i>Inspection Checklists</h3>
        <small class="text-muted">Work through inspection and affiliation-renewal checklists and track progress.</small>
    </div>

    @if(empty($enabled))
        <div class="tpl-card no-hover"><div class="tpl-empty">
            <div class="tpl-empty-ico"><i class="fas fa-clipboard-list"></i></div>
            <div class="tpl-empty-title">No inspection checklists enabled</div>
            <div class="tpl-empty-sub"><a href="{{ route('school.compliance.packs.index') }}">Install a pack</a> (e.g. India — CBSE) to enable them.</div>
        </div></div>
    @else
        <div class="tpl-toolbar mb-3">
            @foreach($enabled as $key)
                <a class="tpl-pill {{ $activeKey === $key ? 'active' : '' }}" href="{{ route('school.compliance.inspections.index', ['checklist' => $key]) }}">{{ $templates[$key]['label'] }}</a>
            @endforeach
        </div>

        @if($template)
            <div class="tpl-card no-hover mb-3"><div class="tpl-card-body">
                <div class="d-flex justify-content-between align-items-center mb-1">
                    <strong>{{ $template['label'] }} progress</strong>
                    <span class="cmp-tone-{{ \App\Support\ComplianceTone::for($progress['percent']) }}" style="font-size:1.2rem;font-weight:700;">{{ $progress['percent'] }}%</span>
                </div>
                @include('school.compliance.components.meter', ['percent' => $progress['percent'], 'bare' => true])
                <div class="tpl-card-meta mt-1">{{ $progress['done'] }}/{{ $progress['total'] }} items done or N/A</div>
            </div></div>

            <form method="POST" action="{{ route('school.compliance.inspections.update') }}" class="tpl-form">
                @csrf
                @method('PUT')
                <input type="hidden" name="checklist" value="{{ $activeKey }}">

                @foreach($template['sections'] as $section => $items)
                    <div class="tpl-card no-hover mb-3">
                        <div class="tpl-card-head"><h5 class="tpl-card-title"><i class="fas fa-tasks"></i> {{ $section }}</h5></div>
                        <div class="table-responsive">
                            <table class="table tpl-table mb-0">
                                <thead><tr><th style="width:45%">Item</th><th style="width:25%">Status</th><th>Note</th></tr></thead>
                                <tbody>
                                    @foreach($items as $itemKey => $label)
                                        @php($resp = $responses->get($itemKey))
                                        @php($status = old("items.$itemKey.status", $resp->status ?? 'pending'))
                                        <tr>
                                            <td>{{ $label }}</td>
                                            <td>
                                                <select name="items[{{ $itemKey }}][status]" class="form-control form-control-sm">
                                                    <option value="pending" @selected($status === 'pending')>Pending</option>
                                                    <option value="done" @selected($status === 'done')>Done</option>
                                                    <option value="na" @selected($status === 'na')>N/A</option>
                                                </select>
                                            </td>
                                            <td><input type="text" name="items[{{ $itemKey }}][note]" class="form-control form-control-sm" value="{{ old("items.$itemKey.note", $resp->note ?? '') }}"></td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </div>
                @endforeach

                <button class="btn tpl-btn-primary"><i class="fas fa-save mr-1"></i> Save Checklist</button>
            </form>
        @endif
    @endif
@stop
