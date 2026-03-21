<?php

/**
 * FileUpload – File upload handler
 *
 * Handles single and multiple file uploads with:
 *   • UUID-based unique filenames to prevent collisions
 *   • Tenant-isolated storage paths
 *   • MIME-type and file-size validation
 *   • Returns structured metadata about each uploaded file
 *
 * Usage:
 *   $upload = new FileUpload($request->file('avatar'));
 *   $upload->setAllowedTypes(['image/jpeg', 'image/png']);
 *   $upload->setMaxSizeMb(5);
 *
 *   if ($upload->isValid()) {
 *       $meta = $upload->save();
 *       // $meta => ['uuid','filename','original_name','path','url','size','mime']
 *   }
 */

declare(strict_types=1);

namespace Core;

/**
 * Class FileUpload
 */
class FileUpload
{
    /** @var array<string,mixed> $_FILES entry for this upload. */
    private array $file;

    /** @var array<string> Allowed MIME types (empty = allow all). */
    private array $allowedTypes = [];

    /** @var float Maximum allowed file size in megabytes (0 = no limit). */
    private float $maxSizeMb = 0;

    /** @var string|null Validation error message. */
    private ?string $error = null;

    /**
     * @param  array<string,mixed> $file A single $_FILES entry.
     * @throws \InvalidArgumentException When the $file array is malformed.
     */
    public function __construct(array $file)
    {
        if (!isset($file['tmp_name'], $file['name'], $file['size'], $file['type'])) {
            throw new \InvalidArgumentException('Invalid $_FILES entry provided to FileUpload.');
        }
        $this->file = $file;
    }

    // ── Configuration ─────────────────────────────────────────────────────────

    /**
     * Restrict uploads to a list of MIME types.
     *
     * @param  array<string> $types e.g. ['image/jpeg', 'image/png', 'application/pdf']
     * @return self
     */
    public function setAllowedTypes(array $types): self
    {
        $this->allowedTypes = $types;
        return $this;
    }

    /**
     * Set the maximum allowed file size in megabytes.
     *
     * @param  float $mb  0 means no limit.
     * @return self
     */
    public function setMaxSizeMb(float $mb): self
    {
        $this->maxSizeMb = $mb;
        return $this;
    }

    // ── Validation ────────────────────────────────────────────────────────────

    /**
     * Validate the uploaded file against configured rules.
     *
     * Call this before save(). Sets an internal error message on failure.
     *
     * @return bool  true when the file passes all checks.
     */
    public function isValid(): bool
    {
        // PHP upload error check
        if ($this->file['error'] !== UPLOAD_ERR_OK) {
            $this->error = $this->uploadErrorMessage($this->file['error']);
            return false;
        }

        // Verify the file is actually an uploaded file (security: no path injection)
        if (!is_uploaded_file($this->file['tmp_name'])) {
            $this->error = 'Invalid upload: file was not uploaded via HTTP POST.';
            return false;
        }

        // MIME-type check using finfo (more reliable than the browser-provided type)
        $finfo    = new \finfo(FILEINFO_MIME_TYPE);
        $mimeType = $finfo->file($this->file['tmp_name']);

        if (!empty($this->allowedTypes) && !in_array($mimeType, $this->allowedTypes, true)) {
            $allowed     = implode(', ', $this->allowedTypes);
            $this->error = "File type [{$mimeType}] is not allowed. Allowed types: {$allowed}.";
            return false;
        }

        // File-size check
        if ($this->maxSizeMb > 0) {
            $maxBytes = $this->maxSizeMb * 1024 * 1024;
            if ($this->file['size'] > $maxBytes) {
                $this->error = "File exceeds the maximum allowed size of {$this->maxSizeMb} MB.";
                return false;
            }
        }

        return true;
    }

    /**
     * Return the validation error message (null if no error or not yet validated).
     *
     * @return string|null
     */
    public function getError(): ?string
    {
        return $this->error;
    }

    // ── Saving ────────────────────────────────────────────────────────────────

    /**
     * Move the uploaded file to tenant-scoped storage and return its metadata.
     *
     * The filename on disk is a UUID (no extension guessing issues, no collisions).
     *
     * @param  string $subDir  Sub-directory inside storage to save into (default: 'uploads').
     * @return array{uuid:string,filename:string,original_name:string,path:string,url:string,size:int,mime:string}
     * @throws \RuntimeException When the file cannot be moved.
     */
    public function save(string $subDir = 'uploads'): array
    {
        // Determine MIME and extension
        $finfo    = new \finfo(FILEINFO_MIME_TYPE);
        $mimeType = $finfo->file($this->file['tmp_name']);
        $ext      = $this->extensionForMime($mimeType) ?: pathinfo($this->file['name'], PATHINFO_EXTENSION);

        $uuid        = generateUUID();
        $filename    = $ext !== '' ? "{$uuid}.{$ext}" : $uuid;
        $storagePath = TenantManager::storagePath($subDir);
        $destination = $storagePath . DIRECTORY_SEPARATOR . $filename;

        if (!move_uploaded_file($this->file['tmp_name'], $destination)) {
            throw new \RuntimeException("Failed to move uploaded file to [{$destination}].");
        }

        // Build a public URL relative to the application URL
        $tenantId  = TenantManager::getTenantId();
        $urlPath   = '/storage/' . $subDir . ($tenantId ? "/{$tenantId}" : '') . "/{$filename}";

        return [
            'uuid'          => $uuid,
            'filename'      => $filename,
            'original_name' => $this->file['name'],
            'path'          => $destination,
            'url'           => config('app.url', '') . $urlPath,
            'size'          => $this->file['size'],
            'mime'          => $mimeType,
        ];
    }

    // ── Helpers ───────────────────────────────────────────────────────────────

    /**
     * Map common MIME types to file extensions.
     *
     * @param  string $mime
     * @return string Extension without dot, or empty string.
     */
    private function extensionForMime(string $mime): string
    {
        $map = [
            'image/jpeg'               => 'jpg',
            'image/png'                => 'png',
            'image/gif'                => 'gif',
            'image/webp'               => 'webp',
            'image/svg+xml'            => 'svg',
            'application/pdf'          => 'pdf',
            'application/zip'          => 'zip',
            'application/json'         => 'json',
            'text/plain'               => 'txt',
            'text/csv'                 => 'csv',
            'application/vnd.ms-excel' => 'xls',
            'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet' => 'xlsx',
            'video/mp4'                => 'mp4',
            'audio/mpeg'               => 'mp3',
        ];

        return $map[$mime] ?? '';
    }

    /**
     * Convert a PHP upload error code to a human-readable message.
     *
     * @param  int $code  UPLOAD_ERR_* constant value.
     * @return string
     */
    private function uploadErrorMessage(int $code): string
    {
        return match ($code) {
            UPLOAD_ERR_INI_SIZE   => 'The uploaded file exceeds the upload_max_filesize PHP directive.',
            UPLOAD_ERR_FORM_SIZE  => 'The uploaded file exceeds the MAX_FILE_SIZE directive in the HTML form.',
            UPLOAD_ERR_PARTIAL    => 'The uploaded file was only partially uploaded.',
            UPLOAD_ERR_NO_FILE    => 'No file was uploaded.',
            UPLOAD_ERR_NO_TMP_DIR => 'Missing a temporary folder on the server.',
            UPLOAD_ERR_CANT_WRITE => 'Failed to write file to disk.',
            UPLOAD_ERR_EXTENSION  => 'A PHP extension stopped the file upload.',
            default               => 'An unknown upload error occurred.',
        };
    }
}
