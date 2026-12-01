<?php

namespace App\Console\Commands;

use App\Models\InvoiceScan;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;

/**
 * Delete scans that no sales revenue record uses and that are older than
 * prune_after_days. The files are deleted too. Runs daily.
 */
class InvoiceScanPrune extends Command
{
    protected $signature = 'invoice-scan:prune';

    protected $description = 'Delete old invoice scans that are not linked to a record';

    public function handle(): int
    {
        $days = (int) config('invoice_scan.prune_after_days');
        $deleted = 0;

        InvoiceScan::query()
            ->unlinked()
            ->where('created_at', '<', now()->subDays($days))
            ->chunkById(100, function ($scans) use (&$deleted) {
                foreach ($scans as $scan) {
                    if ($scan->path) {
                        Storage::disk($scan->disk)->delete($scan->path);
                    }

                    $scan->delete();
                    $deleted++;
                }
            });

        $this->info("Deleted {$deleted} unlinked scan(s) older than {$days} day(s).");

        return self::SUCCESS;
    }
}
