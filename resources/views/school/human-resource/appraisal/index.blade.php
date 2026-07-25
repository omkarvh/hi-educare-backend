@extends('adminlte::page')
@section('title', 'Appraisals')

@section('content_header')@stop

@section('content')
@include('school.human-resource.partials.header', ['activeTab' => 'appraisals'])
@include('school.partials._alerts')

@php
    $statusChip = ['pending' => 'is-muted', 'self_review' => 'is-blue', 'in_review' => 'is-amber', 'completed' => 'is-indigo', 'acknowledged' => 'is-green'];
@endphp

<div class="row">
    <div class="col-lg-8">
        <div class="tpl-card">
            <div class="tpl-card-head">
                <div class="tpl-card-title"><i class="fas fa-star-half-alt"></i> Appraisals</div>
                <form method="GET" class="form-inline">
                    <select name="cycle_id" class="form-control form-control-sm" onchange="this.form.submit()">
                        @foreach($cycles as $cycle)
                        <option value="{{ $cycle->id }}" {{ $selectedCycleId == $cycle->id ? 'selected' : '' }}>{{ $cycle->name }}</option>
                        @endforeach
                    </select>
                </form>
            </div>
            <div class="tpl-card-body">
                @if($appraisals->isEmpty())
                    <div class="tpl-empty">
                <div class="tpl-empty-ico"><i class="fas fa-star-half-alt"></i></div>
                <div class="tpl-empty-title">No appraisals in this cycle yet — generate them on the right.</div>
                    </div>
                @else
                <table class="table tpl-table tpl-table-stack" style="width:100%">
                    <thead>
                        <tr>
                            <th>Staff</th>
                            <th>Reviewer</th>
                            <th class="text-center">Status</th>
                            <th class="text-center">Score</th>
                            <th class="text-center">Grade</th>
                            <th class="text-right">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($appraisals as $a)
                        <tr>
                            <td class="tpl-cell-primary" data-th="Staff">{{ optional($a->staff->user)->name ?? 'Unknown' }}<div class="text-muted small">{{ $a->staff->designation ?? '' }}</div></td>
                            <td data-th="Reviewer">{{ optional($a->reviewer)->name ?? '—' }}</td>
                            <td class="text-center" data-th="Status"><span class="tpl-chip {{ $statusChip[$a->status] ?? 'is-muted' }}">{{ $a->status_label }}</span></td>
                            <td class="text-center" data-th="Score">{{ !is_null($a->overall_score) ? $a->overall_score . '%' : '—' }}</td>
                            <td class="text-center" data-th="Grade">{{ $a->grade ?? '—' }}</td>
                            <td class="text-right tpl-cell-actions"><a href="{{ route('school.appraisals.show', $a) }}" class="btn btn-sm tpl-btn-primary"><i class="fas fa-pen mr-1"></i> Score</a></td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
                @endif
            </div>
        </div>
    </div>

    <div class="col-lg-4">
        @can('hr.appraisal.manage')
        <div class="tpl-card">
            <div class="tpl-card-head">
                <div class="tpl-card-title"><i class="fas fa-bolt"></i> Generate Appraisals</div>
            </div>
            <form action="{{ route('school.appraisals.generate') }}" method="POST">
                @csrf
                <div class="tpl-card-body tpl-form">
                    @if($activeCriteriaCount === 0)
                        <div class="tpl-banner is-warning mb-2"><i class="fas fa-exclamation-triangle mr-1"></i> No active criteria. Add some under <a href="{{ route('school.appraisal-criteria.index') }}">Criteria</a> first.</div>
                    @else
                        <p class="text-muted small">{{ $activeCriteriaCount }} active criteria will be snapshotted onto each appraisal.</p>
                    @endif
                    <div class="form-group">
                        <label>Cycle</label>
                        <select name="appraisal_cycle_id" class="form-control" required>
                            @foreach($cycles as $cycle)
                            <option value="{{ $cycle->id }}" {{ $selectedCycleId == $cycle->id ? 'selected' : '' }}>{{ $cycle->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Reviewer (optional)</label>
                        <select name="reviewer_id" class="form-control">
                            <option value="">— Assign later —</option>
                            @foreach($staffMembers as $s)
                                @if($s->user)
                                <option value="{{ $s->user->id }}">{{ $s->user->name }}</option>
                                @endif
                            @endforeach
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Staff to appraise</label>
                        <div style="max-height:260px; overflow-y:auto; border:1px solid var(--tpl-border); border-radius:var(--tpl-radius-sm); padding:8px;">
                            <label class="d-block small mb-1"><input type="checkbox" id="checkAll"> <strong>Select all</strong></label>
                            @foreach($staffMembers as $s)
                            <label class="d-block small mb-1"><input type="checkbox" class="staff-cb" name="staff_ids[]" value="{{ $s->id }}"> {{ optional($s->user)->name ?? 'Staff #'.$s->id }}</label>
                            @endforeach
                        </div>
                    </div>
                </div>
                <div class="tpl-card-foot">
                    <button type="submit" class="btn tpl-btn-primary" {{ $activeCriteriaCount === 0 ? 'disabled' : '' }}><i class="fas fa-bolt mr-1"></i> Generate</button>
                </div>
            </form>
        </div>
        @endcan
    </div>
</div>
@stop

@section('js')
<script>
    document.getElementById('checkAll')?.addEventListener('change', function () {
        document.querySelectorAll('.staff-cb').forEach(cb => cb.checked = this.checked);
    });
</script>
@stop
