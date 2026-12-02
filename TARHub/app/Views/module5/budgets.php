<?php
/**
 * Module 5 Page 2 View: Event Budget Allocation
 *
 * Renders approved event budgets, pool KPIs, category line-item breakdown modal
 * with transactional reallocation support, and new budget creation form.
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
$poolCap = $account !== null ? $account->getSemesterPoolCap() : '0.00';
$isTreasurer = isset($currentUser) && $currentUser !== null && $currentUser->isTreasurer();

$healthyCount = 0;
$nearCount = 0;
$completedCount = 0;
foreach ($budgetRows as $r) {
    $st = $r['budget']->getAllocationStatus();
    $pct = (float) $r['utilization_pct'];
    if ($st === 'completed') {
        $completedCount++;
    } elseif ($pct >= 75.0 || $st === 'near_limit') {
        $nearCount++;
    } else {
        $healthyCount++;
    }
}
?>

<div class="th-page-header">
  <div>
    <div class="th-kicker">Approved Event Budgets · <?php echo $e($account?->getAcademicTerm() ?? ''); ?></div>
    <h1 class="th-page-title">Event Budget Allocation</h1>
    <p class="text-muted mb-0 small">Track allocated campus event ceilings, category splits, committed spending progress, and remaining society pool reserve.</p>
  </div>
  <div class="d-flex gap-2">
    <button type="button" class="btn btn-th-primary" data-bs-toggle="modal" data-bs-target="#newBudgetModal" <?php echo $isTreasurer ? '' : 'title="Requires authenticated Treasurer session"'; ?>>
      <i class="bi bi-plus-lg me-1"></i>Allocate Event Budget
    </button>
  </div>
</div>

<div class="row g-3 mb-4">
  <div class="col-6 col-xl-3">
    <div class="th-card th-kpi-card">
      <div class="th-kpi-label">Approved Semester Pool</div>
      <div class="th-kpi-value th-num"><?php echo $e(Money::formatMyr((string) $poolCap)); ?></div>
      <div class="th-kpi-meta">DSA + Society Reserve Cap</div>
    </div>
  </div>
  <div class="col-6 col-xl-3">
    <div class="th-card th-kpi-card">
      <div class="th-kpi-label">Allocated to Events</div>
      <div class="th-kpi-value th-num" style="color:var(--th-indigo)"><?php echo $e(Money::formatMyr((string) $totalAllocated)); ?></div>
      <div class="th-kpi-meta"><?php echo $e(number_format((float) $allocatedPoolPct, 1)); ?>% across <?php echo count($budgetRows); ?> events</div>
    </div>
  </div>
  <div class="col-6 col-xl-3">
    <div class="th-card th-kpi-card">
      <div class="th-kpi-label">Committed Spend</div>
      <div class="th-kpi-value th-num" style="color:var(--th-teal)"><?php echo $e(Money::formatMyr((string) $totalCommitted)); ?></div>
      <div class="th-kpi-meta"><?php echo $e(number_format((float) $spentOfAllocatedPct, 1)); ?>% of allocated funds committed</div>
    </div>
  </div>
  <div class="col-6 col-xl-3">
    <div class="th-card th-kpi-card">
      <div class="th-kpi-label">Remaining Event Budget</div>
      <div class="th-kpi-value th-num text-success"><?php echo $e(Money::formatMyr((string) $totalRemaining)); ?></div>
      <div class="th-kpi-meta">Plus <?php echo $e(Money::formatMyr((string) $unallocatedPool)); ?> unallocated reserve</div>
    </div>
  </div>
</div>

<div class="th-card p-3 mb-4">
  <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3">
    <div class="th-pill-bar" data-filter-group=".budget-filter-item" data-search-input="budgetSearchInput" data-empty-state="budgetEmptyState">
      <button type="button" class="th-filter-pill active" data-filter-value="all">All Events (<?php echo count($budgetRows); ?>)</button>
      <button type="button" class="th-filter-pill" data-filter-value="healthy"><i class="bi bi-check-circle text-success"></i>Healthy (&lt;75%) (<?php echo $healthyCount; ?>)</button>
      <button type="button" class="th-filter-pill" data-filter-value="near-limit"><i class="bi bi-exclamation-triangle text-warning"></i>Near Limit (<?php echo $nearCount; ?>)</button>
      <button type="button" class="th-filter-pill" data-filter-value="completed"><i class="bi bi-archive"></i>Completed (<?php echo $completedCount; ?>)</button>
    </div>
    <div class="th-search-pill" style="max-width:280px">
      <i class="bi bi-search th-search-icon"></i>
      <input id="budgetSearchInput" data-page-search type="search" class="form-control" placeholder="Filter by event or venue..." />
    </div>
  </div>
</div>

<div class="row g-3 mb-4">
  <?php foreach ($budgetRows as $idx => $row): ?>
    <?php
      /** @var \App\Entities\EventBudget $b */
      $b = $row['budget'];
      $bid = (int) $b->getId();
      $pct = (float) $row['utilization_pct'];
      $st = $b->getAllocationStatus();
      $filterCat = $st === 'completed' ? 'completed healthy' : ($pct >= 75.0 || $st === 'near_limit' ? 'near-limit' : 'healthy');
      $badgeClass = $st === 'completed' ? 'neutral' : ($pct >= 75.0 ? 'warning' : 'teal');
      $badgeText = $st === 'completed' ? 'Completed' : ($pct >= 75.0 ? 'Near Limit' : 'On Track');
      $words = preg_split('/\s+/', trim($b->getCoordinatorNameSnapshot())) ?: [];
      $initials = strtoupper(substr($words[0] ?? 'E', 0, 1) . substr($words[1] ?? '', 0, 1));
    ?>
    <div class="col-12 col-lg-6 budget-filter-item" data-category="<?php echo $e($filterCat); ?>">
      <div class="th-card th-card-hover overflow-hidden h-100">
        <div class="th-event-strip" style="background:linear-gradient(90deg,var(--th-teal),#00a6be)"></div>
        <div class="p-3 p-md-4">
          <div class="d-flex justify-content-between align-items-start gap-2 mb-2">
            <div>
              <div class="th-kicker"><?php echo $e(($b->getEventDateSnapshot() ?? 'TBA') . ' · ' . ($b->getVenueSnapshot() ?? 'Campus') . ' · ' . $b->getBudgetCode()); ?></div>
              <h2 class="h5 fw-bold mt-1 mb-0"><?php echo $e($b->getEventTitleSnapshot()); ?></h2>
            </div>
            <span class="th-badge <?php echo $e($badgeClass); ?>"><?php echo $e($badgeText); ?></span>
          </div>

          <div class="row g-2 my-3 p-2 rounded-3" style="background:var(--th-canvas)">
            <div class="col-4">
              <div class="small text-muted" style="font-size:0.74rem">Allocated</div>
              <div class="fw-bold th-num"><?php echo $e(Money::formatMyr($b->getAllocatedAmount())); ?></div>
            </div>
            <div class="col-4">
              <div class="small text-muted" style="font-size:0.74rem">Committed</div>
              <div class="fw-bold th-num text-dark"><?php echo $e(Money::formatMyr((string) $row['committed'])); ?></div>
            </div>
            <div class="col-4">
              <div class="small text-muted" style="font-size:0.74rem">Remaining</div>
              <div class="fw-bold th-num <?php echo $pct >= 75.0 ? 'text-danger' : 'text-success'; ?>"><?php echo $e(Money::formatMyr((string) $row['remaining'])); ?></div>
            </div>
          </div>

          <div class="d-flex justify-content-between small mb-1">
            <span class="text-muted">Committed Utilization (<?php echo count($row['line_details']); ?> categories)</span>
            <strong class="th-num"><?php echo $e(number_format($pct, 1)); ?>%</strong>
          </div>
          <div class="th-progress th-progress-lg mb-3">
            <div class="th-progress-bar <?php echo $pct >= 75.0 ? 'amber' : 'teal'; ?>" style="width:<?php echo min(100.0, $pct); ?>%"></div>
          </div>

          <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 pt-2 border-top">
            <div class="d-flex align-items-center gap-2">
              <span class="th-avatar th-avatar-sm" style="background:var(--th-teal)"><?php echo $e($initials); ?></span>
              <span class="small text-muted">Coordinator: <strong class="text-dark"><?php echo $e($b->getCoordinatorNameSnapshot()); ?></strong></span>
            </div>
            <button type="button" class="btn btn-sm btn-th-outline" data-bs-toggle="modal" data-bs-target="#budgetDetailModal" data-budget-id="<?php echo $bid; ?>">
              <i class="bi bi-list-columns-reverse me-1"></i>Category Split / Edit
            </button>
          </div>
        </div>
      </div>
    </div>
  <?php endforeach; ?>
