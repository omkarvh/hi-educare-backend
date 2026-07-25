@extends('adminlte::page')

@section('title', 'Enquiry Details')

@section('content_header')
    <h3>Enquiry Details: {{ $enquiry->student_name }}</h3>
@stop

@section('content')
<div class="row">
    <!-- Left Column: Basic Info & Payment -->
    <div class="col-md-7">
        <!-- Basic Details Card -->
        <div class="card card-primary card-outline">
            <div class="card-header">
                <h3 class="card-title"><i class="fas fa-user-graduate"></i> Basic Information</h3>
            </div>
            <div class="card-body p-0">
                
                
        <!-- Add Photo Display -->
        <div class="text-center p-3 bg-light border-bottom">
            @if($enquiry->photo)
                <img src="{{ \App\Support\Media::url($enquiry->photo) }}" alt="Student Photo" class="img-thumbnail rounded-circle" style="width: 120px; height: 120px; object-fit: cover;">
            @else
                <div class="d-inline-flex align-items-center justify-content-center bg-secondary rounded-circle" style="width: 120px; height: 120px;">
                    <i class="fas fa-user fa-3x text-white"></i>
                </div>
            @endif
        </div>

                
                
                
                <table class="table table-striped">
                    <tr>
                        <th style="width: 35%">Student Name</th>
                        <td>{{ $enquiry->student_name }}</td>
                    </tr>
                    <tr>
                        <th>@term('class') Applied</th>
                        <td>{{ $enquiry->class_name }}</td>
                    </tr>
                    <tr>
                        <th>Parent Name</th>
                        <td>{{ $enquiry->parent_name }}</td>
                    </tr>
                    <tr>
                        <th>Contact</th>
                        <td>
                            <i class="fas fa-phone fa-xs text-muted"></i> {{ $enquiry->phone }} <br> 
                            @if($enquiry->email) <i class="fas fa-envelope fa-xs text-muted"></i> <small>{{ $enquiry->email }}</small> @endif
                        </td>
                    </tr>
                    <tr>
                        <th>Enquiry Date</th>
                        <td>{{ $enquiry->enquiry_date ? $enquiry->enquiry_date->format('d M, Y') : 'N/A' }}</td>
                    </tr>
                    <tr>
                        <th>Current Status</th>
                        <td>
                            @php
                                $statusColor = match($enquiry->status) {
                                    'Pending' => 'warning',
                                    'Followed-up' => 'info',
                                    'Admitted' => 'success',
                                    'Lost' => 'danger',
                                    default => 'secondary',
                                };
                            @endphp
                            <span class="badge badge-{{ $statusColor }}">{{ $enquiry->status }}</span>
                        </td>
                    </tr>
                    <tr>
                        <th>Next Follow-up</th>
                        <td>
                            @if($enquiry->follow_up_date)
                                <span class="{{ $enquiry->follow_up_date->isPast() ? 'text-danger font-weight-bold' : 'text-success' }}">
                                    {{ $enquiry->follow_up_date->format('d M, Y') }}
                                    @if($enquiry->follow_up_date->isPast()) <small>(Overdue)</small> @endif
                                </span>
                            @else
                                <span class="text-muted">Not set</span>
                            @endif
                        </td>
                    </tr>
                    <tr>
                        <th>Assigned Staff</th>
                        <td>{{ $enquiry->assignedStaff->user->name ?? 'Unassigned' }}</td>
                    </tr>
                    <tr>
                        <th>Address/Notes</th>
                        <td>{{ $enquiry->notes ?? 'N/A' }}</td>
                    </tr>
                </table>
            </div>
        </div>

        <!-- Payment Details Card -->
        <div class="card card-warning card-outline">
            <div class="card-header">
                <h3 class="card-title"><i class="fas fa-wallet"></i> Payment Details</h3>
            </div>
            <div class="card-body">
                <div class="row text-center">
                    <div class="col-sm-4 border-right">
                        <div class="description-block">
                            <h5 class="description-header text-success">
                                {{ $enquiry->school->currency_symbol ?? 'â‚¹' }}{{ number_format((float)$enquiry->admission_fee, 2) }}
                            </h5>
                            <span class="description-text">AMOUNT</span>
                        </div>
                    </div>
                    <div class="col-sm-4 border-right">
                        <div class="description-block">
                            <h5 class="description-header text-primary">
                                {{ $enquiry->transaction_id ?? 'N/A' }}
                            </h5>
                            <span class="description-text">TRX ID</span>
                        </div>
                    </div>
                    <div class="col-sm-4">
                        <div class="description-block">
                            <h5 class="description-header">
                                @if($enquiry->payment_status == 'Verified')
                                    <span class="badge badge-success">VERIFIED</span>
                                @elseif($enquiry->payment_status == 'Rejected')
                                    <span class="badge badge-danger">REJECTED</span>
                                @elseif($enquiry->payment_status == 'Paid')
                                    <span class="badge badge-info">PAID</span>
                                @else
                                    <span class="badge badge-secondary">{{ $enquiry->payment_status ?? 'N/A' }}</span>
                                @endif
                            </h5>
                            <span class="description-text">STATUS</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- ============================================ -->
        <!-- FOLLOW-UP HISTORY + ADD FOLLOW-UP -->
        <!-- ============================================ -->
        <div class="card card-success card-outline">
            <div class="card-header">
                <h3 class="card-title"><i class="fas fa-comments"></i> Follow-up History</h3>
                <div class="card-tools">
                    <button type="button" class="btn btn-sm btn-primary" data-toggle="modal" data-target="#addFollowUpModal">
                        <i class="fas fa-plus"></i> Add Follow-up
                    </button>
                </div>
            </div>
            <div class="card-body p-0">
                @if($enquiry->followUps->count() > 0)
                <div class="timeline timeline-inverse p-3">
                    @foreach($enquiry->followUps as $followUp)
                    <div class="time-label">
                        <span class="bg-info">{{ $followUp->follow_up_date->format('d M, Y') }}</span>
                    </div>
                    <div>
                        @php
                            $iconClass = match($followUp->response) {
                                'Interested' => 'fas fa-thumbs-up bg-success',
                                'Not Interested' => 'fas fa-thumbs-down bg-danger',
                                'Call Back' => 'fas fa-phone bg-warning',
                                'No Response' => 'fas fa-phone-slash bg-secondary',
                                default => 'fas fa-question bg-info',
                            };
                            $responseBadge = match($followUp->response) {
                                'Interested' => 'success',
                                'Not Interested' => 'danger',
                                'Call Back' => 'warning',
                                'No Response' => 'secondary',
                                default => 'info',
                            };
                        @endphp
                        <i class="{{ $iconClass }}"></i>
                        <div class="timeline-item">
                            <span class="time">
                                <i class="fas fa-clock"></i> {{ $followUp->created_at->diffForHumans() }}
                            </span>
                            <h3 class="timeline-header">
                                <span class="badge badge-{{ $responseBadge }}">{{ $followUp->response }}</span>
                                @if($followUp->creator)
                                    <small class="text-muted ml-2">by {{ $followUp->creator->name }}</small>
                                @endif
                            </h3>
                            @if($followUp->notes)
                            <div class="timeline-body">
                                {{ $followUp->notes }}
                            </div>
                            @endif
                            @if($followUp->next_follow_up_date)
                            <div class="timeline-footer">
                                <small class="text-muted">
                                    <i class="fas fa-calendar-alt"></i> Next follow-up: 
                                    <strong>{{ $followUp->next_follow_up_date->format('d M, Y') }}</strong>
                                </small>
                            </div>
                            @endif
                        </div>
                    </div>
                    @endforeach
                    <div><i class="fas fa-clock bg-gray"></i></div>
                </div>
                @else
                <div class="text-center py-4 text-muted">
                    <i class="fas fa-comment-slash fa-2x mb-2 d-block"></i>
                    <p>No follow-ups recorded yet. Click "Add Follow-up" to log your first interaction.</p>
                </div>
                @endif
            </div>
        </div>
    </div>

    <!-- Right Column: Custom Fields & Actions -->
    <div class="col-md-5">
        
        <!-- Custom Dynamic Fields -->
        <div class="card card-info card-outline">
            <div class="card-header">
                <h3 class="card-title"><i class="fas fa-clipboard-list"></i> Additional Data</h3>
            </div>
            <div class="card-body p-0">
                <table class="table table-bordered table-sm">
                    @php
                        // Robust check: If Model cast failed, decode manually
                        $customData = is_string($enquiry->custom_values) 
                                      ? json_decode($enquiry->custom_values, true) 
                                      : $enquiry->custom_values;
                    @endphp

                    @if(!empty($customData) && is_array($customData))
                        @foreach($customData as $key => $value)
                        <tr>
                            <th class="bg-light" style="width: 40%">
                                {{ ucwords(str_replace(['custom_', '_'], ['',' '], $key)) }}
                            </th>
                            <td>
                                @if(is_string($value) && Str::startsWith($value, 'admission_documents/'))
                                    <a href="{{ \App\Support\Media::url($value) }}" target="_blank" class="btn btn-sm btn-info"><i class="fas fa-file-download"></i> View File</a>
                                @else
                                    {{ is_array($value) ? implode(', ', $value) : $value }}
                                @endif
                            </td>
                        </tr>
                        @endforeach
                    @else
                        <tr>
                            <td colspan="2" class="text-center text-muted p-3">
                                No additional data captured.
                            </td>
                        </tr>
                    @endif
                </table>
            </div>
        </div>

        <!-- Actions Card -->
        <div class="card">
            <div class="card-body">
                <a href="{{ route('school.front-office.admission-enquiries.edit', $enquiry->id) }}" class="btn btn-primary btn-block mb-2">
                    <i class="fas fa-edit"></i> Edit / Verify Payment
                </a>
                <button type="button" class="btn btn-success btn-block mb-2" data-toggle="modal" data-target="#addFollowUpModal">
                    <i class="fas fa-phone"></i> Add Follow-up
                </button>
                <a href="{{ route('school.front-office.admission-enquiries.index') }}" class="btn btn-default btn-block">
                    <i class="fas fa-arrow-left"></i> Back to List
                </a>
            </div>
        </div>

        <!-- Quick Stats -->
        <div class="card card-outline card-secondary">
            <div class="card-header">
                <h3 class="card-title"><i class="fas fa-chart-bar"></i> Enquiry Stats</h3>
            </div>
            <div class="card-body">
                <div class="d-flex justify-content-between mb-2">
                    <span class="text-muted">Total Follow-ups</span>
                    <strong>{{ $enquiry->followUps->count() }}</strong>
                </div>
                <div class="d-flex justify-content-between mb-2">
                    <span class="text-muted">Days Since Enquiry</span>
                    <strong>{{ $enquiry->enquiry_date ? (int) $enquiry->enquiry_date->diffInDays(now()) : 'â€”' }}</strong>
                </div>
                <div class="d-flex justify-content-between">
                    <span class="text-muted">Last Response</span>
                    @if($enquiry->followUps->first())
                        @php $lastResponse = $enquiry->followUps->first()->response; @endphp
                        <span class="badge badge-{{ match($lastResponse) { 'Interested' => 'success', 'Not Interested' => 'danger', 'Call Back' => 'warning', 'No Response' => 'secondary', default => 'info' } }}">{{ $lastResponse }}</span>
                    @else
                        <span class="text-muted">â€”</span>
                    @endif
                </div>
            </div>
        </div>
    </div>
