@extends('adminlte::page')

@section('title', 'Relationship Graph - ' . $school->name)

@section('content_header')
<div class="d-flex justify-content-between align-items-center">
    <h1><i class="fas fa-project-diagram text-success"></i> Relationship Graph: {{ $school->name }}</h1>
    <a href="{{ route('superadmin.schools.explorer.index', $school->id) }}" class="btn btn-secondary"><i class="fas fa-arrow-left"></i> All tables</a>
</div>
@stop

@section('content')
<div class="card card-success card-outline">
    <div class="card-header d-flex justify-content-between align-items-center flex-wrap">
        <div class="btn-group btn-group-sm" role="group">
            <button type="button" class="btn btn-outline-success active" data-layout="cose">Force</button>
            <button type="button" class="btn btn-outline-success" data-layout="concentric">Concentric</button>
            <button type="button" class="btn btn-outline-success" data-layout="breadthfirst">Hierarchy</button>
            <button type="button" class="btn btn-outline-success" data-layout="grid">Grid</button>
        </div>
        <div>
            <span class="badge badge-secondary">tenant</span>
            <span class="badge badge-warning">dependent</span>
            <small class="text-muted ml-2">node size = row count · click a node to browse · arrow points to the referenced table</small>
        </div>
        <div class="input-group input-group-sm" style="max-width: 220px;">
            <input type="text" id="nodeSearch" class="form-control" placeholder="Find table…">
        </div>
    </div>
    <div class="card-body p-0 position-relative">
        <div id="cyLoading" class="d-flex justify-content-center align-items-center" style="height:75vh;">
            <span class="text-muted"><i class="fas fa-spinner fa-spin fa-2x"></i></span>
        </div>
        <div id="cy" style="height:75vh; width:100%; display:none;"></div>
    </div>
</div>
@stop

@section('js')
<script src="{{ asset('vendor/cytoscape/cytoscape.min.js') }}"></script>
<script>
(function () {
    var DATA_URL  = "{{ route('superadmin.schools.explorer.graph.data', $school->id) }}";
    // Browse-URL template; "__TABLE__" is swapped for the clicked node id.
    var TABLE_URL = "{{ route('superadmin.schools.explorer.table', [$school->id, '__TABLE__']) }}";

    fetch(DATA_URL, { headers: { 'X-Requested-With': 'XMLHttpRequest' } })
        .then(function (r) { return r.json(); })
        .then(function (data) {
            document.getElementById('cyLoading').classList.remove('d-flex');
            document.getElementById('cyLoading').classList.add('d-none');
            var el = document.getElementById('cy');
            el.style.display = 'block';

            if (!data.nodes.length) {
                el.innerHTML = '<div class="d-flex justify-content-center align-items-center text-muted" style="height:100%">No scoped data to graph.</div>';
                return;
            }

            var maxRows = Math.max.apply(null, data.nodes.map(function (n) { return n.data.rows; }));

            var cy = cytoscape({
                container: el,
                elements: data.nodes.concat(data.edges),
                style: [
                    {
                        selector: 'node',
                        style: {
                            'label': 'data(label)',
                            'font-size': 9,
                            'color': '#333',
                            'text-valign': 'bottom',
                            'text-margin-y': 3,
                            'background-color': function (n) {
                                return n.data('category') === 'tenant' ? '#6c757d' : '#ffc107';
                            },
                            'width':  function (n) { return 14 + 40 * Math.sqrt(n.data('rows') / maxRows); },
                            'height': function (n) { return 14 + 40 * Math.sqrt(n.data('rows') / maxRows); },
                            'border-width': 1,
                            'border-color': '#fff'
                        }
                    },
                    {
                        selector: 'edge',
                        style: {
                            'width': 1,
                            'line-color': '#cfd8dc',
                            'target-arrow-color': '#cfd8dc',
                            'target-arrow-shape': 'triangle',
                            'curve-style': 'bezier',
                            'arrow-scale': 0.8
                        }
                    },
                    { selector: 'node.faded', style: { 'opacity': 0.15 } },
                    { selector: 'edge.faded', style: { 'opacity': 0.05 } },
                    { selector: 'node.hl', style: { 'border-width': 3, 'border-color': '#28a745' } },
                    { selector: 'edge.hl', style: { 'line-color': '#28a745', 'target-arrow-color': '#28a745', 'width': 2 } }
                ],
                layout: layoutConfig('cose'),
                wheelSensitivity: 0.2
            });

            // Click a node → browse that table.
            cy.on('tap', 'node', function (evt) {
                window.location = TABLE_URL.replace('__TABLE__', encodeURIComponent(evt.target.id()));
            });

            // Hover → highlight the node and its direct relations.
            cy.on('mouseover', 'node', function (evt) {
                var n = evt.target;
                var neighborhood = n.closedNeighborhood();
                cy.elements().addClass('faded');
                neighborhood.removeClass('faded').addClass('hl');
            });
            cy.on('mouseout', 'node', function () {
                cy.elements().removeClass('faded hl');
            });

            // Layout switcher.
            document.querySelectorAll('[data-layout]').forEach(function (btn) {
                btn.addEventListener('click', function () {
                    document.querySelectorAll('[data-layout]').forEach(function (b) { b.classList.remove('active'); });
                    btn.classList.add('active');
                    cy.layout(layoutConfig(btn.getAttribute('data-layout'))).run();
                });
            });

            // Search → focus a node.
            document.getElementById('nodeSearch').addEventListener('keyup', function (e) {
                var q = e.target.value.trim().toLowerCase();
                cy.elements().removeClass('faded hl');
                if (!q) return;
                var matches = cy.nodes().filter(function (n) { return n.id().toLowerCase().indexOf(q) > -1; });
                if (matches.length) {
                    cy.elements().addClass('faded');
                    matches.removeClass('faded').addClass('hl');
                    cy.animate({ fit: { eles: matches, padding: 80 } }, { duration: 300 });
                }
            });

            function layoutConfig(name) {
                var base = { name: name, animate: true, animationDuration: 400, padding: 30 };
                if (name === 'cose') { base.nodeRepulsion = 8000; base.idealEdgeLength = 90; base.nodeOverlap = 12; }
                if (name === 'concentric') { base.concentric = function (n) { return n.data('rows'); }; base.levelWidth = function () { return 4; }; }
                if (name === 'breadthfirst') { base.directed = true; base.spacingFactor = 1.2; }
                return base;
            }
        })
        .catch(function (err) {
            document.getElementById('cyLoading').innerHTML = '<span class="text-danger">Failed to load graph: ' + err + '</span>';
        });
})();
</script>
@stop
