<?php
/**
 * Author: TARHub Team — Unified Society Directory Card (Matches event_card.php Impeccable System)
 * @var callable(mixed): string $e
 * @var \App\Entity\Auth\Society $society
 */
require_once __DIR__ . '/icons.php';
$sid = (int) $society->getId();
$cover = $society->getCoverUrl() ?? tarhub_event_cover($society->getCategory());
$ownerName = $society->getOwner()->getName();
$ownerInitial = strtoupper(substr(trim($ownerName) ?: 'T', 0, 1));
$location = trim($society->getLocation() ?: \App\Entity\Auth\Society::DEFAULT_LOCATION);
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
        <a href="/societies/<?= $sid ?>" class="event-save-btn society-open-btn" aria-label="Open <?= $e($society->getName()) ?>" title="View society">
            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <path d="M7 17 17 7M7 7h10v10"/>
            </svg>
        </a>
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
