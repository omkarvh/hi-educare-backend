<?php

namespace App\Services\Notifications;

use App\Models\NotificationTemplate;

/**
 * Immutable result of resolving + rendering a NotificationTemplate against a set
 * of runtime variables. Returned by TemplateRenderer; consumed by a notification
 * class's toMail()/toSms()/toWhatsApp()/toFcm() when a template exists.
 */
class RenderedTemplate
{
    public function __construct(
        public readonly NotificationTemplate $template,
        public readonly string $channel,
        public readonly ?string $subject,
        public readonly string $body,
    ) {
    }

    public function provider(): ?string
    {
        return $this->template->provider;
    }

    public function dltTemplateId(): string
    {
        return (string) ($this->template->dlt_template_id ?? '');
    }

    public function isMetaTemplate(): bool
    {
        return in_array($this->template->provider, ['meta_cloud', '360dialog'], true)
            && !empty($this->template->meta_template_name);
    }

    /**
     * Build the positional parameter list Meta/360dialog expects, ordered by the
     * template's meta_components map. Used by the WhatsApp gateway in Phase 4.
     *
     * meta_components shape: { "body": ["student_name", "exam"], "header": [...] }
     *
     * @param  array<string, mixed>  $data
     * @return array<string, list<string>>  component => ordered string values
     */
    public function metaComponentValues(array $data): array
    {
        $components = $this->template->meta_components ?? [];
        $out = [];

        foreach ($components as $component => $vars) {
            if (!is_array($vars)) {
                continue;
            }
            $out[$component] = array_map(
                static fn ($name) => (string) ($data[$name] ?? ''),
                $vars
            );
        }

        return $out;
    }
}
