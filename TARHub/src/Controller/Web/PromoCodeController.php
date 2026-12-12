<?php

declare(strict_types=1);

/** Author: TARHub Team (Module 4 - Promo Code Controller) */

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
        $data = (new PromoCodeService($this->em))->getForOrganizer($user['id'], (int) $eventId);
        if ((int) $data['event']->getSociety()->getId() !== (int) $societyId) throw WebException::notFound('Event not found.');
        return $this->render('ticketing/manage_promos', [
            'pageTitle' => 'Promo Codes - ' . $data['event']->getTitle(),
            'event' => $data['event'], 'promos' => $data['promos'], 'societyId' => (int) $societyId,
        ]);
    }

    #[Route('POST', '/manage/{societyId}/events/{eventId}/promos', auth: true, csrf: true)]
    public function store(string $societyId, string $eventId): null
    {
        $user = $this->requireUser();
        try {
            $dto = CreatePromoCodeRequestDTO::fromPost($_POST, $user['id'], (int) $eventId);
            (new PromoCodeService($this->em))->create($dto);
            SessionManager::flash('success', 'Promo code created.');
        } catch (WebException $e) { SessionManager::flash('error', $e->getMessage()); }
        return $this->redirect('/manage/' . (int) $societyId . '/events/' . (int) $eventId . '/promos');
    }

    #[Route('POST', '/manage/{societyId}/events/{eventId}/promos/{promoId}/delete', auth: true, csrf: true)]
    public function delete(string $societyId, string $eventId, string $promoId): null
    {
        $user = $this->requireUser();
        try { (new PromoCodeService($this->em))->delete($user['id'], (int) $promoId); SessionManager::flash('info', 'Promo code deleted.'); }
        catch (WebException $e) { SessionManager::flash('error', $e->getMessage()); }
        return $this->redirect('/manage/' . (int) $societyId . '/events/' . (int) $eventId . '/promos');
    }
}
