<?php

declare(strict_types=1);

/**
 * Author: TARHub Team (Module 1)
 */

namespace App\Controller\Api;

use App\DTO\Response\IfaResponseDTO;
use App\DTO\Response\MembershipCheckResponseDTO;
use App\Entity\Auth\Society;
use App\Entity\Auth\SocietyMembership;
use App\Entity\Auth\User;
use App\Repository\SocietyMembershipRepository;
use App\Router\Route;
use App\Service\Auth\AuthService;

/**
 * Module 1 Exposed REST APIs (IFA Compliant):
 * - GET /api/v1/users/{userId}/context
 * - GET /api/v1/societies/{societyId}/membership-check?userId={uid}
 */
final readonly class UserApiController extends ApiController
{
    #[Route('GET', '/api/v1/users/{userId}/context', apiKey: true)]
    public function context(string $userId): IfaResponseDTO
    {
        $reqId = $this->extractRequestId();
        /** @var User|null $user */
        $user = $this->em->find(User::class, (int) $userId);
        if ($user === null) {
            return $this->fail('User not found.', [], $reqId);
        }

        /** @var SocietyMembershipRepository $memRepo */
        $memRepo = $this->em->getRepository(SocietyMembership::class);
        $memberships = $memRepo->findByUser((int) $user->getId());
        $societies = [];
        foreach ($memberships as $m) {
            $societies[] = [
                'societyId'     => $m->getSociety()->getId(),
                'societyName'   => $m->getSociety()->getName(),
                'societyStatus' => $m->getSociety()->getStatus(),
                'memberRole'    => $m->getMemberRole(),
                'status'        => $m->getStatus(),
            ];
        }

        $ctx = (new AuthService($this->em))->buildContext($user);
        return $this->ok([
            'userId'            => $user->getId(),
            'name'              => $user->getName(),
            'email'             => $user->getEmail(),
            'accountRole'       => $user->getAccountRole(),
            'contextType'       => $ctx->getContextType(),
            'capabilities'      => $ctx->getCapabilities(),
            'interestTags'      => $user->getInterestTags(),
            'managedSocietyIds' => $ctx->getManagedSocietyIds(),
            'societies'         => $societies,
        ], 'User context retrieved.', $reqId);
    }

    #[Route('GET', '/api/v1/societies/{societyId}/membership-check', apiKey: true)]
    public function membershipCheck(string $societyId): IfaResponseDTO
    {
        $reqId = $this->extractRequestId();
        $uid = (int) ($_GET['userId'] ?? 0);
        /** @var Society|null $society */
        $society = $this->em->find(Society::class, (int) $societyId);
        if ($society === null) {
            return $this->fail('Society not found.', [], $reqId);
        }

        /** @var SocietyMembershipRepository $memRepo */
        $memRepo = $this->em->getRepository(SocietyMembership::class);
        $m = $memRepo->findForUserAndSociety($uid, (int) $society->getId());

        return $this->ok(
            MembershipCheckResponseDTO::fromEntities($society, $uid, $m)->toArray(),
            'Membership verified.',
            $reqId
        );
    }
}
