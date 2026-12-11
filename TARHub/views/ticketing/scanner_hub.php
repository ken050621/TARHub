<?php
/**
 * Author: TARHub Team (Module 4 — QR Door Scanner Event Picker)
 * @var callable(mixed): string $e
 * @var list<array{event: \App\Entity\Proposal\Event, society: \App\Entity\Auth\Society, confirmedCount: int, checkedInCount: int}> $eventCards
 */
?>
<div class="scanner-header">
    <div>
        <div class="portal-eyebrow">Module 4 · Door Check-In</div>
        <h1 class="scanner-title">QR Door Scanner</h1>
        <p class="muted" style="margin:4px 0 0;">Select a published event you organize to launch the live camera check-in desk.</p>
    </div>
    <a href="/home" class="btn btn-outline btn-sm">Back to Home</a>
</div>

<?php if ($eventCards === []): ?>
    <div class="card scanner-empty-hub">
        <h2>No Published Events to Scan</h2>
        <p class="muted">Only Society Owners and Co-Organizers with published events can operate the QR door scanner.</p>
        <div style="display:flex;gap:10px;justify-content:center;flex-wrap:wrap;margin-top:14px;">
            <a href="/societies/proposals" class="btn btn-outline btn-sm">My Proposals</a>
            <a href="/home" class="btn btn-primary btn-sm">Explore Events</a>
        </div>
    </div>
<?php else: ?>
    <div class="grid-3">
        <?php foreach ($eventCards as $row):
            $ev = $row['event'];
            $soc = $row['society'];
            $confirmed = $row['confirmedCount'];
            $checked = $row['checkedInCount'];
            $pct = $confirmed > 0 ? min(100, (int) round(($checked / $confirmed) * 100)) : 0;
        ?>
            <article class="card scanner-hub-card">
                <div class="scanner-hub-top">
                    <span class="badge badge-teal"><?= $e($soc->getName()) ?></span>
                    <span class="mono scanner-hub-ratio"><?= $checked ?>/<?= $confirmed ?></span>
                </div>
                <h2 class="scanner-hub-name"><?= $e($ev->getTitle()) ?></h2>
                <p class="muted mono" style="font-size:0.78rem;margin:0 0 12px;">
                    <?= $e($ev->getStartTime()->format('D, d M Y · H:i')) ?> · <?= $e($ev->getVenueName()) ?>
                </p>
                <div class="p-bar" style="margin-bottom:14px;"><span style="width:<?= $pct ?>%;"></span></div>
                <div style="display:flex;gap:8px;margin-top:auto;">
                    <a href="/events/<?= (int) $ev->getId() ?>/scanner" class="btn btn-primary btn-sm" style="flex:1;">Open Camera Scanner</a>
                    <a href="/events/<?= (int) $ev->getId() ?>/attendance/export" class="btn btn-outline btn-sm" data-no-ajax>CSV</a>
                </div>
            </article>
        <?php endforeach; ?>
    </div>
<?php endif; ?>

