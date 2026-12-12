<?php
/**
 * Author: TARHub Team (Module 4 — QR Door Scanner Event Picker)
 * @var callable(mixed): string $e
 * @var list<array{event: \App\Entity\Proposal\Event, society: \App\Entity\Auth\Society, confirmedCount: int, checkedInCount: int}> $eventCards
 */
?>
<div class="scanner-header">
    <div class="scanner-hub-heading">
        <h1 class="scanner-title">Check in your guests</h1>
        <p class="muted">Choose an event to open its live door check-in desk.</p>
    </div>
    <a href="/home" class="btn btn-outline btn-sm scanner-home-link">Back to home</a>
</div>

<?php if ($eventCards === []): ?>
    <div class="card scanner-empty-hub">
        <span class="scanner-empty-icon" aria-hidden="true">
            <svg viewBox="0 0 32 32" fill="none">
                <path d="M5 10V6a1 1 0 0 1 1-1h4m12 0h4a1 1 0 0 1 1 1v4M5 22v4a1 1 0 0 0 1 1h4m12 0h4a1 1 0 0 0 1-1v-4M11 11h10v10H11z" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"/>
                <path d="M14 14h4v4h-4z" fill="currentColor"/>
            </svg>
        </span>
        <h2>No events ready for check-in</h2>
        <p class="muted">Published events you organize will show up here when it is time to welcome guests.</p>
        <div class="scanner-empty-actions">
            <a href="/societies/proposals" class="btn btn-outline btn-sm">View my proposals</a>
            <a href="/home" class="btn btn-primary btn-sm">Explore events</a>
        </div>
    </div>
<?php else: ?>
    <div class="scanner-hub-grid">
        <?php foreach ($eventCards as $row):
            $ev = $row['event'];
            $soc = $row['society'];
            $confirmed = $row['confirmedCount'];
            $checked = $row['checkedInCount'];
            $pct = $confirmed > 0 ? min(100, (int) round(($checked / $confirmed) * 100)) : 0;
        ?>
            <article class="card scanner-hub-card">
                <div class="scanner-hub-top">
                    <span class="scanner-hub-society"><?= $e($soc->getName()) ?></span>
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
                    <a href="/events/<?= (int) $ev->getId() ?>/attendance/export" class="btn btn-outline btn-sm" data-no-ajax aria-label="Export attendance for <?= $e($ev->getTitle()) ?>">
                        <svg aria-hidden="true" viewBox="0 0 20 20" fill="none">
                            <path d="M10 2.5v9m0 0 3.2-3.2M10 11.5 6.8 8.3M3.5 12.5v3A1.5 1.5 0 0 0 5 17h10a1.5 1.5 0 0 0 1.5-1.5v-3" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"/>
                        </svg>
                        CSV
                    </a>
                </div>
            </article>
        <?php endforeach; ?>
    </div>
<?php endif; ?>

