<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Invoice - {{ $sale->invoice_number }}</title>
    <style>
        @page { size: A4; margin: 10mm; }
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: 'Segoe UI', Arial, sans-serif; font-size: 12px; color: #000; background: #fff; }
        .inv-wrapper { max-width: 800px; margin: 0 auto; border: 1px solid #000; }
        
        .header-top { padding: 15px; display: flex; justify-content: space-between; align-items: flex-end; }
        .logo-area { display: flex; flex-direction: column; }
        .logo-area img { max-height: 60px; object-fit: contain; }
        .invoice-title { font-size: 22px; font-weight: bold; letter-spacing: 1px; margin-top: 10px; }
        


        table.inv-table { width: 100%; border-collapse: collapse; }
        table.inv-table td, table.inv-table th { border: 1px solid #000; padding: 6px 8px; vertical-align: top; }
        table.inv-table th { text-align: left; font-weight: bold; }
        
        .label-small { font-size: 9px; color: #444; text-transform: uppercase; margin-bottom: 3px; display: block; }
        .val-bold { font-weight: bold; font-size: 13px; }
        
        .items-table td { border-top: none; border-bottom: none; }
        .items-table tr.items-bottom td { border-bottom: 1px solid #000; }
        .items-table tr.items-total td { border-top: 1px solid #000; border-bottom: 1px solid #000; }
        
        .amount-words { padding: 6px 8px; border-bottom: 1px solid #000; }
        
        @media print { 
            .no-print { display: none !important; } 
            body { -webkit-print-color-adjust: exact; print-color-adjust: exact; }
            .inv-wrapper { border: 1px solid #000 !important; }
            table.inv-table td, table.inv-table th { border: 1px solid #000 !important; }
            table.inv-table { border-collapse: collapse !important; }
            .items-table td { border-top: none !important; border-bottom: none !important; }
            .items-table tr.items-bottom td { border-bottom: 1px solid #000 !important; }
            .items-table tr.items-total td { border-top: 1px solid #000 !important; border-bottom: 1px solid #000 !important; }
            .amount-words { border-bottom: 1px solid #000 !important; }
            .qr-area { border: 1px solid #000 !important; }
        }
    </style>
</head>
<body>
    <div class="no-print" style="text-align:center; padding:15px; background:#f5f5f5; margin-bottom: 20px;">
        <button onclick="window.print()" style="padding:10px 30px; font-size:16px; cursor:pointer; background:#0f172a; color:#fff; border:none; border-radius:5px;">🖨️ Print Invoice</button>
        <a href="{{ route('school.inventory.sales.show', $sale->id) }}" style="padding:10px 20px; font-size:14px; text-decoration:none; color:#333; margin-left:10px;">← Back to Details</a>
    </div>

    @php
        $cur = $school->currency_symbol ?? '₹';
        $vendor = $sale->vendor;
        $onBehalf = $sale->isVendorOnBehalf() && $vendor;

        $orgName = $onBehalf ? $vendor->name : $school->name;
        $orgAddress = $onBehalf ? $vendor->address : $school->address;
        $orgPhone = $onBehalf ? $vendor->phone : $school->phone;
        $orgEmail = $onBehalf ? $vendor->email : $school->email;
        $orgGstin = $onBehalf ? $vendor->gstin : null;

        try { $amountInWords = \App\Services\DueSlipService::numberToWords((float) $sale->net_amount); }
        catch (\Throwable $e) { $amountInWords = null; }
    @endphp

    <div class="inv-wrapper">
        <div class="header-top">
            <div class="logo-area">
                @if(!$onBehalf && $school->logo)
                    <img src="{{ \App\Support\Media::url($school->logo) }}" alt="Logo">
                @endif
                <div class="invoice-title">INVOICE</div>
            </div>
        </div>

        <table class="inv-table" style="border-left: none; border-right: none;">
            <tr>
                <td rowspan="3" style="width: 50%; border-left: none;">
                    <span class="val-bold" style="font-size: 14px;">{{ strtoupper($orgName) }}</span><br>
                    {!! nl2br(e($orgAddress)) !!}<br>
                    @if($orgPhone) Ph: {{ $orgPhone }}<br> @endif
                    @if($orgEmail) Email: {{ $orgEmail }}<br> @endif
                    @if($orgGstin) <br>{{ $school->inventory_tax_id_name ?? 'GSTIN' }}: <b>{{ $orgGstin }}</b> @endif
                </td>
                <td style="width: 25%;">
                    <span class="label-small">Invoice No.</span>
                    <span class="val-bold">{{ $sale->invoice_number }}</span>
                </td>
                <td style="width: 25%; border-right: none;">
                    <span class="label-small">Dated</span>
                    <span class="val-bold">{{ $sale->created_at->format('d-M-y') }}</span>
                </td>
            </tr>
            <tr>
                <td>
                    <span class="label-small">Delivery Note</span>
                    <span class="val-bold">&mdash;</span>
                </td>
                <td style="border-right: none;">
                    <span class="label-small">Mode/Terms of Payment</span>
                    <span class="val-bold">{{ strtoupper($sale->payment_mode) }}</span>
                </td>
            </tr>
            <tr>
                <td>
                    <span class="label-small">Reference No. & Date</span>
                    <span class="val-bold">&mdash;</span>
                </td>
                <td style="border-right: none;">
                    <span class="label-small">Other References</span>
                    <span class="val-bold">&mdash;</span>
                </td>
            </tr>
            <tr>
                <td style="border-left: none;">
                    <span class="label-small">Buyer (Bill To)</span>
                    <span class="val-bold" style="font-size: 13px;">{{ $sale->buyer_label }}</span>
                </td>
                <td colspan="2" style="border-right: none;">
                    <span class="label-small">Terms of Delivery</span>
                    <span style="font-size: 11px;">
                        @if($sale->notes)
                            {{ $sale->notes }}
                        @else
                            Goods once sold cannot be returned without a valid receipt.
                        @endif
                    </span>
                </td>
            </tr>
        </table>

        <table class="inv-table items-table" style="border-top: none; border-left: none; border-right: none;">
            <tr>
                <th style="width: 5%; text-align: center; border-left: none;">Sl<br>No.</th>
                <th style="width: 45%;">Description of Goods</th>
                <th style="width: 10%; text-align: center;">Quantity</th>
                <th style="width: 12%; text-align: right;">Rate</th>
                <th style="width: 13%; text-align: right;">Disc./Tax</th>
                <th style="width: 15%; text-align: right; border-right: none;">Amount</th>
            </tr>
            @php $totalQty = 0; @endphp
            @foreach($sale->items as $i => $line)
            @php $totalQty += $line->quantity; @endphp
            <tr class="{{ $loop->last ? 'items-bottom' : '' }}">
                <td style="text-align: center; border-left: none;">{{ $i + 1 }}</td>
                <td><b>{{ $line->item_name }}</b></td>
                <td style="text-align: center;"><b>{{ $line->quantity }}</b></td>
                <td style="text-align: right;">{{ $cur }}{{ number_format((float) $line->unit_price, 2) }}</td>
                <td style="text-align: right; font-size: 10px;">
                    @if($line->discount > 0) D: -{{ $cur }}{{ number_format((float) $line->discount, 2) }}<br> @endif
                    @if($line->tax_amount > 0) T: +{{ $cur }}{{ number_format((float) $line->tax_amount, 2) }} @endif
                </td>
                <td style="text-align: right; border-right: none;"><b>{{ $cur }}{{ number_format((float) $line->line_total, 2) }}</b></td>
            </tr>
            @endforeach
            <tr class="items-total">
                <td colspan="2" style="text-align: right; font-weight: bold; border-left: none;">Total</td>
                <td style="text-align: center; font-weight: bold;">{{ $totalQty }}</td>
                <td></td>
                <td style="text-align: right; font-size: 10px;">
                    @if($sale->discount_amount > 0) D: -{{ $cur }}{{ number_format((float) $sale->discount_amount, 2) }}<br> @endif
                    @if($sale->tax_amount > 0) T: +{{ $cur }}{{ number_format((float) $sale->tax_amount, 2) }} @endif
                </td>
                <td style="text-align: right; font-weight: bold; border-right: none;">{{ $cur }}{{ number_format((float) $sale->net_amount, 2) }}</td>
            </tr>
        </table>

        <div class="amount-words">
            <span class="label-small">Amount Chargeable (in words)</span>
            <span class="val-bold">{{ $amountInWords ?? '---' }}</span>
        </div>

        <table class="inv-table" style="border: none;">
            <tr>
                <td style="width: 50%; border: none; padding: 15px 8px;">
                    @if($onBehalf)
                        <div style="font-size: 10px; color: #444; margin-bottom: 10px;">
                            This collection is made by <strong>{{ $school->name }}</strong> acting as a collection agent on behalf of <strong>{{ $vendor->name }}</strong>. Goods sold remain the responsibility of the vendor.
                        </div>
                    @endif
                    <span style="font-size: 10px; font-weight: bold;">Declaration:</span><br>
                    <span style="font-size: 10px;">We declare that this invoice shows the actual price of the goods described and that all particulars are true and correct.</span>
                </td>
                <td style="width: 50%; border: none; text-align: right; padding: 15px 8px; vertical-align: bottom;">
                    <div style="margin-bottom: 40px; font-weight: bold; font-size: 11px;">for {{ strtoupper($orgName) }}</div>
                    <span style="border-top: 1px dashed #000; padding-top: 4px; font-size: 10px; display: inline-block; width: 150px; text-align: center;">Authorised Signatory</span>
                </td>
            </tr>
        </table>
        <div style="text-align: center; font-size: 9px; padding: 6px; border-top: 1px solid #000;">
            This is a Computer Generated Invoice and does not require a physical signature.
        </div>
    </div>
</body>
</html>
