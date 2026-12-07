<?php
/**
 * Shared TARHub Module 5 Layout Shell
 *
 * Preserves the approved Bootstrap 5 Module 5 UI shell (top navigation,
 * desktop sidebar, off-canvas drawer, and mobile bottom bar) connected to
 * live MySQL data, authenticated identity state, and scoped CSRF tokens.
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
$pendingBadge = (int) ($pendingClaimsCount ?? 0);
$authUser = $currentUser ?? null;
$isOversight = $authUser !== null && $authUser->isFinanceOversightOfficer();

$societyBalanceLabel = isset($currentBalance) ? Money::formatMyr((string) $currentBalance) : 'RM 0.00';
$societyCode = isset($account) && $account !== null ? $account->getSocietyCode() : ($authUser !== null && $authUser->getSocietyId() !== null ? 'SOC #' . $authUser->getSocietyId() : 'TARHub');
$societyTitle = isset($account) && $account !== null ? $account->getSocietyName() : ($authUser !== null ? 'Society #' . (int) ($authUser->getSocietyId() ?? 0) : 'Protected Workspace');
$termLabel = isset($account) && $account !== null ? $account->getAcademicTerm() : 'Active Term';

$userDisplay = $authUser !== null ? $authUser->getDisplayName() : 'Unauthenticated';
$userRoleLabel = $authUser !== null
    ? ucwords(str_replace('_', ' ', $authUser->getRole())) . ($authUser->getSocietyId() !== null ? ' · ID ' . $authUser->getSocietyId() : '')
    : 'Session Required';
$userInitials = 'GP';
if ($authUser !== null) {
    $words = preg_split('/\s+/', trim($userDisplay)) ?: [];
    $initials = '';
    foreach (array_slice($words, 0, 2) as $w) {
        $initials .= strtoupper(substr($w, 0, 1));
    }
    $userInitials = $initials !== '' ? $initials : 'TU';
}

$nav = (string) ($activeNav ?? 'dashboard');
$allNavLinks = [
    ['key' => 'dashboard',    'href' => $assetBase . '/',             'icon' => 'bi-grid-1x2-fill',               'label' => 'Treasury Dashboard',       'short' => 'Overview', 'oversightOnly' => true],
    ['key' => 'budgets',      'href' => $assetBase . '/budgets',      'icon' => 'bi-pie-chart-fill',              'label' => 'Event Budget Allocation',  'short' => 'Budgets',  'oversightOnly' => false],
    ['key' => 'sponsorships', 'href' => $assetBase . '/sponsorships', 'icon' => 'bi-award-fill',                  'label' => 'Sponsorship Management',   'short' => 'Sponsors', 'oversightOnly' => true],
    ['key' => 'claims',       'href' => $assetBase . '/claims',       'icon' => 'bi-receipt-cutoff',              'label' => 'Expense Claims',           'short' => 'Claims',   'oversightOnly' => false, 'badge' => $pendingBadge],
    ['key' => 'reports',      'href' => $assetBase . '/reports',      'icon' => 'bi-file-earmark-bar-graph-fill', 'label' => 'Financial Reconciliation', 'short' => 'Reports',  'oversightOnly' => true],
    ['key' => 'events',       'href' => $assetBase . '/events',        'icon' => 'bi-calendar2-check-fill',       'label' => 'Event Proposals',           'short' => 'Events',   'oversightOnly' => false, 'roles' => ['committee', 'president', 'staff_advisor', 'treasurer', 'finance_officer', 'student_affairs', 'hep_officer']],
];
$navLinks = array_values(array_filter(
    $allNavLinks,
    static fn (array $item): bool => $authUser !== null
        && (!$item['oversightOnly'] || $isOversight)
        && (!isset($item['roles']) || in_array($authUser->getRole(), $item['roles'], true))
));
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <meta name="csrf-token" content="<?php echo $e((string) ($csrfToken ?? '')); ?>" />
  <title><?php echo $e($pageTitle ?? 'TARHub Module 5'); ?></title>
  <link rel="preconnect" href="https://fonts.googleapis.com" />
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Plus+Jakarta+Sans:wght@600;700;800&display=swap" rel="stylesheet" />
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet" />
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet" />
  <link href="<?php echo $e($assetBase); ?>/assets/css/tarhub-finance.css" rel="stylesheet" />
</head>
<body>

  <header class="th-topbar d-flex align-items-center px-3 px-lg-4 no-print">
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

      <div class="th-search-pill d-none d-md-block flex-grow-1 mx-lg-3">
        <i class="bi bi-search th-search-icon"></i>
        <input id="thGlobalSearch" data-page-search type="search" class="form-control" placeholder="<?php echo $e($searchPlaceholder ?? 'Search events, sponsors, or claim IDs...'); ?>" aria-label="Search financial records" />
      </div>

      <div class="d-flex align-items-center gap-2">
        <span class="th-proto-pill d-none d-xl-inline-flex" title="Connected to MySQL 8.4.9 via PDO Data Mapper ORM">
          <span class="th-proto-dot"></span>
          MySQL 8.4.9 · Live MVC
        </span>

        <span class="btn btn-sm btn-th-outline d-none d-sm-inline-flex align-items-center gap-2 rounded-pill px-3">
          <i class="bi bi-building text-info"></i>
          <span><?php echo $e($societyCode); ?></span>
        </span>

        <a href="<?php echo $e($assetBase); ?>/claims" class="btn btn-light border rounded-circle position-relative d-inline-flex align-items-center justify-content-center" style="width:40px;height:40px" aria-label="Pending claims">
          <i class="bi bi-bell"></i>
          <span class="position-absolute top-0 start-100 translate-middle badge rounded-pill" style="background:var(--th-coral);font-size:0.62rem"><?php echo $pendingBadge; ?></span>
        </a>

        <div class="th-user-chip" title="<?php echo $authUser === null ? 'Write actions and decryption require Module 1 login session' : 'Authenticated via Module 1 session'; ?>">
          <span class="th-avatar th-avatar-sm" style="background:<?php echo $authUser !== null ? 'var(--th-teal)' : '#64748b'; ?>"><?php echo $e($userInitials); ?></span>
          <span class="d-none d-md-inline text-start lh-sm">
            <span class="d-block fw-semibold" style="font-size:0.8rem"><?php echo $e($userDisplay); ?></span>
            <span class="d-block text-muted" style="font-size:0.68rem"><?php echo $e($userRoleLabel); ?></span>
          </span>
        </div>
      </div>
    </div>
  </header>

  <div class="th-shell">
    <aside class="th-sidebar d-none d-lg-flex no-print" aria-label="Module 5 Navigation">
      <div class="th-society-card">
        <div class="d-flex align-items-center justify-content-between mb-1">
          <span class="badge rounded-pill" style="background:rgba(255,255,255,0.16);font-size:0.68rem">TARUMT · Setapak</span>
          <i class="bi bi-shield-check text-info"></i>
        </div>
        <div class="fw-bold th-heading" style="font-size:0.98rem"><?php echo $e($societyTitle); ?></div>
        <div class="opacity-75" style="font-size:0.74rem"><?php echo $e($termLabel); ?></div>
        <?php if ($isOversight): ?>
          <div class="th-society-bal d-flex justify-content-between align-items-center">
            <span class="opacity-75">Treasury Balance</span>
            <strong class="th-num"><?php echo $e($societyBalanceLabel); ?></strong>
          </div>
        <?php endif; ?>
      </div>

      <div class="th-nav-section-label">Module 5 · Finance Workspace</div>
      <ul class="th-nav-list">
        <?php foreach ($navLinks as $item): ?>
          <li>
            <a href="<?php echo $e($item['href']); ?>" class="th-nav-link <?php echo $nav === $item['key'] ? 'active' : ''; ?>">
              <span class="th-nav-left"><i class="bi <?php echo $e($item['icon']); ?>"></i><span><?php echo $e($item['label']); ?></span></span>
              <?php if (!empty($item['badge'])): ?>
                <span class="th-nav-count"><?php echo (int) $item['badge']; ?></span>
              <?php endif; ?>
            </a>
          </li>
        <?php endforeach; ?>
      </ul>

      <div class="th-sidebar-footer">
        <div class="th-module-context">
          <div class="fw-semibold text-dark mb-1"><i class="bi bi-shield-lock me-1 text-info"></i>Security Context</div>
          <?php if ($authUser !== null): ?>
            <div>Signed in as <strong><?php echo $e($authUser->getRole()); ?></strong> (Society #<?php echo (int) ($authUser->getSocietyId() ?? 0); ?>).</div>
          <?php else: ?>
            <div>Read-only view: POST mutations, decryption, and receipt downloads require Module 1 session auth.</div>
          <?php endif; ?>
        </div>
      </div>
    </aside>

    <div class="offcanvas offcanvas-start no-print" tabindex="-1" id="mobileSidebar" style="width:280px">
      <div class="offcanvas-header border-bottom">
        <h5 class="offcanvas-title fw-bold th-heading">TARHub · Module 5</h5>
        <button type="button" class="btn-close" data-bs-dismiss="offcanvas"></button>
      </div>
      <div class="offcanvas-body d-flex flex-column">
        <div class="th-society-card">
          <div class="fw-bold"><?php echo $e($societyTitle); ?></div>
          <div class="opacity-75 small"><?php echo $e($termLabel); ?></div>
          <?php if ($isOversight): ?>
            <div class="th-society-bal d-flex justify-content-between">
              <span>Balance</span><strong class="th-num"><?php echo $e($societyBalanceLabel); ?></strong>
            </div>
          <?php endif; ?>
        </div>
        <ul class="th-nav-list">
          <?php foreach ($navLinks as $item): ?>
            <li>
              <a href="<?php echo $e($item['href']); ?>" class="th-nav-link <?php echo $nav === $item['key'] ? 'active' : ''; ?>">
                <span class="th-nav-left"><i class="bi <?php echo $e($item['icon']); ?>"></i><span><?php echo $e($item['label']); ?></span></span>
                <?php if (!empty($item['badge'])): ?>
                  <span class="th-nav-count"><?php echo (int) $item['badge']; ?></span>
                <?php endif; ?>
              </a>
            </li>
          <?php endforeach; ?>
        </ul>
      </div>
    </div>

    <main class="th-main">
      <?php if ($authUser === null): ?>
        <div class="th-demo-banner d-flex flex-wrap align-items-center justify-content-between gap-2 mb-4 no-print">
          <div class="d-flex align-items-center gap-2">
            <i class="bi bi-shield-exclamation text-warning"></i>
            <span><strong>Module 1 Auth Pending (Read-Only Session):</strong> Live MySQL records are shown masked. Write actions, AES-256-GCM banking decryption, and receipt files require an authenticated Module 1 session.</span>
          </div>
          <span class="badge rounded-pill text-bg-light border text-muted">Fail-Closed Security Active</span>
        </div>
      <?php endif; ?>

      <?php echo $content ?? ''; ?>
    </main>
  </div>

  <nav class="th-mobile-nav d-md-none no-print" aria-label="Mobile Bottom Navigation">
    <?php foreach ($navLinks as $item): ?>
      <a href="<?php echo $e($item['href']); ?>" class="<?php echo $nav === $item['key'] ? 'active' : ''; ?>">
        <i class="bi <?php echo $e($item['icon']); ?>"></i><span><?php echo $e($item['short']); ?></span>
      </a>
    <?php endforeach; ?>
  </nav>

  <script>
    window.TARHUB_BASE_URL = <?php echo json_encode($assetBase, JSON_UNESCAPED_SLASHES); ?>;
    window.TARHUB_CSRF_TOKEN = <?php echo json_encode((string) ($csrfToken ?? ''), JSON_UNESCAPED_SLASHES); ?>;
    window.TARHUB_CSRF_DECRYPT_TOKEN = <?php echo json_encode((string) ($csrfDecryptToken ?? ''), JSON_UNESCAPED_SLASHES); ?>;
    window.TARHUB_IS_AUTHENTICATED = <?php echo $authUser !== null ? 'true' : 'false'; ?>;
  </script>
  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
  <script src="<?php echo $e($assetBase); ?>/assets/js/finance-ui.js"></script>
</body>
</html>