</div>

<div id="budgetEmptyState" class="th-card p-5 text-center d-none mb-4">
  <i class="bi bi-search fs-2 text-muted mb-2 d-block"></i>
  <div class="fw-bold">No event budgets match this filter</div>
  <div class="small text-muted">Try clearing your search or selecting "All Events".</div>
</div>

<div class="th-card overflow-hidden">
  <div class="p-3 p-md-4 pb-2">
    <div class="th-kicker">Approved Budget Matrix</div>
    <h2 class="h5 fw-bold mb-0">Master Event Budget Ledger</h2>
  </div>
  <div class="th-table-wrap">
    <table class="table th-table">
      <thead>
        <tr>
          <th>Event &amp; Budget Code</th>
          <th>Approval Ref</th>
          <th class="text-end">Allocated (RM)</th>
          <th class="text-end">Committed (RM)</th>
          <th class="text-end">Remaining (RM)</th>
          <th style="min-width:150px">Utilization</th>
          <th>Status</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($budgetRows as $row): ?>
          <?php $b = $row['budget']; $pct = (float) $row['utilization_pct']; ?>
          <tr>
            <td><div class="fw-semibold"><?php echo $e($b->getEventTitleSnapshot()); ?></div><div class="small text-muted"><?php echo $e($b->getBudgetCode()); ?></div></td>
            <td><?php echo $e($b->getApprovalRef()); ?></td>
            <td class="text-end th-num fw-semibold"><?php echo $e(number_format((float) $b->getAllocatedAmount(), 2)); ?></td>
            <td class="text-end th-num"><?php echo $e(number_format((float) $row['committed'], 2)); ?></td>
            <td class="text-end th-num text-success fw-semibold"><?php echo $e(number_format((float) $row['remaining'], 2)); ?></td>
            <td><div class="th-progress"><div class="th-progress-bar <?php echo $pct >= 75.0 ? 'amber' : 'teal'; ?>" style="width:<?php echo min(100.0, $pct); ?>%"></div></div></td>
            <td><span class="th-badge neutral"><?php echo $e(ucwords(str_replace('_', ' ', $b->getAllocationStatus()))); ?></span></td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>

