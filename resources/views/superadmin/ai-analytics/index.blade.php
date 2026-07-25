@extends('adminlte::page')
@section('title', 'AI Analytics Dashboard')

@section('content_header')
<div class="d-flex flex-wrap align-items-center justify-content-between">
    <div>
        <h3 class="mb-0"><i class="fas fa-chart-bar mr-1" style="color: var(--tpl-primary);"></i> AI Analytics Dashboard</h3>
        <small class="text-muted">Usage, cost &amp; model insights across schools</small>
    </div>
    <div class="tpl-head-actions">
        <a href="{{ route('superadmin.knowledge-base.ai-settings.index') }}" class="btn tpl-btn-ghost">
            <i class="fas fa-cog mr-1"></i> AI Settings
        </a>
        <a href="{{ route('superadmin.ai-analytics.export-csv') }}" class="btn tpl-btn-primary" id="exportBtn">
            <i class="fas fa-download mr-1"></i> Export CSV
        </a>
    </div>
</div>
@stop

@section('content')

@include('partials.demo-settings-lock')

{{-- Date Filter --}}
<div class="tpl-card no-hover tpl-form tpl-filter mb-3">
    <div class="tpl-card-body">
        <form id="filterForm" class="row align-items-end">
            <div class="col-md-3 col-6 form-group mb-2 mb-md-0">
                <label>Start Date</label>
                <input type="date" name="start_date" id="startDate" class="form-control"
                       value="{{ now()->subDays(30)->format('Y-m-d') }}">
            </div>
            <div class="col-md-3 col-6 form-group mb-2 mb-md-0">
                <label>End Date</label>
                <input type="date" name="end_date" id="endDate" class="form-control"
                       value="{{ now()->format('Y-m-d') }}">
            </div>
            <div class="col-md-3 col-6 form-group mb-2 mb-md-0">
                <label>School</label>
                <select name="school_id" id="schoolFilter" class="form-control">
                    <option value="">All Schools</option>
                    @foreach($schools as $school)
                        <option value="{{ $school->id }}">{{ $school->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-3 col-6 form-group mb-0">
                <button type="submit" class="btn tpl-btn-primary">
                    <i class="fas fa-filter mr-1"></i> Apply Filters
                </button>
            </div>
        </form>
    </div>
</div>

{{-- Stats Cards --}}
<div class="row mb-1" id="statsCards">
    <div class="col-lg-3 col-md-6 mb-3">
        <div class="tpl-stat">
            <span class="tpl-ico is-blue"><i class="fas fa-comments"></i></span>
            <div><div class="tpl-stat-num" id="totalRequests">--</div><div class="tpl-stat-label">Total Requests</div></div>
        </div>
    </div>
    <div class="col-lg-3 col-md-6 mb-3">
        <div class="tpl-stat">
            <span class="tpl-ico is-green"><i class="fas fa-coins"></i></span>
            <div><div class="tpl-stat-num" id="totalTokens">--</div><div class="tpl-stat-label">Total Tokens</div></div>
        </div>
    </div>
    <div class="col-lg-3 col-md-6 mb-3">
        <div class="tpl-stat">
            <span class="tpl-ico is-amber"><i class="fas fa-dollar-sign"></i></span>
            <div><div class="tpl-stat-num" id="totalCost">$--</div><div class="tpl-stat-label">Total Cost (USD)</div></div>
        </div>
    </div>
    <div class="col-lg-3 col-md-6 mb-3">
        <div class="tpl-stat">
            <span class="tpl-ico is-violet"><i class="fas fa-users"></i></span>
            <div><div class="tpl-stat-num" id="uniqueUsers">--</div><div class="tpl-stat-label">Active Users</div></div>
        </div>
    </div>
</div>

{{-- Charts --}}
<div class="row">
    {{-- Daily Trend --}}
    <div class="col-lg-8 mb-3">
        <div class="tpl-card no-hover h-100">
            <div class="tpl-card-head">
                <h3 class="tpl-card-title"><i class="fas fa-chart-line"></i> Daily Usage Trend</h3>
            </div>
            <div class="tpl-card-body">
                <canvas id="dailyTrendChart" height="300"></canvas>
            </div>
        </div>
    </div>

    {{-- Usage by Model --}}
    <div class="col-lg-4 mb-3">
        <div class="tpl-card no-hover h-100">
            <div class="tpl-card-head">
                <h3 class="tpl-card-title"><i class="fas fa-robot"></i> Usage by Model</h3>
            </div>
            <div class="tpl-card-body">
                <canvas id="modelChart" height="300"></canvas>
            </div>
        </div>
    </div>
</div>

{{-- Top Schools + Model Management --}}
<div class="row">
    <div class="col-lg-6 mb-3">
        <div class="tpl-card no-hover h-100">
            <div class="tpl-card-head">
                <h3 class="tpl-card-title"><i class="fas fa-school"></i> Top Schools by Usage</h3>
            </div>
            <div class="tpl-card-body">
                <canvas id="schoolChart" height="250"></canvas>
            </div>
        </div>
    </div>

    {{-- Model Management --}}
    <div class="col-lg-6 mb-3">
        <div class="tpl-card no-hover h-100">
            <div class="tpl-card-head">
                <h3 class="tpl-card-title"><i class="fas fa-cogs"></i> AI Models</h3>
            </div>
            <div class="table-responsive">
                <table class="table tpl-table mb-0" id="modelsTable">
                    <thead>
                        <tr>
                            <th>Model</th>
                            <th>Provider</th>
                            <th>Input/Output Price</th>
                            <th>Status</th>
                            <th class="text-right">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($models as $model)
                        <tr>
                            <td>
                                <strong>{{ $model->display_name }}</strong>
                                <br><small class="text-muted">{{ $model->model_id }}</small>
                            </td>
                            <td>
                                @if($model->provider === 'gemini')
                                    <span class="tpl-chip is-blue">Gemini</span>
                                @elseif($model->provider === 'openai')
                                    <span class="tpl-chip is-green">OpenAI</span>
                                @else
                                    <span class="tpl-chip is-muted">{{ $model->provider }}</span>
                                @endif
                            </td>
                            <td class="text-nowrap">${{ number_format($model->input_price_per_1m, 3) }} / ${{ number_format($model->output_price_per_1m, 3) }}</td>
                            <td>
                                @if($model->is_enabled)
                                    <span class="tpl-chip is-green">Enabled</span>
                                @else
                                    <span class="tpl-chip is-red">Disabled</span>
                                @endif
                            </td>
                            <td class="text-right">
                                <button class="btn btn-sm {{ $model->is_enabled ? 'tpl-btn-danger' : 'tpl-btn-success' }}"
                                        onclick="toggleModel({{ $model->id }})">
                                    {{ $model->is_enabled ? 'Disable' : 'Enable' }}
                                </button>
                            </td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

{{-- Usage Limits Management --}}
<div class="row">
    <div class="col-12 mb-3">
        <div class="tpl-card no-hover">
            <div class="tpl-card-head">
                <h3 class="tpl-card-title"><i class="fas fa-tachometer-alt"></i> Usage Limits</h3>
                <button class="btn tpl-btn-primary btn-sm" data-toggle="modal" data-target="#limitModal">
                    <i class="fas fa-plus mr-1"></i> Add Limit
                </button>
            </div>
            <div class="table-responsive">
                <table class="table tpl-table mb-0" id="limitsTable">
                    <thead>
                        <tr>
                            <th>Scope</th>
                            <th>User Type</th>
                            <th>Model</th>
                            <th>Daily Token Limit</th>
                            <th>Monthly Token Limit</th>
                            <th>Daily Request Limit</th>
                            <th class="text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody id="limitsTableBody">
                        <tr><td colspan="7" class="text-center text-muted">Loading...</td></tr>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

{{-- Add Limit Modal --}}
<div class="modal fade" id="limitModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Add Usage Limit</h5>
                <button type="button" class="close" data-dismiss="modal">&times;</button>
            </div>
            <form id="limitForm" class="tpl-form">
                <div class="modal-body">
                    <div class="form-group">
                        <label>School (leave blank for global)</label>
                        <select name="school_id" class="form-control">
                            <option value="">All Schools (Global)</option>
                            @foreach($schools as $school)
                                <option value="{{ $school->id }}">{{ $school->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="form-group">
                        <label>User Type</label>
                        <select name="user_type" class="form-control">
                            <option value="">All User Types</option>
                            <option value="student">Student</option>
                            <option value="teacher">Teacher</option>
                            <option value="parent">Parent</option>
                            <option value="admin">Admin</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Model</label>
                        <select name="model_id" class="form-control">
                            <option value="">All Models</option>
                            @foreach($models as $model)
                                <option value="{{ $model->model_id }}">{{ $model->display_name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Daily Token Limit</label>
                        <input type="number" name="daily_token_limit" class="form-control" placeholder="e.g., 50000">
                    </div>
                    <div class="form-group">
                        <label>Monthly Token Limit</label>
                        <input type="number" name="monthly_token_limit" class="form-control" placeholder="e.g., 1000000">
                    </div>
                    <div class="form-group mb-0">
                        <label>Daily Request Limit</label>
                        <input type="number" name="daily_request_limit" class="form-control" placeholder="e.g., 50">
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn tpl-btn-ghost" data-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn tpl-btn-primary">Save Limit</button>
                </div>
            </form>
        </div>
    </div>
</div>
@stop

@push('css')
<style>
    .tpl-stat {
        display: flex; align-items: center; gap: 14px;
        background: #fff; border: 1px solid var(--tpl-border);
        border-radius: var(--tpl-radius); padding: 16px; height: 100%;
    }
    .tpl-stat .tpl-ico { width: 46px; height: 46px; font-size: 1.15rem; }
    .tpl-stat-num { font-size: 1.5rem; font-weight: 800; line-height: 1.1; color: var(--tpl-text); }
    .tpl-stat-label { font-size: 12px; font-weight: 600; text-transform: uppercase; letter-spacing: .4px; color: var(--tpl-text-3); }
    .tpl-btn-danger {
        background: var(--tpl-red); color: #fff !important; border: none; font-weight: 600;
        border-radius: var(--tpl-radius-sm); transition: filter .15s ease;
    }
    .tpl-btn-danger:hover { filter: brightness(1.08); color: #fff !important; }
    .tpl-btn-success {
        background: var(--tpl-green-2); color: #fff !important; border: none; font-weight: 600;
        border-radius: var(--tpl-radius-sm); transition: filter .15s ease;
    }
    .tpl-btn-success:hover { filter: brightness(1.08); color: #fff !important; }
</style>
@endpush

@push('js')
<script src="{{ asset('local-cdn-cache/cdn-jsdelivr-net-chart.umd.min.js') }}"></script>
<script>
let dailyTrendChart, modelChart, schoolChart;

document.addEventListener('DOMContentLoaded', function() {
    loadDashboard();
    loadLimits();

    document.getElementById('filterForm').addEventListener('submit', function(e) {
        e.preventDefault();
        loadDashboard();
    });

    document.getElementById('limitForm').addEventListener('submit', function(e) {
        e.preventDefault();
        saveLimit();
    });
});

function getFilters() {
    return {
        start_date: document.getElementById('startDate').value,
        end_date: document.getElementById('endDate').value,
        school_id: document.getElementById('schoolFilter').value
    };
}

function loadDashboard() {
    const filters = getFilters();

    // Load stats
    fetch(`{{ route('superadmin.ai-analytics.stats') }}?${new URLSearchParams(filters)}`)
        .then(r => r.json())
        .then(data => {
            if (data.success) {
                document.getElementById('totalRequests').textContent = data.data.total_requests.toLocaleString();
                document.getElementById('totalTokens').textContent = (data.data.total_tokens / 1000).toFixed(1) + 'K';
                document.getElementById('totalCost').textContent = '$' + data.data.total_cost.toFixed(4);
                document.getElementById('uniqueUsers').textContent = data.data.unique_users.toLocaleString();
            }
        });

    // Load daily trend
    fetch(`{{ route('superadmin.ai-analytics.daily-trend') }}?days=30&school_id=${filters.school_id}`)
        .then(r => r.json())
        .then(data => {
            if (data.success) {
                renderDailyTrendChart(data.data);
            }
        });

    // Load usage by model
    fetch(`{{ route('superadmin.ai-analytics.usage-by-model') }}?${new URLSearchParams(filters)}`)
        .then(r => r.json())
        .then(data => {
            if (data.success) {
                renderModelChart(data.data);
            }
        });

    // Load usage by school
    fetch(`{{ route('superadmin.ai-analytics.usage-by-school') }}?${new URLSearchParams(filters)}`)
        .then(r => r.json())
        .then(data => {
            if (data.success) {
                renderSchoolChart(data.data);
            }
        });
}

function renderDailyTrendChart(data) {
    const ctx = document.getElementById('dailyTrendChart');
    if (dailyTrendChart) dailyTrendChart.destroy();

    dailyTrendChart = new Chart(ctx, {
        type: 'line',
        data: {
            labels: data.map(d => d.date),
            datasets: [{
                label: 'Tokens',
                data: data.map(d => d.tokens),
                borderColor: '#4f46e5',
                backgroundColor: 'rgba(79,70,229,0.1)',
                fill: true,
                tension: 0.4
            }, {
                label: 'Requests',
                data: data.map(d => d.requests),
                borderColor: '#059669',
                backgroundColor: 'transparent',
                tension: 0.4,
                yAxisID: 'y1'
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            scales: {
                y: { beginAtZero: true, title: { display: true, text: 'Tokens' } },
                y1: { position: 'right', beginAtZero: true, title: { display: true, text: 'Requests' }, grid: { drawOnChartArea: false } }
            }
        }
    });
}

function renderModelChart(data) {
    const ctx = document.getElementById('modelChart');
    if (modelChart) modelChart.destroy();

    modelChart = new Chart(ctx, {
        type: 'doughnut',
        data: {
            labels: data.map(d => d.model_id),
            datasets: [{
                data: data.map(d => d.tokens),
                backgroundColor: ['#4f46e5', '#059669', '#b45309', '#dc2626', '#6366f1']
            }]
        },
        options: { responsive: true, maintainAspectRatio: false }
    });
}

function renderSchoolChart(data) {
    const ctx = document.getElementById('schoolChart');
    if (schoolChart) schoolChart.destroy();

    schoolChart = new Chart(ctx, {
        type: 'bar',
        data: {
            labels: data.map(d => d.school_name?.substring(0, 20)),
            datasets: [{
                label: 'Tokens',
                data: data.map(d => d.tokens),
                backgroundColor: '#6366f1'
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            indexAxis: 'y'
        }
    });
}

function toggleModel(id) {
    fetch(`{{ url('superadmin/ai-analytics/models') }}/${id}/toggle`, { method: 'POST', headers: { 'X-CSRF-TOKEN': '{{ csrf_token() }}' } })
        .then(r => r.json())
        .then(data => {
            if (data.success) {
                location.reload();
            }
        });
}

function loadLimits() {
    fetch('{{ route("superadmin.ai-analytics.limits") }}')
        .then(r => r.json())
        .then(data => {
            if (data.success) {
                renderLimitsTable(data.data);
            }
        });
}

function renderLimitsTable(limits) {
    const tbody = document.getElementById('limitsTableBody');
    if (limits.length === 0) {
        tbody.innerHTML = '<tr><td colspan="7" class="text-center text-muted">No limits configured. Add a limit to control usage.</td></tr>';
        return;
    }

    tbody.innerHTML = limits.map(limit => `
        <tr>
            <td>${limit.school ? limit.school.name : '<span class="tpl-chip is-muted">Global</span>'}</td>
            <td>${limit.user_type || '<span class="tpl-chip is-muted">All</span>'}</td>
            <td>${limit.model_id || '<span class="tpl-chip is-muted">All</span>'}</td>
            <td>${limit.daily_token_limit ? limit.daily_token_limit.toLocaleString() : '∞'}</td>
            <td>${limit.monthly_token_limit ? limit.monthly_token_limit.toLocaleString() : '∞'}</td>
            <td>${limit.daily_request_limit ? limit.daily_request_limit.toLocaleString() : '∞'}</td>
            <td class="text-right"><button class="tpl-icon-btn is-danger" onclick="deleteLimit(${limit.id})"><i class="fas fa-trash"></i></button></td>
        </tr>
    `).join('');
}

function saveLimit() {
    const form = document.getElementById('limitForm');
    const formData = new FormData(form);
    const data = Object.fromEntries(formData.entries());

    fetch('{{ route("superadmin.ai-analytics.limits.save") }}', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': '{{ csrf_token() }}' },
        body: JSON.stringify(data)
    })
    .then(r => r.json())
    .then(data => {
        if (data.success) {
            $('#limitModal').modal('hide');
            form.reset();
            loadLimits();
        }
    });
}

function deleteLimit(id) {
    if (!confirm('Delete this limit?')) return;

    fetch(`{{ url('superadmin/ai-analytics/limits') }}/${id}`, {
        method: 'DELETE',
        headers: { 'X-CSRF-TOKEN': '{{ csrf_token() }}' }
    })
    .then(r => r.json())
    .then(data => {
        if (data.success) loadLimits();
    });
}

// Update export link with filters
document.getElementById('exportBtn').addEventListener('click', function(e) {
    e.preventDefault();
    const filters = getFilters();
    window.location.href = `{{ route('superadmin.ai-analytics.export-csv') }}?${new URLSearchParams(filters)}`;
});
</script>
@endpush
