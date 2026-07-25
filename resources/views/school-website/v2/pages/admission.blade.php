@extends('school-website.v2.layouts.master', ['seoTitle' => $seoTitle ?? null])

@php
    use App\Services\SchoolWebsite\SwIcons;
    $enquiryUrl = sw_enquiry_url($school);
    $feeOn = (bool) ($school->admission_fee_enabled ?? false);
@endphp

@section('content')
    <div class="swpage-banner">
        <div class="sw-container">
            <span class="sw-eyebrow" style="color:#fff">Join Us</span>
            <h1 class="swpage-title">Admissions {{ date('Y') }}-{{ substr((string)(date('Y')+1),2) }}</h1>
            <p class="swpage-sub">Apply online — it only takes a few minutes.</p>
        </div>
    </div>

    <section class="sw-section">
        <div class="sw-container swadmf-grid">
            {{-- ============ MAIN: full application form ============ --}}
            <div>
                @if(session('success'))
                    <div class="swadmf-alert is-ok"><strong>Application submitted.</strong> {{ session('success') }}</div>
                @endif
                @if(session('error'))
                    <div class="swadmf-alert is-err"><strong>Something went wrong.</strong> {{ session('error') }}</div>
                @endif
                @if($errors->any())
                    <div class="swadmf-alert is-err">
                        <ul style="margin:0;padding-left:18px">
                            @foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach
                        </ul>
                    </div>
                @endif

                <form action="{{ route('public.admission.store', $school->slug) }}" method="POST" enctype="multipart/form-data">
                    @csrf

                    {{-- Section 1: Applicant details --}}
                    <div class="swadmf-card">
                        <div class="swadmf-cardhead">
                            <span class="swadmf-cardic">{!! SwIcons::svg('user', 20) !!}</span>
                            <div><h3>Applicant Details</h3><p>Student &amp; parent information</p></div>
                        </div>
                        <div class="swadmf-body">
                            <label class="swadmf-label">Student Photograph</label>
                            <label class="swadmf-photo">
                                <img class="swadmf-photo-prev" alt="" hidden>
                                <span class="swadmf-photo-inner">
                                    <span class="swadmf-photo-ic">{!! SwIcons::svg('camera', 24) !!}</span>
                                    <span class="swadmf-photo-t">Click to upload a photo</span>
                                    <span class="swadmf-photo-s">JPG or PNG · Max 2MB</span>
                                </span>
                                <input type="file" name="student_photo" accept="image/png,image/jpeg,image/jpg" hidden onchange="swPhoto(this)">
                            </label>

                            <div class="swadmf-row">
                                <div class="swadmf-field">
                                    <label class="swadmf-label">Student Name <span class="req">*</span></label>
                                    <input type="text" name="student_name" value="{{ old('student_name') }}" placeholder="Enter full name" required>
                                </div>
                                <div class="swadmf-field">
                                    <label class="swadmf-label">Applying For Class <span class="req">*</span></label>
                                    <select name="class_name" required>
                                        <option value="">Select Class</option>
                                        @foreach($classes as $class)
                                            <option value="{{ $class->name }}" @selected(old('class_name') === $class->name)>{{ $class->name }}</option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>
                            <div class="swadmf-row">
                                <div class="swadmf-field">
                                    <label class="swadmf-label">Parent/Guardian Name <span class="req">*</span></label>
                                    <input type="text" name="parent_name" value="{{ old('parent_name') }}" placeholder="Father / Mother name" required>
                                </div>
                                <div class="swadmf-field">
                                    <label class="swadmf-label">WhatsApp Number <span class="req">*</span></label>
                                    <input type="text" name="phone" value="{{ old('phone') }}" placeholder="e.g. 9876543210" required>
                                </div>
                            </div>
                            <div class="swadmf-row">
                                <div class="swadmf-field">
                                    <label class="swadmf-label">Email Address</label>
                                    <input type="email" name="email" value="{{ old('email') }}" placeholder="Optional">
                                </div>
                                <div class="swadmf-field">
                                    <label class="swadmf-label">City / Address</label>
                                    <input type="text" name="notes" value="{{ old('notes') }}" placeholder="City / Area">
                                </div>
                            </div>
                        </div>
                    </div>

                    {{-- Section 2: Custom fields configured by the school --}}
                    @if($customFields->count())
                        <div class="swadmf-card">
                            <div class="swadmf-cardhead">
                                <span class="swadmf-cardic">{!! SwIcons::svg('file-text', 20) !!}</span>
                                <div><h3>Additional Information</h3><p>Extra details required by the school</p></div>
                            </div>
                            <div class="swadmf-body">
                                <div class="swadmf-row">
                                    @foreach($customFields as $field)
                                        @php $nm = 'custom_'.$field->field_name; $rq = $field->is_required ? 'required' : ''; @endphp
                                        <div class="swadmf-field">
                                            <label class="swadmf-label">{{ \Illuminate\Support\Str::limit($field->field_label, 40) }} @if($field->is_required)<span class="req">*</span>@endif</label>
                                            @switch($field->field_type)
                                                @case('number')
                                                    <input type="number" name="{{ $nm }}" value="{{ old($nm) }}" {{ $rq }}>
                                                    @break
                                                @case('select')
                                                    <select name="{{ $nm }}" {{ $rq }}>
                                                        <option value="">Select</option>
                                                        @foreach(explode(',', (string) $field->options) as $option)
                                                            <option value="{{ trim($option) }}" @selected(old($nm) === trim($option))>{{ trim($option) }}</option>
                                                        @endforeach
                                                    </select>
                                                    @break
                                                @case('date')
                                                    <input type="date" name="{{ $nm }}" value="{{ old($nm) }}" {{ $rq }}>
                                                    @break
                                                @case('textarea')
                                                    <textarea name="{{ $nm }}" rows="2" {{ $rq }}>{{ old($nm) }}</textarea>
                                                    @break
                                                @case('file')
                                                    <label class="swadmf-file">
                                                        <span class="swadmf-file-btn">{!! SwIcons::svg('file-text', 15) !!} Choose file</span>
                                                        <span class="swadmf-file-name">No file chosen</span>
                                                        <input type="file" name="{{ $nm }}" accept=".jpg,.jpeg,.png,.pdf" {{ $rq }} hidden onchange="swFileName(this)">
                                                    </label>
                                                    @break
                                                @default
                                                    <input type="text" name="{{ $nm }}" value="{{ old($nm) }}" {{ $rq }}>
                                            @endswitch
                                        </div>
                                    @endforeach
                                </div>
                            </div>
                        </div>
                    @endif

                    {{-- Section 3: Fee payment --}}
                    @if($feeOn)
                        <div class="swadmf-card">
                            <div class="swadmf-cardhead">
                                <span class="swadmf-cardic">{!! SwIcons::svg('shield-check', 20) !!}</span>
                                <div><h3>Fee Payment</h3><p>Complete payment to process your application</p></div>
                            </div>
                            <div class="swadmf-body">
                                <div class="swadmf-pay">
                                    <div class="swadmf-qr">
                                        @if($school->admission_qr_code)
                                            <img src="{{ \App\Support\Media::url($school->admission_qr_code) }}" alt="Payment QR">
                                        @else
                                            <div class="swadmf-qr-ph">{!! SwIcons::svg('target', 30) !!}<span>No QR</span></div>
                                        @endif
                                    </div>
                                    <div style="flex:1">
                                        <h4 class="swadmf-fee">Fee Amount: <span>{{ $school->currency_symbol }}{{ $school->admission_fee_amount }}</span></h4>
                                        <ol class="swadmf-paysteps">
                                            <li>Scan the QR using GPay, PhonePe or Paytm</li>
                                            <li>Pay {{ $school->currency_symbol }}{{ $school->admission_fee_amount }}</li>
                                            <li>Enter the <strong>Transaction ID / UTR</strong> below</li>
                                        </ol>
                                        <label class="swadmf-label">Transaction / UTR Number <span class="req">*</span></label>
                                        <input type="text" name="payment_transaction_id" value="{{ old('payment_transaction_id') }}" placeholder="e.g. 234567XXXXXX" required>
                                    </div>
                                </div>
                            </div>
                        </div>
                    @endif

                    <button class="sw-btn swadmf-submit" type="submit">Submit Application</button>
                    <p class="swadmf-secure">{!! SwIcons::svg('shield-check', 14) !!} Your information is secure.</p>
                </form>
            </div>

            {{-- ============ SIDEBAR: instructions, help, quick enquiry ============ --}}
            <aside class="swadmf-side">
                <div class="swadmf-scard">
                    <h4>{!! SwIcons::svg('check-circle', 18) !!} Instructions</h4>
                    <ul class="swadmf-inst">
                        <li>Fields marked <span class="req">*</span> are mandatory.</li>
                        <li>Provide a valid <strong>WhatsApp number</strong> for admission updates.</li>
                        @if($feeOn)
                            <li>Admission fee of <strong>{{ $school->currency_symbol }}{{ $school->admission_fee_amount }}</strong> is non-refundable.</li>
                            <li>A valid Transaction ID is required to process the form.</li>
                        @endif
                    </ul>
                </div>

                @if($school->phone || $school->email)
                    <div class="swadmf-help">
                        <span class="swadmf-help-lbl">Need help?</span>
                        @if($school->phone)<a href="tel:{{ $school->phone }}" class="swadmf-help-ph">{{ $school->phone }}</a>@endif
                        @if($school->email)<div class="swadmf-help-em">{{ $school->email }}</div>@endif
                    </div>
                @endif

                {{-- Quick enquiry — kept for casual/interested visitors who aren't ready to apply --}}
                <div class="swadmf-scard">
                    <h4>{!! SwIcons::svg('mail', 18) !!} Just have a question?</h4>
                    <p style="color:var(--sw-muted);font-size:.88rem;margin:.2em 0 12px">Send a quick enquiry and our team will call you back.</p>
                    <form method="POST" action="{{ $enquiryUrl }}" onsubmit="return swQEnq(event)">
                        @csrf
                        <input type="hidden" name="enquiry_type" value="Admission">
                        <input class="swadmf-qi" name="name" placeholder="Your name" required>
                        <input class="swadmf-qi" name="phone" placeholder="Mobile number" required>
                        <textarea class="swadmf-qi" name="message" rows="2" placeholder="Your question" required></textarea>
                        <button class="sw-btn sw-btn-outline" type="submit" style="width:100%;justify-content:center">Send Enquiry</button>
                        <p id="swQNote" role="status" style="font-weight:600;margin:10px 0 0;font-size:.85rem"></p>
                    </form>
                </div>
            </aside>
        </div>
    </section>
@endsection

@push('styles')
<style>
    .swpage-banner{background:linear-gradient(135deg,var(--sw-primary),var(--sw-secondary));color:#fff;padding:56px 0 44px}
    .swpage-title{font-family:var(--sw-serif);font-size:clamp(2rem,4vw,2.8rem);font-weight:700;margin:.2em 0 0;color:#fff}
    .swpage-sub{color:rgba(255,255,255,.9);margin:.4em 0 0}
    .swadmf-grid{display:grid;grid-template-columns:1fr 360px;gap:32px;align-items:start}
    .swadmf-card{background:var(--sw-bg);border:1px solid var(--sw-border);border-radius:var(--sw-radius);box-shadow:0 10px 30px rgba(17,24,39,.06);margin-bottom:22px;overflow:hidden}
    .swadmf-cardhead{display:flex;align-items:center;gap:14px;padding:18px 24px;border-bottom:1px solid var(--sw-border);background:var(--sw-bg-alt)}
    .swadmf-cardic{width:42px;height:42px;flex-shrink:0;border-radius:12px;display:grid;place-items:center;background:var(--sw-primary);color:#fff}
    .swadmf-cardic svg{width:20px;height:20px}
    .swadmf-cardhead h3{font-family:var(--sw-serif);font-size:1.15rem;margin:0;color:var(--sw-fg)}
    .swadmf-cardhead p{margin:0;color:var(--sw-muted);font-size:.85rem}
    .swadmf-body{padding:24px}
    .swadmf-row{display:grid;grid-template-columns:1fr 1fr;gap:16px}
    .swadmf-field{margin-bottom:4px}
    .swadmf-label{display:block;font-weight:600;font-size:.8rem;letter-spacing:.01em;color:var(--sw-fg);margin:0 0 6px}
    .swadmf-label .req{color:#dc2626}
    .swadmf-body input,.swadmf-body select,.swadmf-body textarea{width:100%;padding:12px 14px;border:1px solid var(--sw-border);border-radius:11px;font:inherit;background:var(--sw-bg);color:var(--sw-fg);margin-bottom:14px;transition:border-color .15s,box-shadow .15s}
    .swadmf-body input::placeholder,.swadmf-body textarea::placeholder{color:var(--sw-muted);opacity:.7}
    .swadmf-body input:focus,.swadmf-body select:focus,.swadmf-body textarea:focus{outline:none;border-color:var(--sw-primary);box-shadow:0 0 0 3px color-mix(in srgb,var(--sw-primary) 16%,transparent)}
    /* Photo upload */
    .swadmf-photo{position:relative;display:grid;place-items:center;min-height:150px;padding:22px;border:2px dashed var(--sw-border);border-radius:14px;cursor:pointer;margin-bottom:18px;background:var(--sw-bg-alt);transition:.18s;overflow:hidden}
    .swadmf-photo:hover{border-color:var(--sw-primary);background:color-mix(in srgb,var(--sw-primary) 5%,var(--sw-bg))}
    .swadmf-photo-inner{display:flex;flex-direction:column;align-items:center;gap:4px;text-align:center}
    .swadmf-photo-ic{width:52px;height:52px;border-radius:50%;display:grid;place-items:center;background:var(--sw-bg);color:var(--sw-primary);box-shadow:0 4px 14px rgba(17,24,39,.08);margin-bottom:6px}
    .swadmf-photo-ic svg{width:24px;height:24px}
    .swadmf-photo-t{font-weight:600;font-size:.92rem;color:var(--sw-fg)}
    .swadmf-photo-s{font-size:.78rem;color:var(--sw-muted)}
    .swadmf-photo-prev{position:absolute;inset:0;width:100%;height:100%;object-fit:cover}
    .swadmf-photo.has-img{border-style:solid;border-color:var(--sw-primary)}
    .swadmf-photo.has-img .swadmf-photo-inner{position:relative;z-index:1;color:#fff;background:rgba(17,24,39,.42);padding:8px 14px;border-radius:999px;backdrop-filter:blur(2px)}
    .swadmf-photo.has-img .swadmf-photo-ic,.swadmf-photo.has-img .swadmf-photo-s{display:none}
    .swadmf-photo.has-img .swadmf-photo-t{color:#fff;font-size:.82rem}
    /* Styled file input (custom file fields) */
    .swadmf-file{display:flex;align-items:center;gap:12px;margin-bottom:14px;cursor:pointer}
    .swadmf-file-btn{display:inline-flex;align-items:center;gap:7px;padding:10px 16px;border-radius:10px;background:var(--sw-primary);color:#fff;font-weight:600;font-size:.85rem;white-space:nowrap;flex-shrink:0}
    .swadmf-file-btn svg{width:15px;height:15px}
    .swadmf-file-name{font-size:.85rem;color:var(--sw-muted);overflow:hidden;text-overflow:ellipsis;white-space:nowrap}
    /* Payment */
    .swadmf-pay{display:flex;gap:22px;align-items:flex-start;flex-wrap:wrap}
    .swadmf-qr img{width:154px;height:154px;object-fit:contain;border-radius:14px;border:1px solid var(--sw-border);background:#fff;padding:8px}
    .swadmf-qr-ph{width:154px;height:154px;border:2px dashed var(--sw-border);border-radius:14px;display:grid;place-items:center;color:var(--sw-muted);gap:4px}
    .swadmf-qr-ph span{font-size:.72rem}
    .swadmf-fee{font-family:var(--sw-serif);margin:0 0 10px;color:var(--sw-fg)}
    .swadmf-fee span{color:var(--sw-primary)}
    .swadmf-paysteps{color:var(--sw-muted);font-size:.88rem;line-height:1.8;margin:0 0 12px;padding-left:18px}
    .swadmf-submit{width:100%;justify-content:center;padding:15px;font-size:1.02rem;margin-top:4px;box-shadow:0 12px 28px color-mix(in srgb,var(--sw-primary) 30%,transparent)}
    .swadmf-secure{display:flex;align-items:center;justify-content:center;gap:6px;color:var(--sw-muted);font-size:.8rem;margin:14px 0 0}
    .swadmf-secure svg{width:14px;height:14px}
    .swadmf-alert{padding:14px 18px;border-radius:12px;margin-bottom:18px;font-size:.9rem}
    .swadmf-alert.is-ok{background:#ecfdf5;border:1px solid #a7f3d0;color:#065f46}
    .swadmf-alert.is-err{background:#fef2f2;border:1px solid #fecaca;color:#991b1b}
    /* Sidebar */
    .swadmf-side{position:sticky;top:90px;display:flex;flex-direction:column;gap:18px}
    .swadmf-scard{background:var(--sw-bg);border:1px solid var(--sw-border);border-radius:var(--sw-radius);padding:22px;box-shadow:0 8px 24px rgba(17,24,39,.05)}
    .swadmf-scard h4{display:flex;align-items:center;gap:8px;font-family:var(--sw-serif);font-size:1.05rem;margin:0 0 14px;color:var(--sw-fg)}
    .swadmf-scard h4 svg{width:18px;height:18px;color:var(--sw-primary)}
    .swadmf-inst{list-style:none;margin:0;padding:0;display:flex;flex-direction:column;gap:11px}
    .swadmf-inst li{position:relative;padding-left:26px;font-size:.85rem;color:var(--sw-muted);line-height:1.5}
    .swadmf-inst li::before{content:"\2713";position:absolute;left:0;top:0;width:17px;height:17px;border-radius:50%;background:color-mix(in srgb,#10b981 15%,transparent);color:#059669;font-size:.68rem;font-weight:700;display:grid;place-items:center}
    .swadmf-inst .req{color:#dc2626}
    .swadmf-inst strong{color:var(--sw-fg)}
    .swadmf-help{background:linear-gradient(135deg,var(--sw-primary),var(--sw-secondary));color:#fff;border-radius:var(--sw-radius);padding:22px;text-align:center;box-shadow:0 12px 30px color-mix(in srgb,var(--sw-primary) 24%,transparent)}
    .swadmf-help-lbl{display:block;text-transform:uppercase;letter-spacing:.1em;font-size:.7rem;opacity:.85;margin-bottom:8px}
    .swadmf-help-ph{display:block;color:#fff;font-size:1.25rem;font-weight:700;letter-spacing:.01em}
    .swadmf-help-em{opacity:.9;font-size:.86rem;margin-top:4px}
    .swadmf-qi{width:100%;padding:11px 13px;border:1px solid var(--sw-border);border-radius:10px;font:inherit;background:var(--sw-bg);color:var(--sw-fg);margin-bottom:10px}
    .swadmf-qi:focus{outline:none;border-color:var(--sw-primary);box-shadow:0 0 0 3px color-mix(in srgb,var(--sw-primary) 16%,transparent)}
    @media(max-width:900px){.swadmf-grid{grid-template-columns:1fr}.swadmf-side{position:static}.swadmf-row{grid-template-columns:1fr}}
</style>
@endpush
@push('scripts')
<script>
function swPhoto(input){
    var wrap=input.closest('.swadmf-photo'),img=wrap.querySelector('.swadmf-photo-prev'),t=wrap.querySelector('.swadmf-photo-t'),f=input.files&&input.files[0];
    if(f){var r=new FileReader();r.onload=function(e){img.src=e.target.result;img.hidden=false;wrap.classList.add('has-img');t.textContent='Change photo';};r.readAsDataURL(f);}
    else{img.hidden=true;wrap.classList.remove('has-img');t.textContent='Click to upload a photo';}
}
function swFileName(input){
    var n=input.closest('.swadmf-file').querySelector('.swadmf-file-name'),f=input.files&&input.files[0];
    n.textContent=f?f.name:'No file chosen';
}
function swQEnq(e){e.preventDefault();var f=e.target,n=document.getElementById('swQNote');n.textContent='Sending…';n.style.color='#666';
fetch(f.action,{method:'POST',headers:{'X-Requested-With':'XMLHttpRequest','Accept':'application/json'},body:new FormData(f)})
.then(function(r){return r.json();}).then(function(d){n.textContent=d.message||'Thank you!';n.style.color=d.status==='success'?'green':'crimson';if(d.status==='success')f.reset();})
.catch(function(){n.textContent='Something went wrong.';n.style.color='crimson';});return false;}
</script>
@endpush
