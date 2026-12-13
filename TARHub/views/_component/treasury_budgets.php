<?php
/**
 * Treasury Tab 2: Event Budget Allocation (Image 1).
 * @var callable(mixed): string $e
 * @var callable(): string $csrf
 * @var \App\Entity\Auth\Society $society
 * @var array<string, mixed> $metrics
 * @var list<array<string, mixed>> $publishedEvents
 * @var array<int, string> $ticketRevenues
 * @var list<\App\Entity\Treasury\EventBudget> $budgets
 * @var array<int, list<\App\Entity\Treasury\BudgetLineItem>> $lineItemsByBudget
 */
$sid = (int) $society->getId();
$allocatedTotal = (float) ($metrics['pool']['allocatedTotal'] ?? 0);
$remainingPool = (float) ($metrics['pool']['remainingPool'] ?? 0);
$matrixByBudget = [];
$totalCommitted = 0.0;
foreach ($metrics['perEventMatrix'] ?? [] as $row) {
    $bid = (int) $row['budgetId'];
    $matrixByBudget[$bid] = $row;
    $totalCommitted += (float) $row['committed'];
}
$remainingEventBudget = max(0.0, $allocatedTotal - $totalCommitted);
?>
<div class="portal-header">
    <div>
        <div class="portal-eyebrow">Approved Event Budgets · InnoDB Pessimistic Row Lock</div>
        <h1>Event Budget Allocation</h1>
        <p>Track allocated campus event ceilings, category splits, committed spending progress, and remaining society pool reserve.</p>
    </div>
    <div class="portal-actions">
        <button type="button" class="btn btn-primary btn-sm" data-p-open="modal-allocate-budget">+ Allocate Event Budget</button>
    </div>
</div>

<div class="grid-3" style="margin-bottom:20px;">
    <div class="kpi-card">
        <div class="kpi-label">Total Allocated Ceilings</div>
        <div class="kpi-value">RM <?= $e(number_format($allocatedTotal, 2)) ?></div>
        <div class="kpi-sub"><span>Semester Pool Cap: RM <?= $e($metrics['pool']['semesterPoolCap']) ?></span></div>
    </div>
    <div class="kpi-card">
        <div class="kpi-label">Committed Spending</div>
        <div class="kpi-value" style="color:var(--brand-accent);">RM <?= $e(number_format($totalCommitted, 2)) ?></div>
        <div class="kpi-sub"><span>Approved + Reimbursed claims</span></div>
    </div>
    <div class="kpi-card">
        <div class="kpi-label">Remaining Event Budget</div>
        <div class="kpi-value" style="color:var(--sem-success);">RM <?= $e(number_format($remainingEventBudget, 2)) ?></div>
        <div class="kpi-sub"><span>Plus RM <?= $e(number_format($remainingPool, 2)) ?> unallocated reserve</span></div>
    </div>
</div>

