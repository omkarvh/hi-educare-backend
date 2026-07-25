@extends('adminlte::page')

@section('title', 'Communication Log & Deliverability')

@section('content_header')
<div class="d-flex justify-content-between align-items-center">
    <h1>Communication Log</h1>
    <form action="{{ route('school.reports.communication.deliverability.clear') }}" method="POST" onsubmit="return confirm('Are you sure you want to clear the entire communication log? This action cannot be undone.');">
        @csrf
        <button type="submit" class="btn btn-danger">
            <i class="fas fa-trash-alt"></i> Clear Log
        </button>
    </form>
</div>
@stop

@section('content')
<div class="row">
    <div class="col-md-12">
        <div class="card card-outline card-primary">
            <div class="card-header d-flex p-0">
                <h3 class="card-title p-3">Notification History</h3>
                <ul class="nav nav-pills ml-auto p-2" id="channel-filters">
                    <li class="nav-item"><a class="nav-link active" href="#" data-channel="all">All Channels</a></li>
                    <li class="nav-item"><a class="nav-link" href="#" data-channel="sms"><i class="fas fa-sms"></i> SMS</a></li>
                    <li class="nav-item"><a class="nav-link" href="#" data-channel="whatsapp"><i class="fab fa-whatsapp"></i> WhatsApp</a></li>
                    <li class="nav-item"><a class="nav-link" href="#" data-channel="mail"><i class="fas fa-envelope"></i> Email</a></li>
                </ul>
            </div>
            <div class="card-body">
                <div class="alert alert-info">
                    <i class="icon fas fa-info"></i> This log tracks all system-generated communications. Click "View" to see the message content sent to the recipient.
                </div>

                @if(session('success'))
                <div class="alert alert-success alert-dismissible fade show" role="alert">
                    <i class="icon fas fa-check"></i> {{ session('success') }}
                    <button type="button" class="close" data-dismiss="alert" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
                @endif

                <div class="table-responsive">
                    <table class="table table-hover table-striped" id="deliverability-table" style="width:100%">
                        <thead>
                            <tr>
                                <th>Date</th>
                                <th>Recipient</th>
                                <th>Contact Addr</th>
                                <th>Notification Type</th>
                                <th>Status</th>
                                <th>Details</th>
                            </tr>
                        </thead>
                        <tbody>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Message Modal -->
<div class="modal fade" id="messageModal" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" role="document">
        <div class="modal-content">
            <div class="modal-header bg-light">
                <h5 class="modal-title" id="messageModalTitle">Message Content</h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body">
                <div class="bg-white p-3 rounded border" style="white-space: pre-wrap; font-family: monospace;" id="messageModalBody">
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>
@stop

@section('js')
<script>
    $(document).ready(function() {
        let currentChannel = 'all';

        let table = $('#deliverability-table').DataTable({
            processing: true,
            serverSide: true,
            ajax: {
                url: "{{ route('school.reports.communication.deliverability') }}",
                data: function(d) {
                    d.channel_filter = currentChannel;
                }
            },
            columns: [{
                    data: 'date',
                    name: 'created_at'
                },
                {
                    data: 'recipient',
                    name: 'recipient',
                    orderable: false,
                    searchable: false
                },
                {
                    data: 'recipient_email',
                    name: 'recipient_email',
                    render: function(data, type, row) {
                        return '<code>' + data + '</code>';
                    }
                },
                {
                    data: 'notification_type',
                    name: 'notification_type',
                    orderable: false,
                    searchable: false
                },
                {
                    data: 'status_badge',
                    name: 'status',
                    orderable: false,
                    searchable: false
                },
                {
                    data: 'details',
                    name: 'reason',
                    orderable: false,
                    searchable: false
                }
            ],
            order: [
                [0, 'desc']
            ],
            pageLength: 25
        });

        $('#channel-filters a').on('click', function(e) {
            e.preventDefault();
            $('#channel-filters a').removeClass('active');
            $(this).addClass('active');
            currentChannel = $(this).data('channel');
            table.draw();
        });

        // Handle view message button click
        $('#deliverability-table').on('click', '.view-msg-btn', function() {
            let subject = $(this).data('subject');
            let message = $(this).data('message');
            
            $('#messageModalTitle').text(subject);
            $('#messageModalBody').text(message);
            $('#messageModal').modal('show');
        });
    });
</script>
@stop