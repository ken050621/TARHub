<?php

declare(strict_types=1);

/**
 * Author: TARHub Team (Module 1)
 */

namespace App\Service\Auth;

use App\Core\InternalApiClient;
use App\DTO\Request\CreateSocietyRequestDTO;
use App\Entity\Auth\Society;
use App\Entity\Auth\SocietyApprovalLog;
use App\Entity\Auth\SocietyMembership;
use App\Entity\Auth\User;
use App\Entity\Treasury\SocietyAccount;
use App\Exception\WebException;
use App\Repository\SocietyMembershipRepository;
use App\Repository\SocietyRepository;
use App\Repository\UserRepository;
use App\Service\Auth\ProposalState\ProposalStateFactory;
use Doctrine\ORM\EntityManagerInterface;
use DomainException;

final readonly class SocietyService
{
    public const SUGGESTED_CATEGORIES = [
        'Academic & Computing',
        'Arts & Culture',
        'Business & Entrepreneurship',
        'Community Service',
        'Esports & Gaming',
        'Music & Performing Arts',
        'Science & Engineering',
        'Sports & Recreation',
        'Cultural & Language',
        'Special Interest',
    ];

    public function __construct(
        private EntityManagerInterface $em,
        private ?InternalApiClient $apiClient = null,
    ) {
    }

    public function createDraft(CreateSocietyRequestDTO $dto): Society
    {
        /** @var User|null $owner */
        $owner = $this->em->find(User::class, $dto->ownerUserId);
        if ($owner === null) {
            throw WebException::notFound('User not found.');
        }

        $slug = strtolower(trim((string) preg_replace('/[^a-zA-Z0-9]+/', '-', $dto->name), '-'));
        /** @var SocietyRepository $socRepo */
        $socRepo = $this->em->getRepository(Society::class);
        if ($slug === '' || $socRepo->findBySlug($slug) !== null) {
            throw WebException::conflict('A society with a similar name already exists.');
        }

        $society = new Society($owner, $dto->name, $slug, $dto->description, $dto->category, 'draft');
        if ($dto->submitNow) {
            ProposalStateFactory::forSociety($society)->submit($society);
        }
        $society->setLocation($dto->location);
        $ownerMembership = new SocietyMembership($owner, $society, 'owner', 'active');

        $this->em->persist($society);
        $this->em->persist($ownerMembership);
        $this->em->flush();
        if ($dto->submitNow) {
            $this->notifyAdminsOfSubmission($society);
            $this->notifyCreatorOfSubmission($society);
        }
        return $society;
    }

    public function submitDraftForApproval(int $userId, int $societyId): Society
    {
        /** @var Society|null $society */
        $society = $this->em->find(Society::class, $societyId);
        if ($society === null || (int) $society->getOwner()->getId() !== $userId) {
            throw WebException::forbidden('Only the society creator can submit this draft.');
        }
        $this->applyProposalTransition(static function () use ($society): void {
            ProposalStateFactory::forSociety($society)->submit($society);
        });
        $this->em->flush();
        $this->notifyAdminsOfSubmission($society);
        $this->notifyCreatorOfSubmission($society);
        return $society;
    }

    private function notifyAdminsOfSubmission(Society $society): void
    {
        if ($this->apiClient === null) {
            return;
        }

        try {
            /** @var UserRepository $userRepo */
            $userRepo = $this->em->getRepository(User::class);
            $admins = $userRepo->findBy(['accountRole' => 'admin', 'status' => 'active']);
            $adminIds = array_map(static fn (User $admin): int => (int) $admin->getId(), $admins);
            if ($adminIds === []) {
                return;
            }

            $response = $this->apiClient->post('/api/v1/notifications/dispatch', [
                'targetType' => 'USERS',
                'userIds'    => $adminIds,
                'title'      => 'Society Proposal Submitted',
                'message'    => "{$society->getName()} has been submitted by {$society->getOwner()->getName()} and is awaiting admin review.",
            ]);
            if (($response['status'] ?? null) !== 'S') {
                error_log('TARHub admin proposal notification was not delivered: ' . (string) ($response['message'] ?? 'unknown API response'));
            }
        } catch (\Throwable $e) {
            error_log('TARHub admin proposal notification failed: ' . $e->getMessage());
        }
    }

    private function notifyCreatorOfSubmission(Society $society): void
    {
        if ($this->apiClient === null) {
            return;
        }

        try {
            $response = $this->apiClient->post('/api/v1/notifications/dispatch', [
                'targetType' => 'USERS',
                'userIds'    => [(int) $society->getOwner()->getId()],
                'title'      => 'Society Proposal Submitted',
                'message'    => "Your society proposal '{$society->getName()}' has been submitted and is now under admin review.",
            ]);
            if (($response['status'] ?? null) !== 'S') {
                error_log('TARHub society creator submission notification was not delivered: ' . (string) ($response['message'] ?? 'unknown API response'));
            }
        } catch (\Throwable $e) {
            error_log('TARHub society creator submission notification failed: ' . $e->getMessage());
        }
    }

    public function unsubmitProposal(int $userId, int $societyId): Society
    {
        /** @var Society|null $society */
        $society = $this->em->find(Society::class, $societyId);
        if ($society === null || (int) $society->getOwner()->getId() !== $userId) {
            throw WebException::forbidden('Only the society creator can unsubmit this proposal.');
        }
        $this->applyProposalTransition(static function () use ($society): void {
            ProposalStateFactory::forSociety($society)->unsubmit($society);
        });
        $this->em->flush();
        return $society;
    }

    public function updateDraft(int $userId, int $societyId, CreateSocietyRequestDTO $dto): Society
    {
        /** @var Society|null $society */
        $society = $this->em->find(Society::class, $societyId);
        if ($society === null || (int) $society->getOwner()->getId() !== $userId) {
            throw WebException::forbidden('Only the society creator can edit this draft.');
        }
        $slug = strtolower(trim((string) preg_replace('/[^a-zA-Z0-9]+/', '-', $dto->name), '-'));
        /** @var SocietyRepository $socRepo */
        $socRepo = $this->em->getRepository(Society::class);
        $existing = $slug !== '' ? $socRepo->findBySlug($slug) : null;
        if ($slug === '' || ($existing !== null && $existing->getId() !== $society->getId())) {
            throw WebException::conflict('Another society with a similar name already exists.');
        }

        $this->applyProposalTransition(static function () use ($society): void {
            ProposalStateFactory::forSociety($society)->edit($society);
        });
        if ($dto->submitNow) {
            $this->applyProposalTransition(static function () use ($society): void {
                ProposalStateFactory::forSociety($society)->submit($society);
            });
        }
        $society->setName($dto->name);
        $society->setSlug($slug);
        $society->setCategory($dto->category);
        $society->setLocation($dto->location);
        $society->setDescription($dto->description);
        $this->em->flush();
        if ($dto->submitNow) {
            $this->notifyAdminsOfSubmission($society);
            $this->notifyCreatorOfSubmission($society);
        }
        return $society;
    }

    public function deleteDraft(int $userId, int $societyId): void
    {
        /** @var Society|null $society */
        $society = $this->em->find(Society::class, $societyId);
        if ($society === null || (int) $society->getOwner()->getId() !== $userId) {
            throw WebException::forbidden('Only the society creator can delete this draft.');
        }
        try {
            $canDelete = ProposalStateFactory::forSociety($society)->canDelete();
        } catch (DomainException) {
            $canDelete = false;
        }
        if (!$canDelete) {
            throw WebException::conflict('Unsubmit this proposal back to Draft before deleting.');
        }

        $this->em->remove($society);
        $this->em->flush();
    }

    public function adminReviewSociety(int $adminId, int $societyId, string $decision, string $remarks = ''): Society
    {
        if (!in_array($decision, ['approved', 'rejected', 'revision_requested', 'deactivated'], true)) {
            throw WebException::unprocessable('Invalid admin review decision.');
        }
        /** @var User|null $admin */
        $admin = $this->em->find(User::class, $adminId);
        /** @var Society|null $society */
        $society = $this->em->find(Society::class, $societyId);
        if ($admin === null || !$admin->isAdmin() || $society === null) {
            throw WebException::forbidden('Admin privileges and valid society required.');
        }
        $remarks = trim($remarks);
        if ($decision === 'rejected' || $decision === 'revision_requested') {
            if (!mb_check_encoding($remarks, 'UTF-8') || mb_strlen($remarks, 'UTF-8') > 1000) {
                throw WebException::unprocessable('Enter a valid review comment of 1,000 characters or fewer.');
            }
        }

        if ($decision === 'deactivated') {
            if ($society->getStatus() !== 'approved') {
                throw WebException::conflict('This proposal is no longer awaiting that decision.');
            }
            $society->setStatus('deactivated');
        } elseif ($decision === 'approved' && in_array($society->getStatus(), ['deactivated', 'inactive', 'suspended'], true)) {
            $society->setStatus('approved');
        } else {
            $this->applyProposalTransition(function () use ($society, $decision, $remarks): void {
                $state = ProposalStateFactory::forSociety($society);
                switch ($decision) {
                    case 'approved':
                        $state->approve($society, $remarks !== '' ? $remarks : null);
                        break;
                    case 'rejected':
                        $state->reject($society, $remarks !== '' ? $remarks : null);
                        break;
                    case 'revision_requested':
                        $state->requestRevision($society, $remarks !== '' ? $remarks : null);
                        break;
                    default:
                        throw WebException::unprocessable('Invalid admin review decision.');
                }
            });
        }
        $this->em->persist(new SocietyApprovalLog($society, $admin, $decision, $remarks !== '' ? $remarks : ucfirst($decision)));

        // Auto-provision active term SocietyAccount when approved
        if ($decision === 'approved') {
            $existingAcc = $this->em->getRepository(SocietyAccount::class)->findOneBy(['society' => $society, 'academicTerm' => '2026-S2']);
            if ($existingAcc === null) {
                $this->em->persist(new SocietyAccount($society, '2026-S2', '0.00', '5000.00'));
            }
        }

        $this->em->flush();

        return $society;
    }

    private function applyProposalTransition(callable $transition): void
    {
        try {
            $transition();
        } catch (DomainException $e) {
            throw WebException::conflict($e->getMessage());
        }
    }

    public function applyMembership(int $userId, int $societyId): SocietyMembership
    {
        /** @var User|null $user */
        $user = $this->em->find(User::class, $userId);
        /** @var Society|null $society */
        $society = $this->em->find(Society::class, $societyId);
        if ($user === null || $society === null || $society->getStatus() !== 'approved') {
            throw WebException::notFound('Approved society not found.');
        }

        $existing = $this->em->getRepository(SocietyMembership::class)->findOneBy(['user' => $user, 'society' => $society]);
        if ($existing instanceof SocietyMembership) {
            throw WebException::conflict("You already have a '{$existing->getStatus()}' membership in this society.");
        }

        $this->assertMemberCapacity($society);

        $membership = new SocietyMembership($user, $society, 'member', 'pending');
        $this->em->persist($membership);
        $this->em->flush();
        return $membership;
    }

    public function reviewMembership(int $actorId, int $membershipId, string $decision, ?int $societyId = null): SocietyMembership
    {
        if (!in_array($decision, ['active', 'rejected'], true)) {
            throw WebException::unprocessable('Decision must be active or rejected.');
        }
        /** @var SocietyMembership|null $membership */
        $membership = $this->em->find(SocietyMembership::class, $membershipId);
        if ($membership === null || ($societyId !== null && $membership->getSociety()->getId() !== $societyId)) {
            throw WebException::notFound('Membership application not found.');
        }

        $this->assertOrganizer($actorId, (int) $membership->getSociety()->getId());
        if ($membership->getStatus() !== 'pending') {
            throw WebException::conflict('Only pending membership applications can be reviewed.');
        }
        if ($decision === 'active') {
            $this->assertMemberCapacity($membership->getSociety());
        }
        $membership->setStatus($decision);
        $this->em->flush();

        $this->apiClient?->post('/api/v1/notifications/dispatch', [
            'targetType' => 'USERS',
            'userIds'    => [(int) $membership->getUser()->getId()],
            'title'      => 'Society Membership ' . ($decision === 'active' ? 'Approved' : 'Rejected'),
            'message'    => "Your request to join {$membership->getSociety()->getName()} was {$decision}.",
        ]);

        return $membership;
    }

    public function setCoOrganizer(int $ownerId, int $membershipId, bool $grant, ?int $societyId = null): SocietyMembership
    {
        /** @var SocietyMembership|null $membership */
        $membership = $this->em->find(SocietyMembership::class, $membershipId);
        if ($membership === null || $membership->getStatus() !== 'active'
            || ($societyId !== null && $membership->getSociety()->getId() !== $societyId)) {
            throw WebException::notFound('Active society member not found.');
        }
        if ($membership->getMemberRole() === 'owner') {
            throw WebException::conflict('Cannot change the Society Owner role.');
        }

        $this->assertOwner($ownerId, (int) $membership->getSociety()->getId());
        $membership->setMemberRole($grant ? 'co_organizer' : 'member');
        $this->em->flush();
        return $membership;
    }

    /** @param array<string, mixed> $input */
    public function updateSocietySettings(int $actorId, int $societyId, array $input): Society
    {
        $actorMembership = $this->assertOrganizer($actorId, $societyId);
        $society = $actorMembership->getSociety();

        $rawLimit = trim((string) ($input['max_members'] ?? ''));
        $maxMembers = null;
        if ($rawLimit !== '') {
            if (!ctype_digit($rawLimit) || (int) $rawLimit < 1) {
                throw WebException::unprocessable('Member limit must be a positive whole number or left blank.');
            }
            $maxMembers = (int) $rawLimit;
        }
        $activeCount = $this->countActiveMembers($society);
        if ($maxMembers !== null && $maxMembers < $activeCount) {
            throw WebException::conflict("Member limit cannot be lower than the current {$activeCount} active members.");
        }

        $names = $input['role_name'] ?? [];
        $slots = $input['role_slots'] ?? [];
        if (!is_array($names) || !is_array($slots) || count($names) !== count($slots)) {
            throw WebException::unprocessable('Provide matching committee role names and slot counts.');
        }
        $quotas = [];
        foreach ($names as $index => $rawName) {
            $name = trim((string) $rawName);
            $slotValue = trim((string) ($slots[$index] ?? ''));
            if ($name === '' && $slotValue === '') {
                continue;
            }
            if ($name === '' || !mb_check_encoding($name, 'UTF-8') || mb_strlen($name, 'UTF-8') > 80) {
                throw WebException::unprocessable('Committee role names must be 1 to 80 characters.');
            }
            if (in_array(strtolower($name), ['owner', 'co_organizer', 'member'], true)) {
                throw WebException::unprocessable('Owner, Co-Organizer, and Member are reserved roles.');
            }
            if (!ctype_digit($slotValue) || (int) $slotValue < 1) {
                throw WebException::unprocessable("Enter a positive slot count for {$name}.");
            }
            foreach (array_keys($quotas) as $existingName) {
                if (strcasecmp($existingName, $name) === 0) {
                    throw WebException::unprocessable('Committee role names must be unique.');
                }
            }
            $quotas[$name] = (int) $slotValue;
        }

        $activeByRole = $this->countActiveMembersByRole($society);
        foreach ($activeByRole as $role => $count) {
            if (isset($quotas[$role]) && $quotas[$role] < $count) {
                throw WebException::conflict("Quota for {$role} cannot be lower than its {$count} current members.");
            }
        }
        foreach ($activeByRole as $role => $count) {
            if (!in_array($role, ['owner', 'co_organizer', 'member'], true) && !isset($quotas[$role]) && $count > 0) {
                throw WebException::conflict("Keep the {$role} role configured while active members still hold it.");
            }
        }

        $society->setMaxMembers($maxMembers);
        $society->setRoleQuotas($quotas);
        $this->em->flush();
        return $society;
    }

    public function assignCommitteeRole(int $actorId, int $membershipId, string $role, ?int $societyId = null): SocietyMembership
    {
        $membership = $this->em->find(SocietyMembership::class, $membershipId);
        if (!$membership instanceof SocietyMembership || $membership->getStatus() !== 'active'
            || ($societyId !== null && $membership->getSociety()->getId() !== $societyId)) {
            throw WebException::notFound('Active society member not found.');
        }
        $society = $membership->getSociety();
        $this->assertOrganizer($actorId, (int) $society->getId());
        $role = trim($role);
        if ($role === 'member') {
            $membership->setMemberRole('member');
        } else {
            if (!array_key_exists($role, $society->getRoleQuotas())) {
                throw WebException::unprocessable('Choose a configured committee role.');
            }
            if ($membership->getMemberRole() !== $role) {
                $count = $this->countActiveMembersWithRole($society, $role);
                if ($count >= $society->getRoleQuotas()[$role]) {
                    throw WebException::conflict("The {$role} role has no slots remaining.");
                }
            }
            $membership->setMemberRole($role);
        }
        $this->em->flush();
        return $membership;
    }

    private function assertMemberCapacity(Society $society): void
    {
        $limit = $society->getMaxMembers();
        if ($limit !== null && $this->countActiveMembers($society) >= $limit) {
            throw WebException::conflict('This society has reached its member limit.');
        }
    }

    private function countActiveMembers(Society $society): int
    {
        return $this->em->getRepository(SocietyMembership::class)->count(['society' => $society, 'status' => 'active']);
    }

    private function countActiveMembersWithRole(Society $society, string $role): int
    {
        return $this->em->getRepository(SocietyMembership::class)->count(['society' => $society, 'status' => 'active', 'memberRole' => $role]);
    }

    /** @return array<string, int> */
    private function countActiveMembersByRole(Society $society): array
    {
        $rows = $this->em->getRepository(SocietyMembership::class)->findBy(['society' => $society, 'status' => 'active']);
        $counts = [];
        foreach ($rows as $row) {
            $role = $row->getMemberRole();
            $counts[$role] = ($counts[$role] ?? 0) + 1;
        }
        return $counts;
    }

    public function assertOrganizer(int $userId, int $societyId): SocietyMembership
    {
        /** @var SocietyMembership|null $m */
        $m = $this->em->getRepository(SocietyMembership::class)->findOneBy([
            'user'    => $userId,
            'society' => $societyId,
            'status'  => 'active',
        ]);
        if ($m === null || !$m->isOrganizer() || $m->getSociety()->getStatus() !== 'approved') {
            throw WebException::forbidden('Society Owner or Co-Organizer access required.');
        }
        return $m;
    }

    public function assertOwner(int $userId, int $societyId): SocietyMembership
    {
        /** @var SocietyMembership|null $m */
        $m = $this->em->getRepository(SocietyMembership::class)->findOneBy([
            'user'    => $userId,
            'society' => $societyId,
            'status'  => 'active',
        ]);
        if ($m === null || !$m->isOwner() || $m->getSociety()->getStatus() !== 'approved') {
            throw WebException::forbidden('Strict Society Owner access required.');
        }
        return $m;
    }

    /**
     * @return list<Society>
     */
    public function getManagedSocieties(int $userId): array
    {
        /** @var SocietyMembershipRepository $memRepo */
        $memRepo = $this->em->getRepository(SocietyMembership::class);
        return $memRepo->findApprovedSocietiesForUser($userId, true);
    }
}