<!-- Category Breakdown & Reallocation Modal -->
<div class="modal fade" id="budgetDetailModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered modal-lg">
    <div class="modal-content border-0 rounded-4 shadow-lg">
      <div class="modal-header border-bottom px-4 py-3">
        <div>
          <div class="th-kicker" id="bdRef">BUD</div>
          <h5 class="modal-title fw-bold th-heading" id="bdTitle">Event Budget Breakdown</h5>
          <div class="small text-muted" id="bdDate"></div>
        </div>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>
      <form id="budgetUpdateForm">
        <input type="hidden" name="_csrf_token" value="<?php echo $e($csrfToken); ?>" />
        <input type="hidden" id="bdBudgetId" name="budget_id" value="" />
        <div class="modal-body p-4">
          <div class="row g-3 mb-4 text-center">
            <div class="col-4">
              <div class="p-3 rounded-3" style="background:var(--th-canvas)">
                <div class="small text-muted">Allocated</div>
                <div class="h5 fw-bold th-num mb-0" id="bdAlloc"></div>
              </div>
            </div>
            <div class="col-4">
              <div class="p-3 rounded-3" style="background:var(--th-canvas)">
                <div class="small text-muted">Committed</div>
                <div class="h5 fw-bold th-num mb-0" id="bdSpent"></div>
              </div>
            </div>
            <div class="col-4">
              <div class="p-3 rounded-3" style="background:var(--th-success-soft)">
                <div class="small text-success">Remaining</div>
                <div class="h5 fw-bold th-num text-success mb-0" id="bdRem"></div>
              </div>
            </div>
          </div>

          <div class="row g-3 mb-3">
            <div class="col-md-6">
              <label class="form-label small fw-semibold">Overall Event Budget Ceiling (RM)</label>
              <input type="number" step="0.01" min="1" id="bdEditAllocated" name="allocated_amount" class="form-control" required />
            </div>
            <div class="col-md-6">
              <label class="form-label small fw-semibold">Allocation Status</label>
              <select id="bdEditStatus" name="allocation_status" class="form-select">
                <option value="active">Active</option>
                <option value="near_limit">Near Limit</option>
                <option value="completed">Completed</option>
                <option value="cancelled">Cancelled</option>
              </select>
            </div>
          </div>

          <div class="d-flex justify-content-between align-items-center mb-2">
            <h6 class="fw-bold mb-0">Category Line-Item Caps (Must Sum &le; Event Budget)</h6>
            <button type="button" id="addEditCategoryRowBtn" class="btn btn-sm btn-th-outline"><i class="bi bi-plus-lg me-1"></i>Add Category</button>
          </div>
          <div id="bdLines" class="d-flex flex-column gap-2"></div>
        </div>
        <div class="modal-footer border-top px-4 py-3">
          <button type="button" class="btn btn-th-outline" data-bs-dismiss="modal">Close</button>
          <button type="submit" class="btn btn-th-primary">Save Budget &amp; Category Changes</button>
        </div>
      </form>
    </div>
  </div>
