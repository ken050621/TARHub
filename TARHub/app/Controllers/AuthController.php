<?php

/*
 * Click nbfs://nbhost/SystemFileSystem/Templates/Licenses/license-default.txt to change this license
 * Click nbfs://nbhost/SystemFileSystem/Templates/Scripting/PHPClass.php to edit this template
 */

declare(strict_types=1);
namespace app\Controllers;

/**
 * Description of AuthController
 *
 * @author Loh Sin Yung
 */

use App\Services\AuthService;
use Core\BaseController;
use Core\Database;
use Throwable;

if (!defined('TARHUB_ROOT')) {
    http_response_code(403);
    exit('Direct access forbidden.');
}

class AuthController extends BaseController {

    private AuthService $authService;

    public function __construct(Database $db) {
        $this->authService = new AuthService($db);
    }

    public function showLogin(): void {
        $this->startSecureSession();
        if (!empty($_SESSION['tarhub_auth'])) {
            header('Location: /TARHub/TARHub/public/module1/dashboard');
            exit;
        }

        $this->render('module1/login', [
            'pageTitle' => 'Login — TARHub Module 1',
            'csrfField' => $this->csrfField('module1_login'),
            'error' => $_SESSION['flash_error'] ?? null,
            'success' => $_SESSION['flash_success'] ?? null,
        ]);
        unset($_SESSION['flash_error'], $_SESSION['flash_success']);
    }

    public function login(): void {
        try {
            $this->verifyCsrfPost('module1_login');
            $data = $this->getRequestData();
            $email = trim((string) ($data['email'] ?? ''));
            $password = (string) ($data['password'] ?? '');

            $this->authService->authenticate($email, $password);
            header('Location: /TARHub/TARHub/public/module1/dashboard');
            exit;
        } catch (Throwable $e) {
            $this->startSecureSession();
            $_SESSION['flash_error'] = $e->getMessage();
            header('Location: /TARHub/TARHub/public/login');
            exit;
        }
    }

    public function showRegister(): void {
        $this->startSecureSession();
        $this->render('module1/register', [
            'pageTitle' => 'Student Registration — TARHub Module 1',
            'csrfField' => $this->csrfField('module1_register'),
            'error' => $_SESSION['flash_error'] ?? null,
        ]);
        unset($_SESSION['flash_error']);
    }

    public function register(): void {
        try {
            $this->verifyCsrfPost('module1_register');
            $data = $this->getRequestData();

            $this->authService->register(
                    (string) ($data['student_staff_id'] ?? ''),
                    (string) ($data['full_name'] ?? ''),
                    (string) ($data['email'] ?? ''),
                    (string) ($data['password'] ?? '')
            );

            $this->startSecureSession();
            $_SESSION['flash_success'] = 'Account registered successfully. Please log in.';
            header('Location: /TARHub/TARHub/public/login');
            exit;
        } catch (Throwable $e) {
            $this->startSecureSession();
            $_SESSION['flash_error'] = $e->getMessage();
            header('Location: /TARHub/TARHub/public/register');
            exit;
        }
    }

    public function switchSociety(): void {
        $this->startSecureSession();
        if (empty($_SESSION['tarhub_auth'])) {
            header('Location: /TARHub/TARHub/public/login');
            exit;
        }

        try {
            $this->verifyCsrfPost('module1_switch_society');
            $data = $this->getRequestData();
            $societyId = (int) ($data['society_id'] ?? 0);
            $this->authService->switchActiveSociety((int) $_SESSION['tarhub_auth']['user_id'], $societyId);
            $_SESSION['flash_success'] = 'Active society context switched.';
        } catch (Throwable $e) {
            $_SESSION['flash_error'] = $e->getMessage();
        }

        header('Location: /TARHub/TARHub/public/module1/dashboard');
        exit;
    }

    public function logout(): void {
        $this->authService->logout();
        header('Location: /TARHub/TARHub/public/login');
        exit;
    }
}
