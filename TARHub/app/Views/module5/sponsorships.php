<?php
/**
 * Module 5 Page 3 View: Sponsorship Management
 *
 * Displays sponsorship portfolio metrics, cash vs. in-kind progress bar,
 * showcase cards and registry table using masked contact/banking strings,
 * cash tranche receipt recording, and Treasurer-only on-demand decryption.
 *
 * @author Lee Kai Sheng
 */
declare(strict_types=1);

use Core\Money;

if (!defined('TARHUB_ROOT')) {
    http_response_code(403);
    exit('Direct access forbidden.');
}

$isTreasurer = isset($currentUser) && $currentUser !== null && $currentUser->isTreasurer();

$statusBadgeMap = [
    'paid'              => ['class' => 'success', 'label' => 'Paid in Full', 'filter' => 'paid'],
    'partial'           => ['class' => 'warning', 'label' => 'Partial',      'filter' => 'partial'],
    'pledged'           => ['class' => 'coral',   'label' => 'Pending',      'filter' => 'pending'],
    'in_kind_fulfilled' => ['class' => 'info',    'label' => 'In-Kind Fulfilled', 'filter' => 'inkind'],
    'cancelled'         => ['class' => 'danger',  'label' => 'Cancelled',    'filter' => 'cancelled'],
];

$tierBadgeMap = [
    'platinum' => 'teal',
    'gold'     => 'warning',
    'silver'   => 'neutral',
    'bronze'   => 'coral',
];
?>

<div class="th-page-header">
  <div>
    <div class="th-kicker">Corporate Partnerships &amp; Grants</div>
    <h1 class="th-page-title">Sponsorship Tracking</h1>
    <p class="text-muted mb-0 small">Monitor cash pledges, in-kind deliverables, tranche inflows, and MOU obligations across society events. Sensitive partner banking details remain masked and AES-256-GCM encrypted.</p>
  </div>
  <div class="d-flex gap-2">
    <button type="button" class="btn btn-th-primary" data-bs-toggle="modal" data-bs-target="#newSponsorModal" <?php echo $isTreasurer ? '' : 'title="Requires authenticated Treasurer session"'; ?>>
      <i class="bi bi-plus-lg me-1"></i>Record Sponsorship
    </button>
  </div>
</div>

<!-- 4 Sponsor KPI Cards -->
<div class="row g-3 mb-4">
  <div class="col-6 col-xl-3">
    <div class="th-card th-kpi-card">
      <div class="th-kpi-label">Total Pledged Value</div>
      <div class="th-kpi-value th-num"><?php echo $e(Money::formatMyr((string) $totalPledged)); ?></div>
      <div class="th-kpi-meta"><?php echo count($sponsorRows); ?> active partner records</div>
    </div>
  </div>
  <div class="col-6 col-xl-3">
    <div class="th-card th-kpi-card">
      <div class="th-kpi-label">Cash Collected</div>
      <div class="th-kpi-value th-num text-success"><?php echo $e(Money::formatMyr((string) $cashCollected)); ?></div>
      <div class="th-kpi-meta">Verified ledger deposits (`sponsorship_cash`)</div>
    </div>
  </div>
  <div class="col-6 col-xl-3">
    <div class="th-card th-kpi-card">
      <div class="th-kpi-label">Cash Pending</div>
      <div class="th-kpi-value th-num" style="color:var(--th-coral)"><?php echo $e(Money::formatMyr((string) $cashPending)); ?></div>
      <div class="th-kpi-meta">Remaining cash pledges due</div>
    </div>
  </div>
  <div class="col-6 col-xl-3">
    <div class="th-card th-kpi-card">
      <div class="th-kpi-label">In-Kind / Goods Fulfilled</div>
      <div class="th-kpi-value th-num" style="color:var(--th-indigo)"><?php echo $e(Money::formatMyr((string) $inKindTotal)); ?></div>
      <div class="th-kpi-meta">Hardware, merchandise &amp; services</div>
    </div>
  </div>
</div>

