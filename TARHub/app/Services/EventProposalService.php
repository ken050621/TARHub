<?php
declare(strict_types=1);

namespace App\Services;

use App\Entities\EventProposal;
use App\Entities\EventProposalApproval;
use App\Integrations\FinancialClearanceApiClient;
use App\Integrations\FinancialClearanceClientInterface;
use App\Mappers\EventProposalApprovalMapper;
use App\Mappers\EventProposalMapper;
use App\Mappers\SocietyAccountMapper;
use App\Security\AuthenticatedUser;
use App\Security\AuthorizationService;
use Core\Database;
use Core\Money;
use DateTimeImmutable;
use DomainException;
use InvalidArgumentException;
use RuntimeException;

if (!defined('TARHUB_ROOT')) {
    http_response_code(403);
    exit('Direct access forbidden.');
}

final class EventProposalService
{
    private Database $db;
    private EventProposalMapper $proposalMapper;
    private EventProposalApprovalMapper $approvalMapper;
    private SocietyAccountMapper $accountMapper;
    private AuthorizationService $auth;
    private FinancialClearanceClientInterface $clearance;

    public function __construct(
        Database $db,
        ?EventProposalMapper $proposalMapper = null,
        ?EventProposalApprovalMapper $approvalMapper = null,
        ?SocietyAccountMapper $accountMapper = null,
        ?AuthorizationService $auth = null,
        ?FinancialClearanceClientInterface $clearance = null
    ) {
        $this->db = $db;
        $this->proposalMapper = $proposalMapper ?? new EventProposalMapper($db);
        $this->approvalMapper = $approvalMapper ?? new EventProposalApprovalMapper($db);
        $this->accountMapper = $accountMapper ?? new SocietyAccountMapper($db);
        $this->auth = $auth ?? new AuthorizationService();
        $this->clearance = $clearance ?? new FinancialClearanceApiClient();
    }

    /** @return array{account: ?\App\Entities\SocietyAccount, proposals: array<int, EventProposal>} */
    public function listForSociety(int $externalSocietyId): array
    {
        $account = $this->accountMapper->findActiveByExternalSociety($externalSocietyId);
        if ($account === null || $account->getId() === null) {
            return ['account' => null, 'proposals' => []];
        }
        $proposals = $this->proposalMapper->findBySocietyAccountId($account->getId());
        foreach ($proposals as $proposal) {
            $this->proposalMapper->loadSocietyAccount($proposal, $this->accountMapper);
            $this->proposalMapper->loadApprovals($proposal, $this->approvalMapper->findByProposalId((int) $proposal->getId()));
        }
        return ['account' => $account, 'proposals' => $proposals];
    }

    /** @param array<string, mixed> $input */
    public function submit(array $input, AuthenticatedUser $actor): EventProposal
    {
        $user = $this->auth->requireAnyRole(
            [AuthenticatedUser::ROLE_COMMITTEE, AuthenticatedUser::ROLE_PRESIDENT],
            'submit event proposals',
            $actor
        );
        $societyId = $user->getSocietyId();
        $account = $societyId !== null ? $this->accountMapper->findActiveByExternalSociety($societyId) : null;
        if ($account === null || $account->getId() === null) {
            throw new DomainException('An active society account is required to submit an event proposal.');
        }
        $this->auth->requireSameSociety($user, $account->getExternalSocietyId(), 'event proposal');

        $title = trim((string) ($input['title'] ?? ''));
        $description = trim((string) ($input['description'] ?? ''));
        $venue = trim((string) ($input['venue'] ?? ''));
        $dateRaw = trim((string) ($input['event_date'] ?? ''));
        if ($title === '' || strlen($title) > 180 || $description === '' || strlen($description) > 10000
            || $venue === '' || strlen($venue) > 180) {
            throw new InvalidArgumentException('Title, description, and venue are required and must be within their length limits.');
        }
        $date = DateTimeImmutable::createFromFormat('!Y-m-d', $dateRaw);
        $dateErrors = DateTimeImmutable::getLastErrors();
        if ($date === false || ($dateErrors !== false && ($dateErrors['warning_count'] > 0 || $dateErrors['error_count'] > 0))
            || $date->format('Y-m-d') !== $dateRaw || $date < new DateTimeImmutable('today')) {
            throw new InvalidArgumentException('Event date must be a valid date today or later.');
        }
        $attendance = filter_var($input['expected_attendance'] ?? null, FILTER_VALIDATE_INT);
        if ($attendance === false || $attendance < 1 || $attendance > 100000) {
            throw new InvalidArgumentException('Expected attendance must be between 1 and 100000.');
        }
        try {
            $amount = Money::normalize((string) ($input['requested_amount'] ?? ''));
        } catch (\Throwable) {
            throw new InvalidArgumentException('Requested amount must be a valid positive MYR amount.');
        }
        if (Money::compare($amount, '0.00') <= 0) {
            throw new InvalidArgumentException('Requested amount must be greater than RM 0.00.');
        }

        $proposal = new EventProposal();
        $proposal->setSocietyAccount($account);
        $proposal->setRequestId('EVP-' . strtoupper(bin2hex(random_bytes(12))));
        $proposal->setProposerUserId($user->getUserId());
        $proposal->setProposerName($user->getDisplayName());
        $proposal->setTitle($title);
        $proposal->setDescription($description);
        $proposal->setEventDate($dateRaw);
        $proposal->setVenue($venue);
        $proposal->setExpectedAttendance($attendance);
        $proposal->setRequestedAmount($amount);
        $proposal->setStatus(EventProposal::STAGE_ADVISOR);
        $proposal->setStatusTimestamp((new DateTimeImmutable())->format('Y-m-d H:i:s'));
        $this->proposalMapper->insert($proposal);
        return $proposal;
    }

