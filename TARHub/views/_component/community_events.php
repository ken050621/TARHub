<?php
/**
 * Society Community Tab 2: Society Events (Public & Members-Only).
 * @var callable(mixed): string $e
 * @var \App\Entity\Auth\Society $society
 * @var list<\App\Entity\Proposal\Event> $events
 */
?>
<div class="portal-header">
    <div>
        <div class="portal-eyebrow">Society Calendar · Public &amp; Members-Only</div>
        <h1>Society Events</h1>
        <p>All upcoming and published events hosted by <?= $e($society->getName()) ?>.</p>
    </div>
    <div class="portal-actions">
        <a href="/tickets" class="btn btn-outline btn-sm">My Tickets &amp; QR</a>
    </div>
</div>

<?php if ($events === []): ?>
    <div class="card" style="text-align:center;padding:48px 24px;">
        <h3 style="margin:0 0 6px;">No published events yet</h3>
        <p class="muted" style="margin:0;">When <?= $e($society->getName()) ?> publishes a new event, it will appear right here.</p>
    </div>
<?php else: ?>
    <div class="grid-2">
        <?php foreach ($events as $ev):
            $isFree = (float) $ev->getTicketPrice() <= 0.0;
        ?>
            <article class="card comm-event-card">
                <div style="display:flex;justify-content:space-between;align-items:center;gap:8px;margin-bottom:10px;">
                    <span class="mono" style="font-size:0.78rem;font-weight:700;color:var(--brand-primary);">
                        <?= $e($ev->getStartTime()->format('D, d M Y · H:i')) ?>
                    </span>
                    <span class="kpi-pill <?= $ev->isMembersOnly() ? 'blue' : 'green' ?>">
                        <?= $ev->isMembersOnly() ? 'Members Only' : 'Public' ?>
                    </span>
                </div>
                <h3 style="margin:0 0 6px;font-size:1.06rem;"><?= $e($ev->getTitle()) ?></h3>
                <p class="muted" style="font-size:0.84rem;margin:0 0 14px;line-height:1.5;"><?= $e($ev->getDescription()) ?></p>
                <div style="display:flex;justify-content:space-between;align-items:center;gap:10px;padding-top:12px;border-top:1px solid var(--border-subtle);margin-top:auto;">
                    <div style="font-size:0.8rem;">
                        <div style="font-weight:600;color:var(--ink);"><?= $e($ev->getVenue()->getName()) ?></div>
                        <div class="mono muted"><?= $isFree ? 'Free Entry' : 'RM ' . $e(number_format((float) $ev->getTicketPrice(), 2)) ?> · Cap <?= $ev->getCapacity() ?></div>
                    </div>
                    <a href="/events/<?= (int) $ev->getId() ?>" class="btn btn-dark btn-sm btn-pill">View &amp; RSVP →</a>
                </div>
            </article>
        <?php endforeach; ?>
    </div>
<?php endif; ?>
