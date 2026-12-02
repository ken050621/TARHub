<?php
/**
 * SponsorshipService
 *
 * Manages sponsorship listing, creation, payment status updates, cash tranche
 * collection ledger writes, and AES-256-GCM encryption via SensitiveFinancialDataService.
 * Strictly masks sensitive values in standard views and enforces society ownership.
 *
 * @author Lee Kai Sheng
 */
declare(strict_types=1);

namespace App\Services;

use App\Entities\SocietyAccount;
use App\Entities\Sponsorship;
use App\Entities\TreasuryTransaction;
use App\Mappers\EventBudgetMapper;
use App\Mappers\SocietyAccountMapper;
use App\Mappers\SponsorshipMapper;
use App\Mappers\TreasuryTransactionMapper;
use App\Security\AuthenticatedUser;
use App\Security\AuthorizationService;
use App\Security\SocietyContextResolver;
use Core\Database;
use Core\Money;
use DateTimeImmutable;
use DomainException;
use InvalidArgumentException;

if (!defined('TARHUB_ROOT')) {
    http_response_code(403);
    exit('Direct access forbidden.');
}

final class SponsorshipService
{
    private Database $db;
    private SocietyAccountMapper $accountMapper;
    private EventBudgetMapper $budgetMapper;
    private SponsorshipMapper $sponsorshipMapper;
    private TreasuryTransactionMapper $txMapper;
    private AuthorizationService $auth;
    private SensitiveFinancialDataService $sensitiveData;

    public function __construct(
        Database $db,
        ?SocietyAccountMapper $accountMapper = null,
        ?EventBudgetMapper $budgetMapper = null,
        ?SponsorshipMapper $sponsorshipMapper = null,
        ?TreasuryTransactionMapper $txMapper = null,
        ?AuthorizationService $auth = null,
        ?SensitiveFinancialDataService $sensitiveData = null
    ) {
        $this->db = $db;
        $this->accountMapper = $accountMapper ?? new SocietyAccountMapper($db);
        $this->budgetMapper = $budgetMapper ?? new EventBudgetMapper($db);
        $this->sponsorshipMapper = $sponsorshipMapper ?? new SponsorshipMapper($db);
        $this->txMapper = $txMapper ?? new TreasuryTransactionMapper($db);
        $this->auth = $auth ?? new AuthorizationService();
        $resolver = new SocietyContextResolver($this->budgetMapper, $this->accountMapper);
        $this->sensitiveData = $sensitiveData ?? new SensitiveFinancialDataService(null, $this->auth, $resolver);
    }

