<?php
/** Author: TARHub Team (Module 1 - Society Details Profile) */
/** @var callable(mixed): string $e */
/** @var callable(): string $csrf */
/** @var \App\Core\View $view */
/** @var \App\Entity\Auth\Society $society */
/** @var list<\App\Entity\Auth\SocietyMembership> $members */
/** @var list<\App\Entity\Proposal\Event> $events */
/** @var list<\App\Entity\Proposal\Event> $pastEvents */
/** @var ?\App\Entity\Auth\SocietyMembership $myMembership */
/** @var array<string, mixed>|null $authUser */
/** @var list<\App\Entity\Discovery\EventReview> $reviews */
/** @var array{total: mixed, average: mixed} $rating */
/** @var bool $isSaved */
/** @var list<int> $savedEventIds */
/** @var string $section */
require_once dirname(__DIR__) . '/_component/icons.php';

$sid = (int) $society->getId();
$cover = $society->getCoverUrl() ?? tarhub_event_cover($society->getCategory());
$base = '/societies/' . $sid;
$ratingTotal = (int) ($rating['total'] ?? 0);
$ratingAvg = (float) ($rating['average'] ?? 0);

$organizers = array_values(array_filter(
    $members,
    static fn (\App\Entity\Auth\SocietyMembership $m): bool => $m->isOrganizer()
));
if ($organizers === []) {
    $ownerOnly = $society->getOwner();
}

$photos = [];
if ($society->getCoverUrl()) {
    $photos[$cover] = $society->getName() . ' · Cover';
}
foreach (array_merge($events, $pastEvents) as $evItem) {
    if ($evItem->getCoverUrl()) {
        $photos[$evItem->getCoverUrl()] = $evItem->getTitle();
    }
}

