<?php
/**
 * Author: TARHub Team (Module 4 - Digital Ticket Wallet & QR Passes)
 * @var callable(mixed): string $e
 * @var callable(): string $csrf
 * @var list<array{registration: \App\Entity\Ticketing\Registration, event: ?\App\Entity\Proposal\Event, ticket: ?\App\Entity\Ticketing\Ticket, payment: ?\App\Entity\Ticketing\Payment, qrSvg: string, bucket: string}> $items
 * @var array{active: int, waitlisted: int, checked_in: int, cancelled: int, total: int} $stats
 * @var string $attendeeName
 * @var string $studentId
 * @var bool $isAdmin
 * @var int|null $managedSocietiesCount
 */
$canScan = $isAdmin || ((int) ($managedSocietiesCount ?? 0)) > 0;
$statusLabel = static function (string $status, ?\App\Entity\Ticketing\Ticket $t): array {
    if ($t !== null && $t->isCheckedIn()) {
        return ['Checked In', 'is-checked'];
    }
    return match ($status) {
        'confirmed'       => ['Confirmed', 'is-active'],
        'waitlisted'      => ['Waitlisted', 'is-waitlist'],
        'pending_payment' => ['Pending Payment', 'is-waitlist'],
        'cancelled'       => ['Cancelled', 'is-muted'],
        'forfeited'       => ['Forfeited', 'is-muted'],
        default           => [ucfirst(str_replace('_', ' ', $status)), 'is-muted'],
    };
};
?>
<div class="tw-wallet" data-ticket-wallet>
    <header class="tw-header">
        <div>
            <div class="portal-eyebrow">TAR UMT · DIGITAL PASSES</div>
            <h1 class="tw-title">My Tickets &amp; QR Passes</h1>
            <p class="tw-subtitle">Cryptographically signed passes for campus event entry. Present your QR pass at the door for instant check-in.</p>
        </div>
        <div class="tw-header-actions">
            <?php if ($canScan): ?>
                <a href="/scanner" class="btn btn-outline btn-sm">
                    <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M3 7V5a2 2 0 0 1 2-2h2M17 3h2a2 2 0 0 1 2 2v2M21 17v2a2 2 0 0 1-2 2h-2M7 21H5a2 2 0 0 1-2-2v-2"/><rect x="7" y="7" width="4" height="4"/><rect x="13" y="7" width="4" height="4"/><rect x="7" y="13" width="4" height="4"/><path d="M13 13h4v4h-4z"/></svg>
                    <span>QR Door Scanner</span>
                </a>
            <?php endif; ?>
            <a href="/events" class="btn btn-primary btn-sm">Explore Events</a>
        </div>
    </header>

    <section class="tw-kpi-strip" aria-label="Ticket summary">
        <button type="button" class="tw-kpi" data-tw-filter="active">
            <span class="tw-kpi-label">Active Passes</span>
            <strong class="tw-kpi-val is-indigo"><?= (int) $stats['active'] ?></strong>
            <span class="tw-kpi-hint">Ready for door entry</span>
        </button>
        <button type="button" class="tw-kpi" data-tw-filter="waitlisted">
            <span class="tw-kpi-label">Waitlisted</span>
            <strong class="tw-kpi-val is-amber"><?= (int) $stats['waitlisted'] ?></strong>
            <span class="tw-kpi-hint">Queued for auto-promotion</span>
        </button>
        <button type="button" class="tw-kpi" data-tw-filter="checked_in">
            <span class="tw-kpi-label">Checked In</span>
            <strong class="tw-kpi-val is-green"><?= (int) $stats['checked_in'] ?></strong>
            <span class="tw-kpi-hint">Verified attendance</span>
        </button>
        <button type="button" class="tw-kpi is-selected" data-tw-filter="all">
            <span class="tw-kpi-label">Total Registrations</span>
            <strong class="tw-kpi-val"><?= (int) $stats['total'] ?></strong>
            <span class="tw-kpi-hint">All campus events</span>
        </button>
    </section>

    <?php if ($items === []): ?>
        <section class="card tw-empty">
            <div class="tw-empty-icon" aria-hidden="true">
                <svg width="26" height="26" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M2 9a3 3 0 0 1 0 6v2a2 2 0 0 0 2 2h16a2 2 0 0 0 2-2v-2a3 3 0 0 1 0-6V7a2 2 0 0 0-2-2H4a2 2 0 0 0-2 2Z"/><path d="M13 5v2M13 17v2M13 11v2"/></svg>
            </div>
            <h2>No tickets in your wallet yet</h2>
            <p class="muted">RSVP to upcoming TAR UMT workshops, hackathons, and society nights to receive your instant QR pass here.</p>
            <a href="/events" class="btn btn-primary btn-sm">Browse Upcoming Events</a>
        </section>
    <?php else: ?>
        <div class="tw-toolbar">
            <div class="tw-tabs" role="tablist" aria-label="Filter tickets by status">
                <button type="button" class="tw-tab active" data-tw-tab="all">All <span><?= (int) $stats['total'] ?></span></button>
                <button type="button" class="tw-tab" data-tw-tab="active">Active <span><?= (int) $stats['active'] ?></span></button>
                <button type="button" class="tw-tab" data-tw-tab="waitlisted">Waitlisted <span><?= (int) $stats['waitlisted'] ?></span></button>
                <button type="button" class="tw-tab" data-tw-tab="checked_in">Checked In <span><?= (int) $stats['checked_in'] ?></span></button>
                <button type="button" class="tw-tab" data-tw-tab="cancelled">Cancelled <span><?= (int) $stats['cancelled'] ?></span></button>
            </div>
            <label class="tw-search-wrap">
                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><circle cx="11" cy="11" r="8"/><path d="m21 21-4.3-4.3"/></svg>
                <input type="search" class="tw-search" placeholder="Search event, society, or venue..." data-tw-search aria-label="Search tickets">
            </label>
        </div>

        <div class="tw-grid" data-tw-grid>
            <?php foreach ($items as $row):
                $reg = $row['registration'];
                $ev = $row['event'];
                $t = $row['ticket'];
                $bucket = $row['bucket'];
                [$badgeText, $badgeCls] = $statusLabel($reg->getStatus(), $t);
                $title = $ev?->getTitle() ?? ('Event #' . $reg->getEventId());
                $societyName = $ev?->getSociety()->getName() ?? 'TAR UMT Society';
                $venueName = $ev?->getVenueName() ?? 'TAR UMT Campus';
                $dateMonth = $ev !== null ? strtoupper($ev->getStartTime()->format('M')) : 'TBD';
                $dateDay = $ev !== null ? $ev->getStartTime()->format('d') : '--';
                $dateTime = $ev !== null ? $ev->getStartTime()->format('H:i') : '';
                $fullDate = $ev !== null ? $ev->getStartTime()->format('D, d M Y · H:i') : 'Schedule TBA';
                $isPaid = (float) $reg->getAmountPaid() > 0;
                $priceLabel = $isPaid ? ('RM ' . $reg->getAmountPaid()) : 'Free RSVP';
                $strategyLabel = ucfirst(str_replace('_', ' ', $reg->getPricingStrategy()));
                $regCode = 'REG-' . str_pad((string) $reg->getId(), 4, '0', STR_PAD_LEFT);
                $searchHaystack = strtolower($title . ' ' . $societyName . ' ' . $venueName . ' ' . $regCode);
                $hasQr = $t !== null && $t->isValid() && $row['qrSvg'] !== '';
                $canCancel = in_array($reg->getStatus(), ['confirmed', 'waitlisted'], true) && !($t !== null && $t->isCheckedIn());
            ?>
            <article class="tw-card <?= $e($badgeCls) ?>" data-tw-card data-bucket="<?= $e($bucket) ?>" data-search="<?= $e($searchHaystack) ?>">
                <div class="tw-card-body">
                    <div class="tw-date-chip <?= $e($badgeCls) ?>" aria-hidden="true">
                        <span class="tw-date-mon"><?= $e($dateMonth) ?></span>
                        <strong class="tw-date-day"><?= $e($dateDay) ?></strong>
                        <span class="tw-date-time mono"><?= $e($dateTime) ?></span>
                    </div>

                    <div class="tw-card-main">
                        <div class="tw-card-top">
                            <span class="tw-society"><?= $e($societyName) ?></span>
                            <span class="tw-status <?= $e($badgeCls) ?>"><?= $e($badgeText) ?></span>
                        </div>
                        <h2 class="tw-event-title">
                            <?php if ($ev !== null): ?>
                                <a href="/events/<?= (int) $ev->getId() ?>"><?= $e($title) ?></a>
                            <?php else: ?>
                                <?= $e($title) ?>
                            <?php endif; ?>
                        </h2>
                        <div class="tw-meta">
                            <span>
                                <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0 1 18 0z"/><circle cx="12" cy="10" r="3"/></svg>
                                <?= $e($venueName) ?>
                            </span>
                            <span class="tw-dot" aria-hidden="true">·</span>
                            <span class="mono"><?= $e($priceLabel) ?></span>
                            <?php if ($isPaid): ?>
                                <span class="tw-strategy"><?= $e($strategyLabel) ?></span>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>

                <div class="tw-card-stub">
                    <div class="tw-stub-info">
                        <span class="tw-code mono">#<?= $e($regCode) ?></span>
                        <?php if ($reg->getStatus() === 'waitlisted'): ?>
                            <span class="tw-stub-note">Auto-promoted if a seat opens</span>
                        <?php elseif ($t !== null && $t->isCheckedIn()): ?>
                            <span class="tw-stub-note is-green">Verified at door</span>
                        <?php elseif ($hasQr): ?>
                            <span class="tw-stub-note">HMAC-SHA256 pass ready</span>
                        <?php else: ?>
                            <span class="tw-stub-note"><?= $e($badgeText) ?></span>
                        <?php endif; ?>
                    </div>

                    <div class="tw-stub-actions">
                        <?php if ($hasQr): ?>
                            <button type="button" class="tw-qr-btn" data-qr-open
                                    data-qr-src="<?= $e($row['qrSvg']) ?>"
                                    data-qr-title="<?= $e($title) ?>"
                                    data-qr-date="<?= $e($fullDate) ?>"
                                    data-qr-venue="<?= $e($venueName) ?>"
                                    data-qr-society="<?= $e($societyName) ?>"
                                    data-qr-code="#<?= $e($regCode) ?>"
                                    data-qr-status="<?= $e($badgeText) ?>"
                                    data-qr-checked="<?= $t->isCheckedIn() ? '1' : '0' ?>"
                                    aria-label="Show QR pass for <?= $e($title) ?>">
                                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1" aria-hidden="true"><rect x="3" y="3" width="7" height="7" rx="1"/><rect x="14" y="3" width="7" height="7" rx="1"/><rect x="3" y="14" width="7" height="7" rx="1"/><path d="M14 14h3v3h-3zM19 19h2v2h-2zM14 20h3"/></svg>
                                <span><?= $t->isCheckedIn() ? 'View Pass' : 'Show QR Pass' ?></span>
                            </button>
                        <?php elseif ($ev !== null): ?>
                            <a href="/events/<?= (int) $ev->getId() ?>" class="btn btn-outline btn-sm">View Event</a>
                        <?php endif; ?>

                        <?php if ($canCancel): ?>
                            <?php $confirmText = ($ev !== null && $ev->isPaid())
                                ? 'Forfeit this paid seat? Paid tickets are non-refundable and cannot be undone.'
                                : 'Cancel your RSVP for this event?'; ?>
                            <form action="/tickets/<?= (int) $reg->getId() ?>/cancel" method="POST" data-confirm="<?= $e($confirmText) ?>">
                                <input type="hidden" name="_csrf" value="<?= $e($csrf()) ?>">
                                <button type="submit" class="tw-cancel-btn">
                                    <?= ($ev !== null && $ev->isPaid()) ? 'Forfeit Seat' : 'Cancel' ?>
                                </button>
                            </form>
                        <?php endif; ?>
                    </div>
                </div>
            </article>
            <?php endforeach; ?>
        </div>

        <section class="card tw-filter-empty" data-tw-empty hidden>
            <p class="muted">No tickets match this filter or search query.</p>
            <button type="button" class="btn btn-outline btn-sm" data-tw-reset>Reset filters</button>
        </section>
    <?php endif; ?>
