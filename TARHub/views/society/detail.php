<?php
/** Author: TARHub Team (Module 1 - Society Details Profile) */
/** @var callable(mixed): string $e */
/** @var callable(): string $csrf */
/** @var \App\Core\View $view */
/** @var \App\Entity\Auth\Society $society */
/** @var list<\App\Entity\Auth\SocietyMembership> $members */
/** @var list<\App\Entity\Auth\SocietyMembership> $organizers */
/** @var list<array<string, mixed>> $upcomingCards */
/** @var list<array<string, mixed>> $pastCards */
/** @var ?\App\Entity\Auth\SocietyMembership $myMembership */
/** @var array<string, mixed>|null $authUser */
/** @var string $section */
/** @var string $eventsFilter */
/** @var list<array<string, mixed>> $reviews */
/** @var array{total: int, average: float, breakdown: array<int, int>} $ratingStats */
/** @var ?\App\Entity\Discovery\SocietyReview $myReview */
/** @var bool $isSaved */
/** @var list<int> $savedEventIds */
/** @var list<array{url: string, title: string, meta: string}> $photos */
require_once dirname(__DIR__) . '/_component/icons.php';

$sid = (int) $society->getId();
$cover = $society->getCoverUrl() ?? tarhub_society_cover($society->getCategory());
$base = '/societies/' . $sid;
$totalEvents = count($upcomingCards) + count($pastCards);
$tabs = [
    'about'   => ['label' => 'About', 'count' => null],
    'events'  => ['label' => 'Events', 'count' => $totalEvents],
    'members' => ['label' => 'Members', 'count' => count($members)],
    'photos'  => ['label' => 'Photos', 'count' => count($photos)],
    'ratings' => ['label' => 'Ratings', 'count' => $ratingStats['total']],
];
$current = isset($tabs[$section]) ? $section : 'about';
$avg = $ratingStats['average'];
$totalRatings = $ratingStats['total'];
$location = trim($society->getLocation() ?: \App\Entity\Auth\Society::DEFAULT_LOCATION);
$canSaveEvents = $authUser !== null;
?>
<article class="soc-profile" data-soc-profile>
    <header class="soc-intro">
        <div class="soc-portrait-wrap">
            <img class="soc-portrait" src="<?= $e($cover) ?>" alt="<?= $e($society->getName()) ?>">
        </div>
        <div class="soc-intro-body">
            <a class="soc-topic-pill" href="/societies?category=<?= rawurlencode($society->getCategory()) ?>">
                <?= $e($society->getCategory()) ?>
            </a>
            <h1><?= $e($society->getName()) ?></h1>

            <a class="soc-rating-link" href="<?= $base ?>?tab=ratings">
                <span class="soc-stars" aria-hidden="true">
                    <?php for ($i = 0; $i < 5; $i++): ?>
                        <span style="--fill: <?= 100 * max(0, min(1, $avg - $i)) ?>%">★</span>
                    <?php endfor; ?>
                </span>
                <?php if ($totalRatings > 0): ?>
                    <strong><?= number_format($avg, 1) ?></strong>
                    <span class="soc-dot" aria-hidden="true">·</span>
                <?php endif; ?>
                <u><?= $totalRatings ?> <?= $totalRatings === 1 ? 'rating' : 'ratings' ?></u>
            </a>

            <div class="soc-intro-meta">
                <span><?= tarhub_icon('map-pin', 'icon icon-sm') ?> <?= $e($location) ?></span>
                <span><?= tarhub_icon('users', 'icon icon-sm') ?> <?= count($members) ?> <?= count($members) === 1 ? 'member' : 'members' ?></span>
            </div>

            <div class="soc-share-row">
                <button type="button" class="soc-share-btn" data-soc-copy-link>
                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M10 13a5 5 0 0 0 7.54.54l3-3a5 5 0 0 0-7.07-7.07l-1.72 1.71"/><path d="M14 11a5 5 0 0 0-7.54-.54l-3 3a5 5 0 0 0 7.07 7.07l1.71-1.71"/></svg>
                    <span data-soc-copy-label>Share society link</span>
                </button>
            </div>
        </div>
    </header>

    <div class="soc-navrow">
        <nav aria-label="Society sections">
            <?php foreach ($tabs as $key => $tabMeta): ?>
                <a href="<?= $base ?>?tab=<?= $key ?>" <?= $current === $key ? 'aria-current="page"' : '' ?>>
                    <img src="/static/images/society-tabs/<?= $key ?>.<?= $key === 'ratings' ? 'svg' : 'png' ?>" width="22" height="22" alt="">
                    <span class="soc-tab-label"><?= $e($tabMeta['label']) ?></span>
                    <?php if ($tabMeta['count'] !== null && $tabMeta['count'] > 0): ?>
                        <span class="soc-tab-count"><?= (int) $tabMeta['count'] ?></span>
                    <?php endif; ?>
                </a>
            <?php endforeach; ?>
        </nav>
        <div class="soc-actions"><?php require __DIR__ . '/_membership_action.php'; ?></div>
    </div>

    <?php if ($current === 'about'): ?>
        <?php require __DIR__ . '/_tab_about.php'; ?>
    <?php elseif ($current === 'events'): ?>
        <?php require __DIR__ . '/_profile_events.php'; ?>
    <?php elseif ($current === 'members'): ?>
        <?php require __DIR__ . '/_tab_members.php'; ?>
    <?php elseif ($current === 'photos'): ?>
        <?php require __DIR__ . '/_tab_photos.php'; ?>
    <?php else: ?>
        <?php require __DIR__ . '/_ratings.php'; ?>
    <?php endif; ?>
</article>

<div class="soc-lightbox" data-soc-lightbox hidden>
    <div class="soc-lightbox-backdrop" data-soc-lb-close></div>
    <figure class="soc-lightbox-dialog" role="dialog" aria-modal="true" aria-label="Photo preview">
        <button type="button" class="soc-lightbox-close" data-soc-lb-close aria-label="Close preview">&times;</button>
        <img src="" alt="" data-soc-lb-img>
        <figcaption data-soc-lb-caption></figcaption>
    </figure>
</div>
