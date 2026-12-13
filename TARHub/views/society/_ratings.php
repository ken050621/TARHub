<?php
/**
 * Society Ratings Tab: Average Score Hero, Interactive 5-Star Review Form, Filter/Sort Bar, Unified Reviews.
 * @var callable(mixed): string $e
 * @var callable(): string $csrf
 * @var \App\Entity\Auth\Society $society
 * @var array<string, mixed>|null $authUser
 * @var list<array<string, mixed>> $reviews
 * @var array{total: int, average: float, breakdown: array<int, int>} $ratingStats
 * @var ?\App\Entity\Discovery\SocietyReview $myReview
 */
$sid = (int) $society->getId();
$avatarColors = ['is-c0', 'is-c1', 'is-c2', 'is-c3', 'is-c4', 'is-c5'];
$myRatingVal = $myReview?->getRating() ?? 5;
$myCommentVal = $myReview?->getComment() ?? '';
$isAdmin = ($authUser['account_role'] ?? '') === 'admin';
$myUid = (int) ($authUser['id'] ?? 0);
?>
<section class="soc-tab-panel soc-ratings-wrap" data-soc-ratings>
    <div class="soc-ratings-header">
        <h2>Average rating</h2>
        <p class="muted">Combined ratings from society reviews and verified event attendees.</p>
    </div>

    <div class="soc-rating-box soc-rating-hero">
        <div class="soc-rating-score-col">
            <strong class="soc-big-score"><?= $ratingStats['total'] > 0 ? number_format($ratingStats['average'], 1) : '—' ?></strong>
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

    <!-- Interactive Write / Edit Review Card -->
    <div id="write-review" class="soc-write-card">
        <div class="soc-write-head">
            <div>
                <h3><?= $myReview !== null ? 'Update your review' : 'Rate &amp; review ' . $e($society->getName()) ?></h3>
                <p class="muted">Share your experience to help other TAR UMT students discover great societies.</p>
            </div>
            <?php if ($myReview !== null): ?>
                <form action="/societies/<?= $sid ?>/reviews/<?= (int) $myReview->getId() ?>/delete" method="POST" data-confirm="Delete your review for this society?">
                    <input type="hidden" name="_csrf" value="<?= $e($csrf()) ?>">
                    <button type="submit" class="soc-del-link">Delete review</button>
                </form>
            <?php endif; ?>
        </div>

        <?php if ($authUser === null): ?>
            <div class="soc-login-prompt">
                <p class="muted">Sign in with your TARHub account to leave a star rating and comment.</p>
                <a href="/login?redirect=<?= urlencode('/societies/' . $sid . '?tab=ratings#write-review') ?>" class="btn btn-primary btn-sm btn-pill">Log in to Rate</a>
            </div>
        <?php else: ?>
            <form action="/societies/<?= $sid ?>/reviews" method="POST" class="soc-review-form">
                <input type="hidden" name="_csrf" value="<?= $e($csrf()) ?>">
                <input type="hidden" name="rating" value="<?= (int) $myRatingVal ?>" data-star-input>

                <div class="soc-star-picker-row">
                    <div class="soc-star-picker" role="radiogroup" aria-label="Select star rating" data-star-picker>
                        <?php foreach ([1 => 'Poor', 2 => 'Fair', 3 => 'Good', 4 => 'Great', 5 => 'Amazing!'] as $val => $lbl): ?>
                            <button type="button" class="soc-star-btn <?= $val <= $myRatingVal ? 'is-on' : '' ?>" data-star-val="<?= $val ?>" data-star-lbl="<?= $e($lbl) ?>" aria-label="<?= $val ?> stars (<?= $e($lbl) ?>)">★</button>
                        <?php endforeach; ?>
                    </div>
                    <span class="soc-star-caption" data-star-caption></span>
                </div>

                <textarea name="comment" class="form-control soc-review-textarea" rows="3" required minlength="5" maxlength="1000" placeholder="What do you enjoy about this society, its events, or its community?"><?= $e($myCommentVal) ?></textarea>

                <div class="soc-review-form-foot">
                    <span class="muted" style="font-size:0.78rem;">Posting as <strong><?= $e($authUser['name']) ?></strong></span>
                    <button type="submit" class="btn btn-primary btn-sm btn-pill">
                        <?= $myReview !== null ? 'Update Review' : 'Post Review' ?>
                    </button>
                </div>
            </form>
        <?php endif; ?>
    </div>

    <!-- All Reviews List -->
    <div class="soc-toolbar" style="margin-top:8px;">
        <div class="soc-filter-pills" role="tablist" aria-label="Filter reviews by stars">
            <button type="button" class="soc-pill active" data-rev-filter="all">All <span><?= $ratingStats['total'] ?></span></button>
            <?php foreach ([5, 4, 3, 2, 1] as $star): ?>
                <button type="button" class="soc-pill" data-rev-filter="<?= $star ?>"><?= $star ?> ★ <span><?= (int) ($ratingStats['breakdown'][$star] ?? 0) ?></span></button>
            <?php endforeach; ?>
        </div>
        <?php if ($reviews !== []): ?>
            <select class="soc-sort-select" data-rev-sort aria-label="Sort reviews">
                <option value="recent">Most recent</option>
                <option value="highest">Highest rated</option>
                <option value="lowest">Lowest rated</option>
            </select>
        <?php endif; ?>
    </div>

    <?php if ($reviews === []): ?>
        <div class="soc-empty-box"><p class="muted">No reviews yet. Be the first to rate this society above!</p></div>
    <?php else: ?>
        <div class="soc-review-list" data-rev-list>
            <?php foreach ($reviews as $idx => $rev):
                $canDel = $rev['source'] === 'society' && ($isAdmin || (int) $rev['reviewerId'] === $myUid);
            ?>
                <article class="soc-review-card" data-rev-card data-rating="<?= (int) $rev['rating'] ?>" data-ts="<?= (int) $rev['timestamp'] ?>">
                    <span class="soc-av <?= $avatarColors[$idx % 6] ?>"><?= $e(strtoupper(mb_substr((string) $rev['reviewerName'], 0, 1))) ?></span>
                    <div class="soc-review-body">
                        <div class="soc-review-top">
                            <div>
                                <strong><?= $e($rev['reviewerName']) ?></strong>
                                <div class="soc-review-sub">
                                    <?php if ($rev['source'] === 'event'): ?>
                                        <a href="/events/<?= (int) $rev['eventId'] ?>"><?= $e($rev['eventTitle']) ?></a>
                                        <span class="soc-source-pill is-event">Verified Attendee</span>
                                    <?php else: ?>
                                        <span class="soc-source-pill">Society Review</span>
                                    <?php endif; ?>
                                    <span>· <?= $e($rev['dateLabel']) ?></span>
                                </div>
                            </div>
                            <div class="soc-review-right">
                                <span class="soc-mini-stars" aria-label="<?= (int) $rev['rating'] ?> out of 5 stars"><?= str_repeat('★', (int) $rev['rating']) ?></span>
                                <?php if ($canDel): ?>
                                    <form action="/societies/<?= $sid ?>/reviews/<?= (int) $rev['id'] ?>/delete" method="POST" data-confirm="Delete this review?">
                                        <input type="hidden" name="_csrf" value="<?= $e($csrf()) ?>">
                                        <button type="submit" class="soc-del-link" title="Delete review">Delete</button>
                                    </form>
                                <?php endif; ?>
                            </div>
                        </div>
                        <p class="soc-review-text"><?= $e($rev['comment']) ?></p>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>
        <div class="soc-empty-box" data-rev-empty hidden><p class="muted">No reviews with this star rating yet.</p></div>
    <?php endif; ?>
</section>
