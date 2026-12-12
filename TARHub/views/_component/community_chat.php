<?php
/**
 * Society Community Tab 1: Live Group Chat.
 * Author: TARHub Team (Module 2)
 * @var callable(mixed): string $e
 * @var callable(): string $csrf
 * @var \App\Core\View $view
 * @var \App\Entity\Auth\Society $society
 * @var array{messages: list<\App\Entity\Discovery\ChatMessage>, hasOlder: bool, beforeId: ?int}|null $messagePage
 * @var string|null $searchTerm
 * @var array<string, mixed> $authUser
 * @var list<\App\Entity\Auth\SocietyMembership> $members
 */
$sid = (int) $society->getId();
?>
<div class="portal-header">
    <div>
        <div class="portal-eyebrow">Protected Member Room · Live Sync</div>
        <h1><?= $e($society->getName()) ?> Chat</h1>
        <p>Message fellow approved members, Co-Organizers, and Society Owners in real time.</p>
    </div>
    <div class="portal-actions">
        <span class="kpi-pill green">● <?= count($members) ?> Members in Community</span>
    </div>
</div>

<div class="comm-chat-card">
    <form class="comm-chat-search" action="/community/<?= $sid ?>" method="GET" data-chat-search>
        <input type="hidden" name="tab" value="chat">
        <label for="chat-search">Search message history</label>
        <div class="comm-chat-search-controls">
            <input id="chat-search" name="q" class="input" type="search" maxlength="100" value="<?= $e($searchTerm ?? '') ?>" placeholder="Search messages..." autocomplete="off">
            <button type="submit" class="btn btn-outline btn-sm">Search</button>
            <button type="button" class="btn btn-outline btn-sm" data-chat-search-clear <?= $searchTerm === null ? 'hidden' : '' ?>>Clear</button>
        </div>
    </form>
    <div class="comm-chat-live-status" data-chat-live-status data-state="connecting" role="status" aria-live="polite">
        <span data-chat-live-label>Checking live updates…</span>
        <button type="button" class="btn btn-outline btn-sm" data-chat-retry hidden>Retry</button>
    </div>
    <div class="comm-chat-stream" data-chat-messages="/community/<?= $sid ?>/chat/messages" data-chat-search-term="<?= $e($searchTerm ?? '') ?>">
        <?php
        $messagePage ??= ['messages' => [], 'hasOlder' => false, 'beforeId' => null];
        echo $view->renderPartial('_component/community_chat_page', [
            'messages' => $messagePage['messages'],
            'hasOlder' => $messagePage['hasOlder'],
            'beforeId' => $messagePage['beforeId'],
            'societyId' => $sid,
            'viewerId' => (int) $authUser['id'],
            'searchTerm' => $searchTerm ?? null,
        ]);
        ?>
    </div>
    <p class="comm-chat-history-status" data-chat-history-status role="status" aria-live="polite" tabindex="-1" hidden></p>

    <form action="/community/<?= $sid ?>/chat" method="POST" class="comm-chat-composer" data-chat-send>
        <input type="hidden" name="_csrf" value="<?= $e($csrf()) ?>">
        <input name="body" class="input" maxlength="2000" aria-label="Group chat message" required autocomplete="off" placeholder="Write a message to <?= $e($society->getName()) ?>...">
        <button type="submit" class="btn btn-primary btn-sm btn-pill" style="padding:10px 20px;flex-shrink:0;">Send</button>
        <p class="comm-chat-send-status" data-chat-send-status role="status" aria-live="polite" hidden></p>
    </form>
</div>
