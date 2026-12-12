<?php
/**
 * Author: TARHub Team (Module 4 - Promo Code Management View)
 * @var callable(mixed): string $e
 * @var callable(): string $csrf
 * @var \App\Core\View $view
 * @var \App\Entity\Auth\Society $society
 * @var array<string, mixed> $portalCtx
 * @var \App\Entity\Proposal\Event $event
 * @var list<\App\Entity\Proposal\Event> $publishedEvents
 * @var list<\App\DTO\Response\PromoCodeResponseDTO> $promoItems
 * @var array<string, mixed> $summary
 * @var int $societyId
 */

$eid = (int) $event->getId();
$sid = (int) $societyId;
$isPaid = (bool) ($summary['isPaidEvent'] ?? false);
$effectiveBase = (string) ($summary['effectiveBasePrice'] ?? '0.00');
$earlyBirdActive = (bool) ($summary['earlyBirdActive'] ?? false);
$totalCount = (int) ($summary['totalCount'] ?? 0);
$activeCount = (int) ($summary['activeCount'] ?? 0);
$exhaustedCount = (int) ($summary['exhaustedCount'] ?? 0);
$expiredCount = (int) ($summary['expiredCount'] ?? 0);
$totalUsed = (int) ($summary['totalUsed'] ?? 0);
$totalReserved = (int) ($summary['totalReserved'] ?? 0);
$totalMaxUses = (int) ($summary['totalMaxUses'] ?? 0);
$utilizationPct = $totalMaxUses > 0 ? min(100, (int) round((($totalUsed + $totalReserved) / $totalMaxUses) * 100)) : 0;

$nowIso = (string) ($summary['nowIso'] ?? '');
$minExpiry = (string) ($summary['minExpiryIso'] ?? '');
$defaultExpiry = (string) ($summary['defaultExpiryIso'] ?? '');
$eventStartIso = (string) ($summary['eventStartIso'] ?? '');
$previewDiscounted = (string) ($summary['previewDiscounted'] ?? '0.00');
$previewSavings = (string) ($summary['previewSavings'] ?? '0.00');
?>
<div class="portal-shell">
    <?= $view->renderPartial('_component/portal_sidebar', [
        'society'   => $society,
        'portalCtx' => $portalCtx,
        'activeNav' => 'events',
        'csrfToken' => $csrf(),
    ]) ?>

    <section class="portal-main promo-studio"
             data-promo-studio
             data-base-price="<?= $e($effectiveBase) ?>"
             data-is-paid="<?= $isPaid ? '1' : '0' ?>"
             data-now-iso="<?= $e($nowIso) ?>"
             data-event-start="<?= $e($eventStartIso) ?>">

        <div class="promo-breadcrumb">
            <a href="/manage/<?= $sid ?>/events">Manage Events</a>
            <span aria-hidden="true">/</span>
            <a href="/events/<?= $eid ?>"><?= $e($event->getTitle()) ?></a>
            <span aria-hidden="true">/</span>
            <span>Promo Codes</span>
        </div>

        <div class="portal-header">
            <div>
                <div class="portal-eyebrow">Module 4 · Server-Authoritative Pricing Strategy</div>
                <h1>Promo Codes</h1>
                <p>
                    Event-scoped discounts for <strong><?= $e($event->getTitle()) ?></strong>
                    (<?= $e($event->getStartTime()->format('D, d M Y · H:i')) ?> MYT · <?= $e($event->getVenueName()) ?>).
                    Limited to one redemption per attendee; unpaid checkout holds release automatically.
                </p>
            </div>
            <div class="portal-actions">
                <?php if (count($publishedEvents) > 1): ?>
                    <select class="select promo-event-switch" aria-label="Switch published event" data-portal-switch>
                        <?php foreach ($publishedEvents as $pe): ?>
                            <option value="/manage/<?= $sid ?>/events/<?= (int) $pe->getId() ?>/promos" <?= (int) $pe->getId() === $eid ? 'selected' : '' ?>>
                                <?= $e($pe->getTitle()) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                <?php endif; ?>
                <a href="/events/<?= $eid ?>" class="btn btn-outline btn-sm">View Event</a>
                <a href="/manage/<?= $sid ?>/events" class="btn btn-outline btn-sm">← Back to Events</a>
            </div>
        </div>

        <?php if (!$isPaid): ?>
            <div class="promo-notice" role="status">
                <strong>Free Event Notice:</strong>
                <span>This event's ticket price is currently RM 0.00. Promo codes only apply to paid checkouts; attendees registering for free events will receive a standard RM 0.00 RSVP.</span>
            </div>
        <?php endif; ?>

        <div class="grid-3 promo-kpi-grid">
            <div class="kpi-card">
                <div class="kpi-label">Effective Base Ticket</div>
                <div class="kpi-value tabular"><?= $isPaid ? 'RM ' . $e($effectiveBase) : 'Free' ?></div>
                <div class="kpi-sub">
                    <?php if ($earlyBirdActive): ?>
                        <span class="kpi-pill blue">Early Bird Active</span>
                        <span class="mono">Reg RM <?= $e((string) $summary['regularPrice']) ?></span>
                    <?php elseif ($isPaid): ?>
                        <span>Standard ticket price</span>
                        <span class="mono">MYR</span>
                    <?php else: ?>
                        <span>No checkout charge</span>
                    <?php endif; ?>
                </div>
            </div>

            <div class="kpi-card">
                <div class="kpi-label">Active Promo Offers</div>
                <div class="kpi-value tabular" style="color:var(--brand-accent);"><?= $activeCount ?> <span class="promo-kpi-denom">/ <?= $totalCount ?></span></div>
                <div class="kpi-sub">
                    <span><?= $exhaustedCount ?> full · <?= $expiredCount ?> expired</span>
                    <span class="kpi-pill <?= $activeCount > 0 ? 'green' : 'amber' ?>"><?= $activeCount > 0 ? 'Live' : 'None Live' ?></span>
                </div>
            </div>

            <div class="kpi-card">
                <div class="kpi-label">Redemptions &amp; Holds</div>
                <div class="kpi-value tabular"><?= $totalUsed ?> <span class="promo-kpi-denom">/ <?= $totalMaxUses ?></span></div>
                <div class="kpi-sub">
                    <span><?= $totalReserved ?> active checkout hold<?= $totalReserved === 1 ? '' : 's' ?></span>
                    <strong class="mono tabular"><?= $utilizationPct ?>%</strong>
                </div>
                <div class="p-bar"><span style="width:<?= $utilizationPct ?>%;"></span></div>
            </div>
        </div>

        <div class="promo-workspace">
            <?= $view->renderPartial('_component/promo_create_form', [
                'societyId'         => $sid,
                'eventId'           => $eid,
                'isPaid'            => $isPaid,
                'effectiveBase'     => $effectiveBase,
                'previewDiscounted' => $previewDiscounted,
                'previewSavings'    => $previewSavings,
                'minExpiry'         => $minExpiry,
                'defaultExpiry'     => $defaultExpiry,
                'hasEventStart'     => $eventStartIso !== '',
                'csrfToken'         => $csrf(),
            ]) ?>

            <?= $view->renderPartial('_component/promo_inventory', [
                'societyId'      => $sid,
                'eventId'        => $eid,
                'isPaid'         => $isPaid,
                'promoItems'     => $promoItems,
                'totalCount'     => $totalCount,
                'activeCount'    => $activeCount,
                'exhaustedCount' => $exhaustedCount,
                'expiredCount'   => $expiredCount,
                'csrfToken'      => $csrf(),
            ]) ?>
        </div>
    </section>
</div>
