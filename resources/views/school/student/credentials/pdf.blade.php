<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Login Credentials</title>
    <style>
        * { box-sizing: border-box; }
        body { font-family: DejaVu Sans, sans-serif; margin: 0; padding: 12px; color: #1f2937; }
        .doc-head { text-align: center; margin-bottom: 10px; }
        .doc-head .school { font-size: 15px; font-weight: bold; }
        .doc-head .sub { font-size: 10px; color: #6b7280; }
        .confidential { font-size: 8px; color: #b91c1c; letter-spacing: 1px; }

        /* Two-column grid via a table — DomPDF renders this reliably (inline-block
           and float are flaky and left the right column blank). */
        table.grid { width: 100%; border-collapse: collapse; table-layout: fixed; }
        table.grid td {
            width: 50%;
            vertical-align: top;
            padding: 4px;
        }
        .card {
            border: 1px solid #d1d5db;
            border-radius: 6px;
            padding: 8px 10px;
            page-break-inside: avoid;
        }
        .card .cap { font-size: 12px; font-weight: bold; color: #111827; }
        .card .meta { font-size: 9px; color: #6b7280; margin-bottom: 5px; }
        .cred-block { margin-top: 4px; padding-top: 4px; border-top: 1px dashed #e5e7eb; }
        .cred-block .role { font-size: 9px; font-weight: bold; text-transform: uppercase; color: #4338ca; letter-spacing: .5px; }
        .kv { font-size: 10px; margin: 1px 0; }
        .kv .k { color: #6b7280; display: inline-block; width: 62px; }
        .kv .v { font-weight: bold; }
        .note { font-size: 9px; color: #9ca3af; font-style: italic; }
        .foot { font-size: 8px; color: #9ca3af; text-align: center; margin-top: 6px; }
    </style>
</head>
<body>
    <div class="doc-head">
        <div class="school">{{ $school->name }}</div>
        <div class="sub">Portal Login Credentials &middot; Generated {{ now()->format('d M Y, h:i A') }}</div>
        <div class="confidential">CONFIDENTIAL — HAND DIRECTLY TO THE RECIPIENT</div>
    </div>

    <table class="grid">
        @foreach(array_chunk($rows, 2) as $pair)
            <tr>
                @foreach($pair as $r)
                    <td>
                        <div class="card">
                            <div class="cap">{{ $r['name'] }}</div>
                            <div class="meta">Adm No: {{ $r['admission_no'] }} &middot; {{ $r['class'] }}</div>

                            @if($who !== 'parent' && !empty($r['student']))
                                <div class="cred-block">
                                    <div class="role">Student Login</div>
                                    <div class="kv"><span class="k">Username</span><span class="v">{{ $r['student']['username'] }}</span></div>
                                    @if(!empty($r['student']['password']))
                                        <div class="kv"><span class="k">Password</span><span class="v">{{ $r['student']['password'] }}</span></div>
                                    @else
                                        <div class="note">{{ $r['student']['note'] ?? 'Password not available' }}</div>
                                    @endif
                                </div>
                            @endif

                            @if($who !== 'student' && !empty($r['parent']))
                                <div class="cred-block">
                                    <div class="role">Parent Login</div>
                                    <div class="kv"><span class="k">Username</span><span class="v">{{ $r['parent']['username'] }}</span></div>
                                    @if(!empty($r['parent']['password']))
                                        <div class="kv"><span class="k">Password</span><span class="v">{{ $r['parent']['password'] }}</span></div>
                                    @else
                                        <div class="note">{{ $r['parent']['note'] ?? 'Password not available' }}</div>
                                    @endif
                                </div>
                            @endif
                        </div>
                    </td>
                @endforeach

                {{-- Balance the last row when it holds a single card. --}}
                @if(count($pair) === 1)
                    <td></td>
                @endif
            </tr>
        @endforeach
    </table>

    <div class="foot">Keep these credentials secure. Recipients should change their password after first login.</div>
</body>
</html>
