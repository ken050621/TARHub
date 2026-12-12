<?php
/**
 * Treasury Tab 5: Financial Reconciliation & Reports (Images 6 & 7).
 * @var callable(mixed): string $e
 * @var callable(): string $csrf
 * @var \App\Entity\Auth\Society $society
 * @var array<string, mixed> $portalCtx
 * @var array<string, mixed> $metrics
 * @var list<\App\Entity\Treasury\EventBudget> $budgets
 * @var list<\App\Entity\Treasury\Sponsorship> $sponsorships
 * @var list<\App\Entity\Treasury\ExpenseClaim> $claims
 * @var ?\App\Entity\Treasury\ReconciliationSignoff $signoff
 * @var int $selectedEventId
 */
$sid = (int) $society->getId();
$isOwner = (bool) ($portalCtx['isOwner'] ?? false);
$matrix = $metrics['perEventMatrix'] ?? [];

$scopeLabel = 'All Semester Events (Consolidated)';
$cashRevenue = (float) ($metrics['totalInflows'] ?? 0);
$cashOutflow = (float) ($metrics['totalOutflows'] ?? 0);
$approvedUnpaid = (float) ($metrics['approvedUnpaid'] ?? 0);
$allocatedTotal = (float) ($metrics['pool']['allocatedTotal'] ?? 0);

$sponsorCash = 0.0;
foreach ($sponsorships as $sp) {
    if ($sp->getSponsorshipType() === 'cash') {
        $sponsorCash += (float) $sp->getReceivedAmount();
    }
}
$ticketEarnings = (float) ($metrics['liveEarnings'] ?? 0);

if ($selectedEventId > 0) {
    foreach ($matrix as $row) {
        if ((int) $row['eventId'] === $selectedEventId) {
            $scopeLabel = $row['eventTitle'];
            $allocatedTotal = (float) $row['ceiling'];
            $cashRevenue = (float) ($row['cashIn'] ?? 0);
            $sponsorCash = (float) ($row['sponsorCash'] ?? 0);
            $ticketEarnings = (float) $row['ticketRev'];
            $cashOutflow = (float) $row['settledOut'];
            $approvedUnpaid = (float) $row['unpaidAppr'];
            break;
        }
    }
}
$committedTotal = $cashOutflow + $approvedUnpaid;
$netSurplus = $cashRevenue - $cashOutflow;
$committedSurplus = $cashRevenue - $committedTotal;
$maxChart = max(1.0, $cashRevenue, $cashOutflow, $committedTotal, abs($netSurplus));

$revDenom = max(1.0, $cashRevenue, $sponsorCash + $ticketEarnings);
$commDenom = max(1.0, $committedTotal);
$sponPct = min(100, round(($sponsorCash / $revDenom) * 100, 1));
$tixPct = min(100, round(($ticketEarnings / $revDenom) * 100, 1));
$outPct = min(100, round(($cashOutflow / $commDenom) * 100, 1));
$unpaidPct = min(100, round(($approvedUnpaid / $commDenom) * 100, 1));
$snapshotHash = (string) ($metrics['reconciliationSnapshotHash'] ?? '');
$snapshotCurrent = $signoff !== null && $signoff->getSnapshotHash() !== null && $snapshotHash !== '' && hash_equals($signoff->getSnapshotHash(), $snapshotHash);
$signoffStale = $signoff?->getOwnerSignedAt() !== null && !$snapshotCurrent;
?>
<div class="portal-header">
    <div>
        <div class="portal-eyebrow">Audit Trail &amp; Event Reconciliation · BCMath Verified</div>
        <h1>Financial Reconciliation &amp; Reports</h1>
        <p>Generate verified Profit &amp; Loss statements, compare actual cash outflows against unpaid commitments, export audit CSVs, and capture 2-stage sign-offs.</p>
    </div>
    <div class="portal-actions">
        <select class="select" style="width:230px;" onchange="window.tarhubAjaxNavigate?.('/manage/<?= $sid ?>/treasury?tab=reconciliation&event_id=' + this.value) || (window.location.href='/manage/<?= $sid ?>/treasury?tab=reconciliation&event_id=' + this.value)">
            <option value="0" <?= $selectedEventId === 0 ? 'selected' : '' ?>>All Semester Events (Consolidated)</option>
            <?php foreach ($budgets as $b):
                $eid = (int) $b->getEvent()->getId();
            ?>
                <option value="<?= $eid ?>" <?= $selectedEventId === $eid ? 'selected' : '' ?>><?= $e($b->getEvent()->getTitle()) ?></option>
            <?php endforeach; ?>
        </select>
        <a href="/manage/<?= $sid ?>/treasury/export<?= $selectedEventId > 0 ? '?event_id=' . $selectedEventId : '' ?>" data-no-ajax class="btn btn-outline btn-sm">Export CSV</a>
        <button type="button" class="btn btn-dark btn-sm" data-portal-print>Print / Save PDF</button>
    </div>
