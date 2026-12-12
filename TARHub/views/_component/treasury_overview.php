<?php
/**
 * Treasury Tab 1: Overview (Society Financial Overview — Image 2).
 * @var callable(mixed): string $e
 * @var callable(): string $csrf
 * @var \App\Entity\Auth\Society $society
 * @var array<string, mixed> $metrics
 * @var list<array<string, mixed>> $publishedEvents
 * @var list<\App\Entity\Treasury\EventBudget> $budgets
 * @var list<\App\Entity\Treasury\Sponsorship> $sponsorships
 * @var list<\App\Entity\Treasury\ExpenseClaim> $claims
 */
$sid = (int) $society->getId();
$allocatedTotal = (float) ($metrics['pool']['allocatedTotal'] ?? 0);
$poolCap = max(1.0, (float) ($metrics['pool']['semesterPoolCap'] ?? 1));
$committedTotal = 0.0;
$pendingAmt = 0.0;
$pendingCount = 0;
foreach ($claims as $cl) {
    $st = $cl->getStatus();
    if (in_array($st, ['submitted', 'amendment_requested'], true)) {
        $pendingCount++;
        $pendingAmt += (float) $cl->getAmount();
    }
    if (in_array($st, ['approved', 'reimbursed'], true)) {
        $committedTotal += (float) $cl->getAmount();
    }
}
$cashPledged = 0.0;
$cashReceived = 0.0;
foreach ($sponsorships as $sp) {
    if ($sp->getSponsorshipType() === 'cash') {
        $cashPledged += (float) $sp->getPledgedAmount();
        $cashReceived += (float) $sp->getReceivedAmount();
    }
}
$cashDue = max(0.0, $cashPledged - $cashReceived);
$cashPaidPct = $cashPledged > 0 ? (int) round(($cashReceived / $cashPledged) * 100) : 0;
$commitPct = $allocatedTotal > 0 ? min(100.0, round(($committedTotal / $allocatedTotal) * 100, 1)) : 0.0;
$remainingBuf = max(0.0, $allocatedTotal - $committedTotal - $pendingAmt);
$circ = 2 * M_PI * 42;
$commitDash = round(($commitPct / 100) * $circ, 2);
$pendingPct = $allocatedTotal > 0 ? min(100.0 - $commitPct, round(($pendingAmt / $allocatedTotal) * 100, 1)) : 0.0;
$pendingDash = round(($pendingPct / 100) * $circ, 2);

// Group ledger inflows/outflows by month (up to 4 latest months)
$monthly = [];
foreach ($metrics['allLedger'] ?? $metrics['recentLedger'] ?? [] as $tx) {
    $ym = $tx->getCreatedAt()->format('M Y');
    $monthly[$ym] ??= ['in' => 0.0, 'out' => 0.0];
    if ($tx->getDirection() === 'inflow') {
        $monthly[$ym]['in'] += (float) $tx->getAmount();
    } else {
        $monthly[$ym]['out'] += (float) $tx->getAmount();
    }
}
if ($monthly === []) {
    $monthly[date('M Y')] = ['in' => (float) $metrics['totalInflows'], 'out' => (float) $metrics['totalOutflows']];
}
$monthly = array_slice($monthly, -4, 4, true);
$maxBar = 1.0;
foreach ($monthly as $m) {
    $maxBar = max($maxBar, $m['in'], $m['out']);
}
?>
<div class="portal-header">
    <div>
        <div class="portal-eyebrow">Treasury Dashboard · FY 2026/2027</div>
        <h1>Society Financial Overview</h1>
        <p>Live BCMath treasury cash position, event budget commitments, incoming sponsorships, and claim reviews.</p>
    </div>
    <div class="portal-actions">
        <a href="/manage/<?= $sid ?>/treasury?tab=reconciliation" class="btn btn-outline btn-sm">View P&amp;L Report</a>
        <a href="/manage/<?= $sid ?>/treasury?tab=claims" class="btn btn-primary btn-sm">
            Review <?= $pendingCount ?> Pending Claim<?= $pendingCount === 1 ? '' : 's' ?>
        </a>
    </div>
