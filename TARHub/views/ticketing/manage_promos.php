<?php
/**
 * Author: TARHub Team (Module 4 - Promo Code Management View)
 * @var callable(mixed): string $e
 * @var callable(): string $csrf
 * @var \App\Entity\Proposal\Event $event
 * @var list<\App\Entity\Ticketing\PromoCode> $promos
 * @var int $societyId
 */
?>
<div class="promo-shell">
<div class="promo-hero">
    <div>
        <p class="promo-eyebrow">Event pricing</p>
        <h1>Promo codes</h1>
        <p class="promo-lede">Create a clear incentive for <?= $e($event->getTitle()) ?>. Every code is event-specific and limited to one redemption per attendee.</p>
    </div>
    <a href="/manage/<?= $societyId ?>/events" class="btn btn-outline btn-sm">Back to events</a>
</div>
<div class="promo-layout">
    <section class="promo-panel promo-create-panel">
        <h2>Create a promo code</h2>
        <p class="promo-panel-intro">Keep the offer simple: a memorable code, a useful discount, and a firm limit.</p>
        <form method="POST" action="/manage/<?= $societyId ?>/events/<?= (int) $event->getId() ?>/promos">
            <input type="hidden" name="_csrf" value="<?= $e($csrf()) ?>">
            <div class="form-group"><label for="promo-code">Code</label><input id="promo-code" name="code" class="form-control mono" maxlength="40" pattern="[A-Za-z0-9_-]{3,40}" required placeholder="TARUMT20"><span class="promo-field-hint">Letters, numbers, hyphens, and underscores.</span></div>
            <div class="promo-form-grid">
                <div class="form-group"><label for="promo-discount">Discount</label><div class="promo-input-unit"><input id="promo-discount" name="discount_percent" class="form-control" type="number" min="1" max="90" required><span>%</span></div></div>
                <div class="form-group"><label for="promo-max-uses">Maximum uses</label><input id="promo-max-uses" name="max_uses" class="form-control" type="number" min="1" required></div>
            </div>
            <div class="form-group"><label for="promo-expires">Expires</label><input id="promo-expires" name="expires_at" class="form-control" type="datetime-local" required><span class="promo-field-hint">The code stops working after this local time.</span></div>
            <button class="btn btn-primary promo-submit" type="submit">Create code <span aria-hidden="true">→</span></button>
        </form>
    </section>
    <section class="promo-panel promo-list-panel">
        <div class="promo-list-heading"><div><p class="promo-eyebrow">Inventory</p><h2>Active and past codes</h2></div><span class="promo-count"><?= count($promos) ?></span></div>
        <?php if ($promos === []): ?><div class="promo-empty"><span class="promo-empty-mark" aria-hidden="true">%</span><strong>No codes yet</strong><p>Create your first offer to give attendees a reason to commit.</p></div><?php endif; ?>
        <?php foreach ($promos as $promo): ?>
            <div class="promo-code-row">
                <div class="promo-code-mark" aria-hidden="true">%</div>
                <div class="promo-code-info"><strong class="mono"><?= $e($promo->getCode()) ?></strong><span><?= $promo->getDiscountPercent() ?>% off · <?= $promo->getUsedCount() ?>/<?= $promo->getMaxUses() ?> used</span><small>Expires <?= $e($promo->getExpiresAt()->format('d M Y · H:i')) ?></small></div>
                <?php if ($promo->getUsedCount() === 0 && $promo->getReservedCount() === 0): ?><form method="POST" action="/manage/<?= $societyId ?>/events/<?= (int) $event->getId() ?>/promos/<?= (int) $promo->getId() ?>/delete"><input type="hidden" name="_csrf" value="<?= $e($csrf()) ?>"><button class="btn btn-outline btn-sm" type="submit">Delete</button></form><?php else: ?><span class="promo-locked">In use</span><?php endif; ?>
            </div>
        <?php endforeach; ?>
    </section>
</div>
</div>
