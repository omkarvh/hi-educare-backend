@extends('adminlte::page')

@section('title', 'User Login Report')

@section('content_header')
    <x-reports.quick-menu />
    <div class="d-flex justify-content-between align-items-center mt-2">
        <h1>User Login Report</h1>
        <div>
            <a href="{{ route('school.reports.system.logins.export', request()->all()) }}" class="btn btn-success">
                <i class="fas fa-file-export mr-1"></i> Export to CSV
            </a>
        </div>
    </div>
@stop

@section('content')
    {{-- Filter Card --}}
    <div class="card card-outline card-primary">
        <div class="card-header">
            <h3 class="card-title"><i class="fas fa-filter mr-1"></i> Search & Filters</h3>
            <div class="card-tools">
                <button type="button" class="btn btn-tool" data-card-widget="collapse"><i class="fas fa-minus"></i></button>
            </div>
        </div>
        <div class="card-body">
            <form action="{{ route('school.reports.system.logins') }}" method="GET">
                <div class="row">
                    <div class="col-md-4">
                        <div class="form-group mb-2">
                            <label class="small text-muted text-uppercase mb-1">User Role</label>
                            <select name="user_type" class="form-control">
                                <option value="">All Roles</option>
                                <option value="school_admin" {{ request('user_type') == 'school_admin' ? 'selected' : '' }}>School Admin</option>
                                <option value="teacher" {{ request('user_type') == 'teacher' ? 'selected' : '' }}>Teacher</option>
                                <option value="staff" {{ request('user_type') == 'staff' ? 'selected' : '' }}>Staff</option>
                                <option value="parent" {{ request('user_type') == 'parent' ? 'selected' : '' }}>Parent</option>
                                <option value="student" {{ request('user_type') == 'student' ? 'selected' : '' }}>Student</option>
                            </select>
                        </div>
                    </div>
                    <div class="col-md-8">
                        <div class="form-group mb-2">
                            <label class="small text-muted text-uppercase mb-1">Keyword Search</label>
                            <input type="text" name="search" class="form-control" placeholder="Search by Name, Email, or IP Address..." value="{{ request('search') }}">
                        </div>
                    </div>
                </div>
                <div class="row mt-2">
                    <div class="col-md-3">
                        <div class="form-group mb-0">
                            <label class="small text-muted text-uppercase mb-1">From Date</label>
                            <input type="date" name="start_date" class="form-control" value="{{ request('start_date') }}">
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="form-group mb-0">
                            <label class="small text-muted text-uppercase mb-1">To Date</label>
                            <input type="date" name="end_date" class="form-control" value="{{ request('end_date') }}">
                        </div>
                    </div>
                    <div class="col-md-6 d-flex align-items-end justify-content-end">
                        <div class="form-group mb-0">
                            <button type="submit" class="btn btn-primary px-4">
                                <i class="fas fa-filter mr-1"></i> Apply Filters
                            </button>
                            <a href="{{ route('school.reports.system.logins') }}" class="btn btn-default px-4 ml-2 border">
                                <i class="fas fa-undo mr-1"></i> Reset
                            </a>
                        </div>
                    </div>
                </div>
            </form>
        </div>
    </div>

    {{-- Data Table Card --}}
    <div class="card">
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover table-striped mb-0">
                    <thead style="background-color: #f8f9fa; border-bottom: 2px solid #dee2e6;">
                        <tr>
                            <th class="text-uppercase small font-weight-bold text-muted" style="width: 50px;">#</th>
                            <th class="text-uppercase small font-weight-bold text-muted">Date & Time</th>
                            <th class="text-uppercase small font-weight-bold text-muted">User (Name & Email)</th>
                            <th class="text-uppercase small font-weight-bold text-muted">Role</th>
                            <th class="text-uppercase small font-weight-bold text-muted">IP Address</th>
                            <th class="text-uppercase small font-weight-bold text-muted">Device / Agent</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($logs as $log)
                            <tr>
                                <td class="align-middle text-muted">{{ ($logs->currentPage() - 1) * $logs->perPage() + $loop->iteration }}.</td>
                                <td class="align-middle font-weight-bold">
                                    {{ $log->login_at->format('M d, Y') }}<br>
                                    <small class="text-muted">{{ $log->login_at->format('h:i A') }}</small>
                                </td>
                                <td class="align-middle">
                                    <span class="text-dark font-weight-bold">{{ $log->user->name ?? 'Deleted User' }}</span><br>
                                    <small class="text-muted">{{ $log->user->email ?? 'N/A' }}</small>
                                </td>
                                <td class="align-middle">
                                    @php
                                        $userType = $log->user->user_type ?? 'unknown';
                                        $colors = [
                                            'superadmin' => 'danger',
                                            'school_admin' => 'primary',
                                            'teacher' => 'success',
                                            'staff' => 'info',
                                            'parent' => 'warning',
                                            'student' => 'dark'
                                        ];
                                        $color = $colors[$userType] ?? 'secondary';
                                    @endphp
                                    <span class="badge badge-{{ $color }} px-2 py-1">
                                        {{ ucfirst(str_replace('_', ' ', $userType)) }}
                                    </span>
                                </td>
                                <td class="align-middle text-monospace small ip-cell" data-ip="{{ $log->ip_address }}">
                                    <span class="ip-addr">{{ $log->ip_address }}</span><br>
                                    <span class="location-box small text-muted"><i class="fas fa-spinner fa-spin mr-1"></i> <span class="loc-text">Locating...</span></span>
                                </td>
                                <td class="align-middle">
                                    @php
                                        $ua = $log->user_agent;
                                        $browser = 'Unknown';
                                        $os = 'Unknown';
                                        
                                        if (strpos($ua, 'Windows') !== false) $os = 'Windows';
                                        elseif (strpos($ua, 'Android') !== false) $os = 'Android';
                                        elseif (strpos($ua, 'iPhone') !== false || strpos($ua, 'iPad') !== false) $os = 'iOS';
                                        elseif (strpos($ua, 'Macintosh') !== false) $os = 'macOS';
                                        elseif (strpos($ua, 'Linux') !== false) $os = 'Linux';

                                        if (strpos($ua, 'Chrome') !== false) $browser = 'Chrome';
                                        elseif (strpos($ua, 'Firefox') !== false) $browser = 'Firefox';
                                        elseif (strpos($ua, 'Safari') !== false) $browser = 'Safari';
                                        elseif (strpos($ua, 'Edge') !== false) $browser = 'Edge';
                                    @endphp
                                    <span class="text-dark">{{ $browser }}</span> on <span class="text-muted small">{{ $os }}</span>
                                    <i class="fas fa-info-circle text-muted ml-1" title="{{ $ua }}"></i>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="text-center py-5 text-muted">
                                    <i class="fas fa-search fa-3x mb-3 d-block"></i>
                                    No login logs found matching your criteria.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
        @if($logs->hasPages())
            <div class="card-footer clearfix">
                <div class="float-right">
                    {{ $logs->links() }}
                </div>
            </div>
        @endif
    </div>
