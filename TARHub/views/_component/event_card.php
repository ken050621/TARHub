<?php
/** @var callable(mixed): string $e */
/** @var array<string, mixed> $ev */
require_once __DIR__ . '/icons.php';
$price = (float) ($ev['ticketPrice'] ?? 0);
$cover = $ev['coverUrl'] ?? tarhub_event_cover((string) ($ev['category'] ?? ''), (string) ($ev['mode'] ?? 'on-campus'));
$isMembers = ($ev['accessPolicy'] ?? 'public') === 'members_only';
?>
<article class="event-card">
    <a href="/events/<?= $e($ev['id']) ?>" class="event-cover" style="display:block;">
        <img src="<?= $e($cover) ?>" alt="<?= $e($ev['title']) ?>" loading="lazy">
        <div class="event-cover-badges">
            <span class="cover-tag"><?= $e($ev['category'] ?? 'Campus') ?></span>
            <?php if ($isMembers): ?>
                <span class="cover-tag" style="background:var(--ink);color:#fff;">Members Only</span>
            <?php elseif (($ev['mode'] ?? '') === 'online'): ?>
                <span class="cover-tag" style="background:var(--brand-accent);color:#fff;">Online</span>
            <?php endif; ?>
        </div>
    </a>
    <div class="event-card-body">
        <div class="event-date mono"><?= $e($ev['startTime'] ?? '') ?></div>
        <h3 class="event-title">
            <a href="/events/<?= $e($ev['id']) ?>" style="color:var(--ink);"><?= $e($ev['title']) ?></a>
        </h3>
        <div class="event-meta">by <strong><?= $e($ev['societyName'] ?? 'TAR UMT Society') ?></strong></div>
        <div class="event-meta"><?= tarhub_icon('map-pin', 'icon icon-sm') ?> <?= $e($ev['venueName'] ?? 'TAR UMT Campus') ?></div>
        <div class="event-footer">
            <span class="mono" style="font-weight:700;color:<?= $price > 0 ? 'var(--ink)' : 'var(--sem-success)' ?>;">
                <?= $price > 0 ? 'RM ' . number_format($price, 2) : 'Free' ?>
            </span>
            <span class="muted tabular" style="display:inline-flex;align-items:center;gap:4px;">
                <?= tarhub_icon('users', 'icon icon-sm') ?> <?= $e($ev['capacity'] ?? 0) ?> seats
            </span>
        </div>
    </div>
</article>
