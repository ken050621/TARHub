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
use Doctrine\ORM\EntityManagerInterface;

final readonly class SocietyService
{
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

        $status = $dto->submitNow ? 'pending_approval' : 'draft';
        $society = new Society($owner, $dto->name, $slug, $dto->description, $dto->category, $status);
        $society->setLocation($dto->location);
        $ownerMembership = new SocietyMembership($owner, $society, 'owner', 'active');

        $this->em->persist($society);
        $this->em->persist($ownerMembership);
        $this->em->flush();
        return $society;
    }

    public function submitDraftForApproval(int $userId, int $societyId): Society
    {
        /** @var Society|null $society */
        $society = $this->em->find(Society::class, $societyId);
        if ($society === null || (int) $society->getOwner()->getId() !== $userId) {
            throw WebException::forbidden('Only the society creator can submit this draft.');
        }
        if (!$society->canEditProposal()) {
            throw WebException::conflict('Only editable proposals can be submitted for review.');
        }

        $society->setStatus('pending_approval');
        $this->em->flush();
        return $society;
    }

    public function unsubmitProposal(int $userId, int $societyId): Society
    {
        /** @var Society|null $society */
        $society = $this->em->find(Society::class, $societyId);
        if ($society === null || (int) $society->getOwner()->getId() !== $userId) {
            throw WebException::forbidden('Only the society creator can unsubmit this proposal.');
        }
        if ($society->getStatus() !== 'pending_approval') {
            throw WebException::conflict('Only proposals currently under review can be unsubmitted.');
        }

        $society->setStatus('draft');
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
        if (!$society->canEditProposal()) {
            throw WebException::conflict('Unsubmit this proposal back to Draft before editing.');
        }

        $slug = strtolower(trim((string) preg_replace('/[^a-zA-Z0-9]+/', '-', $dto->name), '-'));
        /** @var SocietyRepository $socRepo */
        $socRepo = $this->em->getRepository(Society::class);
        $existing = $slug !== '' ? $socRepo->findBySlug($slug) : null;
        if ($slug === '' || ($existing !== null && $existing->getId() !== $society->getId())) {
            throw WebException::conflict('Another society with a similar name already exists.');
        }

        $society->setName($dto->name);
        $society->setSlug($slug);
        $society->setCategory($dto->category);
        $society->setLocation($dto->location);
        $society->setDescription($dto->description);
        $society->setStatus($dto->submitNow ? 'pending_approval' : 'draft');
        $this->em->flush();
        return $society;
    }

    public function deleteDraft(int $userId, int $societyId): void
    {
        /** @var Society|null $society */
        $society = $this->em->find(Society::class, $societyId);
        if ($society === null || (int) $society->getOwner()->getId() !== $userId) {
            throw WebException::forbidden('Only the society creator can delete this draft.');
        }
        if (!$society->canEditProposal()) {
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
        $allowed = match ($society->getStatus()) {
            'pending_approval' => ['approved', 'rejected', 'revision_requested'],
            'approved' => ['deactivated'],
            'deactivated' => ['approved'],
            default => [],
        };
        if (!in_array($decision, $allowed, true)) {
            throw WebException::conflict('This proposal is no longer awaiting that decision.');
        }

        $remarks = trim($remarks);
        $message = "Your society '{$society->getName()}' was marked '{$decision}' by TAR UMT Admin.";
        $title = 'Society Application ' . ucfirst($decision);
        if ($decision === 'rejected' || $decision === 'revision_requested') {
            if (!mb_check_encoding($remarks, 'UTF-8') || mb_strlen($remarks, 'UTF-8') > 1000) {
                throw WebException::unprocessable('Enter a valid review comment of 1,000 characters or fewer.');
            }
            $title = $decision === 'rejected' ? 'Society Application Rejected' : 'Society Application Revision Requested';
            $outcome = $decision === 'rejected' ? 'was rejected' : 'needs revision';
            $message = "Your society proposal '{$society->getName()}' {$outcome}. You can edit and resubmit it.";
            if ($remarks !== '') {
                $message .= ' Admin comment: ' . $remarks;
            }
        }

        $society->setStatus($decision);
        $this->em->persist(new SocietyApprovalLog($society, $admin, $decision, $remarks !== '' ? $remarks : ucfirst($decision)));

        // Auto-provision active term SocietyAccount when approved
        if ($decision === 'approved') {
            $existingAcc = $this->em->getRepository(SocietyAccount::class)->findOneBy(['society' => $society, 'academicTerm' => '2026-S2']);
            if ($existingAcc === null) {
                $this->em->persist(new SocietyAccount($society, '2026-S2', '0.00', '5000.00'));
            }
        }

        $this->em->flush();

        $this->apiClient?->post('/api/v1/notifications/dispatch', [
            'targetType' => 'USERS',
            'userIds'    => [(int) $society->getOwner()->getId()],
            'title'      => $title,
            'message'    => $message,
        ]);

        return $society;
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
