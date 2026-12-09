<?php

/*
 * Click nbfs://nbhost/SystemFileSystem/Templates/Licenses/license-default.txt to change this license
 * Click nbfs://nbhost/SystemFileSystem/Templates/Scripting/PHPClass.php to edit this template
 */

/**
 * Description of MemberController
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

class MemberController extends BaseController {

    private MembershipService $membershipService;
    private SocietyService $societyService;

    public function __construct(Database $db) {
        $this->membershipService = new MembershipService($db);
        $this->societyService = new SocietyService($db);
    }

    public function join(): void {
        $this->startSecureSession();
        if (empty($_SESSION['tarhub_auth'])) {
            header('Location: /TARHub/TARHub/public/login');
            exit;
        }

        try {
            $this->verifyCsrfPost('module1_join_society');
            $data = $this->getRequestData();
            $this->membershipService->applyToJoin(
                    (int) $_SESSION['tarhub_auth']['user_id'],
                    (int) ($data['society_id'] ?? 0)
            );
            $_SESSION['flash_success'] = 'Membership application submitted to the society committee.';
        } catch (Throwable $e) {
            $_SESSION['flash_error'] = $e->getMessage();
        }

        header('Location: /TARHub/TARHub/public/module1/societies');
        exit;
    }

    public function roster(): void {
        $this->startSecureSession();
        if (empty($_SESSION['tarhub_auth'])) {
            header('Location: /TARHub/TARHub/public/login');
            exit;
        }
        $auth = $_SESSION['tarhub_auth'];
        $societyId = (int) ($_GET['society_id'] ?? ($auth['module1_society_id'] ?: 1));
        $search = isset($_GET['q']) ? (string) $_GET['q'] : null;

        $this->render('module1/members/roster', [
            'pageTitle' => 'Member Roster Management — TARHub',
            'auth' => $auth,
            'society' => $this->societyService->getSociety($societyId),
            'members' => $this->membershipService->getRoster($societyId, $search),
            'search' => $search ?? '',
            'csrfField' => $this->csrfField('module1_member_decision'),
            'flashSuccess' => $_SESSION['flash_success'] ?? null,
            'flashError' => $_SESSION['flash_error'] ?? null,
        ]);
        unset($_SESSION['flash_success'], $_SESSION['flash_error']);
    }

    public function decide(): void {
        $this->startSecureSession();
        if (empty($_SESSION['tarhub_auth'])) {
            header('Location: /TARHub/TARHub/public/login');
            exit;
        }
        $auth = $_SESSION['tarhub_auth'];
        $societyId = (int) ($_POST['society_id'] ?? 1);

        try {
            $this->verifyCsrfPost('module1_member_decision');
            $data = $this->getRequestData();
            $societyId = (int) ($data['society_id'] ?? 1);
            $approve = (($data['decision'] ?? '') === 'approve');

            $this->membershipService->decideApplication(
                    (int) $auth['user_id'],
                    $societyId,
                    (int) ($data['member_id'] ?? 0),
                    $approve
            );
            $_SESSION['flash_success'] = $approve ? 'Member application approved.' : 'Member application rejected.';
        } catch (Throwable $e) {
            $_SESSION['flash_error'] = $e->getMessage();
        }

        header('Location: /TARHub/TARHub/public/module1/members?society_id=' . $societyId);
        exit;
    }

    public function profile(): void {
        $this->startSecureSession();
        if (empty($_SESSION['tarhub_auth'])) {
            header('Location: /TARHub/TARHub/public/login');
            exit;
        }

        $memberId = (int) ($_GET['member_id'] ?? 0);
        $data = $this->membershipService->getMemberEngagementProfile($memberId);

        $this->render('module1/members/profile', [
            'pageTitle' => 'Member Engagement Profile — TARHub',
            'auth' => $_SESSION['tarhub_auth'],
            'member' => $data['member'],
            'engagement' => $data['engagement'],
        ]);
    }
}
