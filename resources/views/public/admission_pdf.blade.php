<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Admission Form #{{ $enquiry->id }}</title>
    <style>
        body { font-family: sans-serif; font-size: 14px; color: #333; }
        .header { text-align: center; border-bottom: 2px solid #444; padding-bottom: 10px; margin-bottom: 20px; }
        .logo { max-height: 80px; margin-bottom: 10px; }
        .school-name { font-size: 24px; font-weight: bold; margin: 0; }
        .school-address { font-size: 12px; color: #666; margin-top: 5px; }
        
        .section-title { 
            background-color: #f0f0f0; 
            padding: 8px; 
            font-weight: bold; 
            border-left: 4px solid #444; 
            margin-top: 20px; 
            margin-bottom: 10px; 
            text-transform: uppercase;
            font-size: 12px;
        }
        
        table { width: 100%; border-collapse: collapse; margin-bottom: 10px; }
        td { padding: 8px; vertical-align: top; border-bottom: 1px solid #eee; }
        .label { width: 35%; font-weight: bold; color: #555; }
        .value { width: 65%; }
        
        .footer { 
            position: fixed; 
            bottom: 0; 
            left: 0; 
            right: 0; 
            text-align: center; 
            font-size: 10px; 
            color: #aaa; 
            border-top: 1px solid #eee; 
            padding-top: 10px; 
        }
        .status-badge {
            padding: 4px 8px; background: #eee; border-radius: 4px; font-size: 10px;
        }
    </style>
</head>
<body>

    <div class="header">
        @if($school->logo)
            <img src="{{ public_path('storage/'.$school->logo) }}" class="logo">
        @endif
        <h1 class="school-name">{{ $school->name }}</h1>
        <div class="school-address">
            {{ $school->address }} | {{ $school->phone }} | {{ $school->email }}
        </div>
    </div>

    <div style="text-align: right; margin-bottom: 10px;">
        <strong>Date:</strong> {{ $enquiry->created_at->format('d M, Y') }} <br>
        <strong>Ref No:</strong> #{{ $enquiry->id }}
    </div>

    <div class="section-title">Student Information</div>
    <table>
        <tr>
            <td class="label">Student Name:</td>
            <td class="value">{{ $enquiry->student_name }}</td>
        </tr>
        <tr>
            <td class="label">@term('class') Applied For:</td>
            <td class="value">{{ $enquiry->class_name }}</td>
        </tr>
        <tr>
            <td class="label">Guardian Name:</td>
            <td class="value">{{ $enquiry->parent_name }}</td>
        </tr>
        <tr>
            <td class="label">Contact Number:</td>
            <td class="value">{{ $enquiry->phone }}</td>
        </tr>
        <tr>
            <td class="label">Email:</td>
            <td class="value">{{ $enquiry->email ?? 'N/A' }}</td>
        </tr>
        <tr>
            <td class="label">Address / Notes:</td>
            <td class="value">{{ $enquiry->notes ?? 'N/A' }}</td>
        </tr>
    </table>

    @if(!empty($enquiry->custom_values))
    <div class="section-title">Additional Details</div>
    <table>
        @foreach($enquiry->custom_values as $key => $value)
        <tr>
            <td class="label">{{ ucwords(str_replace('_', ' ', $key)) }}:</td>
            <td class="value">
                @if(is_string($value) && Str::startsWith($value, 'admission_documents/'))
                    [Attached Document]
                @else
                    {{ is_array($value) ? implode(', ', $value) : $value }}
                @endif
            </td>
        </tr>
        @endforeach
    </table>
    @endif

    @if($school->admission_fee_enabled)
    <div class="section-title">Payment Details</div>
    <table>
        <tr>
            <td class="label">Amount Paid:</td>
            <td class="value">{{ $school->currency_symbol }}{{ $enquiry->admission_fee }}</td>
        </tr>
        <tr>
            <td class="label">Transaction ID:</td>
            <td class="value">{{ $enquiry->transaction_id }}</td>
        </tr>
        <tr>
            <td class="label">Payment Status:</td>
            <td class="value">
                <span class="status-badge">{{ $enquiry->payment_status }}</span>
            </td>
        </tr>
    </table>
    @endif

    <div class="footer">
        Generated automatically by School Management System on {{ date('d M Y h:i A') }}
    </div>

</body>
</html>