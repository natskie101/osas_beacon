<?php

declare(strict_types=1);

namespace App\Services;

use App\Support\Exceptions\NotFoundHttpException;
use App\Support\Response;
use App\Support\Str;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use RuntimeException;

final class FileStorage
{
    private const MAX_BYTES = 5 * 1024 * 1024;

    /** @var array<string, string> */
    private const ALLOWED = [
        'application/pdf' => 'pdf',
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
    ];

    /** @var array<string, string> */
    public const ORIENTATION_MEDIA = [
        'application/pdf' => 'pdf',
        'video/mp4' => 'mp4',
        'video/quicktime' => 'mov',
        'application/vnd.openxmlformats-officedocument.wordprocessingml.document' => 'docx',
    ];

    /**
     * @param  array<string, mixed>  $file
     * @param  array<string, string>|null  $allowed
     * @return array<string, mixed>
     */
    public static function storeUpload(
        array $file,
        string $directory,
        string $entityType,
        string $entityId,
        ?int $ownerId = null,
        int $maxBytes = self::MAX_BYTES,
        ?array $allowed = null,
    ): array {
        $error = (int) ($file['error'] ?? UPLOAD_ERR_NO_FILE);

        if ($error === UPLOAD_ERR_NO_FILE) {
            throw new RuntimeException('Choose a file to upload.');
        }

        if ($error !== UPLOAD_ERR_OK) {
            throw new RuntimeException('The upload did not complete. Please try again.');
        }

        $size = (int) ($file['size'] ?? 0);
        $allowed = $allowed ?? self::ALLOWED;

        if ($size <= 0 || $size > $maxBytes) {
            throw new RuntimeException('The file is larger than the allowed upload size.');
        }

        $temporary = (string) ($file['tmp_name'] ?? '');

        if ($temporary === '' || ! is_uploaded_file($temporary)) {
            throw new RuntimeException('The uploaded file could not be verified.');
        }

        $mime = (new \finfo(FILEINFO_MIME_TYPE))->file($temporary) ?: '';

        if (! isset($allowed[$mime])) {
            throw new RuntimeException('This file type is not accepted.');
        }

        $extension = $allowed[$mime];
        $relativeDirectory = trim(str_replace('\\', '/', $directory), '/');
        $absoluteDirectory = BASE_PATH.'/storage/uploads/'.$relativeDirectory;

        if (! is_dir($absoluteDirectory) && ! mkdir($absoluteDirectory, 0775, true) && ! is_dir($absoluteDirectory)) {
            throw new RuntimeException('The upload directory could not be created.');
        }

        $storedName = Str::random(20).'.'.$extension;
        $relativePath = $relativeDirectory.'/'.$storedName;
        $absolutePath = BASE_PATH.'/storage/uploads/'.$relativePath;
        $originalName = mb_substr(basename((string) ($file['name'] ?? 'upload.'.$extension)), 0, 180);

        if ($originalName === '') {
            $originalName = 'upload.'.$extension;
        }

        if (! move_uploaded_file($temporary, $absolutePath)) {
            throw new RuntimeException('The file could not be saved. Please try again.');
        }

        $checksum = hash_file('sha256', $absolutePath) ?: null;
        $storedName = $relativePath;
        $fileData = null;
        $storedOnR2 = false;

        // When Cloudflare R2 is configured the object goes straight to the
        // bucket and the row keeps only its key, so a video is never copied
        // into a text column. Any failure falls back to the legacy local +
        // file_data copy so an upload is never lost.
        if (R2Storage::configured()) {
            try {
                R2Storage::put($relativePath, $absolutePath, $mime);
                $storedOnR2 = true;
                $storedName = R2Storage::PREFIX.$relativePath;
                @unlink($absolutePath);
            } catch (RuntimeException $exception) {
                // Keep the local copy below instead. This is deliberately
                // non-fatal, but it must be visible: swallowing it silently is
                // what let uploads fall back to a base64 blob in a text column
                // with no trace. TransferException extends RuntimeException, so
                // plain network failures land here too.
                Log::error('R2 upload failed; falling back to local file_data', [
                    'key' => $relativePath,
                    'mime' => $mime,
                    'bytes' => $size,
                    'error' => $exception->getMessage(),
                ]);
            }
        }

        if (! $storedOnR2) {
            $binary = file_get_contents($absolutePath);
            $fileData = $binary !== false ? base64_encode($binary) : null;
        }

        $id = DB::table('files')->insertGetId([
            'owner_user_id' => $ownerId,
            'entity_type' => $entityType,
            'entity_id' => $entityId,
            'original_name' => $originalName,
            'stored_name' => $storedName,
            'mime_type' => $mime,
            'size_bytes' => $size,
            'checksum' => $checksum,
            'file_data' => $fileData,
            'created_at' => date('Y-m-d H:i:s'),
        ]);

        $row = DB::table('files')->where('id', $id)->first();

        if ($row === null) {
            throw new RuntimeException('The uploaded file record could not be loaded.');
        }

        return (array) $row;
    }