</div>

<!-- ============================================ -->
<!-- ADD FOLLOW-UP MODAL -->
<!-- ============================================ -->
<div class="modal fade" id="addFollowUpModal" tabindex="-1" role="dialog" aria-labelledby="addFollowUpLabel" aria-hidden="true">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <form action="{{ route('school.front-office.admission-enquiries.follow-up', $enquiry->id) }}" method="POST">
                @csrf
                <div class="modal-header bg-success">
                    <h5 class="modal-title text-white" id="addFollowUpLabel">
                        <i class="fas fa-phone"></i> Add Follow-up â€” {{ $enquiry->student_name }}
                    </h5>
                    <button type="button" class="close text-white" data-dismiss="modal"><span>&times;</span></button>
                </div>
                <div class="modal-body">
                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label>Follow-up Date <span class="text-danger">*</span></label>
                                <input type="date" name="follow_up_date" class="form-control" value="{{ date('Y-m-d') }}" required>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label>Next Follow-up Date</label>
                                <input type="date" name="next_follow_up_date" class="form-control">
                                <small class="text-muted">Auto-updates the enquiry's scheduled follow-up.</small>
                            </div>
                        </div>
                    </div>
                    <div class="form-group">
                        <label>Response <span class="text-danger">*</span></label>
                        <select name="response" class="form-control" required>
                            <option value="Interested">âœ… Interested</option>
                            <option value="Undecided" selected>ðŸ¤” Undecided</option>
                            <option value="Call Back">ðŸ“ž Call Back Later</option>
                            <option value="No Response">ðŸ“µ No Response</option>
                            <option value="Not Interested">âŒ Not Interested</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Notes</label>
                        <textarea name="notes" class="form-control" rows="3" placeholder="What was discussed? Any concerns raised?"></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-success">
                        <i class="fas fa-save"></i> Save Follow-up
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
@stop