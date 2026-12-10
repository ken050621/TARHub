<?php
/** @var string $inflows */
/** @var string $outflows */
/** @var string $allocated */
/** @var string $cap */
$inVal = max(0.0, (float) $inflows);
$outVal = max(0.0, (float) $outflows);
$maxBar = max(1.0, $inVal, $outVal);
$inH = (int) round(($inVal / $maxBar) * 90);
$outH = (int) round(($outVal / $maxBar) * 90);

$capVal = max(1.0, (float) $cap);
$utilPct = min(100.0, round(((float) $allocated / $capVal) * 100, 1));
$circ = 2 * M_PI * 42;
$dash = round(($utilPct / 100) * $circ, 2);
?>
<div class="grid-2" style="margin-bottom:24px;">
    <div class="card">
        <h3>Cashflow Overview (Settled Ledger)</h3>
        <svg viewBox="0 0 260 130" style="width:100%;max-height:140px;" role="img" aria-label="Cashflow bar chart">
            <rect x="45" y="<?= 105 - $inH ?>" width="55" height="<?= $inH ?>" rx="6" fill="var(--sem-success)" />
            <text x="72" y="122" text-anchor="middle" font-size="11" fill="var(--ink-muted)">Inflows</text>
            <rect x="155" y="<?= 105 - $outH ?>" width="55" height="<?= $outH ?>" rx="6" fill="var(--brand-primary)" />
            <text x="182" y="122" text-anchor="middle" font-size="11" fill="var(--ink-muted)">Outflows</text>
        </svg>
    </div>
    <div class="card" style="display:flex;align-items:center;gap:20px;">
        <svg viewBox="0 0 110 110" width="110" height="110" role="img" aria-label="Semester pool utilization">
            <circle cx="55" cy="55" r="42" fill="none" stroke="var(--bg-subtle)" stroke-width="12" />
            <circle cx="55" cy="55" r="42" fill="none" stroke="var(--brand-accent)" stroke-width="12"
                    stroke-dasharray="<?= $dash ?> <?= round($circ, 2) ?>" transform="rotate(-90 55 55)" />
            <text x="55" y="60" text-anchor="middle" font-size="15" font-weight="700" fill="var(--ink)"><?= $utilPct ?>%</text>
        </svg>
        <div>
            <h3>Semester Pool Utilization</h3>
            <p class="mono muted" style="font-size:0.86rem;">
                Allocated: RM <?= htmlspecialchars($allocated) ?><br>
                Pool Cap: RM <?= htmlspecialchars($cap) ?>
            </p>
        </div>
    </div>
</div>