<!-- Collection Mix Bar -->
<div class="th-card p-4 mb-4">
  <div class="d-flex justify-content-between align-items-center mb-2">
    <span class="fw-bold small">Sponsorship Fulfillment Breakdown</span>
    <span class="small text-muted th-num">
      <?php echo $e(number_format((float) $cashPaidPct, 1)); ?>% Cash Paid ·
      <?php echo $e(number_format((float) $inKindPct, 1)); ?>% In-Kind ·
      <?php echo $e(number_format((float) $cashPendingPct, 1)); ?>% Pending Cash
    </span>
  </div>
  <div class="th-progress" style="height:12px;display:flex">
    <div class="th-progress-bar success" style="width:<?php echo (float) $cashPaidPct; ?>%" title="Cash Collected: <?php echo $e(Money::formatMyr((string) $cashCollected)); ?>"></div>
    <div class="th-progress-bar indigo" style="width:<?php echo (float) $inKindPct; ?>%" title="In-Kind Fulfilled: <?php echo $e(Money::formatMyr((string) $inKindTotal)); ?>"></div>
    <div class="th-progress-bar amber" style="width:<?php echo (float) $cashPendingPct; ?>%" title="Pending Cash: <?php echo $e(Money::formatMyr((string) $cashPending)); ?>"></div>
  </div>
  <div class="d-flex flex-wrap gap-3 mt-2" style="font-size:.78rem">
    <span><i class="bi bi-circle-fill text-success me-1"></i>Cash Collected (<?php echo $e(Money::formatMyr((string) $cashCollected)); ?>)</span>
    <span><i class="bi bi-circle-fill me-1" style="color:var(--th-indigo)"></i>In-Kind Fulfilled (<?php echo $e(Money::formatMyr((string) $inKindTotal)); ?>)</span>
    <span><i class="bi bi-circle-fill text-warning me-1"></i>Pending Cash Balance (<?php echo $e(Money::formatMyr((string) $cashPending)); ?>)</span>
  </div>
</div>

<!-- Filter Bar -->
<div class="th-card p-3 mb-4">
  <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3">
    <div class="th-pill-bar" data-filter-group=".sponsor-filter-item" data-search-input="sponsorSearchInput" data-empty-state="sponsorEmptyState">
      <button type="button" class="th-filter-pill active" data-filter-value="all">All Partners (<?php echo count($sponsorRows); ?>)</button>
      <button type="button" class="th-filter-pill" data-filter-value="paid">Paid in Full</button>
      <button type="button" class="th-filter-pill" data-filter-value="partial">Partial</button>
      <button type="button" class="th-filter-pill" data-filter-value="pending">Pending Payment</button>
      <button type="button" class="th-filter-pill" data-filter-value="inkind">In-Kind</button>
    </div>
    <div class="th-search-pill" style="max-width:270px">
      <i class="bi bi-search th-search-icon"></i>
      <input id="sponsorSearchInput" data-page-search type="search" class="form-control" placeholder="Search sponsor, tier, or MOU..." />
    </div>
  </div>
</div>

<!-- Featured Partner Showcase Cards -->
<div class="row g-3 mb-4">
  <?php foreach (array_slice($sponsorRows, 0, 3) as $row): ?>
    <?php
      $sp = $row['sponsorship'];
      $tierKey = $sp->getTier();
      $tierCls = $tierBadgeMap[$tierKey] ?? 'neutral';
      $stMeta = $statusBadgeMap[$sp->getPaymentStatus()] ?? ['class' => 'coral', 'label' => ucfirst($sp->getPaymentStatus()), 'filter' => 'pending'];
      $filterTag = $sp->getContributionType() === 'in_kind' ? trim($stMeta['filter'] . ' inkind') : $stMeta['filter'];
      $searchBlob = strtolower($sp->getOrganizationName() . ' ' . $sp->getTier() . ' ' . ($sp->getMouReference() ?? '') . ' ' . $row['event_title'] . ' ' . $sp->getSponsorCode());
      $barColor = $sp->getPaymentStatus() === 'paid' ? '#047857' : ($sp->getContributionType() === 'in_kind' ? 'var(--th-indigo)' : 'var(--th-coral)');
    ?>
    <div class="col-md-4 sponsor-filter-item" data-filter-tags="<?php echo $e($filterTag); ?>" data-search-text="<?php echo $e($searchBlob); ?>">
      <div class="th-card p-4 h-100 d-flex flex-column">
        <div class="d-flex justify-content-between align-items-start mb-2">
          <span class="th-badge <?php echo $e($tierCls); ?>"><?php echo $e(ucfirst($tierKey)); ?> Tier</span>
          <span class="th-badge <?php echo $e($stMeta['class']); ?>"><?php echo $e($stMeta['label']); ?></span>
        </div>
        <h3 class="h6 fw-bold mb-1 th-heading"><?php echo $e($sp->getOrganizationName()); ?></h3>
        <div class="small text-muted mb-3">
          <?php echo $e($sp->getContributionType() === 'in_kind' ? 'In-Kind · ' : 'Cash · '); ?>
          <?php echo $e($sp->getMouReference() ?? $sp->getSponsorCode()); ?> · <?php echo $e($row['event_title']); ?>
        </div>
        <div class="d-flex justify-content-between small mb-1 mt-auto">
          <span class="text-muted"><?php echo $sp->getContributionType() === 'in_kind' ? 'Fulfilled Value' : 'Collected / Pledged'; ?></span>
          <span class="fw-bold th-num"><?php echo $e(Money::formatMyr((string) $row['received_amount'])); ?> / <?php echo $e(Money::formatMyr($sp->getPledgedAmount())); ?></span>
        </div>
        <div class="th-progress mb-3"><div class="th-progress-bar" style="width:<?php echo (int) $row['fulfillment_pct']; ?>%;background:<?php echo $barColor; ?>"></div></div>
        <button type="button" class="btn btn-sm btn-th-outline w-100 open-sponsor-detail" data-sponsor-id="<?php echo (int) $sp->getId(); ?>">View Partnership &amp; Banking</button>
      </div>
    </div>
  <?php endforeach; ?>
