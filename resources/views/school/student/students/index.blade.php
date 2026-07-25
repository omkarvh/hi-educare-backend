@extends('adminlte::page')

@section('title', 'Student List')

{{-- Add DataTables CSS --}}
@section('plugins.Datatables', true)

@section('css')
<style>
    /* Table look, toolbar, buttons, search, pagination all come from the
       global TPL DataTables skin (css/tpl-theme.css) + tplDataTable(). Only
       page-specific styling remains below. */

    /* Premium Monogram Avatars & Image Frames */
    .student-avatar-frame {
        width: 42px;
        height: 42px;
        border-radius: 50%;
        overflow: hidden;
        border: 2px solid #ffffff;
        box-shadow: 0 2px 4px rgba(0, 0, 0, 0.08);
        transition: transform 0.2s;
    }
    .student-avatar-frame:hover {
        transform: scale(1.1);
    }
    
    /* Modernized Pills & Badges (Tailwind-like soft colors) */
    .badge-due-danger {
        background-color: #fee2e2 !important;
        color: #b91c1c !important;
        border: 1px solid #fecaca !important;
        font-weight: 600 !important;
        font-size: 0.78rem !important;
        border-radius: 9999px !important;
        padding: 4px 12px !important;
        display: inline-block;
    }
    .badge-due-success {
        background-color: #d1fae5 !important;
        color: #065f46 !important;
        border: 1px solid #a7f3d0 !important;
        font-weight: 600 !important;
        font-size: 0.78rem !important;
        border-radius: 9999px !important;
        padding: 4px 12px !important;
        display: inline-block;
    }
    .badge-assigned {
        background-color: #f1f5f9 !important;
        color: #475569 !important;
        border: 1px solid #e2e8f0 !important;
        font-weight: 600 !important;
        font-size: 0.8rem !important;
        border-radius: 6px !important;
        padding: 3px 8px !important;
        display: inline-block;
    }
    .badge-siblings {
        background-color: #e0f2fe !important;
        color: #0369a1 !important;
        border: 1px solid #bae6fd !important;
        font-weight: 600 !important;
        font-size: 0.76rem !important;
        border-radius: 9999px !important;
        padding: 4px 10px !important;
        display: inline-block;
        cursor: pointer;
    }
    
    /* Modern Action Buttons */
    .btn-action-group {
        display: flex;
        gap: 4px;
        justify-content: flex-start;
    }
    .btn-action-group .btn {
        border-radius: 6px !important;
        padding: 5px 8px !important;
        box-shadow: 0 1px 2px rgba(0,0,0,0.05);
        transition: all 0.15s ease-in-out;
        border: 1px solid transparent;
    }
    .btn-action-group .btn-view {
        background-color: #f0fdf4 !important;
        color: #15803d !important;
        border-color: #bbf7d0 !important;
    }
    .btn-action-group .btn-view:hover {
        background-color: #15803d !important;
        color: #ffffff !important;
        border-color: #15803d !important;
    }
    .btn-action-group .btn-edit {
        background-color: #eff6ff !important;
        color: #1d4ed8 !important;
        border-color: #bfdbfe !important;
    }
    .btn-action-group .btn-edit:hover {
        background-color: #1d4ed8 !important;
        color: #ffffff !important;
        border-color: #1d4ed8 !important;
    }
    .btn-action-group .btn-disable {
        background-color: #fff7ed !important;
        color: #c2410c !important;
        border-color: #ffedd5 !important;
    }
    .btn-action-group .btn-disable:hover {
        background-color: #c2410c !important;
        color: #ffffff !important;
        border-color: #c2410c !important;
    }
    .btn-action-group .btn-delete {
        background-color: #fef2f2 !important;
        color: #b91c1c !important;
        border-color: #fee2e2 !important;
    }
    .btn-action-group .btn-delete:hover {
        background-color: #b91c1c !important;
        color: #ffffff !important;
        border-color: #b91c1c !important;
    }
    
    /* Filter Group Mobile Responsiveness */
    .filter-group {
        display: flex;
        flex-direction: column;
        gap: 4px;
        flex-grow: 1;
        width: 100%;
    }
    @media (min-width: 768px) {
        .filter-group {
            width: auto;
            flex-grow: 0;
        }
        .filter-group select { min-width: 160px; }
    }
    
    .filter-actions {
        display: flex;
        gap: 8px;
        width: 100%;
    }
    @media (min-width: 768px) {
        .filter-actions {
            width: auto;
        }
    }

    /* Grid view cards (tplView) */
    .sd-grid-card {
        border: 1px solid var(--tpl-border);
        border-radius: 10px;
        background: #fff;
        padding: 14px;
        display: flex;
        flex-direction: column;
        gap: 10px;
        transition: box-shadow .18s ease, border-color .18s ease;
    }
    .sd-grid-card:hover { border-color: var(--tpl-primary-border); box-shadow: var(--tpl-card-shadow); }
    .sd-gc-head { display: flex; align-items: center; gap: 10px; min-width: 0; }
    .sd-gc-id { min-width: 0; }
    .sd-gc-name { font-weight: 600; color: var(--tpl-text); font-size: .9rem; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
    .sd-gc-name a { color: inherit; }
    .sd-gc-adm { font-size: .75rem; color: var(--tpl-text-3); }
    .sd-gc-meta {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 8px;
        flex-wrap: wrap;
        font-size: .8rem;
        color: var(--tpl-text-2);
    }
    .sd-gc-foot {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 8px;
        border-top: 1px solid var(--tpl-divider);
        padding-top: 10px;
        margin-top: auto;
    }
    .sd-gc-actions .btn-action-group { justify-content: flex-end; }

    /* Tablet & Mobile Layout Enhancements */
    @media (max-width: 767.98px) {
        #bulk-actions-container {
            width: 100% !important;
            margin-left: 0 !important;
            margin-top: 6px !important;
            justify-content: stretch !important;
            display: flex !important;
        }

        #bulk-actions-container .btn {
            flex: 1 !important;
        }
    }

    /* Extra-Small Mobile Table Cells & Button Compactness */
    @media (max-width: 575.98px) {
        #students-table th, #students-table td {
            padding: 8px 6px !important;
            font-size: 0.8rem !important;
        }

        .btn-action-group {
            gap: 2px !important;
        }

        .btn-action-group .btn {
            padding: 4px 6px !important;
            font-size: 0.75rem !important;
        }
    }
