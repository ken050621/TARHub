<?php

declare(strict_types=1);

/**
 * Author: TARHub Team (Module 5 - Receipt OCR & PDF Auto-Extraction Service)
 */

namespace App\Service\Treasury;

use App\Exception\WebException;
use finfo;

final readonly class ReceiptParserService
{
    private const CATEGORY_KEYWORDS = [
        'Catering & Refreshments' => ['cafe', 'coffee', 'restaurant', 'bakery', 'food', 'kfc', 'mcdonald', 'starbucks', 'tealive', 'zus', 'pizza', 'nasi', 'kopi', 'bistro', 'mart', '99 speedmart', 'familymart', '7-eleven', 'mydin', 'jaya grocer', 'drink', 'mineral water', 'catering'],
        'Printing & Materials'    => ['print', 'photostat', 'banner', 'bunting', 'stationery', 'popular', 'book', 'paper', 'ink', 'copy', 'laminat', 'sticker', 'flyer', 'mr diy', 'mr.diy', 'daiso'],
        'Logistics & Transport'   => ['grab', 'petrol', 'shell', 'petronas', 'petron', 'caltex', 'parking', 'toll', 'tng', 'touch n go', 'lalamove', 'poslaju', 'j&t', 'delivery', 'transport'],
        'Equipment & AV'          => ['audio', 'cable', 'adapter', 'battery', 'mic', 'speaker', 'hdmi', 'usb', 'electronic', 'hardware', 'shopee', 'lazada', 'computer', 'tech'],
        'Venue & Props'           => ['balloon', 'decor', 'flower', 'florist', 'gift', 'trophy', 'medal', 'plaque', 'stage', 'hall', 'rental'],
    ];

    /**
     * @param array<string, mixed>|null $file
     * @return array{amount: ?string, category: ?string, description: string, merchant: ?string, date: ?string, rawPreview: string}
     */
    public function extract(?array $file): array
    {
        if ($file === null || empty($file['tmp_name']) || ((int) ($file['error'] ?? UPLOAD_ERR_NO_FILE)) !== UPLOAD_ERR_OK) {
            throw WebException::badRequest('No receipt file provided.');
        }
        $tmpPath = (string) $file['tmp_name'];
        $size = (int) ($file['size'] ?? 0);
        if ($size <= 0 || $size > 5 * 1024 * 1024) {
            throw WebException::unprocessable('Receipt exceeds the 5 MB size limit.');
        }
        $mime = $this->detectAllowedMime($tmpPath);

        $text = $mime === 'application/pdf'
            ? $this->extractPdfText($tmpPath)
            : $this->extractImageOcr($tmpPath);

        $lines = $this->cleanLines($text);
        $amount = $this->detectAmount($lines, $text);
        $merchant = $this->detectMerchant($lines);
        $date = $this->detectDate($text);
        $category = $this->detectCategory($text);
        $description = $this->buildDescription($merchant, $date, $amount, $lines);

        return [
            'amount'      => $amount,
            'category'    => $category,
            'description' => $description,
            'merchant'    => $merchant,
            'date'        => $date,
            'rawPreview'  => mb_substr(implode(' | ', array_slice($lines, 0, 5)), 0, 180),
        ];
    }

    private function detectAllowedMime(string $path): string
    {
        $finfo = new finfo(FILEINFO_MIME_TYPE);
        $mime = (string) $finfo->file($path);
        if (!in_array($mime, ['application/pdf', 'image/jpeg', 'image/png'], true)) {
            throw WebException::unprocessable('Only JPG, PNG, or PDF receipts are supported.');
        }
        return $mime;
    }

    private function extractImageOcr(string $path): string
    {
        $bin = $this->findTesseractBinary();
        if ($bin === null) {
            return '';
        }
        $spec = [0 => ['pipe', 'r'], 1 => ['pipe', 'w'], 2 => ['pipe', 'w']];
        $proc = @proc_open([$bin, $path, 'stdout', '--psm', '6', '-l', 'eng'], $spec, $pipes);
        if (!is_resource($proc)) {
            return '';
        }
        fclose($pipes[0]);
        $out = (string) stream_get_contents($pipes[1]);
        fclose($pipes[1]);
        fclose($pipes[2]);
        proc_close($proc);
        return $out;
    }

    private function findTesseractBinary(): ?string
    {
        foreach (['/usr/bin/tesseract', '/usr/local/bin/tesseract', 'C:\\Program Files\\Tesseract-OCR\\tesseract.exe'] as $candidate) {
            if (is_file($candidate) && is_executable($candidate)) {
                return $candidate;
            }
        }
        return null;
    }

    private function extractPdfText(string $path): string
    {
        $raw = @file_get_contents($path);
        if (!is_string($raw) || $raw === '') {
            return '';
        }
        $chunks = [];
        if (preg_match_all('/stream\r?\n(.*?)\r?\nendstream/s', $raw, $matches)) {
            foreach ($matches[1] as $stream) {
                $decoded = @gzuncompress($stream);
                $data = is_string($decoded) ? $decoded : $stream;
                if (preg_match_all('/\(([^()\\\\]*(?:\\\\.[^()\\\\]*)*)\)\s*Tj/s', $data, $tj)) {
                    $chunks[] = implode(' ', $tj[1]);
                }
                if (preg_match_all('/\[(.*?)\]\s*TJ/s', $data, $tjArr)) {
                    foreach ($tjArr[1] as $inner) {
                        if (preg_match_all('/\(([^()\\\\]*(?:\\\\.[^()\\\\]*)*)\)/', $inner, $parts)) {
                            $chunks[] = implode('', $parts[1]);
                        }
                    }
                }
            }
        }
        $text = implode("\n", $chunks);
        return str_replace(['\\(', '\\)', '\\\\'], ['(', ')', '\\'], $text);
    }

    /**
     * @return list<string>
     */
    private function cleanLines(string $text): array
    {
        $rawLines = preg_split('/\r\n|\r|\n/', $text) ?: [];
        $out = [];
        foreach ($rawLines as $line) {
            $clean = trim((string) preg_replace('/\s+/', ' ', $line));
            if (mb_strlen($clean) >= 2) {
                $out[] = $clean;
            }
        }
        return $out;
    }

    /**
     * @param list<string> $lines
     */
    private function detectAmount(array $lines, string $fullText): ?string
    {
        $priorityPatterns = [
            '/(?:grand\s*total|net\s*total|total\s*(?:due|payable|amount|incl|rm|myr)?|amount\s*(?:due|paid|payable)|balance\s*due)\s*[:\-]?\s*(?:rm|myr|\$)?\s*([0-9]{1,6}(?:,[0-9]{3})*\.[0-9]{2})/i',
            '/(?:rm|myr)\s*([0-9]{1,6}(?:,[0-9]{3})*\.[0-9]{2})/i',
        ];
        foreach ($priorityPatterns as $pattern) {
            $found = [];
            foreach ($lines as $line) {
                if (preg_match('/change|cash\s*tender|rounding|gst|sst|tax|discount|subtotal/i', $line)) {
                    continue;
                }
                if (preg_match_all($pattern, $line, $m)) {
                    foreach ($m[1] as $val) {
                        $num = (float) str_replace(',', '', $val);
                        if ($num > 0 && $num < 100000) {
                            $found[] = $num;
                        }
                    }
                }
            }
            if ($found !== []) {
                return number_format(max($found), 2, '.', '');
            }
        }

        if (preg_match_all('/\b([0-9]{1,5}\.[0-9]{2})\b/', $fullText, $allNums)) {
            $nums = array_filter(array_map('floatval', $allNums[1]), static fn (float $v): bool => $v > 0 && $v < 100000);
            if ($nums !== []) {
                return number_format(max($nums), 2, '.', '');
            }
        }
        return null;
    }

    /**
     * @param list<string> $lines
     */
    private function detectMerchant(array $lines): ?string
    {
        foreach (array_slice($lines, 0, 6) as $line) {
            if (preg_match('/^(tax\s+invoice|official\s+receipt|receipt|invoice|tel|phone|date|gst|sst|no\.|www\.|http)/i', $line)) {
                continue;
            }
            if (preg_match('/[A-Za-z]{3,}/', $line) && mb_strlen($line) <= 70) {
                return trim($line, " -:*#|");
            }
        }
        return null;
    }

    private function detectDate(string $text): ?string
    {
        if (preg_match('/\b(\d{4}[-\/]\d{1,2}[-\/]\d{1,2}|\d{1,2}[-\/]\d{1,2}[-\/]\d{2,4}|\d{1,2}\s+(?:Jan|Feb|Mar|Apr|May|Jun|Jul|Aug|Sep|Oct|Nov|Dec)[a-z]*\s+\d{2,4})\b/i', $text, $m)) {
            return $m[1];
        }
        return null;
    }

    private function detectCategory(string $text): ?string
    {
        $lower = strtolower($text);
        foreach (self::CATEGORY_KEYWORDS as $category => $keywords) {
            foreach ($keywords as $kw) {
                if (str_contains($lower, $kw)) {
                    return $category;
                }
            }
        }
        return trim($text) !== '' ? 'Event Supplies & Miscellaneous' : null;
    }

    /**
     * @param list<string> $lines
     */
    private function buildDescription(?string $merchant, ?string $date, ?string $amount, array $lines): string
    {
        $parts = [];
        if ($merchant !== null) {
            $parts[] = 'Purchase at ' . $merchant;
        }
        if ($date !== null) {
            $parts[] = 'on ' . $date;
        }
        if ($amount !== null) {
            $parts[] = '(Total RM ' . $amount . ')';
        }
        if ($parts !== []) {
            return implode(' ', $parts) . ' — society event reimbursement.';
        }
        return $lines !== [] ? mb_substr($lines[0], 0, 120) . ' — society event reimbursement.' : '';
    }
}
