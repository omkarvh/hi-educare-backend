<?php

namespace App\Traits;

use App\Models\School;
use App\Services\Notifications\RenderedTemplate;
use App\Services\Notifications\TemplateRenderer;

/**
 * Mix into a Notification class to let its toMail()/toSms()/toWhatsApp()/toFcm()
 * render from an editable template when one exists, falling back to the existing
 * hardcoded message otherwise.
 *
 * Usage (Phase 2):
 *   class ExamResultNotification ... {
 *       use RendersNotificationTemplates;
 *
 *       protected function notificationTypeName(): string { return 'exam_result'; }
 *       protected function templateData(): array { return ['student_name' => ..., ...]; }
 *
 *       public function toSms($notifiable) {
 *           if ($t = $this->renderTemplate('sms')) {
 *               return ['to' => $phone, 'message' => $t->body,
 *                       'dlt_template_id' => $t->dltTemplateId(), 'school' => $this->school];
 *           }
 *           return [ ...legacy hardcoded... ];
 *       }
 *   }
 *
 * Classes that don't use the trait, or don't yet define templateData(), keep
 * working exactly as before.
 */
trait RendersNotificationTemplates
{
    /**
     * The notification_types.name this class maps to (e.g. 'exam_result').
     */
    abstract protected function notificationTypeName(): string;

    /**
     * Variables available to the template, keyed by name. Override per class.
     *
     * @return array<string, mixed>
     */
    protected function templateData(): array
    {
        return [];
    }

    /**
     * The School this notification belongs to. Most classes already expose
     * $this->school; override if it lives elsewhere.
     */
    protected function templateSchool(): ?School
    {
        return $this->school ?? null;
    }

    /**
     * Per-(channel,language) memo so a single send doesn't resolve+render the
     * same template twice (e.g. toWhatsApp() plus the channel's provider probe).
     *
     * @var array<string, ?RenderedTemplate>
     */
    private array $renderedTemplateCache = [];

    /**
     * Resolve + render the template for the given channel, or null to fall back
     * to the legacy hardcoded message.
     */
    protected function renderTemplate(string $channel, string $language = 'en'): ?RenderedTemplate
    {
        $key = $channel . ':' . $language;

        if (!array_key_exists($key, $this->renderedTemplateCache)) {
            $this->renderedTemplateCache[$key] = app(TemplateRenderer::class)->render(
                $this->templateSchool(),
                $this->notificationTypeName(),
                $channel,
                $this->templateData(),
                $language
            );
        }

        return $this->renderedTemplateCache[$key];
    }

    /**
     * Build a MailMessage from the active EMAIL template, or null so the caller
     * keeps its legacy hardcoded MailMessage. Email templates are editable from
     * the superadmin platform-defaults editor ONLY (the school editor
     * deliberately has no email tab), so wording stays under platform control.
     *
     * The body is plain text: each non-empty line becomes a paragraph in the
     * standard branded mail layout. Call AFTER applySchoolSmtp() so the mailer
     * routing (school SMTP vs platform) is unaffected.
     */
    protected function templatedMailMessage(string $language = 'en'): ?\Illuminate\Notifications\Messages\MailMessage
    {
        $rendered = $this->renderTemplate('email', $language);

        if (!$rendered || trim($rendered->body) === '') {
            return null;
        }

        $mail = new \Illuminate\Notifications\Messages\MailMessage();

        if ($rendered->subject !== null && trim($rendered->subject) !== '') {
            $mail->subject($rendered->subject);
        }

        foreach (preg_split('/\r?\n/', $rendered->body) as $line) {
            $line = trim($line);
            if ($line !== '') {
                $mail->line($line);
            }
        }

        return $mail;
    }

    /**
     * Public hooks so WhatsAppChannel can branch on the resolved template's
     * provider (meta_cloud / 360dialog) and build positional Meta components —
     * without every toWhatsApp() having to thread the RenderedTemplate through.
     */
    public function whatsAppRenderedTemplate(string $language = 'en'): ?RenderedTemplate
    {
        return $this->renderTemplate('whatsapp', $language);
    }

    /**
     * @return array<string, mixed>
     */
    public function whatsAppTemplateData(): array
    {
        return $this->templateData();
    }

    /**
     * Public hook so SmsChannel can read the resolved SMS template's DLT binding
     * (dlt_template_id / dlt_pe_id / sender_id) and forward it to the gateway,
     * without every toSms() having to return those fields explicitly.
     */
    public function smsRenderedTemplate(string $language = 'en'): ?RenderedTemplate
    {
        return $this->renderTemplate('sms', $language);
    }

    /**
     * Platform-ONLY (school_id = NULL) approved templates, used by the Communication
     * Wallet sending path. On the platform path a school's own free-text template
     * must never be used (Meta/DLT require superadmin-approved wording), so these
     * resolve the platform default explicitly by passing a null school.
     */
    public function platformWhatsAppRenderedTemplate(string $language = 'en'): ?RenderedTemplate
    {
        return app(TemplateRenderer::class)->render(
            null,
            $this->notificationTypeName(),
            'whatsapp',
            $this->templateData(),
            $language
        );
    }

    public function platformSmsRenderedTemplate(string $language = 'en'): ?RenderedTemplate
    {
        return app(TemplateRenderer::class)->render(
            null,
            $this->notificationTypeName(),
            'sms',
            $this->templateData(),
            $language
        );
    }
}
