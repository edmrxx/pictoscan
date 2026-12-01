<?php

namespace App\Services\InvoiceScan;

final class ClaudeResult
{
    /**
     * @param  array<string, mixed>  $data  the JSON answer (not trusted yet)
     */
    public function __construct(
        public readonly array $data,
        public readonly ?int $inputTokens,
        public readonly ?int $outputTokens,
        public readonly string $model,
    ) {}
}
