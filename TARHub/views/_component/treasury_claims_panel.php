<?php
/**
 * Treasury Tab 4: Expense Claims & Review (2-Pane Master-Detail Inspector — Images 4 & 5).
 * @var callable(mixed): string $e
 * @var callable(): string $csrf
 * @var \App\Entity\Auth\Society $society
 * @var array<string, mixed> $portalCtx
 * @var array<string, mixed> $metrics
 * @var list<\App\Entity\Treasury\EventBudget> $budgets
 * @var list<\App\Entity\Treasury\ExpenseClaim> $claims
 * @var array<int, list<\App\Entity\Treasury\ClaimReceipt>> $receiptsByClaim
 * @var array<int, list<\App\Entity\Treasury\ClaimStatusHistory>> $historyByClaim
 */
$sid = (int) $society->getId();
$isOwner = (bool) ($portalCtx['isOwner'] ?? false);

$stageCounts = ['submitted' => 0, 'amendment_requested' => 0, 'approved' => 0, 'reimbursed' => 0];
$stageSums = ['submitted' => 0.0, 'amendment_requested' => 0.0, 'approved' => 0.0, 'reimbursed' => 0.0];
foreach ($claims as $c) {
    $st = $c->getStatus();
    if (isset($stageCounts[$st])) {
        $stageCounts[$st]++;
        $stageSums[$st] += (float) $c->getAmount();
    }
}
$committedByBudget = [];
foreach ($metrics['perEventMatrix'] ?? [] as $row) {
    $committedByBudget[(int) $row['budgetId']] = (float) $row['committed'];
}
?>
<div class="portal-header">
    <div>
        <div class="portal-eyebrow">Post-Event Reimbursement &amp; Receipt Audit · State Pattern</div>
        <h1>Expense Claims &amp; Review</h1>
        <p>Verify supporting tax receipts, inspect live event budget impact, enforce State Pattern approvals, and settle approved payouts.</p>
    </div>
    <div class="portal-actions">
        <a href="/claims/my" class="btn btn-outline btn-sm">My Personal Claims</a>
        <button type="button" class="btn btn-primary btn-sm" data-p-open="modal-submit-claim">+ Submit Expense Claim</button>
    </div>
</div>

<div class="claims-pipeline">
    <div class="pipe-step">
        <span class="pipe-num">1</span>
        <div>
            <strong>Submitted</strong>
            <div class="muted mono" style="font-size:0.75rem;"><?= $stageCounts['submitted'] ?> pending (RM <?= $e(number_format($stageSums['submitted'], 2)) ?>)</div>
        </div>
    </div>
    <div class="pipe-step">
        <span class="pipe-num">2</span>
        <div>
            <strong>Amendment Req.</strong>
            <div class="muted mono" style="font-size:0.75rem;"><?= $stageCounts['amendment_requested'] ?> awaiting fix (RM <?= $e(number_format($stageSums['amendment_requested'], 2)) ?>)</div>
        </div>
    </div>
    <div class="pipe-step">
        <span class="pipe-num">3</span>
        <div>
            <strong>Approved</strong>
            <div class="muted mono" style="font-size:0.75rem;"><?= $stageCounts['approved'] ?> ready payout (RM <?= $e(number_format($stageSums['approved'], 2)) ?>)</div>
        </div>
    </div>
    <div class="pipe-step">
        <span class="pipe-num" style="background:#ECFDF5;color:#047857;">✓</span>
        <div>
            <strong>Reimbursed</strong>
            <div class="muted mono" style="font-size:0.75rem;"><?= $stageCounts['reimbursed'] ?> settled (RM <?= $e(number_format($stageSums['reimbursed'], 2)) ?>)</div>
        </div>
    </div>
</div>