<div class="grid-2">
    <?php foreach ($budgets as $b):
        $bid = (int) $b->getId();
        $ev = $b->getEvent();
        $lines = $lineItemsByBudget[$bid] ?? [];
        $ceil = (float) $b->getCeilingAmount();
        $comm = (float) ($matrixByBudget[$bid]['committed'] ?? 0);
        $rem = max(0.0, $ceil - $comm);
        $pct = $ceil > 0 ? min(100.0, round(($comm / $ceil) * 100, 1)) : 0.0;
        $m4Rev = $ticketRevenues[(int) $ev->getId()] ?? '0.00';
    ?>
        <div class="card" style="border-top:3px solid var(--brand-accent);">
            <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:6px;">
                <span class="mono muted" style="font-size:0.74rem;"><?= $e($ev->getStartTime()->format('Y-m-d')) ?> · BUD-<?= $bid ?></span>
                <span class="kpi-pill green">On Track</span>
            </div>
            <h3 style="margin:0 0 2px;font-size:1.02rem;"><?= $e($ev->getTitle()) ?></h3>
            <div class="muted" style="font-size:0.79rem;margin-bottom:12px;">
                <?= $e($ev->getVenueName()) ?> · M4 Ticket Rev: <strong class="mono">RM <?= $e($m4Rev) ?></strong>
            </div>

            <div class="grid-3" style="gap:8px;margin-bottom:10px;">
                <div style="background:var(--bg-subtle);padding:8px 10px;border-radius:10px;">
                    <div class="muted" style="font-size:0.7rem;">Allocated</div>
                    <strong class="mono" style="font-size:0.88rem;">RM <?= $e(number_format($ceil, 2)) ?></strong>
                </div>
                <div style="background:var(--bg-subtle);padding:8px 10px;border-radius:10px;">
                    <div class="muted" style="font-size:0.7rem;">Committed</div>
                    <strong class="mono" style="font-size:0.88rem;">RM <?= $e(number_format($comm, 2)) ?></strong>
                </div>
                <div style="background:#ECFDF5;padding:8px 10px;border-radius:10px;">
                    <div style="font-size:0.7rem;color:#047857;">Remaining</div>
                    <strong class="mono" style="font-size:0.88rem;color:#047857;">RM <?= $e(number_format($rem, 2)) ?></strong>
                </div>
            </div>

            <div style="display:flex;justify-content:space-between;font-size:0.77rem;">
                <span class="muted">Committed Utilization (<?= count($lines) ?> categories)</span>
                <strong class="mono"><?= $pct ?>%</strong>
            </div>
            <div class="p-bar"><span style="width:<?= $pct ?>%;background:var(--brand-accent);"></span></div>

            <div style="display:flex;justify-content:space-between;align-items:center;margin-top:12px;padding-top:10px;border-top:1px solid var(--border-subtle);">
                <div style="display:flex;gap:5px;flex-wrap:wrap;">
                    <?php foreach (array_slice($lines, 0, 3) as $ln): ?>
                        <span class="badge mono" style="font-size:0.7rem;"><?= $e($ln->getCategoryName()) ?></span>
                    <?php endforeach; ?>
                    <?php if (count($lines) > 3): ?><span class="badge">+<?= count($lines) - 3 ?></span><?php endif; ?>
                </div>
                <button type="button" class="btn btn-outline btn-sm" data-p-open="modal-budget-<?= $bid ?>">Category Split / Edit</button>
            </div>
        </div>

        <!-- Category Split / Edit Modal (Image 1) -->
        <div class="p-modal-backdrop" id="modal-budget-<?= $bid ?>" hidden aria-hidden="true">
            <div class="p-modal" role="dialog" aria-modal="true">
                <div class="p-modal-head">
                    <div>
                        <div class="portal-eyebrow">BUD-<?= $bid ?> · <?= $e($ev->getStartTime()->format('Y-m-d')) ?></div>
                        <h3 style="margin:2px 0 0;font-size:1.14rem;"><?= $e($ev->getTitle()) ?></h3>
                        <div class="muted" style="font-size:0.78rem;"><?= $e($ev->getVenueName()) ?></div>
                    </div>
                    <button type="button" class="p-modal-close" data-p-close aria-label="Close">×</button>
                </div>
                <div class="p-modal-body">
                    <div class="grid-3" style="gap:10px;margin-bottom:16px;">
                        <div style="background:var(--bg-subtle);padding:12px;border-radius:12px;text-align:center;">
                            <div class="muted" style="font-size:0.74rem;">Allocated</div>
                            <div class="mono" style="font-size:1.05rem;font-weight:800;">RM <?= $e(number_format($ceil, 2)) ?></div>
                        </div>
                        <div style="background:var(--bg-subtle);padding:12px;border-radius:12px;text-align:center;">
                            <div class="muted" style="font-size:0.74rem;">Committed</div>
                            <div class="mono" style="font-size:1.05rem;font-weight:800;">RM <?= $e(number_format($comm, 2)) ?></div>
                        </div>
                        <div style="background:#ECFDF5;padding:12px;border-radius:12px;text-align:center;">
                            <div style="font-size:0.74rem;color:#047857;">Remaining</div>
                            <div class="mono" style="font-size:1.05rem;font-weight:800;color:#047857;">RM <?= $e(number_format($rem, 2)) ?></div>
                        </div>
                    </div>

                    <form action="/manage/<?= $sid ?>/treasury/budgets" method="POST" style="display:flex;gap:10px;align-items:flex-end;margin-bottom:18px;padding-bottom:16px;border-bottom:1px solid var(--border-subtle);">
                        <input type="hidden" name="_csrf" value="<?= $e($csrf()) ?>">
                        <input type="hidden" name="event_id" value="<?= (int) $ev->getId() ?>">
                        <div style="flex:1;">
                            <label style="font-size:0.8rem;font-weight:600;display:block;margin-bottom:4px;">Overall Event Budget Ceiling (RM)</label>
                            <input class="input mono" type="number" step="0.01" min="0" name="ceiling_amount" value="<?= $e($b->getCeilingAmount()) ?>" required>
                        </div>
                        <button type="submit" class="btn btn-dark btn-sm">Update Ceiling</button>
                    </form>

                    <div style="font-size:0.82rem;font-weight:700;margin-bottom:8px;">Category Line-Item Caps (Must Sum ≤ Event Budget)</div>
                    <?php if ($lines === []): ?>
                        <div class="muted" style="font-size:0.82rem;padding:10px 0;">No category line items configured yet.</div>
                    <?php else: ?>
                        <div style="display:flex;flex-direction:column;gap:8px;margin-bottom:14px;">
                            <?php foreach ($lines as $ln): ?>
                                <div style="display:flex;justify-content:space-between;align-items:center;gap:10px;padding:8px 12px;border:1px solid var(--border-subtle);border-radius:10px;font-size:0.84rem;">
                                    <strong><?= $e($ln->getCategoryName()) ?></strong>
                                    <div style="display:flex;align-items:center;gap:10px;">
                                        <span class="mono" style="font-weight:700;">RM <?= $e(number_format((float) $ln->getAllocatedAmount(), 2)) ?></span>
                                        <form action="/manage/<?= $sid ?>/treasury/budgets/<?= $bid ?>/line-items/<?= (int) $ln->getId() ?>/delete"
                                              method="POST"
                                              style="margin:0;"
                                              data-portal-confirm="Delete expense category '<?= $e($ln->getCategoryName()) ?>' (RM <?= $e(number_format((float) $ln->getAllocatedAmount(), 2)) ?>)? Categories linked to existing claims or transactions will be kept.">
                                            <input type="hidden" name="_csrf" value="<?= $e($csrf()) ?>">
                                            <button type="submit" class="btn btn-outline btn-sm" style="color:var(--brand-primary);padding:4px 10px;font-size:0.76rem;">Delete</button>
                                        </form>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>

                    <form action="/manage/<?= $sid ?>/treasury/budgets/<?= $bid ?>/line-items" method="POST" style="display:flex;gap:8px;align-items:center;">
                        <input type="hidden" name="_csrf" value="<?= $e($csrf()) ?>">
                        <input class="input" name="category_name" placeholder="e.g. Catering & Refreshments" required style="flex:1;">
                        <input class="input mono" name="allocated_amount" type="number" step="0.01" min="0.01" placeholder="RM Cap" required style="width:120px;">
                        <button type="submit" class="btn btn-primary btn-sm">+ Add Category</button>
                    </form>
                </div>
                <div class="p-modal-foot">
                    <button type="button" class="btn btn-outline btn-sm" data-p-close>Close</button>
                </div>
            </div>
        </div>
    <?php endforeach; ?>

    <?php if ($budgets === []): ?>
        <div class="card" style="grid-column:1/-1;text-align:center;padding:28px;color:var(--ink-muted);">
            No event budgets allocated yet. Click <strong>+ Allocate Event Budget</strong> above to set an InnoDB-locked ceiling.
        </div>
    <?php endif; ?>