</div>

<!-- Master Sponsorship Table -->
<div class="th-card">
  <div class="p-4 border-bottom d-flex justify-content-between align-items-center">
    <h2 class="h6 fw-bold mb-0 th-heading">Sponsorship &amp; Grants Registry</h2>
    <span class="small text-muted">AES-256-GCM Encrypted Bank / Liaison Vault · Masked Display</span>
  </div>
  <div class="table-responsive">
    <table class="table th-table mb-0">
      <thead>
        <tr>
          <th>Sponsor / Partner</th>
          <th>Tier</th>
          <th>Sponsored Event</th>
          <th>Type</th>
          <th>Status</th>
          <th class="text-end">Pledged</th>
          <th class="text-end">Received</th>
          <th>Masked Liaison / Bank</th>
          <th>Action</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($sponsorRows as $row): ?>
          <?php
            $sp = $row['sponsorship'];
            $tierCls = $tierBadgeMap[$sp->getTier()] ?? 'neutral';
            $stMeta = $statusBadgeMap[$sp->getPaymentStatus()] ?? ['class' => 'coral', 'label' => ucfirst($sp->getPaymentStatus()), 'filter' => 'pending'];
            $filterTag = $sp->getContributionType() === 'in_kind' ? trim($stMeta['filter'] . ' inkind') : $stMeta['filter'];
            $searchBlob = strtolower($sp->getOrganizationName() . ' ' . $sp->getTier() . ' ' . ($sp->getMouReference() ?? '') . ' ' . $row['event_title'] . ' ' . $sp->getSponsorCode());
          ?>
          <tr class="sponsor-filter-item" data-filter-tags="<?php echo $e($filterTag); ?>" data-search-text="<?php echo $e($searchBlob); ?>">
            <td>
              <div class="fw-semibold"><?php echo $e($sp->getOrganizationName()); ?></div>
              <div class="small text-muted th-num"><?php echo $e($sp->getSponsorCode()); ?> · <?php echo $e($sp->getMouReference() ?? 'No MOU ref'); ?></div>
            </td>
            <td><span class="th-badge <?php echo $e($tierCls); ?>"><?php echo $e(ucfirst($sp->getTier())); ?></span></td>
            <td><?php echo $e($row['event_title']); ?></td>
            <td><?php echo $sp->getContributionType() === 'in_kind' ? 'In-Kind' : 'Cash'; ?></td>
            <td><span class="th-badge <?php echo $e($stMeta['class']); ?>"><?php echo $e($stMeta['label']); ?></span></td>
            <td class="text-end th-num"><?php echo $e(Money::formatMyr($sp->getPledgedAmount())); ?></td>
            <td class="text-end th-num fw-bold <?php echo $sp->getPaymentStatus() === 'paid' ? 'text-success' : ($sp->getPaymentStatus() === 'partial' ? 'text-warning' : ''); ?>">
              <?php echo $e(Money::formatMyr((string) $row['received_amount'])); ?>
            </td>
            <td class="small">
              <div><?php echo $e($sp->getLiaisonEmailMasked() ?? '-'); ?></div>
              <div class="text-muted th-num"><?php echo $e(trim(($sp->getBankName() ?? '') . ' ' . ($sp->getBankAccountMasked() ?? '-'))); ?></div>
            </td>
            <td>
              <button type="button" class="btn btn-sm btn-th-outline open-sponsor-detail" data-sponsor-id="<?php echo (int) $sp->getId(); ?>">Details</button>
            </td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
  <div id="sponsorEmptyState" class="p-5 text-center text-muted d-none">
    <i class="bi bi-award fs-2 d-block mb-2"></i>
    No sponsorship records match your current search or status filter.
  </div>
