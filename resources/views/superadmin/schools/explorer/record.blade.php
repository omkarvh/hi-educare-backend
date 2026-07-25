@extends('adminlte::page')

@section('title', $table . ' #' . ($row['id'] ?? '') . ' - ' . $school->name)

@section('content_header')
<div class="d-flex justify-content-between align-items-center">
    <h1><i class="fas fa-id-card text-success"></i> {{ $table }} <span class="text-muted">#{{ $row['id'] ?? '' }}</span></h1>
    <div class="text-nowrap">
        @if(session('explorer_edit_' . $school->id, false) && isset($row['id']) && !in_array($table, \App\Http\Controllers\SuperAdmin\SchoolDataEditorController::UNEDITABLE_TABLES, true))
            <a href="{{ route('superadmin.schools.explorer.edit', [$school->id, $table, $row['id']]) }}" class="btn btn-warning"><i class="fas fa-edit"></i> Edit</a>
            <a href="{{ route('superadmin.schools.explorer.delete.confirm', [$school->id, $table, $row['id']]) }}" class="btn btn-danger"><i class="fas fa-trash"></i> Delete</a>
        @endif
        <a href="{{ route('superadmin.schools.explorer.table', [$school->id, $table]) }}" class="btn btn-secondary"><i class="fas fa-arrow-left"></i> Back to {{ $table }}</a>
    </div>
</div>
<small class="text-muted">School: {{ $school->name }} (ID: {{ $school->id }})</small>
@stop

@section('content')
@include('superadmin.schools.explorer._styles')
<div class="dx-explorer">
@include('superadmin.schools.explorer._editbar')
<div class="dx-layout">
    <aside class="dx-sidebar">@include('superadmin.schools.explorer._tablenav', ['active' => $table])</aside>
    <main class="dx-main">
<div class="row">
    <div class="col-md-8">
        <div class="card card-success card-outline">
            <div class="card-header py-2"><h3 class="card-title">Fields</h3></div>
            <div class="card-body table-responsive p-0 dx-scroll">
                <table class="table table-striped dx-table mb-0">
                    <tbody>
                        @foreach($columns as $col)
                            @php $value = $row[$col] ?? null; @endphp
                            <tr>
                                <th style="width: 30%; white-space: nowrap;">{{ $col }}</th>
                                <td>
                                    @if(isset($outgoing[$col]))
                                        @if($outgoing[$col]['scopable'])
                                            <a href="{{ route('superadmin.schools.explorer.record', [$school->id, $outgoing[$col]['ref_table'], $value]) }}">
                                                {{ $outgoing[$col]['label'] }}
                                            </a>
                                        @else
                                            {{ $outgoing[$col]['label'] }}
                                        @endif
                                        <small class="text-muted">
                                            &rarr; {{ $outgoing[$col]['ref_table'] }} #{{ $value }}
                                        </small>
                                    @elseif($value === null)
                                        <span class="text-muted font-italic">NULL</span>
                                    @else
                                        <span style="white-space: pre-wrap; word-break: break-word;">{{ $value }}</span>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="col-md-4">
        <div class="card card-warning card-outline">
            <div class="card-header py-2"><h3 class="card-title">Related records</h3></div>
            <div class="card-body p-0 dx-scroll">
                @if(count($children))
                    <table class="table table-hover dx-table mb-0">
                        <tbody>
                            @foreach($children as $child)
                                <tr>
                                    <td>
                                        <a href="{{ route('superadmin.schools.explorer.table', array_merge([$school->id, $child['table']], ['fk' => $child['column'], 'val' => $row['id']])) }}">
                                            {{ $child['table'] }}
                                        </a>
                                        <small class="text-muted d-block">via {{ $child['column'] }}</small>
                                    </td>
                                    <td class="text-right align-middle">
                                        <span class="badge badge-warning">{{ number_format($child['count']) }}</span>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                @else
                    <div class="p-3 text-muted text-center">No related child records.</div>
                @endif
            </div>
        </div>
    </div>
</div>

@php
    // Ego-network elements built from already-resolved relations (no extra queries).
    $graphEls = [[
        'data' => ['id' => 'self', 'label' => $table . ' #' . $row['id'], 'kind' => 'self'],
    ]];
    foreach ($outgoing as $col => $o) {
        $nid = 'out_' . $col;
        $graphEls[] = ['data' => [
            'id' => $nid, 'kind' => 'parent',
            'label' => $o['ref_table'] . "\n" . \Illuminate\Support\Str::limit($o['label'], 24),
            'href' => $o['scopable'] ? route('superadmin.schools.explorer.record', [$school->id, $o['ref_table'], $o['value']]) : '',
        ]];
        $graphEls[] = ['data' => ['id' => 'e_' . $nid, 'source' => 'self', 'target' => $nid, 'label' => $col]];
    }
    foreach ($children as $c) {
        $nid = 'in_' . $c['table'] . '_' . $c['column'];
        $graphEls[] = ['data' => [
            'id' => $nid, 'kind' => 'child',
            'label' => $c['table'] . "\n(" . number_format($c['count']) . ')',
            'href' => route('superadmin.schools.explorer.table', array_merge([$school->id, $c['table']], ['fk' => $c['column'], 'val' => $row['id']])),
        ]];
        $graphEls[] = ['data' => ['id' => 'e_' . $nid, 'source' => $nid, 'target' => 'self', 'label' => $c['column']]];
    }
@endphp

@if(count($graphEls) > 1)
<div class="card card-outline card-secondary">
    <div class="card-header"><h3 class="card-title"><i class="fas fa-project-diagram"></i> Relationship map</h3>
        <small class="text-muted ml-2">parents point in · children point out · click a node to open it</small>
    </div>
    <div class="card-body p-0">
        <div id="cyEgo" style="height: 360px; width: 100%;"></div>
    </div>
</div>
@endif
    </main>
</div>
</div>
@stop

@section('js')
@if(count($graphEls) > 1)
<script src="{{ asset('vendor/cytoscape/cytoscape.min.js') }}"></script>
<script>
(function () {
    var cy = cytoscape({
        container: document.getElementById('cyEgo'),
        elements: @json($graphEls),
        style: [
            { selector: 'node', style: {
                'label': 'data(label)', 'font-size': 9, 'text-wrap': 'wrap', 'text-valign': 'center',
                'color': '#fff', 'text-outline-width': 1, 'text-outline-color': '#555',
                'width': 46, 'height': 46,
                'background-color': function (n) {
                    var k = n.data('kind');
                    return k === 'self' ? '#28a745' : (k === 'parent' ? '#007bff' : '#ffc107');
                }
            }},
            { selector: 'edge', style: {
                'label': 'data(label)', 'font-size': 7, 'color': '#888', 'width': 1,
                'line-color': '#cfd8dc', 'target-arrow-color': '#cfd8dc',
                'target-arrow-shape': 'triangle', 'curve-style': 'bezier', 'arrow-scale': 0.7,
                'text-rotation': 'autorotate'
            }},
            { selector: 'node[kind = "self"]', style: { 'width': 60, 'height': 60, 'font-size': 10 } }
        ],
        layout: { name: 'concentric', concentric: function (n) { return n.data('kind') === 'self' ? 2 : 1; }, minNodeSpacing: 40, animate: false },
        userZoomingEnabled: true, wheelSensitivity: 0.2
    });
    cy.on('tap', 'node', function (evt) {
        var href = evt.target.data('href');
        if (href) window.location = href;
    });
})();
</script>
@endif
@stop
