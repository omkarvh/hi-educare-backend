<x-mail::message>
# Daily Backup & Financial Summary

Hello {{ $school->name }},

Your daily data backup has been successfully created. You can download it using the link below. The link is valid for 24 hours.

<x-mail::button :url="$downloadUrl">
Download Backup
</x-mail::button>

---

{{-- +++ UPDATE THE HEADING +++ --}}
## Today's Financial Summary (as of {{ now()->format('h:i A') }})

Here is the summary of financial activities for **{{ $summaryData['report_date'] }}**.

<x-mail::table>
| Item                  | Count | Amount ({{ $summaryData['currency_symbol'] }}) |
| :-------------------- | :---: | ----------------: |
| **Fees Collected**    | {{ $summaryData['fee_collections']['count'] }} | {{ number_format($summaryData['fee_collections']['total'], 2) }} |
| **Other Incomes**     | {{ $summaryData['incomes']['count'] }} | {{ number_format($summaryData['incomes']['total'], 2) }} |
| **Total Revenue**     | -     | **{{ number_format($summaryData['total_revenue'], 2) }}** |
| **Expenses**          | {{ $summaryData['expenses']['count'] }} | {{ number_format($summaryData['expenses']['total'], 2) }} |
| **Net Cash Flow**     | -     | **{{ number_format($summaryData['net_cash_flow'], 2) }}** |
</x-mail::table>

If you have any questions, please contact support.

Thanks,<br>
{{ config('app.name') }}
</x-mail::message>