<div class="claims-workspace" data-claims-workspace>
    <div class="claims-list-pane">
        <div class="claims-filter-box">
            <div class="claims-filter-pills">
                <button type="button" class="claims-pill active" data-claim-filter="all">All (<?= count($claims) ?>)</button>
                <button type="button" class="claims-pill" data-claim-filter="pending">Pending</button>
                <button type="button" class="claims-pill" data-claim-filter="approved">Approved</button>
                <button type="button" class="claims-pill" data-claim-filter="reimbursed">Reimbursed</button>
                <button type="button" class="claims-pill" data-claim-filter="rejected">Rejected</button>
            </div>
            <input type="search" class="input" data-claim-search placeholder="Filter by claim code, claimant, or title..." style="font-size:0.82rem;padding:7px 10px;">
        </div>
        <div class="claims-list-scroll">
            <?php foreach ($claims as $idx => $cl):
                $cid = (int) $cl->getId();
                $code = $cl->getClaimCode();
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
                        data-claim-text="<?= $e(strtolower($code . ' ' . $cl->getCategoryName() . ' ' . $cl->getDescription() . ' ' . $cl->getClaimant()->getName())) ?>">
                    <div class="claim-item-top">
                        <span class="claim-code"><?= $e($code) ?></span>
                        <span class="kpi-pill <?= $pillCls ?>"><?= $e(str_replace('_', ' ', $st)) ?></span>
                    </div>
                    <div class="claim-item-title"><?= $e($cl->getDescription()) ?></div>
                    <div class="claim-item-meta">
                        <span><?= $e($cl->getClaimant()->getName()) ?> · <?= $e($cl->getCategoryName()) ?></span>
                        <strong>RM <?= $e(number_format((float) $cl->getAmount(), 2)) ?></strong>
                    </div>
                </button>
            <?php endforeach; ?>
            <?php if ($claims === []): ?>
                <div class="card" style="text-align:center;color:var(--ink-muted);padding:24px;">No expense claims submitted yet.</div>
            <?php endif; ?>
        </div>
    </div>

    <div class="claim-inspector">
        <?php foreach ($claims as $idx => $cl):
            $cid = (int) $cl->getId();
            $code = $cl->getClaimCode();
            $st = $cl->getStatus();
            $budget = $cl->getEventBudget();
            $bid = (int) $budget->getId();
            $ceil = (float) $budget->getCeilingAmount();
            $comm = $committedByBudget[$bid] ?? 0.0;
            $beforeRem = max(0.0, $ceil - $comm);
            $afterRem = in_array($st, ['approved', 'reimbursed'], true) ? $beforeRem : ($beforeRem - (float) $cl->getAmount());
            $receipts = $receiptsByClaim[$cid] ?? [];
            $history = $historyByClaim[$cid] ?? [];
        ?>
            <div data-claim-detail="<?= $cid ?>" style="<?= $idx === 0 ? '' : 'display:none;' ?>">
                <div style="display:flex;justify-content:space-between;align-items:flex-start;gap:12px;flex-wrap:wrap;margin-bottom:14px;">
                    <div>
                        <div style="display:flex;align-items:center;gap:8px;margin-bottom:4px;">
                            <span class="claim-code"><?= $e($code) ?></span>
                            <span class="badge"><?= $e(str_replace('_', ' ', ucfirst($st))) ?></span>
                        </div>
                        <h2 style="margin:0;font-size:1.18rem;"><?= $e($cl->getDescription()) ?></h2>
                        <div class="muted" style="font-size:0.78rem;">Category: <strong><?= $e($cl->getCategoryName()) ?></strong> · Submitted <?= $e($cl->getCreatedAt()->format('Y-m-d H:i')) ?></div>
                    </div>
                    <div style="text-align:right;">
                        <div class="muted" style="font-size:0.74rem;">Claim Amount</div>
                        <div class="mono" style="font-size:1.45rem;font-weight:800;color:var(--brand-primary);">RM <?= $e(number_format((float) $cl->getAmount(), 2)) ?></div>
                    </div>
                </div>

                <div class="claim-meta-grid">
                    <div class="claim-meta-box">
                        <div class="muted" style="font-size:0.73rem;font-weight:700;margin-bottom:4px;">Claimant &amp; Payout Details (Masked)</div>
                        <div style="font-weight:700;"><?= $e($cl->getClaimant()->getName()) ?></div>
                        <div class="mono muted" style="font-size:0.76rem;"><?= $e($cl->getClaimant()->getStudentId()) ?></div>
                        <div class="mono" style="font-size:0.8rem;margin-top:6px;">Payout: <strong><?= $e($cl->getPayoutBankMasked() ?? 'Not provided') ?></strong></div>
                        <?php if ($cl->getPayoutBankEncrypted() !== null): ?>
                            <div style="margin-top:8px;">
                                <?php if ($isOwner): ?>
                                    <button type="button" class="btn btn-outline btn-sm"
                                            data-vault-decrypt="/manage/<?= $sid ?>/treasury/claims/<?= $cid ?>/decrypt-payout"
                                            data-vault-csrf="<?= $e($csrf()) ?>"
                                            data-vault-target="vault-cl-<?= $cid ?>">Decrypt Payout Bank</button>
                                <?php else: ?>
                                    <span class="owner-lock">🔒 Owner Only</span>
                                <?php endif; ?>
                                <div class="vault-output" id="vault-cl-<?= $cid ?>" data-vault-output></div>
                            </div>
                        <?php endif; ?>
                    </div>
                    <div class="claim-meta-box">
                        <div class="muted" style="font-size:0.73rem;font-weight:700;margin-bottom:4px;">Event Budget Impact</div>
                        <div style="font-weight:700;"><?= $e($budget->getEvent()->getTitle()) ?></div>
                        <div class="muted" style="font-size:0.77rem;">Ceiling: RM <?= $e(number_format($ceil, 2)) ?></div>
                        <div style="display:flex;gap:18px;margin-top:8px;font-size:0.8rem;">
                            <div><span class="muted">Before Claim:</span><br><strong class="mono">RM <?= $e(number_format($beforeRem, 2)) ?></strong></div>
                            <div><span class="muted">After Claim:</span><br><strong class="mono" style="color:<?= $afterRem < 0 ? 'var(--brand-primary)' : 'var(--sem-success)' ?>;">RM <?= $e(number_format($afterRem, 2)) ?></strong></div>
                        </div>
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
                            <a href="/receipts/<?= (int) $firstRec->getId() ?>" target="_blank" data-no-ajax class="btn btn-outline btn-sm">Download / Open</a>
                            <?php if ($isImg): ?>
                                <button type="button" class="btn btn-outline btn-sm" data-zoom-toggle="rec-box-<?= $cid ?>">Zoom 125%</button>
                            <?php endif; ?>
                        </div>
                    </div>
                    <div class="receipt-preview-box" id="rec-box-<?= $cid ?>">
                        <?php if ($isImg): ?>
                            <img src="/receipts/<?= (int) $firstRec->getId() ?>" alt="Verified tax receipt">
                        <?php else: ?>
                            <div style="text-align:center;">
                                <div style="font-weight:700;margin-bottom:4px;">PDF Receipt Stored Outside Webroot</div>
                                <a href="/receipts/<?= (int) $firstRec->getId() ?>" target="_blank" data-no-ajax class="btn btn-dark btn-sm">Open Sandboxed PDF</a>
                            </div>
                        <?php endif; ?>
                    </div>
                    <?php if (count($receipts) > 1): ?>
                        <div style="display:flex;gap:6px;flex-wrap:wrap;margin-bottom:12px;">
                            <?php foreach ($receipts as $rc): ?>
                                <a href="/receipts/<?= (int) $rc->getId() ?>" target="_blank" data-no-ajax class="badge"><?= $e($rc->getOriginalFilename()) ?></a>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                <?php else: ?>
                    <div class="receipt-preview-box" style="min-height:90px;color:var(--ink-muted);font-size:0.82rem;">No physical receipt uploaded yet.</div>
                <?php endif; ?>

                <div style="margin-bottom:14px;">
                    <div style="font-size:0.82rem;font-weight:700;margin-bottom:6px;">Claim State Transition History</div>
                    <?php foreach ($history as $h): ?>
                        <div style="display:flex;justify-content:space-between;font-size:0.78rem;padding:4px 0;border-left:2px solid var(--brand-accent);padding-left:10px;margin-bottom:4px;">
                            <span><strong class="mono"><?= $e($h->getFromStatus() ?? 'new') ?> → <?= $e($h->getToStatus()) ?></strong> · <?= $e($h->getActor()->getName()) ?><?= $h->getRemarks() ? ' · ' . $e($h->getRemarks()) : '' ?></span>
                            <span class="mono muted"><?= $e($h->getCreatedAt()->format('Y-m-d H:i')) ?></span>
                        </div>
                    <?php endforeach; ?>
                </div>

                <?php if (!in_array($st, ['reimbursed', 'rejected'], true)): ?>
                    <form action="/manage/<?= $sid ?>/treasury/claims/<?= $cid ?>/transition" method="POST" style="border-top:1px solid var(--border-subtle);padding-top:12px;">
                        <input type="hidden" name="_csrf" value="<?= $e($csrf()) ?>">
                        <label style="font-size:0.8rem;font-weight:700;display:block;margin-bottom:5px;">Review / Audit Remarks</label>
                        <input name="remarks" class="input" placeholder="Optional audit note or amendment instructions..." style="margin-bottom:10px;">
                        <div style="display:flex;gap:8px;flex-wrap:wrap;">
                            <?php if (in_array($st, ['submitted', 'amendment_requested'], true)): ?>
                                <button name="target_status" value="approved" class="btn btn-primary btn-sm">Approve Claim</button>
                                <button name="target_status" value="amendment_requested" class="btn btn-outline btn-sm">Request Amendment</button>
                                <button name="target_status" value="rejected" class="btn btn-outline btn-sm" style="color:var(--brand-primary);">Reject</button>
                            <?php elseif ($st === 'approved'): ?>
                                <button name="target_status" value="reimbursed" class="btn btn-dark btn-sm">Mark Reimbursed (Settle Payout)</button>
                            <?php endif; ?>
                        </div>
                    </form>
                <?php endif; ?>
            </div>
        <?php endforeach; ?>
        <?php if ($claims === []): ?>
            <div style="text-align:center;padding:48px 16px;color:var(--ink-muted);">Select or submit an expense claim to inspect receipts and budget impact.</div>
        <?php endif; ?>
    </div>
