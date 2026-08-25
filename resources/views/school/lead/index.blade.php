@extends('adminlte::page')

@section('title', 'All Leads')

@php
    $stageBadge = function ($stage) {
        if (!$stage) return '<span class="text-muted">—</span>';
        $c = $stage->color ?: '#64748b';
        return '<span style="background:' . $c . '20;color:' . $c . ';font-size:.7rem;font-weight:600;padding:2px 9px;border-radius:20px;white-space:nowrap">' . e($stage->name) . '</span>';
    };
    // Toggle direction for a column vs. the current sort.
    $sortLink = function ($column, $label) use ($filters) {
        $active = ($filters['sort'] ?? 'created_at') === $column;
        $dir = ($active && ($filters['dir'] ?? 'desc') === 'asc') ? 'desc' : 'asc';
        $params = array_merge(request()->query(), ['sort' => $column, 'dir' => $dir]);
        $icon = $active ? ('fa-sort-' . (($filters['dir'] ?? 'desc') === 'asc' ? 'up' : 'down')) : 'fa-sort';
        return '<a href="' . route('school.leads.index', $params) . '" class="text-dark" style="text-decoration:none">' . e($label)
            . ' <i class="fas ' . $icon . '" style="font-size:.7rem;color:#94a3b8"></i></a>';
    };
@endphp

