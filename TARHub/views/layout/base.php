<?php
/** Author: TARHub Team (Shared View Layout). */
/** @var callable(mixed): string $e */
/** @var string $content */
/** @var string|null $pageTitle */
/** @var array<string, mixed>|null $authUser */
/** @var list<array{type: string, message: string}> $flashes */
/** @var \App\Core\View $view */
/** @var bool|null $authLayout */
/** @var bool|null $wizardLayout */
/** @var string|null $authPage */
/** @var int|null $managedSocietiesCount */
/** @var int|null $unreadCount */
require_once dirname(__DIR__) . '/_component/icons.php';
$isAuthLayout = (bool) ($authLayout ?? false);
$isWizardLayout = (bool) ($wizardLayout ?? false);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="icon" type="image/svg+xml" href="/static/images/tarhub-mark.svg">
    <title><?= $e($pageTitle ?? 'TARHub — TAR UMT Campus Events & Societies') ?></title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Bricolage+Grotesque:wght@600;700;800&family=JetBrains+Mono:wght@500;600&family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="/static/styles/tokens.css">
    <link rel="stylesheet" href="/static/styles/reset.css">
    <link rel="stylesheet" href="/static/styles/event-detail.css">
    <link rel="stylesheet" href="/static/styles/society-profile.css?v=5">
    <link rel="stylesheet" href="/static/styles/cover-photo.css?v=2">
    <script src="/static/js/cover-photo.js?v=2" defer></script>
    <link rel="stylesheet" href="/static/styles/layout.css?v=4">
    <link rel="stylesheet" href="/static/styles/notification-bell.css?v=2">
    <link rel="stylesheet" href="/static/styles/search.css">
    <link rel="stylesheet" href="/static/styles/discover.css?v=6">
    <link rel="stylesheet" href="/static/styles/wizard.css?v=3">
    <link rel="stylesheet" href="/static/styles/auth.css">
    <link rel="stylesheet" href="/static/styles/profile.css?v=1">
    <link rel="stylesheet" href="/static/styles/portal.css?v=3">
    <link rel="stylesheet" href="/static/styles/community.css?v=1">
    <link rel="stylesheet" href="/static/styles/scanner.css?v=2">
    <link rel="stylesheet" href="/static/styles/scanner-hub.css?v=1">
    <link rel="stylesheet" href="/static/styles/ticketing.css?v=3">
    <link rel="stylesheet" href="/static/styles/admin.css?v=7">
    <link rel="stylesheet" href="/static/styles/components.css?v=3">
    <link rel="stylesheet" href="/static/styles/flash.css?v=6">
    <script src="/static/js/flash.js?v=5" defer></script>
    <script src="/static/js/notification-bell.js?v=2" defer></script>
    <script src="/static/js/app.js?v=5" defer></script>
    <script src="/static/js/wizard.js?v=1" defer></script>
    <script src="/static/js/search.js?v=2" defer></script>
    <script src="/static/js/portal.js?v=6" defer></script>
    <script src="/static/js/vendor/jsqr.js" defer></script>
    <script src="/static/js/scanner.js?v=1" defer></script>
    <script src="/static/js/ticketing.js?v=3" defer></script>
    <script src="/static/js/ajax.js?v=5" defer></script>
</head>
<body>
    <?php if ($isAuthLayout): ?>
        <header class="topbar" data-header-mode="auth">
            <div class="container topbar-inner" style="justify-content:space-between;">
                <a href="/" class="brand-mark" aria-label="TARHub Home"><?= tarhub_logo(false, 34) ?></a>
                <div style="display:flex;align-items:center;gap:14px;">
                    <a href="/" class="nav-link" style="font-size:0.86rem;">← Explore Campus</a>
                    <?php if (($authPage ?? 'login') === 'login'): ?>
                        <span class="muted" style="font-size:0.85rem;">New to TARHub?</span>
                        <a href="/register" class="nav-signup-btn">Sign up</a>
                    <?php else: ?>
                        <span class="muted" style="font-size:0.85rem;">Already a member?</span>
                        <a href="/login" class="btn btn-dark btn-sm btn-pill">Log in</a>
                    <?php endif; ?>
                </div>
            </div>
        </header>
    <?php elseif ($isWizardLayout): ?>
        <header class="topbar" data-header-mode="wizard">
            <div class="container topbar-inner wizard-topbar-inner">
                <a href="/home" class="brand-mark" aria-label="TARHub Home"><?= tarhub_logo(false, 32) ?></a>
                <nav class="wizard-progress" aria-label="Proposal steps" data-wizard-progress>
                    <button type="button" class="wizard-seg active" data-seg="1"><span>1</span> Name</button>
                    <button type="button" class="wizard-seg" data-seg="2"><span>2</span> Category</button>
                    <button type="button" class="wizard-seg" data-seg="3"><span>3</span> Campus</button>
                    <button type="button" class="wizard-seg" data-seg="4"><span>4</span> About</button>
                    <button type="button" class="wizard-seg" data-seg="5"><span>5</span> Review</button>
                </nav>
                <div class="wizard-topbar-actions">
                    <a href="/societies/proposals" class="nav-link" style="font-size:0.84rem;">My Proposals</a>
                    <a href="/home" class="btn btn-outline btn-sm btn-pill">Save &amp; Exit</a>
                </div>
            </div>
        </header>
    <?php else: ?>
        <?= $view->renderPartial('_component/navbar', [
            'authUser'              => $authUser,
            'managedSocietiesCount' => (int) ($managedSocietiesCount ?? 0),
            'pendingProposalsCount' => (int) ($pendingProposalsCount ?? 0),
            'unreadCount'           => (int) ($unreadCount ?? 0),
        ]) ?>
    <?php endif; ?>
    <div class="sr-only" role="status" aria-atomic="true" data-flash-status></div>
    <div class="sr-only" role="alert" aria-atomic="true" data-flash-alert></div>
    <main class="page-main" tabindex="-1">
        <div class="container">
            <?= $view->renderPartial('_component/flash', ['flashes' => $flashes]) ?>
            <?= $content ?>
        </div>
    </main>
    <?php if ($isAuthLayout || $isWizardLayout): ?>
        <footer style="padding:20px 0 32px;text-align:center;color:var(--ink-faint);font-size:0.8rem;">
            <div class="container">© <?= date('Y') ?> TARHub · Tunku Abdul Rahman University of Management and Technology</div>
        </footer>
    <?php else: ?>
        <?= $view->renderPartial('_component/footer', ['authUser' => $authUser]) ?>
    <?php endif; ?>
</body>
</html>
