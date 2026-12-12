<?php
/**
 * Author: TARHub Team (Module 4 - Promo Code Create Studio Partial)
 * @var callable(mixed): string $e
 * @var int $societyId
 * @var int $eventId
 * @var bool $isPaid
 * @var string $effectiveBase
 * @var string $previewDiscounted
 * @var string $previewSavings
 * @var string $minExpiry
 * @var string $defaultExpiry
 * @var bool $hasEventStart
 * @var string $csrfToken
 */
?>
<section class="card promo-studio-card" aria-labelledby="promo-create-heading">
    <div class="promo-card-head">
        <div>
            <p class="promo-eyebrow">Create Offer</p>
            <h2 id="promo-create-heading">New Promo Code</h2>
        </div>
        <span class="badge badge-teal">1 use / user</span>
    </div>
    <p class="promo-card-intro">Choose a memorable uppercase code, percentage off, seat quota, and Malaysia time (MYT) cutoff.</p>

    <form method="POST" action="/manage/<?= $societyId ?>/events/<?= $eventId ?>/promos" data-promo-form>
        <input type="hidden" name="_csrf" value="<?= $e($csrfToken) ?>">

        <div class="form-group">
            <label for="promo-code">Promo Code</label>
            <div class="promo-code-input-row">
                <input id="promo-code"
                       name="code"
                       class="form-control mono promo-code-input"
                       maxlength="40"
                       pattern="[A-Za-z0-9_-]{3,40}"
                       required
                       autocomplete="off"
                       placeholder="TARUMT20"
                       data-promo-code-input>
                <button type="button" class="btn btn-outline btn-sm" data-promo-generate>Generate</button>
            </div>
            <span class="promo-field-hint">3–40 characters: letters, numbers, hyphens, or underscores.</span>
        </div>

        <div class="promo-form-grid">
            <div class="form-group">
                <label for="promo-discount">Discount</label>
                <div class="promo-input-unit">
                    <input id="promo-discount"
                           name="discount_percent"
                           class="form-control mono tabular"
                           type="number"
                           min="1"
                           max="90"
                           value="20"
                           required
                           data-promo-discount-input>
                    <span>%</span>
                </div>
            </div>
            <div class="form-group">
                <label for="promo-max-uses">Maximum Uses</label>
                <input id="promo-max-uses"
                       name="max_uses"
                       class="form-control mono tabular"
                       type="number"
                       min="1"
                       value="25"
                       required>
            </div>
        </div>

        <div class="promo-presets" aria-label="Quick discount presets">
            <span class="promo-presets-label">Quick %:</span>
            <?php foreach ([10, 15, 20, 30, 50] as $pct): ?>
                <button type="button"
                        class="promo-preset-chip <?= $pct === 20 ? 'is-selected' : '' ?>"
                        data-promo-discount-preset="<?= $pct ?>"><?= $pct ?>%</button>
            <?php endforeach; ?>
        </div>

        <div class="form-group">
            <label for="promo-expires">Expires At (MYT)</label>
            <input id="promo-expires"
                   name="expires_at"
                   class="form-control mono"
                   type="datetime-local"
                   min="<?= $e($minExpiry) ?>"
                   value="<?= $e($defaultExpiry) ?>"
                   required
                   data-promo-expiry-input>
            <div class="promo-presets" style="margin-top:8px;" aria-label="Quick expiry presets">
                <button type="button" class="promo-preset-chip" data-promo-expiry-preset="24h">+24 Hours</button>
                <button type="button" class="promo-preset-chip" data-promo-expiry-preset="7d">+7 Days</button>
                <?php if ($hasEventStart): ?>
                    <button type="button" class="promo-preset-chip" data-promo-expiry-preset="event">Event Start</button>
                <?php endif; ?>
            </div>
        </div>

        <div class="promo-preview" aria-live="polite">
            <div class="promo-preview-label">Checkout Price Preview</div>
            <?php if ($isPaid): ?>
                <div class="promo-preview-values mono tabular">
                    <span class="promo-preview-strike">RM <?= $e($effectiveBase) ?></span>
                    <span aria-hidden="true">→</span>
                    <strong data-preview-final>RM <?= $e($previewDiscounted) ?></strong>
                    <span class="promo-preview-save" data-preview-save>Save RM <?= $e($previewSavings) ?></span>
                </div>
            <?php else: ?>
                <div class="promo-preview-values">
                    <span class="muted">Free Event (RM 0.00) · Discount applies only on paid tickets</span>
                </div>
            <?php endif; ?>
        </div>

        <button class="btn btn-primary promo-submit" type="submit">
            Create Promo Code <span aria-hidden="true">→</span>
        </button>
    </form>
</section>
