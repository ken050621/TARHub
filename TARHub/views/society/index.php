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

<div class="page-header">
    <div>
        <h1>TAR UMT Campus Societies</h1>
        <p class="muted" style="margin:0;">Explore approved student societies, meet members, and discover their upcoming events.</p>
    </div>
    <?php if ($authUser !== null): ?>
        <a href="/societies/create" class="btn btn-dark btn-pill"><?= tarhub_icon('plus', 'icon icon-sm') ?> Start a Society</a>
    <?php else: ?>
        <a href="/login?redirect=%2Fsocieties%2Fcreate" class="btn btn-dark btn-pill">Log in to Start a Society</a>
    <?php endif; ?>
</div>

<form action="/societies" method="GET" style="display:flex;gap:8px;flex-wrap:wrap;margin-bottom:24px;">
    <label>Keyword<input name="q" class="form-control" value="<?= $e($q) ?>"></label>
    <label>Location<input name="location" class="form-control" value="<?= $e($location) ?>"></label>
    <button type="submit" class="btn btn-outline">Filter</button>
    <?php if ($q !== '' || $location !== 'TARUMT'): ?>
        <a href="/societies" class="btn btn-outline">Reset</a>
    <?php endif; ?>
</form>

<?php if ($societies === []): ?>
    <div class="card" style="text-align:center;padding:44px 24px;">
        <div style="margin-bottom:10px;"><?= tarhub_empty_illust() ?></div>
        <h3>No matching societies found</h3>
        <p class="muted" style="margin:0 auto 14px;">Try another keyword or start your own TAR UMT society.</p>
        <a href="/societies" class="btn btn-outline btn-sm btn-pill">View all societies</a>
    </div>
<?php else: ?>
    <div class="grid-3">
        <?php foreach ($societies as $s):
            $art = tarhub_category_illust($s->getCategory());
        ?>
            <article class="event-card" style="padding:20px;gap:12px;">
                <div style="display:flex;justify-content:space-between;align-items:flex-start;gap:12px;">
                    <div>
                        <span class="badge badge-teal"><?= $e($s->getCategory()) ?></span>
                        <h2 style="font-size:1.14rem;margin:8px 0 4px;line-height:1.25;">
                            <a href="/societies/<?= $e($s->getId()) ?>" style="color:var(--ink);"><?= $e($s->getName()) ?></a>
                        </h2>
                    </div>
                    <div style="flex-shrink:0;"><?= $art['svg'] ?></div>
                </div>
                <p class="muted" style="font-size:0.87rem;margin:0;line-height:1.5;"><?= $e($s->getDescription()) ?></p>
                <div class="event-footer" style="margin-top:auto;">
                    <span style="display:inline-flex;align-items:center;gap:7px;font-size:0.8rem;color:var(--ink-muted);">
                        <span class="avatar-circle" style="width:24px;height:24px;font-size:0.7rem;"><?= $e(strtoupper(substr($s->getOwner()->getName(), 0, 1))) ?></span>
                        <?= $e($s->getOwner()->getName()) ?>
                    </span>
                    <a href="/societies/<?= $e($s->getId()) ?>" class="btn btn-outline btn-sm btn-pill">View →</a>
                </div>
            </article>
        <?php endforeach; ?>
    </div>
<?php endif; ?>
