<?php

declare(strict_types=1);

/**
 * Author: TARHub Team (Module 1 & 3 — Society Proposal Submission Notifier)
 */

namespace App\Service\Auth;

use App\Core\InternalApiClient;
use App\Entity\Auth\Society;
use App\Entity\Auth\User;
use App\Repository\UserRepository;
use Doctrine\ORM\EntityManagerInterface;

final readonly class SocietyProposalNotifier
{
    public function __construct(
        private EntityManagerInterface $em,
        private ?InternalApiClient $apiClient = null,
    ) {
    }

    public function notifySubmission(Society $society): void
    {
        if ($this->apiClient === null) {
            return;
        }
        $this->notifyAdmins($society);
        $this->notifyCreator($society);
    }

    private function notifyAdmins(Society $society): void
    {
        try {
            /** @var UserRepository $userRepo */
            $userRepo = $this->em->getRepository(User::class);
            $admins = $userRepo->findBy(['accountRole' => 'admin', 'status' => 'active']);
            $adminIds = array_map(static fn (User $admin): int => (int) $admin->getId(), $admins);
            if ($adminIds === []) {
                return;
            }

            $response = $this->apiClient?->post('/api/v1/notifications/dispatch', [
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

    private function notifyCreator(Society $society): void
    {
        try {
            $response = $this->apiClient?->post('/api/v1/notifications/dispatch', [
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
}