</div>

<div class="ticket-qr-modal" data-qr-modal hidden>
    <div class="ticket-qr-backdrop" data-qr-close></div>
    <section class="ticket-qr-dialog" role="dialog" aria-modal="true" aria-labelledby="tw-modal-title">
        <button type="button" class="ticket-qr-close" data-qr-close aria-label="Close QR pass">&times;</button>
        <div class="tw-pass-head">
            <span class="tw-pass-badge" data-qr-status-pill>Verified Entry Pass</span>
            <h2 id="tw-modal-title" class="tw-pass-title" data-qr-title-el>Event Pass</h2>
            <p class="tw-pass-meta" data-qr-meta-el></p>
        </div>
        <div class="tw-pass-qr-well">
            <img class="ticket-qr-image" data-qr-image alt="Ticket QR code">
        </div>
        <div class="tw-pass-foot">
            <div class="tw-pass-holder">
                <span>Attendee</span>
                <strong><?= $e($attendeeName) ?></strong>
                <small class="mono"><?= $e($studentId) ?></small>
            </div>
            <div class="tw-pass-ref">
                <span>Pass ID</span>
                <strong class="mono" data-qr-code-el>#REG-0000</strong>
            </div>
        </div>
        <p class="tw-pass-instruction">Present this QR pass to the society organizer at the entrance.</p>
    </section>
</div>
