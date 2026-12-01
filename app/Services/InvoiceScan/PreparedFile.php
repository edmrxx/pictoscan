<?php

namespace App\Services\InvoiceScan;

/**
 * A file that is ready for the API. path is null when it was not stored
 * (invoice-scan:try).
 */
final class PreparedFile
{
    public function __construct(
        public readonly string $contents,
        public readonly string $mime,
        public readonly string $originalName,
        public readonly ?string $disk = null,
        public readonly ?string $path = null,
    ) {}

    public function size(): int
    {
        return strlen($this->contents);
    }

    public function base64(): string
    {
        return base64_encode($this->contents);
    }

    public function isPdf(): bool
    {
        return $this->mime === 'application/pdf';
    }
}
