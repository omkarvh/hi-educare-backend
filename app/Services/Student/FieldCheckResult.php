<?php

namespace App\Services\Student;

use Illuminate\Contracts\Support\Arrayable;

/**
 * The verdict on a single admission-form field.
 *
 * One shape for every field so the form's JS has exactly one contract to render:
 *
 *   ok    — nothing to say (also the answer for an empty value; "required" is
 *           the validator's job, not this checker's).
 *   taken — the submit WILL be rejected. Blocks.
 *   warn  — legal but probably a mistake (duplicate roll number, a child who
 *           looks already admitted). Advisory only.
 *   info  — useful discovery, no problem (this phone already has a parent
 *           account, so the admission can be linked as a sibling).
 *
 * @see \App\Services\Student\AdmissionFieldChecker
 * @see backend-web/docs/admission-form-live-validation-plan.md §2.2
 */
class FieldCheckResult implements Arrayable
{
    public function __construct(
        public readonly string $status,
        public readonly ?string $message = null,
        /** @var array{label: string, value: string}|null */
        public readonly ?array $suggestion = null,
        /** @var array<string, mixed>|null */
        public readonly ?array $action = null,
        /** @var array<string, mixed> */
        public readonly array $meta = [],
    ) {
    }

    public static function ok(): self
    {
        return new self('ok');
    }

    public static function taken(string $message, ?array $suggestion = null, ?array $action = null): self
    {
        return new self('taken', $message, $suggestion, $action);
    }

    public static function warn(string $message, ?array $suggestion = null, ?array $action = null): self
    {
        return new self('warn', $message, $suggestion, $action);
    }

    public static function info(string $message, ?array $action = null, array $meta = []): self
    {
        return new self('info', $message, null, $action, $meta);
    }

    /** Would this verdict make the form submit fail? */
    public function blocks(): bool
    {
        return $this->status === 'taken';
    }

    public function toArray(): array
    {
        return [
            'status'     => $this->status,
            'message'    => $this->message,
            'suggestion' => $this->suggestion,
            'action'     => $this->action,
            'meta'       => $this->meta,
        ];
    }
}
