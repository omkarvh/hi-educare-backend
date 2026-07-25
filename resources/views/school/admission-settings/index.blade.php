@extends('adminlte::page')

@section('title', 'Admission Form Settings')

@section('content_header')
<div class="d-flex justify-content-between align-items-center">
    <h1>Admission Form Configuration</h1>
    <button type="button" class="btn btn-info shadow-sm" data-toggle="modal" data-target="#howItWorksModal">
        <i class="fas fa-question-circle mr-1"></i> How it Works
    </button>
</div>
@stop

@section('content')
<div class="container-fluid">

    @if(session('success'))
    <div class="alert alert-success alert-dismissible">
        <button type="button" class="close" data-dismiss="alert" aria-hidden="true">Ã—</button>
        <h5><i class="icon fas fa-check"></i> Success!</h5>
        {{ session('success') }}
    </div>
    @endif

    @if($errors->any())
    <div class="alert alert-danger alert-dismissible fade show">
        <button type="button" class="close" data-dismiss="alert">&times;</button>
        <h5><i class="icon fas fa-exclamation-triangle"></i> Please fix the following errors:</h5>
        <ul class="mb-0">
            @foreach($errors->all() as $error)
            <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>
    @endif

    <div class="row">
        <!-- 1. Fee & Payment Settings -->
        <div class="col-md-4">
            <div class="card card-outline card-primary">
                <div class="card-header">
                    <h3 class="card-title"><i class="fas fa-wallet mr-1"></i> Fee & Payment Settings</h3>
                </div>
                <form action="{{ route('school.admission-settings.update-settings') }}" method="POST" enctype="multipart/form-data">
                    @csrf
                    <div class="card-body">
                        <div class="form-group">
                            <div class="custom-control custom-switch">
                                <input type="checkbox" class="custom-control-input" id="feeSwitch" name="admission_fee_enabled" {{ old('admission_fee_enabled', $school->admission_fee_enabled) ? 'checked' : '' }}>
                                <label class="custom-control-label" for="feeSwitch">Enable Admission Fee</label>
                            </div>
                        </div>
                        <div class="form-group">
                            <label>Custom Public URL Slug</label>
                            <input type="text" name="slug" class="form-control @error('slug') is-invalid @enderror" value="{{ old('slug', $school->slug) }}" placeholder="e.g., my-great-school">
                            <small class="form-text text-muted">
                                @if(!empty($usesBuilder))
                                    This will be your admission link: <strong>{{ $admissionUrl }}</strong>
                                    <span class="d-block mt-1"><i class="fas fa-check-circle text-success"></i> Shown natively on your website — matches your site design.</span>
                                @else
                                    This will be your admission link: {{ explode('apply/', $admissionUrl)[0] }}apply/<strong>{{ $school->slug ?? 'your-slug' }}</strong>
                                @endif
                            </small>
                            @error('slug')<span class="invalid-feedback">{{ $message }}</span>@enderror
                        </div>
                        <div class="form-group">
                            <label>Fee Amount ({{ $school->currency_symbol }})</label>
                            <input type="number" step="0.01" name="admission_fee_amount" class="form-control @error('admission_fee_amount') is-invalid @enderror" value="{{ old('admission_fee_amount', $school->admission_fee_amount) }}" placeholder="0.00">
                            @error('admission_fee_amount')<span class="invalid-feedback">{{ $message }}</span>@enderror
                        </div>
                        <div class="form-group">
                            <label>Payment QR Code (UPI)</label>
                            @if($school->admission_qr_code)
                            <div class="mb-2 p-2 border rounded text-center bg-light">
                                <img src="{{ \App\Support\Media::url($school->admission_qr_code) }}" style="max-height: 100px;">
                            </div>
                            @endif
                            <div class="custom-file">
                                <input type="file" class="custom-file-input @error('admission_qr_code') is-invalid @enderror" id="qrFile" name="admission_qr_code" accept="image/*">
                                <label class="custom-file-label" for="qrFile">Choose file...</label>
                                @error('admission_qr_code')<span class="invalid-feedback">{{ $message }}</span>@enderror
                            </div>
                            <small class="text-muted">Upload your GPay/PhonePe/Paytm QR Code image. (png, jpg â€” max 2MB)</small>
                        </div>
                    </div>
                    <div class="card-footer">
                        <button type="submit" class="btn btn-primary btn-block">Save Settings</button>
                    </div>
                </form>
            </div>
        </div>

        <!-- 2. Custom Form Fields Builder -->
        <div class="col-md-8">
            <div class="card card-outline card-info">
                <div class="card-header">
                    <h3 class="card-title"><i class="fas fa-tasks mr-1"></i> Custom Form Fields</h3>
                </div>
                <div class="card-body">
                    <!-- Add New Field Form -->
                    <form action="{{ route('school.admission-settings.store-field') }}" method="POST" class="mb-4 p-3 bg-light rounded border">
                        @csrf
                        <h6 class="mb-3 text-secondary font-weight-bold">Add New Field</h6>
                        <div class="row">
                            <div class="col-md-4 mb-2">
                                <input type="text" name="field_label" class="form-control @error('field_label') is-invalid @enderror" placeholder="Field Label (e.g. Blood Group)" value="{{ old('field_label') }}" required>
                                @error('field_label')<span class="invalid-feedback">{{ $message }}</span>@enderror
                            </div>
                            <div class="col-md-3 mb-2">
                                <select name="field_type" class="form-control @error('field_type') is-invalid @enderror" required>
                                    <option value="text" {{ old('field_type') == 'text' ? 'selected' : '' }}>Text Input</option>
                                    <option value="number" {{ old('field_type') == 'number' ? 'selected' : '' }}>Number</option>
                                    <option value="select" {{ old('field_type') == 'select' ? 'selected' : '' }}>Dropdown Select</option>
                                    <option value="date" {{ old('field_type') == 'date' ? 'selected' : '' }}>Date Picker</option>
                                    <option value="textarea" {{ old('field_type') == 'textarea' ? 'selected' : '' }}>Text Area</option>
                                    <option value="file" {{ old('field_type') == 'file' ? 'selected' : '' }}>File Upload (Image/PDF)</option>
                                </select>
                                @error('field_type')<span class="invalid-feedback">{{ $message }}</span>@enderror
                            </div>
                            <div class="col-md-3 mb-2">
                                <input type="text" name="options" class="form-control" placeholder="Options (comma separated)" value="{{ old('options') }}">
                                <small class="text-muted d-block mt-1" style="font-size: 10px; line-height: 1.2;">Only for Dropdown</small>
                            </div>
                            <div class="col-md-2 mb-2">
                                <button type="submit" class="btn btn-success btn-block"><i class="fas fa-plus"></i> Add</button>
                            </div>
                        </div>
                        <div class="row mt-2">
                            <div class="col-md-4">
                                <div class="form-check pt-2">
                                    <input class="form-check-input" type="checkbox" name="is_required" id="reqCheck" {{ old('is_required') ? 'checked' : '' }}>
                                    <label class="form-check-label" for="reqCheck">Required Field</label>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <input type="number" name="sort_order" class="form-control form-control-sm" placeholder="Sort Order (0, 1, 2...)" value="{{ old('sort_order') }}">
                            </div>
                        </div>
                    </form>

                    <!-- List of Existing Fields -->
                    <div class="table-responsive" style="max-height: 400px; overflow-y: auto;">
                        <table class="table table-bordered table-striped table-hover table-sm">
                            <thead class="thead-light">
                                <tr>
                                    <th width="10%">Order</th>
                                    <th>Label</th>
                                    <th>Type</th>
                                    <th>Required</th>
                                    <th width="15%">Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($fields as $field)
                                <tr>
                                    <td>{{ $field->sort_order }}</td>
                                    <td>{{ $field->field_label }}</td>
                                    <td><span class="badge badge-info">{{ $field->field_type }}</span></td>
                                    <td>
                                        @if($field->is_required)
                                        <span class="badge badge-danger">Yes</span>
                                        @else
                                        <span class="badge badge-secondary">No</span>
                                        @endif
                                    </td>
                                    <td>
                                        <button type="button" class="btn btn-xs btn-info" data-toggle="modal" data-target="#editFieldModal{{ $field->id }}"><i class="fas fa-edit"></i></button>
                                        <form action="{{ route('school.admission-settings.delete-field', $field->id) }}" method="POST" class="d-inline">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="btn btn-xs btn-danger" onclick="return confirm('Delete this field?')"><i class="fas fa-trash"></i></button>
                                        </form>
                                    </td>
                                </tr>
                                @empty
                                <tr>
                                    <td colspan="5" class="text-center text-muted">No custom fields added yet.</td>
                                </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- 3. Smart Share & Digital Card Section -->
    <div class="row mt-3">
        <div class="col-12">
            <div class="card card-outline card-purple">
                <div class="card-header">
                    <h3 class="card-title"><i class="fas fa-share-alt mr-1"></i> Smart Share & Digital Card</h3>
                </div>
                <div class="card-body">
                    <div class="row">
                        <!-- Left: Link Sharing -->
                        <div class="col-md-6 border-right">
                            <div class="form-group">
                                <label>Direct Admission Link</label>
                                <div class="input-group mb-3">
                                    <input type="text" id="admissionLink" class="form-control" value="{{ $admissionUrl }}" readonly>
                                    <div class="input-group-append">
                                        <button class="btn btn-purple bg-purple" onclick="copyLink()">
                                            <i class="fas fa-copy"></i> Copy
                                        </button>
                                    </div>
                                </div>
                            </div>

                            <a href="{{ $admissionUrl }}" target="_blank" class="btn btn-outline-primary btn-block mb-4">
                                <i class="fas fa-external-link-alt"></i> Preview Admission Form
                            </a>

                            <div class="callout callout-info">
                                <h5><i class="fas fa-info-circle"></i> Instructions</h5>
                                <p>Use the <strong>Digital Card</strong> on the right to promote admissions. You can:</p>
                                <ul>
                                    <li>Share on WhatsApp Status or Groups.</li>
                                    <li>Print and stick it on your Notice Board.</li>
                                    <li>Attach it to your email signature.</li>
                                </ul>
                            </div>
                        </div>

                        <!-- Right: Stylish QR Card Generator -->
                        <div class="col-md-6 d-flex flex-column align-items-center justify-content-center">

                            <h5 class="mb-3 text-secondary">Digital Admission Card</h5>

                            <!-- THE CARD DESIGN (Target for HTML2Canvas) -->
                            <div id="digitalCard" style="width: 320px; background: white; border-radius: 15px; box-shadow: 0 4px 15px rgba(0,0,0,0.1); overflow: hidden; position: relative; border: 1px solid #e0e0e0;">
                                <!-- Header Gradient -->
                                <div style="background: linear-gradient(135deg, #6f42c1 0%, #007bff 100%); padding: 25px 20px; text-align: center; color: white;">
                                    @if($school->logo)
                                    <img src="{{ \App\Support\Media::url($school->logo) }}" style="width: 70px; height: 70px; background: white; border-radius: 50%; padding: 5px; margin-bottom: 10px; object-fit: contain; box-shadow: 0 2px 5px rgba(0,0,0,0.2);">
                                    @else
                                    <div style="width: 70px; height: 70px; background: white; border-radius: 50%; margin: 0 auto 10px auto; display:flex; align-items:center; justify-content:center; color:#6f42c1; font-size:28px; box-shadow: 0 2px 5px rgba(0,0,0,0.2);"><i class="fas fa-university"></i></div>
                                    @endif
                                    <h5 style="margin: 0; font-weight: 700; font-size: 18px; line-height: 1.2;">{{ Str::limit($school->name, 35) }}</h5>
                                    <p style="margin: 5px 0 0; font-size: 13px; opacity: 0.9; font-weight: 300;">Admissions Open {{ date('Y') }}-{{ date('y')+1 }}</p>
                                </div>

                                <div style="padding: 25px; text-align: center; background: #fff;">
                                    <style>
                                        #qrcode-container {
                                            width: 154px !important;
                                            height: 154px !important;
                                            display: flex !important;
                                            align-items: center;
                                            justify-content: center;
                                            overflow: hidden;
                                            margin: 0 auto !important;
                                        }
                                        #qrcode-container img,
                                        #qrcode-container canvas {
                                            width: 128px !important;
                                            height: 128px !important;
                                            display: block !important;
                                            margin: 0 auto !important;
                                        }
                                    </style>
                                    <div id="qrcode-container" style="padding: 12px; border: 2px dashed #6f42c1; border-radius: 10px; background: #f8f9fa;"></div>
                                    <p style="margin-top: 15px; font-weight: 700; color: #333; font-size: 16px;">Scan to Apply Online</p>
                                    <p style="font-size: 12px; color: #777; margin-bottom: 0;">Scan using Camera, Google Lens or UPI App</p>
                                </div>

                                <!-- Footer -->
                                <div style="background: #f8f9fa; padding: 12px; text-align: center; border-top: 1px solid #eee; font-size: 11px; color: #888; font-weight: 500;">
                                    Powered by School Management System
                                </div>
                            </div>
                            <!-- End Card -->

                            <button onclick="downloadCard()" class="btn btn-success mt-4 shadow">
                                <i class="fas fa-download mr-1"></i> Download Card Image
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