</div>

<div class="portal-kpi-grid">
    <div class="kpi-card">
        <div class="kpi-top">
            <span class="kpi-label">Current Society Balance</span>
            <span class="kpi-icon"><svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="2" y="5" width="20" height="14" rx="2"/><line x1="2" y1="10" x2="22" y2="10"/></svg></span>
        </div>
        <div class="kpi-value">RM <?= $e(number_format((float) $metrics['liveBalance'], 2)) ?></div>
        <div class="kpi-sub">
            <span class="mono">Bank RM <?= $e($metrics['bankBalance']) ?> · Petty RM <?= $e($metrics['pettyBalance']) ?></span>
            <span class="kpi-pill green">Live Ledger</span>
        </div>
    </div>

    <div class="kpi-card">
        <div class="kpi-top">
            <span class="kpi-label">Allocated Event Budgets</span>
            <span class="kpi-icon"><svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21.21 15.89A10 10 0 1 1 8 2.83"/><path d="M22 12A10 10 0 0 0 12 2v10z"/></svg></span>
        </div>
        <div class="kpi-value">RM <?= $e(number_format($allocatedTotal, 2)) ?></div>
        <div class="kpi-sub">
            <span class="mono">Committed: RM <?= $e(number_format($committedTotal, 2)) ?></span>
            <strong class="mono"><?= $commitPct ?>%</strong>
        </div>
        <div class="p-bar"><span style="width:<?= $commitPct ?>%;background:var(--brand-accent);"></span></div>
    </div>

    <div class="kpi-card">
        <div class="kpi-top">
            <span class="kpi-label">Cash Sponsorships</span>
            <span class="kpi-icon"><svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="8" r="6"/><path d="M15.477 12.89 17 22l-5-3-5 3 1.523-9.11"/></svg></span>
        </div>
        <div class="kpi-value">RM <?= $e(number_format($cashPledged, 2)) ?></div>
        <div class="kpi-sub">
            <span class="mono">RM <?= $e(number_format($cashReceived, 2)) ?> paid · RM <?= $e(number_format($cashDue, 2)) ?> due</span>
            <span class="kpi-pill blue"><?= $cashPaidPct ?>% Paid</span>
        </div>
    </div>

    <div class="kpi-card <?= $pendingCount > 0 ? 'kpi-alert' : '' ?>">
        <div class="kpi-top">
            <span class="kpi-label">Pending Expense Claims</span>
            <span class="kpi-icon" style="background:var(--brand-primary-tint);color:var(--brand-primary);">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/></svg>
            </span>
        </div>
        <div class="kpi-value">RM <?= $e(number_format($pendingAmt, 2)) ?></div>
        <div class="kpi-sub">
            <span><?= $pendingCount ?> claim<?= $pendingCount === 1 ? '' : 's' ?> awaiting review</span>
            <a href="/manage/<?= $sid ?>/treasury?tab=claims" style="color:var(--brand-primary);font-weight:700;">Inspect →</a>
        </div>
    </div>
</div>

