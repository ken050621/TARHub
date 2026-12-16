<?php
/**
 * Reusable Pagination Bar for Events & Societies Discovery Pages.
 *
 * @var callable(mixed): string $e
 * @var int $page
 * @var int $totalPages
 * @var int $totalItems
 * @var int $perPage
 * @var string $itemLabel
 * @var callable(int): string $pageUrl
 */
if ($totalItems <= 0) {
    return;
}
$startItem = (($page - 1) * $perPage) + 1;
$endItem = min($totalItems, $page * $perPage);

// Build compact page window with ellipsis: 1 ... (p-1) [p] (p+1) ... totalPages
$pages = [];
if ($totalPages <= 7) {
    $pages = range(1, $totalPages);
} else {
    $pages[] = 1;
    $winStart = max(2, $page - 1);
    $winEnd = min($totalPages - 1, $page + 1);
    if ($winStart > 2) {
        $pages[] = '...';
    }
    for ($p = $winStart; $p <= $winEnd; $p++) {
        $pages[] = $p;
    }
    if ($winEnd < $totalPages - 1) {
        $pages[] = '...';
    }
    $pages[] = $totalPages;
}
?>
<nav class="pg-bar" aria-label="Pagination">
    <div class="pg-summary">
        Showing <strong class="mono"><?= $startItem ?>–<?= $endItem ?></strong> of <strong class="mono"><?= $totalItems ?></strong> <?= $e($itemLabel) ?>
    </div>
    <?php if ($totalPages > 1): ?>
        <div class="pg-controls">
            <?php if ($page > 1): ?>
                <a class="pg-btn pg-nav" href="<?= $e($pageUrl($page - 1)) ?>" rel="prev">← Prev</a>
            <?php else: ?>
                <span class="pg-btn pg-nav is-disabled" aria-disabled="true">← Prev</span>
            <?php endif; ?>

            <div class="pg-numbers">
                <?php foreach ($pages as $p): ?>
                    <?php if ($p === '...'): ?>
                        <span class="pg-ellipsis" aria-hidden="true">…</span>
                    <?php elseif ($p === $page): ?>
                        <span class="pg-btn is-active" aria-current="page"><?= $p ?></span>
                    <?php else: ?>
                        <a class="pg-btn" href="<?= $e($pageUrl($p)) ?>"><?= $p ?></a>
                    <?php endif; ?>
                <?php endforeach; ?>
            </div>

            <?php if ($page < $totalPages): ?>
                <a class="pg-btn pg-nav" href="<?= $e($pageUrl($page + 1)) ?>" rel="next">Next →</a>
            <?php else: ?>
                <span class="pg-btn pg-nav is-disabled" aria-disabled="true">Next →</span>
            <?php endif; ?>
        </div>
    <?php endif; ?>
</nav>
