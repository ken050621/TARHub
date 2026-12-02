<?php
/**
 * ReceiptStorageService
 *
 * Security Threat 1 Mitigation — Handles receipt uploads and controlled downloads:
 * - Validates PHP upload error codes and authentic HTTP uploads.
 * - Inspects actual content via finfo + magic byte signatures + getimagesize().
 * - Whitelists ONLY PDF, JPEG, and PNG within the 5 MB schema limit.
 * - Blocks executable/script filenames and ignores client filenames/paths.
 * - Generates CSPRNG stored filenames inside TARHub/storage/receipts/ outside webroot.
 * - Resolves downloads cleanly and avoids filesystem reads for demo placeholders.
 *
 * @author Lee Kai Sheng
 */
declare(strict_types=1);

namespace App\Services;

use App\Entities\ClaimReceipt;
use App\Entities\ExpenseClaim;
use App\Mappers\ClaimReceiptMapper;
use App\Security\AuthenticatedUser;
use App\Security\AuthorizationException;
use App\Security\AuthorizationService;
use App\Security\SocietyContextResolver;
use DomainException;
use finfo;
use InvalidArgumentException;
use RuntimeException;
use Throwable;

if (!defined('TARHUB_ROOT')) {
    http_response_code(403);
    exit('Direct access forbidden.');
}

final class ReceiptStorageService
{
    private const MIME_TO_CANONICAL_EXT = [
        'application/pdf' => 'pdf',
        'image/jpeg'      => 'jpg',
        'image/png'       => 'png',
    ];

    private const ALLOWED_DISPLAY_EXTENSIONS = [
        'pdf'  => 'application/pdf',
        'jpg'  => 'image/jpeg',
        'jpeg' => 'image/jpeg',
        'png'  => 'image/png',
    ];

    private const BLOCKED_EXTENSIONS = [
        'php', 'phtml', 'phar', 'php3', 'php4', 'php5', 'php7', 'php8',
        'exe', 'bat', 'cmd', 'com', 'msi', 'ps1', 'sh', 'cgi', 'pl', 'py',
        'rb', 'js', 'mjs', 'html', 'htm', 'svg', 'asp', 'aspx', 'jsp', 'htaccess',
    ];

    private ClaimReceiptMapper $receiptMapper;
    private AuthorizationService $auth;
    private SocietyContextResolver $societyResolver;
    private string $storageDir;

    public function __construct(
        ClaimReceiptMapper $receiptMapper,
        ?AuthorizationService $auth = null,
        ?string $storageDir = null,
        ?SocietyContextResolver $societyResolver = null
    ) {
        $this->receiptMapper = $receiptMapper;
        $this->auth = $auth ?? new AuthorizationService();
        $this->societyResolver = $societyResolver ?? new SocietyContextResolver();
        $this->storageDir = $this->resolveSafeStorageDir($storageDir ?? (TARHUB_ROOT . '/storage/receipts'));
    }

