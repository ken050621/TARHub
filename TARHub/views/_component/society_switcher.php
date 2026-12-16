<?php
/**
 * Custom Searchable Society Switcher Popover (replaces native OS <select>).
 *
 * @var callable(mixed): string $e
 * @var list<\App\Entity\Auth\Society> $societies
 * @var \App\Entity\Auth\Society $currentSociety
 * @var callable(\App\Entity\Auth\Society): string $hrefFor
 * @var string $label
 */
$curId = (int) $currentSociety->getId();
$count = count($societies);
if ($count <= 1) {
    return;
}
?>
<div class="soc-sw" data-soc-switcher>
    <button type="button" class="soc-sw-trigger" aria-haspopup="listbox" aria-expanded="false" aria-label="<?= $e($label) ?>" data-sw-trigger>
        <span class="soc-sw-trigger-text"><?= $e($currentSociety->getName()) ?></span>
        <span class="soc-sw-badge mono"><?= $count ?></span>
        <svg class="soc-sw-chev" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m6 9 6 6 6-6"/></svg>
    </button>
    <div class="soc-sw-menu" role="listbox" data-sw-menu hidden>
        <?php if ($count > 4): ?>
            <div class="soc-sw-search-wrap">
                <svg class="soc-sw-search-ico" width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="11" cy="11" r="8"/><path d="m21 21-4.3-4.3"/></svg>
                <input type="search" class="soc-sw-search" placeholder="Search societies..." aria-label="Filter societies" data-sw-filter>
            </div>
        <?php endif; ?>
        <div class="soc-sw-list">
            <?php foreach ($societies as $item):
                $itemId = (int) $item->getId();
                $isActive = $itemId === $curId;
            ?>
                <a href="<?= $e($hrefFor($item)) ?>" class="soc-sw-opt<?= $isActive ? ' is-active' : '' ?>" role="option" aria-selected="<?= $isActive ? 'true' : 'false' ?>" data-sw-opt data-sw-name="<?= $e(strtolower($item->getName() . ' ' . $item->getCategory())) ?>">
                    <span class="soc-sw-av"><?= $e(strtoupper(substr($item->getName(), 0, 1))) ?></span>
                    <span class="soc-sw-info">
                        <span class="soc-sw-name"><?= $e($item->getName()) ?></span>
                        <span class="soc-sw-cat"><?= $e($item->getCategory()) ?></span>
                    </span>
                    <?php if ($isActive): ?>
                        <svg class="soc-sw-check" width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polyline points="20 6 9 17 4 12"/></svg>
                    <?php endif; ?>
                </a>
            <?php endforeach; ?>
            <p class="soc-sw-empty" data-sw-empty hidden>No societies match.</p>
        </div>
    </div>
</div>
