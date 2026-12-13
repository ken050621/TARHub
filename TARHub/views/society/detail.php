<?php
/** Author: TARHub Team (Module 1) */
/** @var callable(mixed): string $e */
/** @var callable(): string $csrf */
/** @var \App\Entity\Auth\Society $society */
/** @var list<\App\Entity\Auth\SocietyMembership> $members */
/** @var list<\App\Entity\Proposal\Event> $events */
/** @var ?\App\Entity\Auth\SocietyMembership $myMembership */
/** @var array<string, mixed>|null $authUser */
require_once dirname(__DIR__) . '/_component/icons.php';
$cover = $society->getCoverUrl() ?? tarhub_event_cover($society->getCategory());
$base = '/societies/' . (int) $society->getId();
$tabs = [
    'about' => 'About',
    'events' => 'Events',
    'members' => 'Members',
    'photos' => 'Photos',
    'ratings' => 'Ratings',
];
$current = isset($tabs[$section]) ? $section : 'about';
?>
<article class="soc-profile">
    <header class="soc-intro">
        <img class="soc-portrait" src="<?= $e($cover) ?>" alt="<?= $e($society->getName()) ?>">
        <div>
            <a class="soc-topic" href="/societies?category=<?= rawurlencode($society->getCategory()) ?>"><?= $e($society->getCategory()) ?></a>
            <h1><?= $e($society->getName()) ?></h1>
            <a class="soc-rating-link" href="<?= $base ?>?tab=ratings">
                <span class="soc-stars" aria-hidden="true">
                    <?php for ($index = 0; $index < 5; $index++): ?>
                        <span style="--fill: <?= 100 * max(0, min(1, round((float) $rating['average'], 1) - $index)) ?>%">★</span>
                    <?php endfor; ?>
                </span>
                <?php if ((int) $rating['total'] > 0): ?>
                    <strong><?= number_format((float) $rating['average'], 1) ?><span class="sr-only"> out of 5</span></strong>
                <?php endif; ?>
                <u><?= (int) $rating['total'] ?> <?= (int) $rating['total'] === 1 ? 'review' : 'reviews' ?></u>
            </a>
            <p><?= tarhub_icon('map-pin', 'icon icon-sm') ?> <?= $e($society->getLocation()) ?></p>
            <p><?= tarhub_icon('users', 'icon icon-sm') ?> <?= count($members) ?> <?= count($members) === 1 ? 'member' : 'members' ?></p>
        </div>
    </header>
    <div class="soc-navrow">
        <nav aria-label="Society sections">
            <?php foreach ($tabs as $key => $label): ?>
                <a href="<?= $base ?>?tab=<?= $key ?>" <?= $current === $key ? 'aria-current="page"' : '' ?>>
                    <img src="/static/images/society-tabs/<?= $key ?>.<?= $key === 'ratings' ? 'svg' : 'png' ?>" width="26" height="26" alt="">
                    <span><?= $label ?></span>
                </a>
            <?php endforeach; ?>
        </nav>
        <div class="soc-actions"><?php require __DIR__ . '/_membership_action.php'; ?></div>
    </div>

    <?php if ($current === 'about'): ?>
        <div class="soc-overview">
            <section><h2>About us</h2><p class="soc-story"><?= $e($society->getDescription()) ?></p>
                <h2>Upcoming events</h2>
                <?php $listing = array_slice($events, 0, 2); require __DIR__ . '/_profile_events.php'; ?>
                <?php if (count($events) > 2): ?><a href="<?= $base ?>?tab=events">See all events</a><?php endif; ?>
            </section>
            <aside class="soc-organizer">
                <h2>Organizer</h2>
                <strong><?= $e($society->getOwner()->getName()) ?></strong>
                <hr>
                <a href="<?= $base ?>?tab=members">Meet the members (<?= count($members) ?>) →</a>
            </aside>
        </div>
    <?php elseif ($current === 'events'): ?>
        <h2>Upcoming events</h2>
        <?php $listing = $events; require __DIR__ . '/_profile_events.php'; ?>
        <h2>Past events</h2>
        <?php $listing = $pastEvents; require __DIR__ . '/_profile_events.php'; ?>
    <?php elseif ($current === 'members'): ?>
        <h2>Members <small><?= count($members) ?></small></h2>
        <div class="soc-roster">
            <?php foreach ($members as $member): $name = $member->getUser()->getName(); ?>
                <div><span class="avatar-circle"><?= $e(mb_substr($name, 0, 1)) ?></span><span><strong><?= $e($name) ?></strong><small><?= $e($member->getMemberRole()) ?></small></span></div>
            <?php endforeach; ?>
        </div>
    <?php elseif ($current === 'photos'): ?>
        <h2>Society photos</h2>
        <?php
        $photos = [];
        if ($society->getCoverUrl()) $photos[$cover] = $society->getName();
        foreach (array_merge($events, $pastEvents) as $event) {
            if ($event->getCoverUrl()) $photos[$event->getCoverUrl()] = $event->getTitle();
        }
        ?>
        <div class="soc-tiles">
            <?php foreach ($photos as $url => $caption): ?>
                <figure><a href="<?= $e($url) ?>" data-no-ajax><img src="<?= $e($url) ?>" alt="<?= $e($caption) ?>" loading="lazy"></a><figcaption><?= $e($caption) ?></figcaption></figure>
            <?php endforeach; ?>
        </div>
        <?php if (!$photos): ?><p class="muted">No cover photos have been uploaded yet.</p><?php endif; ?>
    <?php else: ?>
        <?php require __DIR__ . '/_ratings.php'; ?>
    <?php endif; ?>
</article>
