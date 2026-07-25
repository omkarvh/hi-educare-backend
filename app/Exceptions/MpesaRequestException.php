<?php

declare(strict_types=1);

namespace App\Exceptions;

/**
 * Thrown when the M-Pesa STK Push API rejects the request.
 * Carries the Safaricom error code and a user-friendly message.
 */
class MpesaRequestException extends \RuntimeException
{
    protected string $safaricomErrorCode;
    protected string $userMessage;

    /**
     * Known Safaricom STK Push error codes mapped to user-friendly messages.
     */
    private const STK_ERROR_MAP = [
        '1'    => 'Insufficient M-Pesa balance.',
        '1001' => 'Unable to process — you may have another M-Pesa transaction in progress.',
        '1019' => 'Transaction expired. Please try again.',
        '1032' => 'Payment request was cancelled.',
        '1037' => 'M-Pesa service is slow — please try again in a moment.',
        '2001' => 'Wrong M-Pesa PIN entered.',
        '9999' => 'M-Pesa system error. Please try again later.',
    ];

    public function __construct(string $safaricomErrorCode, ?string $safaricomDescription = null, int $code = 0, ?\Throwable $previous = null)
    {
        $this->safaricomErrorCode = $safaricomErrorCode;
        $this->userMessage = self::STK_ERROR_MAP[$safaricomErrorCode]
            ?? $safaricomDescription
            ?? 'M-Pesa payment could not be processed. Please try again.';

        parent::__construct(
            "M-Pesa STK Push rejected: code={$safaricomErrorCode}, desc=" . ($safaricomDescription ?? 'N/A'),
            $code,
            $previous
        );
    }

    public function getSafaricomErrorCode(): string
    {
        return $this->safaricomErrorCode;
    }

    public function getUserMessage(): string
    {
        return $this->userMessage;
    }
}
