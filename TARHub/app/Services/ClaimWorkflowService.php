<?php
/**
 * ClaimWorkflowService
 *
 * Transactional domain coordinator for Post-Event Expense Claim State Pattern
 * transitions. Enforces role authorization, delegates state mutation to the
 * ExpenseClaim State object, persists status updates, and records immutable
 * audit rows in `claim_status_history` atomically inside a database transaction.
 *
 * @author Lee Kai Sheng
 */
declare(strict_types=1);

namespace App\Services;

use App\Entities\ClaimStatusHistory;
use App\Entities\ExpenseClaim;
use App\Mappers\ClaimStatusHistoryMapper;
use App\Mappers\ExpenseClaimMapper;
use App\Security\AuthenticatedUser;
use App\Security\AuthorizationService;
use App\Security\SocietyContextResolver;
use Core\Database;
use DomainException;
use InvalidArgumentException;
use RuntimeException;
use Throwable;

if (!defined('TARHUB_ROOT')) {
    http_response_code(403);
    exit('Direct access forbidden.');
}

final class ClaimWorkflowService
{
    private Database $db;
    private ExpenseClaimMapper $claimMapper;
    private ClaimStatusHistoryMapper $historyMapper;
    private AuthorizationService $auth;
    private SocietyContextResolver $societyResolver;

    public function __construct(
        Database $db,
        ?ExpenseClaimMapper $claimMapper = null,
        ?ClaimStatusHistoryMapper $historyMapper = null,
        ?AuthorizationService $auth = null,
        ?SocietyContextResolver $societyResolver = null
    ) {
        $this->db = $db;
        $this->claimMapper = $claimMapper ?? new ExpenseClaimMapper($db);
        $this->historyMapper = $historyMapper ?? new ClaimStatusHistoryMapper($db);
        $this->auth = $auth ?? new AuthorizationService();
        $this->societyResolver = $societyResolver ?? SocietyContextResolver::fromDatabase($db);
    }

    public function requestAmendment(ExpenseClaim $claim, string $remarks, ?AuthenticatedUser $actor = null): ClaimStatusHistory
    {
        return $this->executeReviewTransition(
            $claim,
            $actor,
            static function (ExpenseClaim $target, AuthenticatedUser $user) use ($remarks): void {
                $target->requestAmendment($user->getUserId(), $remarks);
            },
            trim($remarks)
        );
    }

    public function resubmit(ExpenseClaim $claim, ?string $note = null, ?AuthenticatedUser $actor = null): ClaimStatusHistory
    {
        $historyRemark = $note !== null && trim($note) !== '' ? trim($note) : 'Amended claim resubmitted.';

        return $this->executeLockedTransition(
            $claim,
            function (ExpenseClaim $lockedClaim) use ($actor): AuthenticatedUser {
                $societyId = $this->societyResolver->resolveExternalSocietyIdForClaim($lockedClaim);
                return $this->auth->requireCanResubmitClaim($lockedClaim, $societyId, $actor);
            },
            static function (ExpenseClaim $target, AuthenticatedUser $user) use ($note): void {
                $target->resubmit($user->getUserId(), $note);
            },
            $historyRemark
        );
    }

    public function approve(ExpenseClaim $claim, ?string $remarks = null, ?AuthenticatedUser $actor = null): ClaimStatusHistory
    {
        $historyRemark = $remarks !== null && trim($remarks) !== '' ? trim($remarks) : 'Approved by Treasurer.';

        return $this->executeReviewTransition(
            $claim,
            $actor,
            static function (ExpenseClaim $target, AuthenticatedUser $user) use ($remarks): void {
                $target->approve($user->getUserId(), $remarks);
            },
            $historyRemark
        );
    }

    public function reject(ExpenseClaim $claim, string $remarks, ?AuthenticatedUser $actor = null): ClaimStatusHistory
    {
        return $this->executeReviewTransition(
            $claim,
            $actor,
            static function (ExpenseClaim $target, AuthenticatedUser $user) use ($remarks): void {
                $target->reject($user->getUserId(), $remarks);
            },
            trim($remarks)
        );
    }

    public function markReimbursed(ExpenseClaim $claim, ?string $remarks = null, ?AuthenticatedUser $actor = null): ClaimStatusHistory
    {
        $historyRemark = $remarks !== null && trim($remarks) !== '' ? trim($remarks) : 'Reimbursement completed.';

        return $this->executeReviewTransition(
            $claim,
            $actor,
            static function (ExpenseClaim $target, AuthenticatedUser $user) use ($remarks): void {
                $target->markReimbursed($user->getUserId(), $remarks);
            },
            $historyRemark
        );
    }

    private function executeReviewTransition(
        ExpenseClaim $claim,
        ?AuthenticatedUser $actor,
        callable $mutator,
        ?string $historyRemarks
    ): ClaimStatusHistory {
        return $this->executeLockedTransition(
            $claim,
            function (ExpenseClaim $lockedClaim) use ($actor): AuthenticatedUser {
                $societyId = $this->societyResolver->resolveExternalSocietyIdForClaim($lockedClaim);
                return $this->auth->requireCanReviewClaim($lockedClaim, $societyId, $actor);
            },
            $mutator,
            $historyRemarks
        );
    }

    /**
     * Lock the claim row via SELECT ... FOR UPDATE, authorize against the fresh row,
     * reject stale-status races, update atomically, and append immutable history.
     */
    private function executeLockedTransition(
        ExpenseClaim $claim,
        callable $authorizer,
        callable $mutator,
        ?string $historyRemarks
    ): ClaimStatusHistory {
        $claimId = $claim->getId();
        if (!$claim->isPersisted() || $claimId === null) {
            throw new InvalidArgumentException('Cannot transition an unpersisted ExpenseClaim.');
        }

        $expectedCallerStatus = $claim->getStatus();
        $startedTransaction = !$this->db->inTransaction();
        if ($startedTransaction) {
            $this->db->beginTransaction();
        }

        try {
            $lockedClaim = $this->claimMapper->findByIdForUpdate($claimId);
            if ($lockedClaim === null) {
                throw new RuntimeException('Expense claim record could not be found.');
            }

            if ($lockedClaim->getStatus() !== $expectedCallerStatus) {
                throw new DomainException(
                    sprintf(
                        'Concurrent claim update detected: caller held "%s" state, database is "%s".',
                        $expectedCallerStatus,
                        $lockedClaim->getStatus()
                    )
                );
            }

            /** @var AuthenticatedUser $user */
            $user = $authorizer($lockedClaim);
            $fromStatus = $lockedClaim->getStatus();

            $mutator($lockedClaim, $user);

            $this->claimMapper->updateWithExpectedStatus($lockedClaim, $fromStatus);

            $history = new ClaimStatusHistory();
            $history->setExpenseClaimId($claimId);
            $history->setFromStatus($fromStatus);
            $history->setToStatus($lockedClaim->getStatus());
            $history->setChangedByUserId($user->getUserId());
            $history->setActorRole($user->getRole());
            $history->setRemarks($historyRemarks);
            $this->historyMapper->insert($history);

            if ($claim !== $lockedClaim) {
                $mutator($claim, $user);
            }

            $existingHistory = $claim->getStatusHistory();
            if (is_array($existingHistory)) {
                $existingHistory[] = $history;
                $claim->setStatusHistory($existingHistory);
            }

            if ($startedTransaction) {
                $this->db->commit();
            }

            return $history;
        } catch (Throwable $e) {
            if ($startedTransaction && $this->db->inTransaction()) {
                $this->db->rollBack();
            }
            $this->claimMapper->clearIdentityMap();
            throw $e;
        }
    }
}
