<!DOCTYPE html>
<html>
<head>
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8"/>
    <title>Sibling Report</title>
    <style>
        body { font-family: sans-serif; font-size: 11px; }
        .table { width: 100%; border-collapse: collapse; margin-top: 10px; }
        .table th, .table td { border: 1px solid #000; padding: 6px; text-align: left; }
        .table th { background-color: #e9ecef; }
        .text-center { text-align: center !important; }
        .font-weight-bold { font-weight: bold; }
        h2, h4 { text-align: center; margin-bottom: 5px; }
        .school-name { font-size: 20px; font-weight: bold; }
        .inner-table { width: 100%; border-collapse: collapse; }
        .inner-table td { border: none; padding: 2px 0; }
    </style>
</head>
<body>
    <h2 class="school-name">{{ auth()->user()->school->name ?? 'School Report' }}</h2>
    <h4>Sibling Students Report</h4>
    <p style="text-align: center;">Identified Family Groups</p>

    <table class="table">
        <thead>
            <tr>
                <th style="width: 5%;">#</th>
                <th style="width: 30%;">Guardian Details</th>
                <th style="width: 55%;">Associated Students (Siblings)</th>
                <th style="width: 10%;" class="text-center">Count</th>
            </tr>
        </thead>
        <tbody>
            @foreach($reportData['groups'] as $group)
                <tr>
                    <td class="text-center">{{ $loop->iteration }}.</td>
                    <td>
                        <div class="font-weight-bold">{{ $group['guardian_name'] }}</div>
                        <div>{{ $group['guardian_email'] }}</div>
                        <div>{{ $group['guardian_phone'] }}</div>
                    </td>
                    <td>
                        <table class="inner-table">
                            @foreach($group['students'] as $student)
                                <tr>
                                    <td style="width: 25%;" class="font-weight-bold">{{ $student->admission_no }}</td>
                                    <td style="width: 40%;">{{ $student->first_name }} {{ $student->last_name }}</td>
                                    <td style="width: 35%;">{{ $student->sessions->first()?->schoolClass?->name ?? 'N/A' }} ({{ $student->sessions->first()?->section?->name ?? 'N/A' }})</td>
                                </tr>
                            @endforeach
                        </table>
                    </td>
                    <td class="text-center font-weight-bold">{{ count($group['students']) }}</td>
                </tr>
            @endforeach
            @if(count($reportData['groups']) == 0)
                <tr>
                    <td colspan="4" class="text-center">No sibling groups found.</td>
                </tr>
            @endif
        </tbody>
    </table>
</body>
</html>
