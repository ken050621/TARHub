<?php

declare(strict_types=1);

/**
 * Author: Lee Kai Sheng (Module 5 — Threat 1: Multi-Layer Receipt Verification & Non-Webroot Storage)
 */

namespace App\Security;

use App\Exception\WebException;
use finfo;

final class FileUploadGuard
{
    private const ALLOWED_RECEIPTS = [
        'application/pdf' => 'pdf',
        'image/jpeg'      => 'jpg',
        'image/png'       => 'png',
    ];

    private const BLOCKED_EXTENSIONS = ['php', 'phtml', 'phar', 'exe', 'js', 'html', 'htm', 'svg', 'htaccess'];

    /**
     * Multi-layer receipt verification: finfo MIME, magic bytes, structural getimagesize(),
     * double-extension & null-byte sanitization, CSPRNG filename outside webroot.
     *
     * @param array<string, mixed> $file
     * @return array{originalFilename: string, storedFilename: string, mimeType: string, fileSizeBytes: int, sha256Checksum: string}
     */
    public static function storeReceipt(array $file, string $storageDir): array
    {
        if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
            throw WebException::unprocessable('Receipt upload failed or no file provided.');
        }

        $tmpPath = (string) ($file['tmp_name'] ?? '');
        $size = (int) ($file['size'] ?? 0);
        if ($size <= 0 || $size > 5 * 1024 * 1024) {
            throw WebException::unprocessable('Receipt exceeds the 5 MB size limit.');
        }

        $originalName = self::sanitizeOriginalFilename((string) ($file['name'] ?? 'receipt'));
        $mime = self::inspectBinaryContent($tmpPath);

        if (!is_dir($storageDir)) {
            mkdir($storageDir, 0755, true);
        }

        $storedName = bin2hex(random_bytes(16)) . '.' . self::ALLOWED_RECEIPTS[$mime];
        $dest = rtrim($storageDir, '/\\') . DIRECTORY_SEPARATOR . $storedName;
        if (!move_uploaded_file($tmpPath, $dest) && !rename($tmpPath, $dest)) {
            throw WebException::badRequest('Unable to persist uploaded receipt outside webroot.');
        }

        return [
            'originalFilename' => $originalName,
            'storedFilename'   => $storedName,
            'mimeType'         => $mime,
            'fileSizeBytes'    => $size,
            'sha256Checksum'   => (string) hash_file('sha256', $dest),
        ];
    }

    public static function sanitizeOriginalFilename(string $raw): string
    {
        if (str_contains($raw, "\0") || str_contains($raw, '..')) {
            throw WebException::unprocessable('Invalid filename: path traversal or null byte rejected.');
        }

        $base = basename(str_replace('\\', '/', $raw));
        $parts = explode('.', strtolower($base));
        foreach (array_slice($parts, 1) as $ext) {
            if (in_array($ext, self::BLOCKED_EXTENSIONS, true)) {
                throw WebException::unprocessable("Blocked executable/script extension detected: .{$ext}");
            }
        }

        return substr(preg_replace('/[^\w.\- ]+/', '_', $base) ?: 'receipt', 0, 180);
    }

    private static function inspectBinaryContent(string $filePath): string
    {
        $finfo = new finfo(FILEINFO_MIME_TYPE);
        $mime = (string) $finfo->file($filePath);
        if (!isset(self::ALLOWED_RECEIPTS[$mime])) {
            throw WebException::unprocessable('Receipt content type is not allowed (only PDF, JPEG, or PNG permitted).');
        }

        $fh = fopen($filePath, 'rb');
        $header = $fh !== false ? (string) fread($fh, 16) : '';
        if ($fh !== false) {
            fclose($fh);
        }

        $validMagic = match ($mime) {
            'application/pdf' => str_starts_with($header, '%PDF-'),
            'image/jpeg'      => str_starts_with($header, "\xFF\xD8\xFF"),
            'image/png'       => str_starts_with($header, "\x89PNG\r\n\x1A\n"),
            default           => false,
        };
        if (!$validMagic) {
            throw WebException::unprocessable('Receipt binary magic-byte signature does not match its content type.');
        }

        if ($mime === 'image/jpeg' || $mime === 'image/png') {
            $info = @getimagesize($filePath);
            $expected = $mime === 'image/jpeg' ? IMAGETYPE_JPEG : IMAGETYPE_PNG;
            if (!is_array($info) || ($info[2] ?? 0) !== $expected) {
                throw WebException::unprocessable('Uploaded image failed structural verification.');
            }
        }

        return $mime;
    }
}
