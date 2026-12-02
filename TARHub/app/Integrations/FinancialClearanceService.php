<?php
/**
 * FinancialClearanceService
 *
 * Exposes Module 5 Financial Clearance verification for Module 2 (Event Creation)
 * with idempotency via unique `request_id`, request/response timestamp tracking,
 * live available balance calculation (cash balance minus unpaid approved claims),
 * and append-only audit logging in `clearance_api_logs`.
 *
 * @author Lee Kai Sheng
 */
declare(strict_types=1);

namespace App\Integrations;

use App\Entities\ClearanceApiLog;
use App\Entities\SocietyAccount;
use App\Mappers\ClearanceApiLogMapper;
use App\Mappers\SocietyAccountMapper;
use Core\Database;
use Core\Money;
use DateTimeImmutable;
use DomainException;
use InvalidArgumentException;
use PDOException;
use Throwable;

if (!defined('TARHUB_ROOT')) {
    http_response_code(403);
    exit('Direct access forbidden.');
}

final class FinancialClearanceService
{
    private Database $db;
    private SocietyAccountMapper $accountMapper;
    private ClearanceApiLogMapper $logMapper;

    public function __construct(
        Database $db,
        ?SocietyAccountMapper $accountMapper = null,
        ?ClearanceApiLogMapper $logMapper = null
    ) {
        $this->db = $db;
        $this->accountMapper = $accountMapper ?? new SocietyAccountMapper($db);
        $this->logMapper = $logMapper ?? new ClearanceApiLogMapper($db);
    }

