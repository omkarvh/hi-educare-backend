<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <style>
        * { font-family: DejaVu Sans, sans-serif; }
        body { font-size: 10px; color: #222; margin: 0; }
        h1 { font-size: 17px; margin: 0 0 2px; }
        h2 { font-size: 12px; margin: 14px 0 5px; padding-bottom: 3px; border-bottom: 1.5px solid #2c3e50; color: #2c3e50; }
        h3 { font-size: 10.5px; margin: 8px 0 3px; color: #333; }
        table { width: 100%; border-collapse: collapse; }
        .meta td { padding: 1px 0; }
        .data th, .data td { border: 1px solid #999; padding: 3px 5px; font-size: 9px; }
        .data th { background: #f0f0f0; text-align: left; }
        .data tfoot td { font-weight: bold; background: #f7f7f7; }
        .right { text-align: right; }
        .center { text-align: center; }
        .muted { color: #777; }
        .red { color: #c0392b; }
        .green { color: #27ae60; }
        .summary td { padding: 6px; border: 1px solid #ccc; text-align: center; }
        .summary .lbl { font-size: 8px; text-transform: uppercase; color: #666; }
        .summary .val { font-size: 13px; font-weight: bold; }
        .kv td { padding: 2px 6px; font-size: 9.5px; vertical-align: top; }
        .kv .k { color: #777; width: 22%; }
        .avoid { page-break-inside: avoid; }
    </style>
</head>
<body>
    {{-- ════════════ Header ════════════ --}}
    <table class="meta">
        <tr>
            <td style="width: 68%;">
                <h1>{{ $student->full_name }}</h1>
                <div class="muted">
                    Adm. {{ $student->admission_no ?: '—' }}
                    @if($lastEnrollment)
                        · {{ optional($lastEnrollment->schoolClass)->name ?? '—' }}@if(optional($lastEnrollment->section)->name) ({{ $lastEnrollment->section->name }})@endif
                        · {{ optional($lastEnrollment->academicSession)->name ?? '—' }}
                    @endif
                    · Status: {{ ucfirst(str_replace('_',' ', (string) $student->status)) }}
                </div>
                <div class="muted">
                    DOB {{ optional($student->date_of_birth)->format('d M Y') ?? '—' }}
                    · {{ $student->gender ? ucfirst($student->gender) : '—' }}
                    · Admitted {{ optional($student->admission_date)->format('d M Y') ?? '—' }}
                </div>
                <div class="muted">Guardian: {{ $student->parent_name ?: '—' }} · {{ $student->father_phone ?: $student->guardian_phone ?: '—' }}</div>
            </td>
            <td class="right muted" style="vertical-align: top;">
                {{ optional($student->school)->name }}<br>
                Student 360 Profile<br>
                Generated {{ $generatedAt->format('d M Y, H:i') }}
            </td>
        </tr>
    </table>

    {{-- ════════════ Fee summary ════════════ --}}
    <h2>Fee Summary (lifetime)</h2>
    <table class="summary avoid">
        <tr>
            <td><div class="lbl">Total Assigned</div><div class="val">{{ $currency }}{{ number_format($fees['summary']['assigned'], 2) }}</div></td>
            <td><div class="lbl">Total Paid</div><div class="val green">{{ $currency }}{{ number_format($fees['summary']['paid'], 2) }}</div></td>
            <td><div class="lbl">Balance Due</div><div class="val red">{{ $currency }}{{ number_format($fees['summary']['due'], 2) }}</div></td>
            <td><div class="lbl">Wallet</div><div class="val">{{ $currency }}{{ number_format($wallet['balance'], 2) }}</div></td>
        </tr>
    </table>

    {{-- ════════════ Fee ledger (full) ════════════ --}}
    <h2>Fee Ledger</h2>
    @forelse($fees['groups'] as $group)
        <h3>{{ optional($group->feeGroup)->name ?? 'Fee Group' }}
            <span class="muted">— Assigned {{ $currency }}{{ number_format($group->total_amount, 2) }}
            · Paid {{ $currency }}{{ number_format($group->paid_amount, 2) }}
            · Due {{ $currency }}{{ number_format($group->due_amount, 2) }}</span>
        </h3>
        <table class="data avoid">
            <thead>
                <tr>
                    <th>Fee Head</th><th>Due Date</th><th class="right">Amount</th>
                    <th class="right">Discount</th><th class="right">Fine</th>
                    <th class="right">Paid</th><th class="right">Due</th><th>Status</th>
                </tr>
            </thead>
            <tbody>
                @foreach($group->items as $item)
                    <tr>
                        <td>{{ optional($item->feeType)->name ?? '—' }}</td>
                        <td>{{ $item->due_date ? \Carbon\Carbon::parse($item->due_date)->format('d M Y') : '—' }}</td>
                        <td class="right">{{ $currency }}{{ number_format($item->amount, 2) }}</td>
                        <td class="right">{{ $item->discount_amount > 0 ? $currency.number_format($item->discount_amount, 2) : '—' }}</td>
                        <td class="right">{{ $item->fine_amount > 0 ? $currency.number_format($item->fine_amount, 2) : '—' }}</td>
                        <td class="right">{{ $currency }}{{ number_format($item->paid_amount, 2) }}</td>
                        <td class="right">{{ $currency }}{{ number_format($item->due_amount, 2) }}</td>
                        <td>{{ ucfirst($item->status) }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @empty
        <p class="muted">No fees assigned.</p>
    @endforelse

    {{-- Payment history --}}
    <h3>Payment History</h3>
    @if($fees['payments']->isEmpty())
        <p class="muted">No payments recorded.</p>
    @else
        <table class="data">
            <thead><tr><th>Date</th><th>Receipt</th><th>Mode</th><th>Collected By</th><th class="right">Amount</th></tr></thead>
            <tbody>
                @foreach($fees['payments'] as $p)
                    <tr>
                        <td>{{ optional($p->payment_date)->format('d M Y') ?? '—' }}</td>
                        <td>{{ $p->receipt_no ?: '#'.$p->id }}</td>
                        <td>{{ $p->payment_mode ?: '—' }}</td>
                        <td>{{ optional($p->collectedBy)->name ?? '—' }}</td>
                        <td class="right">{{ $currency }}{{ number_format($p->amount, 2) }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @endif

    {{-- Wallet transactions --}}
    @if($wallet['transactions']->isNotEmpty())
        <h3>Wallet Transactions</h3>
        <table class="data">
            <thead><tr><th>Date</th><th>Type</th><th>Description</th><th class="right">Amount</th></tr></thead>
            <tbody>
                @foreach($wallet['transactions']->take(25) as $tx)
                    <tr>
                        <td>{{ optional($tx->created_at)->format('d M Y') }}</td>
                        <td>{{ ucfirst($tx->type) }}</td>
                        <td>{{ $tx->description }}</td>
                        <td class="right">{{ $currency }}{{ number_format($tx->amount, 2) }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @endif

    {{-- ════════════ Enrollment timeline ════════════ --}}
    <h2>Enrollment Timeline</h2>
    @if($timeline->isEmpty())
        <p class="muted">No enrollment records.</p>
    @else
        <table class="data avoid">
            <thead><tr><th>Session</th><th>Period</th><th>Class</th><th>Section</th><th>Status</th></tr></thead>
            <tbody>
                @foreach($timeline as $row)
                    <tr>
                        <td>{{ optional($row->academicSession)->name ?? '—' }}</td>
                        <td>
                            @if(optional($row->academicSession)->start_date && optional($row->academicSession)->end_date)
                                {{ $row->academicSession->start_date->format('d M Y') }} – {{ $row->academicSession->end_date->format('d M Y') }}
                            @else — @endif
                        </td>
                        <td>{{ optional($row->schoolClass)->name ?? '—' }}</td>
                        <td>{{ optional($row->section)->name ?? '—' }}</td>
                        <td>{{ ucfirst((string) $row->status) ?: '—' }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @endif

    {{-- ════════════ Academic record (selected session) ════════════ --}}
    <h2>Academic Record @if($selectedSession)— {{ $selectedSession->name }}@endif</h2>

    @if($marks->isEmpty())
        <p class="muted">No marks recorded for this session.</p>
    @else
        @foreach($marks as $block)
            <h3>{{ optional($block['exam'])->name ?? 'Exam' }}</h3>
            <table class="data avoid">
                <thead><tr><th>Subject</th><th>Type</th><th class="right">Marks</th><th class="right">Max</th><th>Result</th></tr></thead>
                <tbody>
                    @foreach($block['rows'] as $r)
                        @php $passed = (!$r['absent'] && !is_null($r['obtained']) && !is_null($r['passing'])) ? ($r['obtained'] >= $r['passing']) : null; @endphp
                        <tr>
                            <td>{{ $r['subject'] }}</td>
                            <td>{{ $r['type'] ?? '—' }}</td>
                            <td class="right">{{ $r['absent'] ? 'AB' : (is_null($r['obtained']) ? '—' : rtrim(rtrim(number_format($r['obtained'], 2), '0'), '.')) }}</td>
                            <td class="right">{{ (!is_null($r['max']) && $r['max'] > 0) ? $r['max'] : '—' }}</td>
                            <td>{{ $r['absent'] ? 'Absent' : (is_null($passed) ? '—' : ($passed ? 'Pass' : 'Fail')) }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @endforeach
    @endif

    @if(!empty($attendance['available']) && ($attendance['total'] ?? 0) > 0)
        <h3>Attendance — {{ $attendance['pct'] }}%
            <span class="muted">({{ $attendance['present'] }}/{{ $attendance['total'] }} present ·
            {{ $attendance['absent'] }} absent · {{ $attendance['late'] }} late · {{ $attendance['half'] }} half)</span>
        </h3>
        <table class="data">
            <thead><tr><th>Month</th><th class="right">Present</th><th class="right">Marked</th><th class="right">%</th></tr></thead>
            <tbody>
                @foreach($attendance['by_month'] as $month => $m)
                    <tr><td>{{ $month }}</td><td class="right">{{ $m['present'] }}</td><td class="right">{{ $m['total'] }}</td><td class="right">{{ $m['pct'] }}%</td></tr>
                @endforeach
            </tbody>
        </table>
    @endif

    {{-- ════════════ Lifecycle ════════════ --}}
    <h2>Lifecycle</h2>
    <table class="kv avoid">
        <tr>
            <td class="k">Transport</td>
            <td>@if($lifecycle['transport']) Route {{ optional($lifecycle['transport']->route)->name ?? '—' }} · Stop {{ optional($lifecycle['transport']->stop)->name ?? '—' }} @else — @endif</td>
        </tr>
        <tr>
            <td class="k">Hostel</td>
            <td>@if($lifecycle['hostel']) {{ optional(optional($lifecycle['hostel']->hostelRoom)->hostel)->name ?? '—' }} · Room {{ optional($lifecycle['hostel']->hostelRoom)->room_number ?? '—' }} @else Day scholar @endif</td>
        </tr>
        <tr>
            <td class="k">Health</td>
            <td>Blood {{ $student->blood_group ?: '—' }} · {{ $lifecycle['health']['checkups']->count() }} checkups · {{ $lifecycle['health']['vaccinations']->count() }} vaccinations</td>
        </tr>
        <tr>
            <td class="k">Family</td>
            <td>
                Category {{ optional($lifecycle['personal']['category'])->name ?? '—' }} · House {{ optional($lifecycle['personal']['house'])->name ?? '—' }}
                @if($lifecycle['personal']['siblings']->isNotEmpty())
                    · Siblings: {{ $lifecycle['personal']['siblings']->map(fn($s) => $s->full_name)->implode(', ') }}
                @endif
            </td>
        </tr>
        <tr>
            <td class="k">Electives</td>
            <td>{{ $lifecycle['academics']['electives']->isNotEmpty() ? $lifecycle['academics']['electives']->map(fn($s) => $s->name)->implode(', ') : '—' }}</td>
        </tr>
    </table>

    {{-- Co-curricular + competency --}}
    @if($lifecycle['academics']['cocurricular']->isNotEmpty() || $lifecycle['academics']['competency']->isNotEmpty())
        <h3>Co-curricular &amp; Competency</h3>
        <table class="data">
            <tbody>
                @foreach($lifecycle['academics']['cocurricular']->take(15) as $cc)
                    <tr>
                        <td>{{ optional($cc->cocurricularArea)->name ?? 'Area' }}</td>
                        <td>{{ optional($cc->exam)->name ?? '—' }}</td>
                        <td class="right">{{ $cc->grade ?: '—' }}</td>
                    </tr>
                @endforeach
                @foreach($lifecycle['academics']['competency']->take(15) as $comp)
                    <tr>
                        <td>{{ optional($comp->competency)->name ?? 'Competency' }}</td>
                        <td class="muted">competency</td>
                        <td class="right">{{ $comp->rating ?: '—' }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @endif

    {{-- Health detail --}}
    @if($lifecycle['health']['checkups']->isNotEmpty() || $lifecycle['health']['vaccinations']->isNotEmpty())
        <h3>Health Records</h3>
        <table class="data">
            <thead><tr><th>Type</th><th>Detail</th><th>Date</th></tr></thead>
            <tbody>
                @foreach($lifecycle['health']['checkups']->take(10) as $c)
                    <tr><td>Checkup</td><td>{{ $c->general_health_status ?: 'recorded' }} (H:{{ $c->height ?: '—' }}/W:{{ $c->weight ?: '—' }})</td><td>{{ optional($c->checkup_date)->format('d M Y') ?? '—' }}</td></tr>
                @endforeach
                @foreach($lifecycle['health']['vaccinations']->take(10) as $v)
                    <tr><td>Vaccination</td><td>{{ $v->vaccine_name }}@if($v->dose_number) (dose {{ $v->dose_number }})@endif</td><td>{{ optional($v->administered_date)->format('d M Y') ?? '—' }}</td></tr>
                @endforeach
            </tbody>
        </table>
    @endif

    {{-- Engagement: PTM / certificates / library --}}
    <h3>Engagement &amp; Records</h3>
    <table class="kv">
        <tr><td class="k">PTM ({{ $lifecycle['modules']['ptm']->count() }})</td>
            <td>{{ $lifecycle['modules']['ptm']->take(10)->map(fn($i) => (optional($i->meeting)->title ?? 'Meeting').' ('.optional(optional($i->meeting)->meeting_date)->format('d M Y').')')->implode('; ') ?: '—' }}</td></tr>
        <tr><td class="k">Certificates ({{ $lifecycle['modules']['certificates']->count() }})</td>
            <td>{{ $lifecycle['modules']['certificates']->take(10)->map(fn($d) => (optional($d->certificate)->name ?? $d->document_type).' ('.optional($d->created_at)->format('d M Y').')')->implode('; ') ?: '—' }}</td></tr>
        <tr><td class="k">Library ({{ $lifecycle['modules']['library']->count() }})</td>
            <td>{{ $lifecycle['modules']['library']->take(10)->map(fn($i) => (optional($i->book)->title ?? 'Book').' — '.$i->status)->implode('; ') ?: '—' }}</td></tr>
        <tr><td class="k">Report Cards ({{ $lifecycle['academics']['generated_marksheets']->count() }})</td>
            <td>{{ $lifecycle['academics']['generated_marksheets']->take(10)->map(fn($d) => \Illuminate\Support\Str::after($d->document_type, 'Report Card — ').' ('.optional($d->created_at)->format('d M Y').')')->implode('; ') ?: '—' }}</td></tr>
        <tr><td class="k">Homework</td><td>{{ $lifecycle['academics']['homework'] }} submissions</td></tr>
    </table>

    {{-- ════════════ Documents ════════════ --}}
    @if($documents->isNotEmpty())
        <h2>Documents</h2>
        <table class="data">
            <thead><tr><th>Name</th><th>Uploaded</th></tr></thead>
            <tbody>
                @foreach($documents as $doc)
                    <tr><td>{{ $doc->name ?: 'Document' }}</td><td>{{ optional($doc->created_at)->format('d M Y') }}</td></tr>
                @endforeach
            </tbody>
        </table>
    @endif

    {{-- ════════════ Behaviour records ════════════ --}}
    @if($notes->isNotEmpty())
        <h2>Behaviour &amp; Notes</h2>
        <table class="data">
            <thead><tr><th>Title</th><th>Detail</th><th>Session</th><th>By</th><th>Date</th></tr></thead>
            <tbody>
                @foreach($notes as $n)
                    <tr>
                        <td>{{ $n->title ?: ucfirst((string) $n->type) }}</td>
                        <td>{{ \Illuminate\Support\Str::limit($n->description, 80) }}</td>
                        <td>{{ optional($n->academicSession)->name ?? '—' }}</td>
                        <td>{{ optional(optional($n->staff)->user)->name ?? '—' }}</td>
                        <td>{{ optional($n->record_date)->format('d M Y') ?? '—' }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @endif

    {{-- ════════════ Staff observations ════════════ --}}
    <h2>Staff Observations</h2>
    @if($appNotes->isEmpty())
        <p class="muted">No observations recorded.</p>
    @else
        <table class="data">
            <thead><tr><th style="width:68%;">Observation</th><th>By</th><th>Date</th></tr></thead>
            <tbody>
                @foreach($appNotes as $note)
                    <tr>
                        <td>{{ $note->body }}</td>
                        <td>{{ optional($note->author)->name ?? 'Staff' }}</td>
                        <td>{{ $note->created_at->format('d M Y') }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @endif
</body>
</html>
