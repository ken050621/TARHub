<?php
/** Author: TARHub Team (Module 2) */
/** @var int $viewerId */
/** @var list<\App\Entity\Discovery\ChatMessage> $messages */
/** @var callable(mixed): string $e */
?>
<?php foreach ($messages as $m):
    $isMine = (int) $m->getSender()->getId() === $viewerId;
?>
    <div class="comm-msg <?= $isMine ? 'comm-msg-mine' : 'comm-msg-other' ?>" data-chat-message-id="<?= (int) $m->getId() ?>">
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