    /**
     * Load sponsorship list & KPI summary with ONLY masked contact/banking strings.
     *
     * @return array<string, mixed>
     */
    public function listSponsorshipsForSociety(int $externalSocietyId): array
    {
        /** @var ?SocietyAccount $account */
        $account = $this->accountMapper->findActiveByExternalSociety($externalSocietyId);
        if ($account === null) {
            return [
                'account'        => null,
                'sponsorships'   => [],
                'events'         => [],
                'totalPledged'   => '0.00',
                'cashCollected'  => '0.00',
                'cashPending'    => '0.00',
                'inKindTotal'    => '0.00',
                'cashPaidPct'    => 0.0,
                'inKindPct'      => 0.0,
                'cashPendingPct' => 0.0,
            ];
        }

        $accountId = (int) $account->getId();
        $sponsors = $this->sponsorshipMapper->findBySocietyAccountId($accountId);
        $collectedMap = $this->sponsorshipMapper->calculateCollectedCashMap($accountId);
        $budgets = $this->budgetMapper->findBySocietyAccountId($accountId);
        $budgetTitles = [];
        foreach ($budgets as $b) {
            $budgetTitles[(int) $b->getId()] = $b->getEventTitleSnapshot();
        }

        $rows = [];
        $totalPledged = '0.00';
        $cashPledged = '0.00';
        $cashCollected = '0.00';
        $inKindTotal = '0.00';

        foreach ($sponsors as $sp) {
            $spId = (int) $sp->getId();
            $received = $sp->getContributionType() === 'cash'
                ? ($collectedMap[$spId] ?? '0.00')
                : $sp->getInKindFulfilledAmount();

            if ($sp->getPaymentStatus() !== 'cancelled') {
                $totalPledged = Money::add($totalPledged, $sp->getPledgedAmount());
                if ($sp->getContributionType() === 'cash') {
                    $cashPledged = Money::add($cashPledged, $sp->getPledgedAmount());
                    $cashCollected = Money::add($cashCollected, $received);
                } else {
                    $inKindTotal = Money::add($inKindTotal, $sp->getInKindFulfilledAmount());
                }
            }

            $pct = Money::compare($sp->getPledgedAmount(), '0.00') > 0
                ? min(100, (int) round(((float) $received / (float) $sp->getPledgedAmount()) * 100.0))
                : 0;

            $rows[] = [
                'sponsorship'     => $sp,
                'received_amount' => $received,
                'fulfillment_pct' => $pct,
                'event_title'     => $sp->getEventBudgetId() !== null
                    ? ($budgetTitles[$sp->getEventBudgetId()] ?? 'General Society Pool')
                    : 'General Society Pool',
            ];
        }

        $cashPending = Money::sub($cashPledged, $cashCollected);
        if (Money::compare($cashPending, '0.00') < 0) {
            $cashPending = '0.00';
        }

        $denom = (float) $totalPledged;
        $cashPaidPct = $denom > 0 ? round(((float) $cashCollected / $denom) * 100.0, 1) : 0.0;
        $inKindPct = $denom > 0 ? round(((float) $inKindTotal / $denom) * 100.0, 1) : 0.0;
        $cashPendingPct = $denom > 0 ? max(0.0, round(100.0 - $cashPaidPct - $inKindPct, 1)) : 0.0;

        return [
            'account'        => $account,
            'sponsorships'   => $rows,
            'events'         => $budgets,
            'totalPledged'   => $totalPledged,
            'cashCollected'  => $cashCollected,
            'cashPending'    => $cashPending,
            'inKindTotal'    => $inKindTotal,
            'cashPaidPct'    => $cashPaidPct,
            'inKindPct'      => $inKindPct,
            'cashPendingPct' => $cashPendingPct,
        ];
    }

