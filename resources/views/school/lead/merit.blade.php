@extends('adminlte::page')

@section('title', 'Entrance Merit List')

@php
    $resultBadge = fn ($r) => match ($r) {
        'pass'     => ['#dcfce7', '#15803d'],
        'fail'     => ['#fee2e2', '#b91c1c'],
        'waitlist' => ['#fef3c7', '#b45309'],
        default    => ['#f1f5f9', '#64748b'],
    };
@endphp

@section('content')
    @include('school.lead.partials.header', ['activeTab' => ''])
    @include('school.partials._alerts')

    <div class="d-flex justify-content-between align-items-center mb-3 flex-wrap">
        <h5 style="font-weight:700" class="mb-2"><i class="fas fa-trophy mr-2" style="color:#f59e0b"></i> Entrance test merit list</h5>
        <form method="GET" action="{{ route('school.leads.merit') }}" class="form-inline">
            <select name="class_id" class="form-control form-control-sm mr-2" onchange="this.form.submit()">
                <option value="">All classes</option>
                @foreach($classes as $c)<option value="{{ $c->id }}" {{ (string)$classId === (string)$c->id ? 'selected' : '' }}>{{ $c->name }}</option>@endforeach
            </select>
            <noscript><button class="btn tpl-btn-primary btn-sm">Filter</button></noscript>
        </form>
    </div>

    <div class="card tpl-card">
        <div class="card-body p-0">
            <table class="table tpl-table mb-0" style="width:100%">
                <thead>
                    <tr>
                        <th class="tpl-td-num">Rank</th>
                        <th>Applicant</th>
                        <th>Class</th>
                        <th class="text-center">Marks</th>
                        <th class="text-center">%</th>
                        <th class="text-center">Result</th>
                        <th class="text-right">Lead</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($results as $i => $t)
                        @php($rb = $resultBadge($t->result))
                        <tr>
                            <td class="tpl-td-num">{{ $i + 1 }}</td>
                            <td>{{ optional($t->enquiry)->student_name ?? '—' }}</td>
                            <td>{{ optional(optional($t->enquiry)->schoolClass)->name ?? optional($t->enquiry)->class_name ?? '—' }}</td>
                            <td class="text-center">{{ $t->obtained_marks }}@if($t->max_marks)<span class="text-muted">/{{ $t->max_marks }}</span>@endif</td>
                            <td class="text-center">{{ $t->percentage !== null ? $t->percentage . '%' : '—' }}</td>
                            <td class="text-center"><span style="background:{{ $rb[0] }};color:{{ $rb[1] }};font-size:.68rem;font-weight:600;padding:2px 9px;border-radius:20px">{{ ucfirst($t->result) }}</span></td>
                            <td class="text-right">@if($t->enquiry)<a href="{{ route('school.leads.show', $t->enquiry->id) }}" class="btn btn-link btn-sm p-0"><i class="fas fa-external-link-alt"></i></a>@endif</td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="text-center text-muted py-4" style="font-size:.85rem">No entrance results recorded yet.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
@stop
