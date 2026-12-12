<?php
/**
 * Author: TARHub Team (Module 4 - Ticket QR Passes)
 * @var callable(mixed): string $e
 */
/** @var callable(): string $csrf */
/** @var list<array{registration: \App\Entity\Ticketing\Registration, event: ?\App\Entity\Proposal\Event, ticket: ?\App\Entity\Ticketing\Ticket, payment: ?\App\Entity\Ticketing\Payment, qrSvg: string}> $items */
?>
<div class="page-header">
    <div>
        <h1>My Tickets & QR Passes</h1>
        <p class="muted">HMAC-SHA256 signed digital passes for campus event entry. Paid tickets are non-refundable.</p>
    </div>
    <a href="/" class="btn btn-outline">Discover More Events</a>
</div>

<?php if ($items === []): ?>
    <div class="card"><p class="muted">You have no event registrations yet. <a href="/">Explore upcoming events</a>.</p></div>
<?php else: ?>
    <div class="grid-2">
        <?php foreach ($items as $row):
            $reg = $row['registration'];
            $ev = $row['event'];
            $t = $row['ticket'];
        ?>
        <article class="card" style="display:flex;flex-direction:column;gap:12px;">
            <div style="display:flex;justify-content:space-between;align-items:flex-start;gap:10px;">
                <div>
                    <h2 style="font-size:1.15rem;"><?= $e($ev?->getTitle() ?? 'Event #' . $reg->getEventId()) ?></h2>
                    <p class="muted mono" style="font-size:0.82rem;margin:0;">
                        <?= $e($ev?->getStartTime()->format('D, d M Y · H:i') ?? '') ?> · <?= $e($ev?->getVenueName() ?? '') ?>
                    </p>
                </div>
                <span class="badge <?= $reg->getStatus() === 'confirmed' ? 'badge-success' : 'badge-warning' ?>"><?= $e($reg->getStatus()) ?></span>
            </div>

            <div class="mono" style="font-size:0.84rem;">
                Paid: <strong>RM <?= $e($reg->getAmountPaid()) ?></strong> (<?= $e($reg->getPricingStrategy()) ?>)
            </div>

            <?php if ($t !== null && $t->isValid()): ?>
                <div class="ticket-pass">
                    <div>
                        <div class="badge <?= $t->isCheckedIn() ? 'badge-success' : 'badge-teal' ?>" style="margin-bottom:6px;">
                            <?= $t->isCheckedIn() ? 'Checked In ✓' : 'Valid QR Pass' ?>
                        </div>
                        <p class="ticket-pass-hint">Open the pass when you reach the door.</p>
                    </div>
                    <button type="button" class="ticket-qr-trigger" data-qr-open
                            data-qr-src="<?= $e($row['qrSvg']) ?>"
                            aria-label="Show QR code for <?= $e($ev?->getTitle() ?? 'this event') ?>">
                        <span class="ticket-qr-icon" aria-hidden="true">▦</span>
                        <span>Show QR</span>
                    </button>
                </div>
            <?php endif; ?>

            <?php if (in_array($reg->getStatus(), ['confirmed', 'waitlisted'], true)): ?>
                <form action="/tickets/<?= $e($reg->getId()) ?>/cancel" method="POST" style="margin-top:auto;">
                    <input type="hidden" name="_csrf" value="<?= $e($csrf()) ?>">
                    <button type="submit" class="btn btn-outline btn-sm">
                        <?= ($ev !== null && $ev->isPaid()) ? 'Forfeit Seat (Non-Refundable)' : 'Cancel Free RSVP' ?>
                    </button>
                </form>
            <?php endif; ?>
        </article>
        <?php endforeach; ?>
    </div>
<?php endif; ?>

<div class="ticket-qr-modal" data-qr-modal hidden>
    <div class="ticket-qr-backdrop" data-qr-close></div>
    <section class="ticket-qr-dialog" role="dialog" aria-modal="true" aria-label="Ticket QR code">
        <button type="button" class="ticket-qr-close" data-qr-close aria-label="Close QR code">&times;</button>
        <img class="ticket-qr-image" data-qr-image alt="Ticket QR code">
    </section>
</div>
