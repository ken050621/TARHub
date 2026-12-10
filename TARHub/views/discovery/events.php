<?php
/** @var callable(mixed): string $e */
/** @var \App\Core\View $view */
/** @var list<array<string, mixed>> $events */
/** @var list<\App\Entity\Discovery\Category> $categories */
/** @var string $activeCategory */
/** @var string $activeMode */
/** @var string $activeLocation */
/** @var string|null $activeDay */
/** @var string|null $activeAccess */
/** @var string|null $activeScope */
/** @var string $q */
/** @var array<string, mixed>|null $authUser */
require_once dirname(__DIR__) . '/_component/icons.php';
require_once dirname(__DIR__) . '/_component/illustrations.php';

$loc = $activeLocation !== '' ? $activeLocation : 'TARUMT';
$day = $activeDay ?? '';
$access = $activeAccess ?? '';
$scope = $activeScope ?? '';

$buildUrl = static function (array $overrides) use ($q, $activeCategory, $activeMode, $loc, $day, $access, $scope): string {
    $params = array_merge([
        'q'        => $q,
        'category' => $activeCategory,
        'mode'     => $activeMode,
        'location' => $loc,
        'day'      => $day,
        'access'   => $access,
        'scope'    => $scope,
    ], $overrides);
    $clean = array_filter($params, static fn (string $v): bool => $v !== '');
    return '/events' . ($clean !== [] ? '?' . http_build_query($clean) : '');
};

$hasCustomLoc = $loc !== '' && strcasecmp($loc, 'All Locations') !== 0;
$hasActiveFilters = $q !== '' || $activeCategory !== '' || $activeMode !== '' || $day !== '' || $access !== '' || $scope !== '' || $hasCustomLoc;

// Show the 20 Meetup-style topic categories in the rail (skip legacy short duplicates if full name exists)
$railCategories = [];
$skipAliases = ['career', 'cultural', 'sports', 'design'];
foreach ($categories as $cat) {
    if (!in_array(strtolower($cat->getName()), $skipAliases, true)) {
        $railCategories[] = $cat;
    }
}
?>
<div class="discover-mode-tabs">
    <a class="discover-mode-tab active" href="/events">Events</a>
    <a class="discover-mode-tab" href="/societies">Societies</a>
</div>

<div class="discover-head-row">
    <h1>Events near <?= $e($loc) ?></h1>

    <form action="/events" method="GET" class="discover-filters" data-auto-submit>
        <input type="hidden" name="q" value="<?= $e($q) ?>">
        <input type="hidden" name="location" value="<?= $e($loc) ?>">
        <input type="hidden" name="category" value="<?= $e($activeCategory) ?>">
        <input type="hidden" name="scope" value="<?= $e($scope) ?>">

        <label class="filter-select-pill">
            <?= tarhub_icon('calendar', 'icon icon-sm') ?>
            <select name="day" aria-label="Filter by day">
                <option value="" <?= $day === '' ? 'selected' : '' ?>>Any day</option>
                <option value="today" <?= $day === 'today' ? 'selected' : '' ?>>Today</option>
                <option value="week" <?= $day === 'week' ? 'selected' : '' ?>>This week</option>
                <option value="month" <?= $day === 'month' ? 'selected' : '' ?>>This month</option>
            </select>
        </label>

        <label class="filter-select-pill">
            <?= tarhub_icon('map-pin', 'icon icon-sm') ?>
            <select name="mode" aria-label="Filter by event type">
                <option value="" <?= $activeMode === '' ? 'selected' : '' ?>>Any type</option>
                <option value="on-campus" <?= $activeMode === 'on-campus' ? 'selected' : '' ?>>In person</option>
                <option value="online" <?= $activeMode === 'online' ? 'selected' : '' ?>>Online</option>
            </select>
        </label>

        <label class="filter-select-pill">
            <?= tarhub_icon('users', 'icon icon-sm') ?>
            <select name="access" aria-label="Filter by access policy">
                <option value="" <?= $access === '' ? 'selected' : '' ?>>Any access</option>
                <option value="public" <?= $access === 'public' ? 'selected' : '' ?>>Open to All</option>
                <option value="members_only" <?= $access === 'members_only' ? 'selected' : '' ?>>Members Only</option>
            </select>
        </label>
    </form>
</div>