</div>

<!-- Create New Event Budget Modal -->
<div class="modal fade" id="newBudgetModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered modal-lg">
    <div class="modal-content border-0 rounded-4 shadow-lg">
      <div class="modal-header border-bottom px-4 py-3">
        <div>
          <div class="th-kicker">Treasurer Budget Control</div>
          <h5 class="modal-title fw-bold th-heading">Allocate Event Budget</h5>
        </div>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <form id="createBudgetForm">
        <input type="hidden" name="_csrf_token" value="<?php echo $e($csrfToken); ?>" />
        <div class="modal-body p-4">
          <div class="alert alert-info small py-2 mb-3">
            <strong>Module 2 Event Feed Pending:</strong> Supply the approved external Module 2 Event ID and approval reference below; semester pool cap and category totals are enforced transactionally.
          </div>
          <div class="row g-3 mb-3">
            <div class="col-md-8">
              <label class="form-label small fw-semibold">Event Title</label>
              <input type="text" name="event_title_snapshot" class="form-control" placeholder="e.g., Cybersecurity CTF Challenge" required />
            </div>
            <div class="col-md-4">
              <label class="form-label small fw-semibold">Module 2 Event ID</label>
              <input type="number" min="1" name="external_event_id" class="form-control" placeholder="e.g., 2005" required />
            </div>
          </div>
          <div class="row g-3 mb-3">
            <div class="col-md-4">
              <label class="form-label small fw-semibold">Budget Code</label>
              <input type="text" name="budget_code" class="form-control" placeholder="BUD-2026-024" required />
            </div>
            <div class="col-md-4">
              <label class="form-label small fw-semibold">DSA Approval Ref</label>
              <input type="text" name="approval_ref" class="form-control" placeholder="DSA-2026-024" required />
            </div>
            <div class="col-md-4">
              <label class="form-label small fw-semibold">Approved Cap (RM)</label>
              <input type="number" step="0.01" min="1" name="allocated_amount" class="form-control" placeholder="2500.00" required />
            </div>
          </div>
          <div class="row g-3 mb-3">
            <div class="col-md-4">
              <label class="form-label small fw-semibold">Coordinator Name</label>
              <input type="text" name="coordinator_name_snapshot" class="form-control" placeholder="Organizing Chairperson" required />
            </div>
            <div class="col-md-4">
              <label class="form-label small fw-semibold">Event Date</label>
              <input type="date" name="event_date_snapshot" class="form-control" />
            </div>
            <div class="col-md-4">
              <label class="form-label small fw-semibold">Venue</label>
              <input type="text" name="venue_snapshot" class="form-control" placeholder="e.g., Block K" />
            </div>
          </div>
          <div class="mb-3">
            <label class="form-label small fw-semibold">Initial Category Allocation (Optional — must sum &le; Approved Cap)</label>
            <div class="row g-2">
              <div class="col-md-7"><input type="text" name="line_items[0][category_name]" class="form-control form-control-sm" placeholder="Primary Category (e.g., Venue &amp; Logistics)" /></div>
              <div class="col-md-5"><input type="number" step="0.01" min="0" name="line_items[0][allocated_amount]" class="form-control form-control-sm" placeholder="Amount (RM)" /></div>
            </div>
          </div>
          <div class="mb-0">
            <label class="form-label small fw-semibold">Allocation Rationale</label>
            <textarea name="rationale" class="form-control" rows="2" placeholder="Breakdown of venue, refreshments, and speaker costs..."></textarea>
          </div>
        </div>
        <div class="modal-footer border-top px-4 py-3">
          <button type="button" class="btn btn-th-outline" data-bs-dismiss="modal">Cancel</button>
          <button type="submit" class="btn btn-th-primary">Save Budget Allocation</button>
        </div>
      </form>
    </div>
  </div>
</div>
