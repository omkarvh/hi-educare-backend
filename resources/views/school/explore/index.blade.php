@extends('adminlte::page')

@section('title', 'Explore Your School ERP')

@section('content_header')
@stop

{{--
    ERP NAVIGATOR — School > Explore (route: school.explore)

    Renders INSIDE the AdminLTE layout: the panel's real sidebar and topbar
    stay, and this view owns the content column only. An earlier revision was a
    standalone full-screen page with its own left rail — that duplicated
    navigation the panel already provides, so the rail is gone and the suite
    switcher is the sticky pill bar.

    The catalog below is DERIVED, not listed: ErpMapService reads the same
    permission/plan-filtered menu the sidebar renders from. A new module shows
    up here the moment its menu migration runs — there is nothing to update.

    Font Awesome (5.15.4) and tpl-theme.css are already loaded globally by the
    AdminLTE page layout, so only the page skin is pushed here. FA5 icon names
    only — FA6-only names render as blank boxes against that bundle.
--}}

@push('css')
<link rel="stylesheet" href="{{ asset('css/erp-navigator.css') }}?v={{ @filemtime(public_path('css/erp-navigator.css')) ?: 1 }}">
@endpush

@section('content')
@php
    $schoolName = auth()->user()?->school?->name ?? 'Your school';
    $roleLabel = $activeRole['label'] ?? 'your role';
@endphp