@section('content')
    @include('school.lead.partials.header', ['activeTab' => 'list'])
    @include('school.partials._alerts')

    <div class="d-flex justify-content-between align-items-center mb-3 flex-wrap" style="gap:10px">
        <h5 class="mb-0" style="font-weight:700"><i class="fas fa-list-ul mr-2" style="color:#4f46e5"></i> All Leads
            <span class="text-muted" style="font-weight:500;font-size:.9rem">({{ $leads->total() }})</span>
        </h5>
        <div class="d-flex" style="gap:8px">
            <a href="{{ route('school.leads.board') }}" class="btn tpl-btn-ghost btn-sm"><i class="fas fa-columns mr-1"></i> Board view</a>
            @can('lead.report.view')
                <a href="{{ route('school.leads.export', request()->query()) }}" class="btn tpl-btn-ghost btn-sm"><i class="fas fa-file-export mr-1"></i> Export</a>
            @endcan
            @can('lead.enquiry.manage')
                <a href="{{ route('school.leads.import.form') }}" class="btn tpl-btn-ghost btn-sm"><i class="fas fa-file-import mr-1"></i> Import</a>
                <button type="button" class="btn tpl-btn-primary btn-sm" data-toggle="modal" data-target="#newLeadModal"><i class="fas fa-plus mr-1"></i> New Lead</button>
            @endcan
        </div>
    </div>

    {{-- Filter bar --}}
    <div class="card tpl-card mb-3">
        <div class="card-body py-3">
            <form method="GET" action="{{ route('school.leads.index') }}">
                <input type="hidden" name="sort" value="{{ $filters['sort'] ?? '' }}">
                <input type="hidden" name="dir" value="{{ $filters['dir'] ?? '' }}">
                <div class="form-row align-items-end">
                    <div class="form-group col-md-3 mb-2">
                        <label class="small text-muted mb-1">Search</label>
                        <input type="text" name="q" value="{{ $filters['q'] ?? '' }}" class="form-control form-control-sm" placeholder="Name, parent, phone, email…">
                    </div>
                    <div class="form-group col-md-2 mb-2">
                        <label class="small text-muted mb-1">Stage</label>
                        <select name="stage_id" class="form-control form-control-sm">
                            <option value="">All stages</option>
                            @foreach($stages as $stage)<option value="{{ $stage->id }}" {{ (string)($filters['stage_id'] ?? '') === (string)$stage->id ? 'selected' : '' }}>{{ $stage->name }}</option>@endforeach
                        </select>
                    </div>
                    <div class="form-group col-md-2 mb-2">
                        <label class="small text-muted mb-1">Source</label>
                        <select name="source_id" class="form-control form-control-sm">
                            <option value="">All sources</option>
                            @foreach($sources as $source)<option value="{{ $source->id }}" {{ (string)($filters['source_id'] ?? '') === (string)$source->id ? 'selected' : '' }}>{{ $source->name }}</option>@endforeach
                        </select>
                    </div>
                    <div class="form-group col-md-2 mb-2">
                        <label class="small text-muted mb-1">Owner</label>
                        <select name="assigned_to" class="form-control form-control-sm">
                            <option value="">All owners</option>
                            <option value="unassigned" {{ ($filters['assigned_to'] ?? '') === 'unassigned' ? 'selected' : '' }}>— Unassigned —</option>
                            @foreach($staff as $member)<option value="{{ $member->id }}" {{ (string)($filters['assigned_to'] ?? '') === (string)$member->id ? 'selected' : '' }}>{{ optional($member->user)->name ?? 'Staff #' . $member->id }}</option>@endforeach
                        </select>
                    </div>
                    <div class="form-group col-md-2 mb-2">
                        <label class="small text-muted mb-1">Class</label>
                        <select name="school_class_id" class="form-control form-control-sm">
                            <option value="">All classes</option>
                            @foreach($classes as $class)<option value="{{ $class->id }}" {{ (string)($filters['school_class_id'] ?? '') === (string)$class->id ? 'selected' : '' }}>{{ $class->name }}</option>@endforeach
                        </select>
                    </div>
                    <div class="form-group col-md-2 mb-2">
                        <label class="small text-muted mb-1">Status</label>
                        <select name="converted" class="form-control form-control-sm">
                            <option value="">All</option>
                            <option value="no" {{ ($filters['converted'] ?? '') === 'no' ? 'selected' : '' }}>Open (not converted)</option>
                            <option value="yes" {{ ($filters['converted'] ?? '') === 'yes' ? 'selected' : '' }}>Converted</option>
                        </select>
                    </div>
                    <div class="form-group col-md-2 mb-2">
                        <label class="small text-muted mb-1">Application</label>
                        <select name="ready" class="form-control form-control-sm">
                            <option value="">All</option>
                            <option value="yes" {{ ($filters['ready'] ?? '') === 'yes' ? 'selected' : '' }}>Ready to admit</option>
                            <option value="no" {{ ($filters['ready'] ?? '') === 'no' ? 'selected' : '' }}>Incomplete</option>
                        </select>
                    </div>
                    <div class="form-group col-md-3 mb-2">
                        <button type="submit" class="btn tpl-btn-primary btn-sm"><i class="fas fa-filter mr-1"></i> Apply</button>
                        <a href="{{ route('school.leads.index') }}" class="btn tpl-btn-ghost btn-sm"><i class="fas fa-times mr-1"></i> Reset</a>
                    </div>
                </div>
            </form>
        </div>
    </div>

    {{-- Bulk actions toolbar (appears when rows are selected) --}}
    @can('lead.enquiry.manage')
    <form id="bulkForm" method="POST" action="{{ route('school.leads.bulk') }}">
        @csrf
        <input type="hidden" name="action" id="bulkAction">
        <div id="bulkBar" class="card tpl-card mb-2" style="display:none;border-left:4px solid #4f46e5">
            <div class="card-body py-2 d-flex flex-wrap align-items-center" style="gap:10px">
                <span style="font-weight:600;font-size:.85rem"><span id="bulkCount">0</span> selected</span>
                <div class="d-flex align-items-center" style="gap:4px">
                    <select name="assigned_to" class="form-control form-control-sm" style="width:auto;font-size:.8rem">
                        <option value="">Unassigned</option>
                        @foreach($staff as $member)<option value="{{ $member->id }}">{{ optional($member->user)->name ?? 'Staff #' . $member->id }}</option>@endforeach
                    </select>
                    <button type="button" class="btn tpl-btn-ghost btn-sm bulk-go" data-action="assign">Assign</button>
                </div>
                <div class="d-flex align-items-center" style="gap:4px">
                    <select name="stage_id" class="form-control form-control-sm" style="width:auto;font-size:.8rem">
                        <option value="">Move to stage…</option>
                        @foreach($stages as $stage)<option value="{{ $stage->id }}">{{ $stage->name }}</option>@endforeach
                    </select>
                    <button type="button" class="btn tpl-btn-ghost btn-sm bulk-go" data-action="stage">Move</button>
                </div>
                <button type="button" class="btn btn-outline-danger btn-sm bulk-go" data-action="delete"><i class="fas fa-trash mr-1"></i>Delete</button>
            </div>
        </div>
    </form>
    @endcan

    {{-- Table --}}
    <div class="card tpl-card">
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table tpl-table mb-0" style="width:100%">
                    <thead>
                        <tr>
                            @can('lead.enquiry.manage')<th style="width:34px"><input type="checkbox" id="checkAll"></th>@endcan
                            <th>{!! $sortLink('student_name', 'Lead') !!}</th>
                            <th>Class</th>
                            <th>Phone</th>
                            <th>Source</th>
                            <th>Stage</th>
                            <th>Owner</th>
                            <th class="text-center">Tasks</th>
                            <th class="text-center">Application</th>
                            <th>Status</th>
                            <th>{!! $sortLink('created_at', 'Added') !!}</th>
                            <th class="text-right">View</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($leads as $lead)
                            <tr>
                                @can('lead.enquiry.manage')<td><input type="checkbox" class="lead-check" value="{{ $lead->id }}"></td>@endcan
                                <td>
                                    <a href="{{ route('school.leads.show', $lead->id) }}" style="font-weight:600;color:#0f172a">{{ $lead->student_name ?: 'Unnamed lead' }}</a>
                                    @if($lead->parent_name)<div class="text-muted" style="font-size:.75rem">{{ $lead->parent_name }}</div>@endif
                                </td>
                                <td>{{ optional($lead->schoolClass)->name ?? $lead->class_name ?? '—' }}</td>
                                <td style="white-space:nowrap">{{ $lead->phone ?? '—' }}</td>
                                <td>{{ optional($lead->leadSource)->name ?? $lead->source ?? '—' }}</td>
                                <td>{!! $stageBadge($lead->pipelineStage) !!}</td>
                                <td>
                                    @can('lead.enquiry.manage')
                                        <form action="{{ route('school.leads.assign', $lead->id) }}" method="POST">
                                            @csrf
                                            <select name="assigned_to" class="form-control form-control-sm" style="min-width:130px;font-size:.78rem" onchange="this.form.submit()">
                                                <option value="">— Unassigned —</option>
                                                @foreach($staff as $member)
                                                    <option value="{{ $member->id }}" {{ (int)$lead->assigned_to === (int)$member->id ? 'selected' : '' }}>{{ optional($member->user)->name ?? 'Staff #' . $member->id }}</option>
                                                @endforeach
                                            </select>
                                        </form>
                                    @else
                                        {{ optional(optional($lead->assignedStaff)->user)->name ?? '—' }}
                                    @endcan
                                </td>
                                <td class="text-center">
                                    @if($lead->open_tasks_count > 0)<span class="badge badge-warning">{{ $lead->open_tasks_count }}</span>@else<span class="text-muted">—</span>@endif
                                </td>
                                <td class="text-center">
                                    @php($pct = optional($lead->application)->completeness_pct)
                                    @if($pct === 100)
                                        <span style="background:#dcfce7;color:#15803d;font-size:.68rem;font-weight:600;padding:2px 9px;border-radius:20px" title="Ready to admit"><i class="fas fa-bolt mr-1"></i>Ready</span>
                                    @elseif($pct !== null)
                                        <span style="background:#fef3c7;color:#b45309;font-size:.68rem;font-weight:600;padding:2px 9px;border-radius:20px">{{ $pct }}%</span>
                                    @else
                                        <span class="text-muted">—</span>
                                    @endif
                                </td>
                                <td>
                                    @if($lead->converted_student_id)
                                        <span style="background:#dcfce7;color:#15803d;font-size:.68rem;font-weight:600;padding:2px 9px;border-radius:20px"><i class="fas fa-check mr-1"></i>Converted</span>
                                    @else
                                        <span style="background:#eff6ff;color:#1d4ed8;font-size:.68rem;font-weight:600;padding:2px 9px;border-radius:20px">Open</span>
                                    @endif
                                </td>
                                <td style="white-space:nowrap" class="text-muted">{{ optional($lead->created_at)->format('d M Y') ?? '—' }}</td>
                                <td class="text-right" style="white-space:nowrap">
                                    @if(!$lead->converted_student_id && auth()->user()->can('lead.convert'))
                                        <a href="{{ route('school.leads.convert.review', $lead->id) }}" class="btn btn-link btn-sm p-0 mr-2" title="Convert to student"><i class="fas fa-user-plus"></i></a>
                                    @endif
                                    <a href="{{ route('school.leads.show', $lead->id) }}" class="btn btn-link btn-sm p-0" title="Open lead"><i class="fas fa-external-link-alt"></i></a>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="12" class="text-center text-muted py-5" style="font-size:.9rem">
                                <i class="fas fa-inbox mr-1"></i> No leads match these filters.
                            </td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    @if($leads->hasPages())
        <div class="mt-3 d-flex justify-content-end">{{ $leads->links() }}</div>
    @endif

    @can('lead.enquiry.manage')
        @include('school.lead.partials.create-modal')
    @endcan
