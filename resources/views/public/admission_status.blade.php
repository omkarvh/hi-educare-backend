<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Application Status - {{ $school->name }}</title>
    <link href="{{ asset('local-cdn-cache/cdn-jsdelivr-net-bootstrap.min.css') }}" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('local-cdn-cache/cdnjs-cloudflare-com-all.min.css') }}">
    <style>
        body { background:#f4f7f6; font-family:'Segoe UI', sans-serif; }
        .card-shell { border:none; border-radius:15px; box-shadow:0 10px 30px rgba(0,0,0,.08); overflow:hidden; background:#fff; }
        .card-head { background:linear-gradient(135deg,#4f46e5 0%,#6366f1 100%); padding:28px; text-align:center; color:#fff; }
        .step { display:flex; align-items:center; gap:12px; padding:10px 0; }
        .step-dot { width:26px; height:26px; border-radius:50%; flex:0 0 26px; display:flex; align-items:center; justify-content:center; font-size:.75rem; color:#fff; }
        .doc-row { display:flex; align-items:center; justify-content:space-between; padding:8px 0; border-bottom:1px solid #f1f5f9; font-size:.9rem; }
    </style>
</head>
<body>
<div class="container py-5">
    <div class="row justify-content-center">
        <div class="col-lg-7 col-md-9">
            <div class="card-shell">
                <div class="card-head">
                    <h4 class="mb-1" style="font-weight:700">{{ $school->name }}</h4>
                    <p class="mb-0" style="opacity:.9">Application Status</p>
                </div>
                <div class="p-4">
                    @if(session('error'))
                        <div class="alert alert-danger">{{ session('error') }}</div>
                    @endif

                    @if(!$enquiry)
                        {{-- Lookup form --}}
                        <p class="text-muted">Enter your application number and the phone number you applied with.</p>
                        <form action="{{ route('public.admission.status.lookup', $school->slug) }}" method="POST">
                            @csrf
                            <div class="form-group">
                                <label>Application Number</label>
                                <input type="text" name="application_no" value="{{ old('application_no') }}" class="form-control" placeholder="e.g. APP-XXXXXX" required>
                            </div>
                            <div class="form-group">
                                <label>Phone Number</label>
                                <input type="text" name="phone" value="{{ old('phone') }}" class="form-control" placeholder="Phone used on the application" required>
                            </div>
                            <button type="submit" class="btn btn-primary btn-block" style="background:#4f46e5;border:none"><i class="fas fa-search mr-1"></i> Check status</button>
                        </form>
                    @else
                        {{-- Result --}}
                        <div class="text-center mb-3">
                            <h5 style="font-weight:700" class="mb-1">{{ $enquiry->student_name }}</h5>
                            <span class="text-muted">{{ optional($enquiry->schoolClass)->name ?? $enquiry->class_name }} · {{ $enquiry->application_no }}</span>
                        </div>

                        @if($enquiry->converted_student_id)
                            <div class="alert alert-success text-center"><i class="fas fa-check-circle mr-1"></i> Congratulations! Your admission is confirmed.</div>
                        @elseif($enquiry->pipelineStage)
                            <div class="alert text-center" style="background:{{ $enquiry->pipelineStage->color ?? '#eef2ff' }}20;color:{{ $enquiry->pipelineStage->color ?? '#4f46e5' }}">
                                Current status: <strong>{{ $enquiry->pipelineStage->name }}</strong>
                            </div>
                        @endif

                        @if($enquiry->admission_fee > 0)
                            <div class="doc-row">
                                <span><i class="fas fa-money-bill-wave text-muted mr-2"></i>Admission fee</span>
                                <span class="badge badge-{{ $enquiry->payment_status === 'Verified' ? 'success' : ($enquiry->payment_status === 'Rejected' ? 'danger' : 'warning') }}">{{ $enquiry->payment_status }}</span>
                            </div>
                            @if($enquiry->payment_status !== 'Verified' && !$enquiry->converted_student_id)
                                <a href="{{ route('public.admission.pay', [$school->slug, $enquiry->id]) }}" class="btn btn-success btn-block mt-2">
                                    <i class="fas fa-credit-card mr-1"></i> Pay {{ $school->currency_symbol }}{{ number_format($enquiry->admission_fee, 2) }} Online
                                </a>
                            @endif
                        @endif

                        @if($requirements->isNotEmpty())
                            <h6 class="mt-4 mb-2" style="font-weight:700"><i class="fas fa-folder-open mr-1 text-muted"></i> Required documents</h6>
                            @php($uploaded = $enquiry->documents->groupBy('lead_document_requirement_id'))
                            @foreach($requirements as $req)
                                @php($doc = ($uploaded->get($req->id) ?? collect())->first())
                                <div class="doc-row">
                                    <span>{{ $req->name }}@if($req->is_required)<span class="text-danger"> *</span>@endif</span>
                                    @if($doc && $doc->status === 'verified')
                                        <span class="badge badge-success">Verified</span>
                                    @elseif($doc && $doc->status === 'rejected')
                                        <span class="badge badge-danger">Rejected — re-submit</span>
                                    @elseif($doc)
                                        <span class="badge badge-warning">Received</span>
                                    @else
                                        <span class="badge badge-secondary">Pending</span>
                                    @endif
                                </div>
                            @endforeach
                            <p class="text-muted mt-2" style="font-size:.82rem">You can upload pending documents yourself on the application page below.</p>
                        @endif

                        @unless($enquiry->converted_student_id)
                            <a href="{{ route('public.admission.complete', $school->slug) }}" class="btn btn-primary btn-block mt-4" style="background:#4f46e5;border:none">
                                <i class="fas fa-clipboard-list mr-1"></i> Complete your application &amp; upload documents
                            </a>
                        @endunless

                        <a href="{{ route('public.admission.status', $school->slug) }}" class="btn btn-outline-secondary btn-block mt-4">Check another application</a>
                    @endif
                </div>
            </div>
            <p class="text-center text-muted mt-3" style="font-size:.8rem">Powered by {{ config('app.name') }}</p>
        </div>
    </div>
</div>
</body>
</html>