    /**
     * Create a new Sponsorship record, encrypting banking/contact payload with AES-256-GCM.
     *
     * @param array<string, mixed> $input
     */
    public function createSponsorship(array $input, ?AuthenticatedUser $actor = null): Sponsorship
    {
        $user = $this->auth->requireAnyRole([AuthenticatedUser::ROLE_TREASURER], 'record sponsorship pledges', $actor);
        $externalSocietyId = $user->getSocietyId();
        $account = $externalSocietyId !== null
            ? $this->accountMapper->findActiveByExternalSociety($externalSocietyId)
            : null;
        if ($account === null || $account->getId() === null) {
            throw new DomainException('Active society account not found.');
        }
        $this->auth->requireSameSociety($user, $account->getExternalSocietyId(), 'sponsorship');

        $orgName = trim((string) ($input['organization_name'] ?? ''));
        $tier = strtolower(trim((string) ($input['tier'] ?? 'silver')));
        $type = strtolower(trim((string) ($input['contribution_type'] ?? 'cash')));
        $pledged = Money::normalize((string) ($input['pledged_amount'] ?? '0'));
        $mouRef = trim((string) ($input['mou_reference'] ?? ''));
        $sponsorCode = strtoupper(trim((string) ($input['sponsor_code'] ?? '')));

        if ($orgName === '') {
            throw new InvalidArgumentException('Sponsor organization name is required.');
        }
        if ($sponsorCode === '') {
            $sponsorCode = 'SPN-' . date('Y') . '-' . strtoupper(bin2hex(random_bytes(2)));
        }
        if (Money::compare($pledged, '0.00') <= 0) {
            throw new InvalidArgumentException('Pledged sponsorship amount must be greater than zero.');
        }

        $eventBudgetId = isset($input['event_budget_id']) && $input['event_budget_id'] !== ''
            ? (int) $input['event_budget_id']
            : null;
        if ($eventBudgetId !== null) {
            $budget = $this->budgetMapper->findById($eventBudgetId);
            if ($budget === null || $budget->getSocietyAccountId() !== (int) $account->getId()) {
                throw new InvalidArgumentException('Selected event budget does not belong to this society.');
            }
        }

        $initialPaid = Money::normalize((string) ($input['initial_payment_amount'] ?? '0'));
        if (Money::compare($initialPaid, '0.00') < 0 || Money::compare($initialPaid, $pledged) > 0) {
            throw new InvalidArgumentException('Initial received amount must be between 0.00 and pledged amount.');
        }

        return $this->db->transactional(function () use (
            $account,
            $user,
            $orgName,
            $tier,
            $type,
            $pledged,
            $mouRef,
            $sponsorCode,
            $eventBudgetId,
            $initialPaid,
            $input
        ): Sponsorship {
            if ($this->sponsorshipMapper->findBySponsorCode($sponsorCode) !== null) {
                throw new DomainException('Sponsor code already exists: ' . $sponsorCode);
            }

            $sp = new Sponsorship();
            $sp->setSocietyAccount($account);
            $sp->setEventBudgetId($eventBudgetId);
            $sp->setSponsorCode($sponsorCode);
            $sp->setOrganizationName($orgName);
            $sp->setTier($tier);
            $sp->setContributionType($type);
            $sp->setMouReference($mouRef !== '' ? $mouRef : null);
            $sp->setPledgedAmount($pledged);
            $sp->setDueDate(!empty($input['due_date']) ? trim((string) $input['due_date']) : null);
            $sp->setLiaisonName(!empty($input['liaison_name']) ? trim((string) $input['liaison_name']) : null);
            $sp->setDeliverablesNotes(!empty($input['deliverables_notes']) ? trim((string) $input['deliverables_notes']) : null);
            $sp->setRecordedByUserId($user->getUserId());

            if ($type === 'in_kind') {
                $sp->setInKindFulfilledAmount($initialPaid);
                $sp->setPaymentStatus(
                    Money::compare($initialPaid, $pledged) === 0 ? 'in_kind_fulfilled' : 'pledged'
                );
            } else {
                $sp->setPaymentStatus(
                    Money::compare($initialPaid, '0.00') === 0
                        ? 'pledged'
                        : (Money::compare($initialPaid, $pledged) === 0 ? 'paid' : 'partial')
                );
            }

            // Encrypt any sensitive liaison or banking details via AES-256-GCM
            $email = isset($input['liaison_email']) ? trim((string) $input['liaison_email']) : '';
            $phone = isset($input['liaison_phone']) ? trim((string) $input['liaison_phone']) : '';
            $bankName = isset($input['bank_name']) ? trim((string) $input['bank_name']) : '';
            $bankAcct = isset($input['bank_account_number']) ? trim((string) $input['bank_account_number']) : '';
            if ($email !== '' || $phone !== '' || $bankAcct !== '') {
                $this->sensitiveData->protectSponsorship(
                    $sp,
                    $email !== '' ? $email : null,
                    $phone !== '' ? $phone : null,
                    $bankName !== '' ? $bankName : null,
                    $bankAcct !== '' ? $bankAcct : null,
                    $user
                );
            } elseif ($bankName !== '') {
                $sp->setBankName($bankName);
            }

            $this->sponsorshipMapper->insert($sp);

            // Insert ledger cash inflow row if initial cash installment received
            if ($type === 'cash' && Money::compare($initialPaid, '0.00') > 0) {
                $this->insertCashInflowTransaction(
                    (int) $account->getId(),
                    $eventBudgetId,
                    (int) $sp->getId(),
                    $initialPaid,
                    'Sponsorship cash receipt for ' . $orgName,
                    trim((string) ($input['payment_reference'] ?? $sponsorCode)),
                    $user->getUserId()
                );
            }

            return $sp;
        });
    }