</div>

{{-- Edit Field Modals --}}
@foreach($fields as $field)
<div class="modal fade" id="editFieldModal{{ $field->id }}" tabindex="-1" role="dialog">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <form action="{{ route('school.admission-settings.update-field', $field->id) }}" method="POST">
                @csrf
                @method('PUT')
                <div class="modal-header bg-info">
                    <h5 class="modal-title text-white">Edit Field: {{ $field->field_label }}</h5>
                    <button type="button" class="close text-white" data-dismiss="modal"><span>&times;</span></button>
                </div>
                <div class="modal-body">
                    <div class="form-group">
                        <label>Field Label <span class="text-danger">*</span></label>
                        <input type="text" name="field_label" class="form-control" value="{{ $field->field_label }}" required>
                    </div>
                    <div class="form-group">
                        <label>Field Type <span class="text-danger">*</span></label>
                        <select name="field_type" class="form-control" required>
                            <option value="text" {{ $field->field_type == 'text' ? 'selected' : '' }}>Text Input</option>
                            <option value="number" {{ $field->field_type == 'number' ? 'selected' : '' }}>Number</option>
                            <option value="select" {{ $field->field_type == 'select' ? 'selected' : '' }}>Dropdown Select</option>
                            <option value="date" {{ $field->field_type == 'date' ? 'selected' : '' }}>Date Picker</option>
                            <option value="textarea" {{ $field->field_type == 'textarea' ? 'selected' : '' }}>Text Area</option>
                            <option value="file" {{ $field->field_type == 'file' ? 'selected' : '' }}>File Upload (Image/PDF)</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Options (comma separated)</label>
                        <input type="text" name="options" class="form-control" value="{{ $field->options }}" placeholder="Only for Dropdown">
                    </div>
                    <div class="form-group">
                        <label>Sort Order</label>
                        <input type="number" name="sort_order" class="form-control" value="{{ $field->sort_order }}">
                    </div>
                    <div class="form-check">
                        <input class="form-check-input" type="checkbox" name="is_required" id="editReq{{ $field->id }}" {{ $field->is_required ? 'checked' : '' }}>
                        <label class="form-check-label" for="editReq{{ $field->id }}">Required Field</label>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary"><i class="fas fa-save"></i> Update Field</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endforeach

