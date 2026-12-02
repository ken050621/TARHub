<?php
/**
 * Module 5 Page 1 View: Treasury Dashboard
 *
 * Connects directly to live MySQL balances, sponsorship inflows, pending claims,
 * monthly cashflow ledger bars, budget utilization donut, and active events.
 *
 * @author Lee Kai Sheng
 */
declare(strict_types=1);

use Core\Money;

if (!defined('TARHUB_ROOT')) {
    http_response_code(403);
    exit('Direct access forbidden.');
}

$baseUrl = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '')), '/');
$assetBase = ($baseUrl === '' || $baseUrl === '/') ? '' : $baseUrl;

$termDisplay = $account !== null ? $account->getAcademicTerm() : 'Current Term';
$bankBal = Money::formatMyr((string) ($cashBreakdown['bank'] ?? '0.00'));
$pettyBal = Money::formatMyr((string) ($cashBreakdown['petty_cash'] ?? '0.00'));

$allocFloat = (float) ($totalAllocated ?? '0');
$commitFloat = (float) ($totalCommitted ?? '0');
$pendFloat = (float) ($pendingClaimsTotal ?? '0');
$commitPct = $allocFloat > 0 ? round(($commitFloat / $allocFloat) * 100.0, 1) : 0.0;

// SVG donut math (radius 68 => circumference ~427.26)
$circ = 427.26;
$commitDash = $allocFloat > 0 ? round(($commitFloat / $allocFloat) * $circ, 1) : 0.0;
$pendDash = $allocFloat > 0 ? round(($pendFloat / $allocFloat) * $circ, 1) : 0.0;
if ($commitDash + $pendDash > $circ) {
    $pendDash = max(0.0, $circ - $commitDash);
}

$maxFlow = 1000.0;
foreach ($monthlyCashflow as $m) {
    $maxFlow = max($maxFlow, (float) $m['inflow'], (float) $m['outflow']);
}
$chartHeight = 165.0;
$yTop = 35.0;
$yBase = 200.0;

$stripGradients = [
    'linear-gradient(90deg,var(--th-teal),#00a6be)',
    'linear-gradient(90deg,var(--th-coral),#ff8577)',
    'linear-gradient(90deg,var(--th-indigo),#24598a)',
    'linear-gradient(90deg,#059669,#34d399)',
];
?>

<div class="th-page-header">
  <div>
    <div class="th-kicker">Treasury Dashboard · <?php echo $e($termDisplay); ?></div>
    <h1 class="th-page-title">Society Financial Overview</h1>
    <p class="text-muted mb-0 small">Live TARUMT treasury cash position, event budget commitments, incoming sponsorships, and claim reviews.</p>
  </div>
  <div class="d-flex flex-wrap gap-2">
    <a href="<?php echo $e($assetBase); ?>/reports" class="btn btn-th-outline">
      <i class="bi bi-file-earmark-spreadsheet me-1"></i>View P&amp;L Report
    </a>
    <a href="<?php echo $e($assetBase); ?>/claims" class="btn btn-th-coral">
      <i class="bi bi-check2-circle me-1"></i>Review <?php echo (int) $pendingClaimsCount; ?> Pending Claims
    </a>
  </div>
</div>