@stop

@section('js')
    @if($errors->any())
    <script>document.addEventListener('DOMContentLoaded', function () { if (window.jQuery) $('#newLeadModal').modal('show'); });</script>
    @endif
    @can('lead.enquiry.manage')
    <script>
    (function () {
        var checks = function () { return Array.prototype.slice.call(document.querySelectorAll('.lead-check')); };
        var checkAll = document.getElementById('checkAll');
        var bar = document.getElementById('bulkBar');
        var countEl = document.getElementById('bulkCount');

        function refresh() {
            var selected = checks().filter(function (c) { return c.checked; });
            countEl.textContent = selected.length;
            bar.style.display = selected.length ? 'block' : 'none';
            if (checkAll) {
                checkAll.checked = selected.length > 0 && selected.length === checks().length;
            }
        }

        if (checkAll) {
            checkAll.addEventListener('change', function () {
                checks().forEach(function (c) { c.checked = checkAll.checked; });
                refresh();
            });
        }
        checks().forEach(function (c) { c.addEventListener('change', refresh); });

        document.querySelectorAll('.bulk-go').forEach(function (btn) {
            btn.addEventListener('click', function () {
                var selected = checks().filter(function (c) { return c.checked; });
                if (!selected.length) { return; }
                var action = btn.dataset.action;
                if (action === 'delete' && !confirm('Delete ' + selected.length + ' selected lead(s)? Converted leads are skipped.')) { return; }

                var form = document.getElementById('bulkForm');
                form.querySelectorAll('input.bulk-id').forEach(function (n) { n.remove(); });
                selected.forEach(function (c) {
                    var h = document.createElement('input');
                    h.type = 'hidden'; h.name = 'ids[]'; h.value = c.value; h.className = 'bulk-id';
                    form.appendChild(h);
                });
                document.getElementById('bulkAction').value = action;
                form.submit();
            });
        });
    })();
    </script>
    @endcan
@stop
