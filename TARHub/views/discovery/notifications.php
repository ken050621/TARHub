<?php
/** @var callable(mixed): string $e */
/** @var list<\App\Entity\Discovery\Notification> $notifications */
?>
<div class="page-header">
    <div><h1>Notifications</h1><p class="muted">Updates from your societies and events.</p></div>
</div>
<div class="card">
    <?php if ($notifications === []): ?>
        <p class="muted">No notifications yet.</p>
    <?php else: ?>
        <?php foreach ($notifications as $n): ?>
            <div style="padding:11px 0;border-bottom:1px solid var(--border-rule);">
                <strong><?= $e($n->getTitle()) ?></strong>
                <span class="muted mono" style="font-size:0.78rem;margin-left:8px;"><?= $e($n->getCreatedAt()->format('Y-m-d H:i')) ?></span>
                <p style="margin:4px 0 0;"><?= $e($n->getMessage()) ?></p>
                <?php if (str_starts_with($n->getTitle(), 'Society Proposal ')): ?>
                    <a href="/societies/proposals">View my society proposals</a>
                <?php endif; ?>
            </div>
        <?php endforeach; ?>
    <?php endif; ?>
</div>
