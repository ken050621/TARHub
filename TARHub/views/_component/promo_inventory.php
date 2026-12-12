<?php
/**
 * Author: TARHub Team (Module 4 - Promo Code Inventory Partial)
 * @var callable(mixed): string $e
 * @var int $societyId
 * @var int $eventId
 * @var bool $isPaid
 * @var list<\App\DTO\Response\PromoCodeResponseDTO> $promoItems
 * @var int $totalCount
 * @var int $activeCount
 * @var int $exhaustedCount
 * @var int $expiredCount
 * @var string $csrfToken
 */
?>
<section class="card promo-inventory-card" aria-labelledby="promo-inventory-heading">
    <div class="promo-inventory-head">
        <div>
            <p class="promo-eyebrow">Inventory</p>
            <div class="promo-inventory-title-row">
                <h2 id="promo-inventory-heading">Event Promo Codes</h2>
                <span class="promo-count tabular" data-promo-visible-count><?= $totalCount ?></span>
            </div>
        </div>
        <?php if ($promoItems !== []): ?>
            <input type="search"
                   class="form-control promo-search-input"
                   placeholder="Search code..."
                   aria-label="Search promo codes"
                   data-promo-search>
        <?php endif; ?>
    </div>

    <?php if ($promoItems !== []): ?>
        <div class="promo-filter-bar" role="tablist" aria-label="Filter promo codes by status">
            <button type="button" class="claims-pill active" data-promo-filter="all">All (<?= $totalCount ?>)</button>
            <button type="button" class="claims-pill" data-promo-filter="active">Active (<?= $activeCount ?>)</button>
            <button type="button" class="claims-pill" data-promo-filter="exhausted">Full (<?= $exhaustedCount ?>)</button>
            <button type="button" class="claims-pill" data-promo-filter="expired">Expired (<?= $expiredCount ?>)</button>
        </div>
    <?php endif; ?>

    <?php if ($promoItems === []): ?>
        <div class="promo-empty">
            <span class="promo-empty-mark" aria-hidden="true">%</span>
            <strong>No promo codes yet</strong>
            <p>Create an event-specific discount code on the left to reward early sign-ups or society members.</p>
        </div>
    <?php else: ?>
        <div class="promo-list" data-promo-list>
            <?php foreach ($promoItems as $item):
                $pillClass = match ($item->status) {
                    'active'    => 'green',
                    'exhausted' => 'amber',
                    default     => 'red',
                };
                $statusLabel = match ($item->status) {
                    'active'    => 'Active',
                    'exhausted' => 'Full',
                    default     => 'Expired',
                };
            ?>
                <article class="promo-row"
                         data-promo-row
                         data-status="<?= $e($item->status) ?>"
                         data-code="<?= $e(strtolower($item->code)) ?>">
                    <div class="promo-tile is-<?= $e($item->status) ?>" aria-hidden="true">
                        <strong class="tabular"><?= $item->discountPercent ?>%</strong>
                        <span>OFF</span>
                    </div>

                    <div class="promo-row-body">
                        <div class="promo-row-top">
                            <code class="promo-code-chip mono"><?= $e($item->code) ?></code>
                            <button type="button"
                                    class="promo-copy-btn"
                                    data-promo-copy="<?= $e($item->code) ?>"
                                    aria-label="Copy promo code <?= $e($item->code) ?>">Copy</button>
                            <span class="kpi-pill <?= $pillClass ?>"><?= $statusLabel ?></span>
                            <?php if ($item->reservedCount > 0): ?>
                                <span class="kpi-pill blue" title="Temporarily reserved during active Stripe checkout"><?= $item->reservedCount ?> hold<?= $item->reservedCount === 1 ? '' : 's' ?></span>
                            <?php endif; ?>
                        </div>

                        <div class="promo-row-pricing mono tabular">
                            <?php if ($isPaid): ?>
                                <span>RM <?= $e($item->basePrice) ?></span>
                                <span aria-hidden="true">→</span>
                                <strong>RM <?= $e($item->discountedPrice) ?></strong>
                                <span class="promo-row-savings">(Save RM <?= $e($item->savingsAmount) ?>)</span>
                            <?php else: ?>
                                <span class="muted">Free event · No charge at checkout</span>
                            <?php endif; ?>
                        </div>

                        <div class="promo-row-meta">
                            <span class="mono tabular"><?= $item->usedCount ?>/<?= $item->maxUses ?> used · <?= $item->availableUses ?> left</span>
                            <span aria-hidden="true">·</span>
                            <span class="mono tabular">Expires <?= $e($item->expiresAtDisplay) ?> MYT</span>
                        </div>
                        <div class="promo-mini-bar" aria-hidden="true">
                            <span style="width:<?= $item->usagePercent ?>%;"></span>
                        </div>
                    </div>

                    <div class="promo-row-actions">
                        <?php if ($item->deletable): ?>
                            <form method="POST"
                                  action="/manage/<?= $societyId ?>/events/<?= $eventId ?>/promos/<?= $item->id ?>/delete"
                                  data-confirm="Delete promo code <?= $e($item->code) ?>? Unused codes are removed permanently.">
                                <input type="hidden" name="_csrf" value="<?= $e($csrfToken) ?>">
                                <button class="btn btn-outline btn-sm promo-delete-btn" type="submit">Delete</button>
                            </form>
                        <?php else: ?>
                            <span class="promo-lock-pill" title="Codes with confirmed redemptions or active checkout holds cannot be deleted">Locked</span>
                        <?php endif; ?>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>

        <div class="promo-filter-empty" data-promo-filter-empty hidden>
            <p>No promo codes match your current filter.</p>
            <button type="button" class="btn btn-outline btn-sm" data-promo-reset-filter>Show All Codes</button>
        </div>
    <?php endif; ?>
</section>
