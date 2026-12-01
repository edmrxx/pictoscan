<?php

namespace App\Services\InvoiceScan;

use RuntimeException;

/**
 * A scan error with a short code. The user sees only the friendly message,
 * never a raw API error.
 */
class ScanException extends RuntimeException
{
    /** code => [HTTP status, friendly message] */
    public const ERRORS = [
        'invalid_file' => [422, 'Please use a JPG, PNG or PDF file.'],
        'not_invoice' => [422, 'This does not look like an invoice. Try another photo.'],
        'busy' => [429, 'The AI service is busy. Try again in a minute.'],
        'scan_unavailable' => [503, 'Scan is not available now. Please type the form by hand.'],
        'timeout' => [504, 'The scan took too long. Please try again.'],
        'failed' => [502, 'The scan did not work. Please try again or type the form by hand.'],
    ];

    /**
     * @param  string|null  $detail  Internal reason (API error type and message,
     *                               or stop reason). Shown ONLY by the local
     *                               invoice-scan:try command. Never in the JSON
     *                               response or the log.
     */
    public function __construct(
        public readonly string $errorCode,
        ?string $message = null,
        public readonly ?string $detail = null,
    ) {
        $code = array_key_exists($errorCode, self::ERRORS) ? $errorCode : 'failed';

        parent::__construct($message ?? self::ERRORS[$code][1]);
    }

    public function status(): int
    {
        return (self::ERRORS[$this->errorCode] ?? self::ERRORS['failed'])[0];
    }

    /**
     * @return array{code: string, message: string}
     */
    public function toArray(): array
    {
        return ['code' => $this->errorCode, 'message' => $this->getMessage()];
    }
}
