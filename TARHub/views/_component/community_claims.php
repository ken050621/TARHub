<?php
/**
 * Society Community Tab 4: Real-World Member Expense Claims Submission & Status Tracker.
 * @var callable(mixed): string $e
 * @var callable(): string $csrf
 * @var \App\Entity\Auth\Society $society
 * @var list<\App\Entity\Treasury\EventBudget> $budgets
 * @var array<int, list<string>> $categoriesByBudget
 * @var list<\App\Entity\Treasury\ExpenseClaim> $myClaims
 * @var array<int, list<\App\Entity\Treasury\ClaimReceipt>> $receiptsByClaim
 * @var array<int, list<\App\Entity\Treasury\ClaimStatusHistory>> $historyByClaim
 */
$sid = (int) $society->getId();
$returnTo = '/community/' . $sid . '?tab=claims';
$stageCounts = ['submitted' => 0, 'amendment_requested' => 0, 'approved' => 0, 'reimbursed' => 0];
$stageSums = ['submitted' => 0.0, 'amendment_requested' => 0.0, 'approved' => 0.0, 'reimbursed' => 0.0];
foreach ($myClaims as $c) {
    $st = $c->getStatus();
    if (isset($stageCounts[$st])) {
        $stageCounts[$st]++;
        $stageSums[$st] += (float) $c->getAmount();
    }
}
$allSuggestedCats = ['Catering & Refreshments', 'Printing & Publicity', 'Venue & AV Equipment', 'Transport & Logistics', 'Prizes & Certificates'];
foreach ($categoriesByBudget as $cats) {
    foreach ($cats as $cat) {
        if (!in_array($cat, $allSuggestedCats, true)) {
            $allSuggestedCats[] = $cat;
        }
    }
}
?>
<div class="portal-header">
    <div>
        <div class="portal-eyebrow">Post-Event Reimbursement · Your Personal Queue</div>
        <h1>Expense Claims</h1>
        <p>Submit event reimbursement claims with verified image or PDF receipts and track Treasurer approval in real time.</p>
    </div>
    <div class="portal-actions">
        <button type="button" class="btn btn-primary btn-sm btn-pill" data-p-open="modal-comm-claim">+ Submit Expense Claim</button>
    </div>
</div>

<div class="claims-pipeline">
    <div class="pipe-step">
        <span class="pipe-num">1</span>
        <div><strong>Submitted</strong><div class="muted mono" style="font-size:0.75rem;"><?= $stageCounts['submitted'] ?> pending (RM <?= $e(number_format($stageSums['submitted'], 2)) ?>)</div></div>
    </div>
    <div class="pipe-step">
        <span class="pipe-num">2</span>
        <div><strong>Amendment Req.</strong><div class="muted mono" style="font-size:0.75rem;"><?= $stageCounts['amendment_requested'] ?> awaiting fix (RM <?= $e(number_format($stageSums['amendment_requested'], 2)) ?>)</div></div>
    </div>
    <div class="pipe-step">
        <span class="pipe-num">3</span>
        <div><strong>Approved</strong><div class="muted mono" style="font-size:0.75rem;"><?= $stageCounts['approved'] ?> ready payout (RM <?= $e(number_format($stageSums['approved'], 2)) ?>)</div></div>
    </div>
    <div class="pipe-step">
        <span class="pipe-num" style="background:#ECFDF5;color:#047857;">✓</span>
        <div><strong>Reimbursed</strong><div class="muted mono" style="font-size:0.75rem;"><?= $stageCounts['reimbursed'] ?> settled (RM <?= $e(number_format($stageSums['reimbursed'], 2)) ?>)</div></div>
    </div>
</div>

