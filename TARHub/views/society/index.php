<?php
/** Author: TARHub Team */
/** @var callable(mixed): string $e */
/** @var list<\App\Entity\Auth\Society> $societies */
/** @var string $q */
/** @var array<string, mixed>|null $authUser */
require_once dirname(__DIR__) . '/_component/icons.php';
require_once dirname(__DIR__) . '/_component/illustrations.php';
?>
<div class="discover-mode-tabs">
    <a class="discover-mode-tab" href="/events">Events</a>
    <a class="discover-mode-tab active" href="/societies">Societies</a>
</div>

<div class="discover-head-row">
    <h1><?= strcasecmp($location, 'All Locations') === 0 ? 'Campus societies' : 'Societies near ' . $e($location) ?></h1>
</div>

<?php
echo $view->renderPartial('_component/directory_rail', [
    'railLabel' => 'Society categories', 'allLabel' => 'All societies', 'allIcon' => 'all_societies', 'categories' => $categories,
    'selected' => $category, 'categoryUrl' => static fn ($name) => '/societies?' . http_build_query([
        'q' => $q, 'location' => $location, 'category' => $name,
    ]),
]);
?>

<?php if ($societies === []): ?>
    <div class="card" style="text-align:center;padding:44px 24px;">
        <div style="margin-bottom:10px;"><?= tarhub_empty_illust() ?></div>
        <h3>No matching societies found</h3>
        <p class="muted" style="margin:0 auto 14px;">Try another keyword or start your own TAR UMT society.</p>
        <a href="/societies" class="btn btn-outline btn-sm btn-pill">View all societies</a>
    </div>
<?php else: ?>
    <div class="grid-3">
        <?php $savedSocSet = $savedSocietyIds ?? []; $isLoggedIn = ($authUser ?? null) !== null; ?>
        <?php foreach ($societies as $s): ?>
            <?= $view->renderPartial('_component/society_card', [
                'society' => $s,
                'isSaved' => in_array((int) $s->getId(), $savedSocSet, true),
                'canSave' => $isLoggedIn,
            ]) ?>
        <?php endforeach; ?>
    </div>
    <?= $view->renderPartial('_component/pagination', [
        'page'       => $page ?? 1,
        'totalPages' => $totalPages ?? 1,
        'totalItems' => $totalItems ?? count($societies),
        'perPage'    => $perPage ?? 12,
        'itemLabel'  => 'societies',
        'pageUrl'    => static function (int $p) use ($q, $location, $category): string {
            $params = array_filter([
                'q'        => $q,
                'location' => $location,
                'category' => $category,
                'page'     => $p > 1 ? (string) $p : '',
            ], static fn (string $v): bool => $v !== '');
            return '/societies' . ($params !== [] ? '?' . http_build_query($params) : '');
        },
    ]) ?>
<?php endif; ?>
