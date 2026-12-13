<?php
/**
 * Complete About Tab Overview: About Us -> Upcoming -> Past -> Ratings -> Photos + Sticky Organizers & Members Sidebar.
 * @var callable(mixed): string $e
 * @var \App\Core\View $view
 * @var \App\Entity\Auth\Society $society
 * @var list<\App\Entity\Auth\SocietyMembership> $members
 * @var list<\App\Entity\Auth\SocietyMembership> $organizers
 * @var list<array<string, mixed>> $upcomingCards
 * @var list<array<string, mixed>> $pastCards
 * @var ?\App\Entity\Auth\SocietyMembership $myMembership
 * @var array<string, mixed>|null $authUser
 * @var list<array<string, mixed>> $reviews
 * @var array{total: int, average: float, breakdown: array<int, int>} $ratingStats
 * @var list<int> $savedEventIds
 * @var list<array{url: string, title: string, meta: string}> $photos
 * @var string $base
 */
$sid = (int) $society->getId();
$canSaveEvents = $authUser !== null;
$avatarColors = ['is-c0', 'is-c1', 'is-c2', 'is-c3', 'is-c4', 'is-c5'];
?>
<div class="soc-overview">
    <div class="soc-overview-main">
        <!-- 1. About Us -->
        <section class="soc-section">
            <div class="soc-sec-head">
                <h2>About us</h2>
                <span class="soc-sec-meta mono">Est. <?= $e($society->getCreatedAt()->format('M Y')) ?></span>
            </div>
            <p class="soc-story"><?= $e($society->getDescription()) ?></p>
        </section>

        <!-- 2. Upcoming Events -->
        <section class="soc-section">
            <div class="soc-sec-head">
                <h2>Upcoming events <span class="soc-count-chip"><?= count($upcomingCards) ?></span></h2>
                <a href="<?= $base ?>?tab=events" class="soc-see-all">See all →</a>
            </div>
            <?php if ($upcomingCards === []): ?>
                <div class="soc-empty-box">
                    <p class="muted">No upcoming events scheduled right now. Check back soon!</p>
                </div>
            <?php else: ?>
                <div class="soc-card-grid">
                    <?php foreach (array_slice($upcomingCards, 0, 2) as $ev): ?>
                        <?= $view->renderPartial('_component/event_card', [
                            'ev'      => $ev,
                            'isSaved' => in_array((int) $ev['id'], $savedEventIds, true),
                            'canSave' => $canSaveEvents,
                        ]) ?>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </section>

        <!-- 3. Past Events -->
        <?php if ($pastCards !== []): ?>
            <section class="soc-section">
                <div class="soc-sec-head">
                    <h2>Past events <span class="soc-count-chip"><?= count($pastCards) ?></span></h2>
                    <a href="<?= $base ?>?tab=events&amp;filter=past" class="soc-see-all">See all →</a>
                </div>
                <div class="soc-card-grid">
                    <?php foreach (array_slice($pastCards, 0, 2) as $ev): ?>
                        <?= $view->renderPartial('_component/event_card', [
                            'ev'      => $ev,
                            'isSaved' => in_array((int) $ev['id'], $savedEventIds, true),
                            'canSave' => $canSaveEvents,
                        ]) ?>
                    <?php endforeach; ?>
                </div>
            </section>
        <?php endif; ?>

        <!-- 4. Ratings & Reviews Preview -->
        <section class="soc-section">
            <div class="soc-sec-head">
                <h2>Ratings <span class="soc-count-chip"><?= (int) $ratingStats['total'] ?></span></h2>
                <div class="soc-sec-links">
                    <a href="<?= $base ?>?tab=ratings#write-review" class="btn btn-outline btn-sm btn-pill">Write a review</a>
                    <a href="<?= $base ?>?tab=ratings" class="soc-see-all">See all →</a>
                </div>
            </div>

            <?php if ($ratingStats['total'] === 0): ?>
                <div class="soc-empty-box">
                    <p class="muted">No ratings yet — be the first to share your experience with <?= $e($society->getName()) ?>!</p>
                    <a href="<?= $base ?>?tab=ratings#write-review" class="btn btn-primary btn-sm btn-pill">Rate &amp; Comment</a>
                </div>
            <?php else: ?>
                <div class="soc-rating-box">
                    <div class="soc-rating-score-col">
                        <strong class="soc-big-score"><?= number_format($ratingStats['average'], 1) ?></strong>
                        <span class="soc-stars" aria-hidden="true">
                            <?php for ($i = 0; $i < 5; $i++): ?>
                                <span style="--fill: <?= 100 * max(0, min(1, $ratingStats['average'] - $i)) ?>%">★</span>
                            <?php endfor; ?>
                        </span>
                        <small><?= $ratingStats['total'] ?> <?= $ratingStats['total'] === 1 ? 'review' : 'reviews' ?></small>
                    </div>
                    <div class="soc-bars-grid">
                        <?php foreach ([5, 4, 3, 2, 1] as $star):
                            $cnt = $ratingStats['breakdown'][$star] ?? 0;
                            $pct = $ratingStats['total'] > 0 ? round(($cnt / $ratingStats['total']) * 100) : 0;
                        ?>
                            <div class="soc-bar-row">
                                <span><?= $star ?> ★</span>
                                <div class="soc-bar-track"><span style="width:<?= $pct ?>%;"></span></div>
                                <span class="mono"><?= $cnt ?></span>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>

                <div class="soc-review-preview-list">
                    <?php foreach (array_slice($reviews, 0, 3) as $idx => $rev): ?>
                        <article class="soc-review-mini">
                            <span class="soc-av <?= $avatarColors[$idx % 6] ?>"><?= $e(strtoupper(mb_substr((string) $rev['reviewerName'], 0, 1))) ?></span>
                            <div class="soc-review-mini-body">
                                <div class="soc-review-mini-top">
                                    <strong><?= $e($rev['reviewerName']) ?></strong>
                                    <span class="soc-mini-stars" aria-label="<?= (int) $rev['rating'] ?> out of 5 stars"><?= str_repeat('★', (int) $rev['rating']) ?></span>
                                </div>
                                <div class="soc-review-mini-sub">
                                    <?= $rev['source'] === 'event' ? $e($rev['eventTitle']) : 'Society Review' ?> · <?= $e($rev['dateLabel']) ?>
                                </div>
                                <p><?= $e($rev['comment']) ?></p>
                            </div>
                        </article>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </section>

        <!-- 5. Photos Preview -->
        <?php if ($photos !== []): ?>
            <section class="soc-section">
                <div class="soc-sec-head">
                    <h2>Photos <span class="soc-count-chip"><?= count($photos) ?></span></h2>
                    <a href="<?= $base ?>?tab=photos" class="soc-see-all">See all →</a>
                </div>
                <div class="soc-photo-strip">
                    <?php foreach (array_slice($photos, 0, 4) as $ph): ?>
                        <button type="button" class="soc-photo-thumb" data-soc-lb-open data-lb-src="<?= $e($ph['url']) ?>" data-lb-caption="<?= $e($ph['title'] . ' · ' . $ph['meta']) ?>">
                            <img src="<?= $e($ph['url']) ?>" alt="<?= $e($ph['title']) ?>" loading="lazy">
                        </button>
                    <?php endforeach; ?>
                </div>
            </section>
        <?php endif; ?>
    </div>

    <!-- Right Sticky Sidebar: Organizers + Members Grid -->
    <aside class="soc-overview-side">
        <div class="soc-side-card">
            <div class="soc-side-head">
                <h3>Organizers</h3>
            </div>
            <div class="soc-org-list">
                <?php if ($organizers !== []): ?>
                    <?php foreach (array_slice($organizers, 0, 4) as $idx => $org):
                        $oName = $org->getUser()->getName();
                        $oRole = $org->isOwner() ? 'Owner' : 'Co-Organizer';
                    ?>
                        <div class="soc-org-item">
                            <span class="soc-av <?= $avatarColors[$idx % 6] ?>"><?= $e(strtoupper(mb_substr($oName, 0, 1))) ?></span>
                            <div>
                                <strong><?= $e($oName) ?></strong>
                                <small><?= $e($oRole) ?></small>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php else:
                    $oName = $society->getOwner()->getName();
                ?>
                    <div class="soc-org-item">
                        <span class="soc-av is-c0"><?= $e(strtoupper(mb_substr($oName, 0, 1))) ?></span>
                        <div><strong><?= $e($oName) ?></strong><small>Owner</small></div>
                    </div>
                <?php endif; ?>
            </div>
            <?php if ($myMembership !== null && $myMembership->getStatus() === 'active'): ?>
                <a href="/community/<?= $sid ?>" class="soc-side-cta">Open Society Community →</a>
            <?php elseif ($authUser !== null && $myMembership === null): ?>
                <form action="/societies/<?= $sid ?>/join" method="POST">
                    <input type="hidden" name="_csrf" value="<?= $e($csrf()) ?>">
                    <button type="submit" class="soc-side-cta">Join to unlock Community</button>
                </form>
            <?php endif; ?>
        </div>

        <div class="soc-side-card">
            <div class="soc-side-head">
                <h3>Members <span class="soc-count-chip"><?= count($members) ?></span></h3>
                <a href="<?= $base ?>?tab=members" class="soc-see-all">See all</a>
            </div>
            <?php if ($members === []): ?>
                <p class="muted" style="font-size:0.84rem;margin:0;">Be the first student to join!</p>
            <?php else: ?>
                <div class="soc-member-dots">
                    <?php foreach (array_slice($members, 0, 12) as $idx => $m):
                        $mName = $m->getUser()->getName();
                    ?>
                        <span class="soc-av <?= $avatarColors[$idx % 6] ?>" title="<?= $e($mName) ?>">
                            <?= $e(strtoupper(mb_substr($mName, 0, 1))) ?>
                        </span>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </aside>
</div>
