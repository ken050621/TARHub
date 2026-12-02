<?php
/**
 * Standalone Authentication Required / Access Denied View
 *
 * Displayed with HTTP 401 or 403 when an unauthenticated visitor or
 * unauthorized role/society requests a protected Module 5 financial page.
 * Renders zero database records, balances, claims, or fake login forms.
 *
 * @author Lee Kai Sheng
 */
declare(strict_types=1);

if (!defined('TARHUB_ROOT')) {
    http_response_code(403);
    exit('Direct access forbidden.');
}

$baseUrl = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '')), '/');
$assetBase = ($baseUrl === '' || $baseUrl === '/') ? '' : $baseUrl;
$status = (int) ($statusCode ?? 401);
$isUnauth = $status === 401;
$actor = $currentUser ?? null;
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title><?php echo $e($pageTitle ?? ($isUnauth ? 'Authentication Required — TARHub Module 5' : 'Access Denied — TARHub Module 5')); ?></title>
  <link rel="preconnect" href="https://fonts.googleapis.com" />
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Plus+Jakarta+Sans:wght@600;700;800&display=swap" rel="stylesheet" />
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet" />
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet" />
  <link href="<?php echo $e($assetBase); ?>/assets/css/tarhub-finance.css" rel="stylesheet" />
</head>
<body style="background:var(--th-canvas,#F6F7F8)">
  <div class="container py-5">
    <div class="row justify-content-center">
      <div class="col-md-8 col-lg-6">
        <div class="th-card p-4 p-md-5 text-center shadow-sm">
          <div class="d-inline-flex align-items-center justify-content-center rounded-circle mb-3"
               style="width:64px;height:64px;background:<?php echo $isUnauth ? '#FEF3C7' : '#FEE2E2'; ?>;color:<?php echo $isUnauth ? '#B45309' : '#B91C1C'; ?>;font-size:1.75rem">
            <i class="bi <?php echo $isUnauth ? 'bi-shield-lock-fill' : 'bi-slash-circle-fill'; ?>"></i>
          </div>

          <div class="th-kicker mb-1">TARHub Finance · HTTP <?php echo $status; ?></div>
          <h1 class="h4 fw-bold th-heading mb-2">
            <?php echo $e($errorTitle ?? ($isUnauth ? 'Module 1 Authentication Required' : 'Access Denied')); ?>
          </h1>

          <p class="text-muted small mb-4">
            <?php echo $e($message ?? ($isUnauth
                ? 'Society treasury ledgers, event budgets, sponsorship agreements, expense claims, and reconciliation reports require a valid authenticated Module 1 session.'
                : 'Your authenticated role or society context does not permit access to this financial resource.')); ?>
          </p>

          <div class="p-3 rounded-3 bg-light border text-start small mb-4">
            <?php if ($isUnauth): ?>
              <div class="fw-semibold mb-1"><i class="bi bi-lock me-1 text-warning"></i>Fail-Closed Financial Data Protection</div>
              <div class="text-muted">
                Module 1 session identity (<code>$_SESSION['tarhub_auth']</code>) is not present for this browser session.
                Database financial records, balances, and masked claims are withheld until authenticated login is completed through Module 1.
              </div>
            <?php elseif ($status === 403): ?>
              <div class="fw-semibold mb-1"><i class="bi bi-person-x me-1 text-danger"></i>Active Session Scope</div>
              <div class="text-muted">
                Signed in as <strong><?php echo $e($actor !== null ? $actor->getDisplayName() : 'User'); ?></strong>
                (Role: <code><?php echo $e($actor !== null ? $actor->getRole() : 'unknown'); ?></code>,
                Society ID: <code><?php echo $e($actor !== null && $actor->getSocietyId() !== null ? (string) $actor->getSocietyId() : 'none'); ?></code>).
                Cross-society and unauthorized role access is blocked.
              </div>
            <?php else: ?>
              <div class="fw-semibold mb-1"><i class="bi bi-exclamation-circle me-1 text-danger"></i>Invalid Request Parameters</div>
              <div class="text-muted">Verify the selected scope or identifier and try again from the reports dashboard.</div>
            <?php endif; ?>
          </div>

          <div class="d-flex justify-content-center gap-2 flex-wrap">
            <a href="<?php echo $e($assetBase); ?>/" class="btn btn-th-outline btn-sm">
              <i class="bi bi-arrow-clockwise me-1"></i>Retry Request
            </a>
          </div>
        </div>
      </div>
    </div>
  </div>
</body>
</html>
