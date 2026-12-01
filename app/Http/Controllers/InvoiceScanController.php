<?php

namespace App\Http\Controllers;

use App\Http\Requests\ScanInvoiceRequest;
use App\Models\Branch;
use App\Models\InvoiceScan;
use App\Services\InvoiceScan\ImagePreparer;
use App\Services\InvoiceScan\InvoiceExtractionService;
use App\Services\InvoiceScan\ScanException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

class InvoiceScanController extends Controller
{
    /**
     * Scan one invoice photo or PDF. Synchronous: the user waits.
     * Returns the cleaned AI result. It never saves a sales revenue record.
     */
    public function store(ScanInvoiceRequest $request, Branch $branch, ImagePreparer $preparer, InvoiceExtractionService $service): JsonResponse
    {
        if (! InvoiceExtractionService::available()) {
            return response()->json((new ScanException('scan_unavailable'))->toArray(), 503);
        }

        $upload = $request->file('invoice');
        $scan = null;

        try {
            $file = $preparer->prepare($upload->getRealPath(), $upload->getClientOriginalName());

            $scan = new InvoiceScan([
                'disk' => $file->disk,
                'path' => $file->path,
                'original_name' => $file->originalName,
                'mime' => $file->mime,
                'size_bytes' => $file->size(),
            ]);
            $scan->forceFill([
                'user_id' => $request->user()->id,
                'branch_id' => $branch->id,
                'status' => InvoiceScan::STATUS_PROCESSING,
            ])->save();

            $result = $service->scan($scan, $file);
        } catch (ScanException $e) {
            $this->removeFile($scan);

            return response()->json($e->toArray(), $e->status());
        } catch (Throwable $e) {
            // Log the type only. Never the message body, image data or key.
            Log::error('invoice_scan.unexpected', ['scan_id' => $scan?->id, 'exception' => $e::class]);
            $scan?->forceFill(['status' => InvoiceScan::STATUS_FAILED, 'error_code' => 'failed'])->save();
            $this->removeFile($scan);

            return response()->json((new ScanException('failed'))->toArray(), 502);
        }

        return response()->json([
            'scan_id' => $scan->id,
            'image_url' => route('invoice-scans.image', $scan),
            'mime' => $scan->mime,
            'fields' => $result['fields'],
            'customer_hint' => $result['customer_hint'],
            'check_count' => $result['check_count'],
        ]);
    }

    /**
     * Show the saved photo. Allowed for the owner, or for any signed-in
     * user when the scan is linked to a sales revenue record.
     */
    public function image(Request $request, InvoiceScan $invoiceScan): Response
    {
        $allowed = $invoiceScan->user_id === $request->user()->id || $invoiceScan->isLinked();

        abort_unless($allowed, 404);

        $disk = Storage::disk($invoiceScan->disk);

        abort_unless($disk->exists($invoiceScan->path), 404);

        $extension = $invoiceScan->mime === 'application/pdf' ? 'pdf' : 'jpg';

        return $disk->response($invoiceScan->path, "invoice-{$invoiceScan->id}.{$extension}", [
            'Content-Type' => $invoiceScan->mime,
            'Cache-Control' => 'private, max-age=3600',
            'X-Content-Type-Options' => 'nosniff',
        ], 'inline');
    }

    /**
     * Delete the user's own scan, only when no record uses it ("Retake").
     */
    public function destroy(Request $request, InvoiceScan $invoiceScan): JsonResponse
    {
        abort_unless($invoiceScan->user_id === $request->user()->id, 404);

        if ($invoiceScan->isLinked()) {
            return response()->json(['code' => 'linked', 'message' => 'This photo belongs to a saved record. It cannot be deleted.'], 409);
        }

        $this->removeFile($invoiceScan);
        $invoiceScan->delete();

        return response()->json(null, 204);
    }

    /**
     * Failed scans keep their row (for statistics) but not the file.
     */
    private function removeFile(?InvoiceScan $scan): void
    {
        if ($scan && $scan->path) {
            Storage::disk($scan->disk)->delete($scan->path);
        }
    }
}
