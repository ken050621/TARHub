<?php
/**
 * Society Event Ratings & Verified Attendee Reviews.
 * @var callable(mixed): string $e
 * @var list<\App\Entity\Discovery\EventReview> $reviews
 */
?>
<section class="soc-section-block">
    <div class="soc-sec-head">
        <h2>Attendee Ratings &amp; Reviews</h2>
        <?php if ($reviews !== []): ?>
            <span class="soc-count-pill"><?= count($reviews) ?> verified</span>
        <?php endif; ?>
    </div>

    <?php if ($reviews === []): ?>
        <div class="soc-empty-box">
            <p class="muted">No attendee ratings yet. Verified attendees can leave a review after checking in to a society event.</p>
        </div>
    <?php else:
        $scores = array_map(static fn ($r): int => (int) $r->getRating(), $reviews);
        $total = count($scores);
        $avg = array_sum($scores) / $total;
        $counts = array_count_values($scores);
    ?>
        <div class="soc-rating-card">
            <div class="soc-rating-score">
                <strong><?= number_format($avg, 1) ?></strong>
                <div class="soc-stars" aria-hidden="true">
                    <?php for ($i = 0; $i < 5; $i++): ?>
                        <span style="--fill: <?= 100 * max(0, min(1, round($avg, 1) - $i)) ?>%">★</span>
                    <?php endfor; ?>
                </div>
                <small><?= $total ?> verified <?= $total === 1 ? 'review' : 'reviews' ?></small>
            </div>
            <div class="soc-rating-bars">
                <?php foreach ([5, 4, 3, 2, 1] as $star):
                    $cnt = $counts[$star] ?? 0;
                    $pct = $total > 0 ? round(($cnt / $total) * 100) : 0;
                ?>
                    <div class="soc-bar-row">
                        <span class="mono"><?= $star ?> ★</span>
                        <div class="soc-bar-track"><span class="soc-bar-fill" style="width:<?= $pct ?>%;"></span></div>
                        <span class="mono soc-bar-num"><?= $cnt ?></span>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>

        <div class="soc-reviews-list">
            <?php foreach ($reviews as $review):
                $revName = $review->getReviewer()->getName();
            ?>
                <article class="soc-review-card">
                    <div class="soc-review-top">
                        <div class="soc-review-author">
                            <span class="soc-avatar-sm" aria-hidden="true"><?= $e(strtoupper(substr($revName, 0, 1))) ?></span>
                            <div>
                                <strong><?= $e($revName) ?></strong>
                                <div class="soc-review-sub">
                                    <a href="/events/<?= (int) $review->getEvent()->getId() ?>"><?= $e($review->getEvent()->getTitle()) ?></a>
                                    <span>· <?= $e($review->getCreatedAt()->format('j M Y')) ?></span>
                                </div>
                            </div>
                        </div>
                        <span class="soc-score-pill mono"><?= (int) $review->getRating() ?>.0 ★</span>
                    </div>
                    <p class="soc-review-text"><?= $e($review->getComment()) ?></p>
                </article>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</section>
