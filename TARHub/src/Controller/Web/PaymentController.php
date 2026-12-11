<?php

declare(strict_types=1);

/** Author: TARHub Team (Module 4 - Stripe controller) */

namespace App\Controller\Web;

use App\Controller\Controller;
use App\Entity\Ticketing\Registration;
use App\Exception\WebException;
use App\Router\Route;
use App\Security\QrHmacSigner;
use App\Security\SessionManager;
use App\Service\Ticketing\StripePaymentService;
use App\Service\Ticketing\TicketingService;

final readonly class PaymentController extends Controller
{
    #[Route('GET', '/payments/stripe/success', auth: true)]
    public function success(): null
    {
        $user = $this->requireUser();
        try {
            $this->service()->verifyCheckout($this->queryString('session_id'), $user['id']);
            SessionManager::flash('success', 'Payment confirmed! Your QR ticket is ready.');
        } catch (WebException $e) {
            SessionManager::flash('error', $e->getMessage());
        }
        return $this->redirect('/tickets');
    }

    #[Route('POST', '/payments/stripe/webhook')]
    public function webhook(): string
    {
        try {
            $this->service()->handleWebhook((string) file_get_contents('php://input'), (string) ($_SERVER['HTTP_STRIPE_SIGNATURE'] ?? ''));
            return $this->jsonResponse(['received' => true]);
        } catch (WebException $e) {
            return $this->jsonResponse(['error' => $e->getMessage()], $e->statusCode);
        }
    }

    private function service(): StripePaymentService
    {
        $ticketing = new TicketingService($this->em, $this->apiClient, new QrHmacSigner((string) ($this->securityConfig['qr_hmac_secret'] ?? '')));
        return new StripePaymentService($this->em, $ticketing, $this->securityConfig);
    }
}
