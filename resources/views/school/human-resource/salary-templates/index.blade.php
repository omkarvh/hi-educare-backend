@extends('adminlte::page')

@section('title', 'Salary Templates')

@section('content_header')@stop

@section('content')
    @include('school.human-resource.partials.header', ['activeTab' => 'salary-templates'])
    @include('school.partials._alerts')

    <div class="d-flex flex-wrap justify-content-end align-items-center mb-3" style="gap: 8px;">
        <a href="{{ route('school.salary-templates.create') }}" class="btn tpl-btn-primary">
            <i class="fas fa-plus mr-1"></i> Create Salary Template
        </a>
    </div>

    <div class="tpl-card">
        <div class="tpl-card-head">
            <div class="tpl-card-title"><i class="fas fa-layer-group"></i> Pre-configured Salary Packages</div>
        </div>
        <div class="tpl-card-body">
            @if($templates->isEmpty())
                <div class="tpl-empty">
                <div class="tpl-empty-ico"><i class="fas fa-layer-group"></i></div>
                <div class="tpl-empty-title">No salary templates found. Create one above to simplify staff salary configuration.</div>
                </div>
            @else
            <table class="table tpl-table tpl-table-stack" style="width:100%">
                <thead>
                    <tr>
                        <th class="tpl-td-num">#</th>
                        <th>Template Name</th>
                        <th>Basic Salary</th>
                        <th>Allowances</th>
                        <th>Deductions</th>
                        <th>Statutory Settings</th>
                        <th class="text-center">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($templates as $template)
                        <tr>
                            <td class="tpl-td-num">{{ $loop->iteration }}</td>
                            <td class="tpl-cell-primary font-weight-bold" data-th="Template Name">{{ $template->name }}</td>
                            <td data-th="Basic Salary"><strong>{{ optional(Auth::user()->school)->currency_symbol ?? '₹' }}{{ number_format($template->basic_salary, 2) }}</strong></td>
                            <td data-th="Allowances">
                                @if(empty($template->earnings))
                                    <span class="text-muted">None</span>
                                @else
                                    @foreach($template->earnings as $name => $amount)
                                        <span class="tpl-chip is-green mb-1">{{ $name }}: {{ optional(Auth::user()->school)->currency_symbol ?? '₹' }}{{ $amount }}</span>
                                    @endforeach
                                @endif
                            </td>
                            <td data-th="Deductions">
                                @if(empty($template->deductions))
                                    <span class="text-muted">None</span>
                                @else
                                    @foreach($template->deductions as $name => $amount)
                                        <span class="tpl-chip is-amber mb-1">{{ $name }}: {{ optional(Auth::user()->school)->currency_symbol ?? '₹' }}{{ $amount }}</span>
                                    @endforeach
                                @endif
                            </td>
                            <td data-th="Statutory Settings">
                                <div class="d-flex flex-column" style="gap: 2px;">
                                    <span>
                                        <i class="fas {{ $template->enable_pf ? 'fa-check-circle text-success' : 'fa-times-circle text-danger' }} mr-1"></i> PF ({{ $template->pf_rate_percentage }}%)
                                    </span>
                                    <span>
                                        <i class="fas {{ $template->enable_esi ? 'fa-check-circle text-success' : 'fa-times-circle text-danger' }} mr-1"></i> ESI ({{ $template->esi_rate_percentage }}%)
                                    </span>
                                    <span>
                                        <i class="fas {{ $template->enable_pt ? 'fa-check-circle text-success' : 'fa-times-circle text-danger' }} mr-1"></i> PT ({{ $template->pt_state }})
                                    </span>
                                    <span>
                                        <i class="fas {{ $template->enable_tds ? 'fa-check-circle text-success' : 'fa-times-circle text-danger' }} mr-1"></i> TDS ({{ optional(Auth::user()->school)->currency_symbol ?? '₹' }}{{ number_format($template->tds_deduction_amount, 2) }})
                                    </span>
                                </div>
                            </td>
                            <td class="text-center tpl-cell-actions text-nowrap">
                                <a href="{{ route('school.salary-templates.edit', $template->id) }}" class="tpl-icon-btn" title="Edit">
                                    <i class="fas fa-pen"></i>
                                </a>
                                <form action="{{ route('school.salary-templates.destroy', $template->id) }}" method="POST" class="d-inline">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="tpl-icon-btn is-danger" title="Delete" onclick="return confirm('Are you sure you want to delete this salary template?')">
                                        <i class="fas fa-trash"></i>
                                    </button>
                                </form>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
            @endif
        </div>
    </div>
@stop
