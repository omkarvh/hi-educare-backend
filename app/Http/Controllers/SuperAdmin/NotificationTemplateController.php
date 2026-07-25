<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Models\NotificationTemplate;
use App\Models\NotificationType;
use App\Support\Notifications\TemplateVariables;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class NotificationTemplateController extends Controller
{
    /**
     * Email is editable HERE ONLY (platform defaults) — deliberately not exposed
     * in the school-side editor, so email wording stays under superadmin control.
     */
    private const CHANNELS = ['email', 'sms', 'whatsapp', 'push'];

    public function edit(NotificationType $type): JsonResponse
    {
        if (!TemplateVariables::isRegistered($type->name)) {
            return response()->json([
                'status'  => 'error',
                'message' => 'This notification is not customizable yet.',
            ], 422);
        }

        $channels = [];

        foreach (self::CHANNELS as $channel) {
            $effective = $this->platformTemplate($type->id, $channel);

            $channels[$channel] = [
                'owned'                  => (bool) $effective,
                'is_active'              => $effective ? (bool) $effective->is_active : false,
                'subject'                => $effective->subject ?? '',
                'body'                   => $effective->body ?? '',
                'provider'               => $effective->provider ?? null,
                'meta_template_name'     => $effective->meta_template_name ?? '',
                'meta_template_language' => $effective->meta_template_language ?? '',
                'meta_components'        => ($effective?->meta_components)
                    ? json_encode($effective->meta_components, JSON_PRETTY_PRINT)
                    : '',
                'dlt_template_id'        => $effective->dlt_template_id ?? '',
            ];
        }

        $variables = [];
        foreach (TemplateVariables::for($type->name) as $name => $meta) {
            $variables[] = ['name' => $name, 'label' => $meta['label'], 'sample' => $meta['sample']];
        }

        return response()->json([
            'status'    => 'success',
            'type'      => [
                'id'    => $type->id,
                'name'  => $type->name,
                'label' => ucwords(str_replace('_', ' ', $type->name)),
            ],
            'variables' => $variables,
            'sample'    => TemplateVariables::sampleData($type->name),
            'channels'  => $channels,
        ]);
    }

    public function update(Request $request, NotificationType $type): JsonResponse
    {
        if (!TemplateVariables::isRegistered($type->name)) {
            return response()->json([
                'status'  => 'error',
                'message' => 'This notification is not customizable yet.',
            ], 422);
        }

        $allowed = TemplateVariables::names($type->name);
        $payload = $request->input('channels', []);

        if (!is_array($payload)) {
            return response()->json(['status' => 'error', 'message' => 'Invalid payload.'], 422);
        }

        $errors = [];
        foreach ($payload as $channel => $content) {
            if (!in_array($channel, self::CHANNELS, true) || !is_array($content)) {
                continue;
            }

            $text = (string) ($content['subject'] ?? '') . ' ' . (string) ($content['body'] ?? '');
            foreach ($this->extractPlaceholders($text) as $placeholder) {
                if (!in_array($placeholder, $allowed, true)) {
                    $errors[] = "Unknown variable {{{$placeholder}}} in the {$channel} message.";
                }
            }

            if ($channel === 'whatsapp' && !empty($content['meta_components'])) {
                json_decode((string) $content['meta_components'], true);
                if (json_last_error() !== JSON_ERROR_NONE) {
                    $errors[] = 'WhatsApp Meta components must be valid JSON.';
                }
            }
        }

        if ($errors) {
            return response()->json([
                'status'  => 'error',
                'message' => implode(' ', array_unique($errors)),
            ], 422);
        }

        try {
            DB::beginTransaction();

            foreach ($payload as $channel => $content) {
                if (!in_array($channel, self::CHANNELS, true) || !is_array($content)) {
                    continue;
                }

                $body = trim((string) ($content['body'] ?? ''));

                if ($body === '') {
                    NotificationTemplate::whereNull('school_id')
                        ->where('notification_type_id', $type->id)
                        ->where('channel', $channel)
                        ->where('language', 'en')
                        ->delete();
                    continue;
                }

                $attributes = [
                    'subject'    => $content['subject'] ?? null,
                    'body'       => $body,
                    'is_active'  => !empty($content['is_active']),
                    'updated_by' => Auth::id(),
                ];

                if ($channel === 'sms') {
                    $attributes['dlt_template_id'] = $this->nullIfBlank($content['dlt_template_id'] ?? null);
                }

                if ($channel === 'whatsapp') {
                    $attributes['provider']               = $this->nullIfBlank($content['provider'] ?? null);
                    $attributes['meta_template_name']     = $this->nullIfBlank($content['meta_template_name'] ?? null);
                    $attributes['meta_template_language'] = $this->nullIfBlank($content['meta_template_language'] ?? null);

                    $components = $content['meta_components'] ?? null;
                    $attributes['meta_components'] = !empty($components)
                        ? json_decode((string) $components, true)
                        : null;
                }

                NotificationTemplate::updateOrCreate(
                    [
                        'school_id'            => null,
                        'notification_type_id' => $type->id,
                        'channel'              => $channel,
                        'language'             => 'en',
                    ],
                    $attributes
                );
            }

            DB::commit();
            return response()->json(['status' => 'success', 'message' => 'Platform default templates saved successfully.']);

        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Failed to save platform default templates: ' . $e->getMessage());
            return response()->json([
                'status'  => 'error',
                'message' => 'An unexpected error occurred while saving templates. Please try again later.'
            ], 500);
        }
    }

    private function platformTemplate(int $typeId, string $channel): ?NotificationTemplate
    {
        return NotificationTemplate::whereNull('school_id')
            ->where('notification_type_id', $typeId)
            ->where('channel', $channel)
            ->where('language', 'en')
            ->first();
    }

    private function extractPlaceholders(string $text): array
    {
        preg_match_all('/\{\{\s*([a-zA-Z0-9_]+)\s*\}\}/', $text, $matches);
        return array_values(array_unique($matches[1] ?? []));
    }

    private function nullIfBlank(?string $value): ?string
    {
        $value = $value !== null ? trim($value) : null;
        return $value === '' ? null : $value;
    }
}
