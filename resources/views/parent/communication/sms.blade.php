@extends('adminlte::page')

@section('title', 'SMS History')

@section('content_header')
    <div class="d-flex align-items-center">
        <a href="{{ route('parent.dashboard') }}" class="btn btn-link text-dark p-0 mr-3 d-md-none">
            <i class="fas fa-chevron-left fa-lg"></i>
        </a>
        <h1 class="m-0"><i class="fas fa-sms text-primary mr-2"></i> SMS History</h1>
        <div class="ml-auto d-md-none">
            <i class="fas fa-sliders-h text-primary fa-lg"></i>
        </div>
    </div>
@stop

@section('css')
<style>
    body {
        background-color: #f8fafc;
    }
    .sms-card {
        background-color: #ffffff;
        border: 1px solid #cbd5e1;
        border-radius: 8px;
        padding: 16px;
        margin-bottom: 12px;
        display: flex;
        align-items: flex-start;
        box-shadow: 0 1px 2px rgba(0,0,0,0.02);
        transition: box-shadow 0.2s, transform 0.2s;
        cursor: pointer;
    }
    .sms-card:hover {
        box-shadow: 0 4px 12px rgba(0,0,0,0.05);
        transform: translateY(-1px);
    }
    .sms-icon-container {
        width: 45px;
        height: 45px;
        background-color: #f8fafc;
        border: 1px solid #e2e8f0;
        border-radius: 8px;
        display: flex;
        align-items: center;
        justify-content: center;
        margin-right: 15px;
        flex-shrink: 0;
    }
    .sms-icon-container i {
        color: #1e40af; /* Dark blue icon */
        font-size: 1.25rem;
    }
    .sms-content {
        flex: 1;
        min-width: 0; /* allows text truncation to work */
    }
    .sms-header {
        display: flex;
        justify-content: space-between;
        align-items: flex-start;
        margin-bottom: 6px;
    }
    .sms-sender {
        font-weight: 700;
        color: #1e3a8a;
        font-size: 1.05rem;
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
        padding-right: 10px;
    }
    .sms-date {
        color: #64748b;
        font-size: 0.8rem;
        white-space: nowrap;
        font-weight: 500;
    }
    .sms-message {
        color: #64748b;
        font-size: 0.9rem;
        line-height: 1.4;
        display: -webkit-box;
        -webkit-line-clamp: 2;
        -webkit-box-orient: vertical;
        overflow: hidden;
    }

    /* Remove card borders in standard view so it looks like a clean list */
    .parent-card {
        background: transparent !important;
        box-shadow: none !important;
        border: none !important;
    }
    .parent-card-body {
        padding: 0 !important;
    }
</style>
@stop

@section('content')
<div class="row">
    <div class="col-md-12">
        <div class="card parent-card">
            <div class="card-body parent-card-body">
                @if($logs->isEmpty())
                    <div class="text-center py-5 bg-white rounded border shadow-sm mt-3">
                        <i class="fas fa-sms text-muted mb-3" style="font-size: 4rem; opacity: 0.3;"></i>
                        <h4 class="text-muted">No SMS history found.</h4>
                    </div>
                @else
                    <div class="sms-list-container">
                        @foreach($logs as $log)
                            <div class="sms-card" data-toggle="modal" data-target="#smsModal{{ $log->id }}">
                                <div class="sms-icon-container">
                                    <i class="far fa-comments"></i>
                                </div>
                                <div class="sms-content">
                                    <div class="sms-header">
                                        <span class="sms-sender">{{ Auth::user()->phone ?? Auth::user()->mobile ?? 'Registered Number' }}</span>
                                        <span class="sms-date">{{ $log->created_at->format('d M Y') }}</span>
                                    </div>
                                    <div class="sms-message">
                                        {{ $log->message_content ?? 'Message content not available.' }}
                                    </div>
                                </div>
                            </div>

                            <!-- Modal for full message view -->
                            <div class="modal fade" id="smsModal{{ $log->id }}" tabindex="-1" role="dialog" aria-hidden="true">
                                <div class="modal-dialog modal-dialog-centered" role="document">
                                    <div class="modal-content border-0 shadow-lg" style="border-radius: 12px;">
                                        <div class="modal-header border-bottom-0 pb-0">
                                            <h5 class="modal-title font-weight-bold" style="color: #1e3a8a;">
                                                <i class="far fa-comments mr-2"></i> SMS Details
                                            </h5>
                                            <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                                                <span aria-hidden="true">&times;</span>
                                            </button>
                                        </div>
                                        <div class="modal-body pt-3 pb-4 px-4">
                                            <div class="d-flex justify-content-between border-bottom pb-3 mb-3">
                                                <div>
                                                    <small class="text-muted d-block">Sent to:</small>
                                                    <span class="font-weight-bold text-dark">{{ Auth::user()->phone ?? Auth::user()->mobile ?? 'Registered Number' }}</span>
                                                </div>
                                                <div class="text-right">
                                                    <small class="text-muted d-block">Date & Time:</small>
                                                    <span class="text-dark">{{ $log->created_at->format('d M Y, h:i A') }}</span>
                                                </div>
                                            </div>
                                            <p style="color: #334155; line-height: 1.6; font-size: 0.95rem; white-space: pre-wrap;">{{ $log->message_content ?? 'Message content not available.' }}</p>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        @endforeach
                    </div>
                    
                    <div class="d-flex justify-content-center mt-4">
                        {{ $logs->links() }}
                    </div>
                @endif
            </div>
        </div>
    </div>
</div>
@stop
