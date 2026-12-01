<?php

namespace App\Console\Commands;

use App\Services\InvoiceScan\ImagePreparer;
use App\Services\InvoiceScan\InvoiceExtractionService;
use App\Services\InvoiceScan\ScanException;
use Illuminate\Console\Command;
use Throwable;

/**
 * Test the AI with a real invoice file. LOCAL environment only.
 * It saves nothing (no database row, no file) and never prints the key.
 */
class InvoiceScanTry extends Command
{
    protected $signature = 'invoice-scan:try {path : Path to a local JPG, PNG, WebP or PDF file}';

    protected $description = 'Read one invoice file with the AI and print the result (local only, saves nothing)';

    public function handle(ImagePreparer $preparer, InvoiceExtractionService $service): int
    {
        if (! app()->environment('local')) {
            $this->error('This command works only when APP_ENV is "local".');

            return self::FAILURE;
        }

        if (! InvoiceExtractionService::available()) {
            $this->error('Scan is not available. Set INVOICE_SCAN_ENABLED=true and type ANTHROPIC_API_KEY in .env.');

            return self::FAILURE;
        }

        $path = (string) $this->argument('path');

        if (! is_file($path) || ! is_readable($path)) {
            $this->error('The file does not exist or cannot be read.');

            return self::FAILURE;
        }

        $this->line('Model: '.config('invoice_scan.model'));

        try {
            $file = $preparer->prepare($path, basename($path), store: false);
            $this->line(sprintf('File: %s (%s, %s KB after preparation)', $file->originalName, $file->mime, number_format($file->size() / 1024, 1)));
            $this->line('Reading the invoice...');

            $outcome = $service->analyze($file);
        } catch (ScanException $e) {
            if ($e->errorCode === 'not_invoice') {
                $this->line('is_invoice: false');
            }

            $this->error("{$e->errorCode}: {$e->getMessage()}");

            if ($e->detail) {
                $this->line('Reason: '.$e->detail);
            }

            return self::FAILURE;
        } catch (Throwable $e) {
            $this->error('Unexpected error: '.$e::class);

            return self::FAILURE;
        }

        $result = $outcome['result'];

        $this->table(
            ['Field', 'Value', 'Status', 'Note'],
            collect($result['fields'])->map(fn ($f, $key) => [
                $key,
                $f['value'] === null || $f['value'] === '' ? '(empty)' : (string) $f['value'],
                strtoupper($f['status']),
                $f['note'] ?? '',
            ])->values()->all(),
        );

        $this->line('is_invoice: true');

        if ($result['customer_hint']) {
            $this->line(sprintf('Customer on the invoice: %s %s', $result['customer_hint']['name'] ?? '', $result['customer_hint']['tin'] ?? ''));
        }

        if ($result['notes']) {
            $this->line('AI notes: '.$result['notes']);
        }

        $this->line(sprintf('Fields to check: %d', $result['check_count']));
        $this->line(sprintf('Tokens: %s in, %s out', $outcome['input_tokens'] ?? '?', $outcome['output_tokens'] ?? '?'));
        $this->line(sprintf('Time: %.1f s', $outcome['duration_ms'] / 1000));

        return self::SUCCESS;
    }
}
