<?php
/** Author: TARHub Team (Module 3 - Event Management View) */
/**
 * Manage Society Portal — Manage Events (Impeccable Event Directory + Instant Filters).
 * @var callable(mixed): string $e
 * @var callable(): string $csrf
 * @var \App\Core\View $view
 * @var \App\Entity\Auth\Society $society
 * @var array<string, mixed> $portalCtx
 * @var list<\App\Entity\Proposal\Event> $events
 */
require_once dirname(__DIR__) . '/_component/icons.php';
$sid = (int) $society->getId();
$publishedCount = count(array_filter($events, static fn ($ev): bool => $ev->getStatus() === 'published'));
$draftCount = count(array_filter($events, static fn ($ev): bool => $ev->getStatus() === 'draft'));
$cancelledCount = count(array_filter($events, static fn ($ev): bool => $ev->getStatus() === 'cancelled'));
$editingEvent ??= null;
?>
<div class="portal-shell">
    <?= $view->renderPartial('_component/portal_sidebar', [
        'society'      => $society,
        'portalCtx'    => $portalCtx,
        'activeNav'    => 'events',
        'csrfToken'    => $csrf(),
        'editingEvent' => $editingEvent,
    ]) ?>

    <section class="portal-main" data-me-workspace>
        <div class="portal-header">
            <div>
                <div class="portal-eyebrow">Module 3 · Venue Clash &amp; Financial Clearance</div>
                <h1>Manage Events</h1>
                <p>Create, edit, and publish campus or online events for <?= $e($society->getName()) ?>. Publishing runs automatic venue clash and treasury clearance checks.</p>
            </div>
            <div class="portal-actions">
                <a href="/manage/<?= $sid ?>/treasury?tab=budgets" class="btn btn-outline btn-sm">Event Budgets</a>
            </div>
        </div>

        <div class="grid-3" style="margin-bottom:20px;">
            <div class="kpi-card">
                <div class="kpi-label">Total Society Events</div>
                <div class="kpi-value"><?= count($events) ?></div>
                <div class="kpi-sub"><span>All statuses combined</span></div>
            </div>
            <div class="kpi-card">
                <div class="kpi-label">Published Live</div>
                <div class="kpi-value" style="color:var(--sem-success);"><?= $publishedCount ?></div>
                <div class="kpi-sub"><span>Visible on Discover &amp; Society page</span></div>
            </div>
            <div class="kpi-card">
                <div class="kpi-label">Drafts Pending Publish</div>
                <div class="kpi-value" style="color:var(--brand-accent);"><?= $draftCount ?></div>
                <div class="kpi-sub"><span>Ready for clearance validation</span></div>
            </div>
        </div>

        <div class="me-toolbar">
            <div class="ms-tabs" style="margin:0;border:0;padding:0;" role="tablist" aria-label="Filter events by status">
                <button type="button" class="ms-tab active" data-me-filter="all">All <span class="ms-tab-badge"><?= count($events) ?></span></button>
                <button type="button" class="ms-tab" data-me-filter="published">Published <span class="ms-tab-badge"><?= $publishedCount ?></span></button>
                <button type="button" class="ms-tab" data-me-filter="draft">Drafts <span class="ms-tab-badge"><?= $draftCount ?></span></button>
                <?php if ($cancelledCount > 0): ?>
                    <button type="button" class="ms-tab" data-me-filter="cancelled">Cancelled <span class="ms-tab-badge"><?= $cancelledCount ?></span></button>
                <?php endif; ?>
            </div>
            <label class="me-search-wrap">
                <?= tarhub_icon('search', 'icon icon-sm') ?>
                <input type="search" class="me-search" placeholder="Search title or venue..." data-me-search aria-label="Search events">
            </label>
        </div>

        <?php if ($events === []): ?>
            <div class="card ms-photo-empty" style="padding:48px 24px;">
                <h2 style="margin:0 0 6px;font-size:1.15rem;">No events created yet</h2>
                <p class="muted" style="margin:0 0 16px;">Click <strong>+ Create Event</strong> in the sidebar to schedule your first campus or online event.</p>
                <button type="button" class="btn btn-primary btn-sm btn-pill" data-p-open="modal-create-event">+ Create Your First Event</button>
            </div>
        <?php else: ?>
            <div class="me-list">
                <?php foreach ($events as $ev):
                    $st = $ev->getStatus();
                    $evId = (int) $ev->getId();
                    $cover = $ev->getCoverUrl() ?? tarhub_event_cover($ev->getCategory()->getName(), $ev->getMode());
                    $price = (float) $ev->getTicketPrice();
                    $stCls = $st === 'published' ? 'green' : ($st === 'cancelled' ? 'red' : 'amber');
                    $searchTxt = strtolower($ev->getTitle() . ' ' . $ev->getVenueName() . ' ' . $ev->getCategory()->getName() . ' ' . $st);
                ?>
                    <article class="me-row" data-me-row data-status="<?= $e($st) ?>" data-search="<?= $e($searchTxt) ?>">
                        <img class="me-thumb" src="<?= $e($cover) ?>" alt="" loading="lazy">
                        <div class="me-info">
                            <div class="me-badges">
                                <span class="kpi-pill <?= $stCls ?>"><?= $e(ucfirst($st)) ?></span>
                                <span class="me-tag"><?= $e($ev->getCategory()->getName()) ?></span>
                                <span class="me-tag"><?= $ev->isMembersOnly() ? 'Members Only' : 'Public' ?></span>
                                <span class="me-price <?= $price > 0 ? 'is-paid' : 'is-free' ?>"><?= $price > 0 ? 'RM ' . number_format($price, 2) : 'Free' ?></span>
                            </div>
                            <h3 class="me-title">
                                <?php if ($st === 'published'): ?>
                                    <a href="/events/<?= $evId ?>"><?= $e($ev->getTitle()) ?></a>
                                <?php else: ?>
                                    <?= $e($ev->getTitle()) ?>
                                <?php endif; ?>
                            </h3>
                            <div class="me-meta">
                                <span class="mono"><?= $e($ev->getStartTime()->format('D, d M Y · g:i A')) ?></span>
                                <span>·</span>
                                <span><?= $e($ev->getVenueName()) ?></span>
                                <span>·</span>
                                <span class="mono"><?= $ev->getCapacity() ?> seats</span>
                            </div>
                        </div>

                        <div class="me-actions">
                            <?php if ($st === 'published'): ?>
                                <a href="/manage/<?= $sid ?>/events?edit=<?= $evId ?>" class="btn btn-outline btn-sm btn-pill">Edit</a>
                                <a href="/events/<?= $evId ?>/scanner" class="btn btn-dark btn-sm btn-pill">QR Scanner</a>
                                <a href="/manage/<?= $sid ?>/events/<?= $evId ?>/promos" class="btn btn-outline btn-sm btn-pill">Promos</a>
                                <a href="/events/<?= $evId ?>" class="btn btn-outline btn-sm btn-pill">View ↗</a>
                                <form action="/manage/<?= $sid ?>/events/<?= $evId ?>/cancel" method="POST" data-confirm="Cancel this event and release uncommitted budget?">
                                    <input type="hidden" name="_csrf" value="<?= $e($csrf()) ?>">
                                    <button class="me-cancel-btn">Cancel</button>
                                </form>
                            <?php elseif ($st === 'draft'): ?>
                                <a href="/manage/<?= $sid ?>/events?edit=<?= $evId ?>" class="btn btn-outline btn-sm btn-pill">Edit Draft</a>
                                <form action="/manage/<?= $sid ?>/events/<?= $evId ?>/publish" method="POST">
                                    <input type="hidden" name="_csrf" value="<?= $e($csrf()) ?>">
                                    <button class="btn btn-primary btn-sm btn-pill">Publish Live</button>
                                </form>
                            <?php endif; ?>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>
            <div class="card ms-photo-empty" data-me-empty hidden>
                <p class="muted">No events match this status or search query.</p>
            </div>
        <?php endif; ?>
    </section>
</div>