@stop

@section('css')
    <style>
        .select2-container .select2-selection--single { height: 38px !important; }
        .select2-container--default .select2-selection--single .select2-selection__arrow { height: 36px !important; }
        .text-monospace { font-family: 'Courier New', Courier, monospace; }
        .badge { font-weight: 600; text-transform: uppercase; font-size: 10px; letter-spacing: 0.5px; }
    </style>
@stop

@section('js')
    <script>
        $(document).ready(function() {
            $('.select2').select2({ theme: 'bootstrap4' });

            // Geolocation Resolution Logic
            const uniqueIps = [...new Set($('.ip-cell').map(function() { return $(this).data('ip'); }).get())];
            
            uniqueIps.forEach(ip => {
                // Skip resolution for local or private IPs
                if(ip === '127.0.0.1' || ip === '::1' || ip.startsWith('192.168.') || ip.startsWith('10.')) {
                    $(`.ip-cell[data-ip="${ip}"] .location-box`).html('<i class="fas fa-network-wired mr-1"></i> Local Network');
                    return;
                }

                // Resolve using our secure internal proxy
                const proxyUrl = "{{ route('school.reports.system.resolve-ip', ':ip') }}".replace(':ip', ip);
                $.getJSON(proxyUrl, function(data) {
                    if(data.status === 'success') {
                        const locationStr = `<i class="fas fa-map-marker-alt text-danger mr-1"></i> ${data.city}, ${data.countryCode}`;
                        $(`.ip-cell[data-ip="${ip}"] .location-box`).html(locationStr).attr('title', data.country);
                    } else {
                        $(`.ip-cell[data-ip="${ip}"] .location-box`).fadeOut();
                    }
                }).fail(function() {
                    $(`.ip-cell[data-ip="${ip}"] .location-box`).fadeOut();
                });
            });
        });
    </script>
@stop