<div class="row g-3 mb-4">
  <div class="col-12 col-sm-6 col-xl-3">
    <div class="th-card th-card-hover th-kpi-card">
      <div class="d-flex justify-content-between align-items-start">
        <div>
          <div class="th-kpi-label">Current Society Balance</div>
          <div class="th-kpi-value th-num"><?php echo $e(Money::formatMyr((string) $currentBalance)); ?></div>
        </div>
        <span class="th-kpi-icon teal"><i class="bi bi-wallet2"></i></span>
      </div>
      <div class="d-flex align-items-center justify-content-between mt-2 pt-2 border-top">
        <span class="th-kpi-meta">Bank <?php echo $e($bankBal); ?> · Cash <?php echo $e($pettyBal); ?></span>
        <span class="th-badge success">Live Ledger</span>
      </div>
    </div>
  </div>

  <div class="col-12 col-sm-6 col-xl-3">
    <div class="th-card th-card-hover th-kpi-card">
      <div class="d-flex justify-content-between align-items-start">
        <div>
          <div class="th-kpi-label">Allocated Event Budgets</div>
          <div class="th-kpi-value th-num"><?php echo $e(Money::formatMyr((string) $totalAllocated)); ?></div>
        </div>
        <span class="th-kpi-icon indigo"><i class="bi bi-pie-chart"></i></span>
      </div>
      <div class="mt-2">
        <div class="d-flex justify-content-between small mb-1" style="font-size:0.75rem">
          <span class="text-muted">Committed: <?php echo $e(Money::formatMyr((string) $totalCommitted)); ?></span>
          <strong class="th-num text-dark"><?php echo $e(number_format($commitPct, 1)); ?>%</strong>
        </div>
        <div class="th-progress">
          <div class="th-progress-bar teal" style="width: <?php echo min(100.0, $commitPct); ?>%"></div>
        </div>
      </div>
    </div>
  </div>

  <div class="col-12 col-sm-6 col-xl-3">
    <div class="th-card th-card-hover th-kpi-card">
      <div class="d-flex justify-content-between align-items-start">
        <div>
          <div class="th-kpi-label">Cash Sponsorships</div>
          <div class="th-kpi-value th-num"><?php echo $e(Money::formatMyr((string) $sponsorshipSummary['cash_pledged'])); ?></div>
        </div>
        <span class="th-kpi-icon green"><i class="bi bi-award"></i></span>
      </div>
      <div class="d-flex align-items-center justify-content-between mt-2 pt-2 border-top">
        <span class="th-kpi-meta th-num"><?php echo $e(Money::formatMyr((string) $sponsorshipSummary['cash_collected'])); ?> paid · <?php echo $e(Money::formatMyr((string) $sponsorshipSummary['cash_due'])); ?> due</span>
        <span class="th-badge teal"><?php echo (int) $sponsorshipSummary['paid_pct']; ?>% Paid</span>
      </div>
    </div>
  </div>

  <div class="col-12 col-sm-6 col-xl-3">
    <div class="th-card th-card-hover th-kpi-card" style="border-left: 4px solid var(--th-coral);">
      <div class="d-flex justify-content-between align-items-start">
        <div>
          <div class="th-kpi-label">Pending Expense Claims</div>
          <div class="th-kpi-value th-num"><?php echo $e(Money::formatMyr((string) $pendingClaimsTotal)); ?></div>
        </div>
        <span class="th-kpi-icon coral"><i class="bi bi-receipt"></i></span>
      </div>
      <div class="d-flex align-items-center justify-content-between mt-2 pt-2 border-top">
        <span class="th-kpi-meta"><?php echo (int) $pendingClaimsCount; ?> claims awaiting review</span>
        <a href="<?php echo $e($assetBase); ?>/claims" class="small fw-semibold text-decoration-none" style="color:var(--th-coral)">Inspect <i class="bi bi-arrow-right"></i></a>
      </div>
    </div>
  </div>
</div>

