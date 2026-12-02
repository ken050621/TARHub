<?php
/**
 * Module 5 Page 4 View: Expense Claims & Review Queue
 *
 * Implements the split-pane Post-Event Expense Claim workspace backed by
 * ExpenseClaim State Pattern workflows, category overrun warnings, masked/AES
 * payout banking protection, secure receipt upload/preview, and audit history.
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

$selectedClaim = null;
if (!empty($claimViews)) {
    foreach ($claimViews as $cv) {
        if ($initialClaimCode !== '' && strcasecmp((string) $cv['claim_code'], $initialClaimCode) === 0) {
            $selectedClaim = $cv;
            break;
        }
    }
    if ($selectedClaim === null) {
        $selectedClaim = $claimViews[0];
    }
}

$statusMetaMap = [
    'submitted'           => ['badge' => 'info',    'label' => 'Submitted',           'filter' => 'pending'],
    'amendment_requested' => ['badge' => 'warning', 'label' => 'Amendment Requested', 'filter' => 'pending'],
    'approved'            => ['badge' => 'teal',    'label' => 'Approved',            'filter' => 'approved'],
    'reimbursed'          => ['badge' => 'success', 'label' => 'Reimbursed',          'filter' => 'reimbursed'],
    'rejected'            => ['badge' => 'danger',  'label' => 'Rejected',            'filter' => 'rejected'],
];

$budgetLineMapJson = [];
foreach ($budgets as $b) {
    $lines = [];
    foreach ($b->getLineItems() ?? [] as $li) {
        $lines[] = [
            'id'               => (int) $li->getId(),
            'category_name'    => $li->getCategoryName(),
            'allocated_amount' => $li->getAllocatedAmount(),
        ];
    }
    $budgetLineMapJson[(int) $b->getId()] = $lines;
}

$claimsPayloadJson = json_encode($claimViews, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT);
$budgetLinesJson = json_encode($budgetLineMapJson, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT);

$submittedStep = $stepper['submitted'] ?? ['count' => 0, 'total' => '0.00'];
$amendStep = $stepper['amendment_requested'] ?? ['count' => 0, 'total' => '0.00'];
$approvedStep = $stepper['approved'] ?? ['count' => 0, 'total' => '0.00'];
$reimbursedStep = $stepper['reimbursed'] ?? ['count' => 0, 'total' => '0.00'];

$initials = static function (string $name): string {
    $parts = preg_split('/\s+/', trim($name)) ?: [];
    $out = '';
    foreach (array_slice($parts, 0, 2) as $p) {
        if ($p !== '') {
            $out .= strtoupper(substr($p, 0, 1));
        }
    }
    return $out !== '' ? $out : 'CL';
};
?>

<div class="th-page-header">
  <div>
    <div class="th-kicker">Post-Event Reimbursement &amp; Receipt Audit</div>
    <h1 class="th-page-title">Expense Claims &amp; Review</h1>
    <p class="text-muted mb-0 small">Verify supporting tax receipts, inspect live event budget impact, enforce State Pattern approvals, and settle approved payouts.</p>
  </div>
  <div class="d-flex gap-2">
    <button type="button" class="btn btn-th-primary" data-bs-toggle="modal" data-bs-target="#submitClaimModal">
      <i class="bi bi-file-earmark-plus me-1"></i>Submit Expense Claim
    </button>
  </div>
</div>

<!-- 4-Stage Claim Lifecycle Stepper -->
<div class="th-stepper mb-4">
  <div class="th-step-box">
    <span class="th-step-num" style="background:var(--th-info-soft);color:var(--th-info)">1</span>
    <div>
      <div class="fw-bold small">Submitted</div>
      <div class="small text-muted th-num"><?php echo (int) $submittedStep['count']; ?> pending (<?php echo $e(Money::formatMyr((string) $submittedStep['total'])); ?>)</div>
    </div>
  </div>
  <div class="th-step-box">
    <span class="th-step-num" style="background:var(--th-warning-soft);color:var(--th-warning)">2</span>
    <div>
      <div class="fw-bold small">Amendment Req.</div>
      <div class="small text-muted th-num"><?php echo (int) $amendStep['count']; ?> awaiting fix (<?php echo $e(Money::formatMyr((string) $amendStep['total'])); ?>)</div>
    </div>
  </div>
  <div class="th-step-box">
    <span class="th-step-num" style="background:var(--th-teal-soft);color:var(--th-teal)">3</span>
    <div>
      <div class="fw-bold small">Approved</div>
      <div class="small text-muted th-num"><?php echo (int) $approvedStep['count']; ?> ready payout (<?php echo $e(Money::formatMyr((string) $approvedStep['total'])); ?>)</div>
    </div>
  </div>
  <div class="th-step-box">
    <span class="th-step-num" style="background:var(--th-success-soft);color:var(--th-success)"><i class="bi bi-check-lg"></i></span>
    <div>
      <div class="fw-bold small">Reimbursed</div>
      <div class="small text-muted th-num"><?php echo (int) $reimbursedStep['count']; ?> settled (<?php echo $e(Money::formatMyr((string) $reimbursedStep['total'])); ?>)</div>
    </div>
  </div>
</div>

<!-- Split-Pane Claims Workspace -->
<div class="row g-4">
  <!-- Left Queue List -->
  <div class="col-lg-5 col-xl-4">
    <div class="th-card p-3 mb-3">
      <div class="th-pill-bar mb-3" data-filter-group=".claim-filter-item" data-search-input="claimSearchInput" data-empty-state="claimEmptyState">
        <button type="button" class="th-filter-pill active" data-filter-value="all">All (<?php echo count($claimViews); ?>)</button>
        <button type="button" class="th-filter-pill" data-filter-value="pending">Pending</button>
        <button type="button" class="th-filter-pill" data-filter-value="approved">Approved</button>
        <button type="button" class="th-filter-pill" data-filter-value="reimbursed">Reimbursed</button>
        <button type="button" class="th-filter-pill" data-filter-value="rejected">Rejected</button>
      </div>
      <div class="th-search-pill">
        <i class="bi bi-search th-search-icon"></i>
        <input id="claimSearchInput" data-page-search type="search" class="form-control" placeholder="Filter by claim code, student, or category..." />
      </div>
    </div>

    <div id="claimsQueueList" class="d-flex flex-column gap-2">
      <?php foreach ($claimViews as $cv): ?>
        <?php
          $meta = $statusMetaMap[$cv['status']] ?? ['badge' => 'info', 'label' => ucfirst((string) $cv['status']), 'filter' => 'pending'];
          $isActive = $selectedClaim !== null && (int) $selectedClaim['id'] === (int) $cv['id'];
          $searchBlob = strtolower((string) $cv['claim_code'] . ' ' . $cv['title'] . ' ' . $cv['claimant_name'] . ' ' . $cv['event_title'] . ' ' . $cv['category_label']);
        ?>
        <button type="button"
          class="th-claim-item text-start claim-filter-item <?php echo $isActive ? 'active' : ''; ?>"
          data-claim-id="<?php echo (int) $cv['id']; ?>"
          data-claim-code="<?php echo $e((string) $cv['claim_code']); ?>"
          data-filter-tags="<?php echo $e($meta['filter']); ?>"
          data-search-text="<?php echo $e($searchBlob); ?>">
          <div class="d-flex justify-content-between align-items-center mb-1 gap-1 flex-wrap">
            <span class="small fw-bold text-primary th-num"><?php echo $e((string) $cv['claim_code']); ?></span>
            <div class="d-flex align-items-center gap-1">
              <?php if (!empty($cv['category_overrun_warning'])): ?>
                <span class="badge bg-warning text-dark" style="font-size:.66rem">Category Overrun</span>
              <?php endif; ?>
              <span class="th-badge <?php echo $e($meta['badge']); ?>"><?php echo $e($meta['label']); ?></span>
            </div>
          </div>
          <div class="fw-bold small mb-1"><?php echo $e((string) $cv['title']); ?></div>
          <div class="d-flex justify-content-between small text-muted gap-2">
            <span class="text-truncate"><?php echo $e((string) $cv['claimant_name']); ?> · <?php echo $e((string) $cv['category_label']); ?></span>
            <strong class="text-dark th-num"><?php echo $e(Money::formatMyr((string) $cv['amount'])); ?></strong>
          </div>
        </button>
      <?php endforeach; ?>
    </div>

    <div id="claimEmptyState" class="th-card p-5 text-center text-muted <?php echo empty($claimViews) ? '' : 'd-none'; ?>">
      <i class="bi bi-receipt fs-2 d-block mb-2"></i>
      No expense claims match your current filter.
    </div>
  </div>

  <!-- Right Claim Review Pane -->
  <div class="col-lg-7 col-xl-8">
    <?php if ($selectedClaim !== null): ?>
      <?php
        $selMeta = $statusMetaMap[$selectedClaim['status']] ?? ['badge' => 'info', 'label' => ucfirst((string) $selectedClaim['status'])];
        $selAfter = Money::sub((string) $selectedClaim['budget_remaining_before'], (string) $selectedClaim['amount']);
        $selReceipts = $selectedClaim['receipts'] ?? [];
        $firstReceipt = $selReceipts[0] ?? null;
      ?>
      <div class="th-card p-4 th-review-sticky">
        <div class="d-flex flex-wrap justify-content-between align-items-start gap-3 pb-3 border-bottom mb-3">
          <div>
            <div class="d-flex align-items-center flex-wrap gap-2 mb-1">
              <span id="rcClaimId" class="fw-bold text-primary th-num"><?php echo $e((string) $selectedClaim['claim_code']); ?></span>
              <span id="rcStatusBadge" class="th-badge <?php echo $e($selMeta['badge']); ?>"><?php echo $e($selMeta['label']); ?></span>
              <span id="rcOverrunBadge" class="badge bg-warning text-dark <?php echo !empty($selectedClaim['category_overrun_warning']) ? '' : 'd-none'; ?>">Category Cap Exceeded</span>
            </div>
            <h2 id="rcTitle" class="h5 fw-bold mb-1 th-heading"><?php echo $e((string) $selectedClaim['title']); ?></h2>
            <div id="rcSubmitted" class="small text-muted">Submitted <?php echo $e((string) ($selectedClaim['submitted_at'] ?? '-')); ?></div>
          </div>
          <div class="text-end">
            <div class="small text-muted">Claim Amount</div>
            <div id="rcAmount" class="fs-4 fw-bold th-num" style="color:var(--th-coral)"><?php echo $e(Money::formatMyr((string) $selectedClaim['amount'])); ?></div>
          </div>
        </div>

        <!-- Category Overrun Warning Alert -->
        <div id="rcOverrunAlert" class="alert alert-warning small py-2 mb-3 <?php echo !empty($selectedClaim['category_overrun_warning']) ? '' : 'd-none'; ?>">
          <i class="bi bi-exclamation-triangle-fill me-1"></i>
          <strong>Category Overrun Flagged:</strong> Overall event budget remains sufficient, but this claim exceeds the allocated line-item category cap. Approving will persist an audit warning, or the Treasurer may reallocate category caps on Event Budget Allocation first.
        </div>

        <!-- Claimant & Budget Impact Grid -->
        <div class="row g-3 mb-4">
          <div class="col-md-6">
            <div class="p-3 rounded-3 bg-light h-100">
              <div class="small text-muted mb-2">Claimant &amp; Payout Details (Masked)</div>
              <div class="d-flex align-items-center gap-2 mb-2">
                <div id="rcAvatar" class="th-avatar" style="width:36px;height:36px;font-size:.82rem"><?php echo $e($initials((string) $selectedClaim['claimant_name'])); ?></div>
                <div>
                  <div id="rcClaimant" class="fw-bold small"><?php echo $e((string) $selectedClaim['claimant_name']); ?></div>
                  <div id="rcStudentId" class="small text-muted th-num"><?php echo $e((string) ($selectedClaim['claimant_student_id'] ?? 'ID on file')); ?></div>
                </div>
              </div>
              <div class="small d-flex flex-wrap align-items-center justify-content-between gap-2">
                <span>Payout: <strong id="rcBank" class="th-num"><?php echo $e(trim(($selectedClaim['payout_bank_name'] ?? 'Bank') . ' ' . ($selectedClaim['payout_account_masked'] ?? '-'))); ?></strong></span>
                <button type="button" id="rcDecryptPayoutBtn" class="btn btn-sm btn-outline-primary py-0 px-2 <?php echo !empty($selectedClaim['can_decrypt_payout']) ? '' : 'd-none'; ?>">Decrypt Account</button>
              </div>
              <div id="rcDecryptedPayoutBox" class="mt-2 p-2 bg-white border rounded small d-none"></div>
            </div>
          </div>
          <div class="col-md-6">
            <div class="p-3 rounded-3 bg-light h-100">
              <div class="small text-muted mb-2">Event Budget Impact</div>
              <div class="small fw-semibold mb-1" id="rcEvent"><?php echo $e((string) $selectedClaim['event_title']); ?></div>
              <div class="small text-muted mb-2">Category: <strong id="rcCategory" class="text-dark"><?php echo $e((string) $selectedClaim['category_label']); ?></strong></div>
              <div class="d-flex justify-content-between small">
                <span>Before Claim: <strong id="rcBudgetBefore" class="th-num"><?php echo $e(Money::formatMyr((string) $selectedClaim['budget_remaining_before'])); ?></strong></span>
                <span>After Claim: <strong id="rcBudgetAfter" class="th-num <?php echo Money::compare($selAfter, '0.00') < 0 ? 'text-danger' : 'text-success'; ?>"><?php echo $e(Money::formatMyr($selAfter)); ?></strong></span>
              </div>
            </div>
          </div>
        </div>

        <!-- Supporting Tax Receipt Preview Area -->
        <div class="mb-3">
          <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2">
            <div class="small fw-semibold d-flex align-items-center gap-2">
              <i class="bi bi-file-earmark-check text-primary"></i>
              <span id="rcFileName"><?php echo $e($firstReceipt['original_filename'] ?? 'No supporting receipt attached'); ?></span>
              <span id="rcReceiptTypeBadge" class="badge bg-secondary-subtle text-dark">
                <?php echo $firstReceipt !== null ? (!empty($firstReceipt['is_demo_placeholder']) ? 'Demo Placeholder' : 'Verified Upload') : 'None'; ?>
              </span>
            </div>
            <div class="d-flex gap-2">
              <a id="rcDownloadLink" href="<?php echo $firstReceipt !== null && empty($firstReceipt['is_demo_placeholder']) ? $e($assetBase . $firstReceipt['download_url']) : '#'; ?>" target="_blank" rel="noopener" class="btn btn-sm btn-light border <?php echo ($firstReceipt !== null && empty($firstReceipt['is_demo_placeholder'])) ? '' : 'd-none'; ?>">
                <i class="bi bi-download me-1"></i>Download
              </a>
              <button type="button" id="toggleReceiptZoom" class="btn btn-sm btn-light border"><i class="bi bi-zoom-in me-1"></i>Zoom 125%</button>
              <button type="button" class="btn btn-sm btn-light border" data-bs-toggle="modal" data-bs-target="#fullReceiptModal"><i class="bi bi-arrows-fullscreen me-1"></i>Expand</button>
            </div>
          </div>

          <div id="rcReceiptTabs" class="d-flex flex-wrap gap-1 mb-2 <?php echo count($selReceipts) > 1 ? '' : 'd-none'; ?>"></div>

          <div class="th-receipt-stage">
            <div id="receiptPaperPreview" class="th-receipt-paper">
            <?php if ($firstReceipt === null): ?>
              <div class="text-center text-muted py-4 small">No receipt uploaded for this claim yet.</div>
            <?php elseif (!empty($firstReceipt['is_demo_placeholder'])): ?>
              <div class="text-center border-bottom pb-2 mb-2">
                <span class="badge bg-info-subtle text-dark mb-2">Demo Seed Metadata Placeholder (No Physical Disk File)</span>
                <div class="fw-bold"><?php echo $e((string) ($firstReceipt['merchant_name'] ?? 'Campus Supplier / Merchant')); ?></div>
                <div class="text-muted small">Invoice No: <?php echo $e((string) ($firstReceipt['invoice_number'] ?? '-')); ?> · Date: <?php echo $e((string) ($firstReceipt['invoice_date'] ?? '-')); ?></div>
              </div>
              <div class="d-flex justify-content-between small"><span>Original Filename:</span><span class="th-num"><?php echo $e((string) $firstReceipt['original_filename']); ?></span></div>
              <div class="d-flex justify-content-between small"><span>Declared Claim Total:</span><strong class="th-num"><?php echo $e(Money::formatMyr((string) $selectedClaim['amount'])); ?></strong></div>
              <div class="small text-muted mt-2">Real receipt uploads go to protected `storage/receipts/` and stream via authorized `/receipts/{id}`.</div>
            <?php else: ?>
              <?php if (str_starts_with((string) $firstReceipt['mime_type'], 'image/')): ?>
                <img src="<?php echo $e($assetBase . $firstReceipt['download_url']); ?>" alt="Uploaded tax receipt" class="img-fluid rounded border d-block mx-auto" style="max-height:280px" />
              <?php else: ?>
                <iframe src="<?php echo $e($assetBase . $firstReceipt['download_url']); ?>" title="PDF Receipt Preview" style="width:100%;height:280px;border:1px solid #e2e8f0;border-radius:8px;background:#fff"></iframe>
              <?php endif; ?>
            <?php endif; ?>
            </div>
          </div>
        </div>

        <!-- Justification & Treasurer Remarks -->
        <div class="p-3 rounded-3 bg-light mb-3 small">
          <strong>Claimant Note:</strong> <span id="rcNote"><?php echo $e((string) ($selectedClaim['claimant_note'] ?? '-')); ?></span>
          <div id="rcTreasurerRemarksRow" class="mt-1 <?php echo !empty($selectedClaim['treasurer_remarks']) ? '' : 'd-none'; ?>">
            <strong>Treasurer Remarks:</strong> <span id="rcTreasurerRemarks"><?php echo $e((string) ($selectedClaim['treasurer_remarks'] ?? '')); ?></span>
          </div>
        </div>

        <!-- Audit Trail Timeline -->
        <div class="mb-3">
          <div class="small fw-bold mb-2"><i class="bi bi-clock-history me-1"></i>Claim State Transition History</div>
          <div id="rcHistoryTimeline" class="d-flex flex-column gap-1 small">
            <?php foreach ($selectedClaim['history'] ?? [] as $hist): ?>
              <div class="d-flex justify-content-between border-start border-2 border-primary ps-2 py-1">
                <span>
                  <span class="fw-semibold"><?php echo $e((string) (($hist['from_status'] ?? 'new') . ' → ' . $hist['to_status'])); ?></span>
                  <span class="text-muted">(<?php echo $e((string) $hist['actor_role']); ?>)</span>
                  <?php if (!empty($hist['remarks'])): ?> · <?php echo $e((string) $hist['remarks']); ?><?php endif; ?>
                </span>
                <span class="text-muted th-num"><?php echo $e((string) $hist['created_at']); ?></span>
              </div>
            <?php endforeach; ?>
          </div>
        </div>

        <!-- Role- & State-Aware Workflow Action Zone -->
        <div id="rcActionZone" class="border-top pt-3">
          <div id="rcRemarksWrap" class="mb-2 <?php echo (!empty($selectedClaim['can_review']) || !empty($selectedClaim['can_reimburse'])) ? '' : 'd-none'; ?>">
            <label for="rcActionRemarks" class="form-label small fw-semibold mb-1">Review / Audit Remarks</label>
            <input type="text" id="rcActionRemarks" class="form-control form-control-sm" placeholder="Required when requesting amendment or rejecting claim..." />
          </div>

          <div id="rcReviewButtons" class="d-flex flex-wrap gap-2 <?php echo !empty($selectedClaim['can_review']) ? '' : 'd-none'; ?>">
            <button type="button" class="btn btn-th-primary" data-claim-action="approve"><i class="bi bi-check-lg me-1"></i>Approve Claim</button>
            <button type="button" class="btn btn-warning text-dark fw-semibold" data-claim-action="request-amendment"><i class="bi bi-arrow-counterclockwise me-1"></i>Request Amendment</button>
            <button type="button" class="btn btn-outline-danger" data-claim-action="reject"><i class="bi bi-x-lg me-1"></i>Reject</button>
          </div>

          <div id="rcReimburseZone" class="p-3 rounded-3 bg-light border <?php echo !empty($selectedClaim['can_reimburse']) ? '' : 'd-none'; ?>">
            <div class="row g-2 align-items-end">
              <div class="col-sm-4">
                <label class="form-label small mb-1 fw-semibold">Payout Channel</label>
                <select id="rcReimburseChannel" class="form-select form-select-sm">
                  <option value="bank">Bank / DuitNow Transfer</option>
                  <option value="petty_cash">Society Petty Cash</option>
                </select>
              </div>
              <div class="col-sm-4">
                <label class="form-label small mb-1 fw-semibold">Transfer / Receipt Ref</label>
                <input type="text" id="rcReimburseRef" class="form-control form-control-sm" placeholder="e.g., DN-2026-9910" />
              </div>
              <div class="col-sm-4">
                <button type="button" class="btn btn-success btn-sm w-100 fw-semibold" data-claim-action="reimburse"><i class="bi bi-cash-stack me-1"></i>Mark Reimbursed</button>
              </div>
            </div>
          </div>

          <form id="resubmitClaimForm" enctype="multipart/form-data" class="p-3 rounded-3 bg-light border mb-2 <?php echo !empty($selectedClaim['can_resubmit']) ? '' : 'd-none'; ?>">
            <input type="hidden" name="_csrf_token" value="<?php echo $e($csrfToken); ?>" />
            <div class="fw-semibold small mb-2"><i class="bi bi-pencil-square me-1"></i>Resubmit Amended Claim</div>
            <div class="row g-2 align-items-end">
              <div class="col-sm-5">
                <label class="form-label small mb-1">Clarification Note</label>
                <input type="text" name="note" class="form-control form-control-sm" placeholder="Explain receipt update..." />
              </div>
              <div class="col-sm-4">
                <label class="form-label small mb-1">Updated Receipt (JPG/PNG/PDF)</label>
                <input type="file" name="receipt" class="form-control form-control-sm" accept="image/jpeg,image/png,image/webp,application/pdf" />
              </div>
              <div class="col-sm-3">
                <button type="submit" class="btn btn-th-primary btn-sm w-100">Resubmit Claim</button>
              </div>
            </div>
          </form>

          <form id="attachReceiptForm" enctype="multipart/form-data" class="mt-2 <?php echo !empty($selectedClaim['can_upload_receipt']) ? '' : 'd-none'; ?>">
            <input type="hidden" name="_csrf_token" value="<?php echo $e($csrfToken); ?>" />
            <div class="d-flex flex-wrap align-items-center gap-2">
              <input type="file" name="receipt" class="form-control form-control-sm" style="max-width:290px" accept="image/jpeg,image/png,image/webp,application/pdf" required />
              <button type="submit" class="btn btn-sm btn-th-outline"><i class="bi bi-upload me-1"></i>Upload Additional Receipt</button>
            </div>
          </form>

          <div id="rcAuthHint" class="small text-muted mt-2 <?php echo (empty($selectedClaim['can_review']) && empty($selectedClaim['can_reimburse']) && empty($selectedClaim['can_resubmit'])) ? '' : 'd-none'; ?>">
            <i class="bi bi-lock me-1"></i>
            <?php if ($currentUser === null): ?>
              Workflow transitions and secure receipt downloads require an authenticated Module 1 session (Treasurer for review/payout; claim owner for amendment resubmission).
            <?php else: ?>
              No further workflow actions permitted for your role on status <strong><?php echo $e($selMeta['label']); ?></strong> (self-approval and reopening terminal states are blocked).
            <?php endif; ?>
          </div>
        </div>
      </div>
    <?php else: ?>
      <div class="th-card p-5 text-center text-muted">No expense claims found for this society yet.</div>
    <?php endif; ?>
  </div>
</div>

<!-- Fullscreen Receipt Lightbox Modal -->
<div class="modal fade" id="fullReceiptModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered modal-lg">
    <div class="modal-content border-0 rounded-4 shadow-lg">
      <div class="modal-header border-bottom px-4 py-3">
        <h5 class="modal-title fw-bold th-heading">Supporting Receipt Preview</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body p-4 bg-light"><div id="modalReceiptContent"></div></div>
    </div>
  </div>
</div>

<!-- Submit Expense Claim Modal -->
<div class="modal fade" id="submitClaimModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered modal-lg">
    <div class="modal-content border-0 rounded-4 shadow-lg">
      <div class="modal-header border-bottom px-4 py-3">
        <div>
          <div class="th-kicker">Post-Event Claim Submission</div>
          <h5 class="modal-title fw-bold th-heading">Submit Expense Claim</h5>
        </div>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <form id="submitClaimForm" enctype="multipart/form-data">
        <input type="hidden" name="_csrf_token" value="<?php echo $e($csrfToken); ?>" />
        <div class="modal-body p-4">
          <div class="row g-3 mb-3">
            <div class="col-md-7">
              <label class="form-label small fw-semibold">Claim Title / Expense Purpose</label>
              <input type="text" name="title" class="form-control" placeholder="e.g., Stage Banner & Printing Materials" required />
            </div>
            <div class="col-md-5">
              <label class="form-label small fw-semibold">Claim Amount (RM)</label>
              <input type="number" step="0.01" min="0.01" name="amount" class="form-control" placeholder="0.00" required />
            </div>
          </div>

          <div class="row g-3 mb-3">
            <div class="col-md-6">
              <label class="form-label small fw-semibold">Approved Event Budget</label>
              <select name="event_budget_id" id="claimEventSelect" class="form-select" required>
                <option value="">Select event...</option>
                <?php foreach ($budgets as $b): ?>
                  <option value="<?php echo (int) $b->getId(); ?>"><?php echo $e($b->getEventTitleSnapshot() . ' (' . $b->getBudgetCode() . ')'); ?></option>
                <?php endforeach; ?>
              </select>
            </div>
            <div class="col-md-6">
              <label class="form-label small fw-semibold">Budget Category Line Item</label>
              <select name="budget_line_item_id" id="claimCategorySelect" class="form-select">
                <option value="">Select event first...</option>
              </select>
            </div>
          </div>

          <div class="row g-3 mb-3">
            <div class="col-md-4">
              <label class="form-label small fw-semibold">Student ID (Snapshot)</label>
              <input type="text" name="student_id" class="form-control" placeholder="e.g., 24WMR10234" />
            </div>
            <div class="col-md-4">
              <label class="form-label small fw-semibold">Payout Bank Name</label>
              <input type="text" name="payout_bank_name" class="form-control" placeholder="e.g., Public Bank" />
            </div>
            <div class="col-md-4">
              <label class="form-label small fw-semibold">Bank Account (AES Encrypted)</label>
              <input type="text" name="payout_account_number" class="form-control" placeholder="Stored AES-256-GCM encrypted" />
            </div>
          </div>

          <div class="row g-3 mb-3">
            <div class="col-md-6">
              <label class="form-label small fw-semibold">Supporting Receipt (JPG, PNG, WebP or PDF &le; 5MB)</label>
              <input type="file" name="receipt" class="form-control" accept="image/jpeg,image/png,image/webp,application/pdf" />
            </div>
            <div class="col-md-3">
              <label class="form-label small fw-semibold">Merchant Name</label>
              <input type="text" name="merchant_name" class="form-control" placeholder="Vendor / Supplier" />
            </div>
            <div class="col-md-3">
              <label class="form-label small fw-semibold">Invoice Number</label>
              <input type="text" name="invoice_number" class="form-control" placeholder="INV-..." />
            </div>
          </div>

          <div class="mb-0">
            <label class="form-label small fw-semibold">Claimant Justification Note</label>
            <textarea name="claimant_note" class="form-control" rows="2" placeholder="Explain necessity of expenditure for event operations..."></textarea>
          </div>
        </div>
        <div class="modal-footer border-top px-4 py-3">
          <button type="button" class="btn btn-th-outline" data-bs-dismiss="modal">Cancel</button>
          <button type="submit" class="btn btn-th-primary">Submit Claim</button>
        </div>
      </form>
    </div>
  </div>
</div>

<script type="application/json" id="tarhubClaimsJson"><?php echo $claimsPayloadJson ?: '[]'; ?></script>
<script type="application/json" id="tarhubBudgetLinesJson"><?php echo $budgetLinesJson ?: '{}'; ?></script>
