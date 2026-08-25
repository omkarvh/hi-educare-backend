@extends('adminlte::page')

@section('title', 'TC & Exit')

@section('content_header')
    @include('school.student.partials.header', ['activeTab' => 'exits'])
@stop

@section('content')
@include('school.partials._alerts')

{{-- Inlined, not @push('css'): @stack('css') sits in <head> and is captured
     before the body renders, so a push from here silently vanishes. --}}
<style>
    .ex-stats { display: grid; grid-template-columns: repeat(4, 1fr); gap: 10px; }
    @media (max-width: 767.98px) { .ex-stats { grid-template-columns: repeat(2, 1fr); } }
    .ex-stat { border: 1px solid rgba(0,0,0,.08); border-radius: 8px; padding: 10px 14px; background: #fff; }
    .ex-stat-n { font-size: 1.5rem; font-weight: 700; line-height: 1.1; }
    .ex-stat-l { font-size: 12px; color: #6c757d; }
</style>

@php
    $tabs = [
        ['value' => 'pending',   'label' => 'Pending Exit', 'count' => $counts['pending']],
        ['value' => 'register',  'label' => 'TC Register',  'count' => $counts['register']],
        ['value' => 'exited',    'label' => 'Exited',       'count' => $counts['exited']],
        ['value' => 'suspended', 'label' => 'On Hold',      'count' => $counts['suspended']],
    ];

    $filters = $tab === 'register' ? [[
        'name' => 'exit_type',
        'label' => 'All exit types',
        'selected' => $exitType,
        'options' => collect(\App\Models\Student::EXIT_TYPES)->map(fn ($m) => $m['label'])->all(),
    ]] : [];
@endphp

<x-list.shell
    title="TC & Exit"
    :count="$students->total()"
    :tabs="$tabs"
    :active-tab="$tab"
    tab-param="tab"
    :filters="$filters"
    :search-value="$search"
    search-placeholder="Name, admission no. or TC no.…"
    :paginator="$students">

    <x-slot:actions>
        @if($tab === 'register' && $students->total())
            <a href="{{ route('school.student-exits.export', request()->query()) }}" class="btn btn-outline-secondary btn-sm">
                <i class="fas fa-file-csv mr-1"></i> Export CSV
            </a>
        @endif
    </x-slot:actions>

    <x-slot:desktop>
        @if($tab === 'register' && array_sum(array_column($breakdown, 'count')) > 0)
            {{-- Why students left THIS session. A raw total says nothing; the split
                 between "transferred out" and "struck off" is the number a head
                 actually acts on. --}}
            <div class="ex-stats mb-3">
                @foreach($breakdown as $row)
                    <div class="ex-stat">
                        <div class="ex-stat-n text-{{ $row['badge'] }}">{{ $row['count'] }}</div>
                        <div class="ex-stat-l">{{ $row['label'] }}</div>
                    </div>
                @endforeach
            </div>
        @endif

        @if($tab === 'pending')
            <div class="alert alert-info py-2">
                <i class="fas fa-info-circle mr-1"></i>
                A Transfer Certificate was printed for these students, but they are
                <strong>still on the active roll</strong>. Record the exit so they come off the
                roster and free a seat on your plan.
            </div>
        @endif

        <div class="table-responsive">
        <table class="table table-hover tpl-table">
            <thead>
                <tr>
                    <th>Adm No.</th>
                    <th>Student</th>
                    @if($tab === 'pending')
                        <th>Current {{ term('class') }}</th>
                        <th>Certificate printed</th>
                    @else
                        <th>Standing</th>
                        <th>Left on</th>
                        <th>Last {{ term('class') }}</th>
                        <th>TC No.</th>
                        <th>Recorded by</th>
                    @endif
                    <th class="text-right">Actions</th>
                </tr>
            </thead>
            <tbody>
            @forelse($students as $student)
                <tr>
                    <td>{{ $student->admission_no }}</td>
                    <td class="font-weight-bold">{{ $student->first_name }} {{ $student->last_name }}</td>

                    @if($tab === 'pending')
                        @php $doc = $pendingDocs[$student->id] ?? null; @endphp
                        <td>{{ optional(optional($student->currentSession)->schoolClass)->name ?: '—' }}</td>
                        <td>
                            @if($doc)
                                {{ $doc->created_at->format('d M Y') }}
                                <a href="{{ route('school.reports.system.generated-documents.download', $doc->id) }}"
                                   class="ml-1 small" title="Download the archived certificate">
                                    <i class="fas fa-file-pdf"></i>
                                </a>
                            @else
                                —
                            @endif
                        </td>
                    @else
                        <td>
                            @if($student->exit_type)
                                <span class="badge badge-{{ \App\Models\Student::EXIT_TYPES[$student->exit_type]['badge'] ?? 'secondary' }}">
                                    {{ \App\Models\Student::exitTypeLabel($student->exit_type) }}
                                </span>
                            @elseif($student->status === \App\Models\Student::STATUS_INACTIVE)
                                <span class="badge badge-warning">On hold</span>
                            @else
                                {{-- Left before the exit workflow existed: status only, no record. --}}
                                <span class="badge badge-light border">{{ ucfirst(str_replace('_', ' ', $student->status)) }}</span>
                            @endif
                        </td>
                        <td>{{ optional($student->leaving_date)->format('d M Y') ?: '—' }}</td>
                        <td>{{ optional($student->exitClass)->name ?: '—' }}</td>
                        <td>{{ $student->tc_number ?: '—' }}</td>
                        <td class="text-muted small">{{ optional($student->exitedBy)->name ?: '—' }}</td>
                    @endif

                    <td class="text-right text-nowrap">
                        @if($tab === 'pending')
                            @can('student.exit.manage')
                            <button type="button" class="btn btn-sm btn-outline-danger disable-btn"
                                    data-toggle="modal" data-target="#disableStudentModal"
                                    data-student-id="{{ $student->id }}">
                                <i class="fas fa-sign-out-alt mr-1"></i> Record Exit
                            </button>
                            @endcan
                        @elseif($student->hasExited())
                            @can('student.exit.manage')
                            <form action="{{ route('school.students.cancel-exit', $student->id) }}" method="POST" class="d-inline m-0"
                                  onsubmit="return confirm('Cancel this exit and put the student back on the active roll?');">
                                @csrf
                                <button type="submit" class="btn btn-sm btn-outline-secondary" title="Undo this exit">
                                    <i class="fas fa-undo mr-1"></i> Cancel Exit
                                </button>
                            </form>
                            @endcan
                        @else
                            <form action="{{ route('school.students.update-status', $student->id) }}" method="POST" class="d-inline m-0"
                                  onsubmit="return confirm('Re-enable this student?');">
                                @csrf
                                <input type="hidden" name="mode" value="reactivate">
                                <button type="submit" class="btn btn-sm btn-outline-secondary">
                                    <i class="fas fa-undo mr-1"></i> Re-Enable
                                </button>
                            </form>
                        @endif
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="8" class="text-center text-muted py-4">
                        @if($tab === 'pending')
                            <i class="fas fa-check-circle text-success mr-1"></i>
                            Nothing to reconcile — every printed certificate has a recorded exit.
                        @else
                            Nothing here yet.
                        @endif
                    </td>
                </tr>
            @endforelse
            </tbody>
        </table>
        </div>
    </x-slot:desktop>

    <x-slot:mobile>
        @forelse($students as $student)
            <div class="card mb-2">
                <div class="card-body py-2 px-3">
                    <div class="d-flex justify-content-between align-items-start">
                        <div>
                            <div class="font-weight-bold">{{ $student->first_name }} {{ $student->last_name }}</div>
                            <div class="small text-muted">{{ $student->admission_no }}</div>
                        </div>
                        @if($student->exit_type)
                            <span class="badge badge-{{ \App\Models\Student::EXIT_TYPES[$student->exit_type]['badge'] ?? 'secondary' }}">
                                {{ \App\Models\Student::exitTypeLabel($student->exit_type) }}
                            </span>
                        @endif
                    </div>
                    <div class="small mt-1">
                        @if($tab === 'pending')
                            @php $doc = $pendingDocs[$student->id] ?? null; @endphp
                            Certificate printed {{ $doc ? $doc->created_at->format('d M Y') : '—' }}
                        @else
                            Left {{ optional($student->leaving_date)->format('d M Y') ?: '—' }}
                            @if($student->tc_number) · TC {{ $student->tc_number }} @endif
                        @endif
                    </div>
                    <div class="mt-2">
                        @if($tab === 'pending')
                            @can('student.exit.manage')
                            <button type="button" class="btn btn-sm btn-outline-danger btn-block disable-btn"
                                    data-toggle="modal" data-target="#disableStudentModal"
                                    data-student-id="{{ $student->id }}">
                                <i class="fas fa-sign-out-alt mr-1"></i> Record Exit
                            </button>
                            @endcan
                        @endif
                    </div>
                </div>
            </div>
        @empty
            <p class="text-center text-muted py-4 mb-0">Nothing here yet.</p>
        @endforelse
    </x-slot:mobile>
</x-list.shell>

@include('school.student.partials._exit_modal')
@stop
