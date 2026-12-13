<h2>Average event rating</h2>
<?php if ($reviews === []): ?>
    <p class="muted">No attendee ratings yet. Verified attendees can review an event on its details page.</p>
<?php else:
    $scores = array_map(static fn ($review) => $review->getRating(), $reviews);
    $counts = array_count_values($scores);
?>
    <div class="soc-rating-summary card">
        <div><strong><?= number_format(array_sum($scores) / count($scores), 1) ?><small> / 5</small></strong>
            <p><?= count($scores) ?> verified <?= count($scores) === 1 ? 'review' : 'reviews' ?></p>
        </div>
        <div>
            <?php foreach ([5, 4, 3, 2, 1] as $stars): ?>
                <div class="soc-rating-row"><span><?= $stars ?> ★</span>
                    <progress aria-label="<?= $stars ?> star reviews" max="<?= count($scores) ?>" value="<?= $counts[$stars] ?? 0 ?>"></progress>
                    <span><?= $counts[$stars] ?? 0 ?></span>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
    <h2>Attendee reviews</h2>
    <?php foreach ($reviews as $review): ?>
        <article class="soc-review card">
            <strong><?= $e($review->getReviewer()->getName()) ?></strong>
            <span class="soc-score"><?= $review->getRating() ?> / 5 ★</span>
            <p><a href="/events/<?= (int) $review->getEvent()->getId() ?>"><?= $e($review->getEvent()->getTitle()) ?></a> · <?= $review->getCreatedAt()->format('j M Y') ?></p>
            <div class="soc-review-text"><?= $e($review->getComment()) ?></div>
        </article>
    <?php endforeach; ?>
<?php endif; ?>