<div class="portal-charts-row">
    <div class="card">
        <div style="display:flex;justify-content:space-between;align-items:flex-start;margin-bottom:12px;">
            <div>
                <div class="portal-eyebrow">Semester Cashflow Ledger</div>
                <h2 style="margin:2px 0 0;font-size:1.05rem;">Monthly Inflows vs. Cash Outflows</h2>
            </div>
            <div style="display:flex;gap:12px;font-size:0.78rem;color:var(--ink-muted);">
                <span><span style="display:inline-block;width:8px;height:8px;border-radius:50%;background:var(--brand-accent);margin-right:4px;"></span>Inflows</span>
                <span><span style="display:inline-block;width:8px;height:8px;border-radius:50%;background:var(--brand-primary);margin-right:4px;"></span>Cash Outflows</span>
            </div>
        </div>
        <svg viewBox="0 0 380 155" style="width:100%;max-height:175px;" role="img" aria-label="Monthly Inflows vs Cash Outflows">
            <line x1="36" y1="20" x2="368" y2="20" stroke="var(--border-subtle)" stroke-dasharray="3 3"/>
            <line x1="36" y1="72" x2="368" y2="72" stroke="var(--border-subtle)" stroke-dasharray="3 3"/>
            <line x1="36" y1="125" x2="368" y2="125" stroke="var(--border-rule)"/>
            <text x="30" y="24" text-anchor="end" font-size="9" fill="var(--ink-faint)">RM <?= number_format($maxBar / 1000, 1) ?>k</text>
            <text x="30" y="76" text-anchor="end" font-size="9" fill="var(--ink-faint)">RM <?= number_format($maxBar / 2000, 1) ?>k</text>
            <text x="30" y="128" text-anchor="end" font-size="9" fill="var(--ink-faint)">0</text>
            <?php
            $colW = 320 / max(1, count($monthly));
            $idx = 0;
            foreach ($monthly as $label => $vals):
                $cx = 46 + ($idx * $colW) + ($colW / 2);
                $inH = max(3, (int) round(($vals['in'] / $maxBar) * 100));
                $outH = max(3, (int) round(($vals['out'] / $maxBar) * 100));
                $idx++;
            ?>
                <rect x="<?= round($cx - 24) ?>" y="<?= 125 - $inH ?>" width="20" height="<?= $inH ?>" rx="5" fill="var(--brand-accent)"/>
                <rect x="<?= round($cx + 2) ?>" y="<?= 125 - $outH ?>" width="20" height="<?= $outH ?>" rx="5" fill="var(--brand-primary)"/>
                <text x="<?= round($cx) ?>" y="143" text-anchor="middle" font-size="10" fill="var(--ink-muted)"><?= $e($label) ?></text>
            <?php endforeach; ?>
        </svg>
    </div>

    <div class="card">
        <div class="portal-eyebrow">Pool Health</div>
        <h2 style="margin:2px 0 12px;font-size:1.05rem;">Allocated Event Utilization</h2>
        <div style="display:flex;justify-content:center;margin-bottom:14px;">
            <svg viewBox="0 0 110 110" width="124" height="124" role="img" aria-label="Allocated event utilization">
                <circle cx="55" cy="55" r="42" fill="none" stroke="var(--bg-subtle)" stroke-width="11"/>
                <circle cx="55" cy="55" r="42" fill="none" stroke="var(--brand-accent)" stroke-width="11"
                        stroke-dasharray="<?= $commitDash ?> <?= round($circ, 2) ?>" transform="rotate(-90 55 55)"/>
                <circle cx="55" cy="55" r="42" fill="none" stroke="var(--brand-primary)" stroke-width="11"
                        stroke-dasharray="<?= $pendingDash ?> <?= round($circ, 2) ?>"
                        stroke-dashoffset="-<?= $commitDash ?>" transform="rotate(-90 55 55)"/>
                <text x="55" y="53" text-anchor="middle" font-size="16" font-weight="800" fill="var(--ink)"><?= (int) round($commitPct) ?>%</text>
                <text x="55" y="67" text-anchor="middle" font-size="8.5" fill="var(--ink-muted)">Committed</text>
            </svg>
        </div>
        <div style="display:flex;flex-direction:column;gap:7px;font-size:0.8rem;">
            <div style="display:flex;justify-content:space-between;">
                <span><span style="color:var(--brand-accent);">●</span> Committed Spend</span>
                <strong class="mono">RM <?= $e(number_format($committedTotal, 2)) ?></strong>
            </div>
            <div style="display:flex;justify-content:space-between;">
                <span><span style="color:var(--brand-primary);">●</span> Pending Review Claims</span>
                <strong class="mono">RM <?= $e(number_format($pendingAmt, 2)) ?></strong>
            </div>
            <div style="display:flex;justify-content:space-between;">
                <span><span style="color:var(--sem-success);">●</span> Remaining Buffer</span>
                <strong class="mono" style="color:var(--sem-success);">RM <?= $e(number_format($remainingBuf, 2)) ?></strong>
            </div>
        </div>
    </div>