</div>

<div class="portal-kpi-grid">
    <div class="kpi-card">
        <div class="kpi-label">Verified Cash Revenue</div>
        <div class="kpi-value" style="color:var(--sem-success);">RM <?= $e(number_format($cashRevenue, 2)) ?></div>
        <div class="kpi-sub"><span>Sponsorships + Ticket Settlements</span></div>
    </div>
    <div class="kpi-card">
        <div class="kpi-label">Actual Cash Outflow</div>
        <div class="kpi-value" style="color:var(--brand-primary);">RM <?= $e(number_format($cashOutflow, 2)) ?></div>
        <div class="kpi-sub"><span>Settled reimbursements &amp; outflows</span></div>
    </div>
    <div class="kpi-card">
        <div class="kpi-label">Net Cash Surplus</div>
        <div class="kpi-value">RM <?= $e(number_format($netSurplus, 2)) ?></div>
        <div class="kpi-sub"><span class="mono">Committed Surplus: RM <?= $e(number_format($committedSurplus, 2)) ?></span></div>
    </div>
    <div class="kpi-card">
        <div class="kpi-label">Receipt Verification Rate</div>
        <div class="kpi-value" style="color:var(--brand-accent);"><?= $e($metrics['receiptVerificationRate']) ?>%</div>
        <div class="kpi-sub"><span><?= count($claims) ?> total claims audited</span></div>
    </div>
</div>

<div class="portal-charts-row">
    <div class="card">
        <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:10px;">
            <div>
                <h3 style="margin:0;font-size:1rem;">Cash Revenue vs. Outflow &amp; Commitments</h3>
                <div class="muted" style="font-size:0.78rem;"><?= $e($scopeLabel) ?></div>
            </div>
            <span class="kpi-pill green">● Ledger Verified</span>
        </div>
        <svg viewBox="0 0 360 150" style="width:100%;max-height:165px;" role="img" aria-label="Reconciliation comparison chart">
            <?php
            $bars = [
                ['Cash Inflow', $cashRevenue, 'var(--brand-accent)'],
                ['Cash Outflow', $cashOutflow, 'var(--brand-primary)'],
                ['Committed', $committedTotal, '#D97706'],
                ['Cash Surplus', max(0.0, $netSurplus), 'var(--sem-success)'],
            ];
            foreach ($bars as $i => [$lbl, $val, $col]):
                $bx = 28 + ($i * 84);
                $bh = max(4, (int) round(($val / $maxChart) * 102));
            ?>
                <rect x="<?= $bx ?>" y="<?= 122 - $bh ?>" width="46" height="<?= $bh ?>" rx="6" fill="<?= $col ?>"/>
                <text x="<?= $bx + 23 ?>" y="140" text-anchor="middle" font-size="9.5" fill="var(--ink-muted)"><?= $e($lbl) ?></text>
            <?php endforeach; ?>
        </svg>
    </div>

    <div class="card">
        <h3 style="margin:0 0 2px;font-size:1rem;">Inflow &amp; Committed Spend Composition</h3>
        <div class="muted" style="font-size:0.78rem;margin-bottom:14px;">Exact separation between settled cash and approved unpaid claims</div>
        <div style="display:flex;flex-direction:column;gap:12px;font-size:0.8rem;">
            <div>
                <div style="display:flex;justify-content:space-between;"><span>Sponsorship Cash</span><strong class="mono"><?= $sponPct ?>%</strong></div>
                <div class="p-bar"><span style="width:<?= $sponPct ?>%;background:var(--brand-accent);"></span></div>
            </div>
            <div>
                <div style="display:flex;justify-content:space-between;"><span>Live M4 Ticket Revenue</span><strong class="mono"><?= $tixPct ?>%</strong></div>
                <div class="p-bar"><span style="width:<?= $tixPct ?>%;background:#0284C7;"></span></div>
            </div>
            <div>
                <div style="display:flex;justify-content:space-between;"><span>Settled Cash Outflows</span><strong class="mono"><?= $outPct ?>% of committed</strong></div>
                <div class="p-bar"><span style="width:<?= $outPct ?>%;background:var(--brand-primary);"></span></div>
            </div>
            <div>
                <div style="display:flex;justify-content:space-between;"><span>Approved Unpaid Claims</span><strong class="mono"><?= $unpaidPct ?>% of committed</strong></div>
                <div class="p-bar"><span style="width:<?= $unpaidPct ?>%;background:#D97706;"></span></div>
            </div>
        </div>
    </div>