    /**
     * Update non-ledger metadata, optional re-encrypted sensitive fields, or status safely.
     *
     * @param array<string, mixed> $input
     */
    public function updateSponsorship(int $sponsorshipId, array $input, ?AuthenticatedUser $actor = null): Sponsorship
    {
        $user = $this->auth->requireAnyRole([AuthenticatedUser::ROLE_TREASURER], 'update sponsorship records', $actor);

        return $this->db->transactional(function () use ($sponsorshipId, $input, $user): Sponsorship {
            $sp = $this->sponsorshipMapper->findByIdForUpdate($sponsorshipId);
            if ($sp === null) {
                throw new InvalidArgumentException('Sponsorship record not found.');
            }

            $account = $this->accountMapper->findById($sp->getSocietyAccountId());
            if ($account === null) {
                throw new DomainException('Parent society account not found.');
            }
            $this->auth->requireSameSociety($user, $account->getExternalSocietyId(), 'sponsorship record');
            $sp->setSocietyAccount($account);

            if (isset($input['due_date'])) {
                $sp->setDueDate(trim((string) $input['due_date']) ?: null);
            }
            if (isset($input['liaison_name'])) {
                $sp->setLiaisonName(trim((string) $input['liaison_name']) ?: null);
            }
            if (isset($input['deliverables_notes'])) {
                $sp->setDeliverablesNotes(trim((string) $input['deliverables_notes']) ?: null);
            }
            if (isset($input['tier']) && $input['tier'] !== '') {
                $sp->setTier(strtolower(trim((string) $input['tier'])));
            }
            if (isset($input['payment_status']) && $input['payment_status'] === 'cancelled') {
                $collected = $this->sponsorshipMapper->calculateCollectedForSponsorship($sponsorshipId);
                if (Money::compare($collected, '0.00') > 0) {
                    throw new DomainException('Cannot cancel a sponsorship that already recorded cash inflows.');
                }
                $sp->setPaymentStatus('cancelled');
            }
            if ($sp->getContributionType() === 'in_kind' && isset($input['in_kind_fulfilled_amount'])) {
                $fulfilled = Money::normalize((string) $input['in_kind_fulfilled_amount']);
                if (Money::compare($fulfilled, $sp->getPledgedAmount()) > 0) {
                    throw new DomainException('In-kind fulfilled value cannot exceed pledged amount.');
                }
                $sp->setInKindFulfilledAmount($fulfilled);
                if (Money::compare($fulfilled, $sp->getPledgedAmount()) === 0) {
                    $sp->setPaymentStatus('in_kind_fulfilled');
                }
            }

            $clearEmail = $this->isTruthyFlag($input['clear_liaison_email'] ?? null);
            $clearPhone = $this->isTruthyFlag($input['clear_liaison_phone'] ?? null);
            $clearBankName = $this->isTruthyFlag($input['clear_bank_name'] ?? null);
            $clearBankAcct = $this->isTruthyFlag($input['clear_bank_account_number'] ?? null);

            $email = isset($input['liaison_email']) ? trim((string) $input['liaison_email']) : '';
            $phone = isset($input['liaison_phone']) ? trim((string) $input['liaison_phone']) : '';
            $bankName = isset($input['bank_name']) ? trim((string) $input['bank_name']) : '';
            $bankAcct = isset($input['bank_account_number']) ? trim((string) $input['bank_account_number']) : '';

            $clearFields = [];
            if ($clearEmail) {
                $clearFields['liaison_email'] = true;
            }
            if ($clearPhone) {
                $clearFields['liaison_phone'] = true;
            }
            if ($clearBankName) {
                $clearFields['bank_name'] = true;
            }
            if ($clearBankAcct) {
                $clearFields['bank_account_number'] = true;
            }

            if ($email !== '' || $phone !== '' || $bankName !== '' || $bankAcct !== '' || $clearFields !== []) {
                $this->sensitiveData->protectSponsorship(
                    $sp,
                    $email !== '' ? $email : null,
                    $phone !== '' ? $phone : null,
                    $bankName !== '' ? $bankName : null,
                    $bankAcct !== '' ? $bankAcct : null,
                    $user,
                    $clearFields
                );
            }

            $this->sponsorshipMapper->update($sp);
            return $sp;
        });
    }

