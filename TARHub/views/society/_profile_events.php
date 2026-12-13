<?php if (!$listing): ?>
    <p class="muted">No events to show.</p>
<?php else: ?>
    <div class="soc-tiles">
        <?php foreach ($listing as $item): ?>
            <a href="/events/<?= (int) $item->getId() ?>">
                <img src="<?= $e($item->getCoverUrl() ?? tarhub_event_cover($item->getCategory()->getName(), $item->getMode())) ?>" loading="lazy" alt="">
                <small><?= $e($item->getStartTime()->format('D, j M Y · g:i A')) ?></small>
                <strong><?= $e($item->getTitle()) ?></strong>
                <span><?= $item->isMembersOnly() ? 'Members only' : 'Public' ?> · <?= $e($item->getVenueName()) ?></span>
            </a>
        <?php endforeach; ?>
    </div>
<?php endif; ?>