<!-- HOW IT WORKS MODAL -->
<div class="modal fade" id="howItWorksModal" tabindex="-1" role="dialog" aria-labelledby="howItWorksModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg" role="document">
        <div class="modal-content border-0 shadow-lg">
            <div class="modal-header bg-gradient-info text-white">
                <h5 class="modal-title font-weight-bold" id="howItWorksModalLabel">
                    <i class="fas fa-graduation-cap mr-2"></i> Understanding Admission Settings
                </h5>
                <button type="button" class="close text-white" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body bg-light">
                <div class="card shadow-sm border-primary mb-4">
                    <div class="card-body">
                         <h6 class="font-weight-bold text-dark border-bottom pb-2"><i class="fas fa-wallet text-primary mr-2"></i> 1. Payment Gateway & Custom Slug</h6>
                         <p class="text-sm text-muted mb-2">The <strong>Custom Public URL Slug</strong> determines the exact web link parents will click to apply (e.g., <code>/apply/my-school</code>). If you input an admission fee and upload a UPI QR Code underneath it, the system automatically forces a payment wall before parents can submit the form.</p>
                    </div>
                </div>

                <div class="card shadow-sm border-info mb-4">
                    <div class="card-body">
                         <h6 class="font-weight-bold text-dark border-bottom pb-2"><i class="fas fa-hammer text-info mr-2"></i> 2. The Custom Field Builder</h6>
                         <p class="text-sm text-muted mb-0">Unlike standard fields (like Name or DOB), you can use this tool to force parents to provide extra inputs during admission. For example, adding a 'Dropdown Select' for a <strong>Bus Route Stop</strong>. By checking the <strong>Required</strong> box, parents legally cannot proceed without answering the question.</p>
                    </div>
                </div>
                
                <div class="card shadow-sm border-purple mb-0">
                    <div class="card-body">
                         <h6 class="font-weight-bold text-dark border-bottom pb-2"><i class="fas fa-address-card text-purple mr-2"></i> 3. The Digital Admission Card</h6>
                         <p class="text-sm text-muted mb-0">The portal automatically generates a printable, scan-ready <strong>Digital Card</strong> containing a dynamic QR link precisely mathematically mapped to your school's unique admission form. Use the download button below it to instantly blast it to WhatsApp Status or print it for your school's front gate.</p>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline-secondary" data-dismiss="modal">Close Explanation</button>
            </div>
        </div>
    </div>