    private function isTruthyFlag(mixed $value): bool
    {
        if (is_bool($value)) {
            return $value;
        }
        if (is_int($value)) {
            return $value === 1;
        }
        if (is_string($value)) {
            return in_array(strtolower(trim($value)), ['1', 'true', 'yes', 'on'], true);
        }
        return false;
    }

    /**
     * Record a verified sponsorship cash tranche into `treasury_transactions` atomically.
     */
    public function recordCashPayment(
        int $sponsorshipId,
        string $amount,
        string $paymentChannel = 'bank',
        string $externalReference = '',
        ?AuthenticatedUser $actor = null
    ): Sponsorship {
        $user = $this->auth->requireAnyRole([AuthenticatedUser::ROLE_TREASURER], 'record sponsorship cash receipts', $actor);
        $normAmount = Money::normalize($amount);
        if (Money::compare($normAmount, '0.00') <= 0) {
            throw new InvalidArgumentException('Sponsorship payment amount must be greater than RM 0.00.');
        }

        return $this->db->transactional(function () use (
            $sponsorshipId,
            $normAmount,
            $paymentChannel,
            $externalReference,
            $user
        ): Sponsorship {
            $sp = $this->sponsorshipMapper->findByIdForUpdate($sponsorshipId);
            if ($sp === null) {
                throw new InvalidArgumentException('Sponsorship record not found.');
            }

            $account = $this->accountMapper->findById($sp->getSocietyAccountId());
            if ($account === null) {
                throw new DomainException('Parent society account not found.');
            }
            $this->auth->requireSameSociety($user, $account->getExternalSocietyId(), 'sponsorship payment');

            if ($sp->getContributionType() !== 'cash') {
                throw new DomainException('Cash payments can only be recorded for cash-type sponsorships.');
            }
            if ($sp->getPaymentStatus() === 'cancelled' || $sp->getPaymentStatus() === 'paid') {
                throw new DomainException('Sponsorship cannot accept cash inflows while in "' . $sp->getPaymentStatus() . '" status.');
            }

            $collected = $this->sponsorshipMapper->calculateCollectedForSponsorship($sponsorshipId);
            $newCollected = Money::add($collected, $normAmount);
            if (Money::compare($newCollected, $sp->getPledgedAmount()) > 0) {
                throw new DomainException(
                    sprintf(
                        'Payment exceeds remaining balance due (%s).',
                        Money::formatMyr(Money::sub($sp->getPledgedAmount(), $collected))
                    )
                );
            }

            $this->insertCashInflowTransaction(
                $sp->getSocietyAccountId(),
                $sp->getEventBudgetId(),
                $sponsorshipId,
                $normAmount,
                'Sponsorship tranche receipt from ' . $sp->getOrganizationName(),
                $externalReference !== '' ? $externalReference : $sp->getSponsorCode(),
                $user->getUserId(),
                $paymentChannel
            );

            $sp->setPaymentStatus(
                Money::compare($newCollected, $sp->getPledgedAmount()) === 0 ? 'paid' : 'partial'
            );
            $this->sponsorshipMapper->update($sp);

            return $sp;
        });
    }

    private function insertCashInflowTransaction(
        int $societyAccountId,
        ?int $eventBudgetId,
        int $sponsorshipId,
        string $amount,
        string $description,
        string $externalRef,
        int $actorUserId,
        string $paymentChannel = 'bank'
    ): void {
        $tx = new TreasuryTransaction();
        $tx->setSocietyAccountId($societyAccountId);
        $tx->setEventBudgetId($eventBudgetId);
        $tx->setSponsorshipId($sponsorshipId);
        $tx->setDirection(TreasuryTransaction::DIRECTION_INFLOW);
        $tx->setSourceType('sponsorship_cash');
        $tx->setPaymentChannel($paymentChannel);
        $tx->setAmount($amount);
        $tx->setDescription($description);
        $tx->setExternalReference($externalRef !== '' ? $externalRef : null);
        $tx->setOccurredAt((new DateTimeImmutable('now'))->format('Y-m-d H:i:s'));
        $tx->setRecordedByUserId($actorUserId);
        $this->txMapper->insert($tx);
    }
}
