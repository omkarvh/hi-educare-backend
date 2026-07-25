<!DOCTYPE html>
<html>

<head>
    <meta charset="utf-8">
    <title>Invoice #{{ $order->id }}</title>
    <style>
        body {
            font-family: 'Helvetica Neue', 'Helvetica', Helvetica, Arial, sans-serif;
            color: #555;
            font-size: 14px;
            line-height: 24px;
        }

        .invoice-box {
            max-width: 800px;
            margin: auto;
            padding: 30px;
            border: 1px solid #eee;
            box-shadow: 0 0 10px rgba(0, 0, 0, .15);
        }

        .invoice-box table {
            width: 100%;
            line-height: inherit;
            text-align: left;
        }

        .invoice-box table td {
            padding: 5px;
            vertical-align: top;
        }

        .invoice-box table tr td:nth-child(2) {
            text-align: right;
        }

        .top-title {
            font-size: 45px;
            line-height: 45px;
            color: #333;
        }

        .information-table td {
            padding-bottom: 40px;
        }

        .heading td {
            background: #eee;
            border-bottom: 1px solid #ddd;
            font-weight: bold;
        }

        .item td {
            border-bottom: 1px solid #eee;
        }

        .item.last td {
            border-bottom: none;
        }

        .total td:nth-child(2) {
            border-top: 2px solid #eee;
            font-weight: bold;
        }

        .logo {
            max-width: 200px;
            max-height: 100px;
        }
    </style>
</head>

<body>
    <div class="invoice-box">
        <table cellpadding="0" cellspacing="0">
            <tr class="top">
                <td colspan="2">
                    <table>
                        <tr>
                            <td class="title">
                                @if(isset($settings['app_logo']) && file_exists(public_path('storage/' . $settings['app_logo'])))
                                <img src="{{ public_path('storage/' . $settings['app_logo']) }}" class="logo" alt="Logo">
                                @else
                                <h1 style="margin: 0;">{{ $settings['app_name'] ?? 'Company Name' }}</h1>
                                @endif
                            </td>
                            <td>
                                <strong>Invoice #:</strong> {{ $order->id }}<br>
                                <strong>Date:</strong> {{ $order->created_at->format('M d, Y') }}<br>
                                <strong>Status:</strong> <span style="color: {{ $order->status == 'paid' ? 'green' : 'red' }}">{{ ucfirst($order->status) }}</span>
                            </td>
                        </tr>
                    </table>
                </td>
            </tr>
            <tr class="information">
                <td colspan="2">
                    <table class="information-table">
                        <tr>
                            <td>
                                <strong>Billed To:</strong><br>
                                {{ $order->school->name ?? 'School Name' }}<br>
                                {{ $order->school->address ?? '' }}<br>
                                {{ $order->school->email ?? '' }}<br>
                                {{ $order->school->phone ?? '' }}
                            </td>
                            <td>
                                <strong>From:</strong><br>
                                {{ $settings['app_name'] ?? 'Company Name' }}<br>
                                {{ $settings['app_address'] ?? '' }}<br>
                                {{ $settings['app_email'] ?? '' }}<br>
                                {{ $settings['app_phone'] ?? '' }}
                            </td>
                        </tr>
                    </table>
                </td>
            </tr>
            <tr class="heading">
                <td>Description</td>
                <td>Amount</td>
            </tr>
            <tr class="item">
                <td>
                    <strong>Plan:</strong> {{ $order->plan->name ?? 'Subscription Plan' }}<br>
                    <small>Billing Cycle: {{ ucfirst($order->billing_cycle ?? 'Monthly') }}</small><br>
                    <small>Payment Method: {{ $order->gateway_name ?? 'Online' }}</small>
                    @if($order->provider_payment_id)
                    <br><small>Ref ID: {{ $order->provider_payment_id }}</small>
                    @endif
                </td>
                <td>
                    {{ $order->currency }} {{ number_format($order->amount, 2) }}
                </td>
            </tr>
            <tr class="total">
                <td></td>
                <td>
                    Total: {{ $order->currency }} {{ number_format($order->amount, 2) }}
                </td>
            </tr>
        </table>

        <br>
        <p style="text-align: center; font-size: 12px; color: #777;">
            Thank you for your business!
        </p>
    </div>
</body>

</html>