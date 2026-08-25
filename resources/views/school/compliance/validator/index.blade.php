@extends('adminlte::page')

@section('title', 'Data Validator')

@section('content_header')
@stop

@section('content')
    @include('school.compliance._styles')
    @include('school.partials._alerts')

    @php($baseParams = array_filter([
        'owner_type' => $ownerType,
        'severity'   => $severity,
        'rule'       => $ruleKey,
        'q'          => $search,
        'view'       => $showWaived ? 'waived' : null,
    ]))

    <div class="d-flex flex-wrap align-items-center justify-content-between tpl-page-head">
        <div>
            <h3 class="mb-0"><i class="fas fa-check-double mr-2"></i>Data Validator</h3>
            <small class="text-muted">Catches missing/duplicate APAAR, invalid Aadhaar checksum, DOB/age, IFSC and category issues before you file.</small>
        </div>
        <div class="tpl-head-actions">
            @if($results->total() > 0)
                <a href="{{ route('school.compliance.validator.export', $baseParams) }}" class="btn tpl-btn-ghost">
                    <i class="fas fa-file-csv mr-1"></i> Export worklist
                </a>
            @endif
            <form method="POST" action="{{ route('school.compliance.validator.run') }}" class="mb-0 d-inline">
                @csrf
                <input type="hidden" name="owner_type" value="{{ $ownerType }}">
                <button class="btn tpl-btn-primary"><i class="fas fa-play mr-1"></i> Run validation</button>
            </form>
        </div>
    </div>

    {{-- Owner tabs --}}
    <div class="tpl-toolbar mb-3">
        <a class="tpl-pill {{ $ownerType === 'student' ? 'active' : '' }}" href="{{ route('school.compliance.validator.index', ['owner_type' => 'student']) }}">Students</a>
        <a class="tpl-pill {{ $ownerType === 'staff' ? 'active' : '' }}" href="{{ route('school.compliance.validator.index', ['owner_type' => 'staff']) }}">Staff</a>
    </div>

    {{-- Summary tiles double as severity filters --}}
    <div class="cmp-stat-row mb-3">
        @foreach([
            ['error',   'Open errors',   'fa-times-circle',       'is-red',   'cmp-tone-bad'],
            ['warning', 'Open warnings', 'fa-exclamation-circle', 'is-amber', 'cmp-tone-warn'],
        ] as [$sev, $label, $icon, $tone, $toneText])
            <a class="tpl-card no-hover cmp-stat-card {{ !$showWaived && $severity === $sev ? 'is-selected' : '' }}"
               href="{{ route('school.compliance.validator.index', array_filter(['owner_type' => $ownerType, 'rule' => $ruleKey, 'q' => $search, 'severity' => $severity === $sev && !$showWaived ? null : $sev])) }}">
                <div class="tpl-card-body cmp-stat">
                    <span class="tpl-ico {{ $tone }}"><i class="fas {{ $icon }}"></i></span>
                    <div>
                        <div class="cmp-stat-num {{ $toneText }}">{{ $counts[$sev] }}</div>
                        <div class="cmp-stat-lbl">{{ $label }}</div>
                    </div>
                </div>
            </a>
        @endforeach

        <a class="tpl-card no-hover cmp-stat-card {{ $showWaived ? 'is-selected' : '' }}"
           href="{{ route('school.compliance.validator.index', $showWaived ? ['owner_type' => $ownerType] : ['owner_type' => $ownerType, 'view' => 'waived']) }}">
            <div class="tpl-card-body cmp-stat">
                <span class="tpl-ico is-muted"><i class="fas fa-user-shield"></i></span>
                <div>
                    <div class="cmp-stat-num">{{ $counts['waived'] }}</div>
                    <div class="cmp-stat-lbl">Accepted exceptions</div>
                </div>
            </div>
        </a>

        <div class="tpl-card no-hover"><div class="tpl-card-body">
            <div class="tpl-card-meta">
                @if($lastRun)
                    Last run {{ $lastRun->ran_at?->diffForHumans() }} over {{ number_format($lastRun->records_checked) }} record(s){{ $lastRun->runBy?->name ? ' by ' . $lastRun->runBy->name : '' }}.
                @else
                    <span class="cmp-tone-warn"><i class="fas fa-exclamation-circle mr-1"></i>Never run — nothing has been checked yet.</span>
                @endif
                <br>Active checks: {{ collect($activeRules)->map->label()->implode(', ') ?: 'none (install a pack)' }}.
            </div>
        </div></div>
    </div>

    @if($showWaived)
        <div class="tpl-banner mb-3">
            <i class="fas fa-user-shield mr-1"></i>
            These findings were accepted as legitimate exceptions. They no longer count toward your readiness score,
            but they stay listed here so nothing is silently hidden.
        </div>
    @endif

    {{-- Rule filter chips: work one check at a time --}}
    @if($byRule->isNotEmpty())
        <div class="tpl-toolbar mb-3">
            <a class="tpl-pill {{ $ruleKey === null ? 'active' : '' }}"
               href="{{ route('school.compliance.validator.index', array_filter(['owner_type' => $ownerType, 'severity' => $severity, 'q' => $search, 'view' => $showWaived ? 'waived' : null])) }}">
                All checks ({{ $byRule->sum() }})
            </a>
            @foreach($byRule as $key => $count)
                <a class="tpl-pill {{ $ruleKey === $key ? 'active' : '' }}"
                   href="{{ route('school.compliance.validator.index', array_filter(['owner_type' => $ownerType, 'severity' => $severity, 'q' => $search, 'view' => $showWaived ? 'waived' : null, 'rule' => $ruleKey === $key ? null : $key])) }}">
                    {{ $ruleLabels[$key] ?? $key }} ({{ $count }})
                </a>
            @endforeach
        </div>
    @endif

    {{-- Search --}}
    <form method="GET" class="tpl-form mb-3">
        @foreach(array_diff_key($baseParams, ['q' => null]) as $k => $v)
            <input type="hidden" name="{{ $k }}" value="{{ $v }}">
        @endforeach
        <div class="d-flex flex-wrap align-items-end" style="gap:.6rem;">
            <div style="flex:1 1 240px;max-width:340px;">
                <label class="small mb-1">Find a {{ $ownerType }}</label>
                <input type="text" name="q" class="form-control" placeholder="Name or admission no…" value="{{ $search }}">
            </div>
            <div>
                <button class="btn tpl-btn-primary"><i class="fas fa-search mr-1"></i> Search</button>
                @if($search || $severity || $ruleKey)
                    <a href="{{ route('school.compliance.validator.index', array_filter(['owner_type' => $ownerType, 'view' => $showWaived ? 'waived' : null])) }}" class="btn tpl-btn-ghost"><i class="fas fa-times mr-1"></i> Clear</a>
                @endif
            </div>
        </div>
    </form>

    <div class="tpl-card no-hover">
        <div class="tpl-card-head">
            <h5 class="tpl-card-title"><i class="fas fa-tasks"></i> {{ $showWaived ? 'Accepted exceptions' : 'Findings' }}</h5>
            <span class="text-muted" style="font-size:12px;">{{ $results->total() }} finding(s)</span>
        </div>
        <div class="table-responsive">
            <table class="table tpl-table mb-0">
                <thead>
                    <tr>
                        <th>{{ ucfirst($ownerType) }}</th>
                        <th style="width:100px">Severity</th>
                        <th>Check</th>
                        <th>Issue</th>
                        <th class="text-right" style="width:190px">Action</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($results as $r)
                        <tr>
                            <td>{{ $r->record_label ?? ('#' . $r->record_id) }}</td>
                            <td><span class="tpl-chip {{ $r->severity === 'error' ? 'is-red' : 'is-amber' }}">{{ ucfirst($r->severity) }}</span></td>
                            <td>{{ $ruleLabels[$r->rule_key] ?? \Illuminate\Support\Str::headline($r->rule_key) }}</td>
                            <td>{{ $r->message }}</td>
                            <td class="text-right text-nowrap">
                                <a href="{{ route('school.compliance.records.edit', [$ownerType, $r->record_id]) }}" class="btn tpl-btn-ghost btn-sm">Fix</a>
                                @if($showWaived)
                                    <form method="POST" action="{{ route('school.compliance.validator.unwaive') }}" class="d-inline"
                                          onsubmit="return confirm('Reopen this finding?');">
                                        @csrf
                                        <input type="hidden" name="result_id" value="{{ $r->id }}">
                                        <button class="btn tpl-btn-ghost btn-sm">Reopen</button>
                                    </form>
                                @else
                                    <button type="button" class="btn tpl-btn-ghost btn-sm cmp-waive-btn"
                                            data-result-id="{{ $r->id }}"
                                            data-record="{{ $r->record_label ?? ('#' . $r->record_id) }}"
                                            data-issue="{{ $r->message }}">Accept</button>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5">
                            <div class="tpl-empty">
                                <div class="tpl-empty-ico"><i class="fas {{ $lastRun ? 'fa-check-circle' : 'fa-play' }}"></i></div>
                                @if(!$lastRun)
                                    <div class="tpl-empty-title">Run validation to see results.</div>
                                    <div class="tpl-empty-sub">Nothing has been checked yet — this is not the same as being clean.</div>
                                @elseif($severity || $ruleKey || $search)
                                    <div class="tpl-empty-title">No findings match these filters.</div>
                                    <div class="tpl-empty-sub"><a href="{{ route('school.compliance.validator.index', ['owner_type' => $ownerType]) }}">Clear the filters</a> to see everything.</div>
                                @else
                                    <div class="tpl-empty-title">No issues — this data is clean.</div>
                                    <div class="tpl-empty-sub">Last checked {{ $lastRun->ran_at?->diffForHumans() }}.</div>
                                @endif
                            </div>
                        </td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="mt-3">{{ $results->links() }}</div>

    {{-- Accept-with-reason modal --}}
    <div class="modal fade" id="cmpWaiveModal" tabindex="-1" role="dialog" aria-labelledby="cmpWaiveTitle" aria-hidden="true">
        <div class="modal-dialog" role="document">
            <form method="POST" action="{{ route('school.compliance.validator.waive') }}" class="modal-content tpl-form">
                @csrf
                <input type="hidden" name="result_id" id="cmpWaiveResultId">
                <div class="modal-header">
                    <h5 class="modal-title" id="cmpWaiveTitle"><i class="fas fa-user-shield mr-2"></i>Accept as exception</h5>
                    <button type="button" class="close" data-dismiss="modal" aria-label="Close"><span aria-hidden="true">&times;</span></button>
                </div>
                <div class="modal-body">
                    <div class="tpl-banner mb-3">
                        <div><strong id="cmpWaiveRecord"></strong></div>
                        <div class="tpl-card-meta" id="cmpWaiveIssue"></div>
                    </div>
                    <div class="form-group">
                        <label>Why is this acceptable? <span class="text-danger">*</span></label>
                        <textarea name="reason" class="form-control" rows="3" maxlength="500" required
                                  placeholder="e.g. Student is a foreign national with no Aadhaar; exemption letter on file."></textarea>
                        <small class="tpl-card-meta d-block mt-1">Recorded against your name — an inspector can see who accepted what and why.</small>
                    </div>
                    <div class="form-group">
                        <label>Review again on <span class="text-muted">(optional)</span></label>
                        <input type="date" name="expires_on" class="form-control">
                        <small class="tpl-card-meta d-block mt-1">After this date the finding reopens automatically.</small>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn tpl-btn-ghost" data-dismiss="modal">Cancel</button>
                    <button class="btn tpl-btn-primary">Accept exception</button>
                </div>
            </form>
        </div>
    </div>
@stop

@section('js')
<script>
document.addEventListener('click', function (e) {
    var btn = e.target.closest('.cmp-waive-btn');
    if (!btn) return;

    document.getElementById('cmpWaiveResultId').value = btn.dataset.resultId;
    document.getElementById('cmpWaiveRecord').textContent = btn.dataset.record || '';
    document.getElementById('cmpWaiveIssue').textContent = btn.dataset.issue || '';
    $('#cmpWaiveModal').modal('show');
});
</script>
@stop