<div class="claims-workspace" data-claims-workspace>
    <div class="claims-list-pane">
        <div class="claims-filter-box">
            <div class="claims-filter-pills">
                <button type="button" class="claims-pill active" data-claim-filter="all">All (<?= count($myClaims) ?>)</button>
                <button type="button" class="claims-pill" data-claim-filter="pending">Pending</button>
                <button type="button" class="claims-pill" data-claim-filter="approved">Approved</button>
                <button type="button" class="claims-pill" data-claim-filter="reimbursed">Reimbursed</button>
                <button type="button" class="claims-pill" data-claim-filter="rejected">Rejected</button>
            </div>
            <input type="search" class="input" data-claim-search placeholder="Filter your claims..." style="font-size:0.82rem;padding:7px 10px;">
        </div>
        <div class="claims-list-scroll">
            <?php foreach ($myClaims as $idx => $cl):
                $cid = (int) $cl->getId();
                $st = $cl->getStatus();
                $pillCls = match ($st) {
                    'approved', 'reimbursed' => 'green',
                    'amendment_requested' => 'amber',
                    'rejected' => 'red',
                    default => 'blue',
                };
            ?>
                <button type="button" class="claim-item-card <?= $idx === 0 ? 'active' : '' ?>"
                        data-claim-row="<?= $cid ?>"
                        data-claim-status="<?= $e($st) ?>"
                        data-claim-text="<?= $e(strtolower($cl->getClaimCode() . ' ' . $cl->getCategoryName() . ' ' . $cl->getDescription())) ?>">
                    <div class="claim-item-top">
                        <span class="claim-code"><?= $e($cl->getClaimCode()) ?></span>
                        <span class="kpi-pill <?= $pillCls ?>"><?= $e(str_replace('_', ' ', $st)) ?></span>
                    </div>
                    <div class="claim-item-title"><?= $e($cl->getDescription()) ?></div>
                    <div class="claim-item-meta">
                        <span><?= $e($cl->getCategoryName()) ?></span>
                        <strong>RM <?= $e(number_format((float) $cl->getAmount(), 2)) ?></strong>
                    </div>
                </button>
            <?php endforeach; ?>
            <?php if ($myClaims === []): ?>
                <div class="card" style="text-align:center;color:var(--ink-muted);padding:24px;">No claims submitted for <?= $e($society->getName()) ?> yet.</div>
            <?php endif; ?>
        </div>
    </div>

    <div class="claim-inspector">
        <?php foreach ($myClaims as $idx => $cl):
            $cid = (int) $cl->getId();
            $st = $cl->getStatus();
            $budget = $cl->getEventBudget();
            $receipts = $receiptsByClaim[$cid] ?? [];
            $history = $historyByClaim[$cid] ?? [];
        ?>
            <div data-claim-detail="<?= $cid ?>" style="<?= $idx === 0 ? '' : 'display:none;' ?>">
                <div style="display:flex;justify-content:space-between;align-items:flex-start;gap:12px;flex-wrap:wrap;margin-bottom:14px;">
                    <div>
                        <div style="display:flex;align-items:center;gap:8px;margin-bottom:4px;">
                            <span class="claim-code"><?= $e($cl->getClaimCode()) ?></span>
                            <span class="badge"><?= $e(str_replace('_', ' ', ucfirst($st))) ?></span>
                        </div>
                        <h2 style="margin:0;font-size:1.15rem;"><?= $e($cl->getDescription()) ?></h2>
                        <div class="muted" style="font-size:0.78rem;">Category: <strong><?= $e($cl->getCategoryName()) ?></strong> · Submitted <?= $e($cl->getCreatedAt()->format('Y-m-d H:i')) ?></div>
                    </div>
                    <div style="text-align:right;">
                        <div class="muted" style="font-size:0.74rem;">Claim Amount</div>
                        <div class="mono" style="font-size:1.4rem;font-weight:800;color:var(--brand-primary);">RM <?= $e(number_format((float) $cl->getAmount(), 2)) ?></div>
                    </div>
                </div>

                <div class="claim-meta-grid">
                    <div class="claim-meta-box">
                        <div class="muted" style="font-size:0.73rem;font-weight:700;margin-bottom:4px;">Payout Bank (Masked)</div>
                        <div class="mono" style="font-size:0.86rem;font-weight:700;"><?= $e($cl->getPayoutBankMasked() ?? 'Not provided') ?></div>
                        <div class="muted" style="font-size:0.74rem;margin-top:4px;">Encrypted with AES-256-GCM at rest.</div>
                    </div>
                    <div class="claim-meta-box">
                        <div class="muted" style="font-size:0.73rem;font-weight:700;margin-bottom:4px;">Event Budget</div>
                        <div style="font-weight:700;"><?= $e($budget->getEvent()->getTitle()) ?></div>
                        <div class="muted" style="font-size:0.77rem;">Ceiling RM <?= $e(number_format((float) $budget->getCeilingAmount(), 2)) ?></div>
                    </div>
                </div>

                <?php if ($receipts !== []): ?>
                    <?php $firstRec = $receipts[0]; $isImg = str_starts_with($firstRec->getMimeType(), 'image/'); ?>
                    <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:6px;flex-wrap:wrap;gap:6px;">
                        <div style="font-size:0.82rem;font-weight:700;">
                            <?= $e($firstRec->getOriginalFilename()) ?>
                            <span class="kpi-pill green" style="margin-left:6px;">Verified Upload</span>
                        </div>
                        <div style="display:flex;gap:6px;">
                            <a href="/receipts/<?= (int) $firstRec->getId() ?>" target="_blank" data-no-ajax class="btn btn-outline btn-sm">Download</a>
                            <?php if ($isImg): ?>
                                <button type="button" class="btn btn-outline btn-sm" data-zoom-toggle="comm-rec-<?= $cid ?>">Zoom 125%</button>
                            <?php endif; ?>
                        </div>
                    </div>
                    <div class="receipt-preview-box" id="comm-rec-<?= $cid ?>">
                        <?php if ($isImg): ?>
                            <img src="/receipts/<?= (int) $firstRec->getId() ?>" alt="Verified receipt">
                        <?php else: ?>
                            <a href="/receipts/<?= (int) $firstRec->getId() ?>" target="_blank" data-no-ajax class="btn btn-dark btn-sm">Open Sandboxed PDF Receipt</a>
                        <?php endif; ?>
                    </div>
                    <?php if (count($receipts) > 1): ?>
                        <div style="display:flex;gap:6px;flex-wrap:wrap;margin-bottom:12px;">
                            <?php foreach ($receipts as $rc): ?>
                                <a href="/receipts/<?= (int) $rc->getId() ?>" target="_blank" data-no-ajax class="badge"><?= $e($rc->getOriginalFilename()) ?></a>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                <?php endif; ?>

                <div style="margin-bottom:14px;">
                    <div style="font-size:0.82rem;font-weight:700;margin-bottom:6px;">Status Timeline &amp; Treasurer Remarks</div>
                    <?php foreach ($history as $h): ?>
                        <div style="display:flex;justify-content:space-between;font-size:0.78rem;padding:4px 0;border-left:2px solid var(--brand-accent);padding-left:10px;margin-bottom:4px;">
                            <span><strong class="mono"><?= $e($h->getFromStatus() ?? 'new') ?> → <?= $e($h->getToStatus()) ?></strong> · <?= $e($h->getActor()->getName()) ?><?= $h->getRemarks() ? ' · ' . $e($h->getRemarks()) : '' ?></span>
                            <span class="mono muted"><?= $e($h->getCreatedAt()->format('Y-m-d H:i')) ?></span>
                        </div>
                    <?php endforeach; ?>
                </div>

                <?php if (!in_array($st, ['rejected', 'reimbursed'], true)): ?>
                    <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:10px;border-top:1px solid var(--border-subtle);padding-top:12px;">
                        <form action="/claims/my/<?= $cid ?>/receipts" method="POST" enctype="multipart/form-data" style="display:flex;gap:8px;align-items:center;flex-wrap:wrap;">
                            <input type="hidden" name="_csrf" value="<?= $e($csrf()) ?>">
                            <input type="hidden" name="return_to" value="<?= $e($returnTo) ?>">
                            <input name="receipt" type="file" accept="application/pdf,image/jpeg,image/png" class="input" style="max-width:240px;font-size:0.78rem;padding:5px 8px;" required>
                            <button type="submit" class="btn btn-outline btn-sm">Attach Receipt</button>
                        </form>
                        <div style="display:flex;gap:8px;align-items:center;flex-wrap:wrap;">
                            <?php if ($st === 'amendment_requested'): ?>
                                <form action="/claims/my/<?= $cid ?>/resubmit" method="POST">
                                    <input type="hidden" name="_csrf" value="<?= $e($csrf()) ?>">
                                    <input type="hidden" name="return_to" value="<?= $e($returnTo) ?>">
                                    <button type="submit" class="btn btn-primary btn-sm">Resubmit Amended Claim</button>
                                </form>
                            <?php endif; ?>
                            <?php if (in_array($st, ['submitted', 'amendment_requested'], true)): ?>
                                <form action="/claims/my/<?= $cid ?>/delete" method="POST" data-confirm="Delete this expense claim and its uploaded receipts? This cannot be undone.">
                                    <input type="hidden" name="_csrf" value="<?= $e($csrf()) ?>">
                                    <input type="hidden" name="return_to" value="<?= $e($returnTo) ?>">
                                    <button type="submit" class="btn btn-outline btn-sm" style="color:var(--sem-danger);border-color:oklch(53% 0.2 25 / 0.3);">Delete Claim</button>
                                </form>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php endif; ?>
            </div>
        <?php endforeach; ?>
        <?php if ($myClaims === []): ?>
            <div style="text-align:center;padding:42px 20px;color:var(--ink-muted);">
                <?php if ($budgets === []): ?>
                    <strong style="display:block;color:var(--ink);margin-bottom:6px;">No claimable events open yet</strong>
                    <p style="margin:0 auto;max-width:420px;font-size:0.86rem;">
                        Once <?= $e($society->getName()) ?> opens an event budget, you will be able to submit reimbursement claims and track their approval status here.
                    </p>
                <?php else: ?>
                    Click <strong>+ Submit Expense Claim</strong> above to submit a reimbursement request with your receipt.
                <?php endif; ?>
            </div>
        <?php endif; ?>
    </div>
