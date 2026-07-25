<?php

namespace App\Exceptions;

use Exception;

class KnowledgeBaseException extends Exception
{
    protected string $errorCode;
    protected array $context;

    // Error code constants
    const NOT_FOUND      = 'KB_NOT_FOUND';
    const ACCESS_DENIED  = 'KB_ACCESS_DENIED';
    const VALIDATION     = 'KB_VALIDATION';
    const UPLOAD_FAIL    = 'KB_UPLOAD_FAIL';
    const CATEGORY_LIMIT = 'KB_CATEGORY_LIMIT';
    const DUPLICATE_SLUG = 'KB_DUPLICATE_SLUG';

    // User-friendly messages
    const MESSAGES = [
        self::NOT_FOUND      => 'The requested article or category is no longer available.',
        self::ACCESS_DENIED  => 'You do not have access to this content.',
        self::VALIDATION     => 'The provided data is invalid.',
        self::UPLOAD_FAIL    => 'File upload failed. Please try again.',
        self::CATEGORY_LIMIT => 'Maximum number of categories has been reached.',
        self::DUPLICATE_SLUG => 'An article or category with this title already exists.',
    ];

    public function __construct(string $errorCode, ?string $message = null, array $context = [], int $httpCode = 400)
    {
        $this->errorCode = $errorCode;
        $this->context = $context;

        $userMessage = $message ?? (self::MESSAGES[$errorCode] ?? 'An unexpected error occurred.');
        parent::__construct($userMessage, $httpCode);
    }

    public function getErrorCode(): string
    {
        return $this->errorCode;
    }

    public function getContext(): array
    {
        return $this->context;
    }

    /**
     * Render as JSON for API responses.
     */
    public function toApiResponse(): array
    {
        return [
            'success' => false,
            'error' => [
                'code'    => $this->errorCode,
                'message' => $this->getMessage(),
            ],
        ];
    }

    // =========================================================================
    // STATIC FACTORY METHODS
    // =========================================================================

    public static function notFound(string $type = 'article'): self
    {
        return new self(self::NOT_FOUND, "The requested {$type} is no longer available.", [], 404);
    }

    public static function accessDenied(): self
    {
        return new self(self::ACCESS_DENIED, null, [], 403);
    }

    public static function uploadFailed(string $reason = ''): self
    {
        $message = 'File upload failed.';
        if ($reason) {
            $message .= " Reason: {$reason}";
        }
        return new self(self::UPLOAD_FAIL, $message, [], 422);
    }

    public static function duplicateSlug(string $slug): self
    {
        return new self(self::DUPLICATE_SLUG, "An item with slug '{$slug}' already exists.", ['slug' => $slug], 422);
    }
}