<div class="row g-3 mb-4">
  <div class="col-12 col-lg-8">
    <div class="th-card p-3 p-md-4 h-100">
      <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <div>
          <div class="th-kicker">Semester Cashflow Ledger</div>
          <h2 class="h5 fw-bold mb-0">Monthly Inflows vs. Cash Outflows</h2>
        </div>
        <div class="d-flex align-items-center gap-3 small">
          <span class="d-inline-flex align-items-center gap-1"><span class="rounded-1 d-inline-block" style="width:10px;height:10px;background:var(--th-teal)"></span>Inflows</span>
          <span class="d-inline-flex align-items-center gap-1"><span class="rounded-1 d-inline-block" style="width:10px;height:10px;background:var(--th-coral)"></span>Cash Outflows</span>
        </div>
      </div>

      <div class="th-chart-box">
        <div class="th-chart-tooltip" role="tooltip"></div>
        <?php if ($monthlyCashflow === []): ?>
          <div class="p-4 text-center text-muted small">No treasury transactions recorded for this period yet.</div>
        <?php else: ?>
          <?php
            $countM = count($monthlyCashflow);
            $step = $countM > 1 ? 480.0 / max(1, $countM) : 120.0;
          ?>
          <svg viewBox="0 0 640 240" class="w-100" style="height:auto;max-height:245px" aria-label="Monthly cashflow chart">
            <g stroke="#e5e8ee" stroke-dasharray="4 4" stroke-width="1">
              <line x1="60" y1="35" x2="620" y2="35" />
              <line x1="60" y1="90" x2="620" y2="90" />
              <line x1="60" y1="145" x2="620" y2="145" />
              <line x1="60" y1="200" x2="620" y2="200" stroke-dasharray="0" stroke="#d4dae4" />
            </g>
            <g fill="#656e7b" font-size="11" font-family="Inter, sans-serif">
              <text x="6" y="39">RM <?php echo $e(number_format($maxFlow / 1000, 1)); ?>k</text>
              <text x="6" y="94">RM <?php echo $e(number_format($maxFlow * 0.66 / 1000, 1)); ?>k</text>
              <text x="6" y="149">RM <?php echo $e(number_format($maxFlow * 0.33 / 1000, 1)); ?>k</text>
              <text x="20" y="204">0</text>
            </g>
            <?php foreach ($monthlyCashflow as $idx => $m): ?>
              <?php
                $cx = 110.0 + ($idx * max(95.0, min(140.0, $step)));
                $hIn = round(((float) $m['inflow'] / $maxFlow) * $chartHeight, 1);
                $hOut = round(((float) $m['outflow'] / $maxFlow) * $chartHeight, 1);
                $yIn = $yBase - max(2.0, $hIn);
                $yOut = $yBase - max(2.0, $hOut);
              ?>
              <rect x="<?php echo $cx; ?>" y="<?php echo $yIn; ?>" width="26" height="<?php echo max(2.0, $hIn); ?>" rx="6" fill="#00798a" data-chart-tip="<?php echo $e($m['month_label'] . ' Inflow: ' . Money::formatMyr($m['inflow'])); ?>" />
              <rect x="<?php echo $cx + 30; ?>" y="<?php echo $yOut; ?>" width="26" height="<?php echo max(2.0, $hOut); ?>" rx="6" fill="#f65858" data-chart-tip="<?php echo $e($m['month_label'] . ' Outflow: ' . Money::formatMyr($m['outflow'])); ?>" />
              <text x="<?php echo $cx + 28; ?>" y="222" text-anchor="middle" fill="#1f242d" font-size="12" font-weight="600"><?php echo $e($m['month_label']); ?></text>
            <?php endforeach; ?>
          </svg>
        <?php endif; ?>
      </div>
    </div>
  </div>

  <div class="col-12 col-lg-4">
    <div class="th-card p-3 p-md-4 h-100 d-flex flex-column justify-content-between">
      <div>
        <div class="th-kicker">Pool Health</div>
        <h2 class="h5 fw-bold mb-3">Allocated Event Utilization</h2>
      </div>

      <div class="d-flex justify-content-center my-2 th-chart-box">
        <div class="th-chart-tooltip"></div>
        <svg width="176" height="176" viewBox="0 0 180 180" aria-label="Budget utilization donut">
          <circle cx="90" cy="90" r="68" fill="none" stroke="#f1f4f7" stroke-width="20" />
          <circle cx="90" cy="90" r="68" fill="none" stroke="#00798a" stroke-width="20"
                  stroke-dasharray="<?php echo $commitDash . ' ' . $circ; ?>" stroke-linecap="round"
                  transform="rotate(-90 90 90)"
                  data-chart-tip="<?php echo $e('Committed Spend: ' . Money::formatMyr((string) $totalCommitted)); ?>" />
          <circle cx="90" cy="90" r="68" fill="none" stroke="#f65858" stroke-width="20"
                  stroke-dasharray="<?php echo $pendDash . ' ' . $circ; ?>"
                  stroke-dashoffset="<?php echo -1 * $commitDash; ?>" stroke-linecap="round"
                  transform="rotate(-90 90 90)"
                  data-chart-tip="<?php echo $e('Pending Review Claims: ' . Money::formatMyr((string) $pendingClaimsTotal)); ?>" />
          <text x="90" y="84" text-anchor="middle" font-family="Plus Jakarta Sans, sans-serif" font-size="24" font-weight="800" fill="#0f2942"><?php echo $e(number_format($commitPct, 0)); ?>%</text>
          <text x="90" y="105" text-anchor="middle" font-family="Inter, sans-serif" font-size="11" font-weight="600" fill="#656e7b">Committed</text>
        </svg>
      </div>

      <div class="d-flex flex-column gap-2 mt-2 small">
        <div class="d-flex justify-content-between align-items-center">
          <span class="d-inline-flex align-items-center gap-2"><span class="rounded-circle d-inline-block" style="width:9px;height:9px;background:var(--th-teal)"></span>Committed Spend (Approved + Settled)</span>
          <strong class="th-num"><?php echo $e(Money::formatMyr((string) $totalCommitted)); ?></strong>
        </div>
        <div class="d-flex justify-content-between align-items-center">
          <span class="d-inline-flex align-items-center gap-2"><span class="rounded-circle d-inline-block" style="width:9px;height:9px;background:var(--th-coral)"></span>Pending Review Claims</span>
          <strong class="th-num"><?php echo $e(Money::formatMyr((string) $pendingClaimsTotal)); ?></strong>
        </div>
        <div class="d-flex justify-content-between align-items-center">
          <span class="d-inline-flex align-items-center gap-2"><span class="rounded-circle d-inline-block" style="width:9px;height:9px;background:#dce2ea"></span>Remaining Buffer</span>
          <strong class="th-num text-success"><?php echo $e(Money::formatMyr((string) $unspentBuffer)); ?></strong>
        </div>
      </div>
    </div>
  </div>
