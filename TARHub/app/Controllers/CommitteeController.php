<?php

/*
 * Click nbfs://nbhost/SystemFileSystem/Templates/Licenses/license-default.txt to change this license
 * Click nbfs://nbhost/SystemFileSystem/Templates/Scripting/PHPClass.php to edit this template
 */

/**
 * Description of CommitteeController
 *
 * @author Loh Sin Yung
 */
declare(strict_types=1);

namespace app\Controllers;

use App\Services\CommitteeService;
use App\Services\MembershipService;
use App\Services\SocietyService;
use Core\BaseController;
use Core\Database;
use Throwable;

if (!defined('TARHUB_ROOT')) {
    http_response_code(403);
    exit('Direct access forbidden.');
}

class CommitteeController extends BaseController {

    private CommitteeService $committeeService;
    private MembershipService $membershipService;
    private SocietyService $societyService;

    public function __construct(Database $db) {
        $this->committeeService = new CommitteeService($db);
        $this->membershipService = new MembershipService($db);
        $this->societyService = new SocietyService($db);
    }

    public function index(): void {
        $this->startSecureSession();
        if (empty($_SESSION['tarhub_auth'])) {
            header('Location: /TARHub/TARHub/public/login');
            exit;
        }
        $auth = $_SESSION['tarhub_auth'];
        $societyId = (int) ($_GET['society_id'] ?? ($auth['module1_society_id'] ?: 1));

        $society = $this->societyService->getSociety($societyId);
        $activeMembers = $this->membershipService->getRoster($societyId, null, 'ACTIVE');

        $this->render('module1/committee/roles', [
            'pageTitle' => 'Committee Role Management — TARHub',
            'auth' => $auth,
            'society' => $society,
            'members' => $activeMembers,
            'permissionMatrix' => $this->committeeService->getRolePermissionMatrix(),
            'csrfField' => $this->csrfField('module1_committee_role'),
            'flashSuccess' => $_SESSION['flash_success'] ?? null,
            'flashError' => $_SESSION['flash_error'] ?? null,
        ]);
        unset($_SESSION['flash_success'], $_SESSION['flash_error']);
    }

    public function updateRole(): void {
        $this->startSecureSession();
        if (empty($_SESSION['tarhub_auth'])) {
            header('Location: /TARHub/TARHub/public/login');
            exit;
        }
        $auth = $_SESSION['tarhub_auth'];
        $societyId = (int) ($_POST['society_id'] ?? 1);

        try {
            $this->verifyCsrfPost('module1_committee_role');
            $data = $this->getRequestData();
            $societyId = (int) ($data['society_id'] ?? 1);

            $this->committeeService->assignRole(
                    (int) $auth['user_id'],
                    (string) ($auth['account_type'] ?? 'student'),
                    $societyId,
                    (int) ($data['member_id'] ?? 0),
                    (string) ($data['committee_role'] ?? 'ordinary_member')
            );
            $_SESSION['flash_success'] = 'Committee role and dynamic permissions updated.';
        } catch (Throwable $e) {
            $_SESSION['flash_error'] = $e->getMessage();
        }

        header('Location: /TARHub/TARHub/public/module1/committee?society_id=' . $societyId);
        exit;
    }
}
