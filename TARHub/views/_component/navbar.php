<?php
/** Author: TARHub Team */
/** @var callable(mixed): string $e */
/** @var callable(): string $csrf */
/** @var array<string, mixed>|null $authUser */
/** @var int|null $managedSocietiesCount */
/** @var int|null $pendingProposalsCount */
require_once __DIR__ . '/icons.php';
$managedCount = (int) ($managedSocietiesCount ?? 0);
$pendingCount = (int) ($pendingProposalsCount ?? 0);
?>
<header class="topbar" data-header-mode="app">
    <div class="container topbar-inner">
        <a href="<?= $authUser !== null ? '/home' : '/' ?>" class="brand-mark" aria-label="TARHub Home"><?= tarhub_logo(false, 34) ?></a>

        <?php
        $currentQuery = (string) ($_GET['q'] ?? '');
        $currentLoc = trim((string) ($_GET['location'] ?? ''));
        $defaultLocation = \App\Service\Discovery\DiscoveryService::ALL_LOCATIONS;
        $displayLoc = $currentLoc !== '' ? $currentLoc : $defaultLocation;
        $currentMode = (string) ($_GET['mode'] ?? '');
        $reqPath = parse_url((string) ($_SERVER['REQUEST_URI'] ?? '/'), PHP_URL_PATH) ?: '/';
        $searchPath = $reqPath === '/societies' ? '/societies' : '/events';
        ?>
        <form action="<?= $e($searchPath) ?>" method="GET" class="search-pill" role="search" data-search-bar>
            <input type="hidden" name="mode" value="<?= $e($currentMode) ?>" data-search-mode>

            <div class="search-segment search-segment-query">
                <span class="search-seg-icon"><?= tarhub_icon('search', 'icon icon-sm') ?></span>
                <input
                    type="text"
                    name="q"
                    placeholder="Search for anything..."
                    value="<?= $e($currentQuery) ?>"
                    autocomplete="off"
                    aria-label="Search events or societies"
                    data-query-input
                >
                <button type="button" class="search-clear" aria-label="Clear search" data-clear-query hidden>
                    <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round"><path d="M18 6 6 18M6 6l12 12"/></svg>
                </button>

                <div class="search-popover" role="listbox" aria-label="Search suggestions" data-query-popover>
                    <div class="popover-label">Popular on TARHub</div>
                    <button type="button" class="suggest-item" role="option" data-query-option="AI">
                        <span class="suggest-icon suggest-icon-coral"><?= tarhub_icon('search', 'icon icon-sm') ?></span>
                        <span class="suggest-text">
                            <span class="suggest-title">AI &amp; Cloud Hackathon</span>
                            <span class="suggest-sub">Technology &amp; buildathons</span>
                        </span>
                    </button>
                    <button type="button" class="suggest-item" role="option" data-query-option="Music">
                        <span class="suggest-icon"><?= tarhub_icon('search', 'icon icon-sm') ?></span>
                        <span class="suggest-text">
                            <span class="suggest-title">Acoustic &amp; Music Night</span>
                            <span class="suggest-sub">Live campus performances</span>
                        </span>
                    </button>
                    <button type="button" class="suggest-item" role="option" data-query-option="Career">
                        <span class="suggest-icon"><?= tarhub_icon('search', 'icon icon-sm') ?></span>
                        <span class="suggest-text">
                            <span class="suggest-title">Career &amp; Mentorship</span>
                            <span class="suggest-sub">Networking &amp; industry talks</span>
                        </span>
                    </button>
                    <button type="button" class="suggest-item" role="option" data-query-option="Computer Science">
                        <span class="suggest-icon"><?= tarhub_icon('users', 'icon icon-sm') ?></span>
                        <span class="suggest-text">
                            <span class="suggest-title">Computer Science Society</span>
                            <span class="suggest-sub">Featured TAR UMT society</span>
                        </span>
                    </button>
                </div>
            </div>

            <span class="search-divider" aria-hidden="true"></span>

            <div class="search-segment search-segment-loc">
                <span class="search-seg-icon search-loc-pin"><?= tarhub_icon('map-pin', 'icon icon-sm') ?></span>
                <input
                    type="text"
                    name="location"
                    value="<?= $e($displayLoc) ?>"
                    placeholder="City or campus..."
                    autocomplete="off"
                    aria-label="Location"
                    role="combobox"
                    aria-autocomplete="list"
                    aria-controls="search-location-options"
                    aria-expanded="false"
                    maxlength="160"
                    data-loc-input
                    data-default-location="<?= $e($defaultLocation) ?>"
                >
                <button type="button" class="search-clear" aria-label="Clear location" data-clear-loc>
                    <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round"><path d="M18 6 6 18M6 6l12 12"/></svg>
                </button>

                <div class="search-popover search-popover-loc" data-loc-popover>
                    <div id="search-location-options" role="listbox" aria-label="Location suggestions" data-loc-results></div>
                    <p class="popover-label" role="status" data-loc-status hidden></p>
                    <p class="popover-label" data-loc-attribution hidden>Powered by <a href="https://www.geoapify.com/">Geoapify</a> · <a href="https://www.openstreetmap.org/copyright">© OpenStreetMap contributors</a></p>
                </div>
            </div>

            <button type="submit" class="search-submit" aria-label="Search">
                <?= tarhub_icon('search', 'icon icon-sm') ?>
            </button>
        </form>

        <?php
        $isActive = static fn (string $prefix): string => ($reqPath === $prefix || str_starts_with($reqPath, $prefix . '/')) ? ' is-active' : '';
        ?>
        <nav class="nav-links" aria-label="Main navigation" data-main-nav>
            <?php if ($authUser !== null): ?>
                <a class="nav-create-btn<?= $isActive('/societies/create') ?>" href="/societies/create" data-nav-prefix="/societies/create">
                    <?= tarhub_icon('plus', 'icon icon-sm') ?>
                    <span>Start a Society</span>
                </a>

                <?php if ($pendingCount > 0): ?>
                    <a class="nav-proposal-btn<?= $isActive('/societies/proposals') ?>" href="/societies/proposals" data-nav-prefix="/societies/proposals">
                        <span class="nav-status-dot"></span>
                        <span>Proposals</span>
                        <span class="nav-proposal-count"><?= $pendingCount ?></span>
                    </a>
                <?php endif; ?>

                <?php if ($managedCount > 0): ?>
                    <a class="nav-manage-btn<?= $isActive('/manage') ?>" href="/manage" data-nav-prefix="/manage">
                        <?= tarhub_icon('building', 'icon icon-sm') ?>
                        <span>Manage Society</span>
                        <?php if ($managedCount > 1): ?>
                            <span class="nav-manage-count"><?= $managedCount ?></span>
                        <?php endif; ?>
                    </a>
                <?php endif; ?>

                <a class="nav-icon-btn<?= $isActive('/notifications') ?>" href="/notifications" data-nav-prefix="/notifications" title="Notifications" aria-label="Notifications">
                    <?= tarhub_icon('bell') ?>
                </a>

                <div class="avatar-menu">
                    <button type="button" class="avatar-trigger" data-avatar-trigger aria-expanded="false" aria-label="Account menu">
                        <span class="avatar-circle"><?= $e(strtoupper(substr((string) $authUser['name'], 0, 1))) ?></span>
                        <span class="avatar-chevron"><?= tarhub_icon('chevron', 'icon icon-sm') ?></span>
                    </button>
                    <div class="dropdown-panel" data-avatar-panel>
                        <div class="dropdown-profile">
                            <span class="avatar-circle avatar-circle-lg"><?= $e(strtoupper(substr((string) $authUser['name'], 0, 1))) ?></span>
                            <div class="dropdown-profile-meta">
                                <div class="dropdown-name"><?= $e($authUser['name']) ?></div>
                                <div class="dropdown-sub mono"><?= $e($authUser['student_id']) ?></div>
                            </div>
                        </div>

                        <div class="dropdown-group-label">My Activity</div>
                        <a class="dropdown-item" href="/home"><?= tarhub_icon('calendar', 'icon icon-sm') ?> My Home Feed</a>
                        <a class="dropdown-item" href="/tickets"><?= tarhub_icon('ticket', 'icon icon-sm') ?> My Tickets &amp; QR</a>
                        <a class="dropdown-item" href="/claims/my"><?= tarhub_icon('coins', 'icon icon-sm') ?> My Expense Claims</a>
                        <a class="dropdown-item" href="/profile"><?= tarhub_icon('user', 'icon icon-sm') ?> Profile &amp; Interests</a>

                        <div class="dropdown-sep"></div>
                        <div class="dropdown-group-label">Societies</div>
                        <a class="dropdown-item" href="/societies/create"><?= tarhub_icon('plus', 'icon icon-sm') ?> Start a Society</a>
                        <a class="dropdown-item" href="/societies/proposals"><?= tarhub_icon('check', 'icon icon-sm') ?> My Society Proposals</a>
                        <?php if ($managedCount > 0): ?>
                            <a class="dropdown-item" href="/manage"><?= tarhub_icon('building', 'icon icon-sm') ?> Manage Society Portal</a>
                        <?php endif; ?>

                        <?php if ($authUser['account_role'] === 'admin'): ?>
                            <div class="dropdown-sep"></div>
                            <a class="dropdown-item dropdown-item-accent" href="/admin"><?= tarhub_icon('shield', 'icon icon-sm') ?> Admin Console</a>
                        <?php endif; ?>

                        <div class="dropdown-sep"></div>
                        <form action="/logout" method="POST">
                            <input type="hidden" name="_csrf" value="<?= $e($csrf()) ?>">
                            <button type="submit" class="dropdown-item dropdown-item-danger"><?= tarhub_icon('logout', 'icon icon-sm') ?> Log out</button>
                        </form>
                    </div>
                </div>
            <?php else: ?>
                <a class="nav-link<?= $isActive('/login') ?>" href="/login" data-nav-prefix="/login">Log in</a>
                <a class="nav-signup-btn" href="/register">Sign up</a>
            <?php endif; ?>
        </nav>
    </div>
</header>
