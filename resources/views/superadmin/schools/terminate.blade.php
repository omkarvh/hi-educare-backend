@extends('adminlte::page')

@section('title', 'Terminate School')

@section('content_header')
    <div class="d-flex justify-content-between align-items-center">
        <h1><i class="fas fa-exclamation-triangle text-danger mr-2"></i> Terminate Account</h1>
        <a href="{{ route('superadmin.schools.index') }}" class="btn btn-outline-secondary">
            <i class="fas fa-arrow-left mr-1"></i> Cancel & Go Back
        </a>
    </div>
@stop

@section('content')
<div class="row">
    <div class="col-lg-8 mx-auto">
        @if (session('error'))
        <div class="alert alert-danger alert-dismissible fade show">
            <button type="button" class="close" data-dismiss="alert">&times;</button>
            <i class="fas fa-ban"></i> {{ session('error') }}
        </div>
        @endif
        <div class="card card-danger card-outline shadow-lg">
            <div class="card-header bg-danger text-white">
                <h3 class="card-title font-weight-bold">
                    <i class="fas fa-skull-crossbones mr-2"></i> Critical Warning
                </h3>
            </div>
            
            <div class="card-body">
                <h4 class="text-center mb-4">You are about to permanently destroy <strong>{{ $school->name }}</strong></h4>
                
                <p class="text-muted text-center mb-4">
                    This action is <strong>irreversible</strong>. All relational databases, physical file uploads, and settings linked to this school will be purged entirely from the system.
                </p>

                <h5 class="text-danger font-weight-bold border-bottom pb-2 mb-3">Data to be Purged:</h5>
                
                <div class="row text-center mb-4">
                    <div class="col-md-3 col-sm-6 mb-3">
                        <div class="border rounded p-3 bg-light h-100">
                            <i class="fas fa-users fa-2x text-primary mb-2"></i>
                            <h3 class="mb-0">{{ number_format($stats['students']) }}</h3>
                            <small class="text-muted text-uppercase font-weight-bold">Students</small>
                        </div>
                    </div>
                    <div class="col-md-3 col-sm-6 mb-3">
                        <div class="border rounded p-3 bg-light h-100">
                            <i class="fas fa-chalkboard-teacher fa-2x text-info mb-2"></i>
                            <h3 class="mb-0">{{ number_format($stats['staff']) }}</h3>
                            <small class="text-muted text-uppercase font-weight-bold">Staff</small>
                        </div>
                    </div>
                    <div class="col-md-3 col-sm-6 mb-3">
                        <div class="border rounded p-3 bg-light h-100">
                            <i class="fas fa-file-invoice-dollar fa-2x text-success mb-2"></i>
                            <h3 class="mb-0">{{ number_format($stats['fee_deposits']) }}</h3>
                            <small class="text-muted text-uppercase font-weight-bold">Fee Records</small>
                        </div>
                    </div>
                    <div class="col-md-3 col-sm-6 mb-3">
                        <div class="border rounded p-3 bg-light h-100">
                            <i class="fas fa-calendar-check fa-2x text-warning mb-2"></i>
                            <h3 class="mb-0">{{ number_format($stats['student_attendance'] + $stats['staff_attendance']) }}</h3>
                            <small class="text-muted text-uppercase font-weight-bold">Attendance</small>
                        </div>
                    </div>
                </div>

                <div class="row text-center mb-4">
                    <div class="col-md-3 col-sm-6 mb-3">
                        <div class="border rounded p-3 bg-light h-100">
                            <i class="fas fa-book fa-2x text-indigo mb-2"></i>
                            <h3 class="mb-0">{{ number_format($stats['homework']) }}</h3>
                            <small class="text-muted text-uppercase font-weight-bold">Homework</small>
                        </div>
                    </div>
                    <div class="col-md-3 col-sm-6 mb-3">
                        <div class="border rounded p-3 bg-light h-100">
                            <i class="fas fa-book-reader fa-2x text-teal mb-2"></i>
                            <h3 class="mb-0">{{ number_format($stats['library_books']) }}</h3>
                            <small class="text-muted text-uppercase font-weight-bold">Library Books</small>
                        </div>
                    </div>
                    <div class="col-md-3 col-sm-6 mb-3">
                        <div class="border rounded p-3 bg-light h-100">
                            <i class="fas fa-user-shield fa-2x text-dark mb-2"></i>
                            <h3 class="mb-0">{{ number_format($stats['users']) }}</h3>
                            <small class="text-muted text-uppercase font-weight-bold">Users</small>
                        </div>
                    </div>
                    <div class="col-md-3 col-sm-6 mb-3">
                        <div class="border rounded p-3 bg-danger h-100 text-white">
                            <i class="fas fa-folder-open fa-2x mb-2"></i>
                            <h3 class="mb-0">{{ number_format($totalFiles) }}</h3>
                            <small class="text-uppercase font-weight-bold">Files ({{ $totalFileSizeMB }} MB)</small>
                        </div>
                    </div>
                </div>

                <div class="alert alert-warning">
                    <h5><i class="icon fas fa-info-circle"></i> Confirm Deletion</h5>
                    To confirm the permanent deletion of this school and all of its associated data, please type the school's name exactly as shown below:
                    <br><br>
                    <strong>School Name: </strong> <span class="badge badge-dark text-lg px-2 py-1 user-select-all">{{ $school->name }}</span>
                </div>

                @if(config('app.demo_mode'))
                <div class="alert alert-secondary border mt-4 mb-0 text-center">
                    <i class="fas fa-lock mr-1"></i> <strong>Disabled in demo mode.</strong>
                    Terminating a school is turned off while the platform runs in demo mode for security.
                </div>
                @else
                <form action="{{ route('superadmin.schools.destroy', $school->id) }}" method="POST" id="terminate-form">
                    @csrf
                    @method('DELETE')

                    <div class="form-group mt-4">
                        <input type="text" class="form-control form-control-lg text-center" id="confirm_name" placeholder="Type school name here to confirm..." autocomplete="off">
                    </div>

                    <button type="submit" class="btn btn-danger btn-lg btn-block mt-4 shadow font-weight-bold" id="delete-btn" disabled>
                        <i class="fas fa-trash-alt mr-2"></i> Permanently Destroy Data & Account
                    </button>
                </form>
                @endif
            </div>
        </div>
    </div>
</div>
@stop

@section('js')
@unless(config('app.demo_mode'))
<script>
    document.addEventListener('DOMContentLoaded', function() {
        const expectedName = @json($school->name);
        const inputField = document.getElementById('confirm_name');
        const deleteBtn = document.getElementById('delete-btn');

        inputField.addEventListener('input', function() {
            if (this.value.trim() === expectedName.trim()) {
                deleteBtn.removeAttribute('disabled');
                deleteBtn.classList.remove('btn-danger');
                deleteBtn.classList.add('btn-dark'); // Makes it pop when enabled
            } else {
                deleteBtn.setAttribute('disabled', 'disabled');
                deleteBtn.classList.remove('btn-dark');
                deleteBtn.classList.add('btn-danger');
            }
        });

        document.getElementById('terminate-form').addEventListener('submit', function(e) {
            if (inputField.value.trim() !== expectedName.trim()) {
                e.preventDefault();
                alert('Please type the school name correctly to confirm.');
            }
        });
    });
</script>
@endunless
@stop