</div>

<!-- Sponsor Details + Payment Tranche + On-Demand Decryption Modal -->
<div class="modal fade" id="sponsorDetailModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered modal-lg">
    <div class="modal-content border-0 rounded-4 shadow-lg">
      <div class="modal-header border-bottom px-4 py-3">
        <div>
          <div id="spTier" class="th-kicker">Tier</div>
          <h5 id="spName" class="modal-title fw-bold th-heading">Sponsor</h5>
        </div>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body p-4">
        <div class="d-flex justify-content-between align-items-center mb-3">
          <span class="text-muted small">MOU Reference: <strong id="spMou" class="th-num text-dark"></strong></span>
          <span id="spStatusBadge" class="th-badge"></span>
        </div>

        <div class="row g-2 mb-3">
          <div class="col-6">
            <div class="p-3 rounded-3 bg-light">
              <div class="small text-muted">Pledged</div>
              <div id="spPledged" class="fw-bold th-num fs-5"></div>
            </div>
          </div>
          <div class="col-6">
            <div class="p-3 rounded-3 bg-light">
              <div class="small text-muted">Received / Fulfilled</div>
              <div id="spPaid" class="fw-bold th-num fs-5 text-success"></div>
            </div>
          </div>
        </div>

        <ul class="list-unstyled small d-flex flex-column gap-2 mb-3">
          <li><strong>Liaison Contact:</strong> <span id="spContact"></span> (<span id="spEmail" class="th-num"></span>)</li>
          <li><strong>Masked Banking Reference:</strong> <span id="spBank" class="th-num"></span></li>
          <li><strong>Sponsored Event:</strong> <span id="spEvent"></span></li>
          <li><strong>Deliverables &amp; Remarks:</strong> <span id="spNotes"></span></li>
        </ul>

        <!-- Treasurer On-Demand Decryption Box -->
        <div id="spDecryptZone" class="p-3 rounded-3 border bg-light-subtle mb-3 d-none">
          <div class="d-flex flex-wrap justify-content-between align-items-center gap-2">
            <div>
              <div class="fw-semibold small"><i class="bi bi-shield-lock me-1 text-primary"></i>AES-256-GCM Encrypted Banking &amp; Contact Payload</div>
              <div class="small text-muted">Decrypted in memory on Treasurer POST request only. Cleared when modal closes.</div>
            </div>
            <button type="button" id="spDecryptBtn" class="btn btn-sm btn-outline-primary">Decrypt Banking Details</button>
          </div>
          <div id="spDecryptedBox" class="mt-2 p-2 rounded bg-white border small d-none"></div>
        </div>

        <!-- Treasurer Cash Tranche Payment Form -->
        <div id="spPaymentZone" class="p-3 rounded-3 border d-none">
          <h6 class="fw-bold small mb-2"><i class="bi bi-cash-coin me-1 text-success"></i>Record Verified Cash Tranche Inflow</h6>
          <form id="recordSponsorPaymentForm" class="row g-2 align-items-end">
            <input type="hidden" name="_csrf_token" value="<?php echo $e($csrfToken); ?>" />
            <input type="hidden" id="spPaymentSponsorId" name="sponsor_id" value="" />
            <div class="col-sm-3">
              <label class="form-label small mb-1">Amount (RM)</label>
              <input type="number" step="0.01" min="0.01" name="amount" class="form-control form-control-sm" required />
            </div>
            <div class="col-sm-3">
              <label class="form-label small mb-1">Channel</label>
              <select name="payment_channel" class="form-select form-select-sm">
                <option value="bank">Bank / DuitNow</option>
                <option value="petty_cash">Petty Cash</option>
              </select>
            </div>
            <div class="col-sm-4">
              <label class="form-label small mb-1">Bank / Receipt Ref</label>
              <input type="text" name="external_reference" class="form-control form-control-sm" placeholder="e.g., DN-2026-8821" />
            </div>
            <div class="col-sm-2">
              <button type="submit" class="btn btn-sm btn-th-primary w-100">Post Cash</button>
            </div>
          </form>
        </div>
      </div>
      <div class="modal-footer border-top px-4 py-3">
        <button type="button" class="btn btn-th-outline" data-bs-dismiss="modal">Close</button>
      </div>
    </div>
  </div>
