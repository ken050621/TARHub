<?php

declare(strict_types=1);

/**
 * Author: TARHub Team (Module 2 — Legacy Chat Redirects to Society Community Hub)
 */

namespace App\Controller\Web;

use App\Controller\Controller;
use App\Exception\WebException;
use App\Router\Route;
use App\Security\SessionManager;
use App\Service\Discovery\ChatService;

final readonly class ChatController extends Controller
{
    #[Route('GET', '/chat', auth: true)]
    public function index(): null
    {
        $user = $this->requireUser();
        $rooms = (new ChatService($this->em, $this->apiClient))->getAccessibleSocieties($user['id']);
        if ($rooms === []) {
            SessionManager::flash('info', 'Join an approved society from Home to enter its Society Community and Group Chat.');
            return $this->redirect('/home');
        }
        return $this->redirect('/community/' . (int) $rooms[0]->getId() . '?tab=chat');
    }

    #[Route('GET', '/chat/{societyId}', auth: true)]
    public function room(string $societyId): null
    {
        $user = $this->requireUser();
        $sid = (int) $societyId;
        // Enforces BOLA guard before redirecting
        (new ChatService($this->em, $this->apiClient))->assertRoomAccess($user['id'], $sid);
        return $this->redirect('/community/' . $sid . '?tab=chat');
    }

    #[Route('POST', '/chat/{societyId}', auth: true, csrf: true)]
    public function send(string $societyId): null
    {
        $user = $this->requireUser();
        $sid = (int) $societyId;
        try {
            (new ChatService($this->em, $this->apiClient))->postMessage($user['id'], $sid, $this->postString('body'));
        } catch (WebException $e) {
            if ($e->getCode() === 403) {
                throw $e;
            }
            SessionManager::flash('error', $e->getMessage());
        }
        return $this->redirect('/community/' . $sid . '?tab=chat');
    }
}