</div>

<div class="d-flex justify-content-between align-items-center mb-3">
  <div>
    <div class="th-kicker">Event Budget Snapshots</div>
    <h2 class="h5 fw-bold mb-0">Society Events</h2>
  </div>
  <a href="<?php echo $e($assetBase); ?>/budgets" class="small fw-semibold text-decoration-none" style="color:var(--th-teal)">
    All Event Budgets <i class="bi bi-arrow-right"></i>
  </a>
</div>

<div class="row g-3 mb-4">
  <?php foreach ($budgetCards as $idx => $card): ?>
    <?php
      /** @var \App\Entities\EventBudget $b */
      $b = $card['budget'];
      $pct = (float) $card['pct'];
      $status = $b->getAllocationStatus();
      $badgeClass = $status === 'completed' ? 'neutral' : ($pct >= 75.0 ? 'warning' : 'teal');
      $badgeText = $status === 'completed' ? 'Completed' : ($pct >= 75.0 ? 'Near Limit' : 'On Track');
      $stripBg = $stripGradients[$idx % count($stripGradients)];
      $words = preg_split('/\s+/', trim($b->getCoordinatorNameSnapshot())) ?: [];
      $coordInitials = strtoupper(substr($words[0] ?? 'E', 0, 1) . substr($words[1] ?? '', 0, 1));
    ?>
    <div class="col-12 col-md-6 col-xl-4" data-filter-item>
      <div class="th-card th-card-hover overflow-hidden h-100">
        <div class="th-event-strip" style="background:<?php echo $e($stripBg); ?>"></div>
        <div class="p-3 p-md-4">
          <div class="d-flex justify-content-between align-items-center mb-2">
            <span class="th-kicker"><?php echo $e(($b->getEventDateSnapshot() ?? 'TBA') . ' · ' . $b->getBudgetCode()); ?></span>
            <span class="th-badge <?php echo $e($badgeClass); ?>"><?php echo $e($badgeText); ?></span>
          </div>
          <h3 class="h6 fw-bold mb-1"><?php echo $e($b->getEventTitleSnapshot()); ?></h3>
          <p class="small text-muted mb-3"><?php echo $e($b->getVenueSnapshot() ?? 'TARUMT Campus'); ?></p>
          <div class="d-flex justify-content-between small mb-1">
            <span class="text-muted">Committed <strong class="text-dark th-num"><?php echo $e(Money::formatMyr((string) $card['committed'])); ?></strong> / <?php echo $e(Money::formatMyr($b->getAllocatedAmount())); ?></span>
            <strong class="th-num"><?php echo $e(number_format($pct, 1)); ?>%</strong>
          </div>
          <div class="th-progress mb-3"><div class="th-progress-bar <?php echo $pct >= 75.0 ? 'amber' : 'teal'; ?>" style="width:<?php echo min(100.0, $pct); ?>%"></div></div>
          <div class="d-flex justify-content-between align-items-center pt-2 border-top">
            <div class="d-flex align-items-center gap-2">
              <span class="th-avatar th-avatar-sm" style="background:var(--th-indigo)"><?php echo $e($coordInitials); ?></span>
              <span class="small text-muted">Lead: <?php echo $e($b->getCoordinatorNameSnapshot()); ?></span>
            </div>
            <span class="small fw-bold th-num text-success"><?php echo $e(Money::formatMyr((string) $card['remaining'])); ?> left</span>
          </div>
        </div>
      </div>
    </div>
  <?php endforeach; ?>
