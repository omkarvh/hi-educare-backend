<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Bulk CBC Reports</title>
    <style>
        @page {
            size: a4 portrait;
            margin: 15mm 12mm 20mm 12mm;
        }
        body {
            font-family: 'Helvetica', 'Arial', sans-serif;
            font-size: 10.5px;
            color: #333;
            margin: 0;
            padding: 0;
        }

        /* ── HEADER ── */
        .header-bg {
            background-color: #1a2a3a;
            color: white;
            padding: 15px 20px;
            margin: -15mm -12mm 0 -12mm;
            width: calc(100% + 24mm);
        }
        .school-name { font-size: 20px; font-weight: bold; margin: 0; text-transform: uppercase; }
        .report-title { font-size: 12px; margin: 3px 0; letter-spacing: 1px; }
        .school-address { font-size: 9px; color: #bdc3c7; margin-top: 4px; }
        .orange-bar {
            height: 5px;
            background-color: #f39c12;
            margin: 0 -12mm;
            width: calc(100% + 24mm);
        }

        .term-box {
            background: #5d6d7e;
            color: white;
            padding: 10px 15px;
            border-radius: 4px;
            text-align: center;
            width: 120px;
        }
        .term-year { font-size: 18px; font-weight: bold; display: block; }
        .term-name { font-size: 12px; display: block; }

        /* ── STUDENT INFO ── */
        table.student-grid {
            width: 100%;
            border-collapse: collapse;
            margin: 15px 0 12px 0;
        }
        table.student-grid td {
            border: 1px solid #dce1e5;
            padding: 6px 10px;
            vertical-align: top;
            width: 33.33%;
            background: #fafbfc;
        }
        .label {
            font-size: 8px;
            color: #7f8c8d;
            text-transform: uppercase;
            font-weight: bold;
            display: block;
            margin-bottom: 1px;
        }
        .value { font-size: 11px; font-weight: bold; color: #2c3e50; }

        /* ── SECTIONS ── */
        .section-header {
            background-color: #ebf2f8;
            border-left: 4px solid #3498db;
            padding: 7px 12px;
            margin-bottom: 8px;
            margin-top: 15px;
            page-break-after: avoid;
        }
        .section-header h3 { margin: 0; font-size: 12px; color: #2980b9; text-transform: uppercase; }

        /* ── REPORT TABLE ── */
        table.report-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 10px;
        }
        table.report-table thead {
            display: table-header-group;
        }
        table.report-table th {
            background-color: #34495e;
            color: white;
            padding: 6px 10px;
            text-align: left;
            font-size: 9px;
            text-transform: uppercase;
        }
        table.report-table td {
            border: 1px solid #e0e0e0;
            padding: 6px 10px;
            vertical-align: middle;
            font-size: 10px;
        }

        .subject-row td {
            background-color: #f2f4f7;
            font-weight: bold;
            color: #2c3e50;
            font-size: 11px;
            padding: 8px 10px;
        }

        .strand-row td {
            background-color: #f9f9f9;
            font-weight: bold;
            font-size: 10px;
        }

        tr {
            page-break-inside: avoid;
        }

        /* ── RATING BOXES ── */
        .rating-box {
            display: inline-block;
            width: 26px;
            height: 26px;
            line-height: 26px;
            text-align: center;
            border-radius: 3px;
            font-weight: bold;
            color: white;
            font-size: 12px;
        }
        .bg-level-4 { background-color: #27ae60; }
        .bg-level-3 { background-color: #2980b9; }
        .bg-level-2 { background-color: #f39c12; }
        .bg-level-1 { background-color: #e74c3c; }
        .bg-level-0 { background-color: #bdc3c7; }

        .text-level-4 { color: #27ae60; }
        .text-level-3 { color: #2980b9; }
        .text-level-2 { color: #f39c12; }
        .text-level-1 { color: #e74c3c; }

        /* ── DESCRIPTORS ── */
        .performance-descriptors {
            border: 1px solid #e0e0e0;
            padding: 10px;
            border-radius: 4px;
            margin-top: 15px;
            page-break-inside: avoid;
        }
        .desc-grid { width: 100%; }
        .desc-col { width: 25%; padding-right: 10px; vertical-align: top; }
        .desc-title { font-weight: bold; margin-bottom: 3px; font-size: 9px; }
        .desc-text { font-size: 8px; line-height: 1.3; color: #7f8c8d; }

        /* ── SIGNATURES ── */
        .signatures {
            margin-top: 30px;
            page-break-inside: avoid;
        }
        .sig-box {
            width: 45%;
            border-top: 1px dashed #95a5a6;
            text-align: center;
            padding-top: 5px;
            font-weight: bold;
            color: #2c3e50;
            font-size: 10px;
        }

        /* ── PAGE BREAK ── */
        .page-break { page-break-after: always; }
    </style>
</head>
<body>
    @foreach($reports as $reportData)
    @php
        $student      = $reportData['student'];
        $school       = $reportData['school'];
        $session      = $reportData['session'];
        $section      = $reportData['section'];
        $classTeacher = $reportData['classTeacher'];
        $academics    = $reportData['academics'];
        $competencies = $reportData['competencies'];
    @endphp

    {{-- ═══ HEADER ═══ --}}
    <div class="header-bg">
        <table style="width: 100%; border: none; background: transparent;">
            <tr>
                <td style="vertical-align: top;">
                    <h1 class="school-name">{{ $school->name }}</h1>
                    <div class="report-title">Competency Based Curriculum Report</div>
                    <div class="school-address">{{ $school->address ?: 'N/A' }}</div>
                </td>
                <td style="vertical-align: top; text-align: right; width: 140px;">
                    <div class="term-box">
                        <span class="term-year">{{ date('Y') }}</span>
                        <span class="term-name">{{ $session->name }}</span>
                    </div>
                </td>
            </tr>
        </table>
    </div>
    <div class="orange-bar"></div>

    {{-- ═══ STUDENT INFO ═══ --}}
    <table class="student-grid">
        <tr>
            <td>
                <span class="label">Student Name</span>
                <span class="value">{{ $student->full_name }}</span>
            </td>
            <td>
                <span class="label">Admission Number</span>
                <span class="value">{{ $student->admission_no }}</span>
            </td>
            <td>
                <span class="label">Grade Level</span>
                <span class="value">{{ $section ? optional($section->schoolClass)->name : 'N/A' }}</span>
            </td>
        </tr>
        <tr>
            <td>
                <span class="label">@term('class') Teacher</span>
                <span class="value">{{ $classTeacher ? optional($classTeacher->user)->name : 'N/A' }}</span>
            </td>
            <td>
                <span class="label">Date of Issue</span>
                <span class="value">{{ date('d M, Y') }}</span>
            </td>
            <td>
                <span class="label">Attendance</span>
                <span class="value">-- / --</span>
            </td>
        </tr>
    </table>

    {{-- ═══ SECTION A: ACADEMIC PERFORMANCE ═══ --}}
    <div class="section-header">
        <h3>A. Academic Performance (Learning Areas)</h3>
    </div>

    <table class="report-table">
        <thead>
            <tr>
                <th style="width: 50%;">Strands & Outcomes</th>
                <th style="width: 12%; text-align: center;">Level</th>
                <th>Teacher's Remarks</th>
            </tr>
        </thead>
        <tbody>
            @foreach($academics as $academic)
                <tr class="subject-row">
                    <td colspan="3">{{ $academic['subject']->name }}</td>
                </tr>
                @foreach($academic['strands'] as $strandData)
                    <tr class="strand-row">
                        <td colspan="3" style="padding-left: 18px; color: #5d6d7e;">▸ {{ $strandData['strand']->name }}</td>
                    </tr>
                    @foreach($strandData['sub_strands'] as $subData)
                    <tr>
                        <td style="padding-left: 30px;">
                            {{ $subData['sub_strand']->name }}<br>
                            <small style="color: #7f8c8d;">{{ str($subData['sub_strand']->learning_outcome)->limit(80) }}</small>
                        </td>
                        <td style="text-align: center;">
                            @if($subData['average_rating'] !== null)
                                @php $lvl = (int) round($subData['average_rating']); @endphp
                                <div class="rating-box bg-level-{{ max(1, min(4, $lvl)) }}">{{ $lvl }}</div>
                            @else
                                <span style="color: #bdc3c7;">—</span>
                            @endif
                        </td>
                        <td>
                            <small style="font-style: italic; color: #7f8c8d;">
                                Graded against {{ $subData['total_assessments'] }} task(s).
                            </small>
                        </td>
                    </tr>
                    @endforeach
                @endforeach
            @endforeach
            @if(empty($academics))
            <tr>
                <td colspan="3" style="text-align: center; color: #bdc3c7; height: 60px;">
                    No academic records found for this period.
                </td>
            </tr>
            @endif
        </tbody>
    </table>

    {{-- ═══ SECTION B: COMPETENCIES ═══ --}}
    @if($competencies && count($competencies) > 0)
    <div class="section-header">
        <h3>B. Core Competencies & Values</h3>
    </div>
    <table class="report-table">
        <thead>
            <tr>
                <th style="width: 50%;">Core Competency</th>
                <th style="width: 12%; text-align: center;">Rating (1-5)</th>
                <th>Description / Remarks</th>
            </tr>
        </thead>
        <tbody>
            @foreach($competencies as $score)
            <tr>
                <td>{{ optional($score->competency)->name }}</td>
                <td style="text-align: center;">
                    @php $cLvl = max(1, min(4, (int) round($score->rating / 1.25))); @endphp
                    <div class="rating-box bg-level-{{ $cLvl }}">{{ $score->rating }}</div>
                </td>
                <td><small>{{ $score->remarks }}</small></td>
            </tr>
            @endforeach
        </tbody>
    </table>
    @endif

    {{-- ═══ PERFORMANCE DESCRIPTORS ═══ --}}
    <div class="performance-descriptors">
        <div style="font-weight: bold; text-transform: uppercase; letter-spacing: 1px; margin-bottom: 8px; color: #7f8c8d; font-size: 9px;">Performance Descriptors</div>
        <table class="desc-grid">
            <tr>
                <td class="desc-col">
                    <div class="desc-title text-level-4">4 — EXCEEDING</div>
                    <div class="desc-text">Learner consistently demonstrates mastery and can apply it in new contexts.</div>
                </td>
                <td class="desc-col">
                    <div class="desc-title text-level-3">3 — MEETING</div>
                    <div class="desc-text">Learner demonstrates the expected competency correctly and consistently.</div>
                </td>
                <td class="desc-col">
                    <div class="desc-title text-level-2">2 — APPROACHING</div>
                    <div class="desc-text">Learner demonstrates competency with some assistance or inconsistencies.</div>
                </td>
                <td class="desc-col">
                    <div class="desc-title text-level-1">1 — BELOW</div>
                    <div class="desc-text">Learner struggles to demonstrate the competency even with assistance.</div>
                </td>
            </tr>
        </table>
    </div>

    {{-- ═══ SIGNATURES ═══ --}}
    <div class="signatures">
        <table style="width: 100%;">
            <tr>
                <td class="sig-box">@term('class') Teacher's Signature</td>
                <td style="width: 10%;"></td>
                <td class="sig-box">Head Teacher's Signature & Stamp</td>
            </tr>
        </table>
    </div>

    {{-- Page break between students (not after the last one) --}}
    @if(!$loop->last)
        <div class="page-break"></div>
    @endif
    @endforeach
</body>
</html>
