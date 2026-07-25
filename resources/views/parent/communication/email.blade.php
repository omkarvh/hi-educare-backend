@extends('adminlte::page')

@section('title', 'Mail History')

@section('content_header')
    <h1><i class="fas fa-envelope text-danger"></i> Mail History</h1>
@stop

@section('css')
<style>
    .gmail-container {
        background: #fff;
        border-radius: 8px;
        box-shadow: 0 1px 2px 0 rgba(60,64,67,0.3), 0 1px 3px 1px rgba(60,64,67,0.15);
        overflow: hidden;
    }
    .gmail-header {
        padding: 12px 16px;
        border-bottom: 1px solid #f1f3f4;
        display: flex;
        align-items: center;
        background-color: #fff;
    }
    .gmail-list {
        list-style: none;
        padding: 0;
        margin: 0;
    }
    .gmail-item {
        display: flex;
        padding: 10px 16px;
        border-bottom: 1px solid #f1f3f4;
        cursor: pointer;
        align-items: center;
        transition: background 0.1s;
    }
    .gmail-item:hover {
        background-color: #f2f6fc;
        box-shadow: inset 1px 0 0 #dadce0, inset -1px 0 0 #dadce0, 0 1px 2px 0 rgba(60,64,67,.3), 0 1px 3px 1px rgba(60,64,67,.15);
        z-index: 2;
        border-bottom-color: transparent;
    }
    .gmail-sender {
        width: 180px;
        font-weight: bold;
        color: #202124;
        font-size: 14px;
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
        padding-right: 15px;
    }
    .gmail-content {
        flex: 1;
        display: flex;
        align-items: center;
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
        font-size: 14px;
    }
    .gmail-subject {
        font-weight: bold;
        color: #202124;
        margin-right: 5px;
    }
    .gmail-snippet {
        color: #5f6368;
    }
    .gmail-date {
        width: 80px;
        text-align: right;
        font-size: 12px;
        font-weight: bold;
        color: #202124;
        padding-left: 15px;
    }
    
    /* Email Reading Pane Modal */
    .email-modal-header {
        border-bottom: none;
        padding-bottom: 0;
    }
    .email-modal-title {
        font-size: 22px;
        color: #202124;
        font-weight: normal;
    }
    .email-meta {
        display: flex;
        align-items: center;
        margin-top: 15px;
        margin-bottom: 25px;
    }
    .email-avatar {
        width: 40px;
        height: 40px;
        border-radius: 50%;
        background-color: #1a73e8;
        color: white;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 20px;
        margin-right: 15px;
    }
    .email-sender-info {
        flex: 1;
    }
    .email-sender-name {
        font-weight: bold;
        color: #202124;
        font-size: 14px;
    }
    .email-sender-address {
        color: #5f6368;
        font-size: 12px;
    }
    .email-date-full {
        color: #5f6368;
        font-size: 12px;
    }
    .email-body {
        color: #202124;
        font-size: 14px;
        line-height: 1.5;
        white-space: pre-wrap;
    }

    /* Mobile Optimization for Mail History */
    @media (max-width: 767px) {
        .gmail-item {
            flex-wrap: wrap;
            padding: 14px 16px;
        }
        .gmail-sender {
            width: 75%;
            padding-right: 0;
            font-size: 15px;
            order: 1;
        }
        .gmail-date {
            width: 25%;
            padding-left: 0;
            text-align: right;
            order: 2;
            color: #1a73e8; /* Highlight date slightly on mobile */
        }
        .gmail-content {
            width: 100%;
            flex: 0 0 100%;
            display: block;
            order: 3;
            margin-top: 6px;
        }
        .gmail-subject {
            display: block;
            margin-right: 0;
            margin-bottom: 3px;
            font-size: 14px;
        }
        .gmail-snippet {
            display: block;
            font-size: 13px;
            color: #70757a;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }
    }
</style>
@stop

@section('content')
<div class="row">
    <div class="col-md-12">
        <div class="card shadow-sm border-0 bg-transparent">
            <div class="card-body p-0">
                @if($logs->isEmpty())
                    <div class="text-center py-5 bg-white rounded shadow-sm">
                        <i class="fas fa-envelope-open text-muted mb-3" style="font-size: 4rem; opacity: 0.3;"></i>
                        <h4 class="text-muted">Your inbox is empty.</h4>
                    </div>
                @else
                    <div class="gmail-container">
                        <div class="gmail-header">
                            <i class="fas fa-sync text-muted mr-3" style="cursor:pointer;" onclick="location.reload();"></i>
                            <i class="fas fa-ellipsis-v text-muted"></i>
                            <div class="ml-auto text-muted" style="font-size: 12px;">
                                Showing latest notifications
                            </div>
                        </div>
                        <ul class="gmail-list">
                            @foreach($logs as $log)
                                @php
                                    $dateStr = $log->created_at->isToday() ? $log->created_at->format('h:i A') : $log->created_at->format('M j');
                                    $senderName = Auth::user()->school->name ?? 'School Admin';
                                @endphp
                                <li class="gmail-item" 
                                    data-subject="{{ htmlspecialchars($log->subject ?? 'Notification') }}" 
                                    data-sender="{{ htmlspecialchars($senderName) }}" 
                                    data-date="{{ $log->created_at->format('M j, Y, h:i A') }}" 
                                    data-content="{{ htmlspecialchars($log->message_content ?? 'No content available.') }}">
                                    
                                    <div class="gmail-sender">{{ $senderName }}</div>
                                    <div class="gmail-content">
                                        <span class="gmail-subject">{{ $log->subject ?? 'Notification' }}</span>
                                        <span class="gmail-snippet">- {{ Str::limit(str_replace("\n", ' ', $log->message_content ?? ''), 80) }}</span>
                                    </div>
                                    <div class="gmail-date">{{ $dateStr }}</div>
                                </li>
                            @endforeach
                        </ul>
                    </div>
                    
                    <div class="d-flex justify-content-between align-items-center mt-3">
                        <div class="text-muted small">Powered by School Mail System</div>
                        <div>{{ $logs->links() }}</div>
                    </div>
                @endif
            </div>
        </div>
    </div>
</div>

<!-- Email Reading Modal -->
<div class="modal fade" id="emailModal" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-lg" role="document">
        <div class="modal-content" style="border-radius: 8px;">
            <div class="modal-header email-modal-header">
                <h4 class="modal-title email-modal-title" id="eModalSubject">Subject</h4>
                <div class="ml-auto">
                    <button type="button" class="btn btn-light btn-sm mr-1"><i class="fas fa-print text-muted"></i></button>
                    <button type="button" class="close float-none" data-dismiss="modal" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
            </div>
            <div class="modal-body px-4 pt-0">
                <div class="email-meta">
                    <div class="email-avatar"><i class="fas fa-school"></i></div>
                    <div class="email-sender-info">
                        <div class="email-sender-name" id="eModalSender">Sender Name</div>
                        <div class="email-sender-address">to me &lt;{{ Auth::user()->email }}&gt;</div>
                    </div>
                    <div class="email-date-full" id="eModalDate">Date</div>
                </div>
                <div class="email-body" id="eModalBody">
                    <!-- Content -->
                </div>
            </div>
            <div class="modal-footer border-0">
            </div>
        </div>
    </div>
</div>
@stop

@section('js')
<script>
    $(document).ready(function() {
        $('.gmail-item').on('click', function() {
            $('#eModalSubject').text($(this).data('subject'));
            $('#eModalSender').text($(this).data('sender'));
            $('#eModalDate').text($(this).data('date'));
            $('#eModalBody').html($(this).data('content').replace(/\n/g, '<br>'));
            $('#emailModal').modal('show');
        });
    });
</script>
@stop
