<?php
/**
 * Admin Console Section 1: Society Registration Requests (Card Queue).
 * @var callable(mixed): string $e
 * @var callable(): string $csrf
 * @var list<\App\Entity\Auth\Society> $societies
 * @var list<string> $presetSocietyCategories
 */
?>
<section class="card admin-section" id="admin-society-requests" data-admin-section="society-requests">
    <div class="admin-section-heading">
        <div>
            <h2>Society Registration Requests</h2>
            <p class="muted">Review submitted society proposals. Private drafts stay hidden until submitted.</p>
        </div>
        <div class="admin-filter-group" role="group" aria-label="Filter society proposals">
            <button type="button" class="admin-filter-button" data-proposal-filter="pending" aria-pressed="true">Pending Only</button>
            <button type="button" class="admin-filter-button" data-proposal-filter="all" aria-pressed="false">All Societies</button>
        </div>
    </div>

    <div class="admin-proposal-list">
        <?php foreach ($societies as $s):
            $st = $s->getStatus();
            $isPending = in_array($st, ['pending', 'pending_approval'], true);
            $isCustomCat = !in_array(mb_strtolower(trim($s->getCategory()), 'UTF-8'), $presetSocietyCategories, true);
            $pillCls = match ($st) {
                'approved' => 'green',
                'rejected', 'deactivated' => 'red',
                default => 'amber',
            };
        ?>
            <article class="admin-proposal-card" data-proposal-row data-proposal-status="<?= $e($st) ?>"<?= $isPending ? '' : ' hidden style="display: none;"' ?>>
                <div class="admin-proposal-info">
                    <span class="admin-row-avatar admin-row-avatar--lg"><?= $e(strtoupper(substr($s->getName(), 0, 1))) ?></span>
                    <div style="min-width:0;flex:1;">
                        <div style="display:flex;align-items:center;gap:8px;flex-wrap:wrap;">
                            <strong style="font-size:0.98rem;"><?= $e($s->getName()) ?></strong>
                            <span class="kpi-pill <?= $pillCls ?>"><?= $e(str_replace('_', ' ', ucfirst($st))) ?></span>
                        </div>
                        <div class="muted" style="font-size:0.8rem;margin-top:3px;">
                            Proposed by <strong><?= $e($s->getOwner()->getName()) ?></strong> · <?= $e($s->getLocation()) ?>
                        </div>
                        <div class="admin-proposal-meta">
                            <span class="kpi-pill blue"><?= $e($s->getCategory()) ?></span>
                            <?php if ($isCustomCat): ?><span class="badge" style="font-size:0.68rem;">Custom Category</span><?php endif; ?>
                        </div>
                        <details class="admin-proposal-details">
                            <summary>Read proposal description</summary>
                            <p><?= $e($s->getDescription()) ?></p>
                        </details>
                    </div>
                </div>

                <form action="/admin/societies/<?= (int) $s->getId() ?>/review" method="POST" class="admin-proposal-review">
                    <input type="hidden" name="_csrf" value="<?= $e($csrf()) ?>">
                    <?php if ($st === 'pending_approval'): ?>
                        <textarea id="rejection-comment-<?= (int) $s->getId() ?>" name="remarks" class="textarea" rows="2" maxlength="1000" placeholder="Optional feedback for revision or rejection..."></textarea>
                        <div class="review-actions">
                            <button name="decision" value="approved" class="btn btn-primary btn-sm btn-pill">Approve</button>
                            <button name="decision" value="revision_requested" class="btn btn-outline btn-sm btn-pill">Request Revision</button>
                            <button name="decision" value="rejected" class="btn btn-outline btn-sm btn-pill" style="color:var(--brand-primary);">Reject</button>
                        </div>
                    <?php elseif ($st === 'approved'): ?>
                        <button name="decision" value="deactivated" class="btn btn-outline btn-sm btn-pill" style="color:var(--brand-primary);">Deactivate Society</button>
                    <?php elseif ($st === 'deactivated'): ?>
                        <button name="decision" value="approved" class="btn btn-dark btn-sm btn-pill">Reactivate Society</button>
                    <?php endif; ?>
                </form>
            </article>
        <?php endforeach; ?>
        <div class="admin-empty-box" data-proposal-empty hidden style="display: none;">No society proposals match this filter.</div>
    </div>
</section>
