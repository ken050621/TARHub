<?php
/**
 * Society Community Tab 1: Live Group Chat.
 * Author: TARHub Team (Module 2)
 * @var callable(mixed): string $e
 * @var callable(): string $csrf
 * @var \App\Entity\Auth\Society $society
 * @var list<\App\Entity\Discovery\ChatMessage> $messages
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
    <div class="comm-chat-stream" data-chat-messages="/community/<?= $sid ?>/chat/messages">
        <?php $viewerId = (int) $authUser['id']; require __DIR__ . '/community_chat_messages.php'; ?>
    </div>

    <form action="/community/<?= $sid ?>/chat" method="POST" class="comm-chat-composer">
        <input type="hidden" name="_csrf" value="<?= $e($csrf()) ?>">
        <input name="body" class="input" maxlength="2000" aria-label="Group chat message" required autocomplete="off" placeholder="Write a message to <?= $e($society->getName()) ?>...">
        <button type="submit" class="btn btn-primary btn-sm btn-pill" style="padding:10px 20px;flex-shrink:0;">Send</button>
    </form>
</div>
