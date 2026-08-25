@extends('adminlte::page')

@section('title', 'Compliance Data Records')

@section('content')
    @include('school.compliance._styles')
    @include('school.partials._alerts')

    <div class="d-flex flex-wrap align-items-center justify-content-between tpl-page-head">
        <div>
            <h3 class="mb-0"><i class="fas fa-user-check mr-2"></i>Compliance Data Records</h3>
            <small class="text-muted">Capture pack fields (APAAR, CWSN, TET …) on each student and staff record.</small>
        </div>
        <div class="tpl-head-actions">
            <a href="{{ route('school.compliance.records.grid', request()->query() + ['owner_type' => $ownerType]) }}" class="btn tpl-btn-primary">
                <i class="fas fa-table mr-1"></i> Bulk entry
            </a>
        </div>
    </div>

    {{-- Owner + view tabs --}}
    <div class="d-flex flex-wrap align-items-center mb-3" style="gap:1rem;">
        <div class="tpl-toolbar mb-0">
            <a class="tpl-pill {{ $ownerType === 'student' ? 'active' : '' }}" href="{{ route('school.compliance.records.index', ['owner_type' => 'student']) }}">Students</a>
            <a class="tpl-pill {{ $ownerType === 'staff' ? 'active' : '' }}" href="{{ route('school.compliance.records.index', ['owner_type' => 'staff']) }}">Staff</a>
        </div>
        <div class="tpl-toolbar mb-0">
            <a class="tpl-pill active" href="{{ route('school.compliance.records.index', request()->query() + ['owner_type' => $ownerType]) }}"><i class="fas fa-list mr-1"></i>List</a>
            <a class="tpl-pill" href="{{ route('school.compliance.records.grid', request()->query() + ['owner_type' => $ownerType]) }}"><i class="fas fa-table mr-1"></i>Grid</a>
        </div>
    </div>

    @if($scopeNote)
        <div class="tpl-banner mb-3"><i class="fas fa-info-circle mr-1"></i>{{ $scopeNote }}</div>
    @endif

    @if($activeCount === 0)
        <div class="tpl-card no-hover"><div class="tpl-empty">
            <div class="tpl-empty-ico"><i class="fas fa-sliders-h"></i></div>
            <div class="tpl-empty-title">No compliance fields active for {{ $ownerType }}</div>
            <div class="tpl-empty-sub"><a href="{{ route('school.compliance.packs.index') }}">Install a pack</a> or enable fields in <a href="{{ route('school.compliance.fields.index', ['applies_to' => $ownerType]) }}">Field Settings</a>.</div>
        </div></div>
    @else
        {{-- Filters --}}
        <form method="GET" class="tpl-form mb-3">
            <input type="hidden" name="owner_type" value="{{ $ownerType }}">
            <div class="d-flex flex-wrap align-items-end" style="gap:.6rem;">
                <div style="flex:1 1 240px;max-width:320px;">
                    <label class="small mb-1">Search</label>
                    <input type="text" name="q" class="form-control" placeholder="{{ $ownerType === 'student' ? 'Name or admission no…' : 'Name or employee code…' }}" value="{{ $search }}">
                </div>

                @if($ownerType === 'student')
                    <div style="flex:0 0 190px;">
                        <label class="small mb-1">Class</label>
                        <select name="class_id" class="form-control" onchange="this.form.submit()">
                            <option value="">All classes</option>
                            @foreach($classes as $c)
                                <option value="{{ $c->id }}" @selected($classId === $c->id)>{{ $c->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div style="flex:0 0 190px;">
                        <label class="small mb-1">Section</label>
                        <select name="section_id" class="form-control">
                            <option value="">All sections</option>
                            @foreach($sections as $s)
                                <option value="{{ $s->id }}" @selected($sectionId === $s->id)>{{ $s->name }}</option>
                            @endforeach
                        </select>
                    </div>
                @endif

                <div>
                    <button class="btn tpl-btn-primary"><i class="fas fa-filter mr-1"></i> Filter</button>
                    @if($search || $classId || $sectionId)
                        <a href="{{ route('school.compliance.records.index', ['owner_type' => $ownerType]) }}" class="btn tpl-btn-ghost"><i class="fas fa-times mr-1"></i> Clear</a>
                    @endif
                </div>
            </div>
        </form>

        <div class="tpl-card no-hover">
            <div class="tpl-card-head">
                <h5 class="tpl-card-title"><i class="fas fa-table"></i> {{ $ownerType === 'student' ? 'Students' : 'Staff' }}</h5>
                <span class="text-muted" style="font-size:12px;">{{ $records->total() }} record(s)</span>
            </div>
            <div class="table-responsive">
                <table class="table tpl-table mb-0">
                    <thead>
                        <tr>
                            <th>{{ $ownerType === 'student' ? 'Student' : 'Staff' }}</th>
                            <th>{{ $ownerType === 'student' ? 'Admission No' : 'Employee Code' }}</th>
                            @if($ownerType === 'student')<th>Class / Section</th>@endif
                            <th style="width:26%">Completeness</th>
                            <th class="text-right">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($records as $rec)
                            @php($c = $completeness[$rec->id] ?? ['filled' => 0, 'total' => $activeCount])
                            @php($pct = $c['total'] > 0 ? (int) round($c['filled'] / $c['total'] * 100) : 0)
                            <tr>
                                <td>{{ $ownerType === 'student' ? trim($rec->first_name . ' ' . $rec->last_name) : (optional($rec->user)->name ?? ('Staff #' . $rec->id)) }}</td>
                                <td>{{ $ownerType === 'student' ? $rec->admission_no : ($rec->employee_code ?: '—') }}</td>
                                @if($ownerType === 'student')
                                    <td>
                                        <span class="text-muted">{{ $classMap[$rec->enrollment_class_id] ?? '—' }}</span>
                                        @if($rec->enrollment_section_id)<span class="text-muted"> / {{ $sectionMap[$rec->enrollment_section_id] ?? '' }}</span>@endif
                                    </td>
                                @endif
                                <td>
                                    @include('school.compliance.components.meter', [
                                        'percent' => $pct,
                                        'caption' => $c['filled'] . '/' . $c['total'],
                                    ])
                                </td>
                                <td class="text-right">
                                    <a href="{{ route('school.compliance.records.edit', [$ownerType, $rec->id]) }}" class="btn tpl-btn-ghost btn-sm"><i class="fas fa-pen mr-1"></i>Edit</a>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="{{ $ownerType === 'student' ? 5 : 4 }}"><div class="tpl-empty"><div class="tpl-empty-title">No records found.</div></div></td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <div class="mt-3">{{ $records->links() }}</div>
    @endif
@stop