    /** @param array<string, mixed> $file */
    public static function path(array $file): string
    {
        $stored = (string) ($file['stored_name'] ?? '');
        $isRemote = str_starts_with($stored, R2Storage::PREFIX);

        if ($isRemote) {
            $stored = substr($stored, strlen(R2Storage::PREFIX));
        }

        $relative = str_replace(['\\', '..'], ['/', ''], $stored);
        $path = BASE_PATH.'/storage/uploads/'.ltrim($relative, '/');

        // R2-backed rows keep no local copy: download() redirects to the
        // bucket instead. Only legacy rows self-heal from file_data.
        if ($isRemote) {
            return $path;
        }

        // Self-healing: if ephemeral disk storage was wiped (e.g. Render sleep/restart),
        // automatically restore the file from database backup (file_data) back to disk.
        if (! is_file($path) && ! empty($file['file_data'])) {
            $directory = dirname($path);
            if (! is_dir($directory)) {
                @mkdir($directory, 0775, true);
            }
            $decoded = base64_decode((string) $file['file_data'], true);
            if ($decoded !== false) {
                @file_put_contents($path, $decoded);
            }
        }

        return $path;
    }

    /** @param array<string, mixed> $file */
    public static function delete(array $file): void
    {
        $stored = (string) ($file['stored_name'] ?? '');

        if (str_starts_with($stored, R2Storage::PREFIX)) {
            try {
                R2Storage::delete(substr($stored, strlen(R2Storage::PREFIX)));
            } catch (RuntimeException $exception) {
                // The row must go even when the bucket is unreachable: a
                // leftover object is cheap, an orphan row is a real bug.
                Log::warning('R2 delete failed; leaving orphaned object behind', [
                    'key' => substr($stored, strlen(R2Storage::PREFIX)),
                    'error' => $exception->getMessage(),
                ]);
            }
        }

        $path = self::path($file);

        if (is_file($path)) {
            @unlink($path);
        }

        DB::table('files')->where('id', (int) $file['id'])->delete();
    }

    /**
     * @param  array<string, mixed>  $file
     * @param  string  $disposition  'attachment' forces a save dialog; image
     *                               endpoints pass 'inline' so the browser renders them in place.
     */
    public static function download(array $file, string $disposition = 'attachment'): Response
    {
        $stored = (string) ($file['stored_name'] ?? '');

        // Streamed from R2 by the browser: a signed redirect keeps Range
        // requests (and therefore seeking) working and never buffers the
        // video through PHP. R2 serves the object with its own (inline)
        // disposition, so only the status and location are set here.
        if (str_starts_with($stored, R2Storage::PREFIX)) {
            if (! R2Storage::configured()) {
                throw new NotFoundHttpException('The stored file could not be found.');
            }

            return Response::redirect(
                R2Storage::presignedGet(substr($stored, strlen(R2Storage::PREFIX))),
            );
        }

        $path = self::path($file);

        if (! is_file($path)) {
            throw new NotFoundHttpException('The stored file could not be found.');
        }

        $filename = (string) ($file['original_name'] ?? 'download');
        $content = (string) file_get_contents($path);
        $mime = (string) ($file['mime_type'] ?? 'application/octet-stream');

        if ($disposition === 'inline') {
            return Response::html($content)
                ->withHeader('Content-Type', $mime)
                ->withHeader('Content-Disposition', 'inline')
                ->withHeader('Content-Length', (string) \strlen($content))
                ->withHeader('Cache-Control', 'no-store');
        }

        return Response::download($filename, $content, $mime);
    }
}
