<?php
/**
 * Shared TARHub Module 5 Layout Shell
 *
 * Preserves the approved Meetup-inspired UI structure (top navbar, sidebar,
 * off-canvas drawer, and mobile bottom bar) while escaping dynamic data.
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
$pendingBadge = (int) ($pendingClaimsCount ?? 0);
$societyBalanceLabel = isset($currentBalance) ? \Core\Money::formatMyr((string) $currentBalance) : 'RM 0.00';
$societyTitle = isset($account) && $account !== null ? $account->getSocietyName() : 'Computer Science Society';
$termLabel = isset($account) && $account !== null ? $account->getAcademicTerm() : 'FY 2026/2027';
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title><?php echo $e($pageTitle ?? 'TARHub Module 5'); ?></title>
  <link rel="preconnect" href="https://fonts.googleapis.com" />
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Plus+Jakarta+Sans:wght@600;700;800&display=swap" rel="stylesheet" />
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet" />
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet" />
  <link href="<?php echo $e($assetBase); ?>/assets/css/tarhub-finance.css" rel="stylesheet" />
</head>
<body>

  <header class="th-topbar d-flex align-items-center px-3 px-lg-4">
    <div class="d-flex align-items-center justify-content-between w-100 gap-3">
      <div class="d-flex align-items-center gap-2 gap-lg-3">
        <button class="btn btn-light border d-lg-none rounded-3 px-2 py-1" type="button" data-bs-toggle="offcanvas" data-bs-target="#mobileSidebar" aria-label="Open navigation">
          <i class="bi bi-list fs-5"></i>
        </button>
        <a href="<?php echo $e($assetBase); ?>/" class="th-brand-link">
          <span class="th-brand-mark" aria-hidden="true">
            <svg width="22" height="22" viewBox="0 0 24 24" fill="none">
              <circle cx="8" cy="8" r="3.2" fill="white" />
              <circle cx="16.5" cy="8.5" r="2.6" fill="white" fill-opacity="0.82" />
              <circle cx="12" cy="16" r="3.5" fill="white" />
              <path d="M9.8 10.2L11 13.2M15 10.5L13.3 13.4M10.7 8.2H14" stroke="white" stroke-width="1.8" stroke-linecap="round" />
            </svg>
          </span>
          <span>
            <span class="th-brand-text">TARHub</span>
            <span class="th-brand-sub">Module 5 · Society Finance</span>
          </span>
        </a>
      </div>

      <div class="d-flex align-items-center gap-2">
        <span class="th-proto-pill d-none d-xl-inline-flex">
          <span class="th-proto-dot"></span>
          PHP MVC + MySQL PDO ORM
        </span>

        <div class="th-user-chip">
          <span class="th-avatar th-avatar-sm" style="background:var(--th-teal)">ML</span>
          <span class="d-none d-md-inline text-start lh-sm">
            <span class="d-block fw-semibold" style="font-size:0.8rem">Tan Mei Ling</span>
            <span class="d-block text-muted" style="font-size:0.68rem">Treasurer (Dev)</span>
          </span>
        </div>
      </div>
    </div>
  </header>

  <div class="th-shell">
    <aside class="th-sidebar d-none d-lg-flex" aria-label="Module 5 Navigation">
      <div class="th-society-card">
        <div class="d-flex align-items-center justify-content-between mb-1">
          <span class="badge rounded-pill" style="background:rgba(255,255,255,0.16);font-size:0.68rem">TARUMT · Setapak</span>
          <i class="bi bi-shield-check text-info"></i>
        </div>
        <div class="fw-bold th-heading" style="font-size:0.98rem"><?php echo $e($societyTitle); ?></div>
        <div class="opacity-75" style="font-size:0.74rem"><?php echo $e($termLabel); ?></div>
        <div class="th-society-bal d-flex justify-content-between align-items-center">
          <span class="opacity-75">Treasury Balance</span>
          <strong class="th-num"><?php echo $e($societyBalanceLabel); ?></strong>
        </div>
      </div>

      <div class="th-nav-section-label">Module 5 · Finance Workspace</div>
      <ul class="th-nav-list">
        <li>
          <a href="<?php echo $e($assetBase); ?>/" class="th-nav-link <?php echo ($activeNav ?? '') === 'dashboard' ? 'active' : ''; ?>">
            <span class="th-nav-left"><i class="bi bi-grid-1x2-fill"></i><span>MVC &amp; ORM Foundation</span></span>
          </a>
        </li>
        <li>
          <a href="<?php echo $e($assetBase); ?>/budgets/1" class="th-nav-link">
            <span class="th-nav-left"><i class="bi bi-pie-chart-fill"></i><span>Sample Budget JSON API</span></span>
          </a>
        </li>
      </ul>

      <div class="th-sidebar-footer">
        <div class="th-module-context">
          <div class="fw-semibold text-dark mb-1"><i class="bi bi-layers me-1 text-info"></i>Stage 3/4 Foundation</div>
          <div>Full 5 Module 5 screens will connect to these Mappers in upcoming stages.</div>
        </div>
      </div>
    </aside>

    <div class="offcanvas offcanvas-start" tabindex="-1" id="mobileSidebar" style="width:280px">
      <div class="offcanvas-header border-bottom">
        <h5 class="offcanvas-title fw-bold th-heading">TARHub · Module 5</h5>
        <button type="button" class="btn-close" data-bs-dismiss="offcanvas"></button>
      </div>
      <div class="offcanvas-body">
        <ul class="th-nav-list">
          <li><a href="<?php echo $e($assetBase); ?>/" class="th-nav-link active"><span class="th-nav-left"><i class="bi bi-grid-1x2-fill"></i><span>MVC &amp; ORM Foundation</span></span></a></li>
          <li><a href="<?php echo $e($assetBase); ?>/budgets/1" class="th-nav-link"><span class="th-nav-left"><i class="bi bi-pie-chart-fill"></i><span>Sample Budget JSON API</span></span></a></li>
        </ul>
      </div>
    </div>

    <main class="th-main">
      <?php echo $content ?? ''; ?>
    </main>
  </div>

  <nav class="th-mobile-nav d-md-none" aria-label="Mobile Bottom Navigation">
    <a href="<?php echo $e($assetBase); ?>/" class="active"><i class="bi bi-grid-1x2-fill"></i><span>Foundation</span></a>
    <a href="<?php echo $e($assetBase); ?>/budgets/1"><i class="bi bi-pie-chart-fill"></i><span>JSON Check</span></a>
  </nav>

  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
  <script src="<?php echo $e($assetBase); ?>/assets/js/finance-ui.js"></script>
</body>
</html>
