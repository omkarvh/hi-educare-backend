@extends('adminlte::page')

@section('title', 'Front Office Dashboard')

@section('plugins.Datatables', true)

@section('content')
    @include('school.front-office.partials.header', ['activeTab' => 'dashboard', 'title' => 'Dashboard'])

    <div class="row mb-4 mt-2">
        <!-- Total Enquiries -->
        @can('frontoffice.enquiry.manage')
        <div class="col-6 col-sm-6 col-md-3 mb-3 mb-md-0">
            <div class="info-box stat-card bg-white shadow-sm border-0 rounded-lg p-3 h-100">
                <span class="info-box-icon bg-light-primary text-primary rounded-circle" style="width: 60px; height: 60px;">
                    <i class="fas fa-users" style="font-size: 1.5rem;"></i>
                </span>
                <div class="info-box-content ml-3">
                    <span class="info-box-text text-muted text-uppercase font-weight-bold mb-1" style="font-size: 0.75rem; letter-spacing: 0.5px;">Total Enquiries</span>
                    <span class="info-box-number text-dark mb-0 d-flex align-items-center" style="font-size: 1.5rem; font-weight: 800;">
                        {{ number_format($totalEnquiries) }}
                        <small class="text-success ml-2 bg-light-success px-2 py-1 rounded-pill" style="font-size: 0.7rem;"><i class="fas fa-arrow-up mr-1"></i>12%</small>
                    </span>
                </div>
            </div>
        </div>
        @endcan

        <!-- Follow-ups pending -->
        @can('frontoffice.enquiry.manage')
        <div class="col-6 col-sm-6 col-md-3 mb-3 mb-md-0">
            <div class="info-box stat-card bg-white shadow-sm border-0 rounded-lg p-3 h-100">
                <span class="info-box-icon bg-light-danger text-danger rounded-circle" style="width: 60px; height: 60px;">
                    <i class="fas fa-exclamation-circle" style="font-size: 1.5rem;"></i>
                </span>
                <div class="info-box-content ml-3">
                    <span class="info-box-text text-muted text-uppercase font-weight-bold mb-1" style="font-size: 0.75rem; letter-spacing: 0.5px;">Follow-ups Pending</span>
                    <span class="info-box-number text-danger mb-0" style="font-size: 1.5rem; font-weight: 800;">
                        {{ number_format($pendingFollowUps) }}
                    </span>
                </div>
            </div>
        </div>
        @endcan

        <!-- Source Walk-in -->
        @can('frontoffice.enquiry.manage')
        <div class="col-6 col-sm-6 col-md-3 mb-3 mb-md-0">
            <div class="info-box stat-card bg-white shadow-sm border-0 rounded-lg p-3 h-100">
                <span class="info-box-icon bg-light-info text-info rounded-circle" style="width: 60px; height: 60px;">
                    <i class="fas fa-walking" style="font-size: 1.5rem;"></i>
                </span>
                <div class="info-box-content ml-3">
                    <span class="info-box-text text-muted text-uppercase font-weight-bold mb-1" style="font-size: 0.75rem; letter-spacing: 0.5px;">Source: Walk-in</span>
                    <span class="info-box-number text-dark mb-0 d-flex align-items-center" style="font-size: 1.5rem; font-weight: 800;">
                        {{ number_format($sourceWalkIn) }}
                        @if($totalEnquiries > 0)
                        <small class="text-muted ml-2 font-weight-normal" style="font-size: 0.8rem;">({{ round(($sourceWalkIn / $totalEnquiries) * 100) }}%)</small>
                        @endif
                    </span>
                </div>
            </div>
        </div>
        @endcan

        <!-- Source Online -->
        @can('frontoffice.enquiry.manage')
        <div class="col-6 col-sm-6 col-md-3 mb-3 mb-md-0">
            <div class="info-box stat-card bg-white shadow-sm border-0 rounded-lg p-3 h-100">
                <span class="info-box-icon bg-light-purple text-purple rounded-circle" style="width: 60px; height: 60px;">
                    <i class="fas fa-globe" style="font-size: 1.5rem;"></i>
                </span>
                <div class="info-box-content ml-3">
                    <span class="info-box-text text-muted text-uppercase font-weight-bold mb-1" style="font-size: 0.75rem; letter-spacing: 0.5px;">Source: Online</span>
                    <span class="info-box-number text-dark mb-0 d-flex align-items-center" style="font-size: 1.5rem; font-weight: 800;">
                        {{ number_format($sourceOnline) }}
                        @if($totalEnquiries > 0)
                        <small class="text-muted ml-2 font-weight-normal" style="font-size: 0.8rem;">({{ round(($sourceOnline / $totalEnquiries) * 100) }}%)</small>
                        @endif
                    </span>
                </div>
            </div>
        </div>
        @endcan
    </div>

    <!-- Custom Data Table -->
    @can('frontoffice.enquiry.manage')
    <div class="bg-white shadow-sm rounded-lg border-0 mb-4 p-4 d-flex flex-column" style="min-height: calc(100vh - 280px);">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h3 class="font-weight-bold text-dark mb-0" style="font-size: 1.25rem;"><i class="fas fa-th-list mr-2 text-muted"></i> Recent Enquiries</h3>
        </div>
        <div class="table-responsive flex-grow-1 d-flex flex-column">
                <table id="dashboard-enquiries-table" class="table table-hover align-middle mb-0" style="width: 100%;">
                    <thead class="bg-light text-muted">
                        <tr>
                            <th class="border-top-0 font-weight-bold text-uppercase py-3" style="font-size: 0.8rem; letter-spacing: 0.5px;" width="30%">STUDENT NAME</th>
                            <th class="border-top-0 font-weight-bold text-uppercase py-3" style="font-size: 0.8rem; letter-spacing: 0.5px;" width="15%">PHONE</th>
                            <th class="border-top-0 font-weight-bold text-uppercase py-3" style="font-size: 0.8rem; letter-spacing: 0.5px;" width="15%">DATE</th>
                            <th class="border-top-0 font-weight-bold text-uppercase py-3" style="font-size: 0.8rem; letter-spacing: 0.5px;" width="15%">NEXT FOLLOW-UP</th>
                            <th class="border-top-0 font-weight-bold text-uppercase py-3" style="font-size: 0.8rem; letter-spacing: 0.5px;" width="15%">STATUS</th>
                            <th class="border-top-0 font-weight-bold text-uppercase py-3 text-right" style="font-size: 0.8rem; letter-spacing: 0.5px;" width="10%">ACTIONS</th>
                        </tr>
                    </thead>
                </table>
            </div>
    </div>
    @endcan

    <style>
        .bg-light-primary { background-color: rgba(0, 123, 255, 0.1) !important; }
        .text-primary { color: #007bff !important; }
        .bg-light-success { background-color: rgba(40, 167, 69, 0.1) !important; }
        .text-success { color: #28a745 !important; }
        .bg-light-danger { background-color: rgba(220, 53, 69, 0.1) !important; }
        .text-danger { color: #dc3545 !important; }
        .bg-light-warning { background-color: rgba(255, 193, 7, 0.1) !important; }
        .text-warning { color: #ffc107 !important; }
        .bg-light-info { background-color: rgba(23, 162, 184, 0.1) !important; }
        .text-info { color: #17a2b8 !important; }
        .bg-light-purple { background-color: rgba(111, 66, 193, 0.1) !important; }
        .text-purple { color: #6f42c1 !important; }
        .bg-light-secondary { background-color: rgba(108, 117, 125, 0.1) !important; }
        .text-secondary { color: #6c757d !important; }
        
        .stat-card {
            transition: all 0.3s ease;
        }
        .stat-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 15px -3px rgba(0, 0, 0, 0.1), 0 4px 6px -2px rgba(0, 0, 0, 0.05) !important;
        }
        
        #dashboard-enquiries-table td {
            vertical-align: middle;
            border-top: 1px solid #f4f6f9;
            padding: 1rem 0.75rem;
        }
        #dashboard-enquiries-table th {
            border-bottom: 2px solid #f4f6f9;
        }
        @media (max-width: 576px) {
            .info-box-icon {
                width: 45px !important;
                height: 45px !important;
            }
            .info-box-icon i {
                font-size: 1.2rem !important;
            }
            .info-box-number {
                font-size: 1.1rem !important;
            }
            .info-box-text {
                font-size: 0.65rem !important;
            }
            .info-box-content {
                margin-left: 0.5rem !important;
            }
        }
        .dataTables_wrapper .dataTables_paginate .paginate_button {
            padding: 0;
            margin-left: 0;
            border: 0;
        }
    </style>
@stop

@section('js')
<script>
$(function() {
    $('#dashboard-enquiries-table').DataTable({
        processing: true,
        serverSide: true,
        ajax: '{!! route('school.front-office.dashboard') !!}',
        columns: [
            { data: 'student_info', name: 'student_name' },
            { data: 'phone', name: 'phone' },
            { data: 'enquiry_date', name: 'enquiry_date' },
            { data: 'follow_up_date', name: 'follow_up_date' },
            { data: 'status', name: 'status' },
            { data: 'actions', name: 'actions', orderable: false, searchable: false, className: 'text-right' }
        ],
        order: [[ 2, "desc" ]], // Order by Enquiry Date by default
        responsive: true,
        lengthChange: false,
        pageLength: 10,
        autoWidth: false,
        dom: '<"d-flex flex-column flex-md-row justify-content-between align-items-md-center mb-4"lf><"flex-grow-1"rt><"d-flex flex-column flex-md-row justify-content-between align-items-md-center mt-4 mt-auto"ip>',
        language: {
            processing: '<i class="fa fa-spinner fa-spin fa-3x fa-fw text-primary"></i>',
            search: "_INPUT_",
            searchPlaceholder: "Filter enquiries..."
        }
    });
    
    // Style the search box to match screenshot
    $('.dataTables_filter input').addClass('form-control rounded-pill px-3 py-2').css('width', '250px');
    $('.dataTables_filter label').addClass('mb-0 font-weight-normal text-muted');
});
</script>
@stop
