<?php
/** @var callable(mixed): string $e */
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
            $payment = $row['payment'];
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
                <?php if ($payment?->getEnvironment() === 'test' && $payment->isPaid()): ?>
                    <span class="badge badge-warning">Paid (test)</span>
                <?php endif; ?>
            </div>

            <?php if ($t !== null && $t->isValid()): ?>
                <div style="display:flex;gap:14px;align-items:center;background:var(--bg-subtle);padding:12px;border-radius:var(--radius-md);">
                    <div style="width:110px;flex-shrink:0;background:#fff;padding:6px;border-radius:6px;">
                        <img src="<?= $e($row['qrSvg']) ?>" alt="Signed QR Ticket">
                    </div>
                    <div style="min-width:0;flex:1;">
                        <div class="badge <?= $t->isCheckedIn() ? 'badge-success' : 'badge-teal' ?>" style="margin-bottom:6px;">
                            <?= $t->isCheckedIn() ? 'Checked In ✓' : 'Valid QR Pass' ?>
                        </div>
                        <p class="muted" style="font-size:0.78rem;margin:0 0 4px;">Signed HMAC-SHA256 Payload:</p>
                        <div style="display:flex;gap:6px;">
                            <input id="qr-tok-<?= $e($t->getId()) ?>" type="text" readonly class="form-control mono" style="font-size:0.72rem;padding:5px 8px;" value="<?= $e($t->getSignedPayload()) ?>">
                            <button type="button" class="btn btn-outline btn-sm" data-copy-target="#qr-tok-<?= $e($t->getId()) ?>">Copy</button>
                        </div>
                    </div>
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