</style>
@stop

@section('content_header')
<div class="d-flex flex-wrap align-items-start justify-content-between tpl-page-head">
    <div>
        <h3 class="mb-2">Student List</h3>
        <div class="tpl-card-chips">
            <span class="tpl-chip is-blue">{{ $sessionStudentsCount }} Session Total</span>
            <span class="tpl-chip is-muted">{{ $studentsCount }} All Time</span>
            @if(($unassignedCount ?? 0) > 0)
            <span class="tpl-chip is-amber" title="Active students not enrolled in the current session. Use the Enrollment filter to view and promote them."><i class="fas fa-user-clock mr-1"></i>{{ $unassignedCount }} Unassigned</span>
            @endif
            @if($isHistorical ?? false)
            <span class="tpl-chip is-violet" title="You are viewing a closed academic session. The list shows everyone who was on its register that year, with how their year ended."><i class="fas fa-history mr-1"></i>{{ $viewedSession->name ?? 'Past session' }} register</span>
            @endif
        </div>
    </div>
    @can('student.admission.create')
    <div class="tpl-head-actions">
        <a href="{{ route('school.students.create') }}" class="btn tpl-btn-primary">
            <i class="fas fa-plus mr-1"></i> Admit Student
        </a>
        <a href="{{ route('school.students.bulk-upload.create') }}" class="btn tpl-btn-ghost">
            <i class="fas fa-upload mr-1"></i> Bulk Upload
        </a>
        <a href="{{ route('school.students.bulk-photo-upload.create') }}" class="btn tpl-btn-ghost">
            <i class="fas fa-camera mr-1"></i> Bulk Photos
        </a>
        <a href="{{ route('school.students.bulk-document-upload.create') }}" class="btn tpl-btn-ghost">
            <i class="fas fa-file-alt mr-1"></i> Bulk Docs
        </a>
    </div>
    @endcan
