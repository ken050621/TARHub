<?php
/** @var callable(mixed): string $e */
/** @var callable(): string $csrf */
/** @var array<string, mixed> $ev */
/** @var bool|null $isSaved */
/** @var bool|null $canSave */
require_once __DIR__ . '/icons.php';
$price = (float) ($ev['ticketPrice'] ?? 0);
$cover = $ev['coverUrl'] ?? tarhub_event_cover((string) ($ev['category'] ?? ''), (string) ($ev['mode'] ?? 'on-campus'));
$isMembers = ($ev['accessPolicy'] ?? 'public') === 'members_only';
$isOnline = ($ev['mode'] ?? '') === 'online';
$saved = (bool) ($isSaved ?? false);
$allowSave = (bool) ($canSave ?? false);
$societyName = (string) ($ev['societyName'] ?? 'TAR UMT Society');
$societyInitial = strtoupper(substr(trim($societyName) ?: 'T', 0, 1));
$rawStart = (string) ($ev['startTime'] ?? '');
$formattedDate = $rawStart;
if ($rawStart !== '') {
    try {
        $formattedDate = (new \DateTimeImmutable($rawStart))->format('D, d M · g:i A');
    } catch (\Throwable) {
        $formattedDate = $rawStart;
    }
}
?>
<article class="event-card">
    <div class="event-cover-wrap">
        <a href="/events/<?= $e($ev['id']) ?>" class="event-cover" tabindex="-1">
            <img src="<?= $e($cover) ?>" alt="<?= $e($ev['title']) ?>" loading="lazy">
            <span class="event-cover-scrim" aria-hidden="true"></span>
        </a>
        <div class="event-cover-pills">
            <span class="cover-tag"><?= $e($ev['category'] ?? 'Campus') ?></span>
            <?php if ($isMembers): ?>
                <span class="cover-tag is-dark">Members</span>
            <?php elseif ($isOnline): ?>
                <span class="cover-tag is-indigo">Online</span>
            <?php endif; ?>
        </div>
        <?php if ($allowSave): ?>
            <button type="button"
                    class="event-save-btn <?= $saved ? 'is-saved' : '' ?>"
                    data-save-event="<?= (int) $ev['id'] ?>"
                    data-csrf="<?= $e($csrf()) ?>"
                    aria-pressed="<?= $saved ? 'true' : 'false' ?>"
                    aria-label="<?= $saved ? 'Remove from saved events' : 'Save event' ?>"
                    title="<?= $saved ? 'Saved' : 'Save event' ?>">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="M19 21l-7-5-7 5V5a2 2 0 0 1 2-2h10a2 2 0 0 1 2 2z"/>
                </svg>
            </button>
        <?php else: ?>
            <a href="/login" class="event-save-btn" aria-label="Sign in to save event" title="Sign in to save">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="M19 21l-7-5-7 5V5a2 2 0 0 1 2-2h10a2 2 0 0 1 2 2z"/>
                </svg>
            </a>
        <?php endif; ?>
    </div>

    <div class="event-card-body">
        <div class="event-date">
            <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" aria-hidden="true"><rect x="3" y="4" width="18" height="18" rx="2"/><line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/><line x1="3" y1="10" x2="21" y2="10"/></svg>
            <span><?= $e($formattedDate) ?></span>
        </div>

        <h3 class="event-title">
            <a href="/events/<?= $e($ev['id']) ?>"><?= $e($ev['title']) ?></a>
        </h3>

        <div class="event-host">
            <span class="event-host-avatar" aria-hidden="true"><?= $e($societyInitial) ?></span>
            <span class="event-host-name"><?= $e($societyName) ?></span>
        </div>

        <div class="event-venue">
            <?= tarhub_icon('map-pin', 'icon icon-sm') ?>
            <span><?= $e($ev['venueName'] ?? 'TAR UMT Campus') ?></span>
        </div>

        <div class="event-footer">
            <span class="event-price-pill <?= $price > 0 ? 'is-paid' : 'is-free' ?>">
                <?= $price > 0 ? 'RM ' . number_format($price, 2) : 'Free' ?>
            </span>
            <span class="event-seats tabular">
                <?= tarhub_icon('users', 'icon icon-sm') ?>
                <span><?= $e($ev['capacity'] ?? 0) ?> seats</span>
            </span>
        </div>
    </div>
</article>