</div>

<div class="th-card overflow-hidden">
  <div class="p-3 p-md-4 pb-2 d-flex flex-wrap justify-content-between align-items-center gap-2">
    <div>
      <div class="th-kicker">Recent Ledger Activity</div>
      <h2 class="h5 fw-bold mb-0">Latest Claims &amp; Treasury Transactions</h2>
    </div>
    <a href="<?php echo $e($assetBase); ?>/claims" class="btn btn-sm btn-th-outline">Open Claim Queue</a>
  </div>
  <div class="th-table-wrap">
    <table class="table th-table">
      <thead>
        <tr>
          <th>Ref ID</th>
          <th>Description &amp; Event</th>
          <th>Member / Partner</th>
          <th>Type</th>
          <th class="text-end">Amount (RM)</th>
          <th>Status</th>
          <th class="text-end">Action</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($recentMovements as $mv): ?>
          <tr data-filter-item>
            <td class="fw-semibold th-num"><?php echo $e((string) $mv['ref_id']); ?></td>
            <td>
              <div class="fw-semibold"><?php echo $e((string) $mv['title']); ?></div>
              <div class="small text-muted"><?php echo $e((string) $mv['event_title']); ?></div>
            </td>
            <td><?php echo $e((string) $mv['party']); ?></td>
            <td><span class="th-badge <?php echo $e((string) $mv['type_badge']); ?>"><?php echo $e((string) $mv['type_label']); ?></span></td>
            <td class="text-end fw-bold th-num <?php echo $mv['is_inflow'] ? 'text-success' : 'text-danger'; ?>">
              <?php echo $mv['is_inflow'] ? '+ ' : '- '; ?><?php echo $e(number_format((float) $mv['amount'], 2)); ?>
            </td>
            <td><span class="th-badge neutral"><?php echo $e(ucwords(str_replace('_', ' ', (string) $mv['status']))); ?></span></td>
            <td class="text-end"><a href="<?php echo $e($assetBase . $mv['action_url']); ?>" class="btn btn-sm btn-th-outline"><?php echo $e((string) $mv['action_text']); ?></a></td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>