    /**
     * Validate and store an uploaded receipt file outside the webroot.
     *
     * @param array<string, mixed> $fileEntry PHP $_FILES style array ['name','tmp_name','error','size',...]
     * @param array<string, mixed> $metadata Optional invoice metadata (merchant_name, invoice_number, invoice_date)
     * @param bool $requireHttpUpload Forced true outside CLI so HTTP requests cannot bypass is_uploaded_file().
     */
    public function storeUploadedReceipt(
        ExpenseClaim $claim,
        array $fileEntry,
        ?AuthenticatedUser $actor = null,
        array $metadata = [],
        bool $requireHttpUpload = true
    ): ClaimReceipt {
        if (!$claim->isPersisted()) {
            throw new InvalidArgumentException('ExpenseClaim must be persisted before attaching receipts.');
        }

        $societyId = $this->societyResolver->resolveExternalSocietyIdForClaim($claim);
        $actor = $this->auth->requireCanUploadReceipt($claim, $societyId, $actor);

        if (!$claim->isPendingReview()) {
            throw new DomainException('Receipts can only be uploaded to claims in submitted or amendment-requested state.');
        }

        $enforceUploadedFile = (PHP_SAPI !== 'cli') ? true : $requireHttpUpload;
        $this->assertValidUploadError((int) ($fileEntry['error'] ?? UPLOAD_ERR_NO_FILE));

        $tmpPath = (string) ($fileEntry['tmp_name'] ?? '');
        if ($tmpPath === '' || !is_file($tmpPath)) {
            throw new InvalidArgumentException('Uploaded receipt temporary file is missing.');
        }
        if ($enforceUploadedFile && !is_uploaded_file($tmpPath)) {
            throw new RuntimeException('Rejected unverified non-HTTP upload temporary file.');
        }

        $actualSize = filesize($tmpPath);
        if ($actualSize === false || $actualSize <= 0) {
            throw new InvalidArgumentException('Uploaded receipt file cannot be empty.');
        }
        if ($actualSize > ClaimReceipt::MAX_SIZE_BYTES) {
            throw new InvalidArgumentException('Uploaded receipt exceeds the 5 MB maximum size limit.');
        }

        $originalName = $this->sanitizeOriginalFilename((string) ($fileEntry['name'] ?? ''));
        $detectedMime = $this->inspectAndVerifyFileContent($tmpPath);
        $this->assertDisplayExtensionCompatible($originalName, $detectedMime);

        $canonicalExt = self::MIME_TO_CANONICAL_EXT[$detectedMime];
        $storedFilename = bin2hex(random_bytes(16)) . '.' . $canonicalExt;
        $targetPath = $this->storageDir . DIRECTORY_SEPARATOR . $storedFilename;

        $sha256 = hash_file('sha256', $tmpPath);
        if ($sha256 === false) {
            throw new RuntimeException('Failed to calculate receipt file checksum.');
        }

        $moved = $enforceUploadedFile
            ? move_uploaded_file($tmpPath, $targetPath)
            : @rename($tmpPath, $targetPath);
        if (!$moved) {
            if (!$enforceUploadedFile && @copy($tmpPath, $targetPath)) {
                @unlink($tmpPath);
            } else {
                throw new RuntimeException('Unable to store validated receipt file securely.');
            }
        }

        try {
            $receipt = new ClaimReceipt();
            $receipt->setExpenseClaimId((int) $claim->getId());
            $receipt->setStoredFilename($storedFilename);
            $receipt->setOriginalFilename($originalName);
            $receipt->setMimeType($detectedMime);
            $receipt->setFileSizeBytes((int) $actualSize);
            $receipt->setSha256Checksum($sha256);
            $receipt->setMerchantName(isset($metadata['merchant_name']) ? trim((string) $metadata['merchant_name']) : null);
            $receipt->setInvoiceNumber(isset($metadata['invoice_number']) ? trim((string) $metadata['invoice_number']) : null);
            $receipt->setInvoiceDate(isset($metadata['invoice_date']) ? trim((string) $metadata['invoice_date']) : null);
            $receipt->setIsActive(true);
            $receipt->setIsDemoPlaceholder(false);
            $receipt->setUploadedByUserId($actor->getUserId());

            $this->receiptMapper->insert($receipt);
            return $receipt;
        } catch (Throwable $e) {
            if (is_file($targetPath)) {
                @unlink($targetPath);
            }
            throw $e;
        }
    }

    /**
     * Authorize viewer and resolve non-disclosing download metadata (omits filesystem paths).
     *
     * @return array{
     *     available: bool,
     *     reason: string,
     *     receipt: ClaimReceipt,
     *     mime_type: string,
     *     file_size_bytes: int,
     *     download_name: string
     * }
     */
    public function authorizeAndResolveDownload(
        ClaimReceipt $receipt,
        ExpenseClaim $claim,
        ?AuthenticatedUser $actor = null
    ): array {
        $resolved = $this->resolveInternalDownloadDescriptor($receipt, $claim, $actor);
        unset($resolved['internal_path']);
        return $resolved;
    }

    /**
     * Authorize viewer and return/emit safe stream response without exposing paths.
     *
     * @return array{
     *     available: bool,
     *     reason: string,
     *     receipt: ClaimReceipt,
     *     mime_type: string,
     *     file_size_bytes: int,
     *     download_name: string
     * }
     */
    public function streamAuthorizedReceipt(
        ClaimReceipt $receipt,
        ExpenseClaim $claim,
        ?AuthenticatedUser $actor = null,
        bool $emitBinary = true
    ): array {
        $resolved = $this->resolveInternalDownloadDescriptor($receipt, $claim, $actor);
        $internalPath = $resolved['internal_path'];
        unset($resolved['internal_path']);

        if ($resolved['available'] && $emitBinary && $internalPath !== null) {
            if (!headers_sent()) {
                http_response_code(200);
                header('Content-Type: ' . $resolved['mime_type']);
                header('Content-Length: ' . $resolved['file_size_bytes']);
                header('Content-Disposition: inline; filename="' . $resolved['download_name'] . '"');
                header('X-Content-Type-Options: nosniff');
                header('Cache-Control: private, no-store, max-age=0');
                if ($resolved['mime_type'] === 'application/pdf') {
                    header('Content-Security-Policy: sandbox');
                }
            }
            readfile($internalPath);
        }

        return $resolved;
    }

