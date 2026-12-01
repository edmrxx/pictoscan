<?php

namespace App\Services\InvoiceScan;

use finfo;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Intervention\Image\ImageManager;
use Throwable;

/**
 * Prepares an uploaded photo or PDF for the AI:
 * - checks the real file type from the content (not the file name),
 * - images: EXIF rotation, scale DOWN to max_image_edge, transparency on
 *   white, re-encode as JPEG (this removes EXIF data such as GPS),
 * - PDF: kept as it is,
 * - saves the result on the private disk under a random ULID name.
 */
class ImagePreparer
{
    private const HEIC_MIMES = ['image/heic', 'image/heif', 'image/heic-sequence', 'image/heif-sequence'];

    /**
     * @param  string  $sourcePath  local path of the uploaded file
     * @param  bool  $store  false: do not save (used by invoice-scan:try)
     *
     * @throws ScanException
     */
    public function prepare(string $sourcePath, ?string $originalName, bool $store = true): PreparedFile
    {
        $bytes = @file_get_contents($sourcePath);

        if ($bytes === false || $bytes === '') {
            throw new ScanException('invalid_file');
        }

        $mime = (new finfo(FILEINFO_MIME_TYPE))->buffer($bytes) ?: '';

        if (in_array($mime, self::HEIC_MIMES, true)) {
            throw new ScanException('invalid_file', 'Please use a JPG or PNG photo.');
        }

        if (! in_array($mime, config('invoice_scan.allowed_mimes'), true)) {
            throw new ScanException('invalid_file');
        }

        if ($mime === 'application/pdf') {
            if (! str_starts_with($bytes, '%PDF-')) {
                throw new ScanException('invalid_file');
            }

            $contents = $bytes;
            $extension = 'pdf';
        } else {
            $contents = $this->processImage($bytes);
            $mime = 'image/jpeg';
            $extension = 'jpg';
        }

        $name = self::cleanName($originalName);

        if (! $store) {
            return new PreparedFile($contents, $mime, $name);
        }

        $disk = (string) config('invoice_scan.disk');
        $path = sprintf('invoice-scans/%s/%s.%s', now()->format('Y/m'), Str::lower((string) Str::ulid()), $extension);

        Storage::disk($disk)->put($path, $contents);

        return new PreparedFile($contents, $mime, $name, $disk, $path);
    }

    /**
     * @throws ScanException
     */
    private function processImage(string $bytes): string
    {
        $edge = (int) config('invoice_scan.max_image_edge');

        try {
            $manager = ImageManager::gd(autoOrientation: true, blendingColor: 'ffffff', strip: true);

            return $manager->read($bytes)
                ->scaleDown(width: $edge, height: $edge)
                ->toJpeg(quality: (int) config('invoice_scan.jpeg_quality'), strip: true)
                ->toString();
        } catch (Throwable) {
            throw new ScanException('invalid_file');
        }
    }

    /**
     * The original file name, for display only. Never used in a path.
     */
    public static function cleanName(?string $name): string
    {
        $name = str_replace(['\\', '/'], ' ', (string) $name);
        $name = preg_replace('/[\x00-\x1F\x7F]+/u', '', $name) ?? '';
        $name = trim(str_replace(['..', ':', '*', '?', '"', '<', '>', '|'], '', $name));

        return $name === '' ? 'invoice' : mb_substr($name, 0, 255);
    }
}
