@php
    // ---- Branding (with safe fallbacks so this view never breaks) ----
    $brand       = $summaryData['brand'] ?? [];
    $appName     = $brand['app_name']     ?? ($summaryData['school_name'] ?? config('app.name'));
    $logoUrl     = $brand['logo_url']     ?? null;
    $primary     = $brand['primary']      ?? '#1A365D';
    $primaryDark = $brand['primary_dark'] ?? '#12283F';
    $onPrimary   = $brand['on_primary']   ?? '#FFFFFF';
    $accent      = $brand['accent']       ?? '#F37021';

    // ---- Formatting helpers ----
    $cur   = $summaryData['currency_symbol'] ?? '';
    $money = fn ($v) => $cur . number_format((float) $v, 2);

    $cmp   = $summaryData['comparison'] ?? ['delta' => 0, 'trend' => 0, 'prev_revenue' => 0];
    $att   = $summaryData['attendance'] ?? null;
    $dues  = $summaryData['outstanding_dues'] ?? null;

    $trendArrow = $cmp['trend'] > 0 ? '&#9650;' : ($cmp['trend'] < 0 ? '&#9660;' : '&#8212;');
    $trendColor = $cmp['trend'] > 0 ? '#2e7d32' : ($cmp['trend'] < 0 ? '#c62828' : '#8a94a6');
    $netColor   = ($summaryData['net_cash_flow'] ?? 0) >= 0 ? '#2e7d32' : '#c62828';

    // ---- Reusable inline style fragments ----
    $card      = 'background:#ffffff;border:1px solid #e6e9ef;border-radius:8px;';
    $labelTd   = 'font-family:Arial,Helvetica,sans-serif;font-size:11px;letter-spacing:.4px;text-transform:uppercase;color:#8a94a6;padding:14px 16px 2px;';
    $valueTd   = 'font-family:Arial,Helvetica,sans-serif;font-size:20px;font-weight:700;color:#1f2733;padding:0 16px 14px;';
    $th        = 'font-family:Arial,Helvetica,sans-serif;font-size:11px;text-transform:uppercase;letter-spacing:.3px;color:#6b7688;text-align:left;padding:8px 12px;border-bottom:2px solid #e6e9ef;';
    $thR       = str_replace('text-align:left', 'text-align:right', $th);
    $thC       = str_replace('text-align:left', 'text-align:center', $th);
    $td        = 'font-family:Arial,Helvetica,sans-serif;font-size:13px;color:#2b3444;padding:9px 12px;border-bottom:1px solid #eef1f6;';
    $tdR       = str_replace('text-align:left', 'text-align:right', $td) . 'text-align:right;font-family:\'Courier New\',monospace;';
    $tdC       = $td . 'text-align:center;';
    $sectionH  = 'font-family:Arial,Helvetica,sans-serif;font-size:14px;font-weight:700;color:#1f2733;padding:26px 0 10px;';
@endphp
<!-- preheader -->
<div style="display:none;max-height:0;overflow:hidden;opacity:0;">Daily accounts summary for {{ $summaryData['report_date'] }} — Revenue {{ $money($summaryData['total_revenue']) }}, Net {{ $money($summaryData['net_cash_flow']) }}.</div>