</div>
@stop

@section('content')
{{-- Filter Toolbar --}}
<form id="filter-form" class="tpl-form mb-3">
    <div class="tpl-card no-hover">
        <div class="tpl-card-body d-flex flex-wrap align-items-end justify-content-between" style="gap: 14px;">
            <div class="d-flex flex-wrap align-items-end" style="gap: 14px; flex-grow: 1;">
                <div class="filter-group">
                    <label for="class_id">@term('class')</label>
                    <select name="class_id" id="class_id" class="form-control form-control-sm">
                        <option value="">-- All @terms('class') --</option>
                        @foreach($classes as $class)
                        <option value="{{ $class->id }}" {{ $selectedClass == $class->id ? 'selected' : '' }}>
                            {{ $class->name }}
                        </option>
                        @endforeach
                    </select>
                </div>
                <div class="filter-group">
                    <label for="section_id">@term('section')</label>
                    <select name="section_id" id="section_id" class="form-control form-control-sm">
                        <option value="">-- Select @term('class') First --</option>
                    </select>
                </div>
                <div class="filter-group">
                    <label for="has_siblings">Siblings</label>
                    <select name="has_siblings" id="has_siblings" class="form-control form-control-sm">
                        <option value="">-- All Students --</option>
                        <option value="yes">Yes (Has Siblings)</option>
                        <option value="no">No (Single Child)</option>
                    </select>
                </div>
                @if(auth()->user()->user_type !== 'teacher')
                <div class="filter-group">
                    <label for="enrollment">Enrollment</label>
                    <select name="enrollment" id="enrollment" class="form-control form-control-sm" @if($isHistorical ?? false) disabled @endif>
                        @if($isHistorical ?? false)
                            {{-- A closed year has one honest view: everyone who was on its register. --}}
                            <option value="register" selected>Full register</option>
                        @else
                            <option value="">Currently studying</option>
                            <option value="register">Full register (incl. left / passed out)</option>
                            <option value="unassigned">Unassigned this year{{ ($unassignedCount ?? 0) > 0 ? ' (' . $unassignedCount . ')' : '' }}</option>
                        @endif
                    </select>
                </div>
                @endif
            </div>
            <div class="filter-actions">
                <button type="submit" class="btn tpl-btn-primary flex-fill flex-md-none">
                    <i class="fas fa-filter mr-1"></i> Filter
                </button>
                <a href="{{ route('school.students.index') }}" class="btn tpl-btn-ghost flex-fill flex-md-none">
                    <i class="fas fa-times mr-1"></i> Clear
                </a>
            </div>
        </div>
    </div>
</form>