$tabs = [
    'about'   => ['label' => 'About', 'count' => null],
    'events'  => ['label' => 'Events', 'count' => count($events)],
    'members' => ['label' => 'Members', 'count' => count($members)],
    'photos'  => ['label' => 'Photos', 'count' => count($photos) > 0 ? count($photos) : null],
    'ratings' => ['label' => 'Ratings', 'count' => $ratingTotal > 0 ? $ratingTotal : null],
];
$current = isset($tabs[$section]) ? $section : 'about';
?>
<article class="soc-profile" data-soc-profile>
    <nav class="soc-breadcrumb" aria-label="Breadcrumb">
        <a href="/societies">Societies</a>
        <span aria-hidden="true">/</span>
        <a href="/societies?category=<?= rawurlencode($society->getCategory()) ?>"><?= $e($society->getCategory()) ?></a>
        <span aria-hidden="true">/</span>
        <span><?= $e($society->getName()) ?></span>
    </nav>

    <header class="soc-hero">
        <div class="soc-hero-media">
            <img class="soc-portrait" src="<?= $e($cover) ?>" alt="<?= $e($society->getName()) ?>">
            <a class="soc-hero-cat" href="/societies?category=<?= rawurlencode($society->getCategory()) ?>"><?= $e($society->getCategory()) ?></a>
        </div>

        <div class="soc-hero-content">
            <div class="soc-eyebrow">Official TAR UMT Society</div>
            <h1 class="soc-hero-title"><?= $e($society->getName()) ?></h1>

            <div class="soc-hero-stats">
                <a class="soc-rating-chip" href="<?= $base ?>?tab=ratings">
                    <span class="soc-stars" aria-hidden="true">
                        <?php for ($i = 0; $i < 5; $i++): ?>
                            <span style="--fill: <?= 100 * max(0, min(1, round($ratingAvg, 1) - $i)) ?>%">★</span>
                        <?php endfor; ?>
                    </span>
                    <?php if ($ratingTotal > 0): ?>
                        <strong><?= number_format($ratingAvg, 1) ?></strong>
                    <?php endif; ?>
                    <span>(<?= $ratingTotal ?> <?= $ratingTotal === 1 ? 'review' : 'reviews' ?>)</span>
                </a>
                <span class="soc-meta-pill"><?= tarhub_icon('map-pin', 'icon icon-sm') ?> <?= $e($society->getLocation()) ?></span>
                <span class="soc-meta-pill"><?= tarhub_icon('users', 'icon icon-sm') ?> <?= count($members) ?> <?= count($members) === 1 ? 'member' : 'members' ?></span>
                <span class="soc-meta-pill"><?= tarhub_icon('calendar', 'icon icon-sm') ?> <?= count($events) ?> upcoming</span>
            </div>

            <?php require __DIR__ . '/_membership_action.php'; ?>
        </div>
    </header>

    <nav class="soc-tabs" aria-label="Society sections">
        <?php foreach ($tabs as $key => $t): ?>
            <a href="<?= $base ?>?tab=<?= $key ?>" class="soc-tab <?= $current === $key ? 'active' : '' ?>" <?= $current === $key ? 'aria-current="page"' : '' ?>>
                <span><?= $e($t['label']) ?></span>
                <?php if ($t['count'] !== null): ?>
                    <span class="soc-tab-badge"><?= (int) $t['count'] ?></span>
                <?php endif; ?>
            </a>
        <?php endforeach; ?>
    </nav>

    <?php if ($current === 'about'): ?>
        <div class="soc-overview">
            <div class="soc-main-col">
                <section class="soc-card-panel">
                    <h2>About this society</h2>
                    <p class="soc-story"><?= $e($society->getDescription()) ?></p>
                </section>

                <section class="soc-section-block">
                    <div class="soc-sec-head">
                        <h2>Upcoming Events</h2>
                        <?php if ($events !== []): ?>
                            <a href="<?= $base ?>?tab=events" class="soc-link-more">See all (<?= count($events) ?>) →</a>
                        <?php endif; ?>
                    </div>
                    <?php
                    $listing = array_slice($events, 0, 2);
                    $gridCols = 2;
                    $emptyMsg = 'No upcoming events announced yet. Save this society to stay updated!';
                    require __DIR__ . '/_profile_events.php';
                    ?>
                </section>
            </div>

            <aside class="soc-side-col">
                <div class="soc-side-card">
                    <h3>Leadership Team</h3>
                    <div class="soc-leader-list">
                        <?php if ($organizers !== []): ?>
                            <?php foreach ($organizers as $org):
                                $oName = $org->getUser()->getName();
                                $oRole = $org->isOwner() ? 'Society Owner' : 'Co-Organizer';
                            ?>
                                <div class="soc-leader-row">
                                    <span class="soc-avatar-sm is-indigo" aria-hidden="true"><?= $e(strtoupper(substr($oName, 0, 1))) ?></span>
                                    <div>
                                        <strong><?= $e($oName) ?></strong>
                                        <small><?= $e($oRole) ?></small>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <div class="soc-leader-row">
                                <span class="soc-avatar-sm is-indigo" aria-hidden="true"><?= $e(strtoupper(substr($society->getOwner()->getName(), 0, 1))) ?></span>
                                <div>
                                    <strong><?= $e($society->getOwner()->getName()) ?></strong>
                                    <small>Society Owner</small>
                                </div>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>

                <div class="soc-side-card">
                    <h3>Community Snapshot</h3>
                    <div class="soc-avatar-stack">
                        <?php foreach (array_slice($members, 0, 6) as $m): ?>
                            <span title="<?= $e($m->getUser()->getName()) ?>"><?= $e(strtoupper(substr($m->getUser()->getName(), 0, 1))) ?></span>
                        <?php endforeach; ?>
                        <?php if (count($members) > 6): ?>
                            <span class="is-more">+<?= count($members) - 6 ?></span>
                        <?php endif; ?>
                    </div>
                    <dl class="soc-info-dl">
                        <div><dt>Category</dt><dd><?= $e($society->getCategory()) ?></dd></div>
                        <div><dt>Campus</dt><dd><?= $e($society->getLocation()) ?></dd></div>
                        <div><dt>Founded</dt><dd class="mono"><?= $e($society->getCreatedAt()->format('M Y')) ?></dd></div>
                    </dl>
                    <a href="<?= $base ?>?tab=members" class="btn btn-outline btn-sm btn-pill" style="width:100%;justify-content:center;">Meet all <?= count($members) ?> members →</a>
                </div>
            </aside>
        </div>

    <?php elseif ($current === 'events'): ?>
        <section class="soc-section-block">
            <div class="soc-sec-head">
                <h2>Upcoming Events</h2>
                <span class="soc-count-pill"><?= count($events) ?></span>
            </div>
            <?php $listing = $events; $gridCols = 3; $emptyMsg = 'No upcoming events scheduled yet.'; require __DIR__ . '/_profile_events.php'; ?>
        </section>

        <section class="soc-section-block">
            <div class="soc-sec-head">
                <h2>Past Events</h2>
                <span class="soc-count-pill"><?= count($pastEvents) ?></span>
            </div>
            <?php $listing = $pastEvents; $gridCols = 3; $emptyMsg = 'No past events recorded yet.'; require __DIR__ . '/_profile_events.php'; ?>
        </section>

    <?php elseif ($current === 'members'): ?>
        <section class="soc-section-block" data-soc-members>
            <div class="soc-members-bar">
                <div class="soc-role-pills">
                    <button type="button" class="soc-role-pill active" data-mem-role="all">All <span><?= count($members) ?></span></button>
                    <button type="button" class="soc-role-pill" data-mem-role="leader">Leadership <span><?= count($organizers) ?></span></button>
                    <button type="button" class="soc-role-pill" data-mem-role="member">Members <span><?= max(0, count($members) - count($organizers)) ?></span></button>
                </div>
                <label class="soc-mem-search-wrap">
                    <?= tarhub_icon('search', 'icon icon-sm') ?>
                    <input type="search" placeholder="Search members..." data-mem-search aria-label="Search members">
                </label>
            </div>

            <div class="soc-roster">
                <?php foreach ($members as $member):
                    $mName = $member->getUser()->getName();
                    $isLead = $member->isOrganizer();
                    $roleText = $member->isOwner() ? 'Owner' : ($member->getMemberRole() === 'co_organizer' ? 'Co-Organizer' : 'Member');
                ?>
                    <div class="soc-member-card" data-mem-card data-role="<?= $isLead ? 'leader' : 'member' ?>" data-name="<?= $e(strtolower($mName . ' ' . $roleText)) ?>">
                        <span class="soc-avatar-sm <?= $isLead ? 'is-indigo' : '' ?>" aria-hidden="true"><?= $e(strtoupper(substr($mName, 0, 1))) ?></span>
                        <div class="soc-member-info">
                            <strong><?= $e($mName) ?></strong>
                            <small class="mono">Joined <?= $e($member->getJoinedAt()->format('M Y')) ?></small>
                        </div>
                        <span class="soc-role-tag <?= $isLead ? 'is-lead' : '' ?>"><?= $e($roleText) ?></span>
                    </div>
                <?php endforeach; ?>
            </div>
            <p class="muted soc-empty-box" data-mem-empty hidden>No members match your search.</p>
        </section>

    <?php elseif ($current === 'photos'): ?>
        <section class="soc-section-block">
            <div class="soc-sec-head">
                <h2>Society Photos</h2>
                <span class="soc-count-pill"><?= count($photos) ?></span>
            </div>
            <?php if ($photos === []): ?>
                <div class="soc-empty-box"><p class="muted">No cover photos have been uploaded yet.</p></div>
            <?php else: ?>
                <div class="soc-gallery">
                    <?php foreach ($photos as $url => $caption): ?>
                        <button type="button" class="soc-photo-tile" data-lightbox-open data-src="<?= $e($url) ?>" data-caption="<?= $e($caption) ?>">
                            <img src="<?= $e($url) ?>" alt="<?= $e($caption) ?>" loading="lazy">
                            <span><?= $e($caption) ?></span>
                        </button>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </section>

    <?php else: ?>
        <?php require __DIR__ . '/_ratings.php'; ?>
    <?php endif; ?>
