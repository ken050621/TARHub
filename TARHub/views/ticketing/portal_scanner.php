<?php
/**
 * Manage Society Portal — Society-Scoped QR Door Scanner Hub.
 * @var callable(mixed): string $e
 * @var callable(): string $csrf
 * @var \App\Core\View $view
 * @var \App\Entity\Auth\Society $society
 * @var array<string, mixed> $portalCtx
 * @var list<array{event: \App\Entity\Proposal\Event, society: \App\Entity\Auth\Society, confirmedCount: int, checkedInCount: int}> $eventCards
 */
$sid = (int) $society->getId();
$totalConfirmed = array_sum(array_map(static fn (array $r): int => $r['confirmedCount'], $eventCards));
$totalCheckedIn = array_sum(array_map(static fn (array $r): int => $r['checkedInCount'], $eventCards));
?>
<div class="portal-shell">
    <?= $view->renderPartial('_component/portal_sidebar', [
        'society'   => $society,
        'portalCtx' => $portalCtx,
        'activeNav' => 'scanner',
        'csrfToken' => $csrf(),
    ]) ?>

    <section class="portal-main">
        <div class="portal-header">
            <div>
                <div class="portal-eyebrow">Module 4 · Live Attendance Verification</div>
                <h1>QR Door Scanner</h1>
                <p>Select a published event under <?= $e($society->getName()) ?> to open its live camera check-in desk or export attendance CSV.</p>
            </div>
            <div class="portal-actions">
                <a href="/manage/<?= $sid ?>/events" class="btn btn-outline btn-sm">Manage Events</a>
                <button type="button" class="btn btn-primary btn-sm" data-p-open="modal-create-event">+ Create Event</button>
            </div>
        </div>

        <div class="grid-3" style="margin-bottom:20px;">
            <div class="kpi-card">
                <div class="kpi-label">Ready-to-Scan Events</div>
                <div class="kpi-value"><?= count($eventCards) ?></div>
                <div class="kpi-sub"><span>Published under this society</span></div>
            </div>
            <div class="kpi-card">
                <div class="kpi-label">Confirmed Guests</div>
                <div class="kpi-value" style="color:var(--brand-accent);"><?= $totalConfirmed ?></div>
                <div class="kpi-sub"><span>Valid HMAC-SHA256 passes issued</span></div>
            </div>
            <div class="kpi-card">
                <div class="kpi-label">Checked In</div>
                <div class="kpi-value" style="color:var(--sem-success);"><?= $totalCheckedIn ?></div>
                <div class="kpi-sub"><span>Verified at event door</span></div>
            </div>
        </div>

        <?php if ($eventCards === []): ?>
            <div class="card scanner-empty-hub">
                <span class="scanner-empty-icon" aria-hidden="true">
                    <svg viewBox="0 0 32 32" fill="none">
                        <path d="M5 10V6a1 1 0 0 1 1-1h4m12 0h4a1 1 0 0 1 1 1v4M5 22v4a1 1 0 0 0 1 1h4m12 0h4a1 1 0 0 0 1-1v-4M11 11h10v10H11z" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"/>
                        <path d="M14 14h4v4h-4z" fill="currentColor"/>
                    </svg>
                </span>
                <h2>No published events ready to scan</h2>
                <p class="muted">Publish an event for <?= $e($society->getName()) ?> and its live QR check-in desk will appear right here.</p>
                <div class="scanner-empty-actions">
                    <a href="/manage/<?= $sid ?>/events" class="btn btn-outline btn-sm">Go to Manage Events</a>
                    <button type="button" class="btn btn-primary btn-sm" data-p-open="modal-create-event">+ Create Event</button>
                </div>
            </div>
        <?php else: ?>
            <div class="scanner-hub-grid">
                <?php foreach ($eventCards as $row):
                    $ev = $row['event'];
                    $confirmed = $row['confirmedCount'];
                    $checked = $row['checkedInCount'];
                    $pct = $confirmed > 0 ? min(100, (int) round(($checked / $confirmed) * 100)) : 0;
                ?>
                    <article class="card scanner-hub-card">
                        <div class="scanner-hub-top">
                            <span class="scanner-hub-society"><?= $e($ev->getCategory()->getName()) ?></span>
                            <span class="scanner-hub-state"><span aria-hidden="true"></span> Ready to scan</span>
                        </div>
                        <h2 class="scanner-hub-name"><?= $e($ev->getTitle()) ?></h2>
                        <dl class="scanner-hub-details">
                            <div>
                                <dt>Date &amp; time</dt>
                                <dd><?= $e($ev->getStartTime()->format('D, d M Y · H:i')) ?></dd>
                            </div>
                            <div>
                                <dt>Location</dt>
                                <dd><?= $e($ev->getVenueName()) ?></dd>
                            </div>
                        </dl>
                        <div class="scanner-hub-progress">
                            <div>
                                <span>Guest arrivals</span>
                                <strong class="mono tabular"><?= $checked ?> <span>/ <?= $confirmed ?></span></strong>
                            </div>
                            <div class="scanner-kpi-track"><span style="width:<?= $pct ?>%;"></span></div>
                        </div>
                        <div class="scanner-hub-actions">
                            <a href="/events/<?= (int) $ev->getId() ?>/scanner" class="btn btn-primary btn-sm">Open check-in desk</a>
                            <a href="/events/<?= (int) $ev->getId() ?>/attendance/export" class="btn btn-outline btn-sm" data-no-ajax aria-label="Export attendance for <?= $e($ev->getTitle()) ?>">CSV</a>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </section>
</div>
