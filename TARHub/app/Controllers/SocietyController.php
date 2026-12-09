<?php

/*
 * Click nbfs://nbhost/SystemFileSystem/Templates/Licenses/license-default.txt to change this license
 * Click nbfs://nbhost/SystemFileSystem/Templates/Scripting/PHPClass.php to edit this template
 */

/**
 * Description of SocietyController
 *
 * @author Loh Sin Yung
 */
declare(strict_types=1);

namespace app\Controllers;

use App\Services\MembershipService;
use App\Services\SocietyService;
use Core\BaseController;
use Core\Database;
use Throwable;

if (!defined('TARHUB_ROOT')) {
    http_response_code(403);
    exit('Direct access forbidden.');
}

class SocietyController extends BaseController {

    private SocietyService $societyService;
    private MembershipService $membershipService;

    public function __construct(Database $db) {
        $this->societyService = new SocietyService($db);
        $this->membershipService = new MembershipService($db);
    }

    private function requireLogin(): array {
        $this->startSecureSession();
        if (empty($_SESSION['tarhub_auth'])) {
            header('Location: /TARHub/TARHub/public/login');
            exit;
        }
        return $_SESSION['tarhub_auth'];
    }

    public function dashboard(): void {
        $auth = $this->requireLogin();
        $memberships = $this->membershipService->getUserMemberships((int) $auth['user_id']);
        $societies = $this->societyService->listDirectory();

        $this->render('module1/dashboard', [
            'pageTitle' => 'Module 1 Dashboard — Society & Committee Hub',
            'auth' => $auth,
            'memberships' => $memberships,
            'societies' => $societies,
            'switchCsrf' => $this->csrfField('module1_switch_society'),
            'dsaCsrf' => $this->csrfField('module1_dsa_action'),
            'flashSuccess' => $_SESSION['flash_success'] ?? null,
            'flashError' => $_SESSION['flash_error'] ?? null,
        ]);
        unset($_SESSION['flash_success'], $_SESSION['flash_error']);
    }

    public function directory(): void {
        $auth = $this->requireLogin();
        $search = isset($_GET['q']) ? (string) $_GET['q'] : null;
        $status = isset($_GET['status']) ? (string) $_GET['status'] : null;

        $this->render('module1/societies/directory', [
            'pageTitle' => 'Official Society Directory — TARHub',
            'auth' => $auth,
            'societies' => $this->societyService->listDirectory($search, $status),
            'search' => $search ?? '',
            'status' => $status ?? '',
            'joinCsrf' => $this->csrfField('module1_join_society'),
            'dsaCsrf' => $this->csrfField('module1_dsa_action'),
            'flashSuccess' => $_SESSION['flash_success'] ?? null,
            'flashError' => $_SESSION['flash_error'] ?? null,
        ]);
        unset($_SESSION['flash_success'], $_SESSION['flash_error']);
    }

    public function showApplyForm(): void {
        $auth = $this->requireLogin();
        $this->render('module1/societies/apply', [
            'pageTitle' => 'Register New Society — TARHub',
            'auth' => $auth,
            'csrfField' => $this->csrfField('module1_society_apply'),
            'flashError' => $_SESSION['flash_error'] ?? null,
        ]);
        unset($_SESSION['flash_error']);
    }

    public function storeApplication(): void {
        $auth = $this->requireLogin();
        try {
            $this->verifyCsrfPost('module1_society_apply');
            $data = $this->getRequestData();

            $this->societyService->submitRegistration(
                    (int) $auth['user_id'],
                    (string) ($data['society_code'] ?? ''),
                    (string) ($data['society_name'] ?? ''),
                    (string) ($data['category'] ?? 'General'),
                    (string) ($data['description'] ?? ''),
                    (string) ($data['academic_year'] ?? '2026/2027')
            );

            $_SESSION['flash_success'] = 'New society registration submitted for DSA approval.';
            header('Location: /TARHub/TARHub/public/module1/societies');
            exit;
        } catch (Throwable $e) {
            $_SESSION['flash_error'] = $e->getMessage();
            header('Location: /TARHub/TARHub/public/module1/societies/apply');
            exit;
        }
    }

    public function submitRenewal(): void {
        $this->requireLogin();
        try {
            $this->verifyCsrfPost('module1_dsa_action');
            $data = $this->getRequestData();
            $this->societyService->submitRenewal(
                    (int) ($data['society_id'] ?? 0),
                    (string) ($data['academic_year'] ?? '2027/2028')
            );
            $_SESSION['flash_success'] = 'Annual society renewal submitted to DSA.';
        } catch (Throwable $e) {
            $_SESSION['flash_error'] = $e->getMessage();
        }
        header('Location: /TARHub/TARHub/public/module1/societies');
        exit;
    }

    public function dsaReviewAction(): void {
        $auth = $this->requireLogin();
        try {
            if (($auth['account_type'] ?? '') !== 'dsa_officer') {
                throw new \DomainException('Only DSA Officers can approve or suspend societies.');
            }
            $this->verifyCsrfPost('module1_dsa_action');
            $data = $this->getRequestData();
            $societyId = (int) ($data['society_id'] ?? 0);
            $decision = (string) ($data['decision'] ?? '');

            if ($decision === 'approve') {
                $this->societyService->approveByDsa($societyId);
                $_SESSION['flash_success'] = 'Society approved and set to ACTIVE.';
            } elseif ($decision === 'suspend') {
                $this->societyService->suspendByDsa($societyId);
                $_SESSION['flash_success'] = 'Society suspended.';
            }
        } catch (Throwable $e) {
            $_SESSION['flash_error'] = $e->getMessage();
        }
        header('Location: /TARHub/TARHub/public/module1/societies');
        exit;
    }
}