</div>

<div class="p-modal-backdrop" id="modal-comm-claim" hidden aria-hidden="true">
    <div class="p-modal" style="max-width:540px;" role="dialog" aria-modal="true">
        <div class="p-modal-head">
            <div>
                <div class="portal-eyebrow"><?= $e($society->getName()) ?> · Reimbursement Request</div>
                <h3 style="margin:2px 0 0;font-size:1.12rem;">Submit Expense Claim</h3>
            </div>
            <button type="button" class="p-modal-close" data-p-close aria-label="Close">×</button>
        </div>
        <form action="/claims/my" method="POST" enctype="multipart/form-data" data-no-ajax>
            <input type="hidden" name="_csrf" value="<?= $e($csrf()) ?>">
            <input type="hidden" name="return_to" value="<?= $e($returnTo) ?>">
            <div class="p-modal-body">
                <?php $receiptRequired = true; require __DIR__ . '/receipt_dropzone.php'; ?>
                <div class="form-row">
                    <label>Event</label>
                    <?php if ($budgets !== []): ?>
                        <select name="budget_id" class="select" required>
                            <?php foreach ($budgets as $b): ?>
                                <option value="<?= (int) $b->getId() ?>"><?= $e($b->getEvent()->getTitle()) ?></option>
                            <?php endforeach; ?>
                        </select>
                    <?php else: ?>
                        <div class="claim-meta-box" style="color:var(--ink-muted);">
                            No claimable events are open in <?= $e($society->getName()) ?> yet. Once an event with a budget is published, it will appear here.
                        </div>
                    <?php endif; ?>
                </div>
                <div class="grid-2">
                    <div class="form-row">
                        <label>Expense Category</label>
                        <input name="category_name" class="input" list="comm-cat-list" required placeholder="e.g. Catering & Refreshments">
                        <datalist id="comm-cat-list">
                            <?php foreach ($allSuggestedCats as $sc): ?><option value="<?= $e($sc) ?>"></option><?php endforeach; ?>
                        </datalist>
                    </div>
                    <div class="form-row"><label>Claim Amount (RM)</label><input name="amount" type="number" step="0.01" min="0.01" class="input mono" required placeholder="0.00"></div>
                </div>
                <div class="form-row">
                    <label>Itemized Description / Justification</label>
                    <textarea name="description" class="textarea" rows="2" required placeholder="What was purchased, vendor name, and purpose for the event..."></textarea>
                </div>
                <div class="form-row">
                    <label>Payout Bank Account (Encrypted with AES-256-GCM)</label>
                    <input name="payout_bank" type="text" inputmode="numeric" pattern="[0-9]+" maxlength="60" data-digits-only="Payout bank account" class="input mono" required placeholder="514011223344 (digits only)">
                </div>
            </div>
            <div class="p-modal-foot">
                <button type="button" class="btn btn-outline btn-sm" data-p-close>Cancel</button>
                <button type="submit" class="btn btn-primary btn-sm" <?= $budgets === [] ? 'disabled' : '' ?>>Submit Claim for Review</button>
            </div>
        </form>
    </div>
</div>
