<?php

declare(strict_types=1);

namespace App\Controller\Api;

use App\Controller\Controller;
use App\DTO\Response\IfaResponseDTO;
use App\Exception\WebException;

abstract readonly class ApiController extends Controller
{
    /**
     * @return array<string, mixed>
     */
    protected function jsonBody(): array
    {
        if (isset($GLOBALS['__TARHUB_INTERNAL_BODY']) && is_array($GLOBALS['__TARHUB_INTERNAL_BODY'])) {
            return $GLOBALS['__TARHUB_INTERNAL_BODY'];
        }

        $raw = (string) file_get_contents('php://input');
        if ($raw === '') {
            return [];
        }

        $decoded = json_decode($raw, true);
        if (!is_array($decoded)) {
            throw WebException::badRequest('Malformed JSON payload.');
        }

        return $decoded;
    }

    /**
     * Validates IFA tracking metadata (requestID or timeStamp must be present).
     *
     * @param array<string, mixed> $input
     */
    protected function extractRequestId(array $input = []): string
    {
        $requestId = (string) ($input['requestID'] ?? $_GET['requestID'] ?? '');
        $timestamp = (string) ($input['timeStamp'] ?? $_GET['timeStamp'] ?? '');

        if ($requestId === '' && $timestamp === '') {
            throw WebException::badRequest('IFA compliance error: requestID or timeStamp is required.');
        }

        return $requestId !== '' ? $requestId : 'REQ-' . substr(hash('sha256', $timestamp), 0, 12);
    }

    /**
     * @param array<string, mixed> $data
     */
    protected function ok(array $data, string $message = 'OK', string $requestId = ''): IfaResponseDTO
    {
        return IfaResponseDTO::success($data, $message, $requestId);
    }

    /**
     * @param array<string, mixed> $data
     */
    protected function fail(string $message, array $data = [], string $requestId = ''): IfaResponseDTO
    {
        return IfaResponseDTO::fail($message, $data, $requestId);
    }
}
