<?php
declare(strict_types=1);

use App\Entities\EventProposal;
use App\Security\AuthenticatedUser;
use Core\Money;

if (!defined('TARHUB_ROOT')) {
    http_response_code(403);
    exit('Direct access forbidden.');
}

$baseUrl = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '')), '/');
$assetBase = ($baseUrl === '' || $baseUrl === '/') ? '' : $baseUrl;
$statusLabels = [
    EventProposal::STAGE_ADVISOR => 'Awaiting Society Advisor',
    EventProposal::STAGE_FINANCE => 'Awaiting Finance',
    EventProposal::STAGE_HEP => 'Awaiting Student Affairs / HEP',
    EventProposal::STATUS_APPROVED => 'Approved',
    EventProposal::STATUS_REJECTED => 'Rejected',
];
$userRole = $currentUser->getRole();
$roleForStage = [
    EventProposal::STAGE_ADVISOR => [AuthenticatedUser::ROLE_STAFF_ADVISOR],
    EventProposal::STAGE_FINANCE => [AuthenticatedUser::ROLE_TREASURER, AuthenticatedUser::ROLE_FINANCE_OFFICER],
    EventProposal::STAGE_HEP => [AuthenticatedUser::ROLE_STUDENT_AFFAIRS, AuthenticatedUser::ROLE_HEP_OFFICER],
];
?>

<div class="th-page-header">
  <div>
    <div class="th-kicker">Module 2 · Event Management</div>
    <h1 class="th-page-title">Event Proposal &amp; Approval</h1>
    <p class="text-muted mb-0 small">Proposals move in sequence: Society Advisor → Finance → Student Affairs / HEP.</p>
  </div>
</div>

<div id="eventNotice" class="alert d-none" role="status" aria-live="polite"></div>

<?php if ($canSubmit): ?>
  <section class="th-card p-3 p-md-4 mb-4">
    <div class="th-kicker">New event</div>
    <h2 class="h5 fw-bold mb-3">Submit a proposal</h2>
    <?php if ($account === null): ?>
      <p class="text-muted mb-0">An active society treasury account is required before submitting proposals.</p>
    <?php else: ?>
      <form data-event-form action="<?php echo $e($assetBase); ?>/events" method="post" class="row g-3">
        <input type="hidden" name="_csrf_token" value="<?php echo $e($csrfToken); ?>">
        <div class="col-12 col-md-8">
          <label for="eventTitle" class="form-label fw-semibold">Event title</label>
          <input id="eventTitle" name="title" class="form-control" maxlength="180" required>
        </div>
        <div class="col-12 col-md-4">
          <label for="eventDate" class="form-label fw-semibold">Event date</label>
          <input id="eventDate" name="event_date" type="date" min="<?php echo $e((new DateTimeImmutable('today'))->format('Y-m-d')); ?>" class="form-control" required>
        </div>
        <div class="col-12 col-md-6">
          <label for="eventVenue" class="form-label fw-semibold">Venue</label>
          <input id="eventVenue" name="venue" class="form-control" maxlength="180" required>
        </div>
        <div class="col-6 col-md-3">
          <label for="attendance" class="form-label fw-semibold">Expected attendance</label>
          <input id="attendance" name="expected_attendance" type="number" min="1" max="100000" class="form-control" required>
        </div>
        <div class="col-6 col-md-3">
          <label for="requestedAmount" class="form-label fw-semibold">Requested funding (RM)</label>
          <input id="requestedAmount" name="requested_amount" type="number" min="0.01" step="0.01" class="form-control" required>
        </div>
        <div class="col-12">
          <label for="eventDescription" class="form-label fw-semibold">Purpose and event details</label>
          <textarea id="eventDescription" name="description" rows="3" maxlength="10000" class="form-control" required></textarea>
        </div>
        <div class="col-12">
          <button type="submit" class="btn btn-th-primary"><i class="bi bi-send me-1"></i>Submit for approval</button>
        </div>
      </form>
    <?php endif; ?>
  </section>
<?php endif; ?>

