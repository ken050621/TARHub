<?php

declare(strict_types=1);

/**
 * Author: TARHub Team (Module 1)
 */

namespace App\Service\Auth;

use App\DTO\Request\RegisterRequestDTO;
use App\Entity\Auth\SocietyMembership;
use App\Entity\Auth\User;
use App\Exception\WebException;
use App\Pattern\Factory\AccountContextFactory;
use App\Pattern\Factory\AccountContextInterface;
use App\Repository\SocietyMembershipRepository;
use App\Repository\UserRepository;
use App\Security\Argon2Hasher;
use App\Security\LoginRateLimiter;
use App\Security\SessionManager;
use Doctrine\ORM\EntityManagerInterface;

final readonly class AuthService
{
    public function __construct(private EntityManagerInterface $em)
    {
    }

    public function register(RegisterRequestDTO $dto): User
    {
        /** @var UserRepository $repo */
        $repo = $this->em->getRepository(User::class);
        if ($repo->findByEmail($dto->email) !== null) {
            throw WebException::conflict('An account with this email already exists.');
        }
        if ($repo->findByStudentId($dto->studentId) !== null) {
            throw WebException::conflict('An account with this Student/Staff ID already exists.');
        }

        $user = new User($dto->name, $dto->email, $dto->studentId, Argon2Hasher::hash($dto->password), 'user');
        $this->em->persist($user);
        $this->em->flush();

        return $user;
    }

    public function login(string $email, string $password, string $clientIp): User
    {
        $normalized = strtolower(trim($email));
        $rateKey = hash('sha256', $normalized . '|' . $clientIp);
        LoginRateLimiter::assertAllowed($rateKey);

        /** @var UserRepository $repo */
        $repo = $this->em->getRepository(User::class);
        $user = $repo->findByEmail($normalized);
        if ($user === null || !Argon2Hasher::verify($password, $user->getPasswordHash())) {
            LoginRateLimiter::recordFailure($rateKey);
            throw WebException::unauthorized('Invalid email or password.');
        }
        if ($user->getStatus() !== 'active') {
            throw WebException::forbidden('Your account is suspended. Please contact TAR UMT Admin.');
        }

        LoginRateLimiter::clear($rateKey);
        SessionManager::login([
            'id'           => (int) $user->getId(),
            'name'         => $user->getName(),
            'email'        => $user->getEmail(),
            'student_id'   => $user->getStudentId(),
            'account_role' => $user->getAccountRole(),
        ]);

        return $user;
    }

    public function buildContext(?User $user): AccountContextInterface
    {
        if ($user === null) {
            return AccountContextFactory::create(null);
        }

        /** @var SocietyMembershipRepository $memRepo */
        $memRepo = $this->em->getRepository(SocietyMembership::class);
        return AccountContextFactory::create($user, $memRepo->findByUser((int) $user->getId()));
    }

    /**
     * @param list<string> $tags
     */
    public function updateProfile(int $userId, string $name, string $bio, string $phone, array $tags): User
    {
        $cleanName = trim($name);
        $cleanBio = trim($bio);
        $cleanPhone = trim($phone);
        if ($cleanName === '' || mb_strlen($cleanName) > 120) {
            throw WebException::unprocessable('Full name must be between 1 and 120 characters.');
        }
        if (mb_strlen($cleanBio) > 280) {
            throw WebException::unprocessable('Bio must be 280 characters or fewer.');
        }
        if (mb_strlen($cleanPhone) > 30) {
            throw WebException::unprocessable('Phone number must be 30 characters or fewer.');
        }

        /** @var User|null $user */
        $user = $this->em->find(User::class, $userId);
        if ($user === null) {
            throw WebException::notFound('User not found.');
        }

        $user->setName($cleanName);
        $user->setBio($cleanBio !== '' ? $cleanBio : null);
        $user->setPhone($cleanPhone !== '' ? $cleanPhone : null);
        $user->setInterestTags(array_slice($tags, 0, 15));
        $this->em->flush();
        SessionManager::updateUserName($cleanName);
        return $user;
    }

    public function changePassword(int $userId, string $currentPassword, string $newPassword, string $confirmPassword): void
    {
        /** @var User|null $user */
        $user = $this->em->find(User::class, $userId);
        if ($user === null) {
            throw WebException::notFound('User not found.');
        }
        if (!Argon2Hasher::verify($currentPassword, $user->getPasswordHash())) {
            throw WebException::unprocessable('Current password is incorrect.');
        }
        if (strlen($newPassword) < 8) {
            throw WebException::unprocessable('New password must be at least 8 characters.');
        }
        if ($newPassword !== $confirmPassword) {
            throw WebException::unprocessable('New password and confirmation do not match.');
        }

        $user->setPasswordHash(Argon2Hasher::hash($newPassword));
        $this->em->flush();
        SessionManager::start();
        session_regenerate_id(true);
    }

    public function setAccountStatus(int $targetUserId, string $status): void
    {
        if (!in_array($status, ['active', 'suspended'], true)) {
            throw WebException::unprocessable('Invalid status.');
        }
        /** @var User|null $user */
        $user = $this->em->find(User::class, $targetUserId);
        if ($user === null) {
            throw WebException::notFound('User not found.');
        }
        if ($user->isAdmin()) {
            throw WebException::forbidden('Only student accounts can be suspended or reactivated here.');
        }
        $user->setStatus($status);
        $this->em->flush();
    }
}
