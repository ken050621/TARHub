<?php

declare(strict_types=1);

/**
 * Author: TARHub Team (Module 4 - Promo Code Controller)
 */

namespace App\Controller\Web;

use App\Controller\Controller;
use App\DTO\Request\CreatePromoCodeRequestDTO;
use App\Exception\WebException;
use App\Router\Route;
use App\Security\SessionManager;
use App\Service\Ticketing\PromoCodeService;

final readonly class PromoCodeController extends Controller
{
    #[Route('GET', '/manage/{societyId}/events/{eventId}/promos', auth: true)]
    public function index(string $societyId, string $eventId): string
    {
        $user = $this->requireUser();
        $sid = (int) $societyId;
        $data = (new PromoCodeService($this->em))->getForOrganizer($user['id'], (int) $eventId);
        $society = $data['society'];
        if ((int) $society->getId() !== $sid) {
            throw WebException::notFound('Event not found.');
        }

        return $this->render('ticketing/manage_promos', [
            'pageTitle'       => 'Promo Codes — ' . $data['event']->getTitle(),
            'society'         => $society,
            'portalCtx'       => $this->buildPortalContext($user, $society),
            'event'           => $data['event'],
            'publishedEvents' => $data['publishedEvents'],
            'promoItems'      => $data['promoItems'],
            'summary'         => $data['summary'],
            'societyId'       => $sid,
        ]);
    }

    #[Route('POST', '/manage/{societyId}/events/{eventId}/promos', auth: true, csrf: true)]
    public function store(string $societyId, string $eventId): null
    {
        $user = $this->requireUser();
        $sid = (int) $societyId;
        $eid = (int) $eventId;

        try {
            $dto = CreatePromoCodeRequestDTO::fromPost($_POST, $user['id'], $eid);
            $promo = (new PromoCodeService($this->em))->create($dto);
            SessionManager::flash('success', "Promo code {$promo->getCode()} created ({$promo->getDiscountPercent()}% off).");
        } catch (WebException $e) {
            SessionManager::flash('error', $e->getMessage());
        }

        return $this->redirect('/manage/' . $sid . '/events/' . $eid . '/promos');
    }

    #[Route('POST', '/manage/{societyId}/events/{eventId}/promos/{promoId}/delete', auth: true, csrf: true)]
    public function delete(string $societyId, string $eventId, string $promoId): null
    {
        $user = $this->requireUser();
        $sid = (int) $societyId;
        $eid = (int) $eventId;

        try {
            (new PromoCodeService($this->em))->delete($user['id'], (int) $promoId, $eid);
            SessionManager::flash('info', 'Promo code deleted.');
        } catch (WebException $e) {
            SessionManager::flash('error', $e->getMessage());
        }

        return $this->redirect('/manage/' . $sid . '/events/' . $eid . '/promos');
    }
}