</div>

@stop

@section('js')
<!-- 1. Include QR Code Generator Library -->
<script src="{{ asset('local-cdn-cache/cdnjs-cloudflare-com-qrcode.min.js') }}"></script>

<!-- 2. Include HTML to Canvas Library -->
<script src="{{ asset('local-cdn-cache/cdnjs-cloudflare-com-html2canvas.min.js') }}"></script>

<script>
    // --- File Input Custom Label ---
    $(".custom-file-input").on("change", function() {
        var fileName = $(this).val().split("\\").pop();
        $(this).siblings(".custom-file-label").addClass("selected").html(fileName);
    });

    // --- 1. Generate QR Code on Page Load ---
    window.onload = function() {
        var url = "{{ $admissionUrl }}";
        var container = document.getElementById("qrcode-container");

        container.innerHTML = "";

        // Create QR Code (High Res internally to prevent blurriness)
        new QRCode(container, {
            text: url,
            width: 256,
            height: 256,
            colorDark: "#000000",
            colorLight: "#ffffff",
            correctLevel: QRCode.CorrectLevel.M
        });

        // Absolute Bulletproof Fix for html2canvas:
        // Convert the <canvas> to a static base64 <img> immediately on load.
        // html2canvas struggles with capturing <canvas> perfectly, but works 100% with static <img>.
        setTimeout(function() {
            var canvas = container.querySelector("canvas");
            if (canvas) {
                var img = document.createElement("img");
                img.src = canvas.toDataURL("image/png");
                img.style.width = "128px";
                img.style.height = "128px";
                img.style.display = "block";
                
                // Completely destroy the canvas, replacing it with the permanently safe image
                container.innerHTML = "";
                container.appendChild(img);
            }
        }, 500); // 500ms guarantees the library has fully drawn the QR
    };

    // --- 2. Copy Link Functionality ---
    function copyLink() {
        var copyText = document.getElementById("admissionLink");
        copyText.select();
        copyText.setSelectionRange(0, 99999);
        navigator.clipboard.writeText(copyText.value);

        if (typeof Swal !== 'undefined') {
            Swal.fire({
                icon: 'success',
                title: 'Link Copied!',
                toast: true,
                position: 'top-end',
                showConfirmButton: false,
                timer: 3000
            });
        } else {
            alert("Link copied to clipboard!");
        }
    }

    function downloadCard() {
        var element = document.getElementById("digitalCard");
        var btn = event.currentTarget;
        var originalText = btn.innerHTML;

        // Visual Feedback
        btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Processing...';
        btn.disabled = true;

        // The DOM is already 100% static images (converted on window.onload). 
        // We can capture it immediately without any async DOM swaps.
        html2canvas(element, {
            scale: 3,
            useCORS: true,
            backgroundColor: "#ffffff" // Prevents transparency bugs
        }).then(canvasOutput => {
            var link = document.createElement('a');
            link.download = 'Admission-Card-{{ Str::slug($school->name) }}.png';
            link.href = canvasOutput.toDataURL("image/png");
            link.click();

            btn.innerHTML = originalText;
            btn.disabled = false;
        }).catch(err => {
            console.error("Capture Error:", err);
            alert("Error generating image.");
            btn.innerHTML = originalText;
            btn.disabled = false;
        });
    }
</script>
@stop