</div>

<!-- Allocate New Event Budget Modal -->
<div class="p-modal-backdrop" id="modal-allocate-budget" hidden aria-hidden="true">
    <div class="p-modal" style="max-width:480px;" role="dialog" aria-modal="true">
        <div class="p-modal-head">
            <div>
                <div class="portal-eyebrow">InnoDB Pessimistic Row Lock</div>
                <h3 style="margin:2px 0 0;font-size:1.12rem;">Allocate Event Budget Ceiling</h3>
            </div>
            <button type="button" class="p-modal-close" data-p-close aria-label="Close">×</button>
        </div>
        <form action="/manage/<?= $sid ?>/treasury/budgets" method="POST">
            <input type="hidden" name="_csrf" value="<?= $e($csrf()) ?>">
            <div class="p-modal-body">
                <div class="form-row">
                    <label>Published Society Event</label>
                    <select name="event_id" class="select" required>
                        <?php foreach ($publishedEvents as $ev): ?>
                            <option value="<?= (int) $ev['id'] ?>"><?= $e($ev['title']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-row">
                    <label>Budget Ceiling Amount (RM)</label>
                    <input name="ceiling_amount" type="number" step="0.01" min="0.01" class="input mono" placeholder="e.g. 2500.00" required>
                    <div class="muted" style="font-size:0.76rem;margin-top:4px;">Available unallocated pool reserve: <strong class="mono">RM <?= $e(number_format($remainingPool, 2)) ?></strong></div>
                </div>
            </div>
            <div class="p-modal-foot">
                <button type="button" class="btn btn-outline btn-sm" data-p-close>Cancel</button>
                <button type="submit" class="btn btn-primary btn-sm">Allocate Budget</button>
            </div>
        </form>
    </div>
</div>