    /**
     * Evaluate and audit a Financial Clearance API request from Module 2.
     *
     * @param array<string, mixed> $payload
     * @return array<string, mixed>
     */
    public function evaluateClearance(array $payload): array
    {
        $requestId = $this->normalizeRequestId((string) ($payload['request_id'] ?? ''));
        $requestTimestamp = $this->normalizeTimestamp(
            isset($payload['request_timestamp'])
                ? (string) $payload['request_timestamp']
                : (isset($payload['timestamp']) ? (string) $payload['timestamp'] : '')
        );
        $callerModule = trim((string) ($payload['caller_module'] ?? 'module2'));
        if ($callerModule === '' || strlen($callerModule) > 40) {
            $callerModule = 'module2';
        }

        $externalSocietyId = isset($payload['external_society_id']) ? (int) $payload['external_society_id'] : 0;
        $externalEventId = isset($payload['external_event_id']) && $payload['external_event_id'] !== ''
            ? (int) $payload['external_event_id']
            : null;
        if ($externalEventId !== null && $externalEventId <= 0) {
            $externalEventId = null;
        }

        $rawAmount = $payload['requested_amount'] ?? null;
        $normalizedAmount = '0.00';
        $amountValid = true;
        try {
            if (!is_string($rawAmount) && !is_int($rawAmount) && !is_float($rawAmount)) {
                throw new InvalidArgumentException('Missing requested_amount.');
            }
            $normalizedAmount = Money::normalize((string) $rawAmount);
            if (Money::compare($normalizedAmount, '0.00') <= 0) {
                $amountValid = false;
                $normalizedAmount = '0.00';
            }
        } catch (Throwable) {
            $amountValid = false;
            $normalizedAmount = '0.00';
        }

        // Return idempotent logged decision if request_id exists and payloads match; reject mismatched retries with 409.
        $existing = $this->logMapper->findByRequestId($requestId);
        if ($existing !== null) {
            $this->assertIdempotentPayloadMatches($existing, $externalSocietyId, $normalizedAmount, $amountValid);
            return $this->formatApiResponse($existing, true);
        }

        $hadOuterTx = $this->db->inTransaction();
        if ($hadOuterTx) {
            $this->db->getConnection()->exec('SAVEPOINT tarhub_clearance_sp');
        } else {
            $this->db->beginTransaction();
        }

        try {
            $this->logMapper->clearIdentityMap();
            $existingInsideTx = $this->logMapper->findByRequestId($requestId);
            if ($existingInsideTx !== null) {
                $this->assertIdempotentPayloadMatches($existingInsideTx, $externalSocietyId, $normalizedAmount, $amountValid);
                if ($hadOuterTx) {
                    $this->db->getConnection()->exec('RELEASE SAVEPOINT tarhub_clearance_sp');
                } else {
                    $this->db->commit();
                }
                return $this->formatApiResponse($existingInsideTx, true);
            }

            $responseTs = (new DateTimeImmutable('now'))->format('Y-m-d H:i:s');
            $log = new ClearanceApiLog();
            $log->setRequestId($requestId);
            $log->setRequestTimestamp($requestTimestamp);
            $log->setExternalSocietyId(max(0, $externalSocietyId));
            $log->setExternalEventId($externalEventId);
            $log->setRequestedAmount($normalizedAmount);
            $log->setCallerModule($callerModule);
            $log->setResponseTimestamp($responseTs);

            if ($externalSocietyId <= 0 || !$amountValid) {
                $log->setSocietyAccountId(null);
                $log->setAvailableBalanceSnapshot(null);
                $log->setDecisionStatus('invalid_request');
                $log->setResponseStatus('HTTP_422_INVALID_REQUEST');
                $log->setRemarks('Positive external_society_id and requested_amount (> 0.00) are required.');
                $this->logMapper->insert($log);
                if ($hadOuterTx) {
                    $this->db->getConnection()->exec('RELEASE SAVEPOINT tarhub_clearance_sp');
                } else {
                    $this->db->commit();
                }
                return $this->formatApiResponse($log, false);
            }

            /** @var ?SocietyAccount $account */
            $account = $this->accountMapper->findActiveByExternalSociety($externalSocietyId);
            if ($account === null || $account->getId() === null) {
                $log->setSocietyAccountId(null);
                $log->setAvailableBalanceSnapshot(null);
                $log->setDecisionStatus('society_not_found');
                $log->setResponseStatus('HTTP_404_SOCIETY_NOT_FOUND');
                $log->setRemarks('No active society treasury account found for external_society_id=' . $externalSocietyId);
                $this->logMapper->insert($log);
                if ($hadOuterTx) {
                    $this->db->getConnection()->exec('RELEASE SAVEPOINT tarhub_clearance_sp');
                } else {
                    $this->db->commit();
                }
                return $this->formatApiResponse($log, false);
            }

            // Lock society row during availability calculation so concurrent clearance calls serialize cleanly.
            $lockedAccount = $this->accountMapper->findByIdForUpdate((int) $account->getId()) ?? $account;
            $cashBalance = $this->accountMapper->calculateCurrentBalance($lockedAccount);
            $approvedUnpaid = $this->accountMapper->calculateApprovedUnpaidClaims($lockedAccount);
            $availableLiquid = Money::sub($cashBalance, $approvedUnpaid);

            $log->setSocietyAccountId($lockedAccount->getId());
            $log->setAvailableBalanceSnapshot($availableLiquid);

            if (Money::compare($availableLiquid, $normalizedAmount) >= 0) {
                $log->setDecisionStatus('approved');
                $log->setResponseStatus('HTTP_200_CLEARED');
                $log->setRemarks('Sufficient liquid balance (cash minus approved unpaid claims) available.');
            } else {
                $log->setDecisionStatus('insufficient_funds');
                $log->setResponseStatus('HTTP_409_INSUFFICIENT_FUNDS');
                $log->setRemarks('Requested amount exceeds available liquid treasury balance.');
            }

            $this->logMapper->insert($log);
            if ($hadOuterTx) {
                $this->db->getConnection()->exec('RELEASE SAVEPOINT tarhub_clearance_sp');
            } else {
                $this->db->commit();
            }
            return $this->formatApiResponse($log, false);
        } catch (PDOException $e) {
            if ($hadOuterTx) {
                $this->db->getConnection()->exec('ROLLBACK TO SAVEPOINT tarhub_clearance_sp');
                $this->db->getConnection()->exec('RELEASE SAVEPOINT tarhub_clearance_sp');
            } elseif ($this->db->inTransaction()) {
                $this->db->rollBack();
            }

            if ($this->isUniqueRequestIdViolation($e)) {
                $this->logMapper->clearIdentityMap();
                $winner = $this->logMapper->findByRequestId($requestId);
                if ($winner !== null) {
                    $this->assertIdempotentPayloadMatches($winner, $externalSocietyId, $normalizedAmount, $amountValid);
                    return $this->formatApiResponse($winner, true);
                }
            }
            throw $e;
        } catch (Throwable $e) {
            if ($hadOuterTx) {
                $this->db->getConnection()->exec('ROLLBACK TO SAVEPOINT tarhub_clearance_sp');
                $this->db->getConnection()->exec('RELEASE SAVEPOINT tarhub_clearance_sp');
            } elseif ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }
    }

