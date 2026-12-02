<?php
/**
 * Module 5 MVC & Data Mapper ORM Foundation View
 *
 * Displays hydrated Entity data from MySQL 8.4.9 using the approved
 * TARHub card design without raw SQL or direct PDO calls in the view.
 *
 * @author Lee Kai Sheng
 */
declare(strict_types=1);

use Core\Money;

if (!defined('TARHUB_ROOT')) {
    http_response_code(403);
    exit('Direct access forbidden.');
}
?>

<div class="th-demo-banner d-flex flex-wrap align-items-center justify-content-between gap-2 mb-4">
  <div class="d-flex align-items-center gap-2">
    <i class="bi bi-database-check text-success"></i>
    <span><strong>Live MySQL 8.4.9 + Data Mapper ORM Foundation:</strong> Records displayed below are hydrated from <code>tarhub</code> sample tables via Entities &amp; Mappers.</span>
  </div>
  <span class="badge rounded-pill text-bg-light border text-muted">PHP <?php echo $e(PHP_VERSION); ?></span>
</div>

<div class="th-page-header">
  <div>
    <div class="th-kicker">Custom PHP MVC + Data Mapper ORM</div>
    <h1 class="th-page-title">Module 5 Backend Foundation</h1>
    <p class="text-muted mb-0 small">Verifying PDO MySQL connectivity, Entity hydration, and object relationship loading before wiring all 5 feature pages.</p>
  </div>
</div>

<div class="row g-3 mb-4">
  <div class="col-12 col-sm-6 col-xl-3">
    <div class="th-card th-kpi-card">
      <div class="d-flex justify-content-between align-items-start">
        <div>
          <div class="th-kpi-label">Recalculated Balance</div>
          <div class="th-kpi-value th-num"><?php echo $e(Money::formatMyr((string) $currentBalance)); ?></div>
        </div>
        <span class="th-kpi-icon teal"><i class="bi bi-wallet2"></i></span>
      </div>
      <div class="th-kpi-meta mt-2 pt-2 border-top">Derived via SocietyAccountMapper</div>
    </div>
  </div>

  <div class="col-12 col-sm-6 col-xl-3">
    <div class="th-card th-kpi-card">
      <div class="d-flex justify-content-between align-items-start">
        <div>
          <div class="th-kpi-label">Allocated Event Budgets</div>
          <div class="th-kpi-value th-num"><?php echo $e(Money::formatMyr((string) $totalAllocated)); ?></div>
        </div>
        <span class="th-kpi-icon indigo"><i class="bi bi-pie-chart"></i></span>
      </div>
      <div class="th-kpi-meta mt-2 pt-2 border-top"><?php echo count($budgets); ?> hydrated EventBudget entities</div>
    </div>
  </div>

  <div class="col-12 col-sm-6 col-xl-3">
    <div class="th-card th-kpi-card">
      <div class="d-flex justify-content-between align-items-start">
        <div>
          <div class="th-kpi-label">Sponsorship Records</div>
          <div class="th-kpi-value th-num"><?php echo count($sponsorships); ?></div>
        </div>
        <span class="th-kpi-icon green"><i class="bi bi-award"></i></span>
      </div>
      <div class="th-kpi-meta mt-2 pt-2 border-top">Loaded via SponsorshipMapper</div>
    </div>
  </div>

  <div class="col-12 col-sm-6 col-xl-3">
    <div class="th-card th-kpi-card">
      <div class="d-flex justify-content-between align-items-start">
        <div>
          <div class="th-kpi-label">Pending Claims</div>
          <div class="th-kpi-value th-num"><?php echo $e(Money::formatMyr((string) $pendingClaimsTotal)); ?></div>
        </div>
        <span class="th-kpi-icon coral"><i class="bi bi-receipt"></i></span>
      </div>
      <div class="th-kpi-meta mt-2 pt-2 border-top"><?php echo (int) $pendingClaimsCount; ?> claims awaiting review</div>
    </div>
  </div>
</div>

<div class="th-card overflow-hidden mb-4">
  <div class="p-3 p-md-4 pb-2">
    <div class="th-kicker">Hydrated EventBudget Entities + Child Line Items</div>
    <h2 class="h5 fw-bold mb-0">Approved Event Budgets</h2>
  </div>
  <div class="th-table-wrap">
    <table class="table th-table">
      <thead>
        <tr>
          <th>Code</th>
          <th>Event Title</th>
          <th class="text-end">Allocated</th>
          <th class="text-end">Committed Spend</th>
          <th>Line Items Loaded</th>
          <th>Status</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($budgets as $budget): ?>
          <?php
            $bid = $budget->getId() ?? 0;
            $committed = $budgetSpendMap[$bid] ?? '0.00';
            $linesCount = count($budget->getLineItems() ?? []);
          ?>
          <tr>
            <td class="fw-semibold th-num"><?php echo $e($budget->getBudgetCode()); ?></td>
            <td><?php echo $e($budget->getEventTitleSnapshot()); ?></td>
            <td class="text-end th-num fw-semibold"><?php echo $e(Money::formatMyr($budget->getAllocatedAmount())); ?></td>
            <td class="text-end th-num"><?php echo $e(Money::formatMyr($committed)); ?></td>
            <td><?php echo $linesCount; ?> category lines</td>
            <td><span class="th-badge teal"><?php echo $e($budget->getAllocationStatus()); ?></span></td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>

<div class="th-card overflow-hidden">
  <div class="p-3 p-md-4 pb-2">
    <div class="th-kicker">Hydrated ExpenseClaim Entities + Relationships</div>
    <h2 class="h5 fw-bold mb-0">Expense Claims &amp; Receipt Metadata</h2>
  </div>
  <div class="th-table-wrap">
    <table class="table th-table">
      <thead>
        <tr>
          <th>Claim Code</th>
          <th>Title</th>
          <th>Related Event</th>
          <th>Receipt Placeholder Check</th>
          <th class="text-end">Amount</th>
          <th>Status</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($claims as $claim): ?>
          <?php
            $receipts = $claim->getReceipts() ?? [];
            $firstReceipt = $receipts[0] ?? null;
            $receiptInfo = $firstReceipt !== null
                ? ($firstReceipt->isPhysicalFileAvailable() ? $firstReceipt->getOriginalFilename() : $firstReceipt->getOriginalFilename() . ' (Demo Placeholder)')
                : 'None';
          ?>
          <tr>
            <td class="fw-semibold th-num"><?php echo $e($claim->getClaimCode()); ?></td>
            <td><?php echo $e($claim->getTitle()); ?></td>
            <td><?php echo $e($claim->getEventBudget()?->getEventTitleSnapshot() ?? ''); ?></td>
            <td class="small text-muted"><?php echo $e($receiptInfo); ?></td>
            <td class="text-end th-num fw-semibold"><?php echo $e(Money::formatMyr($claim->getAmount())); ?></td>
            <td><span class="th-badge neutral"><?php echo $e($claim->getStatus()); ?></span></td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>
