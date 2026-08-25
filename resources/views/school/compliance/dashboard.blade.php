@extends('adminlte::page')

@section('title', 'Compliance & Governance')

@section('content_header')
@stop

@section('content')
    @include('school.compliance._styles')
    <div class="cmp-page">
    @include('school.partials._alerts')

    <div class="d-flex flex-wrap align-items-center justify-content-between tpl-page-head">
        <div>
            <h3 class="mb-0"><i class="fas fa-shield-alt mr-2" style="color:var(--tpl-primary)"></i>Compliance &amp; Governance</h3>
            <small class="text-muted">Inspection-readiness, statutory documents and government reporting — one place.</small>
        </div>
        <div class="tpl-head-actions">
            <a href="{{ route('school.compliance.guide') }}" class="btn tpl-btn-ghost">
                <i class="fas fa-question-circle mr-1"></i> Why this module?
            </a>
            <a href="{{ route('school.compliance.packs.index') }}" class="btn tpl-btn-primary">
                <i class="fas fa-box-open mr-1"></i> Manage Compliance Packs
            </a>
        </div>
    </div>

    {{-- THE HEADLINE: what to do next, ranked. Scores are context below it. --}}
    @php($sevMeta = [
        'critical' => ['is-red',   'fa-exclamation-triangle', 'Critical'],
        'high'     => ['is-amber', 'fa-exclamation-circle',   'High'],
        'medium'   => ['is-blue',  'fa-info-circle',          'Medium'],
        'low'      => ['is-muted', 'fa-circle',               'Low'],
    ])
    <div class="tpl-card no-hover mb-4">
        <div class="tpl-card-head">
            <h5 class="tpl-card-title"><i class="fas fa-bolt"></i> What to do next</h5>
            <span class="text-muted" style="font-size:12px;">
                @if(count($queue))
                    {{ count($queue) }} open item(s)
                @endif
                <a href="{{ route('school.compliance.dashboard', ['refresh' => 1]) }}" class="ml-2" title="Recalculate now">
                    <i class="fas fa-sync-alt"></i>
                </a>
            </span>
        </div>
        <div class="tpl-card-body">
            @forelse(array_slice($queue, 0, 8) as $task)
                @php([$chip, $icon, $sevLabel] = $sevMeta[$task['severity']] ?? $sevMeta['low'])
                <div class="cmp-task">
                    <span class="tpl-ico {{ $chip }}"><i class="fas {{ $task['icon'] }}"></i></span>
                    <div class="cmp-task-body">
                        <div class="cmp-task-title">{{ $task['title'] }}</div>
                        <div class="cmp-task-sub">
                            <span class="tpl-chip {{ $chip }}">{{ $sevLabel }}</span>
                            @if($task['due'])
                                @php($dueDate = \Carbon\Carbon::parse($task['due']))
                                @php($daysLeft = (int) \Carbon\Carbon::today()->diffInDays($dueDate, false))
                                <span class="tpl-chip {{ $daysLeft < 0 ? 'is-red' : ($daysLeft <= 30 ? 'is-amber' : 'is-muted') }}">
                                    {{ $daysLeft < 0 ? abs($daysLeft) . 'd overdue' : ($daysLeft === 0 ? 'Due today' : 'Due in ' . $daysLeft . 'd') }}
                                </span>
                            @endif
                            {{ $task['detail'] }}
                        </div>
                    </div>
                    <div class="cmp-task-act">
                        <a href="{{ $task['url'] }}" class="btn tpl-btn-ghost btn-sm">{{ $task['cta'] }} <i class="fas fa-arrow-right ml-1"></i></a>
                    </div>
                </div>
            @empty
                <div class="tpl-empty">
                    <div class="tpl-empty-ico"><i class="fas fa-check-circle"></i></div>
                    <div class="tpl-empty-title">Nothing outstanding</div>
                    <div class="tpl-empty-sub">
                        No expired documents, no validation errors and no major data gaps.
                        @unless($validatorRun) Note the validator has not been run yet — run it to be sure. @endunless
                    </div>
                </div>
            @endforelse

            @if(count($queue) > 8)
                <div class="tpl-card-meta mt-2">…and {{ count($queue) - 8 }} more lower-priority item(s).</div>
            @endif
        </div>
    </div>

    {{-- Readiness scores --}}
    @if($readiness)
        <div class="cmp-kpi-row">
            @foreach(['udise' => ['UDISE Ready','fa-graduation-cap'], 'cbse' => ['CBSE Ready','fa-landmark'], 'health' => ['School Health','fa-heartbeat']] as $key => [$title, $icon])
                @php($sc = $readiness['scores'][$key])
                @include('school.compliance.components.ring', [
                    'percent' => ($sc['available'] ?? false) ? $sc['percent'] : null,
                    'title'   => $title,
                    'icon'    => $icon,
                    'unavailableNote' => $key === 'cbse' ? 'Install the CBSE pack' : 'Not enough data',
                ])
            @endforeach

            {{-- Risk — a tile variant, not a card with its own styling cancelled out. --}}
            @php($risk = $readiness['risk'])
            <div class="cmp-tint is-{{ $risk['level'] }}">
                <div class="tpl-card-meta text-uppercase mb-1">Risk</div>
                <div class="cmp-tint-head cmp-tone-{{ \App\Support\ComplianceTone::forRisk($risk['level']) }}">
                    <i class="fas fa-shield-alt mr-1"></i>{{ ucfirst($risk['level']) }}
                </div>
                @forelse(array_slice($risk['items'], 0, 3) as $item)
                    <div class="cmp-tint-item">• {{ $item['label'] }}</div>
                @empty
                    <div class="cmp-tint-item cmp-tone-good">No risks detected.</div>
                @endforelse
            </div>
        </div>

        {{-- Score breakdown --}}
        <div class="tpl-card no-hover mb-4">
            <div class="tpl-card-head">
                <h5 class="tpl-card-title"><i class="fas fa-calculator"></i> How UDISE readiness is calculated</h5>
            </div>
            <div class="tpl-card-body">
                <div class="row">
                    @foreach(($readiness['scores']['udise']['components'] ?? []) as $comp)
                        <div class="col-md-4 mb-3">
                            <div class="d-flex justify-content-between mb-1">
                                <span style="font-weight:600;">{{ $comp['label'] }}</span>
                                <span class="cmp-tone-{{ \App\Support\ComplianceTone::for($comp['percent']) }}" style="font-weight:700;">{{ $comp['percent'] }}%</span>
                            </div>
                            @include('school.compliance.components.meter', ['percent' => $comp['percent'], 'bare' => true, 'size' => 'sm'])
                            <div class="tpl-card-meta mt-1">{{ $comp['detail'] }}</div>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>
    @endif

    @if(empty($installed))
        <div class="tpl-card no-hover">
            <div class="tpl-empty">
                <div class="tpl-empty-ico"><i class="fas fa-box-open"></i></div>
                <div class="tpl-empty-title">No Compliance Pack installed yet</div>
                <div class="tpl-empty-sub">Install a country/board pack (India — CBSE/State, Kenya — CBC/NEMIS, or Generic) to light up the right statutory fields, documents and government reports for your school.</div>
                <a href="{{ route('school.compliance.packs.index') }}" class="btn tpl-btn-primary mt-3"><i class="fas fa-plus mr-1"></i> Choose a Pack</a>
            </div>
        </div>
    @else
        {{-- Installed packs --}}
        <div class="tpl-card no-hover mb-4">
            <div class="tpl-card-head">
                <h5 class="tpl-card-title"><i class="fas fa-box-open"></i> Installed Packs</h5>
            </div>
            <div class="tpl-card-body">
                <div class="tpl-grid-cards">
                    @foreach($installed as $pack)
                        <div class="tpl-card no-hover">
                            <div class="tpl-card-body">
                                <div class="d-flex align-items-center mb-2">
                                    <span class="tpl-ico {{ $primary && $primary->key() === $pack->key() ? 'is-green' : 'is-blue' }} mr-2"><i class="{{ $pack->icon() }}"></i></span>
                                    <strong>{{ $pack->label() }}</strong>
                                    @if($primary && $primary->key() === $pack->key())
                                        <span class="tpl-chip is-green ml-auto">Primary</span>
                                    @endif
                                </div>
                                <div class="tpl-card-meta">{{ $pack->description() }}</div>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>

        {{-- Active field counts --}}
        <div class="cmp-stat-row mb-3">
            @foreach([['student','Student fields','fa-user-graduate','is-blue'], ['staff','Staff fields','fa-chalkboard-teacher','is-violet'], ['school','School fields','fa-school','is-green'], ['__packs','Available packs','fa-box-open','is-amber']] as [$k,$label,$icon,$tone2])
                <div class="tpl-card no-hover"><div class="tpl-card-body cmp-stat">
                    <span class="tpl-ico {{ $tone2 }}"><i class="fas {{ $icon }}"></i></span>
                    <div>
                        <div class="cmp-stat-num">{{ $k === '__packs' ? $availableCount : $counts[$k] }}</div>
                        <div class="cmp-stat-lbl">{{ $label }}</div>
                    </div>
                </div></div>
            @endforeach
        </div>

        {{-- Validation snapshot + quick actions --}}
        <div class="row">
            <div class="col-md-6 mb-3">
                <div class="tpl-card no-hover h-100">
                    <div class="tpl-card-head"><h5 class="tpl-card-title"><i class="fas fa-check-double"></i> Data Validation</h5></div>
                    <div class="tpl-card-body d-flex align-items-center">
                        <div class="cmp-stat mr-4">
                            <span class="tpl-ico is-red"><i class="fas fa-times-circle"></i></span>
                            <div><div class="cmp-stat-num cmp-tone-bad">{{ $validation['errors'] }}</div><div class="cmp-stat-lbl">Errors</div></div>
                        </div>
                        <div class="cmp-stat">
                            <span class="tpl-ico is-amber"><i class="fas fa-exclamation-circle"></i></span>
                            <div><div class="cmp-stat-num cmp-tone-warn">{{ $validation['warnings'] }}</div><div class="cmp-stat-lbl">Warnings</div></div>
                        </div>
                        <a href="{{ route('school.compliance.validator.index') }}" class="btn tpl-btn-ghost ml-auto"><i class="fas fa-check-double mr-1"></i> Open Validator</a>
                    </div>
                </div>
            </div>
            <div class="col-md-6 mb-3">
                <div class="tpl-card no-hover h-100">
                    <div class="tpl-card-head"><h5 class="tpl-card-title"><i class="fas fa-bolt"></i> Quick Actions</h5></div>
                    <div class="tpl-card-body">
                        <div class="d-flex flex-wrap" style="gap:.5rem;">
                            <a href="{{ route('school.compliance.profile.edit') }}" class="btn tpl-btn-ghost"><i class="fas fa-school mr-1"></i>School Profile</a>
                            <a href="{{ route('school.compliance.checklist') }}" class="btn tpl-btn-ghost"><i class="fas fa-clipboard-check mr-1"></i>Checklist</a>
                            <a href="{{ route('school.compliance.records.index') }}" class="btn tpl-btn-ghost"><i class="fas fa-user-check mr-1"></i>Data Records</a>
                            <a href="{{ route('school.compliance.reports.index') }}" class="btn tpl-btn-ghost"><i class="fas fa-file-export mr-1"></i>Government Reports</a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    @endif
    </div>
@stop
