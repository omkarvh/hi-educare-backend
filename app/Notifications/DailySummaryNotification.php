<?php

namespace App\Notifications;

use App\Channels\SmsChannel;
use App\Channels\TelegramChannel;
use App\Channels\WhatsAppChannel;
use App\Models\School;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class DailySummaryNotification extends Notification implements ShouldQueue
{
    use Queueable, \App\Traits\AppliesSchoolSmtp;

    protected array $data;
    public School $school;

    /**
     * Create a new notification instance.
     */
    public function __construct(School $school, array $data)
    {
        $this->school = $school;
        $this->data = $data;
    }

    /**
     * Get the notification's delivery channels.
     *
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        $channels = [];
        $selected = $this->school->daily_summary_channels ?? [];

        if (in_array('mail', $selected) && $this->school->canSendEmail()) $channels[] = 'mail';
        if (in_array('sms', $selected) && $this->school->canSendSms()) $channels[] = SmsChannel::class;
        if (in_array('whatsapp', $selected) && $this->school->whatsapp_enabled) $channels[] = WhatsAppChannel::class;
        if ($this->school->telegram_enabled) $channels[] = TelegramChannel::class;

        return $channels;
    }

    /**
     * Get the mail representation of the notification.
     */
    public function toMail(object $notifiable): MailMessage
    {
        // Re-apply school-specific SMTP settings
        $this->applySchoolSmtp($this->school);

        $s = $this->data;
        return (new MailMessage)
            ->subject("Daily Summary Report: {$this->school->name} ({$s['report_date']})")
            ->greeting("Hello Admin,")
            ->line("Here is your school's daily operational and financial summary for **{$s['report_date']}**.")
            ->line("**Attendance Overview:**")
            ->line("- Present: {$s['attendance']['present']}")
            ->line("- Absent: {$s['attendance']['absent']}")
            ->line("- Late: {$s['attendance']['late']}")
            ->line("**Financial Summary:**")
            ->line("- Fee Collections: {$s['currency_symbol']} " . number_format($s['fee_collections']['total'], 2))
            ->line("- Other Incomes: {$s['currency_symbol']} " . number_format($s['incomes']['total'], 2))
            ->line("- Total Expenses: {$s['currency_symbol']} " . number_format($s['expenses']['total'], 2))
            ->line("**Net Cash Flow: {$s['currency_symbol']} " . number_format($s['net_cash_flow'], 2) . "**")
            ->action('View Full Reports', url('/school/dashboard'))
            ->line('Thank you for using our system!');
    }

    /**
     * Get the SMS representation.
     */
    public function toSms($notifiable)
    {
        $s = $this->data;
        $message = "Daily Summary [{$s['report_date']}]:\n" .
            "Attendance: P:{$s['attendance']['present']}, A:{$s['attendance']['absent']}, L:{$s['attendance']['late']}\n" .
            "Fees: {$s['currency_symbol']}" . number_format($s['fee_collections']['total']) . "\n" .
            "Expenses: {$s['currency_symbol']}" . number_format($s['expenses']['total']) . "\n" .
            "Net: {$s['currency_symbol']}" . number_format($s['net_cash_flow']);

        return [
            'to' => $this->school->phone,
            'message' => $message,
        ];
    }

    /**
     * Get the WhatsApp representation.
     */
    public function toWhatsApp($notifiable)
    {
        $s = $this->data;
        $message = "*Daily Summary - {$this->school->name}*\n" .
            "*Date:* {$s['report_date']}\n\n" .
            "*Attendance:*\n" .
            "✅ Present: {$s['attendance']['present']}\n" .
            "❌ Absent: {$s['attendance']['absent']}\n" .
            "⏰ Late: {$s['attendance']['late']}\n\n" .
            "*Financials:*\n" .
            "💰 Fees: {$s['currency_symbol']}" . number_format($s['fee_collections']['total'], 2) . "\n" .
            "📈 Income: {$s['currency_symbol']}" . number_format($s['incomes']['total'], 2) . "\n" .
            "📉 Expense: {$s['currency_symbol']}" . number_format($s['expenses']['total'], 2) . "\n\n" .
            "*Net Cash Flow: {$s['currency_symbol']}" . number_format($s['net_cash_flow'], 2) . "*";

        return [
            'to' => $this->school->phone,
            'message' => $message,
            'school' => $this->school
        ];
    }

    /**
     * Telegram representation of the daily summary.
     */
    public function toTelegram($notifiable): string
    {
        $s = $this->data;
        $sym = $s['currency_symbol'];

        return "📊 <b>Daily Summary — {$this->school->name}</b>\n"
            . "📅 {$s['report_date']}\n\n"
            . "<b>Attendance:</b>\n"
            . "✅ Present: {$s['attendance']['present']}\n"
            . "❌ Absent: {$s['attendance']['absent']}\n"
            . "⏰ Late: {$s['attendance']['late']}\n\n"
            . "<b>Financials:</b>\n"
            . "💰 Fees: {$sym}" . number_format($s['fee_collections']['total'], 2) . " ({$s['fee_collections']['count']} txns)\n"
            . "📈 Income: {$sym}" . number_format($s['incomes']['total'], 2) . "\n"
            . "📉 Expense: {$sym}" . number_format($s['expenses']['total'], 2) . "\n\n"
            . "<b>Net Cash Flow: {$sym}" . number_format($s['net_cash_flow'], 2) . "</b>";
    }
}
