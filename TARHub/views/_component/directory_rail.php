<?php
$items = [[$allLabel, $allIcon ?? 'all', $categoryUrl(''), $selected === '']];
foreach ($categories as $categoryEntity) {
    $name = $categoryEntity->getName();
    if (in_array(strtolower($name), ['career', 'cultural', 'sports', 'design'], true)) {
        continue;
    }
    $items[] = [$name, $name, $categoryUrl($name), strcasecmp($selected, $name) === 0];
}
?>
<div class="cat-rail-wrap" data-cat-rail-wrap>
    <button type="button" class="cat-rail-nav prev" aria-label="Scroll categories left" data-rail-prev hidden>
        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><path d="m15 18-6-6 6-6"/></svg>
    </button>

    <nav class="cat-rail" aria-label="<?= $e($railLabel) ?>" data-cat-rail>
        <?php foreach ($items as [$label, $icon, $url, $active]): ?>
            <a class="cat-rail-item <?= $active ? 'active' : '' ?>" href="<?= $e($url) ?>" <?= $active ? 'aria-current="true"' : '' ?>>
                <img class="cat-rail-icon" src="<?= $e(tarhub_category_icon($icon)) ?>" alt="" width="40" height="40">
                <span><?= $e($label) ?></span>
            </a>
        <?php endforeach; ?>
    </nav>

    <button type="button" class="cat-rail-nav next" aria-label="Scroll categories right" data-rail-next>
        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><path d="m9 18 6-6-6-6"/></svg>
    </button>
</div>

