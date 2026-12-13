<?php

declare(strict_types=1);

/**
 * Author: TARHub Team (Module 1 & 3 — Admin Console)
 */

namespace App\Controller\Web;

use App\Controller\Controller;
use App\Entity\Auth\Society;
use App\Entity\Auth\User;
use App\Entity\Discovery\Category;
use App\Entity\Proposal\Event;
use App\Entity\Proposal\Venue;
use App\Entity\Treasury\SocietyAccount;
use App\Exception\WebException;
use App\Router\Route;
use App\Security\SessionManager;
use App\Service\Auth\AuthService;
use App\Service\Auth\SocietyService;
use App\Service\Proposal\VenueService;
use App\Service\Treasury\BudgetAllocationService;

final readonly class AdminController extends Controller
{
    #[Route('GET', '/admin', auth: true, roles: ['admin'])]
    public function index(): string
    {
        /** @var list<Society> $allSocieties */
        $allSocieties = $this->em->getRepository(Society::class)->findBy([], ['id' => 'DESC']);
        $submittedSocieties = array_values(array_filter(
            $allSocieties,
            static fn (Society $s): bool => $s->getStatus() !== 'draft'
        ));
        return $this->render('admin/index', [
            'pageTitle'  => 'TAR UMT Admin Console — TARHub',
            'users'      => $this->em->getRepository(User::class)->findBy([], ['id' => 'ASC']),
            'societies'  => $submittedSocieties,
            'accounts'   => $this->em->getRepository(SocietyAccount::class)->findBy([], ['id' => 'ASC']),
            'categories' => $this->em->getRepository(Category::class)->findBy([], ['name' => 'ASC']),
            'venues'     => $this->em->getRepository(Venue::class)->findBy([], ['name' => 'ASC']),
            'events'     => $this->em->getRepository(Event::class)->findBy([], ['startTime' => 'DESC']),
        ]);
    }

    #[Route('POST', '/admin/users/{id}/status', auth: true, roles: ['admin'], csrf: true)]
    public function userStatus(string $id): null
    {
        try {
            (new AuthService($this->em))->setAccountStatus((int) $id, $this->postString('status'));
            SessionManager::flash('success', 'User account status updated.');
        } catch (WebException $e) {
            SessionManager::flash('error', $e->getMessage());
        }
        return $this->redirect('/admin');
    }

    #[Route('POST', '/admin/societies/{id}/review', auth: true, roles: ['admin'], csrf: true)]
    public function reviewSociety(string $id): null
    {
        $admin = $this->requireUser();
        $decision = $this->postString('decision');
        $remarks = in_array($decision, ['rejected', 'revision_requested', 'deactivated'], true) ? $this->postString('remarks') : '';
        /** @var Society|null $existing */
        $existing = $this->em->find(Society::class, (int) $id);
        $previousStatus = $existing?->getStatus();

        try {
            $society = (new SocietyService($this->em))->adminReviewSociety(
                $admin['id'],
                (int) $id,
                $decision,
                $remarks
            );
            $this->notifySocietyCreator($society, $decision, $previousStatus, trim($remarks));
            SessionManager::flash('success', 'Society registration status updated.');
        } catch (WebException $e) {
            SessionManager::flash('error', $e->getMessage());
        }
        return $this->redirect('/admin');
    }

    private function notifySocietyCreator(Society $society, string $decision, ?string $previousStatus = null, string $remarks = ''): void
    {
        $name = $society->getName();

        if ($decision === 'deactivated') {
            $title = 'Society Deactivated';
            $message = "Your society '{$name}' has been deactivated by an administrator.";
            if ($remarks !== '') {
                $message .= " Admin note: {$remarks}";
            }
        } elseif ($decision === 'approved' && in_array($previousStatus, ['deactivated', 'inactive', 'suspended'], true)) {
            $title = 'Society Reactivated';
            $message = "Your society '{$name}' has been reactivated and is now live again.";
        } else {
            $decisionLabel = match ($decision) {
                'approved' => 'Approved',
                'rejected' => 'Rejected',
                'revision_requested' => 'Revision Requested',
                default => null,
            };
            if ($decisionLabel === null) {
                return;
            }

            $message = match ($decision) {
                'approved' => "Your society proposal '{$name}' has been approved. You can now manage your society from the Manage Society menu.",
                'revision_requested' => "Revision requested for your society proposal '{$name}'. Please update and resubmit it from My Proposals.",
                'rejected' => "Your society proposal '{$name}' was not approved. Check the feedback in My Proposals to edit and resubmit.",
                default => null,
            };
            if ($message === null) {
                return;
            }
            $title = "Society Proposal {$decisionLabel}";
        }

        try {
            $response = $this->apiClient->post('/api/v1/notifications/dispatch', [
                'targetType' => 'USERS',
                'userIds'    => [(int) $society->getOwner()->getId()],
                'title'      => $title,
                'message'    => $message,
            ]);
            if (($response['status'] ?? null) !== 'S') {
                error_log('TARHub society creator notification was not delivered: ' . (string) ($response['message'] ?? 'unknown API response'));
            }
        } catch (\Throwable $e) {
            error_log('TARHub society creator notification failed: ' . $e->getMessage());
        }
    }

    #[Route('POST', '/admin/accounts/{id}/pool', auth: true, roles: ['admin'], csrf: true)]
    public function setPoolCap(string $id): null
    {
        try {
            (new BudgetAllocationService($this->em))->updateSemesterPoolCap((int) $id, $this->postString('semester_pool_cap', '5000.00'));
            SessionManager::flash('success', 'Society semester pool cap updated.');
        } catch (WebException $e) {
            SessionManager::flash('error', $e->getMessage());
        }
        return $this->redirect('/admin');
    }

    #[Route('POST', '/admin/categories', auth: true, roles: ['admin'], csrf: true)]
    public function addCategory(): null
    {
        $name = $this->postString('name');
        $slug = strtolower(trim((string) preg_replace('/[^a-zA-Z0-9]+/', '-', $name), '-'));
        if ($name !== '' && $slug !== '' && $this->em->getRepository(Category::class)->findOneBy(['slug' => $slug]) === null) {
            try {
                if (isset($_FILES['icon']) && is_array($_FILES['icon']) && (int) ($_FILES['icon']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
                    $this->saveCategoryIcon($_FILES['icon'], $slug);
                }
                $this->em->persist(new Category($name, $slug));
                $this->em->flush();
                SessionManager::flash('success', 'Global category added.');
            } catch (WebException $e) {
                SessionManager::flash('error', $e->getMessage());
            }
        }
        return $this->redirect('/admin#tab:categories');
    }

    #[Route('POST', '/admin/categories/{id}/icon', auth: true, roles: ['admin'], csrf: true)]
    public function uploadCategoryIcon(string $id): null
    {
        /** @var Category|null $cat */
        $cat = $this->em->find(Category::class, (int) $id);
        if ($cat === null) {
            SessionManager::flash('error', 'Category not found.');
            return $this->redirect('/admin#tab:categories');
        }
        try {
            $this->saveCategoryIcon($_FILES['icon'] ?? [], $cat->getSlug());
            SessionManager::flash('success', "Custom icon updated for '{$cat->getName()}'.");
        } catch (WebException $e) {
            SessionManager::flash('error', $e->getMessage());
        }
        return $this->redirect('/admin#tab:categories');
    }

    #[Route('POST', '/admin/categories/{id}/delete', auth: true, roles: ['admin'], csrf: true)]
    public function deleteCategory(string $id): null
    {
        /** @var Category|null $cat */
        $cat = $this->em->find(Category::class, (int) $id);
        if ($cat === null) {
            SessionManager::flash('error', 'Category not found.');
            return $this->redirect('/admin#tab:categories');
        }
        $inUse = count($this->em->getRepository(Event::class)->findBy(['category' => $cat]));
        if ($inUse > 0) {
            SessionManager::flash('error', "Cannot delete '{$cat->getName()}' because {$inUse} event(s) still use it.");
            return $this->redirect('/admin#tab:categories');
        }

        $safeSlug = preg_replace('/[^a-z0-9\-]/', '', strtolower($cat->getSlug())) ?: '';
        if ($safeSlug !== '') {
            $dir = dirname(__DIR__, 3) . '/public/static/images/icons/custom';
            foreach (['png', 'jpg', 'webp'] as $ext) {
                $path = $dir . '/' . $safeSlug . '.' . $ext;
                if (is_file($path)) {
                    @unlink($path);
                }
            }
        }

        $name = $cat->getName();
        $this->em->remove($cat);
        $this->em->flush();
        SessionManager::flash('info', "Category '{$name}' deleted.");
        return $this->redirect('/admin#tab:categories');
    }

    /** @param array<string, mixed> $file */
    private function saveCategoryIcon(array $file, string $slug): void
    {
        $err = (int) ($file['error'] ?? UPLOAD_ERR_NO_FILE);
        $tmp = (string) ($file['tmp_name'] ?? '');
        $size = (int) ($file['size'] ?? 0);
        if ($err !== UPLOAD_ERR_OK || $tmp === '' || !is_uploaded_file($tmp)) {
            throw WebException::unprocessable('Please choose a valid PNG, JPG, or WEBP icon file.');
        }
        if ($size <= 0 || $size > 2 * 1024 * 1024) {
            throw WebException::unprocessable('Category icon must be 2 MB or smaller.');
        }

        $finfo = new \finfo(FILEINFO_MIME_TYPE);
        $mime = (string) $finfo->file($tmp);
        $extMap = ['image/png' => 'png', 'image/jpeg' => 'jpg', 'image/webp' => 'webp'];
        if (!isset($extMap[$mime]) || @getimagesize($tmp) === false) {
            throw WebException::unprocessable('Only valid PNG, JPG, or WEBP images are allowed.');
        }

        $safeSlug = preg_replace('/[^a-z0-9\-]/', '', strtolower($slug)) ?: 'cat';
        $dir = dirname(__DIR__, 3) . '/public/static/images/icons/custom';
        if (!is_dir($dir)) {
            mkdir($dir, 0775, true);
        }
        foreach (['png', 'jpg', 'webp'] as $oldExt) {
            $oldPath = $dir . '/' . $safeSlug . '.' . $oldExt;
            if (is_file($oldPath)) {
                @unlink($oldPath);
            }
        }
        if (!move_uploaded_file($tmp, $dir . '/' . $safeSlug . '.' . $extMap[$mime])) {
            throw WebException::unprocessable('Failed to save uploaded category icon.');
        }
    }

    #[Route('POST', '/admin/venues', auth: true, roles: ['admin'], csrf: true)]
    public function addVenue(): null
    {
        try {
            (new VenueService($this->em))->add(
                $this->postString('name'),
                $this->postString('building'),
                $this->postString('location', Society::DEFAULT_LOCATION),
                $this->postInt('capacity'),
            );
            SessionManager::flash('success', 'Campus venue added.');
        } catch (WebException $e) {
            SessionManager::flash('error', $e->getMessage());
        }
        return $this->redirect('/admin');
    }

    #[Route('POST', '/admin/venues/{id}/status', auth: true, roles: ['admin'], csrf: true)]
    public function venueStatus(string $id): null
    {
        try {
            (new VenueService($this->em))->setStatus((int) $id, $this->postString('status'));
            SessionManager::flash('success', 'Campus venue status updated.');
        } catch (WebException $e) {
            SessionManager::flash('error', $e->getMessage());
        }
        return $this->redirect('/admin');
    }

    #[Route('POST', '/admin/events/{id}/feature', auth: true, roles: ['admin'], csrf: true)]
    public function toggleFeatured(string $id): null
    {
        /** @var Event|null $ev */
        $ev = $this->em->find(Event::class, (int) $id);
        if ($ev !== null) {
            $ev->setFeatured(!$ev->isFeatured());
            $this->em->flush();
            SessionManager::flash('info', 'Featured event status toggled.');
        }
        return $this->redirect('/admin');
    }
}