    /** @return array{proposal: EventProposal, clearance_blocked: bool} */
    public function review(int $id, array $input, AuthenticatedUser $actor): array
    {
        $decision = strtolower(trim((string) ($input['decision'] ?? '')));
        if (!in_array($decision, ['approved', 'rejected'], true)) {
            throw new InvalidArgumentException('Decision must be approved or rejected.');
        }
        $remarks = trim((string) ($input['remarks'] ?? ''));
        if (strlen($remarks) > 1000) {
            throw new InvalidArgumentException('Remarks cannot exceed 1000 characters.');
        }

        return $this->db->transactional(function () use ($id, $actor, $decision, $remarks): array {
            $proposal = $this->proposalMapper->findByIdForUpdate($id);
            if ($proposal === null) {
                throw new DomainException('Event proposal not found.');
            }
            $this->proposalMapper->loadSocietyAccount($proposal, $this->accountMapper);
            $account = $proposal->getSocietyAccount();
            $this->auth->requireSameSociety($actor, $account?->getExternalSocietyId(), 'event proposal');
            if (in_array($proposal->getStatus(), [EventProposal::STATUS_APPROVED, EventProposal::STATUS_REJECTED], true)) {
                throw new DomainException('This event proposal has already completed its approval workflow.');
            }

            $chain = new EventApprovalChain(
                new SocietyAdvisorApprovalHandler(),
                new FinanceApprovalHandler($this->clearance),
                new StudentAffairsApprovalHandler()
            );
            $step = $chain->review($proposal, $actor, $decision, $remarks !== '' ? $remarks : null);
            $clearanceBlocked = $step === 'finance'
                && $decision === 'approved'
                && $proposal->getClearanceDecision() !== 'approved';

            if (!$clearanceBlocked) {
                $approval = new EventProposalApproval();
                $approval->setEventProposal($proposal);
                $approval->setStep($step);
                $approval->setDecision($decision);
                $approval->setActorUserId($actor->getUserId());
                $approval->setActorRole($actor->getRole());
                $approval->setRemarks($remarks !== '' ? $remarks : null);
                $approval->setDecidedAt((new DateTimeImmutable())->format('Y-m-d H:i:s'));
                $this->approvalMapper->insert($approval);
            }
            $proposal->setStatusTimestamp((new DateTimeImmutable())->format('Y-m-d H:i:s'));
            $this->proposalMapper->update($proposal);
            return ['proposal' => $proposal, 'clearance_blocked' => $clearanceBlocked];
        });
    }

    /** @return array<string, mixed>|null */
    public function findPublicStatus(string $requestId): ?array
    {
        if (preg_match('/^EVP-[A-F0-9]{24}$/', $requestId) !== 1) {
            throw new InvalidArgumentException('Invalid event proposal request ID.');
        }
        $proposal = $this->proposalMapper->findByRequestId($requestId);
        if ($proposal === null) {
            return null;
        }
        $this->proposalMapper->loadSocietyAccount($proposal, $this->accountMapper);
        $approved = $proposal->getStatus() === EventProposal::STATUS_APPROVED;
        return [
            'request_id' => $proposal->getRequestId(),
            'request_timestamp' => $proposal->getCreatedAt(),
            'status' => $proposal->getStatus(),
            'status_timestamp' => $proposal->getStatusTimestamp(),
            'proposal' => $approved ? [
                'event_id' => $proposal->getId(),
                'society_id' => $proposal->getSocietyAccount()?->getExternalSocietyId(),
                'title' => $proposal->getTitle(),
                'description' => $proposal->getDescription(),
                'event_date' => $proposal->getEventDate(),
                'venue' => $proposal->getVenue(),
                'expected_attendance' => $proposal->getExpectedAttendance(),
                'requested_amount' => $proposal->getRequestedAmount(),
            ] : null,
        ];
    }
}