</div>

<div style="display:flex;justify-content:space-between;align-items:flex-end;margin-bottom:12px;">
    <div>
        <div class="portal-eyebrow">Event Budget Snapshots</div>
        <h2 style="margin:2px 0 0;font-size:1.1rem;">Society Events</h2>
    </div>
    <a href="/manage/<?= $sid ?>/treasury?tab=budgets" style="font-size:0.84rem;font-weight:700;color:var(--brand-accent);">All Event Budgets →</a>
</div>

<div class="grid-3" style="margin-bottom:22px;">
    <?php foreach (array_slice($metrics['perEventMatrix'] ?? [], 0, 3) as $row):
        $ceil = max(1.0, (float) $row['ceiling']);
        $comm = (float) $row['committed'];
        $pct = min(100.0, round(($comm / $ceil) * 100, 1));
    ?>
        <div class="card" style="border-top:3px solid <?= $pct >= 80 ? 'var(--brand-primary)' : 'var(--brand-accent)' ?>;">
            <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:6px;">
                <span class="mono muted" style="font-size:0.74rem;"><?= $e($row['startDate']) ?> · BUD-<?= $e($row['budgetId']) ?></span>
                <span class="kpi-pill green">On Track</span>
            </div>
            <strong style="display:block;font-size:0.96rem;margin-bottom:2px;"><?= $e($row['eventTitle']) ?></strong>
            <div class="muted" style="font-size:0.78rem;margin-bottom:10px;"><?= $e($row['venueName']) ?></div>
            <div style="display:flex;justify-content:space-between;font-size:0.78rem;">
                <span class="mono">Committed RM <?= $e(number_format($comm, 2)) ?> / RM <?= $e($row['ceiling']) ?></span>
                <strong class="mono"><?= $pct ?>%</strong>
            </div>
            <div class="p-bar"><span style="width:<?= $pct ?>%;background:<?= $pct >= 80 ? 'var(--brand-primary)' : 'var(--brand-accent)' ?>;"></span></div>
        </div>
    <?php endforeach; ?>
    <?php if (($metrics['perEventMatrix'] ?? []) === []): ?>
        <div class="card" style="grid-column:1/-1;text-align:center;color:var(--ink-muted);padding:24px;">
            No event budgets allocated yet. <a href="/manage/<?= $sid ?>/treasury?tab=budgets" style="color:var(--brand-primary);font-weight:700;">Allocate your first event budget →</a>
        </div>
    <?php endif; ?>
</div>

<div class="card">
    <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:12px;">
        <div>
            <div class="portal-eyebrow">Module 4 Ticketing Settlement</div>
            <h3 style="margin:2px 0 0;font-size:0.98rem;">Deposit Ticket Earnings into Bank Ledger</h3>
            <div class="muted" style="font-size:0.8rem;">Live M4 Ticket Earnings: <strong class="mono" style="color:var(--ink);">RM <?= $e($metrics['liveEarnings']) ?></strong></div>
        </div>
        <form action="/manage/<?= $sid ?>/treasury/ticket-settlement" method="POST" style="display:flex;gap:8px;flex-wrap:wrap;align-items:center;">
            <input type="hidden" name="_csrf" value="<?= $e($csrf()) ?>">
            <select name="event_id" class="select" style="width:220px;">
                <?php foreach ($publishedEvents as $ev): ?>
                    <option value="<?= (int) $ev['id'] ?>"><?= $e($ev['title']) ?></option>
                <?php endforeach; ?>
            </select>
            <input name="amount" type="number" step="0.01" min="0.01" class="input mono" style="width:120px;" placeholder="RM Amount" required>
            <button type="submit" class="btn btn-dark btn-sm">Settle to Bank</button>
        </form>
    </div>
</div>