    /**
     * @return array{
     *     available: bool,
     *     reason: string,
     *     receipt: ClaimReceipt,
     *     mime_type: string,
     *     file_size_bytes: int,
     *     download_name: string,
     *     internal_path: string|null
     * }
     */
    private function resolveInternalDownloadDescriptor(
        ClaimReceipt $receipt,
        ExpenseClaim $claim,
        ?AuthenticatedUser $actor = null
    ): array {
        $societyId = $this->societyResolver->resolveExternalSocietyIdForClaim($claim);
        $this->auth->requireCanViewReceipt($claim, $societyId, $actor);

        if ($receipt->getExpenseClaimId() !== (int) $claim->getId()) {
            throw new InvalidArgumentException('Receipt does not belong to the specified expense claim.');
        }

        if (!$receipt->isActive()) {
            throw new AuthorizationException('Inactive receipt attachments cannot be downloaded.');
        }

        $ext = self::MIME_TO_CANONICAL_EXT[$receipt->getMimeType()] ?? 'bin';
        $safeDownloadName = 'claim-receipt-' . (int) ($receipt->getId() ?? 0) . '.' . $ext;

        // Never inspect or read storage/receipts/ for demo placeholder rows.
        if ($receipt->isDemoPlaceholder() || !$receipt->isPhysicalFileAvailable()) {
            return [
                'available'       => false,
                'reason'          => 'demo_placeholder',
                'receipt'         => $receipt,
                'mime_type'       => $receipt->getMimeType(),
                'file_size_bytes' => $receipt->getFileSizeBytes(),
                'download_name'   => $safeDownloadName,
                'internal_path'   => null,
            ];
        }

        $stored = (string) $receipt->getStoredFilename();
        if (!preg_match('/^[a-f0-9]{32}\.(pdf|jpg|png)$/', $stored)) {
            throw new RuntimeException('Stored receipt reference failed integrity validation.');
        }

        $candidatePath = $this->storageDir . DIRECTORY_SEPARATOR . $stored;
        $realFile = is_file($candidatePath) ? realpath($candidatePath) : false;
        if ($realFile === false || !is_readable($realFile) || !$this->isPathInsideStorage($realFile)) {
            return [
                'available'       => false,
                'reason'          => 'file_missing',
                'receipt'         => $receipt,
                'mime_type'       => $receipt->getMimeType(),
                'file_size_bytes' => $receipt->getFileSizeBytes(),
                'download_name'   => $safeDownloadName,
                'internal_path'   => null,
            ];
        }

        return [
            'available'       => true,
            'reason'          => 'ok',
            'receipt'         => $receipt,
            'mime_type'       => $receipt->getMimeType(),
            'file_size_bytes' => (int) filesize($realFile),
            'download_name'   => $safeDownloadName,
            'internal_path'   => $realFile,
        ];
    }

    /**
     * Delete physical file from protected storage (intended for cleanup or replacement rollback).
     */
    public function removePhysicalFileIfPresent(ClaimReceipt $receipt): bool
    {
        if (!$receipt->isPhysicalFileAvailable()) {
            return false;
        }
        $stored = (string) $receipt->getStoredFilename();
        if (!preg_match('/^[a-f0-9]{32}\.(pdf|jpg|png)$/', $stored)) {
            return false;
        }
        $target = $this->storageDir . DIRECTORY_SEPARATOR . $stored;
        $real = is_file($target) ? realpath($target) : false;
        if ($real !== false && $this->isPathInsideStorage($real)) {
            return @unlink($real);
        }
        return false;
    }

    private function assertValidUploadError(int $errorCode): void
    {
        switch ($errorCode) {
            case UPLOAD_ERR_OK:
                return;
            case UPLOAD_ERR_INI_SIZE:
            case UPLOAD_ERR_FORM_SIZE:
                throw new InvalidArgumentException('Uploaded receipt exceeds maximum allowed upload size.');
            case UPLOAD_ERR_PARTIAL:
                throw new InvalidArgumentException('Receipt upload was incomplete.');
            case UPLOAD_ERR_NO_FILE:
                throw new InvalidArgumentException('No receipt file was uploaded.');
            default:
                throw new RuntimeException('Receipt upload failed due to server error code ' . $errorCode . '.');
        }
    }

