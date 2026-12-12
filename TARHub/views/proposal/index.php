<?php
/** Author: TARHub Team (Module 3 - Event Management View). */
/**
 * Manage Society Portal — Manage Events (Create Event launches modal from sidebar/header).
 * @var callable(mixed): string $e
 * @var callable(): string $csrf
 * @var \App\Core\View $view
 * @var \App\Entity\Auth\Society $society
 * @var array<string, mixed> $portalCtx
 * @var list<\App\Entity\Proposal\Event> $events
 */
$sid = (int) $society->getId();
$publishedCount = count(array_filter($events, static fn ($ev): bool => $ev->getStatus() === 'published'));
$draftCount = count(array_filter($events, static fn ($ev): bool => $ev->getStatus() === 'draft'));
$editingEvent ??= null;
?>
<div class="portal-shell">
    <?= $view->renderPartial('_component/portal_sidebar', [
        'society'   => $society,
        'portalCtx' => $portalCtx,
        'activeNav' => 'events',
        'csrfToken' => $csrf(),
        'editingEvent' => $editingEvent,
    ]) ?>

    <section class="portal-main">
        <div class="portal-header">
            <div>
                <div class="portal-eyebrow">Module 3 · Venue Clash &amp; Financial Clearance Chain</div>
                <h1>Manage Events</h1>
                <p>Create Public or Members-Only events. Publishing automatically runs Ownership → Venue Clash → Module 5 Financial Clearance.</p>
            </div>
            <div class="portal-actions">
                <a href="/manage/<?= $sid ?>/treasury?tab=budgets" class="btn btn-outline btn-sm">Event Budgets</a>
                <button type="button" class="btn btn-primary btn-sm" data-p-open="modal-create-event">+ Create Event</button>
            </div>
        </div>

        <div class="grid-3" style="margin-bottom:20px;">
            <div class="kpi-card">
                <div class="kpi-label">Total Society Events</div>
                <div class="kpi-value"><?= count($events) ?></div>
                <div class="kpi-sub"><span>All statuses combined</span></div>
            </div>
            <div class="kpi-card">
                <div class="kpi-label">Live Published Events</div>
                <div class="kpi-value" style="color:var(--sem-success);"><?= $publishedCount ?></div>
                <div class="kpi-sub"><span>Visible on campus Discover</span></div>
            </div>
            <div class="kpi-card">
                <div class="kpi-label">Drafts Pending Publish</div>
                <div class="kpi-value" style="color:var(--brand-accent);"><?= $draftCount ?></div>
                <div class="kpi-sub"><span>Ready for clearance validation</span></div>
            </div>
        </div>

        <div class="card" style="padding:0;overflow:hidden;">
            <div style="padding:14px 18px;border-bottom:1px solid var(--border-subtle);display:flex;justify-content:space-between;align-items:center;">
                <strong style="font-size:0.95rem;">Society Events Directory</strong>
                <button type="button" class="btn btn-dark btn-sm" data-p-open="modal-create-event">+ New Event</button>
            </div>
            <div class="table-wrap">
                <table class="data-table">
                    <thead>
                        <tr><th>Event &amp; Schedule</th><th>Venue</th><th>Access / Price</th><th>Status</th><th style="text-align:right;">Action</th></tr>
                    </thead>
                    <tbody>
                    <?php foreach ($events as $ev): ?>
                        <tr>
                            <td>
                                <strong><?= $e($ev->getTitle()) ?></strong>
                                <div class="muted mono" style="font-size:0.76rem;"><?= $e($ev->getStartTime()->format('d M Y · H:i')) ?></div>
                            </td>
                            <td style="font-size:0.84rem;"><?= $e($ev->getVenueName()) ?></td>
                            <td>
                                <span class="badge"><?= $ev->isMembersOnly() ? 'Members Only' : 'Public' ?></span>
                                <div class="mono" style="font-size:0.78rem;margin-top:2px;">RM <?= $e($ev->getTicketPrice()) ?></div>
                            </td>
                            <td>
                                <span class="kpi-pill <?= $ev->getStatus() === 'published' ? 'green' : ($ev->getStatus() === 'cancelled' ? 'red' : 'amber') ?>">
                                    <?= $e(ucfirst($ev->getStatus())) ?>
                                </span>
                            </td>
                            <td style="text-align:right;">
                                <div style="display:inline-flex;gap:6px;align-items:center;">
                                    <?php if ($ev->getStatus() === 'published'): ?>
                                        <a href="/events/<?= (int) $ev->getId() ?>/scanner" class="btn btn-teal btn-sm">QR Scanner</a>
                                        <a href="/manage/<?= $sid ?>/events/<?= (int) $ev->getId() ?>/promos" class="btn btn-outline btn-sm">Promo Codes</a>
                                        <a href="/events/<?= (int) $ev->getId() ?>" class="btn btn-outline btn-sm">View</a>
                                        <form action="/manage/<?= $sid ?>/events/<?= (int) $ev->getId() ?>/cancel" method="POST" data-confirm="Cancel this event and release uncommitted budget?">
                                            <input type="hidden" name="_csrf" value="<?= $e($csrf()) ?>">
                                            <button class="btn btn-outline btn-sm" style="color:var(--brand-primary);">Cancel &amp; Release</button>
                                        </form>
                                    <?php elseif ($ev->getStatus() === 'draft'): ?>
                                        <a href="/manage/<?= $sid ?>/events?edit=<?= (int) $ev->getId() ?>" class="btn btn-outline btn-sm">Edit</a>
                                        <form action="/manage/<?= $sid ?>/events/<?= (int) $ev->getId() ?>/publish" method="POST">
                                            <input type="hidden" name="_csrf" value="<?= $e($csrf()) ?>">
                                            <button class="btn btn-primary btn-sm">Publish</button>
                                        </form>
                                    <?php endif; ?>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    <?php if ($events === []): ?>
                        <tr><td colspan="5" style="padding:28px;text-align:center;color:var(--ink-muted);">No events created yet. Click <strong>+ Create Event</strong> to schedule your first campus event.</td></tr>
                    <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </section>
</div>
