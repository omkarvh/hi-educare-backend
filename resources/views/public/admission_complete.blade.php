<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Complete Your Application - {{ $school->name }}</title>
    <link href="{{ asset('local-cdn-cache/cdn-jsdelivr-net-bootstrap.min.css') }}" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('local-cdn-cache/cdnjs-cloudflare-com-all.min.css') }}">
    <style>
        body { background:#f4f7f6; font-family:'Segoe UI', sans-serif; }
        .card-shell { border:none; border-radius:15px; box-shadow:0 10px 30px rgba(0,0,0,.08); overflow:hidden; background:#fff; }
        .card-head { background:linear-gradient(135deg,#4f46e5 0%,#6366f1 100%); padding:28px; text-align:center; color:#fff; }
        .sec-head { font-weight:700; font-size:1rem; color:#0f172a; margin:26px 0 12px; padding-bottom:6px; border-bottom:2px solid #eef2ff; }
        .sec-head i { color:#6366f1; }
        label.field-label { font-size:.82rem; color:#64748b; margin-bottom:3px; }
        .doc-row { display:flex; align-items:center; justify-content:space-between; gap:12px; padding:10px 0; border-bottom:1px solid #f1f5f9; font-size:.9rem; flex-wrap:wrap; }
        .meter { height:8px; background:#e2e8f0; border-radius:20px; overflow:hidden; }
    </style>
</head>
<body>
<div class="container py-5">
    <div class="row justify-content-center">
        <div class="col-lg-9 col-md-11">
            <div class="card-shell">
                <div class="card-head">
                    <h4 class="mb-1" style="font-weight:700">{{ $school->name }}</h4>
                    <p class="mb-0" style="opacity:.9">Complete your admission application</p>
                </div>
                <div class="p-4">
                    @if(session('error'))
                        <div class="alert alert-danger">{{ session('error') }}</div>
                    @endif
                    @if(session('success'))
                        <div class="alert alert-success"><i class="fas fa-check-circle mr-1"></i> {{ session('success') }}</div>
                    @endif
                    @if($errors->any())
                        <div class="alert alert-danger">
                            <strong>Please check the highlighted fields:</strong>
                            <ul class="mb-0 mt-1">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
                        </div>
                    @endif

                    @if(!$enquiry)
                        {{-- Look-up: the same pair the status page uses. --}}
                        @if(session('submitted'))
                            <p class="text-muted">Your details were saved. You can reopen your application below at any time to add more.</p>
                        @else
                            <p class="text-muted">Enter your application number and the mobile number you applied with. You will then be able to fill in the remaining details and upload your documents.</p>
                        @endif
                        <form action="{{ route('public.admission.complete.open', $school->slug) }}" method="POST">
                            @csrf
                            <div class="form-group">
                                <label>Application Number</label>
                                <input type="text" name="application_no" value="{{ old('application_no') }}" class="form-control" placeholder="e.g. APP-XXXXXX" required>
                            </div>
                            <div class="form-group">
                                <label>Mobile Number</label>
                                <input type="text" name="phone" value="{{ old('phone') }}" class="form-control" placeholder="Mobile number used on the application" required>
                            </div>
                            <button type="submit" class="btn btn-primary btn-block" style="background:#4f46e5;border:none"><i class="fas fa-unlock-alt mr-1"></i> Open my application</button>
                        </form>
                        <a href="{{ route('public.admission.status', $school->slug) }}" class="btn btn-link btn-block mt-2" style="font-size:.85rem">Just checking your status?</a>
                    @else
                        <div class="text-center mb-3">
                            <h5 style="font-weight:700" class="mb-1">{{ $enquiry->student_name }}</h5>
                            <span class="text-muted">{{ optional($enquiry->schoolClass)->name ?? $enquiry->class_name }} · {{ $enquiry->application_no }}</span>
                        </div>

                        @if($enquiry->converted_student_id)
                            <div class="alert alert-success text-center"><i class="fas fa-check-circle mr-1"></i> Your admission is confirmed. This application can no longer be edited.</div>
                        @else
                            @if($readiness)
                                <div class="mb-4">
                                    <div class="d-flex justify-content-between" style="font-size:.85rem">
                                        <span class="text-muted">Application progress</span>
                                        <strong>{{ $readiness['pct'] }}%</strong>
                                    </div>
                                    <div class="meter mt-1"><div style="height:100%;width:{{ $readiness['pct'] }}%;background:{{ $readiness['ready'] ? '#22c55e' : '#f59e0b' }}"></div></div>
                                </div>
                            @endif

                            <form action="{{ route('public.admission.complete.save', $school->slug) }}" method="POST" enctype="multipart/form-data">
                                @csrf
                                {{-- Re-verified server-side on save: the id alone is never trusted. --}}
                                <input type="hidden" name="application_no" value="{{ $enquiry->application_no }}">
                                <input type="hidden" name="phone" value="{{ $enquiry->phone }}">

                                @foreach($sections as $sectionKey => $section)
                                    <div class="sec-head"><i class="fas {{ $section['icon'] }} mr-2"></i>{{ $section['label'] }}</div>
                                    <div class="row">
                                        @foreach($section['fields'] as $key => $field)
                                            @php($value = old("data.$key", $values[$key] ?? null))
                                            <div class="{{ $field['type'] === 'textarea' ? 'col-12' : 'col-md-6' }} form-group">
                                                @if($field['type'] === 'checkbox')
                                                    <div class="form-check mt-4">
                                                        <input class="form-check-input" type="checkbox" name="data[{{ $key }}]" id="f-{{ $key }}" value="1" {{ $value ? 'checked' : '' }}>
                                                        <label class="form-check-label" for="f-{{ $key }}">{{ $field['label'] }}</label>
                                                    </div>
                                                @else
                                                    <label class="field-label" for="f-{{ $key }}">
                                                        {{ $field['label'] }}
                                                        @if($field['required_public'] ?? false)<span class="text-danger">*</span>@endif
                                                    </label>
                                                    @if($field['type'] === 'textarea')
                                                        <textarea name="data[{{ $key }}]" id="f-{{ $key }}" rows="2" class="form-control @error("data.$key") is-invalid @enderror">{{ $value }}</textarea>
                                                    @elseif($field['type'] === 'select')
                                                        <select name="data[{{ $key }}]" id="f-{{ $key }}" class="form-control @error("data.$key") is-invalid @enderror">
                                                            <option value="">—</option>
                                                            @foreach(\App\Support\Lead\ApplicationSchema::options($field['options']) as $optValue => $optLabel)
                                                                <option value="{{ $optValue }}" {{ (string) $value === (string) $optValue ? 'selected' : '' }}>{{ $optLabel }}</option>
                                                            @endforeach
                                                        </select>
                                                    @else
                                                        <input type="{{ $field['type'] === 'tel' ? 'text' : $field['type'] }}" name="data[{{ $key }}]" id="f-{{ $key }}" value="{{ $value }}" class="form-control @error("data.$key") is-invalid @enderror">
                                                    @endif
                                                    @error("data.$key")<div class="invalid-feedback">{{ $message }}</div>@enderror
                                                @endif
                                            </div>
                                        @endforeach
                                    </div>
                                @endforeach

                                @if($requirements->isNotEmpty())
                                    <div class="sec-head"><i class="fas fa-folder-open mr-2"></i>Documents</div>
                                    @php($uploadedDocs = $enquiry->documents->groupBy('lead_document_requirement_id'))
                                    @foreach($requirements as $req)
                                        @php($doc = ($uploadedDocs->get($req->id) ?? collect())->first())
                                        <div class="doc-row">
                                            <span style="flex:1 1 200px">
                                                {{ $req->name }}@if($req->is_required)<span class="text-danger"> *</span>@endif
                                                @if($req->description)<small class="d-block text-muted">{{ $req->description }}</small>@endif
                                            </span>
                                            <span style="flex:0 0 auto">
                                                @if($doc && $doc->status === 'verified')
                                                    <span class="badge badge-success">Verified</span>
                                                @elseif($doc && $doc->status === 'rejected')
                                                    <span class="badge badge-danger">Rejected — please upload again</span>
                                                @elseif($doc)
                                                    <span class="badge badge-warning">Received</span>
                                                @else
                                                    <span class="badge badge-secondary">Not uploaded</span>
                                                @endif
                                            </span>
                                            @if(!$doc || $doc->status !== 'verified')
                                                <span style="flex:0 0 auto">
                                                    <input type="file" name="documents[{{ $req->id }}]" class="form-control-file" accept=".pdf,.jpg,.jpeg,.png">
                                                </span>
                                            @endif
                                        </div>
                                    @endforeach
                                    <p class="text-muted mt-2" style="font-size:.8rem">PDF, JPG or PNG, up to 10 MB each. Uploading again replaces the previous file. Verified documents cannot be changed.</p>
                                @endif

                                {{-- Declaration: a separate, deliberate act. Saving
                                     progress never requires it, so ticking it
                                     stays meaningful. --}}
                                <div class="sec-head"><i class="fas fa-signature mr-2"></i>Declaration</div>
                                @if($enquiry->application && $enquiry->application->declaration_accepted_at)
                                    <div class="alert alert-success" style="font-size:.85rem">
                                        <i class="fas fa-check-circle mr-1"></i>
                                        Declared by <strong>{{ $enquiry->application->data['declaration_name'] ?? 'the applicant' }}</strong>
                                        on {{ $enquiry->application->declaration_accepted_at->format('d M Y, H:i') }}.
                                        You can still update your details above.
                                    </div>
                                @else
                                    <div class="p-3 rounded" style="background:#f8fafc;border:1px solid #e2e8f0">
                                        <div class="form-check">
                                            <input class="form-check-input" type="checkbox" name="declaration_accepted" id="declaration_accepted" value="1">
                                            <label class="form-check-label" for="declaration_accepted" style="font-size:.85rem">
                                                I declare that the information given above is true and complete to the best of my knowledge,
                                                and I agree to abide by the rules of {{ $school->name }}. I understand that any false
                                                information may lead to the admission being cancelled.
                                            </label>
                                        </div>
                                        <div class="form-group mt-3 mb-0" style="max-width:340px">
                                            <label class="field-label" for="declaration_name">Type your full name to sign</label>
                                            <input type="text" name="declaration_name" id="declaration_name" value="{{ old('declaration_name') }}" class="form-control @error('declaration_name') is-invalid @enderror @error('declaration_accepted') is-invalid @enderror" placeholder="Parent / guardian full name">
                                            @error('declaration_name')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                            @error('declaration_accepted')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                        </div>
                                    </div>
                                @endif

                                <button type="submit" name="declare" value="0" class="btn btn-outline-primary btn-block mt-4"><i class="fas fa-save mr-1"></i> Save my progress</button>
                                @unless($enquiry->application && $enquiry->application->declaration_accepted_at)
                                    <button type="submit" name="declare" value="1" class="btn btn-primary btn-block" style="background:#4f46e5;border:none"><i class="fas fa-paper-plane mr-1"></i> Sign &amp; submit application</button>
                                @endunless
                                <p class="text-muted text-center mt-2 mb-0" style="font-size:.8rem">You can come back to this page any time to add the rest.</p>
                            </form>
                        @endif

                        <a href="{{ route('public.admission.status', $school->slug) }}" class="btn btn-outline-secondary btn-block mt-4">View application status</a>
                    @endif
                </div>
            </div>
            <p class="text-center text-muted mt-3" style="font-size:.8rem">Powered by {{ config('app.name') }}</p>
        </div>
    </div>
</div>
</body>
</html>
