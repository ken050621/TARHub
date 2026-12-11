<?php
/**
 * Society Community Tab 1: Live Group Chat.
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
    <div class="comm-chat-stream" data-chat-messages>
        <?php if ($messages === []): ?>
            <div class="comm-chat-empty">
                <div class="comm-chat-empty-icon">💬</div>
                <strong>Start the conversation</strong>
                <p class="muted" style="margin:4px 0 0;font-size:0.86rem;">No messages yet. Say hello to <?= $e($society->getName()) ?>!</p>
            </div>
        <?php else: ?>
            <?php foreach ($messages as $m):
                $isMine = (int) $m->getSender()->getId() === (int) $authUser['id'];
            ?>
                <div class="comm-msg <?= $isMine ? 'comm-msg-mine' : 'comm-msg-other' ?>">
                    <?php if (!$isMine): ?>
                        <span class="comm-msg-avatar"><?= $e(strtoupper(substr($m->getSender()->getName(), 0, 1))) ?></span>
                    <?php endif; ?>
                    <div class="comm-msg-bubble">
                        <div class="comm-msg-meta">
                            <strong><?= $e($isMine ? 'You' : $m->getSender()->getName()) ?></strong>
                            <span class="mono"><?= $e($m->getCreatedAt()->format('d M · H:i')) ?></span>
                        </div>
                        <div class="comm-msg-body"><?= $e($m->getBody()) ?></div>
                    </div>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>

    <form action="/community/<?= $sid ?>/chat" method="POST" class="comm-chat-composer">
        <input type="hidden" name="_csrf" value="<?= $e($csrf()) ?>">
        <input name="body" class="input" required autocomplete="off" placeholder="Write a message to <?= $e($society->getName()) ?>...">
        <button type="submit" class="btn btn-primary btn-sm btn-pill" style="padding:10px 20px;flex-shrink:0;">Send</button>
    </form>
</div>