{{-- Flat Borderless Student List Card --}}
<div class="card shadow-none border-0 bg-transparent">
    <div class="card-body p-0">
        @if(session('success'))
        <div class="alert alert-success alert-dismissible">
            <button type="button" class="close" data-dismiss="alert" aria-hidden="true">×</button>
            {{ session('success') }}
        </div>
        @endif
        @if(session('error'))
        <div class="alert alert-danger alert-dismissible">
            <button type="button" class="close" data-dismiss="alert" aria-hidden="true">×</button>
            {{ session('error') }}
        </div>
        @endif

        {{-- S2 FIX: Display generated credentials securely (shown only once) --}}
        @if(session('generated_credentials'))
        <div class="alert alert-warning alert-dismissible bg-warning border-0">
            <button type="button" class="close" data-dismiss="alert" aria-hidden="true">×</button>
            <h5><i class="icon fas fa-key"></i> New Credentials Generated!</h5>
            <p>Please copy these now. For security, they are not stored in the database.</p>
            <ul>
                @foreach(session('generated_credentials') as $type => $creds)
                <li><strong>{{ ucfirst($type) }} Login:</strong> User: <code>{{ $creds['username'] }}</code> | Pass: <code>{{ $creds['password'] }}</code></li>
                @endforeach
            </ul>
        </div>
        @endif
        @if(Auth::user()->hasRole('school_admin'))
        <div id="bulk-actions-container" class="d-none align-items-center ml-2" style="gap: 8px;">
            <button class="btn btn-sm tpl-btn-ghost" id="bulk-edit-btn" disabled title="{{ term('class') }} changes are locked. Use Promote Students or Transfer Student instead.">
                <i class="fas fa-lock mr-1"></i> Bulk Edit
            </button>
            <button class="btn btn-sm tpl-btn-ghost" id="bulk-delete-btn" disabled>
                <i class="fas fa-trash mr-1"></i> Bulk Delete
            </button>
        </div>
        @endif
        {{-- No manual card/table-responsive wrapper: tplDataTable()'s dom wraps
             the table in a .tpl-card.tpl-dt-tablewrap automatically. --}}
        <div>
            <table id="students-table" class="table">
                <thead>
                    <tr>
                        <th class="d-table-cell d-lg-none text-center" style="width: 5%;"><i class="fas fa-expand-alt"></i></th>
                        @if(Auth::user()->hasRole('school_admin'))
                        <th class="d-none d-md-table-cell">
                            <div class="custom-control custom-checkbox">
                                <input type="checkbox" class="custom-control-input" id="check-all">
                                <label class="custom-control-label" for="check-all"></label>
                            </div>
                        </th>
                        @endif
                        <th>Adm No.</th>
                        <th class="d-none d-md-table-cell">Roll No.</th>
                        <th class="d-none d-lg-table-cell">Photo</th>
                        <th>Name</th>
                        <th class="d-none d-md-table-cell">@term('class')</th>
                        <th class="d-none d-md-table-cell">Outcome</th>
                        <th class="d-none d-lg-table-cell">Siblings</th>
                        <th class="d-none d-lg-table-cell">Father Name</th>
                        <th class="d-none d-lg-table-cell">Father Phone</th>
                        <th class="d-none d-md-table-cell">Total Assigned</th>
                        <th class="d-none d-md-table-cell">Total Due</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                </tbody>
            </table>
        </div>
    </div>
</div>

<div class="modal fade" id="disableStudentModal">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Disable Student</h5><button type="button" class="close" data-dismiss="modal">&times;</button>
            </div>
            <form method="POST" id="disable-student-form"> @csrf
                <div class="modal-body">
                    <p>Are you sure you want to disable this student's record?</p>
                    <div class="form-group"><label>Reason for Leaving (Optional)</label><textarea name="reason_for_leaving" class="form-control" rows="3"></textarea></div>
                    <input type="hidden" name="status" value="inactive">
                </div>
                <div class="modal-footer"><button type="submit" class="btn btn-warning">Confirm Disable</button></div>
            </form>
        </div>
    </div>
</div>

@if(Auth::user()->hasRole('school_admin'))
<div class="modal fade" id="bulkEditModal">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header bg-warning">
                <h5 class="modal-title"><i class="fas fa-lock"></i> Bulk @term('class') Edit — Disabled</h5>
                <button type="button" class="close" data-dismiss="modal">&times;</button>
            </div>
            <div class="modal-body">
                <div class="alert alert-warning mb-0">
                    <h5><i class="fas fa-exclamation-triangle"></i> Data Integrity Protection</h5>
                    <p class="mb-2">Bulk class/section editing has been <strong>permanently disabled</strong> to prevent data corruption in:</p>
                    <ul class="mb-2">
                        <li>Attendance Reports</li>
                        <li>Fee Tracking & Collection</li>
                        <li>Exam Marks & Report Cards</li>
                    </ul>
                    <hr>
                    <p class="mb-0"><strong>Use instead:</strong></p>
                    <ul class="mb-0">
                        <li><a href="{{ route('school.promote-students.index') }}"><i class="fas fa-arrow-up"></i> Promote Students</a> — For end-of-session promotions</li>
                        <li><i class="fas fa-exchange-alt"></i> <strong>Transfer Student</strong> — For mid-session class changes (coming soon)</li>
                    </ul>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>
@endif
@stop

