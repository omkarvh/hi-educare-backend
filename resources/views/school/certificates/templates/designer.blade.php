{{--
    Full-screen visual Card Designer (editor_type = 'fabric').
    Standalone page (no AdminLTE layout) — same precedent as apps/whiteboard/editor.
    $certificateTemplate is null on create, a Certificate on edit.
--}}
@php
    $isEdit = isset($certificateTemplate) && $certificateTemplate;
    $fromGallery = isset($readyTemplate) && $readyTemplate ? $readyTemplate : null;
    $initialJson = old('content_json', $isEdit ? $certificateTemplate->content_json : ($fromGallery ? $fromGallery->content_json : null));
    $initialBackJson = old('back_content_json', $isEdit ? $certificateTemplate->back_content_json : null);
    $curW = old('card_width_mm', $isEdit ? $certificateTemplate->card_width_mm : ($fromGallery ? $fromGallery->card_width_mm : ($defaultW ?? null))) ?: 54;
    $curH = old('card_height_mm', $isEdit ? $certificateTemplate->card_height_mm : ($fromGallery ? $fromGallery->card_height_mm : ($defaultH ?? null))) ?: 85.6;
    $initialName = old('name', $isEdit ? $certificateTemplate->name : ($fromGallery ? $fromGallery->name : ''));
    $initialType = old('type', $isEdit ? $certificateTemplate->type : ($fromGallery && $fromGallery->category === 'staff_id_card' ? 'staff_id_card' : 'student'));

    $presets = \App\Services\CardImpositionService::CARD_PRESETS;
    $presetLabels = [
        'cr80_portrait'  => 'CR80 Portrait — 54 × 85.6',
        'cr80_landscape' => 'CR80 Landscape — 85.6 × 54',
        'a7_portrait'    => 'A7 Badge — 74 × 105',
        'a6_portrait'    => 'A6 Portrait — 105 × 148',
        'a6_landscape'   => 'A6 Landscape — 148 × 105',
        'a5_portrait'    => 'A5 Portrait — 148 × 210',
    ];
    $activePreset = 'custom';
    foreach ($presets as $key => [$w, $h]) {
        if (abs($w - $curW) < 0.05 && abs($h - $curH) < 0.05) { $activePreset = $key; break; }
    }

    $fabricPlaceholders = [
        ['group' => 'Images', 'items' => [
            ['tag' => 'student_photo_url', 'label' => 'Student Photo', 'kind' => 'image', 'standin' => 'avatar', 'w' => 20],
            ['tag' => 'school_logo_url', 'label' => 'School Logo', 'kind' => 'image', 'standin' => 'logo', 'w' => 14],
            ['tag' => 'qr_code_url', 'label' => 'QR Code (verify)', 'kind' => 'image', 'standin' => 'qr', 'w' => 15],
            ['tag' => 'secure_attendance_qr', 'label' => 'Attendance QR', 'kind' => 'image', 'standin' => 'qr', 'w' => 15],
            ['tag' => 'principal_signature_url', 'label' => 'Principal Signature', 'kind' => 'image', 'standin' => 'logo', 'w' => 16],
        ]],
        ['group' => 'Student', 'items' => [
            ['tag' => 'student_name', 'label' => 'Student Name'],
            ['tag' => 'admission_no', 'label' => 'Admission No.'],
            ['tag' => 'roll_no', 'label' => 'Roll No.'],
            ['tag' => 'class_section', 'label' => term('class') . ' & ' . term('section')],
            ['tag' => 'dob', 'label' => 'Date of Birth'],
            ['tag' => 'blood_group', 'label' => 'Blood Group'],
            ['tag' => 'house', 'label' => 'House'],
            ['tag' => 'academic_session', 'label' => 'Academic Session'],
        ]],
        ['group' => 'Contact', 'items' => [
            ['tag' => 'father_name', 'label' => "Father's Name"],
            ['tag' => 'mother_name', 'label' => "Mother's Name"],
            ['tag' => 'guardian_phone', 'label' => 'Guardian Phone'],
            ['tag' => 'emergency_contact', 'label' => 'Emergency Contact'],
            ['tag' => 'current_address', 'label' => 'Address'],
            ['tag' => 'transport_route', 'label' => 'Transport Route'],
        ]],
        ['group' => 'Staff (staff ID cards)', 'items' => [
            ['tag' => 'staff_name', 'label' => 'Staff Name'],
            ['tag' => 'staff_no', 'label' => 'Staff No.'],
            ['tag' => 'designation', 'label' => 'Designation'],
            ['tag' => 'department', 'label' => 'Department'],
            ['tag' => 'staff_photo_url', 'label' => 'Staff Photo', 'kind' => 'image', 'standin' => 'avatar', 'w' => 20],
            ['tag' => 'barcode_url', 'label' => 'Barcode', 'kind' => 'image', 'standin' => 'qr', 'w' => 18],
        ]],
        ['group' => 'School', 'items' => [
            ['tag' => 'school_name', 'label' => 'School Name'],
            ['tag' => 'current_date', 'label' => 'Current Date'],
        ]],
    ];

    // Optional overrides, passed by the Engagement module when it reuses this
    // designer. Each falls back to the certificate default via ?? , so the
    // certificate and ID-card flows are byte-for-byte unchanged.
    $designerFormAction = $designerFormAction
        ?? ($isEdit ? route('school.certificate-templates.update', $certificateTemplate->id) : route('school.certificate-templates.store'));
    $designerIndexRoute = $designerIndexRoute ?? route('school.certificate-templates.index');
    $designerIndexLabel = $designerIndexLabel ?? 'Templates';
    $typeSelectable     = $typeSelectable ?? true;   // show the "For" Student/Staff select
    $hiddenType         = $hiddenType ?? null;        // fixed type (e.g. 'engagement')
    $hiddenCategory     = $hiddenCategory ?? null;    // fixed category (e.g. 'birthday_card')
    $mergeGroups        = $mergeGroups ?? $fabricPlaceholders;

    $fabricConfig = [
        'cardW' => (float) $curW,
        'cardH' => (float) $curH,
        'initialJson' => $initialJson,
        'initialBackJson' => $initialBackJson,
        'standins' => [
            'avatar' => asset('local-cdn-cache/images/placeholder-avatar.svg'),
            'qr' => asset('local-cdn-cache/images/placeholder-qr.svg'),
            'logo' => asset('local-cdn-cache/images/placeholder-logo.svg'),
        ],
        'samples' => [
            'photo' => asset('local-cdn-cache/images/sample-photo.svg'),
            'logo' => asset('local-cdn-cache/images/sample-logo.svg'),
        ],
        'placeholders' => $mergeGroups,
        'contentInputId' => 'content_hidden',
        'jsonInputId' => 'content_json_hidden',
        'thumbInputId' => 'thumbnail_data_hidden',
        'backContentInputId' => 'back_content_hidden',
        'backJsonInputId' => 'back_content_json_hidden',
        'uploads' => [
            'url' => route('school.certificate-assets.index'),
            'csrf' => csrf_token(),
        ],
    ];