    private function assertIdempotentPayloadMatches(
        ClearanceApiLog $existing,
        int $externalSocietyId,
        string $normalizedAmount,
        bool $amountValid
    ): void {
        $incomingSociety = max(0, $externalSocietyId);
        $societyMatches = $existing->getExternalSocietyId() === $incomingSociety;
        $amountMatches = Money::compare($existing->getRequestedAmount(), $normalizedAmount) === 0;
        $validityMatches = $amountValid || $existing->getDecisionStatus() === 'invalid_request';

        if (!$societyMatches || !$amountMatches || !$validityMatches) {
            throw new DomainException(
                sprintf(
                    'Idempotency conflict: request_id "%s" was already submitted with different society_id or requested_amount.',
                    $existing->getRequestId()
                )
            );
        }
    }

    private function isUniqueRequestIdViolation(PDOException $e): bool
    {
        $sqlState = (string) $e->getCode();
        $driverCode = (int) ($e->errorInfo[1] ?? 0);
        return $sqlState === '23000' || $driverCode === 1062;
    }

    /**
     * @return array<int, ClearanceApiLog>
     */
    public function getLogsForSociety(int $societyAccountId, int $limit = 15): array
    {
        $all = $this->logMapper->findAll('id DESC', $limit);
        return array_values(array_filter(
            $all,
            static fn (ClearanceApiLog $entry): bool => $entry->getSocietyAccountId() === $societyAccountId
        ));
    }

    private function normalizeRequestId(string $raw): string
    {
        $trimmed = trim($raw);
        if ($trimmed !== '' && preg_match('/^[a-zA-Z0-9._\-]{4,64}$/', $trimmed) === 1) {
            return $trimmed;
        }
        if ($trimmed === '') {
            return 'CLR-' . strtoupper(bin2hex(random_bytes(8)));
        }
        throw new InvalidArgumentException('Invalid request_id format (use 4-64 alphanumeric, dot, underscore, or hyphen characters).');
    }

    private function normalizeTimestamp(string $raw): string
    {
        $trimmed = trim($raw);
        if ($trimmed === '') {
            return (new DateTimeImmutable('now'))->format('Y-m-d H:i:s');
        }
        try {
            return (new DateTimeImmutable($trimmed))->format('Y-m-d H:i:s');
        } catch (Throwable) {
            return (new DateTimeImmutable('now'))->format('Y-m-d H:i:s');
        }
    }

    /**
     * @return array<string, mixed>
     */
    private function formatApiResponse(ClearanceApiLog $log, bool $replayed): array
    {
        return [
            'status'                     => $log->getDecisionStatus() === 'approved' ? 'approved' : 'declined',
            'idempotent_replay'          => $replayed,
            'request_id'                 => $log->getRequestId(),
            'request_timestamp'          => $log->getRequestTimestamp(),
            'external_society_id'        => $log->getExternalSocietyId(),
            'external_event_id'          => $log->getExternalEventId(),
            'requested_amount'           => $log->getRequestedAmount(),
            'available_balance_snapshot' => $log->getAvailableBalanceSnapshot(),
            'decision_status'            => $log->getDecisionStatus(),
            'response_status'            => $log->getResponseStatus(),
            'response_timestamp'         => $log->getResponseTimestamp(),
            'remarks'                    => $log->getRemarks(),
        ];
    }
}
