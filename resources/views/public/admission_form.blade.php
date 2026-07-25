<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Online Admission - {{ $school->name }}</title>
    <meta name="description" content="Apply for admission at {{ $school->name }}. Fill out the online admission form to begin your enrollment process.">
    <!-- Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <!-- Bootstrap 5 -->
    <link href="{{ asset('local-cdn-cache/cdn-jsdelivr-net-bootstrap.min.css') }}" rel="stylesheet">
    <!-- FontAwesome -->
    <link rel="stylesheet" href="{{ asset('local-cdn-cache/cdnjs-cloudflare-com-all.min.css') }}">

    <style>
        :root {
            --primary: #4f46e5;
            --primary-light: #818cf8;
            --primary-dark: #3730a3;
            --accent: #06b6d4;
            --surface: #ffffff;
            --surface-alt: #f8fafc;
            --border: #e2e8f0;
            --border-light: #f1f5f9;
            --text-primary: #0f172a;
            --text-secondary: #475569;
            --text-muted: #94a3b8;
            --success: #10b981;
            --danger: #ef4444;
            --warning: #f59e0b;
            --gradient-start: #4f46e5;
            --gradient-end: #7c3aed;
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            background: var(--surface-alt);
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, sans-serif;
            font-size: 0.95rem;
            color: var(--text-primary);
            min-height: 100vh;
            display: flex;
            flex-direction: column;
        }

        /* ============ HERO HEADER ============ */
        .hero-header {
            background: linear-gradient(135deg, var(--gradient-start) 0%, var(--gradient-end) 50%, #a855f7 100%);
            padding: 0;
            position: relative;
            overflow: hidden;
        }

        .hero-header::before {
            content: '';
            position: absolute;
            top: -50%;
            right: -20%;
            width: 500px;
            height: 500px;
            background: radial-gradient(circle, rgba(255,255,255,0.08) 0%, transparent 70%);
            border-radius: 50%;
        }

        .hero-header::after {
            content: '';
            position: absolute;
            bottom: -30%;
            left: -10%;
            width: 400px;
            height: 400px;
            background: radial-gradient(circle, rgba(255,255,255,0.05) 0%, transparent 70%);
            border-radius: 50%;
        }

        .hero-inner {
            position: relative;
            z-index: 2;
            padding: 32px 0;
        }

        .school-logo-wrap {
            width: 72px;
            height: 72px;
            background: rgba(255,255,255,0.2);
            backdrop-filter: blur(10px);
            border-radius: 18px;
            display: flex;
            align-items: center;
            justify-content: center;
            border: 2px solid rgba(255,255,255,0.3);
            flex-shrink: 0;
        }

        .school-logo-wrap img {
            width: 52px;
            height: 52px;
            object-fit: contain;
            border-radius: 10px;
        }

        .school-logo-wrap .logo-placeholder {
            font-size: 1.8rem;
            color: #fff;
        }

        .hero-school-name {
            font-size: 1.6rem;
            font-weight: 800;
            color: #fff;
            margin-bottom: 4px;
            letter-spacing: -0.02em;
        }

        .hero-school-address {
            color: rgba(255,255,255,0.85);
            font-size: 0.9rem;
            font-weight: 400;
        }

        .hero-badge {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            background: rgba(255,255,255,0.15);
            backdrop-filter: blur(10px);
            border: 1px solid rgba(255,255,255,0.25);
            color: #fff;
            padding: 8px 18px;
            border-radius: 50px;
            font-size: 0.82rem;
            font-weight: 600;
            letter-spacing: 0.5px;
            text-transform: uppercase;
            margin-top: 12px;
        }

        .hero-badge i {
            font-size: 0.7rem;
            animation: pulse 2s infinite;
        }

        @keyframes pulse {
            0%, 100% { opacity: 1; }
            50% { opacity: 0.4; }
        }

        /* ============ MAIN CONTENT ============ */
        .main-content {
            padding: 32px 0 60px;
            flex: 1;
        }

        /* ============ FORM CARDS ============ */
        .form-card {
            background: var(--surface);
            border-radius: 16px;
            box-shadow: 0 1px 3px rgba(0,0,0,0.04), 0 6px 16px rgba(0,0,0,0.04);
            padding: 0;
            margin-bottom: 24px;
            border: 1px solid var(--border);
            overflow: hidden;
            transition: box-shadow 0.3s ease;
        }

        .form-card:hover {
            box-shadow: 0 4px 6px rgba(0,0,0,0.04), 0 10px 24px rgba(0,0,0,0.06);
        }

        .card-header-bar {
            display: flex;
            align-items: center;
            gap: 14px;
            padding: 20px 28px;
            border-bottom: 1px solid var(--border-light);
            background: linear-gradient(135deg, #f8fafc 0%, #f1f5f9 100%);
        }

        .card-header-icon {
            width: 42px;
            height: 42px;
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1rem;
            flex-shrink: 0;
        }

        .card-header-icon.blue {
            background: linear-gradient(135deg, #dbeafe, #bfdbfe);
            color: #2563eb;
        }

        .card-header-icon.emerald {
            background: linear-gradient(135deg, #d1fae5, #a7f3d0);
            color: #059669;
        }

        .card-header-icon.amber {
            background: linear-gradient(135deg, #fef3c7, #fde68a);
            color: #d97706;
        }

        .card-header-title {
            font-size: 1.05rem;
            font-weight: 700;
            color: var(--text-primary);
            letter-spacing: -0.01em;
        }

        .card-header-subtitle {
            font-size: 0.8rem;
            color: var(--text-muted);
            font-weight: 400;
        }

        .card-body-content {
            padding: 24px 28px 28px;
        }

        /* ============ FORM ELEMENTS ============ */
        .form-label {
            margin-bottom: 6px;
            font-weight: 600;
            font-size: 0.82rem;
            color: var(--text-secondary);
            text-transform: uppercase;
            letter-spacing: 0.4px;
        }

        .form-control,
        .form-select {
            border-radius: 10px;
            font-size: 0.95rem;
            padding: 11px 16px;
            border: 1.5px solid var(--border);
            background-color: var(--surface-alt);
            color: var(--text-primary);
            transition: all 0.2s ease;
        }

        .form-control::placeholder {
            color: var(--text-muted);
            font-weight: 400;
        }

        .form-control:focus,
        .form-select:focus {
            background-color: var(--surface);
            border-color: var(--primary-light);
            box-shadow: 0 0 0 4px rgba(79, 70, 229, 0.08);
        }

        .input-group-text {
            border-radius: 10px 0 0 10px;
            border: 1.5px solid var(--border);
            border-right: 0;
            background: var(--surface-alt);
            color: var(--text-muted);
        }

        .input-group .form-control {
            border-left: 0;
            border-radius: 0 10px 10px 0;
        }

        .input-group:focus-within .input-group-text {
            border-color: var(--primary-light);
        }

        .mb-field {
            margin-bottom: 20px;
        }

        /* Photo Upload Zone */
        .photo-upload-zone {
            position: relative;
            border: 2px dashed var(--border);
            border-radius: 12px;
            padding: 20px;
            text-align: center;
            background: var(--surface-alt);
            transition: all 0.3s ease;
            cursor: pointer;
        }

        .photo-upload-zone:hover {
            border-color: var(--primary-light);
            background: #f0f0ff;
        }

        .photo-upload-zone i {
            font-size: 1.8rem;
            color: var(--primary-light);
            margin-bottom: 8px;
        }

        .photo-upload-zone input[type="file"] {
            position: absolute;
            inset: 0;
            opacity: 0;
            cursor: pointer;
        }

        /* ============ QR PAYMENT ============ */
        .qr-box {
            display: flex;
            align-items: flex-start;
            background: linear-gradient(135deg, #fffbeb 0%, #fef3c7 100%);
            border: 1px solid #fde68a;
            padding: 24px;
            border-radius: 14px;
            gap: 24px;
        }

        .qr-image-container {
            flex-shrink: 0;
        }

        .qr-img {
            width: 140px;
            height: 140px;
            border-radius: 12px;
            border: 3px solid #fff;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.1);
        }

        /* ============ SUBMIT BUTTON ============ */
        .btn-submit {
            padding: 16px 56px;
            font-size: 1rem;
            font-weight: 700;
            letter-spacing: 0.5px;
            border-radius: 14px;
            text-transform: uppercase;
            background: linear-gradient(135deg, var(--gradient-start), var(--gradient-end));
            border: none;
            color: #fff;
            position: relative;
            overflow: hidden;
            transition: all 0.3s ease;
            box-shadow: 0 4px 16px rgba(79, 70, 229, 0.3);
        }

        .btn-submit:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 24px rgba(79, 70, 229, 0.4);
            color: #fff;
        }

        .btn-submit:active {
            transform: translateY(0);
        }

        /* ============ SIDEBAR ============ */
        .sidebar-card {
            background: var(--surface);
            border-radius: 16px;
            border: 1px solid var(--border);
            overflow: hidden;
            box-shadow: 0 1px 3px rgba(0,0,0,0.04), 0 6px 16px rgba(0,0,0,0.04);
            margin-bottom: 20px;
        }

        .sidebar-card-header {
            padding: 18px 22px;
            border-bottom: 1px solid var(--border-light);
            background: linear-gradient(135deg, #f8fafc, #f1f5f9);
        }

        .sidebar-card-header h6 {
            font-weight: 700;
            font-size: 0.88rem;
            color: var(--text-primary);
            margin: 0;
            letter-spacing: 0.3px;
        }

        .sidebar-card-body {
            padding: 18px 22px;
        }

        .instruction-item {
            display: flex;
            align-items: flex-start;
            gap: 12px;
            margin-bottom: 14px;
        }

        .instruction-item:last-child {
            margin-bottom: 0;
        }

        .instruction-check {
            width: 22px;
            height: 22px;
            border-radius: 50%;
            background: linear-gradient(135deg, #d1fae5, #a7f3d0);
            display: flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
            margin-top: 1px;
        }

        .instruction-check i {
            font-size: 0.6rem;
            color: #059669;
        }

        .instruction-text {
            font-size: 0.88rem;
            color: var(--text-secondary);
            line-height: 1.5;
        }

        /* Contact Card */
        .contact-card {
            background: linear-gradient(135deg, var(--gradient-start), var(--gradient-end));
            border-radius: 16px;
            padding: 28px 22px;
            text-align: center;
            color: #fff;
            border: none;
            position: relative;
            overflow: hidden;
        }

        .contact-card::before {
            content: '';
            position: absolute;
            top: -40%;
            right: -30%;
            width: 200px;
            height: 200px;
            background: radial-gradient(circle, rgba(255,255,255,0.1) 0%, transparent 70%);
            border-radius: 50%;
        }

        .contact-card-label {
            font-size: 0.72rem;
            text-transform: uppercase;
            letter-spacing: 1.5px;
            font-weight: 600;
            color: rgba(255,255,255,0.7);
            margin-bottom: 14px;
        }

        .contact-phone {
            font-size: 1.3rem;
            font-weight: 700;
            margin-bottom: 6px;
            position: relative;
            z-index: 1;
        }

        .contact-phone a {
            color: #fff;
            text-decoration: none;
        }

        .contact-phone a:hover {
            text-decoration: underline;
        }

        .contact-email {
            font-size: 0.85rem;
            color: rgba(255,255,255,0.8);
            position: relative;
            z-index: 1;
        }

        /* ============ ALERTS ============ */
        .alert-modern {
            border-radius: 14px;
            padding: 16px 20px;
            border: none;
            box-shadow: 0 2px 8px rgba(0,0,0,0.06);
            font-size: 0.9rem;
        }

        .alert-modern.alert-success {
            background: linear-gradient(135deg, #ecfdf5, #d1fae5);
            color: #065f46;
        }

        .alert-modern.alert-danger {
            background: linear-gradient(135deg, #fef2f2, #fee2e2);
            color: #991b1b;
        }

        /* ============ FOOTER ============ */
        .site-footer {
            background: var(--surface);
            border-top: 1px solid var(--border);
            padding: 20px 0;
            text-align: center;
            color: var(--text-muted);
            font-size: 0.82rem;
        }

        /* ============ RESPONSIVE ============ */
        @media (max-width: 991.98px) {
            .hero-school-name {
                font-size: 1.3rem;
            }
            .card-body-content {
                padding: 20px;
            }
            .card-header-bar {
                padding: 16px 20px;
            }
        }

        @media (max-width: 767.98px) {
            .hero-inner {
                padding: 24px 0;
            }
            .hero-school-name {
                font-size: 1.15rem;
            }
            .school-logo-wrap {
                width: 56px;
                height: 56px;
            }
            .school-logo-wrap img {
                width: 40px;
                height: 40px;
            }
            .qr-box {
                flex-direction: column;
                align-items: center;
                text-align: center;
            }
            .btn-submit {
                width: 100%;
                padding: 16px 24px;
            }
        }
    </style>
</head>

<body>

    <!-- ============ HERO HEADER ============ -->
    <header class="hero-header">
        <div class="container">
            <div class="hero-inner">
                <div class="d-flex align-items-center gap-3">
                    <div class="school-logo-wrap">
                        @if($school->logo)
                        <img src="{{ $school->logo_url }}" alt="{{ $school->name }} Logo">
                        @else
                        <i class="fas fa-university logo-placeholder"></i>
                        @endif
                    </div>
                    <div>
                        <h1 class="hero-school-name">{{ $school->name }}</h1>
                        <p class="hero-school-address mb-0">
                            <i class="fas fa-map-marker-alt me-1"></i> {{ $school->address }}
                        </p>
                    </div>
                </div>
                <div class="hero-badge">
                    <i class="fas fa-circle"></i> Admissions Open {{ date('Y') }}-{{ date('y') + 1 }}
                </div>
            </div>
        </div>
    </header>

    <!-- ============ MAIN CONTENT ============ -->
    <div class="container main-content">
        <div class="row g-4">

            <!-- Left Side: Form -->
            <div class="col-lg-8">

                @if(session('success'))
                <div class="alert alert-modern alert-success mb-4">
                    <div class="d-flex align-items-center">
                        <i class="fas fa-check-circle fa-lg me-3"></i>
                        <div>
                            <strong>Application Submitted!</strong>
                            <div>{{ session('success') }}</div>
                        </div>
                    </div>
                </div>
                @endif

                @if(session('error'))
                <div class="alert alert-modern alert-danger mb-4">
                    <div class="d-flex align-items-center">
                        <i class="fas fa-exclamation-circle fa-lg me-3"></i>
                        <div>
                            <strong>Something went wrong</strong>
                            <div>{{ session('error') }}</div>
                        </div>
                    </div>
                </div>
                @endif

                @if($errors->any())
                <div class="alert alert-modern alert-danger mb-4">
                    <ul class="mb-0 ps-3">
                        @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
                @endif

                <form action="{{ route('public.admission.store', $school->slug) }}" method="POST" enctype="multipart/form-data" id="admission-form">
                    @csrf

                    <!-- SECTION 1: APPLICANT DETAILS -->
                    <div class="form-card">
                        <div class="card-header-bar">
                            <div class="card-header-icon blue">
                                <i class="fas fa-user-graduate"></i>
                            </div>
                            <div>
                                <div class="card-header-title">Applicant Details</div>
                                <div class="card-header-subtitle">Student & parent information</div>
                            </div>
                        </div>

                        <div class="card-body-content">
                            <div class="row">

                                <!-- Student Photo Upload -->
                                <div class="col-12 mb-field">
                                    <label class="form-label">Student Photograph</label>
                                    <div class="photo-upload-zone">
                                        <i class="fas fa-cloud-upload-alt d-block"></i>
                                        <div class="fw-600 text-secondary" style="font-size: 0.88rem;">
                                            Drag & drop or click to upload
                                        </div>
                                        <div class="text-muted" style="font-size: 0.78rem; margin-top: 4px;">
                                            JPG, PNG â€” Max 2MB
                                        </div>
                                        <input type="file" name="student_photo" accept="image/png, image/jpeg, image/jpg" id="student-photo-input">
                                    </div>
                                </div>

                                <!-- Student Name -->
                                <div class="col-md-6 mb-field">
                                    <label class="form-label" for="student_name">Student Name <span class="text-danger">*</span></label>
                                    <input type="text" name="student_name" id="student_name" class="form-control" value="{{ old('student_name') }}" placeholder="Enter full name" required>
                                </div>

                                <!-- Class -->
                                <div class="col-md-6 mb-field">
                                    <label class="form-label" for="class_name">Applying For @term('class') <span class="text-danger">*</span></label>
                                    <select name="class_name" id="class_name" class="form-select" required>
                                        <option value="">Select @term('class')</option>
                                        @foreach($classes as $class)
                                            <option value="{{ $class->name }}" {{ old('class_name') == $class->name ? 'selected' : '' }}>{{ $class->name }}</option>
                                        @endforeach
                                    </select>
                                </div>

                                <!-- Parent Name -->
                                <div class="col-md-6 mb-field">
                                    <label class="form-label" for="parent_name">Parent/Guardian Name <span class="text-danger">*</span></label>
                                    <input type="text" name="parent_name" id="parent_name" class="form-control" value="{{ old('parent_name') }}" placeholder="Father / Mother name" required>
                                </div>

                                <!-- WhatsApp Number -->
                                <div class="col-md-6 mb-field">
                                    <label class="form-label" for="phone">WhatsApp Number <span class="text-danger">*</span></label>
                                    <div class="input-group">
                                        <span class="input-group-text"><i class="fab fa-whatsapp" style="color: #25d366;"></i></span>
                                        <input type="number" name="phone" id="phone" class="form-control" value="{{ old('phone') }}" placeholder="e.g. 9876543210" required>
                                    </div>
                                </div>

                                <!-- Email -->
                                <div class="col-md-6 mb-field">
                                    <label class="form-label" for="email">Email Address</label>
                                    <input type="email" name="email" id="email" class="form-control" value="{{ old('email') }}" placeholder="Optional">
                                </div>

                                <!-- Address -->
                                <div class="col-md-6 mb-field">
                                    <label class="form-label" for="notes">City / Address</label>
                                    <input type="text" name="notes" id="notes" class="form-control" value="{{ old('notes') }}" placeholder="City / Area">
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- SECTION 2: ADDITIONAL INFORMATION (Dynamic) -->
                    @if(isset($customFields) && $customFields->count() > 0)
                    <div class="form-card">
                        <div class="card-header-bar">
                            <div class="card-header-icon emerald">
                                <i class="fas fa-list-alt"></i>
                            </div>
                            <div>
                                <div class="card-header-title">Additional Information</div>
                                <div class="card-header-subtitle">Extra details required by the school</div>
                            </div>
                        </div>

                        <div class="card-body-content">
                            <div class="row">
                                @foreach($customFields as $field)
                                <div class="col-md-4 mb-field">
                                    <label class="form-label">
                                        {{ Str::limit($field->field_label, 30) }}
                                        @if($field->is_required) <span class="text-danger">*</span> @endif
                                    </label>

                                    @if($field->field_type == 'text')
                                    <input type="text" name="custom_{{ $field->field_name }}" class="form-control" {{ $field->is_required ? 'required' : '' }}>

                                    @elseif($field->field_type == 'number')
                                    <input type="number" name="custom_{{ $field->field_name }}" class="form-control" {{ $field->is_required ? 'required' : '' }}>

                                    @elseif($field->field_type == 'select')
                                    <select name="custom_{{ $field->field_name }}" class="form-select" {{ $field->is_required ? 'required' : '' }}>
                                        <option value="">Select</option>
                                        @foreach(explode(',', $field->options) as $option)
                                        <option value="{{ trim($option) }}">{{ trim($option) }}</option>
                                        @endforeach
                                    </select>

                                    @elseif($field->field_type == 'date')
                                    <input type="date" name="custom_{{ $field->field_name }}" class="form-control" {{ $field->is_required ? 'required' : '' }}>

                                    @elseif($field->field_type == 'textarea')
                                    <textarea name="custom_{{ $field->field_name }}" class="form-control" rows="2" {{ $field->is_required ? 'required' : '' }}></textarea>

                                    @elseif($field->field_type == 'file')
                                    <input type="file" name="custom_{{ $field->field_name }}" class="form-control" accept=".jpg,.jpeg,.png,.pdf" {{ $field->is_required ? 'required' : '' }}>
                                    @endif
                                </div>
                                @endforeach
                            </div>
                        </div>
                    </div>
                    @endif

                    <!-- SECTION 3: FEE PAYMENT (Large QR) -->
                    @if($school->admission_fee_enabled)
                    <div class="form-card">
                        <div class="card-header-bar">
                            <div class="card-header-icon amber">
                                <i class="fas fa-wallet"></i>
                            </div>
                            <div>
                                <div class="card-header-title">Fee Payment</div>
                                <div class="card-header-subtitle">Complete payment to process your application</div>
                            </div>
                        </div>

                        <div class="card-body-content">
                            <div class="qr-box">
                                <!-- QR Image Container -->
                                <div class="qr-image-container">
                                    @if($school->admission_qr_code)
                                    <img src="{{ \App\Support\Media::url($school->admission_qr_code) }}" class="qr-img" alt="Payment QR Code">
                                    @else
                                    <div style="width: 140px; height: 140px; background: #fff; border-radius: 12px; display: flex; align-items: center; justify-content: center; border: 2px dashed #e2e8f0;">
                                        <div class="text-center text-muted">
                                            <i class="fas fa-qrcode" style="font-size: 2rem;"></i>
                                            <div style="font-size: 0.75rem; margin-top: 4px;">No QR</div>
                                        </div>
                                    </div>
                                    @endif
                                </div>

                                <!-- Payment Details -->
                                <div class="flex-grow-1">
                                    <h4 class="fw-bold mb-2" style="color: var(--text-primary);">
                                        Fee Amount: <span style="color: var(--primary);">{{ $school->currency_symbol }}{{ $school->admission_fee_amount }}</span>
                                    </h4>
                                    <div style="color: var(--text-secondary); font-size: 0.9rem; line-height: 1.8; margin-bottom: 16px;">
                                        <div><span class="fw-600">1.</span> Scan the QR code using GPay, PhonePe, or Paytm</div>
                                        <div><span class="fw-600">2.</span> Pay {{ $school->currency_symbol }}{{ $school->admission_fee_amount }}</div>
                                        <div><span class="fw-600">3.</span> Enter the <strong>Transaction ID / UTR</strong> below</div>
                                    </div>

                                    <div>
                                        <label class="form-label">Transaction / UTR Number <span class="text-danger">*</span></label>
                                        <input type="text" name="payment_transaction_id" class="form-control" style="border-color: #fbbf24;" placeholder="e.g. 234567XXXXXX" required>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    @endif

                    <!-- Submit Button -->
                    <div class="text-center mt-4 mb-4">
                        <button type="submit" class="btn btn-submit" id="submit-btn">
                            <i class="fas fa-paper-plane me-2"></i> Submit Application
                        </button>
                        <div class="text-muted mt-3" style="font-size: 0.8rem;">
                            <i class="fas fa-lock me-1"></i> Your information is secure and encrypted
                        </div>
                    </div>

                </form>
            </div>

            <!-- Right Side: Sidebar -->
            <div class="col-lg-4">
                <div class="sticky-top" style="top: 24px; z-index: 1;">

                    <!-- Instructions -->
                    <div class="sidebar-card mb-4">
                        <div class="sidebar-card-header">
                            <h6><i class="fas fa-info-circle me-2" style="color: var(--primary);"></i> Instructions</h6>
                        </div>
                        <div class="sidebar-card-body">
                            <div class="instruction-item">
                                <div class="instruction-check">
                                    <i class="fas fa-check"></i>
                                </div>
                                <div class="instruction-text">Fields marked with <strong class="text-danger">(*)</strong> are mandatory.</div>
                            </div>
                            <div class="instruction-item">
                                <div class="instruction-check">
                                    <i class="fas fa-check"></i>
                                </div>
                                <div class="instruction-text">Please provide a valid <strong>WhatsApp Number</strong> for admission updates.</div>
                            </div>
                            @if($school->admission_fee_enabled)
                            <div class="instruction-item">
                                <div class="instruction-check">
                                    <i class="fas fa-check"></i>
                                </div>
                                <div class="instruction-text">Admission fee of <strong>{{ $school->currency_symbol }}{{ $school->admission_fee_amount }}</strong> is non-refundable.</div>
                            </div>
                            <div class="instruction-item">
                                <div class="instruction-check">
                                    <i class="fas fa-check"></i>
                                </div>
                                <div class="instruction-text">A valid Transaction ID is required to process the form.</div>
                            </div>
                            @endif
                        </div>
                    </div>

                    <!-- Contact -->
                    <div class="contact-card">
                        <div class="contact-card-label">Need Help?</div>
                        <div class="contact-phone">
                            <a href="tel:{{ $school->phone }}">
                                <i class="fas fa-phone-alt me-2"></i>{{ $school->phone }}
                            </a>
                        </div>
                        <div class="contact-email">{{ $school->email }}</div>
                    </div>

                </div>
            </div>

        </div>
    </div>

    <!-- ============ FOOTER ============ -->
    <footer class="site-footer">
        <div class="container">
            &copy; {{ date('Y') }} {{ $school->name }}. All rights reserved.
        </div>
    </footer>

</body>

</html>