</div>

<!-- Profit & Loss & Commitment Statement (Image 7) -->
<div class="card" style="padding:0;overflow:hidden;margin-bottom:20px;">
    <div style="padding:14px 18px;border-bottom:1px solid var(--border-subtle);display:flex;justify-content:space-between;align-items:center;">
        <div>
            <strong style="font-size:0.96rem;">Profit &amp; Loss &amp; Commitment Statement</strong>
            <div class="mono muted" style="font-size:0.74rem;">Report Ref: FIN-SOC<?= $sid ?>-<?= date('Y') ?></div>
        </div>
        <span class="kpi-pill <?= ($signoffStale || !$signoff?->getOwnerSignedAt()) ? 'amber' : 'green' ?>">
            <?= $signoffStale ? 'Outdated — Re-sign Required' : ($signoff?->getAdminSignedAt() ? 'Fully Verified' : ($signoff?->getOwnerSignedAt() ? 'Owner Signed' : 'Pending Sign-Off')) ?>
        </span>
    </div>
    <table style="width:100%;border-collapse:collapse;font-size:0.84rem;">
        <thead>
            <tr style="background:var(--bg-subtle);text-align:left;font-size:0.73rem;text-transform:uppercase;color:var(--ink-muted);">
                <th style="padding:10px 18px;">Line Item / Account</th>
                <th style="padding:10px 12px;">Allocated / Budget</th>
                <th style="padding:10px 12px;">Actual / Committed</th>
                <th style="padding:10px 18px;">Audit Remarks</th>
            </tr>
        </thead>
        <tbody>
            <tr style="border-top:1px solid var(--border-subtle);">
                <td style="padding:11px 18px;"><strong>Total Verified Cash Inflow</strong></td>
                <td style="padding:11px 12px;" class="mono">-</td>
                <td style="padding:11px 12px;color:var(--sem-success);font-weight:700;" class="mono">RM <?= $e(number_format($cashRevenue, 2)) ?></td>
                <td style="padding:11px 18px;" class="muted">Sponsorship tranches + ticket settlements</td>
            </tr>
            <tr style="border-top:1px solid var(--border-subtle);">
                <td style="padding:11px 18px;"><strong>Total Actual Cash Outflow (Settled Ledger)</strong></td>
                <td style="padding:11px 12px;" class="mono">RM <?= $e(number_format($allocatedTotal, 2)) ?></td>
                <td style="padding:11px 12px;color:var(--brand-primary);font-weight:700;" class="mono">RM <?= $e(number_format($cashOutflow, 2)) ?></td>
                <td style="padding:11px 18px;" class="muted">Reimbursed claims &amp; direct outflows</td>
            </tr>
            <tr style="border-top:1px solid var(--border-subtle);">
                <td style="padding:11px 18px;"><strong>Total Committed Expense (Outflow + Approved Unpaid)</strong></td>
                <td style="padding:11px 12px;" class="mono">-</td>
                <td style="padding:11px 12px;font-weight:700;" class="mono">RM <?= $e(number_format($committedTotal, 2)) ?></td>
                <td style="padding:11px 18px;" class="muted">Includes RM <?= $e(number_format($approvedUnpaid, 2)) ?> approved unpaid</td>
            </tr>
            <tr style="border-top:1px solid var(--border-subtle);background:#ECFDF5;">
                <td style="padding:12px 18px;"><strong>Net Cash Surplus / (Deficit)</strong></td>
                <td style="padding:12px 12px;" class="mono">-</td>
                <td style="padding:12px 12px;font-weight:800;color:#047857;" class="mono">RM <?= $e(number_format($netSurplus, 2)) ?></td>
                <td style="padding:12px 18px;color:#065F46;font-weight:600;">Committed Surplus after Approved Unpaid: RM <?= $e(number_format($committedSurplus, 2)) ?></td>
            </tr>
        </tbody>
    </table>
</div>