<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#f4f5f7;margin:0;padding:0;">
  <tr>
    <td align="center" style="padding:24px 12px;">
      <table role="presentation" width="600" cellpadding="0" cellspacing="0" style="width:600px;max-width:100%;{{ $card }}overflow:hidden;">

        <!-- Header -->
        <tr>
          <td style="background:{{ $primary }};background-image:linear-gradient(135deg,{{ $primary }},{{ $primaryDark }});padding:24px 28px;">
            <table role="presentation" width="100%" cellpadding="0" cellspacing="0">
              <tr>
                <td style="vertical-align:middle;">
                  @if($logoUrl)
                    <img src="{{ $logoUrl }}" alt="{{ $appName }}" height="40" style="height:40px;max-height:40px;display:block;border:0;background:#ffffff;border-radius:6px;padding:4px;">
                  @else
                    <span style="font-family:Arial,Helvetica,sans-serif;font-size:20px;font-weight:700;color:{{ $onPrimary }};">{{ $appName }}</span>
                  @endif
                </td>
                <td align="right" style="vertical-align:middle;font-family:Arial,Helvetica,sans-serif;color:{{ $onPrimary }};opacity:.85;font-size:12px;">
                  {{ $summaryData['report_day'] ?? '' }}<br>{{ $summaryData['report_date'] }}
                </td>
              </tr>
            </table>
            <div style="font-family:Arial,Helvetica,sans-serif;color:{{ $onPrimary }};font-size:22px;font-weight:700;padding-top:18px;">Daily Accounts Summary</div>
            <div style="font-family:Arial,Helvetica,sans-serif;color:{{ $onPrimary }};opacity:.85;font-size:13px;padding-top:4px;">{{ $summaryData['school_name'] }}</div>
          </td>
        </tr>

        <!-- Body -->
        <tr>
          <td style="padding:24px 28px 8px;">

            @unless($summaryData['has_activity'] ?? true)
              <div style="font-family:Arial,Helvetica,sans-serif;font-size:13px;color:#8a5a00;background:#fff8e6;border:1px solid #ffe2a8;border-radius:6px;padding:10px 14px;margin-bottom:18px;">
                No fee collections, income, or expenses were recorded on this day.
              </div>
            @endunless

            <!-- Metric cards -->
            <table role="presentation" width="100%" cellpadding="0" cellspacing="0">
              <tr>
                <td width="33%" style="{{ $card }}" valign="top">
                  <div style="{{ $labelTd }}">Total Revenue</div>
                  <div style="{{ $valueTd }}">{{ $money($summaryData['total_revenue']) }}</div>
                </td>
                <td width="8">&nbsp;</td>
                <td width="33%" style="{{ $card }}" valign="top">
                  <div style="{{ $labelTd }}">Total Expenses</div>
                  <div style="{{ $valueTd }}">{{ $money($summaryData['expenses']['total']) }}</div>
                </td>
                <td width="8">&nbsp;</td>
                <td width="33%" style="{{ $card }}" valign="top">
                  <div style="{{ $labelTd }}">Net Cash Flow</div>
                  <div style="{{ $valueTd }}color:{{ $netColor }};">{{ $money($summaryData['net_cash_flow']) }}</div>
                </td>
              </tr>
            </table>

            <!-- Context strip -->
            <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="margin-top:14px;">
              <tr>
                <td style="font-family:Arial,Helvetica,sans-serif;font-size:12px;color:#6b7688;padding:10px 14px;background:#f7f9fc;border-radius:6px;">
                  <span style="color:{{ $trendColor }};font-weight:700;">{!! $trendArrow !!} {{ $money(abs($cmp['delta'])) }}</span>
                  vs. previous day ({{ $money($cmp['prev_revenue']) }})
                  @isset($summaryData['month_to_date'])
                    &nbsp;&middot;&nbsp; <strong style="color:#2b3444;">Month to date:</strong> {{ $money($summaryData['month_to_date']) }}
                  @endisset
                </td>
              </tr>
            </table>

            <!-- Detailed breakdown -->
            <div style="{{ $sectionH }}">Detailed Breakdown</div>
            <table role="presentation" width="100%" cellpadding="0" cellspacing="0">
              <tr>
                <th style="{{ $th }}">Category</th>
                <th style="{{ $thC }}">Transactions</th>
                <th style="{{ $thR }}">Amount</th>
              </tr>
              <tr>
                <td style="{{ $td }}">Fee Collections</td>
                <td style="{{ $tdC }}">{{ $summaryData['fee_collections']['count'] }}</td>
                <td style="{{ $tdR }}">{{ $money($summaryData['fee_collections']['total']) }}</td>
              </tr>
              <tr>
                <td style="{{ $td }}">Other Incomes</td>
                <td style="{{ $tdC }}">{{ $summaryData['incomes']['count'] }}</td>
                <td style="{{ $tdR }}">{{ $money($summaryData['incomes']['total']) }}</td>
              </tr>
              <tr>
                <td style="{{ $td }}border-bottom:none;">Expenses</td>
                <td style="{{ $tdC }}border-bottom:none;">{{ $summaryData['expenses']['count'] }}</td>
                <td style="{{ $tdR }}border-bottom:none;">{{ $money($summaryData['expenses']['total']) }}</td>
              </tr>
            </table>

            @if(!empty($summaryData['payment_modes']))
              <div style="{{ $sectionH }}">Collections by Payment Mode</div>
              <table role="presentation" width="100%" cellpadding="0" cellspacing="0">
                <tr>
                  <th style="{{ $th }}">Mode</th>
                  <th style="{{ $thC }}">Count</th>
                  <th style="{{ $thR }}">Amount</th>
                </tr>
                @foreach($summaryData['payment_modes'] as $pm)
                  <tr>
                    <td style="{{ $td }}">{{ ucfirst($pm['mode']) }}</td>
                    <td style="{{ $tdC }}">{{ $pm['count'] }}</td>
                    <td style="{{ $tdR }}">{{ $money($pm['total']) }}</td>
                  </tr>
                @endforeach
              </table>
            @endif

            @if(!empty($summaryData['top_expenses']))
              <div style="{{ $sectionH }}">Top Expenses</div>
              <table role="presentation" width="100%" cellpadding="0" cellspacing="0">
                <tr>
                  <th style="{{ $th }}">Expense</th>
                  <th style="{{ $thR }}">Amount</th>
                </tr>
                @foreach($summaryData['top_expenses'] as $ex)
                  <tr>
                    <td style="{{ $td }}">{{ $ex['name'] }}</td>
                    <td style="{{ $tdR }}">{{ $money($ex['amount']) }}</td>
                  </tr>
                @endforeach
              </table>
            @endif

            @if($att && ($att['total'] ?? 0) > 0)
              <div style="{{ $sectionH }}">Student Attendance</div>
              <table role="presentation" width="100%" cellpadding="0" cellspacing="0">
                <tr>
                  <th style="{{ $thC }}">Present</th>
                  <th style="{{ $thC }}">Absent</th>
                  <th style="{{ $thC }}">Late</th>
                  <th style="{{ $thC }}">Half Day</th>
                  <th style="{{ $thC }}">Total</th>
                  <th style="{{ $thC }}">% Present</th>
                </tr>
                <tr>
                  <td style="{{ $tdC }}">{{ $att['present'] }}</td>
                  <td style="{{ $tdC }}">{{ $att['absent'] }}</td>
                  <td style="{{ $tdC }}">{{ $att['late'] }}</td>
                  <td style="{{ $tdC }}">{{ $att['half_day'] }}</td>
                  <td style="{{ $tdC }}">{{ $att['total'] }}</td>
                  <td style="{{ $tdC }}color:{{ $primary }};font-weight:700;">{{ $att['percentage'] }}%</td>
                </tr>
              </table>
            @endif

            @if($dues && ($dues['total'] ?? 0) > 0)
              <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="margin-top:22px;">
                <tr>
                  <td style="border-left:4px solid {{ $accent }};background:#fdf6f0;border-radius:4px;padding:12px 16px;font-family:Arial,Helvetica,sans-serif;font-size:13px;color:#6b4a2b;">
                    <strong style="color:#3a2a19;">Outstanding Fee Dues:</strong> {{ $money($dues['total']) }} across {{ $dues['students'] }} student(s).
                  </td>
                </tr>
              </table>
            @endif

            <!-- CTA -->
            <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="margin:28px 0 8px;">
              <tr>
                <td align="center">
                  <a href="{{ rtrim(config('app.url'), '/') }}/login" style="display:inline-block;background:{{ $primary }};color:{{ $onPrimary }};font-family:Arial,Helvetica,sans-serif;font-size:13px;font-weight:700;text-decoration:none;padding:11px 26px;border-radius:6px;">View Full Reports</a>
                </td>
              </tr>
            </table>

          </td>
        </tr>

        <!-- Footer -->
        <tr>
          <td style="padding:18px 28px 26px;border-top:1px solid #eef1f6;">
            <div style="font-family:Arial,Helvetica,sans-serif;font-size:12px;color:#9aa3b2;text-align:center;">
              This is an automated daily summary from {{ $appName }}.<br>
              &copy; {{ date('Y') }} {{ $summaryData['school_name'] }}. All rights reserved.
            </div>
          </td>
        </tr>

      </table>
    </td>
  </tr>
</table>