<div class="cat-rail-wrap" data-cat-rail-wrap>
    <button type="button" class="cat-rail-nav prev" aria-label="Scroll categories left" data-rail-prev hidden>
        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><path d="m15 18-6-6 6-6"/></svg>
    </button>

    <nav class="cat-rail" aria-label="Event categories" data-cat-rail>
        <a class="cat-rail-item <?= $activeCategory === '' && $scope === '' ? 'active' : '' ?>"
           href="<?= $e($buildUrl(['category' => '', 'scope' => ''])) ?>">
            <img class="cat-rail-icon" src="<?= $e(tarhub_category_icon('all')) ?>" alt="" width="34" height="34">
            <span>All events</span>
        </a>
        <a class="cat-rail-item" href="/societies">
            <img class="cat-rail-icon" src="<?= $e(tarhub_category_icon('new_groups')) ?>" alt="" width="34" height="34">
            <span>New Societies</span>
        </a>
        <?php if ($authUser !== null): ?>
            <a class="cat-rail-item <?= $scope === 'my_societies' ? 'active' : '' ?>"
               href="<?= $e($buildUrl(['scope' => 'my_societies', 'category' => ''])) ?>">
                <img class="cat-rail-icon" src="<?= $e(tarhub_category_icon('from_your_groups')) ?>" alt="" width="34" height="34">
                <span>From your Societies</span>
            </a>
        <?php endif; ?>

        <?php foreach ($railCategories as $cat):
            $isSel = strcasecmp($activeCategory, $cat->getName()) === 0;
        ?>
            <a class="cat-rail-item <?= $isSel ? 'active' : '' ?>"
               href="<?= $e($buildUrl(['category' => $cat->getName(), 'scope' => ''])) ?>">
                <img class="cat-rail-icon" src="<?= $e(tarhub_category_icon($cat->getName())) ?>" alt="" width="34" height="34" loading="lazy">
                <span><?= $e($cat->getName()) ?></span>
            </a>
        <?php endforeach; ?>
    </nav>

    <button type="button" class="cat-rail-nav next" aria-label="Scroll categories right" data-rail-next>
        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><path d="m9 18 6-6-6-6"/></svg>
    </button>
</div>

<?php if ($hasActiveFilters): ?>
    <div class="active-filters-bar" aria-label="Active search filters">
        <?php if ($q !== ''): ?>
            <span class="filter-chip">
                <span class="filter-chip-key">Keyword:</span> <?= $e($q) ?>
                <a class="filter-chip-remove" href="<?= $e($buildUrl(['q' => ''])) ?>" aria-label="Remove keyword">&times;</a>
            </span>
        <?php endif; ?>
        <?php if ($q !== '' && $hasCustomLoc): ?>
            <span class="filter-and-dot">AND</span>
        <?php endif; ?>
        <?php if ($hasCustomLoc): ?>
            <span class="filter-chip">
                <span class="filter-chip-key">Location:</span> <?= $e($loc) ?>
                <a class="filter-chip-remove" href="<?= $e($buildUrl(['location' => 'All Locations', 'mode' => ''])) ?>" aria-label="Show all locations">&times;</a>
            </span>
        <?php endif; ?>
        <?php if ($activeCategory !== ''): ?>
            <span class="filter-chip">
                <span class="filter-chip-key">Category:</span> <?= $e($activeCategory) ?>
                <a class="filter-chip-remove" href="<?= $e($buildUrl(['category' => ''])) ?>" aria-label="Remove category">&times;</a>
            </span>
        <?php endif; ?>
        <a href="/events?location=All+Locations" style="font-size:0.8rem;font-weight:600;color:var(--ink-muted);margin-left:4px;">Clear all</a>
    </div>
<?php endif; ?>

<?php if ($events === []): ?>
    <div class="card" style="text-align:center;padding:44px 24px;">
        <div style="margin-bottom:10px;"><?= tarhub_empty_illust() ?></div>
        <h3 style="margin-bottom:6px;">No matching events found</h3>
        <p class="muted" style="margin:0 auto 16px;max-width:460px;">
            No published events matched <?= $q !== '' ? '"' . $e($q) . '"' : 'your filters' ?> in <strong><?= $e($loc) ?></strong>.
        </p>
        <div style="display:flex;justify-content:center;gap:10px;flex-wrap:wrap;">
            <?php if ($hasCustomLoc): ?>
                <a href="<?= $e($buildUrl(['location' => 'All Locations', 'mode' => ''])) ?>" class="btn btn-primary btn-sm btn-pill">Search across All Locations</a>
            <?php endif; ?>
            <a href="/events?location=All+Locations" class="btn btn-outline btn-sm btn-pill">Reset all filters</a>
        </div>
    </div>
<?php else: ?>
    <div class="grid-3">
        <?php foreach ($events as $ev): ?>
            <?= $view->renderPartial('_component/event_card', ['ev' => $ev]) ?>
        <?php endforeach; ?>
    </div>
<?php endif; ?>
