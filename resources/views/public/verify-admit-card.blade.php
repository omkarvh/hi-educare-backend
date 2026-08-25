<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Admit Card Verification</title>
    {{--
        Reached by scanning the QR on a printed admit card, so it is read on a
        phone at a hall door: no framework, no CDN, one screen, big verdict.
    --}}
    <style>
        :root { color-scheme: light; }
        body {
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Arial, sans-serif;
            background: #f1f5f9; margin: 0; padding: 24px 16px; color: #0f172a;
        }
        .card {
            max-width: 420px; margin: 0 auto; background: #fff; border-radius: 14px;
            box-shadow: 0 8px 28px rgba(15, 23, 42, .10); overflow: hidden;
        }
        .verdict { padding: 22px 20px; text-align: center; color: #fff; }
        .verdict.ok { background: #047857; }
        .verdict.bad { background: #b91c1c; }
        .verdict .mark { font-size: 42px; line-height: 1; }
        .verdict h1 { font-size: 19px; margin: 10px 0 4px; font-weight: 700; }
        .verdict p { margin: 0; font-size: 13px; opacity: .9; }

        .body { padding: 20px; }
        .school { text-align: center; margin-bottom: 18px; }
        .school img { max-height: 52px; width: auto; }
        .school .name { font-size: 15px; font-weight: 700; margin-top: 6px; text-transform: uppercase; letter-spacing: .4px; }

        .photo { text-align: center; margin-bottom: 16px; }
        .photo img { width: 96px; height: 120px; object-fit: cover; border: 1px solid #cbd5e1; border-radius: 6px; }

        table { width: 100%; border-collapse: collapse; font-size: 14px; }
        td { padding: 8px 0; border-bottom: 1px solid #f1f5f9; vertical-align: top; }
        td.k { color: #64748b; width: 44%; }
        td.v { font-weight: 600; text-align: right; }
        tr:last-child td { border-bottom: none; }

        .ticket {
            margin: 14px 0 4px; padding: 12px; text-align: center;
            background: #f8fafc; border: 1px dashed #cbd5e1; border-radius: 8px;
        }
        .ticket .lbl { font-size: 10px; text-transform: uppercase; letter-spacing: 1.2px; color: #64748b; }
        .ticket .val { font-size: 21px; font-weight: 700; font-family: 'Courier New', monospace; letter-spacing: 2px; }

        .foot { text-align: center; font-size: 11px; color: #94a3b8; margin-top: 16px; }
    </style>
</head>
<body>
    <div class="card">
        @if($valid)
            <div class="verdict ok">
                <div class="mark">&#10003;</div>
                <h1>Admit Card Verified</h1>
                <p>This card was issued by the school named below.</p>
            </div>
            <div class="body">
                <div class="school">
                    @if($student->school && $student->school->logo)
                        <img src="{{ \App\Support\Media::url($student->school->logo) }}" alt="">
                    @endif
                    <div class="name">{{ optional($student->school)->name }}</div>
                </div>

                @if($student->photo)
                    <div class="photo">
                        <img src="{{ \App\Support\Media::url($student->photo) }}" alt="">
                    </div>
                @endif

                <div class="ticket">
                    <div class="lbl">Hall Ticket No.</div>
                    <div class="val">{{ $hallTicketNo }}</div>
                </div>

                <table>
                    <tr><td class="k">Candidate</td><td class="v">{{ $student->full_name }}</td></tr>
                    <tr><td class="k">Examination</td><td class="v">{{ $exam->name }}</td></tr>
                    @if(optional($exam->academicSession)->name)
                        <tr><td class="k">Session</td><td class="v">{{ $exam->academicSession->name }}</td></tr>
                    @endif
                    <tr>
                        <td class="k">{{ term('class') }} / {{ term('section') }}</td>
                        <td class="v">
                            {{ optional(optional($student->currentSession)->schoolClass)->name }}
                            @if(optional(optional($student->currentSession)->section)->name)
                                - {{ $student->currentSession->section->name }}
                            @endif
                        </td>
                    </tr>
                    @if(optional($exam->admitCardSetting)->exam_centre)
                        <tr><td class="k">Centre</td><td class="v">{{ $exam->admitCardSetting->exam_centre }}</td></tr>
                    @endif
                    @if($exam->start_date)
                        <tr>
                            <td class="k">Exam dates</td>
                            <td class="v">
                                {{ $exam->start_date->format('d M Y') }}@if($exam->end_date) &ndash; {{ $exam->end_date->format('d M Y') }}@endif
                            </td>
                        </tr>
                    @endif
                </table>

                <div class="foot">Verified {{ now()->format('d M Y, h:i A') }}</div>
            </div>
        @else
            <div class="verdict bad">
                <div class="mark">&#10007;</div>
                <h1>Could Not Verify</h1>
                <p>This admit card does not match any current record.</p>
            </div>
            <div class="body">
                <p style="font-size: 14px; color: #475569; margin: 0;">
                    The card may have been cancelled, or the student or examination record removed.
                    Please check with the examination office before allowing entry.
                </p>
            </div>
        @endif
    </div>
</body>
</html>