    private function inspectAndVerifyFileContent(string $filePath): string
    {
        $finfo = new finfo(FILEINFO_MIME_TYPE);
        $detectedMime = $finfo->file($filePath);
        if (!is_string($detectedMime) || !isset(self::MIME_TO_CANONICAL_EXT[$detectedMime])) {
            throw new InvalidArgumentException('Receipt content type is not allowed (only PDF, JPEG, or PNG permitted).');
        }

        $handle = fopen($filePath, 'rb');
        if ($handle === false) {
            throw new RuntimeException('Unable to inspect uploaded receipt bytes.');
        }
        $header = (string) fread($handle, 16);
        fclose($handle);

        $signatureValid = match ($detectedMime) {
            'application/pdf' => str_starts_with($header, '%PDF-'),
            'image/jpeg'      => str_starts_with($header, "\xFF\xD8\xFF"),
            'image/png'       => str_starts_with($header, "\x89PNG\r\n\x1A\n"),
            default           => false,
        };

        if (!$signatureValid) {
            throw new InvalidArgumentException('Receipt binary file signature does not match its content type.');
        }

        if ($detectedMime === 'image/jpeg' || $detectedMime === 'image/png') {
            $imgInfo = @getimagesize($filePath);
            $expectedType = $detectedMime === 'image/jpeg' ? IMAGETYPE_JPEG : IMAGETYPE_PNG;
            if (!is_array($imgInfo) || ($imgInfo[2] ?? 0) !== $expectedType) {
                throw new InvalidArgumentException('Uploaded image failed structural image verification.');
            }
        }

        return $detectedMime;
    }

    private function sanitizeOriginalFilename(string $rawName): string
    {
        if (str_contains($rawName, "\0")) {
            throw new InvalidArgumentException('Invalid null byte in receipt filename.');
        }

        $normalized = str_replace('\\', '/', $rawName);
        $base = trim(basename($normalized));
        $base = preg_replace('/[\x00-\x1F\x7F]/', '', $base) ?? '';
        if ($base === '' || $base === '.' || $base === '..') {
            throw new InvalidArgumentException('Uploaded receipt must have a valid filename.');
        }

        $parts = explode('.', strtolower($base));
        if (count($parts) > 1) {
            foreach (array_slice($parts, 1) as $segment) {
                if (in_array($segment, self::BLOCKED_EXTENSIONS, true)) {
                    throw new InvalidArgumentException('Executable or active script filenames are forbidden.');
                }
            }
        }

        return mb_substr($base, 0, 255);
    }

    private function assertDisplayExtensionCompatible(string $sanitizedName, string $detectedMime): void
    {
        $ext = strtolower(pathinfo($sanitizedName, PATHINFO_EXTENSION));
        if ($ext === '' || !isset(self::ALLOWED_DISPLAY_EXTENSIONS[$ext])) {
            throw new InvalidArgumentException('Receipt filename extension must be .pdf, .jpg, .jpeg, or .png.');
        }

        if (self::ALLOWED_DISPLAY_EXTENSIONS[$ext] !== $detectedMime) {
            throw new InvalidArgumentException('Receipt filename extension does not match verified file content.');
        }
    }

    private function resolveSafeStorageDir(string $dir): string
    {
        $realDir = realpath($dir);
        if ($realDir === false || !is_dir($realDir)) {
            throw new RuntimeException('Protected receipt storage directory does not exist.');
        }

        $publicRoot = realpath(TARHUB_ROOT . '/public');
        if ($publicRoot !== false && $this->isPathWithin($realDir, $publicRoot)) {
            throw new RuntimeException('Receipt storage directory must reside outside the public webroot.');
        }

        return $realDir;
    }

    private function isPathInsideStorage(string $realFile): bool
    {
        return $this->isPathWithin($realFile, $this->storageDir);
    }

    private function isPathWithin(string $targetPath, string $parentDir): bool
    {
        $normTarget = str_replace('\\', '/', $targetPath);
        $normParent = rtrim(str_replace('\\', '/', $parentDir), '/');
        if (DIRECTORY_SEPARATOR === '\\') {
            return stripos($normTarget, $normParent . '/') === 0 || strcasecmp($normTarget, $normParent) === 0;
        }
        return str_starts_with($normTarget, $normParent . '/') || $normTarget === $normParent;
    }
}