@section('js')
<script>
    $(document).ready(function() {
        // Server-side DataTable via the shared TPL initializer (tpl-datatable.js):
        // toolbar layout, export/colvis buttons and language come from the defaults.
        var table = tplDataTable('#students-table', {
            tplTitle: '<i class="fas fa-users"></i> Student Records',
            tplView: {
                key: 'school-students',
                card: function (d) {
                    return '<div class="sd-grid-card">' +
                        '<div class="sd-gc-head">' + (d.photo || '') +
                            '<div class="sd-gc-id">' +
                                '<div class="sd-gc-name">' + (d.first_name || '') + '</div>' +
                                '<div class="sd-gc-adm">' + (d.admission_no || '') + (d.roll_no ? ' · Roll ' + d.roll_no : '') + '</div>' +
                            '</div>' +
                        '</div>' +
                        '<div class="sd-gc-meta"><span>' + (d.class || '-') + '</span>' + (d.outcome || '') + '</div>' +
                        '<div class="sd-gc-meta"><span>' + (d.father_name || '-') + '</span><span>' + (d.father_phone || '') + '</span></div>' +
                        '<div class="sd-gc-foot">' + (d.total_due || '') + '<span class="sd-gc-actions">' + (d.actions || '') + '</span></div>' +
                    '</div>';
                }
            },
            processing: true,
            serverSide: true,
            ajax: {
                url: "{{ route('school.students.index') }}",
                data: function(d) {
                    d.class_id = $('#class_id').val();
                    d.section_id = $('#section_id').val();
                    d.has_siblings = $('#has_siblings').val();
                    d.enrollment = $('#enrollment').val();
                }
            },
            columns: [
                {
                    data: null,
                    defaultContent: '<button type="button" class="btn btn-xs btn-outline-info toggle-row-btn"><i class="fas fa-chevron-right"></i></button>',
                    orderable: false,
                    searchable: false,
                    className: 'd-table-cell d-lg-none text-center dt-control',
                    width: '5%'
                },
                @if(Auth::user()->hasRole('school_admin'))
                {
                    data: 'checkbox',
                    name: 'checkbox',
                    orderable: false,
                    searchable: false,
                    className: 'd-none d-md-table-cell',
                    width: '3%'
                },
                @endif
                {
                    data: 'admission_no',
                    name: 'admission_no'
                },
                {
                    data: 'roll_no',
                    name: 'roll_no',
                    className: 'd-none d-md-table-cell'
                },
                {
                    data: 'photo',
                    name: 'photo',
                    orderable: false,
                    searchable: false,
                    className: 'd-none d-lg-table-cell'
                },
                {
                    data: 'first_name',
                    name: 'first_name'
                },
                {
                    data: 'class',
                    name: 'class',
                    orderable: false,
                    searchable: false,
                    className: 'd-none d-md-table-cell'
                },
                {
                    data: 'outcome',
                    name: 'outcome',
                    orderable: false,
                    searchable: false,
                    className: 'd-none d-md-table-cell'
                },
                {
                    data: 'siblings',
                    name: 'siblings',
                    orderable: false,
                    searchable: false,
                    className: 'd-none d-lg-table-cell'
                },
                {
                    data: 'father_name',
                    name: 'father_name',
                    className: 'd-none d-lg-table-cell'
                },
                {
                    data: 'father_phone',
                    name: 'father_phone',
                    className: 'd-none d-lg-table-cell'
                },
                {
                    data: 'total_assigned',
                    name: 'total_assigned',
                    orderable: false,
                    searchable: false,
                    className: 'd-none d-md-table-cell'
                },
                {
                    data: 'total_due',
                    name: 'total_due',
                    orderable: false,
                    searchable: false,
                    className: 'd-none d-md-table-cell'
                },
                {
                    data: 'actions',
                    name: 'actions',
                    orderable: false,
                    searchable: false
                }
            ],
            order: [
                [ {{ Auth::user()->hasRole('school_admin') ? '2' : '1' }}, "asc"]
            ],
            language: {
                searchPlaceholder: 'Search students…'
            },
            @if(Auth::user()->hasRole('school_admin'))
            "initComplete": function(settings, json) {
                // Shift bulk action buttons inline with DataTables control buttons
                $('#bulk-actions-container').removeClass('d-none').addClass('d-flex').appendTo('.dt-buttons');
            }
            @endif
        });

        // Function to format child row card
        function formatChildRow(d) {
            var photoHtml = d.photo || '';
            var siblingsHtml = d.siblings || '-';
            
            return `
                <div class="card card-widget widget-user-2 shadow-sm m-3" style="border-radius: 10px; background-color: var(--tpl-bg-soft); border: 1px solid var(--tpl-border); border-left: 4px solid var(--tpl-primary);">
                    <div class="card-body p-3">
                        <div class="row align-items-center">
                            <div class="col-md-2 text-center mb-2 mb-md-0">
                                <div class="d-inline-block p-1 bg-white rounded-circle shadow-sm" style="border: 2px solid var(--tpl-primary-border);">
                                    ${photoHtml}
                                </div>
                            </div>
                            <div class="col-md-10">
                                <div class="row">
                                    <div class="col-sm-4 col-6 mb-2">
                                        <span class="text-muted d-block text-uppercase font-weight-bold" style="font-size: 0.75rem; letter-spacing: 0.5px;">Roll Number</span>
                                        <span class="badge badge-light border text-dark px-2 py-1 mt-1 font-weight-bold" style="font-size: 0.9rem;">${d.roll_no || 'N/A'}</span>
                                    </div>
                                    <div class="col-sm-4 col-6 mb-2">
                                        <span class="text-muted d-block text-uppercase font-weight-bold" style="font-size: 0.75rem; letter-spacing: 0.5px;">Siblings</span>
                                        <div class="mt-1">${siblingsHtml}</div>
                                    </div>
                                    <div class="col-sm-4 col-6 mb-2">
                                        <span class="text-muted d-block text-uppercase font-weight-bold" style="font-size: 0.75rem; letter-spacing: 0.5px;">Father's Name</span>
                                        <span class="font-weight-bold text-dark d-block mt-1"><i class="fas fa-user-tie text-secondary mr-1"></i> ${d.father_name || 'N/A'}</span>
                                    </div>
                                    <div class="col-sm-4 col-6 mb-2">
                                        <span class="text-muted d-block text-uppercase font-weight-bold" style="font-size: 0.75rem; letter-spacing: 0.5px;">Father's Phone</span>
                                        <span class="font-weight-bold text-dark d-block mt-1"><i class="fas fa-phone-alt text-secondary mr-1"></i> ${d.father_phone || 'N/A'}</span>
                                    </div>
                                    <div class="col-sm-4 col-6 mb-2">
                                        <span class="text-muted d-block text-uppercase font-weight-bold" style="font-size: 0.75rem; letter-spacing: 0.5px;">Total Assigned Fees</span>
                                        <span class="badge px-2 py-1 mt-1 font-weight-bold" style="font-size: 0.9rem; background: var(--tpl-primary-soft); color: var(--tpl-primary);">${d.total_assigned || '0.00'}</span>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            `;
        }

        // Handle child row toggle
        $('#students-table tbody').on('click', 'td.dt-control', function () {
            var tr = $(this).closest('tr');
            var row = table.row(tr);
            var btn = $(this).find('button');
            var icon = btn.find('i');

            if (row.child.isShown()) {
                row.child.hide();
                tr.removeClass('shown');
                icon.removeClass('fa-chevron-down').addClass('fa-chevron-right');
                btn.removeClass('btn-info').addClass('btn-outline-info');
            } else {
                row.child(formatChildRow(row.data())).show();
                tr.addClass('shown');
                icon.removeClass('fa-chevron-right').addClass('fa-chevron-down');
                btn.removeClass('btn-outline-info').addClass('btn-info');
            }
        });

        // Handle filter form submission
        $('#filter-form').on('submit', function(e) {
            e.preventDefault();
            table.draw();
        });

        // Function to fetch sections
        function fetchSections(classId, selectedSectionId = null) {
            var sectionSelect = $('#section_id');
            if (!classId) {
                sectionSelect.empty().append('<option value="">-- Select @term('class') First --</option>');
                return;
            }

            var url = '{{ route("school.get-sections", ["class_id" => ":class_id"]) }}';
            url = url.replace(':class_id', classId);

            sectionSelect.empty().append('<option value="">-- Loading... --</option>');
            $.ajax({
                url: url,
                type: "GET",
                dataType: "json",
                success: function(data) {
                    sectionSelect.empty().append('<option value="">-- All @terms('section') --</option>');
                    if (data.length > 0) {
                        $.each(data, function(key, value) {
                            let selected = selectedSectionId == value.id ? 'selected' : '';
                            sectionSelect.append(`<option value="${value.id}" ${selected}>${value.name}</option>`);
                        });
                    }
                }
            });
        }

        // Trigger on page load to populate sections for the pre-selected class
        var initialClassId = $('#class_id').val();
        var initialSectionId = '{{ $selectedSection }}';
        if (initialClassId) {
            fetchSections(initialClassId, initialSectionId);
        }

        // Trigger on class change
        $('#class_id').change(function() {
            fetchSections($(this).val());
        });

        // Setup for Disable Student Modal
        $(document).on('click', '.disable-btn', function() {
            let studentId = $(this).data('student-id');
            let actionUrl = `{{ url('school/students') }}/${studentId}/update-status`;
            $('#disable-student-form').attr('action', actionUrl);
        });

        @if(Auth::user()->hasRole('school_admin'))
        
        function showDynamicAlert(type, message) {
            $('.dynamic-alert').remove(); // remove existing
            var alertHtml = '<div class="alert alert-' + type + ' alert-dismissible dynamic-alert">' +
                            '<button type="button" class="close" data-dismiss="alert" aria-hidden="true">×</button>' +
                            message +
                            '</div>';
            $('.card-body').first().prepend(alertHtml);
            $('html, body').animate({ scrollTop: 0 }, 'fast');
            setTimeout(function() {
                $('.dynamic-alert').fadeOut('slow', function() { $(this).remove(); });
            }, 5000);
        }

        // Checkbox Logic
        $('#check-all').on('click', function() {
            $('.student-checkbox').prop('checked', this.checked);
            toggleBulkButtons();
        });

        table.on('change', '.student-checkbox', function() {
            if ($('.student-checkbox:checked').length == $('.student-checkbox').length) {
                $('#check-all').prop('checked', true);
            } else {
                $('#check-all').prop('checked', false);
            }
            toggleBulkButtons();
        });

        table.on('draw', function() {
            $('#check-all').prop('checked', false);
            toggleBulkButtons();
        });

        function toggleBulkButtons() {
            var checkedCount = $('.student-checkbox:checked').length;
            if (checkedCount > 0) {
                $('#bulk-edit-btn, #bulk-delete-btn').prop('disabled', false);
            } else {
                $('#bulk-edit-btn, #bulk-delete-btn').prop('disabled', true);
            }
        }

        function getSelectedIds() {
            var ids = [];
            $('.student-checkbox:checked').each(function() {
                ids.push($(this).val());
            });
            return ids;
        }

        // Bulk Delete Action
        $('#bulk-delete-btn').on('click', function(e) {
            e.preventDefault();
            var ids = getSelectedIds();
            if (ids.length === 0) return;

            if (confirm('Are you sure you want to delete ' + ids.length + ' selected student(s)? This cannot be undone.')) {
                $.ajax({
                    url: "{{ route('school.students.bulk-delete') }}",
                    type: "POST",
                    data: {
                        _token: "{{ csrf_token() }}",
                        student_ids: ids
                    },
                    success: function(response) {
                        if (response.success) {
                            showDynamicAlert('success', response.message);
                            table.ajax.reload();
                        } else {
                            showDynamicAlert('danger', response.message);
                        }
                    },
                    error: function(xhr) {
                        var err = (xhr.responseJSON && xhr.responseJSON.message) ? xhr.responseJSON.message : "An error occurred.";
                        showDynamicAlert('danger', err);
                    }
                });
            }
        });

        // Bulk Edit — BLOCKED (shows info modal only)
        $('#bulk-edit-btn').on('click', function(e) {
            e.preventDefault();
            $('#bulkEditModal').modal('show');
        });
        @endif
    });
</script>
@stop