</article>

<div class="soc-lightbox" data-soc-lightbox hidden>
    <div class="soc-lightbox-bg" data-lightbox-close></div>
    <figure class="soc-lightbox-dialog" role="dialog" aria-modal="true" aria-label="Photo preview">
        <button type="button" class="soc-lightbox-close" data-lightbox-close aria-label="Close photo">×</button>
        <img data-lightbox-img alt="">
        <figcaption data-lightbox-cap></figcaption>
    </figure>
</div>

<script>
(() => {
    const shareBtn = document.querySelector('[data-soc-share]');
    shareBtn?.addEventListener('click', async () => {
        const label = shareBtn.querySelector('[data-soc-share-label]');
        try {
            await navigator.clipboard.writeText(window.location.href);
            if (label) { label.textContent = 'Copied!'; setTimeout(() => { label.textContent = 'Share'; }, 1600); }
        } catch (_) {}
    });

    document.addEventListener('click', (e) => {
        const saveBtn = e.target instanceof Element ? e.target.closest('.soc-util-btn[data-save-society]') : null;
        if (saveBtn) {
            setTimeout(() => {
                const lbl = saveBtn.querySelector('.soc-save-label');
                if (lbl) lbl.textContent = saveBtn.classList.contains('is-saved') ? 'Saved' : 'Save';
            }, 60);
        }
    });

    const memRoot = document.querySelector('[data-soc-members]');
    if (memRoot) {
        const cards = Array.from(memRoot.querySelectorAll('[data-mem-card]'));
        const pills = Array.from(memRoot.querySelectorAll('[data-mem-role]'));
        const input = memRoot.querySelector('[data-mem-search]');
        const empty = memRoot.querySelector('[data-mem-empty]');
        let role = 'all';
        const filter = () => {
            const q = (input?.value || '').trim().toLowerCase();
            let shown = 0;
            cards.forEach((c) => {
                const ok = (role === 'all' || c.dataset.role === role) && (q === '' || (c.dataset.name || '').includes(q));
                c.hidden = !ok;
                if (ok) shown += 1;
            });
            if (empty) empty.hidden = shown > 0;
        };
        pills.forEach((p) => p.addEventListener('click', () => {
            role = p.dataset.memRole || 'all';
            pills.forEach((b) => b.classList.toggle('active', b === p));
            filter();
        }));
        input?.addEventListener('input', filter);
    }

    const lb = document.querySelector('[data-soc-lightbox]');
    const lbImg = lb?.querySelector('[data-lightbox-img]');
    const lbCap = lb?.querySelector('[data-lightbox-cap]');
    const closeLb = () => { if (lb) lb.hidden = true; };
    document.querySelectorAll('[data-lightbox-open]').forEach((btn) => {
        btn.addEventListener('click', () => {
            if (!lb || !lbImg || !lbCap) return;
            lbImg.src = btn.dataset.src || '';
            lbImg.alt = btn.dataset.caption || '';
            lbCap.textContent = btn.dataset.caption || '';
            lb.hidden = false;
        });
    });
    lb?.querySelectorAll('[data-lightbox-close]').forEach((el) => el.addEventListener('click', closeLb));
    document.addEventListener('keydown', (e) => { if (e.key === 'Escape' && lb && !lb.hidden) closeLb(); });
})();
</script>
