@extends('adminlte::page')

@section('title', 'Library Dashboard')

@section('css')
<style>
    .lib-card {
        font-family: 'Inter', sans-serif;
        background: #ffffff;
        border-radius: 12px;
        border: 1px solid #e2e8f0;
        box-shadow: 0 1px 3px rgba(0,0,0,0.04);
        margin-bottom: 20px;
    }

    .lib-stat-card {
        padding: 20px;
        display: flex;
        flex-direction: column;
        justify-content: space-between;
    }

    .lib-stat-title {
        color: #64748b;
        font-size: 0.85rem;
        font-weight: 600;
        text-transform: uppercase;
        letter-spacing: 0.5px;
        display: flex;
        justify-content: space-between;
        align-items: center;
    }

    .lib-stat-value {
        font-size: 2rem;
        font-weight: 700;
        color: #0f172a;
        margin-top: 10px;
    }

    .lib-section-title {
        font-size: 1.1rem;
        font-weight: 700;
        color: #0f172a;
        padding: 20px;
        border-bottom: 1px solid #e2e8f0;
        display: flex;
        justify-content: space-between;
        align-items: center;
    }

    .lib-table th {
        background-color: #0f172a;
        color: #ffffff;
        font-weight: 600;
        font-size: 0.85rem;
        text-transform: uppercase;
        letter-spacing: 0.5px;
        padding: 15px 20px;
        border: none;
    }

    .lib-table td {
        padding: 15px 20px;
        vertical-align: middle;
        color: #334155;
        font-size: 0.95rem;
        border-bottom: 1px solid #f1f5f9;
    }

    .lib-badge {
        padding: 5px 10px;
        border-radius: 20px;
        font-size: 0.75rem;
        font-weight: 600;
    }


    .lib-badge-academic { background: var(--tpl-primary-soft); color: var(--tpl-primary-deep); }
    .lib-badge-reference { background: #fae8ff; color: #a21caf; }
    .lib-badge-research { background: #fef3c7; color: #d97706; }
    .lib-badge-general { background: #e2e8f0; color: #475569; }

    .status-dot {
        height: 8px;
        width: 8px;
        border-radius: 50%;
        display: inline-block;
        margin-right: 5px;
    }
    .status-available { background-color: #10b981; }
    .status-issued { background-color: #eab308; }
    .status-reserved { background-color: #64748b; }

    .lib-alert-card {
        border-color: #fca5a5;
    }

    .lib-alert-card .lib-section-title {
        color: #ef4444;
        border-bottom: 1px solid #fee2e2;
    }

    .alert-item {
        padding: 15px 20px;
        border-bottom: 1px solid #fee2e2;
        background: #fef2f2;
        margin: 10px;
        border-radius: 8px;
    }

    .alert-item-title {
        font-weight: 600;
        color: #0f172a;
        font-size: 0.95rem;
    }

    .alert-item-subtitle {
        color: #64748b;
        font-size: 0.85rem;
    }

    .btn-lib-primary {
        background-color: #f59e0b;
        border-color: #f59e0b;
        color: #fff;
        font-weight: 600;
        border-radius: 6px;
    }
    .btn-lib-primary:hover {
        background-color: #d97706;
        border-color: #d97706;
        color: #fff;
    }

    .btn-lib-outline {
        background-color: #fff;
        border: 1px solid #e2e8f0;
        color: #0f172a;
        font-weight: 600;
        border-radius: 6px;
    }
    .btn-lib-outline:hover {
        background-color: #f8fafc;
    }
    
    /* Utility */
    .hover-dark:hover { color: #0f172a !important; }
</style>
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
@stop

@section('content')
@include('school.library.partials.header', ['activeTab' => 'overview'])

<div class="pt-2 pb-4">
    <!-- Stats Row -->
    <div class="row">
        <div class="col-md-3 mb-4">
            <div class="lib-card lib-stat-card h-100">
                <div class="lib-stat-title">
                    <span><i class="fas fa-book mr-2 text-muted"></i> Total Books</span>
                    <span class="text-success small"><i class="fas fa-arrow-up"></i> 12%</span>
                </div>
                <div class="lib-stat-value">{{ number_format($totalBooks) }}</div>
            </div>
        </div>
        <div class="col-md-3 mb-4">
            <div class="lib-card lib-stat-card h-100">
                <div class="lib-stat-title">
                    <span><i class="fas fa-check-square mr-2 text-muted"></i> Issued Books</span>
                    <span class="text-muted small">Active</span>
                </div>
                <div class="lib-stat-value">{{ number_format($totalIssued) }}</div>
            </div>
        </div>
        <div class="col-md-3 mb-4">
            <div class="lib-card lib-stat-card h-100" style="border-right: 4px solid #ef4444;">
                <div class="lib-stat-title">
                    <span><i class="fas fa-exclamation-triangle mr-2 text-danger"></i> Overdue Returns</span>
                    <span class="text-danger small">Critical</span>
                </div>
                <div class="lib-stat-value text-danger">{{ number_format($totalOverdue) }}</div>
            </div>
        </div>
        <div class="col-md-3 mb-4">
            <div class="lib-card lib-stat-card h-100">
                <div class="lib-stat-title">
                    <span><i class="fas fa-star mr-2 text-muted"></i> New Acquisitions</span>
                    <span class="text-muted small">This Month</span>
                </div>
                <div class="lib-stat-value text-primary">{{ number_format($newAcquisitions) }}</div>
            </div>
        </div>
    </div>

    <div class="row">
        <!-- Left Column: Catalog -->
        <div class="col-lg-8">
            <div class="lib-card">
                <div class="lib-section-title">
                    <span>Library Catalog</span>
                    <a href="{{ route('school.library.books.index') }}" class="btn btn-sm btn-lib-outline"><i class="fas fa-filter"></i></a>
                </div>
                <div class="table-responsive">
                    <table class="table lib-table mb-0">
                        <thead>
                            <tr>
                                <th>Book Title</th>
                                <th>Author</th>
                                <th>Category</th>
                                <th>Status</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($recentBooks as $book)
                            <tr>
                                <td>
                                    <div class="d-flex align-items-center">
                                        @if($book->cover_url)
                                            <img src="{{ $book->cover_url }}" alt="Cover" class="rounded mr-3" style="width: 32px; height: 45px; object-fit: cover;">
                                        @else
                                            <div class="bg-light rounded mr-3 d-flex align-items-center justify-content-center text-muted" style="width: 32px; height: 45px;">
                                                <i class="fas fa-book"></i>
                                            </div>
                                        @endif
                                        <div>
                                            <div class="font-weight-bold text-dark">{{ Str::limit($book->title, 35) }}</div>
                                            <div class="text-muted small">ISBN: {{ $book->isbn ?? 'N/A' }}</div>
                                        </div>
                                    </div>
                                </td>
                                <td>
                                    <div class="text-dark">{{ Str::limit($book->author ?? 'Unknown', 20) }}</div>
                                    <div class="text-muted small">{{ $book->publisher ?? '—' }}</div>
                                </td>
                                <td>
                                    @php
                                        $catName = strtolower($book->category->name ?? 'General');
                                        $badgeClass = 'lib-badge-general';
                                        if (str_contains($catName, 'academic') || str_contains($catName, 'science')) $badgeClass = 'lib-badge-academic';
                                        elseif (str_contains($catName, 'reference')) $badgeClass = 'lib-badge-reference';
                                        elseif (str_contains($catName, 'research') || str_contains($catName, 'history')) $badgeClass = 'lib-badge-research';
                                    @endphp
                                    <span class="lib-badge {{ $badgeClass }}">{{ strtoupper($book->category->name ?? 'GENERAL') }}</span>
                                </td>
                                <td>
                                    @if($book->available_quantity > 0)
                                        <span class="status-dot status-available"></span> Available ({{ $book->available_quantity }})
                                    @else
                                        <span class="status-dot status-issued"></span> Issued ({{ $book->quantity }})
                                    @endif
                                </td>
                                <td>
                                    <a href="{{ route('school.library.books.show', $book->id) }}" class="text-muted mr-2 hover-dark"><i class="fas fa-eye"></i></a>
                                    <a href="{{ route('school.library.books.edit', $book->id) }}" class="text-muted hover-dark"><i class="fas fa-pen"></i></a>
                                </td>
                            </tr>
                            @empty
                            <tr><td colspan="5" class="text-center py-4 text-muted">No books found in catalog.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                <div class="p-3 border-top d-flex justify-content-between align-items-center text-muted small">
                    <span>Showing recent {{ count($recentBooks) }} of {{ number_format($totalTitles) }} books</span>
                    <a href="{{ route('school.library.books.index') }}" class="text-primary text-decoration-none font-weight-bold">View All <i class="fas fa-chevron-right ml-1"></i></a>
                </div>
            </div>
        </div>

        <!-- Right Column: Alerts & Trends -->
        <div class="col-lg-4">
            
            <!-- Overdue Alerts -->
            <div class="lib-card lib-alert-card">
                <div class="lib-section-title">
                    <span><i class="fas fa-exclamation-circle mr-2"></i> Overdue Alerts</span>
                    @if($overdueIssues->count() > 0)
                        <span class="badge badge-danger rounded-pill">{{ $overdueIssues->count() }} NEW</span>
                    @endif
                </div>
                <div class="p-2">
                    @forelse($overdueIssues->take(3) as $issue)
                    <div class="alert-item">
                        <div class="d-flex justify-content-between align-items-start mb-2">
                            <div>
                                <div class="alert-item-title">{{ $issue->member->user->name ?? 'Unknown Member' }}</div>
                                <div class="alert-item-subtitle">"{{ Str::limit($issue->book->title ?? 'Unknown Book', 25) }}"</div>
                            </div>
                            <span class="text-danger font-weight-bold small text-uppercase">{{ (int) $issue->due_date->diffInDays(now()) }} Days Late</span>
                        </div>
                        <a href="mailto:{{ $issue->member->user->email ?? '' }}" class="btn btn-sm btn-danger btn-block mt-2 font-weight-bold">
                            Notify Student
                        </a>
                    </div>
                    @empty
                    <div class="text-center p-4 text-muted">No overdue books! 🎉</div>
                    @endforelse
                    
                    @if($overdueIssues->count() > 3)
                    <div class="text-center p-2">
                        <a href="{{ route('school.library.issue-return.index') }}" class="text-danger small font-weight-bold">View all {{ $overdueIssues->count() }} alerts</a>
                    </div>
                    @endif
                </div>
            </div>

            <!-- Circulation Trends -->
            <div class="lib-card">
                <div class="lib-section-title">
                    <span>Circulation Trends</span>
                </div>
                <div class="p-3">
                    <canvas id="circulationChart" height="200"></canvas>
                </div>
            </div>

            <!-- Recent Returns -->
            <div class="lib-card" style="position: relative;">
                <div class="lib-section-title">
                    <span>Recent Returns</span>
                </div>
                <div class="p-0">
                    <ul class="list-group list-group-flush" style="border-radius: 12px; overflow: hidden; padding-bottom: 40px;">
                        @forelse($recentReturns as $return)
                        <li class="list-group-item d-flex align-items-center p-3 border-0 border-bottom">
                            <div class="bg-light rounded-circle p-2 mr-3 text-success d-flex align-items-center justify-content-center" style="width: 40px; height: 40px;">
                                <i class="fas fa-check"></i>
                            </div>
                            <div class="flex-grow-1">
                                <div class="font-weight-bold text-dark text-truncate" style="max-width: 180px;">{{ $return->member->user->name ?? 'Member' }}</div>
                                <div class="text-muted small text-truncate" style="max-width: 180px;">{{ Str::limit($return->book->title ?? 'Book', 30) }}</div>
                            </div>
                            <div class="text-muted small">{{ $return->return_date ? $return->return_date->diffForHumans() : 'Recently' }}</div>
                        </li>
                        @empty
                        <li class="list-group-item text-center text-muted p-4 border-0">No recent returns.</li>
                        @endforelse
                    </ul>
                </div>
            </div>

        </div>
    </div>

    <!-- Floating Scanner FAB -->
    <a href="{{ route('school.library.issue-return.rapid') }}" title="Launch Rapid Scanner" class="btn btn-warning rounded-circle shadow d-flex align-items-center justify-content-center" style="position: fixed; bottom: 100px; right: 20px; width: 65px; height: 65px; background-color: #f59e0b; border-color: #f59e0b; color: white; font-size: 1.8rem; transition: transform 0.2s; z-index: 1050; box-shadow: 0 4px 15px rgba(245, 158, 11, 0.5) !important;" onmouseover="this.style.transform='scale(1.1)'" onmouseout="this.style.transform='scale(1)'">
        <i class="fas fa-qrcode"></i>
    </a>
</div>
@stop

@section('js')
<script>
    document.addEventListener("DOMContentLoaded", function() {
        const ctx = document.getElementById('circulationChart');
        if(!ctx) return;
        
        const chartData = @json($circulationData);
        const labels = chartData.map(item => item.day);
        const data = chartData.map(item => item.count);

        new Chart(ctx.getContext('2d'), {
            type: 'bar',
            data: {
                labels: labels,
                datasets: [{
                    label: 'Books Issued',
                    data: data,
                    backgroundColor: '#fca5a5',
                    hoverBackgroundColor: '#ef4444',
                    borderRadius: 4,
                    borderSkipped: false,
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: { display: false },
                    tooltip: {
                        backgroundColor: '#0f172a',
                        padding: 10,
                        cornerRadius: 8,
                    }
                },
                scales: {
                    y: {
                        beginAtZero: true,
                        ticks: { stepSize: 1, color: '#94a3b8' },
                        grid: { color: '#f1f5f9', drawBorder: false }
                    },
                    x: {
                        ticks: { color: '#64748b', font: { size: 11 } },
                        grid: { display: false, drawBorder: false }
                    }
                }
            }
        });
    });
</script>
@stop
