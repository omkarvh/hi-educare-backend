@extends('adminlte::page')

@section('title', 'Biometric User Mapping')

@section('content_header')
    <div class="d-flex justify-content-between align-items-center">
        <h1 class="mb-0"><i class="fas fa-users-cog mr-2"></i> User Mapping: {{ $device->name }}</h1>
        <div>
            <button class="btn btn-info btn-sm mr-1" data-toggle="modal" data-target="#howItWorksModal">
                <i class="fas fa-question-circle mr-1"></i> How it Works
            </button>
            <a href="{{ route('school.biometric.devices.control_panel', $device->id) }}" class="btn btn-secondary btn-sm mr-1">
                <i class="fas fa-arrow-left mr-1"></i> Back to Control Panel
            </a>
            <button class="btn btn-primary btn-sm" onclick="syncUsers()">
                <i class="fas fa-sync mr-1"></i> Refresh Device Users
            </button>
        </div>
    </div>
@stop

@section('content')
    <!-- Device Users List -->
    <div class="card card-primary card-outline shadow mb-4">
        <div class="card-header">
            <h3 class="card-title">Biometric Device Users</h3>
        </div>
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-bordered table-striped table-hover" id="usersTable" width="100%" cellspacing="0">
                    <thead>
                        <tr>
                            <th>Biometric ID</th>
                            <th>Name on Device</th>
                            <th>Role</th>
                            <th>Status</th>
                            <th>Mapped To</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($deviceUsers as $user)
                        @php
                        $student = $user->student;
                        $staff = $user->staff;
                        $mappedUser = $student ?: $staff;
                        $isMapped = !is_null($mappedUser);
                        $safeId = str_replace(' ', '_', $user->biometric_id);
                        @endphp
                        <tr id="row-{{ $safeId }}" data-bio-id="{{ $user->biometric_id }}">
                            <td>{{ $user->biometric_id }}</td>
                            <td>{{ $user->name }}</td>
                            <td>{{ $user->role == 0 ? 'User' : 'Admin' }}</td>
                            <td>
                                @if($isMapped)
                                <span class="badge badge-success">Mapped</span>
                                @else
                                <span class="badge badge-warning">Unmapped</span>
                                @endif
                            </td>
                            <td id="mapped-name-{{ $safeId }}">
                                @if($mappedUser)
                                @if($student)
                                <strong>{{ $student->first_name }} {{ $student->last_name }}</strong><br>
                                <small class="text-muted">
                                    {{ $student->currentSession->schoolClass->name ?? '' }}
                                    ({{ $student->currentSession->section->name ?? '' }}) -
                                    Adm: {{ $student->admission_no }}
                                </small>
                                @else
                                <strong>{{ $staff->user->name ?? 'Unknown' }}</strong><br>
                                <small class="text-muted">Staff - {{ $staff->designation }}</small>
                                @endif
                                @else
                                -
                                @endif
                            </td>
                            <td>
                                <button class="btn btn-sm btn-info" onclick="openMapModal('{{ $user->biometric_id }}', '{{ $user->name }}')">
                                    <i class="fas fa-link"></i> Map
                                </button>
                            </td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- Mapping Modal -->
    <div class="modal fade" id="mapModal" tabindex="-1" role="dialog" aria-labelledby="mapModalLabel" aria-hidden="true">
        <div class="modal-dialog" role="document">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="mapModalLabel">Map User</h5>
                    <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
                <div class="modal-body">
                    <p>Mapping Device User ID: <strong id="modal-bio-id"></strong> (<span id="modal-bio-name"></span>)</p>

                    <div class="form-group">
                        <label>User Type</label>
                        <select class="form-control" id="map-type" onchange="toggleFilters()">
                            <option value="student">Student</option>
                            <option value="staff">Staff Member</option>
                        </select>
                    </div>

                    <!-- Student Filters -->
                    <div id="student-filters">
                        <div class="form-group">
                            <label>@term('class')</label>
                            <select class="form-control" id="filter-class" onchange="loadSections()">
                                <option value="">Select @term('class')</option>
                                @foreach($classes as $class)
                                <option value="{{ $class->id }}">{{ $class->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="form-group">
                            <label>@term('section')</label>
                            <select class="form-control" id="filter-section" onchange="loadStudents()">
                                <option value="">Select @term('section')</option>
                            </select>
                        </div>
                    </div>

                    <div class="form-group">
                        <label id="search-label">Select Student</label>
                        <select class="form-control" id="map-search" style="width: 100%"></select>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-dismiss="modal">Close</button>
                    <button type="button" class="btn btn-primary" onclick="saveMapping()">Save Mapping</button>
                </div>
            </div>
        </div>
    </div>

    <!-- How it Works Modal -->
    <div class="modal fade" id="howItWorksModal" tabindex="-1" role="dialog" aria-labelledby="howItWorksModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-lg" role="document">
            <div class="modal-content">
                <div class="modal-header bg-info text-white">
                    <h5 class="modal-title" id="howItWorksModalLabel"><i class="fas fa-question-circle mr-2"></i> How User Mapping Works</h5>
                    <button type="button" class="close text-white" data-dismiss="modal" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
                <div class="modal-body">

                    <!-- Overview -->
                    <div class="callout callout-info">
                        <h5><i class="fas fa-info-circle mr-1"></i> What is User Mapping?</h5>
                        <p class="mb-0">User Mapping links the <strong>Biometric ID</strong> stored on the device to a <strong>Student</strong> or <strong>Staff</strong> record in your school database. Without mapping, attendance punches cannot be attributed to the correct person.</p>
                    </div>

                    <!-- Step-by-Step -->
                    <h5 class="mt-4 mb-3"><i class="fas fa-list-ol mr-1 text-primary"></i> Step-by-Step Process</h5>

                    <div class="timeline">
                        <!-- Step 1 -->
                        <div class="d-flex mb-3">
                            <div class="mr-3">
                                <span class="badge badge-primary" style="width:32px;height:32px;line-height:32px;font-size:14px;border-radius:50%;display:inline-block;text-align:center;">1</span>
                            </div>
                            <div>
                                <strong>Sync Device Users</strong>
                                <p class="text-muted mb-0">Click <span class="badge badge-primary"><i class="fas fa-sync"></i> Refresh Device Users</span> to command the device to push its registered user list to the server. This fetches all fingerprint/face IDs from the device.</p>
                            </div>
                        </div>

                        <!-- Step 2 -->
                        <div class="d-flex mb-3">
                            <div class="mr-3">
                                <span class="badge badge-primary" style="width:32px;height:32px;line-height:32px;font-size:14px;border-radius:50%;display:inline-block;text-align:center;">2</span>
                            </div>
                            <div>
                                <strong>Identify Unmapped Users</strong>
                                <p class="text-muted mb-0">Users with a <span class="badge badge-warning">Unmapped</span> status need to be linked to a school record. Users with <span class="badge badge-success">Mapped</span> are already linked.</p>
                            </div>
                        </div>

                        <!-- Step 3 -->
                        <div class="d-flex mb-3">
                            <div class="mr-3">
                                <span class="badge badge-primary" style="width:32px;height:32px;line-height:32px;font-size:14px;border-radius:50%;display:inline-block;text-align:center;">3</span>
                            </div>
                            <div>
                                <strong>Click "Map" Button</strong>
                                <p class="text-muted mb-0">Click the <span class="badge badge-info"><i class="fas fa-link"></i> Map</span> button next to any user. A modal will open.</p>
                            </div>
                        </div>

                        <!-- Step 4 -->
                        <div class="d-flex mb-3">
                            <div class="mr-3">
                                <span class="badge badge-primary" style="width:32px;height:32px;line-height:32px;font-size:14px;border-radius:50%;display:inline-block;text-align:center;">4</span>
                            </div>
                            <div>
                                <strong>Select User Type & Record</strong>
                                <p class="text-muted mb-0">
                                    Choose <strong>Student</strong> or <strong>Staff</strong>. For students, select the @term('class') → @term('section') → Student. For staff, search by name. Then click <strong>Save Mapping</strong>.
                                </p>
                            </div>
                        </div>

                        <!-- Step 5 -->
                        <div class="d-flex mb-3">
                            <div class="mr-3">
                                <span class="badge badge-success" style="width:32px;height:32px;line-height:32px;font-size:14px;border-radius:50%;display:inline-block;text-align:center;">✓</span>
                            </div>
                            <div>
                                <strong>Attendance Auto-Processing</strong>
                                <p class="text-muted mb-0">Once mapped, every time this person punches on the device, the system will automatically record their attendance under the correct student/staff record.</p>
                            </div>
                        </div>
                    </div>

                    <hr>

                    <!-- Important Notes -->
                    <h5 class="mt-3 mb-3"><i class="fas fa-exclamation-triangle mr-1 text-warning"></i> Important Notes</h5>

                    <div class="row">
                        <div class="col-md-6">
                            <div class="card card-outline card-warning shadow-sm mb-3">
                                <div class="card-body py-2">
                                    <strong><i class="fas fa-fingerprint mr-1 text-primary"></i> One-to-One Mapping</strong>
                                    <p class="text-muted small mb-0">Each Biometric ID maps to exactly one student or staff member. Re-mapping overwrites the previous link.</p>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="card card-outline card-warning shadow-sm mb-3">
                                <div class="card-body py-2">
                                    <strong><i class="fas fa-sync mr-1 text-info"></i> Multi-Device Support</strong>
                                    <p class="text-muted small mb-0">If a user is registered on multiple devices, you must map them on each device separately.</p>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="card card-outline card-warning shadow-sm mb-3">
                                <div class="card-body py-2">
                                    <strong><i class="fas fa-user-plus mr-1 text-success"></i> New Enrollments</strong>
                                    <p class="text-muted small mb-0">After registering new fingerprints on the device, click "Refresh Device Users" to pull the new IDs.</p>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="card card-outline card-warning shadow-sm mb-3">
                                <div class="card-body py-2">
                                    <strong><i class="fas fa-exclamation-circle mr-1 text-danger"></i> Unmapped = No Attendance</strong>
                                    <p class="text-muted small mb-0">Unmapped biometric IDs will still log punches, but attendance won't be marked until the ID is mapped.</p>
                                </div>
                            </div>
                        </div>
                    </div>

                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-dismiss="modal">Got it!</button>
                </div>
            </div>
        </div>
    </div>

@endsection

@section('js')
<script>
    var currentBioId = null;

    $(document).ready(function() {
        $('#usersTable').DataTable();

        // Initial setup
        $('#map-search').select2({
            placeholder: 'Select Student'
        });
        toggleFilters();
    });

    function toggleFilters() {
        var type = $('#map-type').val();
        if (type === 'student') {
            $('#student-filters').show();
            $('#search-label').text('Select Student');
            // Reset searches
            $('#map-search').empty().trigger('change');
            $('#filter-class').val('');
            $('#filter-section').empty().append('<option value="">Select @term('section')</option>');
        } else {
            $('#student-filters').hide();
            $('#search-label').text('Select Staff Member');

            // Populate Staff locally
            populateStaffDropdown();
        }
    }

    function populateStaffDropdown() {
        $('#map-search').empty();
        $('#map-search').select2('destroy');

        var staffList = @json($allStaff);

        $('#map-search').append('<option value="">Select Staff Member</option>');

        staffList.forEach(function(staff) {
            var name = (staff.user && staff.user.name) ? staff.user.name : "Unknown Staff";
            var label = name + ' (' + (staff.designation || 'Staff') + ')';
            $('#map-search').append('<option value="' + staff.id + '">' + label + '</option>');
        });

        $('#map-search').select2({
            placeholder: 'Search Staff Member...',
            width: '100%'
        });
    }

    function loadSections() {
        var classId = $('#filter-class').val();
        $('#filter-section').empty().append('<option value="">Loading...</option>');

        if (!classId) {
            $('#filter-section').empty().append('<option value="">Select @term('section')</option>');
            return;
        }

        var url = '{{ url("school/get-sections") }}/' + classId;

        $.ajax({
            url: url,
            type: 'GET',
            success: function(data) {
                $('#filter-section').empty().append('<option value="">Select @term('section')</option>');
                if (data.length === 0) {
                    $('#filter-section').append('<option value="" disabled>No @terms('section') Found</option>');
                }
                $.each(data, function(key, val) {
                    $('#filter-section').append('<option value="' + val.id + '">' + val.name + '</option>');
                });
            },
            error: function(xhr) {
                console.error("Error loading sections", xhr);
                $('#filter-section').empty().append('<option value="">Error</option>');
            }
        });
    }

    function loadStudents() {
        var sectionId = $('#filter-section').val();

        if (!sectionId) return;

        $('#map-search').empty().append('<option value="">Loading...</option>');

        var url = '{{ url("school/get-students-by-section") }}/' + sectionId;

        $.ajax({
            url: url,
            type: 'GET',
            success: function(data) {
                $('#map-search').empty().append('<option value="">Select Student</option>');

                if (data.length === 0) {
                    $('#map-search').append('<option value="" disabled>No Students Found</option>');
                }

                $.each(data, function(key, val) {
                    var label = val.first_name + ' ' + (val.last_name || '') + ' (Roll: ' + (val.roll_no || 'N/A') + ')';
                    $('#map-search').append('<option value="' + val.id + '">' + label + '</option>');
                });

                // Re-init Select2 locally
                $('#map-search').select2('destroy');
                $('#map-search').select2({
                    placeholder: 'Select Student'
                });
            },
            error: function(xhr) {
                console.error("Error loading students", xhr);
                $('#map-search').empty().append('<option value="">Error Loading Students</option>');
            }
        });
    }

    function openMapModal(id, name) {
        currentBioId = id;
        $('#modal-bio-id').text(id);
        $('#modal-bio-name').text(name);

        // Reset state
        $('#map-type').val('student').trigger('change');

        $('#mapModal').modal('show');
    }

    function saveMapping() {
        var recordId = $('#map-search').val();
        var type = $('#map-type').val();

        if (!recordId) {
            alert("Please select a user to map.");
            return;
        }

        $.ajax({
            url: '{{ route("school.biometric.devices.map_user") }}',
            type: 'POST',
            data: {
                _token: '{{ csrf_token() }}',
                biometric_id: currentBioId,
                device_id: '{{ $device->id }}',
                user_type: type,
                record_id: recordId
            },
            success: function(response) {
                if (response.success) {
                    // Update UI immediately using safe ID
                    var safeId = currentBioId.replace(/ /g, '_');
                    var selectedName = $('#map-search option:selected').text();
                    $('#row-' + safeId).find('.badge').removeClass('badge-warning').addClass('badge-success').text('Mapped');
                    $('#mapped-name-' + safeId).html('<strong>' + selectedName + '</strong>');
                    $('#mapModal').modal('hide');

                    toastr.success('Mapping saved successfully!');

                    // Reload after a short delay to ensure consistency
                    setTimeout(function() {
                        location.reload();
                    }, 1000);
                } else {
                    toastr.error(response.error || 'Failed to save mapping.');
                }
            },
            error: function() {
                toastr.error('Failed to save mapping.');
            }
        });
    }

    function syncUsers() {
        if (confirm("This will command the device to push its user list to the server. Continue?")) {
            $.post('{{ route("school.biometric.devices.command", $device->id) }}', {
                _token: '{{ csrf_token() }}',
                command: 'get_users'
            }, function() {
                toastr.info('Command queued. Please wait a moment and refresh this page.');
            });
        }
    }
</script>
@endsection