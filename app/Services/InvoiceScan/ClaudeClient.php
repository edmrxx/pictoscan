<?php

namespace App\Services\InvoiceScan;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Calls the Claude Messages API with the Laravel Http client (no SDK).
 *
 * The answer is forced into a JSON schema with structured outputs
 * (output_config.format). Note: forced tool_choice is not used because
 * current models (for example claude-sonnet-5-5) reject it.
 *
 * Logs only: scan id, HTTP status, error code, duration. Never the key,
 * the image data or the response body.
 */
class ClaudeClient
{
    public static function configured(): bool
    {
        $key = config('invoice_scan.api_key');

        return is_string($key) && trim($key) !== '';
    }

    /**
     * @param  array<string, mixed>  $schema
     *
     * @throws ScanException
     */
    public function extract(PreparedFile $file, string $system, array $schema, ?int $scanId = null): ClaudeResult
    {
        if (! self::configured()) {
            $this->log($scanId, null, 'scan_unavailable', 0);

            throw new ScanException('scan_unavailable');
        }

        $model = (string) config('invoice_scan.model');
        $started = hrtime(true);

        try {
            $response = Http::withHeaders([
                'x-api-key' => (string) config('invoice_scan.api_key'),
                'anthropic-version' => (string) config('invoice_scan.api_version'),
            ])
                ->acceptJson()
                ->asJson()
                ->timeout((int) config('invoice_scan.timeout_seconds'))
                ->retry(2, 1000, function (Throwable $e) {
                    // Retry ONCE, only for timeouts, 429, 529 and 5xx.
                    if ($e instanceof ConnectionException) {
                        return true;
                    }

                    return $e instanceof RequestException
                        && ($e->response->status() === 429 || $e->response->serverError());
                }, throw: false)
                ->post((string) config('invoice_scan.api_url'), $this->body($file, $system, $schema, $model));
        } catch (ConnectionException $e) {
            $code = self::isTimeout($e) ? 'timeout' : 'failed';
            $this->log($scanId, null, $code, $started);

            throw new ScanException($code);
        }

        $status = $response->status();

        if (! $response->successful()) {
            $code = match (true) {
                in_array($status, [401, 403, 404], true) => 'scan_unavailable',
                $status === 429, $status === 529 => 'busy',
                $status === 413 => 'invalid_file',
                default => 'failed',
            };

            $this->log($scanId, $status, $code, $started, $status === 404 ? 'Check ANTHROPIC_MODEL in .env.' : null);

            throw new ScanException($code, null, $this->errorDetail($response));
        }

        $data = $this->readAnswer($response);

        if (is_string($data)) {
            $this->log($scanId, $status, 'failed', $started);

            throw new ScanException('failed', null, $data);
        }

        $this->log($scanId, $status, null, $started);

        $usage = $response->json('usage');

        return new ClaudeResult(
            $data,
            is_numeric($usage['input_tokens'] ?? null) ? (int) $usage['input_tokens'] : null,
            is_numeric($usage['output_tokens'] ?? null) ? (int) $usage['output_tokens'] : null,
            is_string($response->json('model')) ? $response->json('model') : $model,
        );
    }

    /**
     * @param  array<string, mixed>  $schema
     * @return array<string, mixed>
     */
    public function body(PreparedFile $file, string $system, array $schema, string $model): array
    {
        $source = [
            'type' => 'base64',
            'media_type' => $file->mime,
            'data' => $file->base64(),
        ];

        return [
            'model' => $model,
            'max_tokens' => (int) config('invoice_scan.max_tokens'),
            'system' => $system,
            'output_config' => [
                'effort' => (string) config('invoice_scan.effort'),
                'format' => [
                    'type' => 'json_schema',
                    'schema' => $schema,
                ],
            ],
            'messages' => [[
                'role' => 'user',
                'content' => [
                    ['type' => $file->isPdf() ? 'document' : 'image', 'source' => $source],
                    ['type' => 'text', 'text' => 'Read this invoice.'],
                ],
            ]],
        ];
    }

    /**
     * The JSON answer is in the first "text" block. A cut-off or refused
     * answer is not used.
     *
     * @return array<string, mixed>|string the answer, or the reason it cannot be used
     */
    private function readAnswer(Response $response): array|string
    {
        $stop = $response->json('stop_reason');

        if ($stop !== 'end_turn') {
            return 'stop_reason: '.(is_string($stop) ? $stop : 'missing');
        }

        foreach ((array) $response->json('content') as $block) {
            if (is_array($block) && ($block['type'] ?? null) === 'text' && is_string($block['text'] ?? null)) {
                $decoded = json_decode($block['text'], true);

                return is_array($decoded) ? $decoded : 'The answer is not valid JSON.';
            }
        }

        return 'The answer has no text block.';
    }

    /**
     * "HTTP 400 invalid_request_error: ..." from the API error JSON.
     * It never contains the key or the image.
     */
    private function errorDetail(Response $response): string
    {
        $type = $response->json('error.type');
        $message = $response->json('error.message');

        return trim(sprintf(
            'HTTP %d %s%s',
            $response->status(),
            is_string($type) ? $type : '',
            is_string($message) ? ': '.mb_substr($message, 0, 300) : '',
        ));
    }

    private static function isTimeout(ConnectionException $e): bool
    {
        $message = strtolower($e->getMessage());

        return str_contains($message, 'curl error 28') || str_contains($message, 'timed out') || str_contains($message, 'timeout');
    }

    private function log(?int $scanId, ?int $status, ?string $errorCode, int $started, ?string $hint = null): void
    {
        $context = array_filter([
            'scan_id' => $scanId,
            'status' => $status,
            'error_code' => $errorCode,
            'duration_ms' => $started > 0 ? intdiv(hrtime(true) - $started, 1_000_000) : 0,
            'hint' => $hint,
        ], fn ($v) => $v !== null);

        $errorCode === null
            ? Log::info('invoice_scan.api', $context)
            : Log::warning('invoice_scan.api', $context);
    }
}
