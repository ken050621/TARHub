<?php
/**
 * Society Photos Tab: Album Cards + Lightbox Trigger.
 * @var callable(mixed): string $e
 * @var list<array{url: string, title: string, meta: string}> $photos
 */
?>
<section class="soc-tab-panel">
    <div class="soc-sec-head" style="margin-bottom:18px;">
        <h2>Photos &amp; Albums <span class="soc-count-chip"><?= count($photos) ?></span></h2>
    </div>

    <?php if ($photos === []): ?>
        <div class="soc-empty-box">
            <p class="muted">No cover photos have been uploaded by this society yet.</p>
        </div>
    <?php else: ?>
        <div class="soc-album-grid">
            <?php foreach ($photos as $ph): ?>
                <button type="button" class="soc-album-card" data-soc-lb-open data-lb-src="<?= $e($ph['url']) ?>" data-lb-caption="<?= $e($ph['title'] . ' · ' . $ph['meta']) ?>">
                    <div class="soc-album-cover">
                        <img src="<?= $e($ph['url']) ?>" alt="<?= $e($ph['title']) ?>" loading="lazy">
                    </div>
                    <div class="soc-album-body">
                        <strong><?= $e($ph['title']) ?></strong>
                        <span><?= $e($ph['meta']) ?></span>
                    </div>
                </button>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</section>