<section class="th-card overflow-hidden">
  <div class="p-3 p-md-4 d-flex flex-wrap justify-content-between align-items-center gap-2">
    <div>
      <div class="th-kicker">Society proposals</div>
      <h2 class="h5 fw-bold mb-0">Approval tracker</h2>
    </div>
    <span class="th-badge neutral"><?php echo count($proposals); ?> proposals</span>
  </div>
  <?php if ($proposals === []): ?>
    <div class="p-4 text-center text-muted">No event proposals have been submitted for this society.</div>
  <?php else: ?>
    <div class="p-3 pt-0 d-grid gap-3">
      <?php foreach ($proposals as $proposal): ?>
        <?php
          /** @var EventProposal $proposal */
          $stageRoles = $roleForStage[$proposal->getStatus()] ?? [];
          $canReview = in_array($userRole, $stageRoles, true)
              && $currentUser->getUserId() !== $proposal->getProposerUserId();
          $statusClass = $proposal->getStatus() === EventProposal::STATUS_APPROVED
              ? 'success'
              : ($proposal->getStatus() === EventProposal::STATUS_REJECTED ? 'warning' : 'teal');
        ?>
        <article class="border rounded-4 p-3 p-md-4" data-filter-item>
          <div class="d-flex flex-wrap justify-content-between align-items-start gap-2 mb-2">
            <div>
              <h3 class="h6 fw-bold mb-1"><?php echo $e($proposal->getTitle()); ?></h3>
              <div class="small text-muted"><?php echo $e($proposal->getEventDate()); ?> · <?php echo $e($proposal->getVenue()); ?></div>
            </div>
            <span class="th-badge <?php echo $e($statusClass); ?>"><?php echo $e($statusLabels[$proposal->getStatus()] ?? $proposal->getStatus()); ?></span>
          </div>
          <p class="small mb-3"><?php echo nl2br($e($proposal->getDescription())); ?></p>
          <div class="row g-2 small mb-3">
            <div class="col-6 col-lg-3"><span class="text-muted">Requested funding</span><br><strong><?php echo $e(Money::formatMyr($proposal->getRequestedAmount())); ?></strong></div>
            <div class="col-6 col-lg-3"><span class="text-muted">Expected attendance</span><br><strong><?php echo (int) $proposal->getExpectedAttendance(); ?></strong></div>
            <div class="col-6 col-lg-3"><span class="text-muted">Submitted by</span><br><strong><?php echo $e($proposal->getProposerName()); ?></strong></div>
            <div class="col-6 col-lg-3"><span class="text-muted">Last status update</span><br><strong><?php echo $e($proposal->getStatusTimestamp()); ?></strong></div>
          </div>
          <div class="small text-muted mb-3">
            Request ID: <code><?php echo $e($proposal->getRequestId()); ?></code>
            <?php if ($proposal->getClearanceDecision() !== null): ?>
              · Finance clearance: <?php echo $e(str_replace('_', ' ', $proposal->getClearanceDecision())); ?>
            <?php endif; ?>
          </div>
          <?php if (($proposal->getApprovals() ?? []) !== []): ?>
            <div class="d-flex flex-wrap gap-2 mb-3">
              <?php foreach ($proposal->getApprovals() as $approval): ?>
                <span class="th-badge neutral">
                  <?php echo $e(ucwords(str_replace('_', ' ', $approval->getStep()))); ?>:
                  <?php echo $e(ucfirst($approval->getDecision())); ?>
                  · <?php echo $e($approval->getDecidedAt()); ?>
                </span>
              <?php endforeach; ?>
            </div>
          <?php endif; ?>
          <?php if ($canReview): ?>
            <form data-event-form action="<?php echo $e($assetBase . '/events/' . (int) $proposal->getId() . '/review'); ?>" method="post" class="row g-2 align-items-end">
              <input type="hidden" name="_csrf_token" value="<?php echo $e($csrfToken); ?>">
              <div class="col-12 col-md-7">
                <label class="form-label small fw-semibold">Remarks</label>
                <input name="remarks" class="form-control form-control-sm" maxlength="1000">
              </div>
              <div class="col-auto">
                <button class="btn btn-sm btn-th-primary" name="decision" value="approved" type="submit">Approve</button>
              </div>
              <div class="col-auto">
                <button class="btn btn-sm btn-outline-danger" name="decision" value="rejected" type="submit">Reject</button>
              </div>
            </form>
          <?php endif; ?>
        </article>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>
</section>

<script>
(() => {
  const notice = document.getElementById('eventNotice');
  document.querySelectorAll('[data-event-form]').forEach((form) => {
    form.addEventListener('submit', async (event) => {
      event.preventDefault();
      const button = event.submitter;
      const body = new FormData(form);
      if (button && button.name) body.set(button.name, button.value);
      try {
        const response = await fetch(form.action, {
          method: 'POST',
          body,
          headers: {'Accept': 'application/json'}
        });
        const result = await response.json();
        notice.className = 'alert ' + (response.ok ? 'alert-success' : 'alert-warning');
        notice.textContent = result.message || 'Request completed.';
        notice.classList.remove('d-none');
        if (response.ok) window.setTimeout(() => window.location.reload(), 700);
      } catch (_) {
        notice.className = 'alert alert-danger';
        notice.textContent = 'The request could not be completed. Please retry.';
        notice.classList.remove('d-none');
      }
    });
  });
})();
</script>
