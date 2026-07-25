<!DOCTYPE html>
<html>
<head>
    <title>Analytics Report - {{ $school->name }}</title>
    <style>
        body { font-family: sans-serif; color: #333; }
        .header { text-align: center; margin-bottom: 30px; border-bottom: 2px solid #ddd; padding-bottom: 10px; }
        .school-name { font-size: 24px; font-weight: bold; color: #2c3e50; }
        .date { color: #7f8c8d; font-size: 14px; }
        
        .section { margin-bottom: 25px; }
        .section-title { font-size: 16px; font-weight: bold; background: #f8f9fa; padding: 8px; border-left: 4px solid #007bff; margin-bottom: 10px; }
        
        table { width: 100%; border-collapse: collapse; margin-bottom: 10px; }
        th, td { padding: 10px; border: 1px solid #ddd; text-align: left; }
        th { background-color: #f1f2f6; }
        
        .kpi-grid { display: table; width: 100%; margin-bottom: 20px; }
        .kpi-box { display: table-cell; width: 33%; padding: 15px; border: 1px solid #eee; text-align: center; background: #fff; }
        .kpi-value { font-size: 24px; font-weight: bold; color: #007bff; display: block; }
        .kpi-label { font-size: 12px; color: #666; text-transform: uppercase; }
        
        .status-badge { padding: 4px 8px; border-radius: 4px; font-size: 12px; font-weight: bold; }
        .status-success { background: #d4edda; color: #155724; }
        .status-danger { background: #f8d7da; color: #721c24; }
    </style>
</head>
<body>

    <div class="header">
        <div class="school-name">{{ $school->name }}</div>
        <div class="date">Analytics Report Generated on {{ $date }}</div>
    </div>

    <!-- Top KPIs -->
    <div class="kpi-grid">
        <div class="kpi-box">
            <span class="kpi-value">{{ $school->students()->count() }}</span>
            <span class="kpi-label">Total Students</span>
        </div>
        <div class="kpi-box">
            <span class="kpi-value">{{ $school->staff()->count() }}</span>
            <span class="kpi-label">Total Staff</span>
        </div>
        <div class="kpi-box">
            <span class="kpi-value">{{ $metrics['attendanceStats']['percent'] }}%</span>
            <span class="kpi-label">Avg Attendance (30 Days)</span>
        </div>
    </div>

    <!-- Financial Overview -->
    <div class="section">
        <div class="section-title">Financial Health</div>
        <table>
            <thead>
                <tr>
                    <th>Metric</th>
                    <th>Amount</th>
                    <th>Status</th>
                </tr>
            </thead>
            <tbody>
                <tr>
                    <td>Total Fees Invoiced</td>
                    <td>{{ number_format($metrics['financeStats']->total ?? 0, 2) }}</td>
                    <td>-</td>
                </tr>
                <tr>
                    <td>Collected Amount</td>
                    <td style="color: green; font-weight: bold;">{{ number_format($metrics['financeStats']->paid ?? 0, 2) }}</td>
                    <td>{{ $metrics['financeStats']->total > 0 ? round(($metrics['financeStats']->paid / $metrics['financeStats']->total) * 100) . '%' : '0%' }} Collected</td>
                </tr>
                <tr>
                    <td>Outstanding Dues</td>
                    <td style="color: red; font-weight: bold;">{{ number_format($metrics['financeStats']->due ?? 0, 2) }}</td>
                    <td>-</td>
                </tr>
                <tr>
                    <td>Discounts Given</td>
                    <td>{{ number_format($metrics['financeStats']->discount ?? 0, 2) }}</td>
                    <td>-</td>
                </tr>
            </tbody>
        </table>
    </div>

    <!-- Attendance Details -->
    <div class="section">
        <div class="section-title">Attendance Overview (Last 30 Days)</div>
        <table>
            <tr>
                <td>Total Records Checked</td>
                <td>{{ $metrics['attendanceStats']['total'] }}</td>
            </tr>
            <tr>
                <td>Present Count</td>
                <td>{{ $metrics['attendanceStats']['present'] }}</td>
            </tr>
            <tr>
                <td>Absent Count</td>
                <td>{{ $metrics['attendanceStats']['absent'] }}</td>
            </tr>
        </table>
    </div>
    
    <div class="section">
        <div class="section-title">Subscription Status</div>
        <p><strong>Plan:</strong> {{ $school->plan->name }}</p>
        <p><strong>Expires On:</strong> {{ $school->subscription_ends_at ? $school->subscription_ends_at->format('d M Y') : 'N/A' }}</p>
    </div>

</body>
</html>
