<?php

declare(strict_types=1);

/**
 * Author: TARHub Team (Module 1)
 */

namespace App\Controller\Web;

use App\Controller\Controller;
use App\Core\Clock;
use App\DTO\Request\RegisterRequestDTO;
use App\Entity\Auth\SocietyMembership;
use App\Entity\Auth\User;
use App\Entity\Discovery\Bookmark;
use App\Entity\Discovery\Category;
use App\Entity\Ticketing\Registration;
use App\Exception\WebException;
use App\Repository\RegistrationRepository;
use App\Repository\SocietyMembershipRepository;
use App\Repository\UserRepository;
use App\Router\Route;
use App\Security\LocalRedirect;
use App\Security\SessionManager;
use App\Service\Auth\AuthService;

final readonly class AuthController extends Controller
{
    #[Route('GET', '/login')]
    public function showLogin(): ?string
    {
        if (SessionManager::user() !== null) {
            return $this->redirect('/home');
        }
        return $this->render('auth/login', [
            'pageTitle'  => 'Log in — TARHub',
            'redirect'   => $this->queryString('redirect', '/home'),
            'authLayout' => true,
            'authPage'   => 'login',
        ]);
    }

    #[Route('POST', '/login', csrf: true)]
    public function login(): null
    {
        $redirect = LocalRedirect::sanitize($this->postString('redirect', '/home'));

        try {
            (new AuthService($this->em))->login(
                $this->postString('email'),
                $this->postString('password'),
                (string) ($_SERVER['REMOTE_ADDR'] ?? '127.0.0.1')
            );
            SessionManager::flash('success', 'Welcome back to TARHub.');
            return $this->redirect($redirect);
        } catch (WebException $e) {
            SessionManager::flash('error', $e->getMessage());
            return $this->redirect('/login?redirect=' . urlencode($redirect));
        }
    }

    #[Route('GET', '/register')]
    public function showRegister(): ?string
    {
        if (SessionManager::user() !== null) {
            return $this->redirect('/home');
        }
        return $this->render('auth/register', [
            'pageTitle'  => 'Sign up — TARHub',
            'authLayout' => true,
            'authPage'   => 'register',
        ]);
    }

    #[Route('GET', '/auth/check-email')]
    public function checkEmail(): null
    {
        $email = strtolower(trim($this->queryString('email')));
        header('Content-Type: application/json; charset=utf-8');
        if ($email === '' || filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
            echo json_encode(['valid' => false, 'available' => false, 'message' => 'Enter a valid email address.'], JSON_THROW_ON_ERROR);
            return null;
        }

        /** @var UserRepository $repo */
        $repo = $this->em->getRepository(User::class);
        $exists = $repo->findByEmail($email) !== null;
        echo json_encode([
            'valid'     => true,
            'available' => !$exists,
            'message'   => $exists ? 'This email is already registered.' : 'Email is available.',
        ], JSON_THROW_ON_ERROR);
        return null;
    }

    #[Route('POST', '/register', csrf: true)]
    public function register(): null
    {
        try {
            $dto = RegisterRequestDTO::fromPost($_POST);
            (new AuthService($this->em))->register($dto);
            SessionManager::flash('success', 'Account created! Please log in.');
            return $this->redirect('/login');
        } catch (WebException $e) {
            SessionManager::flash('error', $e->getMessage());
            return $this->redirect('/register');
        }
    }

    #[Route('POST', '/logout', auth: true, csrf: true)]
    public function logout(): null
    {
        SessionManager::logout();
        SessionManager::flash('info', 'You have been logged out.');
        return $this->redirect('/');
    }

    #[Route('GET', '/profile', auth: true)]
    public function profile(): string
    {
        $sessionUser = $this->requireUser();
        /** @var User|null $user */
        $user = $this->em->find(User::class, $sessionUser['id']);
        if ($user === null) {
            throw WebException::notFound('User not found.');
        }

        $uid = (int) $user->getId();
        $ctx = (new AuthService($this->em))->buildContext($user);
        $histResp = $this->apiClient->get('/api/v1/users/' . $uid . '/event-history');
        $history = is_array($histResp['data']['history'] ?? null) ? $histResp['data']['history'] : [];

        /** @var SocietyMembershipRepository $memRepo */
        $memRepo = $this->em->getRepository(SocietyMembership::class);
        $memberships = array_values(array_filter(
            $memRepo->findByUser($uid),
            static fn (SocietyMembership $m): bool => $m->getSociety()->getStatus() === 'approved'
        ));

        /** @var RegistrationRepository $regRepo */
        $regRepo = $this->em->getRepository(Registration::class);
        $now = Clock::now();
        $upcomingCount = 0;
        foreach ($regRepo->findByUser($uid) as $reg) {
            if ($reg->getStatus() === 'confirmed' && $reg->getEvent()->getEndTime() >= $now) {
                $upcomingCount++;
            }
        }
        $savedCount = count($this->em->getRepository(Bookmark::class)->findBy(['user' => $uid]));
        /** @var list<Category> $categories */
        $categories = $this->em->getRepository(Category::class)->findBy([], ['name' => 'ASC']);

        $tab = $this->queryString('tab', 'general');
        $validTabs = ['general', 'societies', 'participation', 'security'];
        $activeTab = in_array($tab, $validTabs, true) ? $tab : 'general';

        return $this->render('auth/profile', [
            'pageTitle'     => 'My Profile — TARHub',
            'user'          => $user,
            'context'       => $ctx,
            'history'       => $history,
            'memberships'   => $memberships,
            'categories'    => $categories,
            'upcomingCount' => $upcomingCount,
            'savedCount'    => $savedCount,
            'activeTab'     => $activeTab,
        ]);
    }

    #[Route('POST', '/profile', auth: true, csrf: true)]
    public function updateProfile(): null
    {
        $sessionUser = $this->requireUser();
        $tags = array_values(array_filter(array_map('trim', explode(',', $this->postString('interest_tags')))));
        try {
            (new AuthService($this->em))->updateProfile(
                $sessionUser['id'],
                $this->postString('name'),
                $this->postString('bio'),
                $this->postString('phone'),
                $tags
            );
            SessionManager::flash('success', 'Profile and interest tags updated.');
        } catch (WebException $e) {
            SessionManager::flash('error', $e->getMessage());
        }
        return $this->redirect('/profile?tab=general');
    }

    #[Route('POST', '/profile/password', auth: true, csrf: true)]
    public function changePassword(): null
    {
        $sessionUser = $this->requireUser();
        try {
            (new AuthService($this->em))->changePassword(
                $sessionUser['id'],
                $this->postString('current_password'),
                $this->postString('new_password'),
                $this->postString('confirm_password')
            );
            SessionManager::flash('success', 'Password updated securely with Argon2id.');
        } catch (WebException $e) {
            SessionManager::flash('error', $e->getMessage());
        }
        return $this->redirect('/profile?tab=security');
    }
}
