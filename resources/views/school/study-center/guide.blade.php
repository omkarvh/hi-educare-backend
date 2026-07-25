@extends('adminlte::page')

@section('title', 'Study Center Guide')

@section('content')
@include('school.study-center.partials.header', ['activeTab' => 'guide'])

<div class="row mt-4">
    <div class="col-md-12">
        <div class="card shadow-sm border-0" style="border-radius: 12px; overflow: hidden;">
            <div class="card-header bg-white border-0 py-4">
                <h4 class="mb-0 font-weight-bold text-dark"><i class="fas fa-book-open text-primary mr-2"></i> Study Center Workflows</h4>
                <p class="text-muted mb-0 mt-2">A comprehensive guide on managing the study center resources and live classes.</p>
            </div>
            
            <div class="card-body p-0">
                <div class="row no-gutters">
                    <!-- Nav Tabs (Vertical) -->
                    <div class="col-md-3 bg-light border-right">
                        <div class="nav flex-column nav-pills p-3" id="v-pills-tab" role="tablist" aria-orientation="vertical">
                            <a class="nav-link active font-weight-bold mb-2" id="v-pills-syllabus-tab" data-toggle="pill" href="#v-pills-syllabus" role="tab"><i class="fas fa-sitemap mr-2"></i> 1. Syllabus</a>
                            <a class="nav-link font-weight-bold mb-2" id="v-pills-classwork-tab" data-toggle="pill" href="#v-pills-classwork" role="tab"><i class="fas fa-chalkboard-teacher mr-2"></i> 2. Classwork</a>
                            <a class="nav-link font-weight-bold mb-2" id="v-pills-homework-tab" data-toggle="pill" href="#v-pills-homework" role="tab"><i class="fas fa-tasks mr-2"></i> 3. Homework</a>
                            <a class="nav-link font-weight-bold mb-2" id="v-pills-live-tab" data-toggle="pill" href="#v-pills-live" role="tab"><i class="fas fa-video mr-2"></i> 4. Live Classes</a>
                        </div>
                    </div>
                    
                    <!-- Tab Content -->
                    <div class="col-md-9">
                        <div class="tab-content p-4" id="v-pills-tabContent">
                            
                            <!-- Syllabus -->
                            <div class="tab-pane fade show active" id="v-pills-syllabus" role="tabpanel">
                                <h5><i class="fas fa-sitemap text-primary mr-2"></i> Manage Syllabus</h5>
                                <hr>
                                <p>The syllabus module allows teachers and administrators to map out the academic curriculum for the session.</p>
                                <ul class="text-muted">
                                    <li class="mb-2"><strong>Add Units & Topics:</strong> Create a hierarchical structure of chapters and topics for each class and subject.</li>
                                    <li class="mb-2"><strong>Track Progress:</strong> Mark topics as completed as the academic year progresses.</li>
                                    <li class="mb-2"><strong>Visibility:</strong> Parents and students can view the syllabus structure from their portals.</li>
                                </ul>
                            </div>
                            
                            <!-- Classwork -->
                            <div class="tab-pane fade" id="v-pills-classwork" role="tabpanel">
                                <h5><i class="fas fa-chalkboard-teacher text-primary mr-2"></i> Classwork & Logbook</h5>
                                <hr>
                                <p>Classwork acts as the daily logbook for teachers, recording what was taught in class.</p>
                                <ul class="text-muted">
                                    <li class="mb-2"><strong>Daily Logging:</strong> Teachers log daily class activities and link them to syllabus topics.</li>
                                    <li class="mb-2"><strong>Attachments:</strong> Upload photos of the blackboard or notes shared during the lecture.</li>
                                    <li class="mb-2"><strong>Parent Updates:</strong> Parents can see what their child learned in class today, keeping them involved in academics.</li>
                                </ul>
                            </div>

                            <!-- Homework -->
                            <div class="tab-pane fade" id="v-pills-homework" role="tabpanel">
                                <h5><i class="fas fa-tasks text-primary mr-2"></i> Homework & Assignments</h5>
                                <hr>
                                <p>Assign, track, and evaluate student homework assignments directly on the platform.</p>
                                <ul class="text-muted">
                                    <li class="mb-2"><strong>Create Assignment:</strong> Set due dates, max marks, and attach reference files.</li>
                                    <li class="mb-2"><strong>Student Submission:</strong> Students upload their answers via the mobile app or web portal.</li>
                                    <li class="mb-2"><strong>Evaluation:</strong> Review submissions, assign marks, and leave feedback comments for each student.</li>
                                </ul>
                            </div>
                            
                            <!-- Live Classes -->
                            <div class="tab-pane fade" id="v-pills-live" role="tabpanel">
                                <h5><i class="fas fa-video text-primary mr-2"></i> Live Classes (Jitsi Integration)</h5>
                                <hr>
                                <p>Conduct virtual online classes with integrated video conferencing.</p>
                                <ul class="text-muted">
                                    <li class="mb-2"><strong>Schedule Sessions:</strong> Plan a live class in advance with a specific start time and duration.</li>
                                    <li class="mb-2"><strong>One-Click Join:</strong> Students and staff can join the session directly without installing additional apps.</li>
                                    <li class="mb-2"><strong>Attendance Tracking:</strong> The system automatically logs when participants join and leave the room.</li>
                                </ul>
                            </div>
                            
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@stop

@section('css')
<style>
    .nav-pills .nav-link {
        color: #475569;
        border-radius: 6px;
        padding: 12px 16px;
        transition: all 0.2s ease;
    }
    .nav-pills .nav-link:hover {
        background-color: #f1f5f9;
        color: #0f172a;
    }
    .nav-pills .nav-link.active {
        background-color: #e0f2fe;
        color: #0284c7;
        border-left: 4px solid #0284c7;
    }
</style>
@stop