</div>

<!-- New Sponsorship Modal -->
<div class="modal fade" id="newSponsorModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered modal-lg">
    <div class="modal-content border-0 rounded-4 shadow-lg">
      <div class="modal-header border-bottom px-4 py-3">
        <div>
          <div class="th-kicker">Treasurer Partnership Registry</div>
          <h5 class="modal-title fw-bold th-heading">Record New Sponsorship</h5>
        </div>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <form id="createSponsorForm">
        <input type="hidden" name="_csrf_token" value="<?php echo $e($csrfToken); ?>" />
        <div class="modal-body p-4">
          <div class="row g-3 mb-3">
            <div class="col-md-6">
              <label class="form-label small fw-semibold">Sponsor Organization Name</label>
              <input type="text" name="organization_name" class="form-control" placeholder="e.g., CloudWave Technologies Sdn Bhd" required />
            </div>
            <div class="col-md-3">
              <label class="form-label small fw-semibold">Tier</label>
              <select name="tier" class="form-select">
                <option value="platinum">Platinum</option>
                <option value="gold">Gold</option>
                <option value="silver" selected>Silver</option>
                <option value="bronze">Bronze</option>
              </select>
            </div>
            <div class="col-md-3">
              <label class="form-label small fw-semibold">Contribution Type</label>
              <select name="contribution_type" class="form-select">
                <option value="cash">Cash</option>
                <option value="in_kind">In-Kind</option>
              </select>
            </div>
          </div>

          <div class="row g-3 mb-3">
            <div class="col-md-3">
              <label class="form-label small fw-semibold">Pledged Amount (RM)</label>
              <input type="number" step="0.01" min="1" name="pledged_amount" class="form-control" required />
            </div>
            <div class="col-md-3">
              <label class="form-label small fw-semibold">Initial Paid (RM)</label>
              <input type="number" step="0.01" min="0" name="initial_payment_amount" value="0.00" class="form-control" />
            </div>
            <div class="col-md-6">
              <label class="form-label small fw-semibold">Target Event (or Society Pool)</label>
              <select name="event_budget_id" class="form-select">
                <option value="">General Society Pool</option>
                <?php foreach ($events as $ev): ?>
                  <option value="<?php echo (int) $ev->getId(); ?>"><?php echo $e($ev->getEventTitleSnapshot() . ' (' . $ev->getBudgetCode() . ')'); ?></option>
                <?php endforeach; ?>
              </select>
            </div>
          </div>

          <div class="row g-3 mb-3">
            <div class="col-md-4">
              <label class="form-label small fw-semibold">MOU / Contract Ref</label>
              <input type="text" name="mou_reference" class="form-control" placeholder="MOU-CSS-2026-09" />
            </div>
            <div class="col-md-4">
              <label class="form-label small fw-semibold">Liaison Contact Name</label>
              <input type="text" name="liaison_name" class="form-control" placeholder="Contact person" />
            </div>
            <div class="col-md-4">
              <label class="form-label small fw-semibold">Liaison Email (Encrypted)</label>
              <input type="email" name="liaison_email" class="form-control" placeholder="partner@company.com" />
            </div>
          </div>

          <div class="row g-3 mb-3">
            <div class="col-md-4">
              <label class="form-label small fw-semibold">Liaison Phone (Encrypted)</label>
              <input type="text" name="liaison_phone" class="form-control" placeholder="012-3456789" />
            </div>
            <div class="col-md-4">
              <label class="form-label small fw-semibold">Sponsor Bank Name</label>
              <input type="text" name="bank_name" class="form-control" placeholder="Maybank / CIMB / Public Bank" />
            </div>
            <div class="col-md-4">
              <label class="form-label small fw-semibold">Bank Account (AES-256-GCM Encrypted)</label>
              <input type="text" name="bank_account_number" class="form-control" placeholder="Masked cleanly on display" />
            </div>
          </div>

          <div class="mb-0">
            <label class="form-label small fw-semibold">Deliverables &amp; Sponsorship Terms</label>
            <textarea name="deliverables_notes" class="form-control" rows="2" placeholder="Banner placement, booth space, or disbursement terms..."></textarea>
          </div>
        </div>
        <div class="modal-footer border-top px-4 py-3">
          <button type="button" class="btn btn-th-outline" data-bs-dismiss="modal">Cancel</button>
          <button type="submit" class="btn btn-th-primary">Save Encrypted Sponsorship</button>
        </div>
      </form>
    </div>
  </div>
</div>
