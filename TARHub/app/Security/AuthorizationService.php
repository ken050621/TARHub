<?php
/**
 * AuthorizationService
 *
 * Reusable Role-Based Access Control (RBAC) & resource ownership guard for
 * Module 5 financial operations, claim approvals, receipt access, and decryption
 * of protected sponsorship/banking records.
 *
 * @author Lee Kai Sheng
 */
declare(strict_types=1);

namespace App\Security;

use App\Entities\ExpenseClaim;

if (!defined('TARHUB_ROOT')) {
    http_response_code(403);
    exit('Direct access forbidden.');
}

final class AuthorizationService
{
    private IdentityProviderInterface $identityProvider;

    public function __construct(?IdentityProviderInterface $identityProvider = null)
    {
        $this->identityProvider = $identityProvider ?? new SessionIdentityProvider();
    }

    public function getIdentityProvider(): IdentityProviderInterface
    {
        return $this->identityProvider;
    }

    public function requireAuthenticated(): AuthenticatedUser
    {
        return $this->identityProvider->requireAuthenticatedUser();
    }

    /**
     * @param array<int, string> $allowedRoles
     */
    public function requireAnyRole(array $allowedRoles, string $action = 'perform this financial action', ?AuthenticatedUser $actor = null): AuthenticatedUser
    {
        $user = $actor ?? $this->requireAuthenticated();
        if (!$user->hasRole(...$allowedRoles)) {
            throw new AuthorizationException(
                sprintf('Role "%s" is not authorized to %s.', $user->getRole(), $action)
            );
        }
        return $user;
    }

    public function isSameSociety(AuthenticatedUser $actor, ?int $targetExternalSocietyId): bool
    {
        $actorSocietyId = $actor->getSocietyId();
        return $actorSocietyId !== null
            && $actorSocietyId > 0
            && $targetExternalSocietyId !== null
            && $targetExternalSocietyId > 0
            && $actorSocietyId === $targetExternalSocietyId;
    }

    public function requireSameSociety(
        AuthenticatedUser $actor,
        ?int $targetExternalSocietyId,
        string $resource = 'financial record'
    ): void {
        $actorSocietyId = $actor->getSocietyId();
        if ($actorSocietyId === null || $actorSocietyId <= 0 || $targetExternalSocietyId === null || $targetExternalSocietyId <= 0) {
            throw new AuthorizationException(
                sprintf('Verified society context is required to access this %s.', $resource)
            );
        }

        if ($actorSocietyId !== $targetExternalSocietyId) {
            throw new AuthorizationException(
                sprintf('Cross-society access denied for this %s.', $resource)
            );
        }
    }

    public function canReviewClaim(AuthenticatedUser $actor, ExpenseClaim $claim, ?int $targetExternalSocietyId): bool
    {
        return $actor->isTreasurer()
            && $actor->getUserId() !== $claim->getClaimantUserId()
            && $this->isSameSociety($actor, $targetExternalSocietyId);
    }

    public function requireCanReviewClaim(
        ExpenseClaim $claim,
        ?int $targetExternalSocietyId,
        ?AuthenticatedUser $actor = null
    ): AuthenticatedUser {
        $user = $this->requireAnyRole(
            [AuthenticatedUser::ROLE_TREASURER],
            'review or approve expense claims',
            $actor
        );

        $this->requireSameSociety($user, $targetExternalSocietyId, 'expense claim');

        if ($user->getUserId() === $claim->getClaimantUserId()) {
            throw new AuthorizationException('Users are not allowed to review or approve their own claims.');
        }

        return $user;
    }

    public function requireCanResubmitClaim(
        ExpenseClaim $claim,
        ?int $targetExternalSocietyId,
        ?AuthenticatedUser $actor = null
    ): AuthenticatedUser {
        $user = $actor ?? $this->requireAuthenticated();
        $this->requireSameSociety($user, $targetExternalSocietyId, 'expense claim');

        if ($user->getUserId() !== $claim->getClaimantUserId()) {
            throw new AuthorizationException('Only the claimant who submitted the claim can resubmit an amendment.');
        }

        return $user;
    }

    public function canViewReceipt(AuthenticatedUser $actor, ExpenseClaim $claim, ?int $targetExternalSocietyId): bool
    {
        if (!$this->isSameSociety($actor, $targetExternalSocietyId)) {
            return false;
        }

        if ($actor->isFinanceOversightOfficer()) {
            return true;
        }

        return $claim->getClaimantUserId() === $actor->getUserId();
    }

    public function requireCanViewReceipt(
        ExpenseClaim $claim,
        ?int $targetExternalSocietyId,
        ?AuthenticatedUser $actor = null
    ): AuthenticatedUser {
        $user = $actor ?? $this->requireAuthenticated();
        $this->requireSameSociety($user, $targetExternalSocietyId, 'claim receipt');

        if (!$user->isFinanceOversightOfficer() && $claim->getClaimantUserId() !== $user->getUserId()) {
            throw new AuthorizationException('You are not authorized to view this claim receipt.');
        }
        return $user;
    }

    public function canUploadReceipt(AuthenticatedUser $actor, ExpenseClaim $claim, ?int $targetExternalSocietyId): bool
    {
        if (!$claim->isPendingReview() || !$this->isSameSociety($actor, $targetExternalSocietyId)) {
            return false;
        }

        return $claim->getClaimantUserId() === $actor->getUserId() || $actor->isTreasurer();
    }

    public function requireCanUploadReceipt(
        ExpenseClaim $claim,
        ?int $targetExternalSocietyId,
        ?AuthenticatedUser $actor = null
    ): AuthenticatedUser {
        $user = $actor ?? $this->requireAuthenticated();
        $this->requireSameSociety($user, $targetExternalSocietyId, 'claim receipt upload');

        if ($claim->getClaimantUserId() !== $user->getUserId() && !$user->isTreasurer()) {
            throw new AuthorizationException('You are not authorized to upload receipts for this claim.');
        }
        return $user;
    }

    public function canViewSensitiveFinancialData(AuthenticatedUser $actor, ?int $targetExternalSocietyId): bool
    {
        return $actor->isTreasurer() && $this->isSameSociety($actor, $targetExternalSocietyId);
    }

    public function requireSensitiveFinancialDataAccess(
        ?int $targetExternalSocietyId,
        ?AuthenticatedUser $actor = null
    ): AuthenticatedUser {
        $user = $this->requireAnyRole(
            [AuthenticatedUser::ROLE_TREASURER],
            'decrypt sensitive sponsorship or payout banking details',
            $actor
        );
        $this->requireSameSociety($user, $targetExternalSocietyId, 'sensitive financial record');
        return $user;
    }

    public function requireCanProtectSponsorship(
        ?int $targetExternalSocietyId,
        ?AuthenticatedUser $actor = null
    ): AuthenticatedUser {
        $user = $this->requireAnyRole(
            [AuthenticatedUser::ROLE_TREASURER],
            'modify sensitive sponsorship banking details',
            $actor
        );
        $this->requireSameSociety($user, $targetExternalSocietyId, 'sponsorship record');
        return $user;
    }

    public function requireCanProtectClaimPayout(
        ExpenseClaim $claim,
        ?int $targetExternalSocietyId,
        ?AuthenticatedUser $actor = null
    ): AuthenticatedUser {
        $user = $actor ?? $this->requireAuthenticated();
        $this->requireSameSociety($user, $targetExternalSocietyId, 'expense claim payout');

        if ($claim->getClaimantUserId() !== $user->getUserId() && !$user->isTreasurer()) {
            throw new AuthorizationException('You are not authorized to update payout banking details for this claim.');
        }

        return $user;
    }
}
