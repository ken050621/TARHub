<?php
/** Author: TARHub Team (Module 2 - Chat Message Bubbles with Day Dividers) */
/** @var int $viewerId */
/** @var list<\App\Entity\Discovery\ChatMessage> $messages */
/** @var callable(mixed): string $e */
$todayKey = \App\Core\Clock::now()->format('Y-m-d');
$yesterdayKey = \App\Core\Clock::now()->modify('-1 day')->format('Y-m-d');
$lastDayKey = null;
$tones = ['is-c0', 'is-c1', 'is-c2', 'is-c3', 'is-c4', 'is-c5'];
?>
<?php foreach ($messages as $m):
    $isMine = (int) $m->getSender()->getId() === $viewerId;
    $senderName = $m->getSender()->getName();
    $dayKey = $m->getCreatedAt()->format('Y-m-d');
    if ($dayKey !== $lastDayKey):
        $lastDayKey = $dayKey;
        $dayLabel = $dayKey === $todayKey ? 'Today' : ($dayKey === $yesterdayKey ? 'Yesterday' : $m->getCreatedAt()->format('j M Y'));
?>
    <div class="comm-day-divider" data-chat-day="<?= $e($dayKey) ?>"><span><?= $e($dayLabel) ?></span></div>
<?php endif;
    $tone = $tones[((int) $m->getSender()->getId()) % 6];
?>
    <div class="comm-msg <?= $isMine ? 'comm-msg-mine' : 'comm-msg-other' ?>" data-chat-message-id="<?= (int) $m->getId() ?>" data-chat-msg-day="<?= $e($dayKey) ?>">
        <?php if (!$isMine): ?>
            <span class="soc-av <?= $tone ?> comm-msg-av" aria-hidden="true"><?= $e(strtoupper(mb_substr($senderName, 0, 1))) ?></span>
        <?php endif; ?>
        <div class="comm-msg-bubble">
            <div class="comm-msg-meta">
                <strong><?= $e($isMine ? 'You' : $senderName) ?></strong>
                <span class="mono"><?= $e($m->getCreatedAt()->format('g:i A')) ?></span>
            </div>
            <div class="comm-msg-body"><?= nl2br($e($m->getBody())) ?></div>
        </div>
    </div>
<?php endforeach; ?>
