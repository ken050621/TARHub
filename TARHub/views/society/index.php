<?php
/** Author: TARHub Team */
/** @var callable(mixed): string $e */
/** @var list<\App\Entity\Auth\Society> $societies */
/** @var string $q */
/** @var array<string, mixed>|null $authUser */
require_once dirname(__DIR__) . '/_component/icons.php';
require_once dirname(__DIR__) . '/_component/illustrations.php';
?>
<style>
    .society-filter-bar {
        display: flex;
        align-items: flex-end;
        gap: 12px;
        flex-wrap: wrap;
        margin-bottom: 24px;
    }
    .society-filter-field {
        display: grid;
        gap: 6px;
        min-width: 200px;
        flex: 1 1 220px;
        max-width: 280px;
        font-size: 0.82rem;
        font-weight: 600;
        color: var(--ink-secondary);
    }
    .society-filter-actions {
        display: flex;
        align-items: center;
        gap: 8px;
        flex-wrap: wrap;
    }
    .society-card-desc {
        display: -webkit-box;
        -webkit-line-clamp: 3;
        -webkit-box-orient: vertical;
        overflow: hidden;
        font-size: 0.87rem;
        margin: 0;
        line-height: 1.5;
    }
    @media (max-width: 640px) {
        .society-filter-field {
            max-width: 100%;
            flex: 1 1 100%;
        }
        .society-filter-actions {
            width: 100%;
        }
        .society-filter-actions .btn {
            flex: 1 1 auto;
        }
    }
</style>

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

<form action="/societies" method="GET" class="society-filter-bar">
    <label class="society-filter-field">Keyword<input name="q" class="form-control" placeholder="Search societies..." value="<?= $e($q) ?>"></label>
    <label class="society-filter-field">Location<input name="location" class="form-control" placeholder="e.g. TARUMT" value="<?= $e($location) ?>"></label>
    <div class="society-filter-actions">
        <button type="submit" class="btn btn-outline btn-pill">Filter</button>
        <?php if ($q !== '' || strcasecmp($location, \App\Service\Discovery\DiscoveryService::ALL_LOCATIONS) !== 0): ?>
            <a href="/societies" class="btn btn-outline btn-pill">Reset</a>
        <?php endif; ?>
    </div>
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
                <p class="muted society-card-desc"><?= $e($s->getDescription()) ?></p>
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