@endphp
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $isEdit ? 'Edit: ' . $certificateTemplate->name : 'New Design' }} — Canvas Designer</title>
    <link rel="stylesheet" href="{{ asset('local-cdn-cache/cdnjs-cloudflare-com-all.min.css') }}">
    <style>
        :root {
            --primary: #4f46e5;
            --primary-hover: #4338ca;
            --bg: #f3f4f6;
            --border: #e5e7eb;
            --text: #111827;
            --text-muted: #6b7280;
        }
        * { box-sizing: border-box; }
        body, html {
            margin: 0; padding: 0; height: 100%; width: 100%;
            font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, "Helvetica Neue", Arial, sans-serif;
            background: var(--bg); overflow: hidden;
            display: flex; flex-direction: column;
        }
        .cd-header {
            height: 56px;
            background: linear-gradient(90deg, #8b3dff 0%, #5b47fb 45%, #00c4cc 100%);
            border-bottom: none;
            display: flex; align-items: center; gap: 14px; padding: 0 16px;
            box-shadow: 0 2px 8px rgba(76, 29, 149, .25); z-index: 100; flex-shrink: 0;
        }
        .cd-back {
            border: 1px solid rgba(255,255,255,.35); background: rgba(255,255,255,.14); color: #fff;
            padding: 7px 11px; border-radius: 6px; text-decoration: none; font-size: 13px;
            display: flex; align-items: center; gap: 7px; white-space: nowrap;
        }
        .cd-back:hover { background: rgba(255,255,255,.26); color: #fff; }
        .cd-name {
            border: none; outline: none; font-size: 15px; font-weight: 600; color: #fff; background: transparent;
            padding: 6px 8px; border-radius: 6px; min-width: 180px; flex: 1; max-width: 420px;
            border-bottom: 1px dashed transparent;
        }
        .cd-name::placeholder { color: rgba(255,255,255,.7); }
        .cd-name:hover, .cd-name:focus { background: rgba(255,255,255,.16); border-bottom-color: rgba(255,255,255,.6); }
        .cd-meta { display: flex; align-items: center; gap: 8px; margin-left: auto; }
        .cd-meta label { font-size: 11px; color: rgba(255,255,255,.9); margin: 0; white-space: nowrap; }
        .cd-select, .cd-num {
            border: 1px solid rgba(255,255,255,.5); border-radius: 6px; padding: 6px 8px;
            font-size: 13px; color: var(--text); background: #fff; outline: none;
        }
        .cd-select:focus, .cd-num:focus { border-color: #fff; box-shadow: 0 0 0 2px rgba(255,255,255,.4); }
        .cd-num { width: 68px; }
        .cd-save {
            background: #fff; color: #6d28d9; border: none; padding: 9px 22px;
            border-radius: 6px; font-weight: 700; font-size: 14px; cursor: pointer;
            display: flex; align-items: center; gap: 8px; white-space: nowrap;
            box-shadow: 0 2px 6px rgba(0,0,0,.12);
        }
        .cd-save:hover { background: #f5f3ff; }
        .cd-errors {
            background: #fef2f2; border-bottom: 1px solid #fecaca; color: #b91c1c;
            padding: 8px 16px; font-size: 13px; flex-shrink: 0;
        }
        #cd-main { flex: 1 1 auto; min-height: 0; display: flex; }
        #card-designer-root { flex: 1 1 auto; min-width: 0; display: flex; }
        .cd-loading {
            flex: 1; display: flex; align-items: center; justify-content: center;
            color: var(--text-muted); font-size: 14px; gap: 10px;
        }
        @media (max-width: 900px) { .cd-meta label { display: none; } .cd-name { min-width: 100px; } }
    </style>
</head>
<body>
    <form id="designer-form" style="display: flex; flex-direction: column; height: 100%;"
          action="{{ $designerFormAction }}"
          method="POST">
        @csrf
        @if($isEdit) @method('PUT') @endif
        <input type="hidden" name="editor_type" value="fabric">
        @if($fromGallery)
            <input type="hidden" name="ready_template_id" value="{{ $fromGallery->id }}">
        @endif
        <input type="hidden" name="content" id="content_hidden" value="{{ old('content', $isEdit ? $certificateTemplate->content : '') }}">
        <input type="hidden" name="content_json" id="content_json_hidden" value="{{ $initialJson }}">
        <input type="hidden" name="back_content" id="back_content_hidden" value="{{ old('back_content', $isEdit ? $certificateTemplate->back_content : '') }}">
        <input type="hidden" name="back_content_json" id="back_content_json_hidden" value="{{ $initialBackJson }}">
        <input type="hidden" name="thumbnail_data" id="thumbnail_data_hidden">

        <header class="cd-header">
            <a href="{{ $designerIndexRoute }}" class="cd-back" title="Back (unsaved changes are lost)">
                <i class="fas fa-chevron-left"></i> {{ $designerIndexLabel }}
            </a>
            <input type="text" name="name" class="cd-name" placeholder="Untitled design — name it here"
                   value="{{ $initialName }}" required>

            <div class="cd-meta">
                @if($typeSelectable)
                    <label>For</label>
                    <select name="type" class="cd-select">
                        <option value="student" {{ $initialType === 'student' ? 'selected' : '' }}>Student</option>
                        <option value="staff_id_card" {{ $initialType === 'staff_id_card' ? 'selected' : '' }}>Staff</option>
                    </select>
                @else
                    <input type="hidden" name="type" value="{{ $hiddenType }}">
                @endif
                @if($hiddenCategory)
                    <input type="hidden" name="category" value="{{ $hiddenCategory }}">
                @endif

                <label>Card size (mm)</label>
                <select id="card_size_preset" class="cd-select">
                    @foreach($presetLabels as $key => $labelTxt)
                        <option value="{{ $key }}" {{ $activePreset === $key ? 'selected' : '' }}>{{ $labelTxt }}</option>
                    @endforeach
                    <option value="custom" {{ $activePreset === 'custom' ? 'selected' : '' }}>Custom…</option>
                </select>
                <input type="number" step="0.1" min="20" max="500" name="card_width_mm" id="card_width_mm"
                       class="cd-num" value="{{ $curW }}" title="Width (mm)">
                <input type="number" step="0.1" min="20" max="500" name="card_height_mm" id="card_height_mm"
                       class="cd-num" value="{{ $curH }}" title="Height (mm)">

                <button type="submit" class="cd-save"><i class="fas fa-save"></i> {{ $isEdit ? 'Update' : 'Save' }}</button>
            </div>
        </header>

        @if($errors->any())
            <div class="cd-errors">
                <i class="fas fa-exclamation-triangle" style="margin-right:6px;"></i>{{ $errors->first() }}
            </div>
        @endif

        <div id="cd-main">
            <div id="card-designer-root" data-config="{{ json_encode($fabricConfig) }}">
                <div class="cd-loading"><i class="fas fa-circle-notch fa-spin"></i> Loading designer…</div>
            </div>
        </div>
    </form>

    <script>
        // Preset ↔ custom size sync (same behaviour as _card_size_fields, compact form).
        (function () {
            var presets = @json($presets);
            var sel = document.getElementById('card_size_preset');
            var wIn = document.getElementById('card_width_mm');
            var hIn = document.getElementById('card_height_mm');
            function sync() {
                if (sel.value === 'custom') { wIn.readOnly = false; hIn.readOnly = false; return; }
                if (presets[sel.value]) {
                    wIn.value = presets[sel.value][0];
                    hIn.value = presets[sel.value][1];
                    wIn.readOnly = true; hIn.readOnly = true;
                }
            }
            sel.addEventListener('change', sync);
            if (sel.value !== 'custom') { wIn.readOnly = true; hIn.readOnly = true; }
        })();
    </script>
    @vite('resources/js/card-designer.jsx')
</body>
</html>