</div>

<!-- Submit Expense Claim Modal -->
<div class="p-modal-backdrop" id="modal-submit-claim" hidden aria-hidden="true">
    <div class="p-modal" style="max-width:520px;" role="dialog" aria-modal="true">
        <div class="p-modal-head">
            <div>
                <div class="portal-eyebrow">Module 5 · Verified Receipt Upload</div>
                <h3 style="margin:2px 0 0;font-size:1.12rem;">Submit Expense Claim</h3>
            </div>
            <button type="button" class="p-modal-close" data-p-close aria-label="Close">×</button>
        </div>
        <form action="/manage/<?= $sid ?>/treasury/claims" method="POST" enctype="multipart/form-data">
            <input type="hidden" name="_csrf" value="<?= $e($csrf()) ?>">
            <div class="p-modal-body">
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
                            No claimable events open yet. Publish an event with a budget first.
                        </div>
                    <?php endif; ?>
                </div>
                <div class="grid-2">
                    <div class="form-row"><label>Expense Category</label><input name="category_name" class="input" required placeholder="e.g. Catering & Refreshments"></div>
                    <div class="form-row"><label>Claim Amount (RM)</label><input name="amount" type="number" step="0.01" min="0.01" class="input mono" required></div>
                </div>
                <div class="form-row"><label>Description</label><textarea name="description" class="textarea" rows="2" required placeholder="e.g. 50% deposit for VIP lounge catering"></textarea></div>
                <div class="form-row"><label>Payout Bank Account (AES-GCM Encrypted)</label><input name="payout_bank" type="text" inputmode="numeric" pattern="[0-9]+" maxlength="60" data-digits-only="Payout bank account" class="input mono" placeholder="1122334455 (digits only, optional)"></div>
                <div class="form-row">
                    <label>Tax Receipt (JPEG / PNG / PDF · Magic-Byte Verified)</label>
                    <input type="file" name="receipt" accept=".jpg,.jpeg,.png,.pdf" class="input" required>
                </div>
            </div>
            <div class="p-modal-foot">
                <button type="button" class="btn btn-outline btn-sm" data-p-close>Cancel</button>
                <button type="submit" class="btn btn-primary btn-sm" <?= $budgets === [] ? 'disabled' : '' ?>>Submit Claim</button>
            </div>
        </form>
    </div>
</div>