<!-- Per-Event Reconciliation Matrix (Image 7) -->
<div class="card" style="padding:0;overflow:hidden;margin-bottom:20px;">
    <div style="padding:14px 18px;border-bottom:1px solid var(--border-subtle);display:flex;justify-content:space-between;align-items:center;">
        <strong style="font-size:0.96rem;">Per-Event Reconciliation Matrix</strong>
        <span class="muted" style="font-size:0.77rem;">Use event scope dropdown above to inspect single-event P&amp;L</span>
    </div>
    <div style="overflow-x:auto;">
        <table style="width:100%;border-collapse:collapse;font-size:0.84rem;">
            <thead>
                <tr style="background:var(--bg-subtle);text-align:left;font-size:0.72rem;text-transform:uppercase;color:var(--ink-muted);">
                    <th style="padding:10px 18px;">Event</th>
                    <th style="padding:10px 12px;">Allocated</th>
                    <th style="padding:10px 12px;">M4 Ticket Rev</th>
                    <th style="padding:10px 12px;">Cash Outflow</th>
                    <th style="padding:10px 12px;">Approved Unpaid</th>
                    <th style="padding:10px 18px;">Committed Total</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($matrix as $row): ?>
                    <tr style="border-top:1px solid var(--border-subtle);">
                        <td style="padding:11px 18px;">
                            <strong><?= $e($row['eventTitle']) ?></strong>
                            <div class="mono muted" style="font-size:0.72rem;">BUD-<?= $e($row['budgetId']) ?></div>
                        </td>
                        <td style="padding:11px 12px;" class="mono">RM <?= $e($row['ceiling']) ?></td>
                        <td style="padding:11px 12px;color:var(--sem-success);" class="mono">RM <?= $e($row['ticketRev']) ?></td>
                        <td style="padding:11px 12px;" class="mono">RM <?= $e($row['settledOut']) ?></td>
                        <td style="padding:11px 12px;color:#B45309;" class="mono">RM <?= $e($row['unpaidAppr']) ?></td>
                        <td style="padding:11px 18px;font-weight:700;" class="mono">RM <?= $e($row['committed']) ?></td>
                    </tr>
                <?php endforeach; ?>
                <?php if ($matrix === []): ?>
                    <tr><td colspan="6" style="padding:24px;text-align:center;color:var(--ink-muted);">No event budgets to reconcile yet.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- 2-Stage Reconciliation Sign-Off -->
<div class="card">
    <h3 style="margin:0 0 6px;font-size:1rem;">2-Stage Reconciliation Sign-Off</h3>
    <?php if ($signoffStale): ?>
        <p style="color:#B45309;font-size:0.82rem;font-weight:600;margin:0 0 8px;">
            Report figures changed since the last Society Owner sign-off. A fresh Stage 1 and Stage 2 sign-off is required for this snapshot.
        </p>
    <?php endif; ?>
    <p class="muted" style="font-size:0.82rem;margin:0 0 12px;">
        Stage 1 (Society Owner): <strong><?= ($signoff?->getOwnerSignedAt() && !$signoffStale) ? 'Signed ' . $e($signoff->getOwnerSignedAt()->format('Y-m-d H:i')) : 'Pending' ?></strong>
        &nbsp;·&nbsp;
        Stage 2 (Admin): <strong><?= ($signoff?->getAdminSignedAt() && !$signoffStale) ? 'Verified ' . $e($signoff->getAdminSignedAt()->format('Y-m-d H:i')) : 'Pending' ?></strong>
    </p>
    <div style="display:flex;gap:10px;flex-wrap:wrap;align-items:center;">
        <?php if ($isOwner): ?>
            <form action="/manage/<?= $sid ?>/treasury/signoff" method="POST">
                <input type="hidden" name="_csrf" value="<?= $e($csrf()) ?>">
                <input type="hidden" name="stage" value="owner">
                <button class="btn btn-primary btn-sm">1. Society Owner Sign-Off</button>
            </form>
        <?php else: ?>
            <span class="owner-lock">🔒 Stage 1 requires Society Owner</span>
        <?php endif; ?>
        <form action="/manage/<?= $sid ?>/treasury/signoff" method="POST">
            <input type="hidden" name="_csrf" value="<?= $e($csrf()) ?>">
            <input type="hidden" name="stage" value="admin">
            <button class="btn btn-outline btn-sm">2. Admin Verification Sign-Off</button>
        </form>
    </div>
</div>