<div class="erpn">

    <div class="erpn-hero">
        <h1>Explore Your School ERP</h1>
        @if($isPreview)
            <p>Everything {{ $schoolName }} runs on, grouped the way the school actually works.
               You're looking at the map a <strong>{{ $roleLabel }}</strong> sees.</p>
        @else
            <p>Everything {{ $schoolName }} runs on, grouped the way the school actually works.
               This is your own view — it lists only what your role can open.</p>
        @endif

        <div class="erpn-stats">
            <div class="erpn-stat">
                <div class="erpn-stat-ico"><i class="fas fa-layer-group"></i></div>
                <div>
                    <div class="erpn-stat-n">{{ $stats['modules'] }}</div>
                    <div class="erpn-stat-l">Modules</div>
                </div>
            </div>
            <div class="erpn-stat">
                <div class="erpn-stat-ico"><i class="fas fa-window-restore"></i></div>
                <div>
                    <div class="erpn-stat-n">{{ $stats['screens'] }}</div>
                    <div class="erpn-stat-l">{{ $isPreview ? 'Screens this role can open' : 'Screens you can open' }}</div>
                </div>
            </div>
            <div class="erpn-stat">
                <div class="erpn-stat-ico"><i class="fas fa-sitemap"></i></div>
                <div>
                    <div class="erpn-stat-n">{{ $stats['suites'] }}</div>
                    <div class="erpn-stat-l">Suites</div>
                </div>
            </div>
        </div>
    </div>

    {{-- ── School Journey ──
         The recommended setup order with live state. Each step's "done" is a
         single cheap EXISTS (see JourneyStatus), so this answers "has this been
         started", never "how much of it is there". Steps for modules the school
         has not bought are dropped entirely and the rest renumber, so nobody is
         nagged about Transport they never licensed. --}}
    @if($journey && $journey['total'] > 0)
        <section class="erpn-journey" aria-label="School setup journey">
            <div class="erpn-journey-head">
                <div>
                    <div class="erpn-journey-title">
                        <i class="fas fa-route"></i> School journey
                        <span class="erpn-journey-meta">recommended order — do them in any order you like</span>
                    </div>
                </div>
                <div class="erpn-journey-score">
                    <div class="erpn-journey-bar" role="img"
                         aria-label="{{ $journey['done'] }} of {{ $journey['total'] }} steps started">
                        <span style="width: {{ $journey['percent'] }}%"></span>
                    </div>
                    <div class="erpn-journey-count">
                        <strong>{{ $journey['done'] }}</strong>/{{ $journey['total'] }}
                    </div>
                </div>
            </div>

            @if($journey['next'])
                <div class="erpn-journey-next">
                    <i class="fas fa-arrow-right"></i>
                    Next up: <strong>{{ $journey['next']['label'] }}</strong>
                    — {{ $journey['next']['caption'] }}
                    <a href="{{ $journey['next']['url'] }}">{{ $journey['next']['cta'] }}</a>
                </div>
            @endif

            <ol class="erpn-steps">
                @foreach($journey['steps'] as $step)
                    <li class="erpn-step {{ $step['done'] ? 'is-done' : '' }}">
                        <a href="{{ $step['url'] }}" title="{{ $step['cta'] }}">
                            <span class="erpn-step-num">
                                @if($step['done'])
                                    <i class="fas fa-check"></i>
                                @else
                                    {{ sprintf('%02d', $step['number']) }}
                                @endif
                            </span>
                            <span class="erpn-step-body">
                                <span class="erpn-step-label">{{ $step['label'] }}</span>
                                <span class="erpn-step-caption">{{ $step['caption'] }}</span>
                            </span>
                        </a>
                    </li>
                @endforeach
            </ol>
        </section>
    @endif

    {{-- ── Role switcher ("I am a…") ──
         Roles are read live from the Spatie table, so a role created in
         School > Roles appears here with no edit. Previewing resolves
         entitlements against the VIEWER's school, so it can never reveal a
         module this school has not bought. --}}
    @if($roles->count() > 1)
        <div class="erpn-roles">
            <div class="erpn-roles-label"><i class="fas fa-users"></i> I am a…</div>
            <div class="erpn-role-chips">
                @foreach($roles as $role)
                    <a class="erpn-role {{ $role['id'] === $activeRoleId ? 'is-active' : '' }}"
                       href="{{ route('school.explore', array_filter(['role' => $role['id'] === $ownRoleId ? null : $role['id'], 'module' => $focusModule ?: null])) }}">
                        <i class="{{ $role['icon'] }}"></i>
                        {{ $role['label'] }}
                        @if($role['id'] === $ownRoleId)
                            <span class="erpn-role-you">You</span>
                        @endif
                    </a>
                @endforeach
            </div>
        </div>
    @endif

    @if($isPreview)
        <div class="erpn-preview">
            <i class="fas fa-eye"></i>
            <div class="erpn-preview-text">
                Previewing what a <strong>{{ $roleLabel }}</strong> sees — {{ $stats['screens'] }}
                {{ Str::plural('screen', $stats['screens']) }} across {{ $stats['modules'] }}
                {{ Str::plural('module', $stats['modules']) }}. Screen links are inactive here:
                this is the map they get, not a way into their screens.
            </div>
            <a class="erpn-preview-back" href="{{ route('school.explore') }}">
                <i class="fas fa-arrow-left"></i> Back to my view
            </a>
        </div>
    @endif

    {{-- ── What can I do? ──
         Curated task names (config/erp_map.php `actions`), filtered by the
         permission that gates each route — read from the route table, not from
         a hand-copied string. In preview mode the list follows the previewed
         role, so it answers "what does a teacher actually do here". --}}
    @if(!empty($actions))
        <section class="erpn-actions" aria-label="Common tasks">
            <div class="erpn-actions-head">
                <i class="fas fa-bolt"></i>
                <span class="erpn-actions-title">What can I do?</span>
                <span class="erpn-actions-sub">
                    {{ count($actions) }} {{ Str::plural('task', count($actions)) }}
                    {{ $isPreview ? 'a ' . $roleLabel . ' can start from here' : 'you can start right now' }}
                </span>
            </div>
            <div class="erpn-action-grid">
                @foreach($actions as $action)
                    @if($isPreview)
                        <span class="erpn-action is-static">
                            <i class="{{ $action['icon'] }}"></i>{{ $action['label'] }}
                        </span>
                    @else
                        <a class="erpn-action" href="{{ $action['url'] }}">
                            <i class="{{ $action['icon'] }}"></i>{{ $action['label'] }}
                        </a>
                    @endif
                @endforeach
            </div>
        </section>
    @endif

    {{-- ── How everything connects ──
         Sits ABOVE the toolbar on purpose: the suite pills below filter the
         catalog, and the graph is not part of that filter. Edges come from the
         curated list in config/erp_map.php, already narrowed by ErpMapService
         to modules visible in THIS map — a school that has not bought Transport
         never sees a Transport spoke. --}}
    @if(!empty($spine))
        <section class="erpn-graph" id="erpn-graph" aria-label="How modules connect">
            <div class="erpn-graph-head">
                <div>
                    <div class="erpn-graph-title">
                        <i class="fas fa-project-diagram"></i> How everything connects
                    </div>
                    <div class="erpn-graph-sub">
                        {{ $stats['connections'] }} {{ Str::plural('link', $stats['connections']) }}
                        between the modules {{ $schoolName }} runs. Pick a hub, then click a
                        spoke to follow it.
                    </div>
                </div>
                <button type="button" class="erpn-graph-open" id="erpn-graph-open" hidden>
                    <i class="fas fa-external-link-alt"></i> <span>Open module</span>
                </button>
            </div>

            <div class="erpn-hubs" id="erpn-hubs">
                @foreach($spine as $hubKey)
                    <button type="button" class="erpn-hub {{ $loop->first ? 'is-active' : '' }}" data-hub="{{ $hubKey }}">
                        <i class="{{ $moduleMeta[$hubKey]['icon'] ?? 'fas fa-th-large' }}"></i>
                        {{ $moduleMeta[$hubKey]['name'] ?? $hubKey }}
                    </button>
                @endforeach
            </div>

            <div class="erpn-graph-canvas">
                <svg id="erpn-svg" viewBox="0 0 900 470" role="img"
                     aria-label="Diagram of how the selected module connects to others"></svg>
            </div>

            <div class="erpn-edge-label" id="erpn-edge-label"></div>

            {{-- Without JS the diagram cannot draw, so the same information is
                 still available as text rather than an empty box. --}}
            <noscript>
                <div class="erpn-graph-fallback">
                    @foreach($spine as $hubKey)
                        <p><strong>{{ $moduleMeta[$hubKey]['name'] ?? $hubKey }}</strong> connects to:
                        {{ collect($connections[$hubKey] ?? [])->pluck('name')->join(', ') }}.</p>
                    @endforeach
                </div>
            </noscript>
        </section>
    @endif

    {{-- Sticky: search + suite filter pills --}}
    <div class="erpn-toolbar">
        <div class="erpn-search">
            <i class="fas fa-search"></i>
            <input type="text" id="erpn-search" autocomplete="off" spellcheck="false"
                   placeholder="Search {{ $stats['screens'] }} screens — try “promotion”, “receipt”, “timetable”…"
                   aria-label="Search modules and screens">
            <span class="erpn-kbd">/</span>
        </div>

        <div class="erpn-pills" id="erpn-pills" role="tablist">
            <button type="button" class="erpn-pill is-active" data-suite="all" role="tab" aria-selected="true">
                <i class="fas fa-th-large"></i> All
                <span class="erpn-pill-n">{{ $stats['modules'] }}</span>
            </button>
            @foreach($suites as $suite)
                <button type="button" class="erpn-pill" data-suite="{{ $suite['key'] }}"
                        data-tone="{{ $suite['tone'] }}" role="tab" aria-selected="false">
                    <i class="{{ $suite['icon'] }}"></i> {{ $suite['label'] }}
                    <span class="erpn-pill-n">{{ $suite['module_count'] }}</span>
                </button>
            @endforeach
        </div>
    </div>

    @forelse($suites as $suite)
        <section class="erpn-suite" id="suite-{{ $suite['key'] }}" data-tone="{{ $suite['tone'] }}" data-suite="{{ $suite['key'] }}">
            <div class="erpn-suite-head">
                <div class="erpn-suite-ico"><i class="{{ $suite['icon'] }}"></i></div>
                <div style="min-width:0;">
                    <div class="erpn-suite-title">{{ $suite['label'] }}</div>
                    @if($suite['blurb'])
                        <div class="erpn-suite-blurb">{{ $suite['blurb'] }}</div>
                    @endif
                </div>
                <div class="erpn-suite-count">{{ $suite['screen_count'] }} screens</div>
            </div>

            <div class="erpn-grid">
                @foreach($suite['modules'] as $module)
                    <article class="erpn-mod {{ $focusModule === $module['key'] ? 'is-open' : '' }}"
                             data-tone="{{ $suite['tone'] }}"
                             data-module="{{ $module['key'] }}"
                             id="module-{{ $module['key'] }}">
                        <button type="button" class="erpn-mod-head" aria-expanded="{{ $focusModule === $module['key'] ? 'true' : 'false' }}">
                            <div class="erpn-mod-ico"><i class="{{ $module['icon'] }}"></i></div>
                            <div class="erpn-mod-body">
                                <div class="erpn-mod-name">
                                    <span class="erpn-mod-label">{{ $module['name'] }}</span>
                                    @if($module['is_core'])
                                        <span class="erpn-badge">Core</span>
                                    @endif
                                    <span class="erpn-badge-n">{{ $module['screen_count'] }}</span>
                                </div>
                                @if($module['description'])
                                    <div class="erpn-mod-desc">{{ $module['description'] }}</div>
                                @endif
                            </div>
                            <i class="fas fa-chevron-right erpn-mod-chev"></i>
                        </button>

                        @if(!empty($module['connections']))
                            <div class="erpn-conn">
                                <div class="erpn-conn-label">
                                    <i class="fas fa-link"></i> Connected to
                                </div>
                                <div class="erpn-conn-chips">
                                    @foreach($module['connections'] as $conn)
                                        {{-- title carries the edge sentence, so the
                                             relationship is readable without the diagram. --}}
                                        <button type="button"
                                                class="erpn-conn-chip"
                                                data-tone="{{ $conn['tone'] }}"
                                                data-goto="{{ $conn['key'] }}"
                                                title="{{ $conn['label'] }}">
                                            <i class="{{ $conn['icon'] }}"></i> {{ $conn['name'] }}
                                        </button>
                                    @endforeach
                                </div>
                            </div>
                        @endif

                        <div class="erpn-screens">
                            @foreach($module['screens'] as $screen)
                                @if($isPreview)
                                    {{-- Inactive on purpose: these are another role's screens,
                                         and the viewer may hold no permission for them, so a
                                         live link would just 403. --}}
                                    <span class="erpn-screen-static" data-screen="{{ Str::lower($screen['text']) }}">
                                        <i class="{{ $screen['icon'] }}"></i>
                                        <span>{{ $screen['text'] }}</span>
                                    </span>
                                @else
                                    <a href="{{ $screen['url'] }}" data-screen="{{ Str::lower($screen['text']) }}">
                                        <i class="{{ $screen['icon'] }}"></i>
                                        <span>{{ $screen['text'] }}</span>
                                        <i class="fas fa-arrow-right erpn-go"></i>
                                    </a>
                                @endif
                            @endforeach
                        </div>
                    </article>
                @endforeach
            </div>
        </section>
    @empty
        <div class="erpn-empty">
            <i class="fas fa-compass"></i>
            <div class="erpn-empty-title">No modules are visible for your role</div>
            <div class="erpn-empty-sub">Ask an administrator to review your role's permissions.</div>
        </div>
    @endforelse

    <div class="erpn-empty" id="erpn-noresults" style="display:none;">
        <i class="fas fa-search"></i>
        <div class="erpn-empty-title">Nothing matches that</div>
        <div class="erpn-empty-sub">Try a shorter word — searching covers module names, descriptions and every screen.</div>
    </div>

