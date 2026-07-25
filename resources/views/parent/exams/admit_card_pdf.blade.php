{{-- Dompdf-tuned, single-student admit card. Table-based layout, inline CSS,
     no JavaScript and no CSS transforms (unsupported by dompdf). Rendered by
     Api\V1\Parent\ExamController::downloadAdmitCardPdf and streamed to the app. --}}
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Admit Card - {{ $exam->name }}</title>
    <style>
        @page { margin: 18px; }
        * { -webkit-print-color-adjust: exact; print-color-adjust: exact; }
        body { font-family: DejaVu Sans, Arial, sans-serif; margin: 0; padding: 0; color: #000; }
        .card { border: 2px solid #000; padding: 22px; }
        table { border-collapse: collapse; }
        .header-table { width: 100%; border-bottom: 2px solid #000; padding-bottom: 8px; margin-bottom: 10px; }
        .header-table td { vertical-align: middle; }
        .school-logo { width: 78px; height: auto; }
        .school-name { font-size: 22px; font-weight: bold; margin: 0; text-transform: uppercase; }
        .school-address { font-size: 12px; margin: 4px 0 0 0; color: #333; }
        .exam-title { text-align: center; font-size: 16px; font-weight: bold; margin: 12px 0 16px 0; text-transform: uppercase; letter-spacing: 1px; }
        .details-table { width: 100%; margin-bottom: 16px; }
        .details-table td { vertical-align: top; }
        .student-info-table { width: 100%; }
        .student-info-table td { padding: 5px 0; font-size: 13px; }
        .student-info-table .label { font-weight: bold; width: 150px; }
        .photo-cell { width: 130px; text-align: right; }
        .student-photo { width: 104px; height: 132px; border: 1px solid #000; padding: 3px; background: #fff; }
        .schedule-title { font-size: 14px; font-weight: bold; margin: 0 0 5px 0; text-transform: uppercase; }
        .schedule-table { width: 100%; border: 2px solid #000; margin-bottom: 26px; }
        .schedule-table th, .schedule-table td { border: 1px solid #000; padding: 7px; text-align: left; font-size: 12px; }
        .schedule-table th { background-color: #f1f1f1; font-weight: bold; }
        .signature-section { width: 100%; margin-top: 36px; margin-bottom: 20px; }
        .signature-section td { width: 50%; text-align: center; vertical-align: bottom; padding-top: 28px; }
        .signature-hr { width: 180px; margin: 0 auto 5px auto; border: none; border-top: 1px solid #000; }
        .signature-label { font-weight: bold; font-size: 12px; }
        .instructions { border-top: 1px dashed #000; padding-top: 12px; font-size: 11px; }
        .instructions-title { font-weight: bold; text-align: center; margin-bottom: 8px; font-size: 12px; }
        .instructions ol { margin: 0; padding-left: 18px; }
        .instructions li { margin-bottom: 3px; }
    </style>
</head>
<body>
    <div class="card">
        <table class="header-table">
            <tr>
                <td style="width: 18%;">
                    @if($student->school && $student->school->logo)
                        <img src="{{ \App\Support\Media::url($student->school->logo) }}" alt="" class="school-logo">
                    @endif
                </td>
                <td style="width: 82%; text-align: center;">
                    <h2 class="school-name">{{ $student->school->name ?? '' }}</h2>
                    <p class="school-address">{{ $student->school->address ?? '' }}</p>
                </td>
            </tr>
        </table>

        <div class="exam-title">ADMIT CARD OF {{ strtoupper($exam->name) }}</div>

        <table class="details-table">
            <tr>
                <td style="width: 74%;">
                    <table class="student-info-table">
                        <tr><td class="label">Student Name</td><td>: <strong>{{ $student->full_name }}</strong></td></tr>
                        <tr><td class="label">Mother's Name</td><td>: {{ $student->mother_name ?? 'N/A' }}</td></tr>
                        <tr><td class="label">Father's Name</td><td>: {{ $student->father_name ?? 'N/A' }}</td></tr>
                        <tr><td class="label">@term('class') &amp; @term('section')</td><td>: {{ $className ?? 'N/A' }} - {{ $sectionName ?? 'N/A' }}</td></tr>
                        <tr><td class="label">Admission No.</td><td>: {{ $student->admission_no }}</td></tr>
                        <tr><td class="label">Roll No.</td><td>: {{ $student->roll_no }}</td></tr>
                        <tr><td class="label">Date of Birth</td><td>: {{ $student->date_of_birth ? \Carbon\Carbon::parse($student->date_of_birth)->format('d-m-Y') : 'N/A' }}</td></tr>
                        @if(optional($setting ?? null)->exam_centre)
                        <tr><td class="label">Exam Centre</td><td>: {{ $setting->exam_centre }}</td></tr>
                        @endif
                        @if(optional($setting ?? null)->reporting_time)
                        <tr><td class="label">Reporting Time</td><td>: {{ $setting->reporting_time }}</td></tr>
                        @endif
                    </table>
                </td>
                @if(!isset($setting) || !$setting || $setting->show_photo)
                <td class="photo-cell">
                    <img src="{{ $student->photo_url }}" alt="Photo" class="student-photo">
                </td>
                @endif
            </tr>
        </table>

        <div class="schedule-title">Exam Schedule</div>
        <table class="schedule-table">
            <thead>
                <tr>
                    <th style="width: 15%;">Date</th>
                    <th style="width: 15%;">@term('subject') Code</th>
                    <th style="width: 35%;">@term('subject') Name</th>
                    <th style="width: 25%;">Time</th>
                    <th style="width: 10%;">Room</th>
                </tr>
            </thead>
            <tbody>
                @foreach($schedule as $item)
                <tr>
                    <td>{{ \Carbon\Carbon::parse($item->exam_date)->format('d.m.Y') }}</td>
                    <td>{{ $item->subject->subject_code ?? 'N/A' }}</td>
                    <td>{{ $item->subject->name ?? 'N/A' }}</td>
                    <td>{{ \Carbon\Carbon::parse($item->start_time)->format('h:i A') }} to {{ \Carbon\Carbon::parse($item->end_time)->format('h:i A') }}</td>
                    <td>{{ $item->room_number ?? 'N/A' }}</td>
                </tr>
                @endforeach
            </tbody>
        </table>

        @if(!isset($setting) || !$setting || $setting->show_signature)
        <table class="signature-section">
            <tr>
                <td>
                    <hr class="signature-hr">
                    <div class="signature-label">Signature of Student</div>
                </td>
                <td>
                    <hr class="signature-hr">
                    <div class="signature-label">
                        {{ optional($setting ?? null)->controller_name
                            ?? (optional($setting ?? null)->principal_name ?? 'Principal / Controller of Exam') }}
                    </div>
                </td>
            </tr>
        </table>
        @endif

        <div class="instructions">
            <div class="instructions-title">IMPORTANT INSTRUCTIONS FOR CANDIDATES</div>
            @if(optional($setting ?? null)->instructions)
                <div style="white-space: pre-line;">{{ $setting->instructions }}</div>
            @else
            <ol>
                <li>Candidates must carry this Admit Card to the examination center. Without it, entry will be strictly prohibited.</li>
                <li>Please arrive at the examination hall at least 30 minutes before the scheduled time.</li>
                <li>No electronic devices, calculators, or mobile phones are allowed inside the examination hall.</li>
                <li>Candidates must use only blue or black ballpoint pens for writing the exam.</li>
                <li>Any student found indulging in malpractice will be immediately disqualified from the examination.</li>
            </ol>
            @endif
        </div>
    </div>
</body>
</html>
