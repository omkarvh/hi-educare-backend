<?php

namespace App\Services\Notifications;

use App\Models\NotificationTemplate;
use App\Models\School;
use Illuminate\Support\Facades\Log;

/**
 * Resolves and renders editable notification templates.
 *
 * Resolution order for a (school, type, channel, language):
 *   1. school-owned active template
 *   2. platform-default active template (school_id = NULL)
 *   3. null  → caller falls back to its legacy hardcoded message
 *
 * Rendering is plain {{variable}} substitution. Unknown placeholders resolve to
 * an empty string (logged at debug) so a misconfigured template can never throw.
 *
 * See docs/notification-templates-plan.md.
 */
class TemplateRenderer
{
    /** Request-scoped memo: "schoolId|typeName|channel|lang" => NotificationTemplate|false */
    private array $resolveCache = [];

    /**
     * High-level helper: resolve the template and render it in one call.
     *
     * @param  array<string, mixed>  $data  variables from the notification's templateData()
     * @return RenderedTemplate|null  null when no active template exists (use legacy fallback)
     */
    public function render(
        ?School $school,
        string $typeName,
        string $channel,
        array $data,
        string $language = 'en'
    ): ?RenderedTemplate {
        $template = $this->resolve($school, $typeName, $channel, $language);

        if (!$template) {
            return null;
        }

        return new RenderedTemplate(
            template: $template,
            channel:  $channel,
            subject:  $template->subject !== null ? $this->substitute($template->subject, $data) : null,
            body:     $this->substitute((string) $template->body, $data),
        );
    }

    /**
     * Resolve the active template (school override → platform default → null).
     */
    public function resolve(
        ?School $school,
        string $typeName,
        string $channel,
        string $language = 'en'
    ): ?NotificationTemplate {
        $schoolId = $school?->id;
        $cacheKey = ($schoolId ?? 'null') . "|{$typeName}|{$channel}|{$language}";

        if (array_key_exists($cacheKey, $this->resolveCache)) {
            return $this->resolveCache[$cacheKey] ?: null;
        }

        $typeId = \App\Models\NotificationType::where('name', $typeName)->value('id');

        if (!$typeId) {
            $this->resolveCache[$cacheKey] = false;
            return null;
        }

        // Candidate owners in priority order: this school, then platform default.
        $ownerIds = $schoolId !== null ? [$schoolId, null] : [null];

        foreach ($ownerIds as $ownerId) {
            $query = NotificationTemplate::query()
                ->where('notification_type_id', $typeId)
                ->where('channel', $channel)
                ->where('language', $language)
                ->where('is_active', true);

            $ownerId === null
                ? $query->whereNull('school_id')
                : $query->where('school_id', $ownerId);

            $template = $query->first();

            if ($template) {
                $this->resolveCache[$cacheKey] = $template;
                return $template;
            }
        }

        $this->resolveCache[$cacheKey] = false;
        return null;
    }

    /**
     * Replace {{ variable }} placeholders (whitespace-tolerant) with data values.
     *
     * @param  array<string, mixed>  $data
     */
    public function substitute(string $template, array $data): string
    {
        return preg_replace_callback(
            '/\{\{\s*([a-zA-Z0-9_]+)\s*\}\}/',
            function (array $m) use ($data, $template) {
                $key = $m[1];
                if (!array_key_exists($key, $data)) {
                    Log::debug('[TemplateRenderer] unknown placeholder', ['var' => $key]);
                    return '';
                }
                return (string) $data[$key];
            },
            $template
        ) ?? $template;
    }
}