</div>
@stop

@push('js')
<script>
(function () {
    'use strict';

    var search    = document.getElementById('erpn-search');
    var pillBar   = document.getElementById('erpn-pills');
    var noResults = document.getElementById('erpn-noresults');
    var suites    = Array.prototype.slice.call(document.querySelectorAll('.erpn-suite'));
    var modules   = Array.prototype.slice.call(document.querySelectorAll('.erpn-mod'));
    var activeSuite = 'all';

    /* ── Expand / collapse a module card ── */
    modules.forEach(function (mod) {
        var head = mod.querySelector('.erpn-mod-head');
        if (!head) return;
        head.addEventListener('click', function () {
            var open = mod.classList.toggle('is-open');
            head.setAttribute('aria-expanded', open ? 'true' : 'false');
        });
    });

    /* ── Filter: suite pill AND search text, applied together ──
       A screen hit opens its card and hides the sibling screens, so the result
       answers "where is X", not just "which module might have X". */
    function applyFilter() {
        var q = (search ? search.value : '').trim().toLowerCase();
        var totalVisible = 0;

        modules.forEach(function (mod) {
            var section = mod.closest('.erpn-suite');
            var inSuite = (activeSuite === 'all') ||
                          (section && section.getAttribute('data-suite') === activeSuite);

            var name = (mod.querySelector('.erpn-mod-label') || {}).textContent || '';
            var desc = (mod.querySelector('.erpn-mod-desc') || {}).textContent || '';
            var haystack = (name + ' ' + desc).toLowerCase();
            /* [data-screen] rather than 'a' — in preview mode screens render as
               inactive spans, and search must still filter them. */
            var links = Array.prototype.slice.call(mod.querySelectorAll('.erpn-screens [data-screen]'));

            if (!inSuite) {
                mod.style.display = 'none';
                mod.classList.remove('is-open');
                return;
            }

            if (!q) {
                mod.style.display = '';
                mod.classList.remove('is-open');
                links.forEach(function (a) { a.style.display = ''; });
                totalVisible++;
                return;
            }

            var moduleHit = haystack.indexOf(q) !== -1;
            var screenHits = 0;

            links.forEach(function (a) {
                var hit = (a.getAttribute('data-screen') || '').indexOf(q) !== -1;
                /* When the module itself matches, keep all of its screens
                   visible — the user asked about the module, not one screen. */
                a.style.display = (moduleHit || hit) ? '' : 'none';
                if (hit) screenHits++;
            });

            if (moduleHit || screenHits > 0) {
                mod.style.display = '';
                totalVisible++;
                if (screenHits > 0) { mod.classList.add('is-open'); }
            } else {
                mod.style.display = 'none';
                mod.classList.remove('is-open');
            }
        });

        /* Hide a suite whose every module filtered out. */
        suites.forEach(function (section) {
            var visible = Array.prototype.slice.call(section.querySelectorAll('.erpn-mod'))
                .some(function (m) { return m.style.display !== 'none'; });
            section.style.display = visible ? '' : 'none';
        });

        noResults.style.display = (totalVisible === 0) ? '' : 'none';
    }

    if (search) {
        search.addEventListener('input', applyFilter);
        search.addEventListener('keydown', function (e) {
            if (e.key === 'Escape') { this.value = ''; applyFilter(); this.blur(); }
        });
    }

    if (pillBar) {
        pillBar.addEventListener('click', function (e) {
            var pill = e.target.closest('.erpn-pill');
            if (!pill) return;
            pillBar.querySelectorAll('.erpn-pill').forEach(function (p) {
                p.classList.remove('is-active');
                p.setAttribute('aria-selected', 'false');
            });
            pill.classList.add('is-active');
            pill.setAttribute('aria-selected', 'true');
            activeSuite = pill.getAttribute('data-suite') || 'all';
            applyFilter();
        });
    }

    /* "/" focuses search from anywhere, matching the panel's other search. */
    document.addEventListener('keydown', function (e) {
        if (e.key !== '/' || e.ctrlKey || e.metaKey || e.altKey) return;
        var el = document.activeElement;
        if (el && (el.tagName === 'INPUT' || el.tagName === 'TEXTAREA' || el.isContentEditable)) return;
        e.preventDefault();
        if (search) search.focus();
    });

    /* ══ CONNECTION DIAGRAM ══
       Drawn client-side from the already-filtered graph, so the layout maths
       lives in exactly one place. The hub sits at the centre and its visible
       neighbours are placed around an ellipse; radii alternate so long labels
       on adjacent spokes cannot collide. */
    var GRAPH = @json($connections);
    var META  = @json($moduleMeta);

    var svg       = document.getElementById('erpn-svg');
    var hubBar    = document.getElementById('erpn-hubs');
    var edgeLabel = document.getElementById('erpn-edge-label');
    var openBtn   = document.getElementById('erpn-graph-open');
    var currentHub = null;

    var SVG_NS = 'http://www.w3.org/2000/svg';
    var W = 900, H = 470, CX = W / 2, CY = H / 2;

    function el(name, attrs, text) {
        var node = document.createElementNS(SVG_NS, name);
        for (var k in attrs) { if (attrs[k] !== null) node.setAttribute(k, attrs[k]); }
        if (text !== undefined) node.textContent = text;
        return node;
    }

    function truncate(s, n) { return s.length > n ? s.slice(0, n - 1) + '…' : s; }

    function drawGraph(hubKey) {
        if (!svg || !META[hubKey]) return;
        currentHub = hubKey;
        svg.textContent = '';
        if (edgeLabel) edgeLabel.textContent = '';

        var neighbours = GRAPH[hubKey] || [];
        var n = neighbours.length;

        /* Ellipse radii leave room for the hub disc and the label boxes. */
        var RX = 340, RY = 178, NW = 158, NH = 34;

        neighbours.forEach(function (nb, i) {
            var angle = (i / Math.max(n, 1)) * Math.PI * 2 - Math.PI / 2;
            /* Stagger every other spoke inwards so neighbouring labels clear. */
            var shrink = (i % 2 === 1 && n > 8) ? 0.74 : 1;
            var x = CX + Math.cos(angle) * RX * shrink;
            var y = CY + Math.sin(angle) * RY * shrink;

            svg.appendChild(el('line', {
                x1: CX, y1: CY, x2: x, y2: y,
                class: 'erpn-edge', 'data-key': nb.key
            }));

            var g = el('g', {
                class: 'erpn-node', 'data-key': nb.key, 'data-tone': nb.tone,
                tabindex: '0', role: 'button'
            });
            g.appendChild(el('title', {}, nb.name + ' — ' + nb.label));
            g.appendChild(el('rect', {
                x: x - NW / 2, y: y - NH / 2, width: NW, height: NH, rx: 9, class: 'erpn-node-box'
            }));
            g.appendChild(el('text', {
                x: x, y: y + 4, 'text-anchor': 'middle', class: 'erpn-node-text'
            }, truncate(nb.name, 22)));
            svg.appendChild(g);
        });

        /* Hub last so it paints over the spokes meeting it. */
        var hub = el('g', { class: 'erpn-hubnode' });
        hub.appendChild(el('circle', { cx: CX, cy: CY, r: 58, class: 'erpn-hub-disc' }));
        hub.appendChild(el('text', {
            x: CX, y: CY - 2, 'text-anchor': 'middle', class: 'erpn-hub-text'
        }, truncate(META[hubKey].name, 14)));
        hub.appendChild(el('text', {
            x: CX, y: CY + 15, 'text-anchor': 'middle', class: 'erpn-hub-sub'
        }, n + (n === 1 ? ' link' : ' links')));
        svg.appendChild(hub);

        if (openBtn) {
            openBtn.hidden = false;
            openBtn.querySelector('span').textContent = 'Open ' + META[hubKey].name;
        }

        hubBar.querySelectorAll('.erpn-hub').forEach(function (b) {
            b.classList.toggle('is-active', b.getAttribute('data-hub') === hubKey);
        });
    }

    /* Hover/focus a spoke -> show the sentence describing that relationship. */
    function describe(key) {
        if (!edgeLabel || !currentHub) return;
        var hit = (GRAPH[currentHub] || []).filter(function (c) { return c.key === key; })[0];
        edgeLabel.textContent = hit ? hit.label : '';
    }

    if (svg) {
        svg.addEventListener('mouseover', function (e) {
            var node = e.target.closest('.erpn-node');
            if (node) describe(node.getAttribute('data-key'));
        });
        svg.addEventListener('mouseout', function () { if (edgeLabel) edgeLabel.textContent = ''; });
        svg.addEventListener('focusin', function (e) {
            var node = e.target.closest('.erpn-node');
            if (node) describe(node.getAttribute('data-key'));
        });
        /* Click a spoke to make it the hub — that is the "follow the workflow"
           gesture the diagram exists for. */
        svg.addEventListener('click', function (e) {
            var node = e.target.closest('.erpn-node');
            if (node) drawGraph(node.getAttribute('data-key'));
        });
        svg.addEventListener('keydown', function (e) {
            if (e.key !== 'Enter' && e.key !== ' ') return;
            var node = e.target.closest('.erpn-node');
            if (!node) return;
            e.preventDefault();
            drawGraph(node.getAttribute('data-key'));
        });
    }

    if (hubBar) {
        hubBar.addEventListener('click', function (e) {
            var btn = e.target.closest('.erpn-hub');
            if (btn) drawGraph(btn.getAttribute('data-hub'));
        });
    }

    /* Jump from the diagram, or from a card's "Connected to" chip, to that
       module's card — clearing any active filter first so the target is not
       hidden behind a suite pill or a search term. */
    function revealModule(key) {
        var card = document.getElementById('module-' + key);
        if (!card) return;

        if (search) search.value = '';
        activeSuite = 'all';
        if (pillBar) {
            pillBar.querySelectorAll('.erpn-pill').forEach(function (p) {
                var isAll = p.getAttribute('data-suite') === 'all';
                p.classList.toggle('is-active', isAll);
                p.setAttribute('aria-selected', isAll ? 'true' : 'false');
            });
        }
        applyFilter();

        card.classList.add('is-open');
        var head = card.querySelector('.erpn-mod-head');
        if (head) head.setAttribute('aria-expanded', 'true');
        card.scrollIntoView({ behavior: 'smooth', block: 'center' });
    }

    if (openBtn) {
        openBtn.addEventListener('click', function () { if (currentHub) revealModule(currentHub); });
    }

    document.addEventListener('click', function (e) {
        var chip = e.target.closest('.erpn-conn-chip');
        if (!chip) return;
        var key = chip.getAttribute('data-goto');
        revealModule(key);
        if (GRAPH[key]) drawGraph(key);
    });

    /* ?module=fees — open and reveal one module, and focus the diagram on it. */
    var focused = document.querySelector('.erpn-mod.is-open');
    if (focused) {
        focused.scrollIntoView({ block: 'center' });
        var fhead = focused.querySelector('.erpn-mod-head');
        if (fhead) fhead.setAttribute('aria-expanded', 'true');
    }

    var startHub = (focused && GRAPH[focused.getAttribute('data-module')])
        ? focused.getAttribute('data-module')
        : (hubBar && hubBar.querySelector('.erpn-hub')
            ? hubBar.querySelector('.erpn-hub').getAttribute('data-hub')
            : null);

    if (startHub) drawGraph(startHub);
})();
</script>
@endpush
