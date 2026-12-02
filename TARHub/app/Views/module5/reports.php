<?php
/**
 * Module 5 Page 5 View: Financial Reconciliation & Reports
 *
 * Displays consolidated and per-event Profit & Loss ledgers, actual cash
 * outflow vs. approved unpaid claim commitments, explicit Module 4 integration
 * placeholder status, formula-safe CSV export, and 3-role DSA sign-off workflow.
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

$sr = $scopeReport ?? [
    'actual_revenue'          => '0.00',
    'sponsorship_cash'        => '0.00',
    'grant_inflow'            => '0.00',
    'ticket_revenue'          => '0.00',
    'actual_outflow'          => '0.00',
    'direct_vendor_outflow'   => '0.00',
    'reimbursed_outflow'      => '0.00',
    'approved_unpaid_claims'  => '0.00',
    'total_committed_expense' => '0.00',
    'pending_review_claims'   => '0.00',
    'allocated_budget'        => '0.00',
    'net_cash_surplus'        => '0.00',
    'net_committed_surplus'   => '0.00',
    'receipt_pct'             => 100,
    'verified_receipt_claims' => 0,
    'physical_receipt_claims' => 0,
    'demo_receipt_claims'     => 0,
    'non_rejected_claims'     => 0,
    'statement_lines'         => [],
];

$scopeLabel = $selectedBudget !== null
    ? $selectedBudget->getEventTitleSnapshot() . ' (' . $selectedBudget->getBudgetCode() . ')'
    : 'All Semester Events (Consolidated · ' . ($account?->getAcademicTerm() ?? '') . ')';

$revFloat = max(0.0, (float) $sr['actual_revenue']);
$cashOutFloat = max(0.0, (float) $sr['actual_outflow']);
$committedFloat = max(0.0, (float) $sr['total_committed_expense']);
$netFloat = max(0.0, (float) $sr['net_cash_surplus']);
$chartMax = max(100.0, $revFloat, $cashOutFloat, $committedFloat, $netFloat);

$svgBarH = static function (float $val) use ($chartMax): array {
    $h = (int) round(($val / $chartMax) * 145.0);
    $h = max(4, min(145, $h));
    $y = 175 - $h;
    return ['y' => $y, 'h' => $h];
};

$revBar = $svgBarH($revFloat);
$outBar = $svgBarH($cashOutFloat);
$comBar = $svgBarH($committedFloat);
$netBar = $svgBarH($netFloat);

$sponPct = $revFloat > 0 ? round(((float) $sr['sponsorship_cash'] / $revFloat) * 100.0, 1) : 0.0;
$grantPct = $revFloat > 0 ? round(((float) $sr['grant_inflow'] / $revFloat) * 100.0, 1) : 0.0;

$vendorOutPct = $committedFloat > 0 ? round(((float) $sr['direct_vendor_outflow'] / $committedFloat) * 100.0, 1) : 0.0;
$reimbOutPct = $committedFloat > 0 ? round(((float) $sr['reimbursed_outflow'] / $committedFloat) * 100.0, 1) : 0.0;
$unpaidPct = $committedFloat > 0 ? round(((float) $sr['approved_unpaid_claims'] / $committedFloat) * 100.0, 1) : 0.0;

$canSignOff = isset($currentUser) && $currentUser !== null && in_array($currentUser->getRole(), ['treasurer', 'president', 'staff_advisor'], true);
?>

<div class="th-page-header">
  <div>
    <div class="th-kicker">Audit Trail &amp; Event Reconciliation</div>
    <h1 class="th-page-title">Financial Reconciliation &amp; Reports</h1>
    <p class="text-muted mb-0 small">Generate verified Profit &amp; Loss statements, compare actual cash outflows against unpaid commitments, export audit CSVs, and capture DSA sign-offs.</p>
  </div>
  <div class="d-flex flex-wrap gap-2">
    <select id="reconScopeSelect" class="form-select" style="width:auto;min-width:260px" aria-label="Reconciliation Scope">
      <option value="consolidated" <?php echo $selectedScope === 'consolidated' ? 'selected' : ''; ?>>All Semester Events (Consolidated)</option>
      <?php foreach ($budgets as $b): ?>
        <option value="<?php echo (int) $b->getId(); ?>" <?php echo $selectedScope === (string) $b->getId() ? 'selected' : ''; ?>>
          <?php echo $e($b->getEventTitleSnapshot() . ' (' . $b->getBudgetCode() . ')'); ?>
        </option>
      <?php endforeach; ?>
    </select>
    <a id="rpExportCsvBtn" href="<?php echo $e($assetBase . '/reports/export?scope=' . urlencode($selectedScope)); ?>" class="btn btn-th-outline">
      <i class="bi bi-filetype-csv me-1"></i>Export CSV
    </a>
    <button type="button" class="btn btn-th-primary" onclick="window.print()">
      <i class="bi bi-printer me-1"></i>Print / Save PDF
    </button>
  </div>
</div>

<!-- Module 4 Explicit Contract Banner (No Fabricated Ticket Revenue) -->
<div class="th-card p-3 px-4 mb-4 border-start border-4 border-warning">
  <div class="d-flex flex-wrap justify-content-between align-items-center gap-2">
    <div class="small">
      <span class="badge bg-warning text-dark me-2">Module 4 API Pending</span>
      <strong id="rpModule4Title">Activity Points &amp; Ticketing Integration Status:</strong>
      <span id="rpModule4Message" class="text-muted"><?php echo $e((string) ($module4Status['message'] ?? 'Module 4 Activity Points & Ticketing API contract is not yet confirmed.')); ?></span>
    </div>
    <span class="small fw-semibold th-num">Ticket Revenue Recorded: <span id="rpTicketRev"><?php echo $e(Money::formatMyr((string) $sr['ticket_revenue'])); ?></span></span>
  </div>
</div>

<!-- 4 Reconciliation KPI Cards -->
<div class="row g-3 mb-4">
  <div class="col-6 col-xl-3">
    <div class="th-card th-kpi-card">
      <div class="th-kpi-label">Verified Cash Revenue</div>
      <div id="rpRev" class="th-kpi-value th-num text-success"><?php echo $e(Money::formatMyr((string) $sr['actual_revenue'])); ?></div>
      <div id="rpRevSub" class="th-kpi-meta">Sponsorships <?php echo $e(Money::formatMyr((string) $sr['sponsorship_cash'])); ?> + Grants <?php echo $e(Money::formatMyr((string) $sr['grant_inflow'])); ?></div>
    </div>
  </div>
  <div class="col-6 col-xl-3">
    <div class="th-card th-kpi-card">
      <div class="th-kpi-label">Actual Cash Outflow</div>
      <div id="rpExp" class="th-kpi-value th-num" style="color:var(--th-coral)"><?php echo $e(Money::formatMyr((string) $sr['actual_outflow'])); ?></div>
      <div id="rpExpSub" class="th-kpi-meta">Vendor <?php echo $e(Money::formatMyr((string) $sr['direct_vendor_outflow'])); ?> + Reimbursed <?php echo $e(Money::formatMyr((string) $sr['reimbursed_outflow'])); ?></div>
    </div>
  </div>
  <div class="col-6 col-xl-3">
    <div class="th-card th-kpi-card">
      <div class="th-kpi-label">Net Cash Surplus</div>
      <div id="rpNet" class="th-kpi-value th-num" style="color:var(--th-indigo)"><?php echo $e(Money::formatMyr((string) $sr['net_cash_surplus'])); ?></div>
      <div id="rpMargin" class="th-kpi-meta">Unpaid Approved Claims: <?php echo $e(Money::formatMyr((string) $sr['approved_unpaid_claims'])); ?> · Committed Surplus: <?php echo $e(Money::formatMyr((string) $sr['net_committed_surplus'])); ?></div>
    </div>
  </div>
  <div class="col-6 col-xl-3">
    <div class="th-card th-kpi-card">
      <div class="th-kpi-label">Receipt Verification Rate</div>
      <div id="rpRecPct" class="th-kpi-value th-num"><?php echo (int) $sr['receipt_pct']; ?>%</div>
      <div id="rpRecSub" class="th-kpi-meta"><?php echo (int) $sr['verified_receipt_claims']; ?> of <?php echo (int) $sr['non_rejected_claims']; ?> active claims (<?php echo (int) $sr['physical_receipt_claims']; ?> uploaded, <?php echo (int) $sr['demo_receipt_claims']; ?> demo)</div>
    </div>
  </div>
</div>

<!-- Chart & Cash Mix Row -->
<div class="row g-4 mb-4">
  <div class="col-lg-7">
    <div class="th-card p-4 h-100">
      <div class="d-flex justify-content-between align-items-start mb-3">
        <div>
          <h2 class="h6 fw-bold mb-1 th-heading">Cash Revenue vs. Outflow &amp; Commitments</h2>
          <p id="rpScopeTitle" class="small text-muted mb-0"><?php echo $e($scopeLabel); ?></p>
        </div>
        <span class="th-badge success">Ledger Verified</span>
      </div>
      <svg id="rpSummarySvg" viewBox="0 0 480 205" class="w-100" role="img" aria-label="Reconciliation Cash Summary Chart">
        <line x1="40" y1="30" x2="460" y2="30" stroke="#F1F5F9" />
        <line x1="40" y1="102" x2="460" y2="102" stroke="#F1F5F9" />
        <line x1="40" y1="175" x2="460" y2="175" stroke="#E2E8F0" />

        <rect class="th-svg-bar" data-bar-role="rev" x="72" y="<?php echo $revBar['y']; ?>" width="54" height="<?php echo $revBar['h']; ?>" rx="6" fill="#00798A" data-tip="Verified Cash Revenue: <?php echo $e(Money::formatMyr((string) $sr['actual_revenue'])); ?>" />
        <text x="99" y="192" text-anchor="middle" font-size="11" fill="#475569">Cash Inflow</text>

        <rect class="th-svg-bar" data-bar-role="out" x="172" y="<?php echo $outBar['y']; ?>" width="54" height="<?php echo $outBar['h']; ?>" rx="6" fill="#F64060" data-tip="Actual Cash Outflow: <?php echo $e(Money::formatMyr((string) $sr['actual_outflow'])); ?>" />
        <text x="199" y="192" text-anchor="middle" font-size="11" fill="#475569">Cash Outflow</text>

        <rect class="th-svg-bar" data-bar-role="com" x="272" y="<?php echo $comBar['y']; ?>" width="54" height="<?php echo $comBar['h']; ?>" rx="6" fill="#F59E0B" data-tip="Total Committed Expense: <?php echo $e(Money::formatMyr((string) $sr['total_committed_expense'])); ?>" />
        <text x="299" y="192" text-anchor="middle" font-size="11" fill="#475569">Committed</text>

        <rect class="th-svg-bar" data-bar-role="net" x="372" y="<?php echo $netBar['y']; ?>" width="54" height="<?php echo $netBar['h']; ?>" rx="6" fill="#5C5DF5" data-tip="Net Cash Surplus: <?php echo $e(Money::formatMyr((string) $sr['net_cash_surplus'])); ?>" />
        <text x="399" y="192" text-anchor="middle" font-size="11" fill="#475569">Cash Surplus</text>
      </svg>
    </div>
  </div>

  <div class="col-lg-5">
    <div class="th-card p-4 h-100">
      <h2 class="h6 fw-bold mb-1 th-heading">Inflow &amp; Committed Spend Composition</h2>
      <p class="small text-muted mb-3">Exact separation between cash settled vs. approved claims awaiting payout</p>
      <div class="d-flex flex-column gap-3">
        <div>
          <div class="d-flex justify-content-between small mb-1"><span>Sponsorship Cash</span><span class="fw-bold th-num"><?php echo $e(number_format($sponPct, 1)); ?>%</span></div>
          <div class="th-progress"><div class="th-progress-bar" style="width:<?php echo $sponPct; ?>%;background:var(--th-teal)"></div></div>
        </div>
        <div>
          <div class="d-flex justify-content-between small mb-1"><span>University / DSA Grants</span><span class="fw-bold th-num"><?php echo $e(number_format($grantPct, 1)); ?>%</span></div>
          <div class="th-progress"><div class="th-progress-bar" style="width:<?php echo $grantPct; ?>%;background:#0EA5E9"></div></div>
        </div>
        <div>
          <div class="d-flex justify-content-between small mb-1"><span>Direct Vendor Outflow</span><span class="fw-bold th-num"><?php echo $e(number_format($vendorOutPct, 1)); ?>% of committed</span></div>
          <div class="th-progress"><div class="th-progress-bar" style="width:<?php echo $vendorOutPct; ?>%;background:var(--th-coral)"></div></div>
        </div>
        <div>
          <div class="d-flex justify-content-between small mb-1"><span>Reimbursed Claims (Cash)</span><span class="fw-bold th-num"><?php echo $e(number_format($reimbOutPct, 1)); ?>% of committed</span></div>
          <div class="th-progress"><div class="th-progress-bar" style="width:<?php echo $reimbOutPct; ?>%;background:#10B981"></div></div>
        </div>
        <div>
          <div class="d-flex justify-content-between small mb-1"><span>Approved Unpaid Claims</span><span class="fw-bold th-num"><?php echo $e(number_format($unpaidPct, 1)); ?>% of committed</span></div>
          <div class="th-progress"><div class="th-progress-bar" style="width:<?php echo $unpaidPct; ?>%;background:#F59E0B"></div></div>
        </div>
      </div>
    </div>
  </div>
</div>

<!-- Formal Profit & Loss Statement Table -->
<div class="th-card mb-4">
  <div class="p-4 border-bottom d-flex justify-content-between align-items-center">
    <div>
      <h2 class="h6 fw-bold mb-0 th-heading">Profit &amp; Loss &amp; Commitment Statement</h2>
      <div class="small text-muted">Report Ref: <strong id="rpReportRef" class="th-num text-dark"><?php echo $e($signoff?->getReportRef() ?? ('FIN-' . ($account?->getSocietyCode() ?? 'SOC') . '-' . date('Y') . '-DRAFT')); ?></strong></div>
    </div>
    <span id="rpAuditBadge" class="th-badge <?php echo ($signoff !== null && $signoff->getAuditStatus() === 'advisor_endorsed') ? 'success' : 'warning'; ?>">
      <?php echo $e(str_replace('_', ' ', ucfirst($signoff?->getAuditStatus() ?? 'draft'))); ?>
    </span>
  </div>
  <div class="table-responsive">
    <table class="table th-table mb-0">
      <thead>
        <tr>
          <th>Section</th>
          <th>Line Item / Account</th>
          <th class="text-end">Allocated / Budget</th>
          <th class="text-end">Actual / Committed</th>
          <th>Audit Remarks</th>
        </tr>
      </thead>
      <tbody id="plStatementBody">
        <?php foreach ($sr['statement_lines'] ?? [] as $line): ?>
          <tr>
            <td class="small fw-semibold"><?php echo $e((string) $line['section']); ?></td>
            <td><?php echo $e((string) $line['label']); ?></td>
            <td class="text-end th-num"><?php echo ($line['budget'] === '-' || $line['budget'] === 'Pending') ? $e((string) $line['budget']) : $e(Money::formatMyr((string) $line['budget'])); ?></td>
            <td class="text-end th-num fw-semibold"><?php echo $e(Money::formatMyr((string) $line['actual'])); ?></td>
            <td class="small text-muted"><?php echo $e((string) $line['note']); ?></td>
          </tr>
        <?php endforeach; ?>
        <tr class="table-light fw-bold">
          <td colspan="2">Total Actual Cash Outflow (Settled Ledger)</td>
          <td class="text-end th-num"><?php echo $e(Money::formatMyr((string) $sr['allocated_budget'])); ?></td>
          <td class="text-end th-num text-danger"><?php echo $e(Money::formatMyr((string) $sr['actual_outflow'])); ?></td>
          <td class="small text-muted">Direct vendor outflows + reimbursed claims</td>
        </tr>
        <tr class="table-light fw-bold">
          <td colspan="2">Total Committed Expense (Cash Outflow + Approved Unpaid)</td>
          <td class="text-end th-num">-</td>
          <td class="text-end th-num"><?php echo $e(Money::formatMyr((string) $sr['total_committed_expense'])); ?></td>
          <td class="small text-muted">Excludes <?php echo $e(Money::formatMyr((string) $sr['pending_review_claims'])); ?> still pending review</td>
        </tr>
        <tr class="table-success fw-bold">
          <td colspan="2">Net Cash Surplus / (Deficit)</td>
          <td class="text-end th-num">-</td>
          <td class="text-end th-num"><?php echo $e(Money::formatMyr((string) $sr['net_cash_surplus'])); ?></td>
          <td class="small text-muted">Committed Surplus after Approved Unpaid: <?php echo $e(Money::formatMyr((string) $sr['net_committed_surplus'])); ?></td>
        </tr>
      </tbody>
    </table>
  </div>
</div>

<!-- Event-by-Event Reconciliation Breakdown -->
<div class="th-card mb-4">
  <div class="p-4 border-bottom d-flex justify-content-between align-items-center">
    <h2 class="h6 fw-bold mb-0 th-heading">Per-Event Reconciliation Matrix</h2>
    <span class="small text-muted">Click event scope dropdown above to inspect single-event P&amp;L</span>
  </div>
  <div class="table-responsive">
    <table class="table th-table mb-0">
      <thead>
        <tr>
          <th>Event</th>
          <th class="text-end">Allocated</th>
          <th class="text-end">Cash Revenue</th>
          <th class="text-end">Cash Outflow</th>
          <th class="text-end">Approved Unpaid</th>
          <th class="text-end">Committed Total</th>
          <th class="text-end">Receipts</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($eventSummaries as $es): ?>
          <tr>
            <td>
              <div class="fw-semibold"><?php echo $e((string) $es['event_title']); ?></div>
              <div class="small text-muted th-num"><?php echo $e((string) $es['budget_code']); ?> · <?php echo $e((string) $es['allocation_status']); ?></div>
            </td>
            <td class="text-end th-num"><?php echo $e(Money::formatMyr((string) $es['allocated'])); ?></td>
            <td class="text-end th-num text-success"><?php echo $e(Money::formatMyr((string) $es['actual_revenue'])); ?></td>
            <td class="text-end th-num"><?php echo $e(Money::formatMyr((string) $es['actual_outflow'])); ?></td>
            <td class="text-end th-num text-warning"><?php echo $e(Money::formatMyr((string) $es['approved_unpaid'])); ?></td>
            <td class="text-end th-num fw-bold"><?php echo $e(Money::formatMyr((string) $es['committed_total'])); ?></td>
            <td class="text-end th-num">
              <span class="th-badge <?php echo ((int) $es['receipt_pct'] >= 100) ? 'success' : 'warning'; ?>">
                <?php echo (int) $es['receipt_pct']; ?>%
              </span>
            </td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>

<!-- DSA Audit Sign-off Workflow -->
<div class="th-card p-4">
  <div class="d-flex flex-wrap justify-content-between align-items-start gap-2 mb-3">
    <div>
      <h2 class="h6 fw-bold mb-1 th-heading">DSA Audit Sign-Off &amp; Digital Endorsement</h2>
      <p class="small text-muted mb-0">Sequential endorsement by Society Treasurer, Society President, and Staff Advisor stored in `reconciliation_signoffs`.</p>
    </div>
  </div>
  <div class="row g-3 mb-3">
    <div class="col-md-4">
      <div class="p-3 rounded-3 border h-100">
        <div class="small text-muted mb-1">1. Society Treasurer</div>
        <div id="sigTreasurerName" class="fw-bold mb-1"><?php echo $e($signoff?->getTreasurerNameSnapshot() ?? 'Pending Endorsement'); ?></div>
        <div id="sigTreasurerBadge" class="small">
          <?php if ($signoff !== null && $signoff->getTreasurerSignedAt() !== null): ?>
            <span class="th-badge success">Signed · <?php echo $e($signoff->getTreasurerSignedAt()); ?></span>
          <?php else: ?>
            <span class="th-badge warning">Awaiting Treasurer</span>
          <?php endif; ?>
        </div>
      </div>
    </div>
    <div class="col-md-4">
      <div class="p-3 rounded-3 border h-100">
        <div class="small text-muted mb-1">2. Society President</div>
        <div id="sigPresidentName" class="fw-bold mb-1"><?php echo $e($signoff?->getPresidentNameSnapshot() ?? 'Pending Endorsement'); ?></div>
        <div id="sigPresidentBadge" class="small">
          <?php if ($signoff !== null && $signoff->getPresidentSignedAt() !== null): ?>
            <span class="th-badge success">Signed · <?php echo $e($signoff->getPresidentSignedAt()); ?></span>
          <?php else: ?>
            <span class="th-badge warning">Awaiting President</span>
          <?php endif; ?>
        </div>
      </div>
    </div>
    <div class="col-md-4">
      <div class="p-3 rounded-3 border h-100">
        <div class="small text-muted mb-1">3. Staff Advisor (DSA)</div>
        <div id="sigAdvisorName" class="fw-bold mb-1"><?php echo $e($signoff?->getAdvisorNameSnapshot() ?? 'Pending Endorsement'); ?></div>
        <div id="sigAdvisorBadge" class="small">
          <?php if ($signoff !== null && $signoff->getAdvisorSignedAt() !== null): ?>
            <span class="th-badge success">Signed · <?php echo $e($signoff->getAdvisorSignedAt()); ?></span>
          <?php else: ?>
            <span class="th-badge warning">Awaiting Staff Advisor</span>
          <?php endif; ?>
        </div>
      </div>
    </div>
  </div>

  <form id="reportSignoffForm" class="p-3 rounded-3 bg-light border d-flex flex-wrap gap-2 align-items-end">
    <input type="hidden" name="_csrf_token" value="<?php echo $e($csrfToken); ?>" />
    <input type="hidden" id="signoffScopeInput" name="scope" value="<?php echo $e($selectedScope); ?>" />
    <div class="flex-grow-1" style="min-width:220px">
      <label class="form-label small fw-semibold mb-1">Endorsement Audit Notes</label>
      <input type="text" name="notes" class="form-control form-control-sm" value="<?php echo $e($signoff?->getNotes() ?? ''); ?>" placeholder="Audit note or DSA endorsement comment..." />
    </div>
    <button type="submit" class="btn btn-th-primary btn-sm" <?php echo $canSignOff ? '' : 'title="Requires authenticated Treasurer, President, or Staff Advisor session"'; ?>>
      <i class="bi bi-pen me-1"></i>Record Sign-Off for Current Role
    </button>
  </form>
</div>
