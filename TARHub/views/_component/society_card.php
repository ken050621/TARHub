<?php
/**
 * Author: TARHub Team — Unified Society Directory Card (Matches event_card.php Impeccable System)
 * @var callable(mixed): string $e
 * @var callable(): string $csrf
 * @var \App\Entity\Auth\Society $society
 * @var bool|null $isSaved
 * @var bool|null $canSave
 */
require_once __DIR__ . '/icons.php';
$sid = (int) $society->getId();
$cover = $society->getCoverUrl() ?? tarhub_society_cover($society->getCategory());
$ownerName = $society->getOwner()->getName();
$ownerInitial = strtoupper(substr(trim($ownerName) ?: 'T', 0, 1));
$location = trim($society->getLocation() ?: \App\Entity\Auth\Society::DEFAULT_LOCATION);
$saved = (bool) ($isSaved ?? false);
$allowSave = (bool) ($canSave ?? false);
?>
<article class="event-card">
    <div class="event-cover-wrap">
        <a href="/societies/<?= $sid ?>" class="event-cover" tabindex="-1">
            <img src="<?= $e($cover) ?>" alt="<?= $e($society->getName()) ?>" loading="lazy">
            <span class="event-cover-scrim" aria-hidden="true"></span>
        </a>
        <div class="event-cover-pills">
            <span class="cover-tag"><?= $e($society->getCategory()) ?></span>
        </div>
        <?php if ($allowSave): ?>
            <button type="button"
                    class="event-save-btn <?= $saved ? 'is-saved' : '' ?>"
                    data-save-society="<?= $sid ?>"
                    data-csrf="<?= $e($csrf()) ?>"
                    aria-pressed="<?= $saved ? 'true' : 'false' ?>"
                    aria-label="<?= $saved ? 'Remove from saved societies' : 'Save society' ?>"
                    title="<?= $saved ? 'Saved' : 'Save society' ?>">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="M19 21l-7-5-7 5V5a2 2 0 0 1 2-2h10a2 2 0 0 1 2 2z"/>
                </svg>
            </button>
        <?php else: ?>
            <a href="/login" class="event-save-btn" aria-label="Sign in to save society" title="Sign in to save">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="M19 21l-7-5-7 5V5a2 2 0 0 1 2-2h10a2 2 0 0 1 2 2z"/>
                </svg>
            </a>
        <?php endif; ?>
    </div>

    <div class="event-card-body">
        <div class="event-date is-society">
            <?= tarhub_icon('map-pin', 'icon icon-sm') ?>
            <span><?= $e($location) ?></span>
        </div>

        <h2 class="event-title">
            <a href="/societies/<?= $sid ?>"><?= $e($society->getName()) ?></a>
        </h2>

        <p class="society-card-excerpt"><?= $e($society->getDescription()) ?></p>

        <div class="event-footer">
            <span class="event-host">
                <span class="event-host-avatar" aria-hidden="true"><?= $e($ownerInitial) ?></span>
                <span class="event-host-name"><?= $e($ownerName) ?></span>
            </span>
            <a href="/societies/<?= $sid ?>" class="society-card-cta">Explore →</a>
        </div>
    </div>
</article>
