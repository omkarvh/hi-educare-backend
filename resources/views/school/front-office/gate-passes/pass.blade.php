@php
    $primary = $brand['primary'] ?? '#1A365D';
    $primaryDark = $brand['primaryDark'] ?? $primary;
    $accent = $brand['accent'] ?? '#F37021';
    $isStudent = $gatePass->isStudentPass();
    $photo = $isStudent ? $gatePass->student?->photo : $gatePass->staff?->photo;
    $voided = in_array($gatePass->status, [
        \App\Models\GatePass::STATUS_CANCELLED,
        \App\Models\GatePass::STATUS_REJECTED,
        \App\Models\GatePass::STATUS_EXPIRED,
    ], true);

    // simple-qrcode prefixes an XML prolog, which is invalid inlined mid-document.
    $qrSvg = preg_replace(
        '/<\?xml.*?\?>\s*/',
        '',
        (string) \SimpleSoftwareIO\QrCode\Facades\QrCode::format('svg')->size(150)->margin(0)->generate($gatePass->verify_token)
    );
@endphp
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gate Pass {{ $gatePass->pass_no }}</title>
    <style>
        :root {
            --primary: {{ $primary }};
            --primary-dark: {{ $primaryDark }};
            --accent: {{ $accent }};
            --ink: #14181f;
            --muted: #6b7480;
            --line: #d9dee5;
            --wash: #f6f8fa;
        }

        @page { size: A4 portrait; margin: 10mm; }

        * { box-sizing: border-box; }

        body {
            font-family: "Segoe UI", Roboto, "Helvetica Neue", Arial, sans-serif;
            margin: 0;
            color: var(--ink);
            background: #e9edf1;
            font-size: 12px;
            line-height: 1.5;
            -webkit-print-color-adjust: exact;
            print-color-adjust: exact;
        }

        /* ---------------------------------------------------------- toolbar */
        .toolbar {
            max-width: 190mm; margin: 16px auto 0; display: flex;
            justify-content: flex-end; gap: 8px;
        }
        .toolbar button, .toolbar a {
            font: inherit; font-weight: 600; cursor: pointer; text-decoration: none;
            border: 1px solid var(--line); background: #fff; color: var(--ink);
            padding: 7px 14px; border-radius: 6px;
        }
        .toolbar .primary { background: var(--primary); border-color: var(--primary); color: #fff; }

        /* ------------------------------------------------------------ sheet */
        .sheet {
            width: 190mm; min-height: 277mm; margin: 16px auto; background: #fff;
            padding: 0 0 12mm; position: relative; overflow: hidden;
            box-shadow: 0 6px 26px rgba(20, 24, 31, .16);
        }

        /* Diagonal stamp for a pass that must not be honoured at the gate. */
        .void-stamp {
            position: absolute; top: 46%; left: 50%;
            transform: translate(-50%, -50%) rotate(-22deg);
            font-size: 74px; font-weight: 800; letter-spacing: 10px;
            color: rgba(200, 32, 32, .13); border: 8px solid rgba(200, 32, 32, .13);
            padding: 10px 34px; border-radius: 12px; white-space: nowrap; pointer-events: none;
        }

        /* ------------------------------------------------------- letterhead */
        .letterhead { display: flex; align-items: center; gap: 16px; padding: 12mm 12mm 6mm; }
        .crest {
            width: 74px; height: 74px; flex: 0 0 74px; border-radius: 50%;
            border: 2px solid var(--primary); background: #fff; overflow: hidden;
            display: flex; align-items: center; justify-content: center;
        }
        .crest img { width: 100%; height: 100%; object-fit: contain; padding: 5px; }
        .crest .initials { font-size: 24px; font-weight: 800; color: var(--primary); }
        .school h1 { margin: 0; font-size: 22px; letter-spacing: .4px; color: var(--primary); }
        .school .meta { color: var(--muted); font-size: 11px; margin-top: 3px; }
        .school .meta span + span::before { content: "•"; margin: 0 6px; color: var(--line); }

        .rule { height: 3px; background: linear-gradient(90deg, var(--primary), var(--accent)); }

        /* ------------------------------------------------------- title band */
        .title-band {
            display: flex; justify-content: space-between; align-items: stretch;
            padding: 6mm 12mm 0;
        }
        .doc-title h2 {
            margin: 0; font-size: 19px; letter-spacing: 5px; text-transform: uppercase;
            color: var(--ink);
        }
        .doc-title p { margin: 2px 0 0; color: var(--muted); font-size: 11px; }
        .doc-ref { text-align: right; }
        .doc-ref .no {
            font-family: "Consolas", "SFMono-Regular", Menlo, monospace;
            font-size: 15px; font-weight: 700; color: var(--primary);
        }
        .chip {
            display: inline-block; margin-top: 5px; padding: 3px 11px; border-radius: 999px;
            font-size: 10px; font-weight: 700; letter-spacing: 1px; text-transform: uppercase;
            border: 1px solid currentColor;
        }
        .chip.ok { color: #1c7c4a; background: #e9f7ef; }
        .chip.warn { color: #9a6a00; background: #fff6e2; }
        .chip.live { color: #1d4ed8; background: #e8effd; }
        .chip.bad { color: #b02020; background: #fdeaea; }
        .chip.mute { color: #5a6470; background: var(--wash); }

        /* ------------------------------------------------------------- body */
        .body { padding: 7mm 12mm 0; }
        .cols { display: flex; gap: 7mm; align-items: flex-start; }
        .col-main { flex: 1 1 auto; min-width: 0; }
        .col-side { flex: 0 0 46mm; }

        .panel { border: 1px solid var(--line); border-radius: 7px; overflow: hidden; }
        .panel + .panel { margin-top: 5mm; }
        .panel > h3 {
            margin: 0; padding: 7px 11px; font-size: 10px; letter-spacing: 1.4px;
            text-transform: uppercase; color: var(--primary); background: var(--wash);
            border-bottom: 1px solid var(--line);
        }
        .panel .inner { padding: 10px 11px; }

        /* person */
        .person { display: flex; gap: 12px; align-items: flex-start; }
        .portrait {
            width: 78px; height: 92px; flex: 0 0 78px; border: 1px solid var(--line);
            border-radius: 5px; overflow: hidden; background: var(--wash);
            display: flex; align-items: center; justify-content: center;
            color: #a7b0ba; font-size: 10px; text-align: center;
        }
        .portrait img { width: 100%; height: 100%; object-fit: cover; }
        .person .name { font-size: 17px; font-weight: 700; line-height: 1.25; }
        .person .sub { color: var(--muted); font-size: 11px; margin-top: 1px; }

        /* key/value grid */
        .kv { display: flex; flex-wrap: wrap; margin: 0; }
        .kv > div { width: 50%; padding: 4px 0; }
        .kv.full > div { width: 100%; }
        .kv dt { font-size: 9.5px; letter-spacing: .9px; text-transform: uppercase; color: var(--muted); }
        .kv dd { margin: 1px 0 0; font-size: 12.5px; font-weight: 600; }
        .kv dd.plain { font-weight: 500; }

        /* handover — the legally important block, so it is visually loudest */
        .handover { border: 1.5px solid var(--accent); border-radius: 7px; overflow: hidden; margin-top: 5mm; }
        .handover > h3 {
            margin: 0; padding: 7px 11px; font-size: 10px; letter-spacing: 1.4px;
            text-transform: uppercase; color: #fff; background: var(--accent);
        }
        .handover .inner { padding: 10px 11px; display: flex; gap: 12px; }

        /* QR side panel */
        .qr-box { border: 1px solid var(--line); border-radius: 7px; padding: 9px; text-align: center; }
        .qr-box svg { width: 100%; height: auto; display: block; }
        .qr-box .cap { font-size: 9.5px; color: var(--muted); margin-top: 6px; line-height: 1.35; }
        .checklist { margin-top: 5mm; border: 1px solid var(--line); border-radius: 7px; padding: 9px 11px; }
        .checklist h4 {
            margin: 0 0 5px; font-size: 9.5px; letter-spacing: 1.2px; text-transform: uppercase;
            color: var(--primary);
        }
        .checklist ol { margin: 0; padding-left: 15px; font-size: 10.5px; color: #414954; line-height: 1.65; }

        /* signatures */
        .signatures { display: flex; gap: 7mm; margin-top: 9mm; }
        .sig { flex: 1; text-align: center; }
        .sig .line { border-top: 1px solid #98a2ae; margin-bottom: 4px; height: 42px; position: relative; }
        .sig .line img {
            position: absolute; bottom: 2px; left: 50%; transform: translateX(-50%);
            max-height: 38px; max-width: 100%;
        }
        .sig .role { font-size: 10px; color: var(--muted); text-transform: uppercase; letter-spacing: .8px; }
        .sig .who { font-size: 11px; font-weight: 600; }

        /* footer + counterfoil */
        .fineprint {
            margin: 8mm 12mm 0; padding-top: 6px; border-top: 1px solid var(--line);
            font-size: 9.5px; color: var(--muted); display: flex; justify-content: space-between; gap: 10px;
        }
        .tear {
            margin: 7mm 12mm 0; border-top: 2px dashed #c3cad3; padding-top: 5mm;
            position: relative;
        }
        .tear::before {
            content: "OFFICE COPY — detach and file";
            position: absolute; top: -8px; left: 50%; transform: translateX(-50%);
            background: #fff; padding: 0 10px; font-size: 9px; letter-spacing: 1.3px;
            text-transform: uppercase; color: var(--muted);
        }
        .stub { display: flex; align-items: center; gap: 10px; font-size: 11px; }
        .stub .stub-grid { flex: 1; display: flex; flex-wrap: wrap; }
        .stub .stub-grid > div { width: 25%; padding: 2px 0; }
        .stub .stub-grid dt { font-size: 8.5px; text-transform: uppercase; letter-spacing: .7px; color: var(--muted); }
        .stub .stub-grid dd { margin: 0; font-size: 11px; font-weight: 600; }
        .stub .stub-sign { width: 42mm; text-align: center; }
        .stub .stub-sign .line { border-top: 1px solid #98a2ae; height: 26px; }
        .stub .stub-sign .role { font-size: 8.5px; color: var(--muted); text-transform: uppercase; }

        @media print {
            html, body { background: #fff; height: auto; }
            .toolbar { display: none !important; }

            /* The on-screen sheet is a fixed A4 slab. In print the @page box already IS
               the page, so the sheet must collapse to its content — a leftover min-height
               or bottom padding overflows by a few mm and emits a blank second page. */
            .sheet {
                width: auto; min-height: 0; height: auto; margin: 0; padding: 0;
                box-shadow: none; overflow: visible;
            }
            .letterhead { padding: 0 0 5mm; }
            .title-band, .body { padding-left: 0; padding-right: 0; }
            .fineprint, .tear { margin-left: 0; margin-right: 0; }
            .tear { margin-bottom: 0; padding-bottom: 0; }
            .stub { margin-bottom: 0; }

            /* Nothing here should ever split across a page break. */
            .panel, .handover, .signatures, .tear, .qr-box, .checklist { break-inside: avoid; page-break-inside: avoid; }
        }
    </style>
</head>
<body>

<div class="toolbar">
    <button class="primary" onclick="window.print()">Print</button>
    <a href="{{ route('school.front-office.gate-passes.show', $gatePass) }}">Back to pass</a>
</div>

<div class="sheet">
    @if($voided)
        <div class="void-stamp">{{ strtoupper($gatePass->statusLabel()) }}</div>
    @endif

    {{-- ------------------------------------------------------- letterhead --}}
    <div class="letterhead">
        <div class="crest">
            @if($school?->logo)
                <img src="{{ \App\Support\Media::url($school->logo) }}" alt="">
            @else
                <span class="initials">{{ strtoupper(mb_substr($school?->short_name ?: ($school?->name ?? 'S'), 0, 2)) }}</span>
            @endif
        </div>
        <div class="school">
            <h1>{{ $school?->name ?? 'School' }}</h1>
            <div class="meta">
                @if($school?->address)<span>{{ $school->address }}</span>@endif
                @if($school?->phone)<span>{{ $school->phone }}</span>@endif
                @if($school?->email)<span>{{ $school->email }}</span>@endif
            </div>
            <div class="meta">
                @if($school?->affiliated_by)<span>Affiliated to {{ $school->affiliated_by }}</span>@endif
                @if($school?->school_code)<span>School Code {{ $school->school_code }}</span>@endif
            </div>
        </div>
    </div>
    <div class="rule"></div>

    {{-- ------------------------------------------------------- title band --}}
    <div class="title-band">
        <div class="doc-title">
            <h2>Gate Pass</h2>
            <p>{{ $isStudent ? 'Authorised early exit from campus' : (\App\Models\GatePass::TYPES[$gatePass->pass_type] ?? 'Staff movement') }}</p>
        </div>
        <div class="doc-ref">
            <div class="no">{{ $gatePass->pass_no }}</div>
            @php
                $chipClass = match ($gatePass->status) {
                    \App\Models\GatePass::STATUS_APPROVED => 'ok',
                    \App\Models\GatePass::STATUS_PENDING => 'warn',
                    \App\Models\GatePass::STATUS_OUT => 'live',
                    \App\Models\GatePass::STATUS_RETURNED => 'ok',
                    \App\Models\GatePass::STATUS_REJECTED,
                    \App\Models\GatePass::STATUS_CANCELLED => 'bad',
                    default => 'mute',
                };
            @endphp
            <span class="chip {{ $chipClass }}">{{ $gatePass->statusLabel() }}</span>
        </div>
    </div>

    {{-- -------------------------------------------------------------- body --}}
    <div class="body">
        <div class="cols">
            <div class="col-main">

                <div class="panel">
                    <h3>{{ $isStudent ? 'Student' : 'Staff member' }}</h3>
                    <div class="inner person">
                        <div class="portrait">
                            @if($photo)
                                <img src="{{ \App\Support\Media::url($photo) }}" alt="">
                            @else
                                Photo
                            @endif
                        </div>
                        <div style="flex:1;min-width:0;">
                            <div class="name">{{ $gatePass->subjectName() }}</div>
                            <div class="sub">
                                @if($isStudent)
                                    {{ trim(($gatePass->schoolClass?->name ?? '') . ' ' . ($gatePass->section?->name ?? '')) ?: 'Class not recorded' }}
                                    @if($gatePass->student?->roll_no) · Roll {{ $gatePass->student->roll_no }} @endif
                                @else
                                    {{ $gatePass->staff?->designation ?? 'Staff' }}
                                @endif
                            </div>
                            <dl class="kv" style="margin-top:7px;">
                                @if($isStudent)
                                    <div>
                                        <dt>Admission No</dt>
                                        <dd>{{ $gatePass->student?->admission_no ?? '—' }}</dd>
                                    </div>
                                    <div>
                                        <dt>Guardian on record</dt>
                                        <dd class="plain">{{ $gatePass->student?->guardian_name ?: ($gatePass->student?->father_name ?: '—') }}</dd>
                                    </div>
                                @else
                                    <div>
                                        <dt>Employee ID</dt>
                                        <dd>{{ $gatePass->staff?->staff_id_card ?? '—' }}</dd>
                                    </div>
                                    <div>
                                        <dt>Department</dt>
                                        <dd class="plain">{{ $gatePass->staff?->department ?? '—' }}</dd>
                                    </div>
                                @endif
                            </dl>
                        </div>
                    </div>
                </div>

                <div class="panel">
                    <h3>Movement</h3>
                    <div class="inner">
                        <dl class="kv">
                            <div>
                                <dt>Reason</dt>
                                <dd>{{ $gatePass->reasonLabel() }}</dd>
                            </div>
                            <div>
                                <dt>Date</dt>
                                <dd>{{ ($gatePass->exit_expected_at ?? $gatePass->created_at)?->format('d M Y (l)') }}</dd>
                            </div>
                            <div>
                                <dt>Leaving at</dt>
                                <dd>{{ $gatePass->gate_out_at?->format('h:i A') ?? $gatePass->exit_expected_at?->format('h:i A') ?? '—' }}
                                    <span style="font-weight:500;color:var(--muted);font-size:10px;">
                                        {{ $gatePass->gate_out_at ? '(actual)' : '(expected)' }}
                                    </span>
                                </dd>
                            </div>
                            <div>
                                <dt>Returning</dt>
                                <dd>
                                    @if($gatePass->gate_in_at)
                                        {{ $gatePass->gate_in_at->format('h:i A') }}
                                    @elseif($gatePass->is_return_expected)
                                        {{ $gatePass->return_expected_at?->format('h:i A') ?? 'Same day' }}
                                    @else
                                        Not returning today
                                    @endif
                                </dd>
                            </div>
                            <div>
                                <dt>Gate</dt>
                                <dd class="plain">{{ $gatePass->gate_name ?: 'Main Gate' }}</dd>
                            </div>
                            <div>
                                <dt>Attendance today</dt>
                                <dd class="plain">{{ \App\Models\GatePass::EFFECTS[$gatePass->attendance_effect] ?? '—' }}</dd>
                            </div>
                            @if($gatePass->reason_text)
                                <div style="width:100%;">
                                    <dt>Note</dt>
                                    <dd class="plain">{{ $gatePass->reason_text }}</dd>
                                </div>
                            @endif
                        </dl>
                    </div>
                </div>

                @if($isStudent)
                <div class="handover">
                    <h3>Child handed over to</h3>
                    <div class="inner">
                        <div class="portrait">
                            @if($gatePass->escort_photo)
                                <img src="{{ \App\Support\Media::url($gatePass->escort_photo) }}" alt="">
                            @else
                                Photo
                            @endif
                        </div>
                        <dl class="kv" style="flex:1;">
                            <div>
                                <dt>Name</dt>
                                <dd>{{ $gatePass->escort_name ?? '—' }}</dd>
                            </div>
                            <div>
                                <dt>Relation to student</dt>
                                <dd>{{ $gatePass->escort_relation ?? '—' }}</dd>
                            </div>
                            <div>
                                <dt>Mobile</dt>
                                <dd>{{ $gatePass->escort_phone ?? '—' }}</dd>
                            </div>
                            <div>
                                <dt>ID proof shown</dt>
                                <dd class="plain">{{ $gatePass->escort_id_proof ?: 'Not recorded' }}</dd>
                            </div>
                        </dl>
                    </div>
                </div>
                @endif
            </div>

            <div class="col-side">
                <div class="qr-box">
                    {!! $qrSvg !!}
                    <div class="cap"><strong>Scan at the gate</strong><br>Verifies this pass against the school record.</div>
                </div>

                <div class="checklist">
                    <h4>Gate officer</h4>
                    <ol>
                        <li>Scan the code above.</li>
                        <li>Match the photo to the person leaving.</li>
                        <li>Check the collector's ID against the panel.</li>
                        <li>Record the exit, then retain this slip.</li>
                    </ol>
                </div>
            </div>
        </div>

        {{-- --------------------------------------------------- signatures --}}
        <div class="signatures">
            <div class="sig">
                <div class="line">
                    @if($school?->signature)
                        <img src="{{ \App\Support\Media::url($school->signature) }}" alt="">
                    @endif
                </div>
                <div class="who">{{ $gatePass->approvedBy?->name ?? $gatePass->requestedBy?->name ?? '' }}</div>
                <div class="role">Authorised by</div>
            </div>
            <div class="sig">
                <div class="line"></div>
                <div class="who">{{ $gatePass->escort_name ?? '' }}</div>
                <div class="role">{{ $isStudent ? 'Person collecting' : 'Staff member' }}</div>
            </div>
            <div class="sig">
                <div class="line"></div>
                <div class="who">&nbsp;</div>
                <div class="role">Gate officer</div>
            </div>
        </div>
    </div>

    {{-- --------------------------------------------------------- fineprint --}}
    <div class="fineprint">
        <div>
            Valid only on the date shown, for a single exit through the gate named above.
            The school's responsibility for the {{ $isStudent ? 'student' : 'staff member' }} ends at the recorded exit time.
        </div>
        <div style="text-align:right;white-space:nowrap;">
            {{ $gatePass->pass_no }}<br>
            Printed {{ now()->format('d M Y, h:i A') }}<br>
            by {{ auth()->user()->name ?? '' }}
        </div>
    </div>

    {{-- ------------------------------------------------------- counterfoil --}}
    <div class="tear">
        <div class="stub">
            <dl class="stub-grid">
                <div><dt>Pass No</dt><dd>{{ $gatePass->pass_no }}</dd></div>
                <div><dt>Name</dt><dd>{{ $gatePass->subjectName() }}</dd></div>
                <div>
                    <dt>{{ $isStudent ? 'Class' : 'Designation' }}</dt>
                    <dd>{{ $isStudent
                        ? (trim(($gatePass->schoolClass?->name ?? '') . ' ' . ($gatePass->section?->name ?? '')) ?: '—')
                        : ($gatePass->staff?->designation ?? '—') }}</dd>
                </div>
                <div><dt>Date</dt><dd>{{ ($gatePass->exit_expected_at ?? $gatePass->created_at)?->format('d M Y') }}</dd></div>
                <div><dt>Out at</dt><dd>{{ $gatePass->gate_out_at?->format('h:i A') ?? $gatePass->exit_expected_at?->format('h:i A') ?? '—' }}</dd></div>
                <div><dt>Back at</dt><dd>{{ $gatePass->gate_in_at?->format('h:i A') ?? '—' }}</dd></div>
                <div><dt>Collected by</dt><dd>{{ $gatePass->escort_name ?? '—' }}</dd></div>
                <div><dt>Reason</dt><dd>{{ $gatePass->reasonLabel() }}</dd></div>
            </dl>
            <div class="stub-sign">
                <div class="line"></div>
                <div class="role">Gate officer</div>
            </div>
        </div>
    </div>
</div>

<script>
    window.onload = function () { window.print(); };
</script>

</body>
</html>
