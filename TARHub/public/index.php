<?php

/**
 * TARHub Public Front Controller
 *
 * All application requests route through TARHub/public/index.php.
 * Internal folders (app/, config/, core/, storage/, database/) remain
 * outside the Apache public DocumentRoot.
 *
 * @author Lee Kai Sheng
 */
declare(strict_types=1);

define('TARHUB_ROOT', dirname(__DIR__));

require_once TARHUB_ROOT . '/core/Autoloader.php';
Core\Autoloader::register();

try {
    $dbConfig = require TARHUB_ROOT . '/config/database.php';
    $database = new Core\Database($dbConfig);

    $router = new Core\Router();
    $homeController = new App\Controllers\HomeController($database);
    $dashboardController = new App\Controllers\DashboardController($database);
    $budgetController = new App\Controllers\BudgetController($database);
    $sponsorshipController = new App\Controllers\SponsorshipController($database);
    $claimController = new App\Controllers\ClaimController($database);
    $reportController = new App\Controllers\ReportController($database);
    $receiptController = new App\Controllers\ReceiptController($database);
    $apiController = new App\Controllers\ApiController($database);
    $eventProposalController = new App\Controllers\EventProposalController($database);
    $module4Controller = new App\Controllers\Module4Controller($database);

    // Module 5 Pages & Endpoints
    $router->get('/', [$dashboardController, 'index']);
    $router->get('/dashboard', [$dashboardController, 'index']);

    $router->get('/budgets', [$budgetController, 'index']);
    $router->get('/budgets/{id}', [$budgetController, 'detail']);
    $router->post('/budgets', [$budgetController, 'store']);
    $router->post('/budgets/{id}/update', [$budgetController, 'update']);

    $router->get('/sponsorships', [$sponsorshipController, 'index']);
    $router->get('/sponsorships/{id}', [$sponsorshipController, 'detail']);
    $router->post('/sponsorships', [$sponsorshipController, 'store']);
    $router->post('/sponsorships/{id}/update', [$sponsorshipController, 'update']);
    $router->post('/sponsorships/{id}/payment', [$sponsorshipController, 'recordPayment']);
    $router->post('/sponsorships/{id}/decrypt', [$sponsorshipController, 'decryptSensitive']);

    $router->get('/claims', [$claimController, 'index']);
    $router->get('/claims/{id}', [$claimController, 'detail']);
    $router->post('/claims', [$claimController, 'store']);
    $router->post('/claims/{id}/receipts', [$claimController, 'uploadReceipt']);
    $router->post('/claims/{id}/approve', [$claimController, 'approve']);
    $router->post('/claims/{id}/request-amendment', [$claimController, 'requestAmendment']);
    $router->post('/claims/{id}/reject', [$claimController, 'reject']);
    $router->post('/claims/{id}/resubmit', [$claimController, 'resubmit']);
    $router->post('/claims/{id}/reimburse', [$claimController, 'reimburse']);
    $router->post('/claims/{id}/decrypt-payout', [$claimController, 'decryptPayout']);

    $router->get('/reports', [$reportController, 'index']);
    $router->get('/reports/scope/{scope}', [$reportController, 'scopeJson']);
    $router->get('/reports/export', [$reportController, 'exportCsv']);
    $router->post('/reports/signoff', [$reportController, 'signOff']);

    $router->get('/receipts/{id}', [$receiptController, 'show']);

    // Module 2 Event Proposal & Approval
    $router->get('/events', [$eventProposalController, 'index']);
    $router->post('/events', [$eventProposalController, 'store']);
    $router->post('/events/{id}/review', [$eventProposalController, 'review']);

    // Inter-module REST endpoints (Module 2 Financial Clearance & Module 4 status)
    $router->post('/api/v1/financial-clearance', [$apiController, 'financialClearance']);
    $router->get('/api/v1/clearance-logs', [$apiController, 'clearanceLogs']);
    $router->get('/api/v1/module4/status', [$apiController, 'module4Status']);
    $router->get('/api/v1/events/{requestId}', [$eventProposalController, 'publicStatus']);

    // Module 4: Ticketing, Attendance & Soft-Skill Points
    $router->get('/module4/events', [$module4Controller, 'catalogPage']);
    $router->get('/module4/check-in', [$module4Controller, 'checkInPage']);
    $router->get('/module4/points', [$module4Controller, 'pointsPage']);
    $router->get('/module4/tickets', [$module4Controller, 'ticketsPage']);
    $router->get('/module4/participants', [$module4Controller, 'participantsPage']);
    $router->get('/module4/notifications', [$module4Controller, 'notificationsPage']);
    $router->get('/module4/refunds', [$module4Controller, 'refundsPage']);
    $router->post('/api/v1/module4/events/{id}/status', [$module4Controller, 'updateEventStatus']);
    $router->post('/api/v1/module4/refunds/{id}/status', [$module4Controller, 'updateRefundStatus']);
    $router->get('/api/v1/module4/events', [$module4Controller, 'events']);
    $router->post('/api/v1/module4/registrations', [$module4Controller, 'register']);
    $router->post('/api/v1/module4/check-in', [$module4Controller, 'checkIn']);
    $router->get('/api/v1/module4/points/{studentId}', [$module4Controller, 'points']);
    $router->get('/api/v1/module4/activity-points/{studentId}', [$module4Controller, 'activityPoints']);
    $router->post('/api/v1/module4/tickets/{ticketCode}/refresh', [$module4Controller, 'refreshTicket']);
    $router->post('/api/v1/module4/sync-approved-events', [$module4Controller, 'syncApprovedEvents']);
    $router->post('/api/v1/module4/sync-venue/{externalEventId}', [$module4Controller, 'syncVenueAllocation']);

    // Module 1: Authentication, Society & Committee Management
    $authController = new App\Controllers\AuthController($database);
    $societyController = new App\Controllers\SocietyController($database);
    $committeeController = new App\Controllers\CommitteeController($database);
    $memberController = new App\Controllers\MemberController($database);
    $module1Api = new App\Controllers\Module1ApiController($database);

    // Module 1 Auth & Session Routes
    $router->get('/login', [$authController, 'showLogin']);
    $router->post('/login', [$authController, 'login']);
    $router->get('/register', [$authController, 'showRegister']);
    $router->post('/register', [$authController, 'register']);
    $router->get('/logout', [$authController, 'logout']);

    // Module 1 Dashboard, Societies, Committee & Members
    $router->get('/module1/dashboard', [$societyController, 'dashboard']);
    $router->post('/module1/switch-society', [$authController, 'switchSociety']);

    $router->get('/module1/societies', [$societyController, 'directory']);
    $router->get('/module1/societies/apply', [$societyController, 'showApplyForm']);
    $router->post('/module1/societies/apply', [$societyController, 'storeApplication']);
    $router->post('/module1/societies/renew', [$societyController, 'submitRenewal']);
    $router->post('/module1/societies/dsa-review', [$societyController, 'dsaReviewAction']);

    $router->get('/module1/committee', [$committeeController, 'index']);
    $router->post('/module1/committee/assign', [$committeeController, 'updateRole']);

    $router->get('/module1/members', [$memberController, 'roster']);
    $router->post('/module1/members/join', [$memberController, 'join']);
    $router->post('/module1/members/decide', [$memberController, 'decide']);
    $router->get('/module1/members/profile', [$memberController, 'profile']);

    // Module 1 Exposed REST API (Committee Verification for Module 2)
    $router->get('/api/v1/committee/verify', [$module1Api, 'verifyCommitteeMember']);
    $router->post('/api/v1/committee/verify', [$module1Api, 'verifyCommitteeMember']);

    $router->setNotFoundHandler([$homeController, 'notFound']);

    $router->dispatch(
            $_SERVER['REQUEST_METHOD'] ?? 'GET',
            $_SERVER['REQUEST_URI'] ?? '/',
            $_SERVER['SCRIPT_NAME'] ?? ''
    );
} catch (Throwable $e) {
    error_log('TARHub Front Controller Error: ' . $e->getMessage());
    http_response_code(500);
    header('Content-Type: text/html; charset=utf-8');
    echo '<!DOCTYPE html><html lang="en"><head><meta charset="UTF-8"><title>Service Unavailable</title></head>';
    echo '<body style="font-family:system-ui,sans-serif;padding:2rem;"><h2>Something went wrong</h2>';
    echo '<p>An unexpected application error occurred. Please try again later.</p></body></html>';
}
