<?php
/** Author: TARHub Team (Module 1 & 3 — Impeccable Admin Console) */
/** @var callable(mixed): string $e */
/** @var callable(): string $csrf */
/** @var \App\Core\View $view */
/** @var list<\App\Entity\Auth\User> $users */
/** @var list<\App\Entity\Auth\Society> $societies */
/** @var list<\App\Entity\Treasury\SocietyAccount> $accounts */
/** @var list<\App\Entity\Discovery\Category> $categories */
/** @var list<\App\Entity\Proposal\Venue> $venues */
require_once dirname(__DIR__) . '/_component/icons.php';
$presetSocietyCategories = array_map(
    static fn (string $category): string => mb_strtolower($category, 'UTF-8'),
    \App\Service\Auth\SocietyService::SUGGESTED_CATEGORIES
);
$pendingProposalCount = count(array_filter(
    $societies,
    static fn (\App\Entity\Auth\Society $society): bool => $society->getStatus() === 'pending_approval'
));
$activeUserCount = count(array_filter(
    $users,
    static fn (\App\Entity\Auth\User $user): bool => $user->getStatus() === 'active'
));
$activeVenueCount = count(array_filter(
    $venues,
    static fn (\App\Entity\Proposal\Venue $venue): bool => $venue->isActive()
));
?>
<div class="portal-shell admin-console" data-admin-console>
    <aside class="portal-sidebar" aria-label="Admin console navigation">
        <div class="portal-rail">
            <div class="portal-rail-head">
                <div class="portal-rail-top">
                    <span class="portal-rail-badge tone-rose"><?= tarhub_icon('shield', 'icon icon-sm') ?></span>
                    <div style="min-width:0;flex:1;">
                        <div class="portal-rail-kicker">TAR UMT · DSA</div>
                        <div class="portal-rail-title">Admin Console</div>
                        <div class="portal-rail-sub">Platform Governance</div>
                    </div>
                </div>
                <div class="portal-rail-metric">
                    <span>Pending Proposals</span>
                    <strong><?= $pendingProposalCount ?></strong>
                </div>
            </div>

            <nav class="portal-rail-section" aria-label="Admin console sections">
                <div class="portal-nav-label">Governance Sections</div>
                <button type="button" class="portal-nav-item admin-side-tab" data-admin-tab="all" aria-pressed="true">
                    <span class="portal-nav-left"><?= tarhub_icon('calendar', 'icon icon-sm') ?><span>All Sections</span></span>
                </button>
                <button type="button" class="portal-nav-item admin-side-tab" data-admin-tab="society-requests" aria-pressed="false">
                    <span class="portal-nav-left"><?= tarhub_icon('building', 'icon icon-sm') ?><span>Society Requests</span></span>
                    <?php if ($pendingProposalCount > 0): ?>
                        <span class="portal-nav-badge"><?= $pendingProposalCount ?></span>
                    <?php else: ?>
                        <span class="comm-nav-count"><?= count($societies) ?></span>
                    <?php endif; ?>
                </button>
                <button type="button" class="portal-nav-item admin-side-tab" data-admin-tab="users" aria-pressed="false">
                    <span class="portal-nav-left"><?= tarhub_icon('users', 'icon icon-sm') ?><span>Users</span></span>
                    <span class="comm-nav-count"><?= count($users) ?></span>
                </button>
                <button type="button" class="portal-nav-item admin-side-tab" data-admin-tab="treasury-pools" aria-pressed="false">
                    <span class="portal-nav-left"><?= tarhub_icon('coins', 'icon icon-sm') ?><span>Treasury &amp; Pools</span></span>
                    <span class="comm-nav-count"><?= count($accounts) ?></span>
                </button>
                <button type="button" class="portal-nav-item admin-side-tab" data-admin-tab="categories" aria-pressed="false">
                    <span class="portal-nav-left"><?= tarhub_icon('check', 'icon icon-sm') ?><span>Categories</span></span>
                    <span class="comm-nav-count"><?= count($categories) ?></span>
                </button>
                <button type="button" class="portal-nav-item admin-side-tab" data-admin-tab="venues" aria-pressed="false">
                    <span class="portal-nav-left"><?= tarhub_icon('map-pin', 'icon icon-sm') ?><span>Campus Venues</span></span>
                    <span class="comm-nav-count"><?= $activeVenueCount ?></span>
                </button>
            </nav>
        </div>
    </aside>

    <section class="portal-main">
        <header class="portal-header admin-hero-head">
            <div>
                <div class="portal-eyebrow">TAR UMT Administration · Governance</div>
                <h1>Platform Governance</h1>
                <p>Approve society proposals, oversee student accounts, and manage campus resources.</p>
            </div>
            <div class="portal-actions">
                <?php if ($pendingProposalCount > 0): ?>
                    <button type="button" class="btn btn-primary btn-sm btn-pill" data-admin-tab="society-requests">
                        Review <?= $pendingProposalCount ?> Pending Proposal<?= $pendingProposalCount === 1 ? '' : 's' ?> →
                    </button>
                <?php else: ?>
                    <span class="kpi-pill green">● All Proposals Reviewed</span>
                <?php endif; ?>
            </div>
        </header>

        <section class="admin-kpi-strip" aria-label="Admin overview">
            <button type="button" class="admin-stat-card <?= $pendingProposalCount > 0 ? 'is-attention' : '' ?>" data-admin-tab="society-requests">
                <div class="admin-stat-top">
                    <span class="admin-stat-icon tone-rose"><?= tarhub_icon('building', 'icon icon-sm') ?></span>
                    <span class="admin-stat-arrow" aria-hidden="true">→</span>
                </div>
                <div class="admin-stat-num mono"><?= $pendingProposalCount ?></div>
                <div class="admin-stat-label">Pending Proposals</div>
                <div class="admin-stat-sub"><?= $pendingProposalCount > 0 ? 'Needs review' : 'Queue clear' ?></div>
            </button>

            <button type="button" class="admin-stat-card" data-admin-tab="users">
                <div class="admin-stat-top">
                    <span class="admin-stat-icon tone-indigo"><?= tarhub_icon('users', 'icon icon-sm') ?></span>
                    <span class="admin-stat-arrow" aria-hidden="true">→</span>
                </div>
                <div class="admin-stat-num mono"><?= count($users) ?></div>
                <div class="admin-stat-label">Registered Users</div>
                <div class="admin-stat-sub"><?= $activeUserCount ?> active accounts</div>
            </button>

            <button type="button" class="admin-stat-card" data-admin-tab="treasury-pools">
                <div class="admin-stat-top">
                    <span class="admin-stat-icon tone-emerald"><?= tarhub_icon('coins', 'icon icon-sm') ?></span>
                    <span class="admin-stat-arrow" aria-hidden="true">→</span>
                </div>
                <div class="admin-stat-num mono"><?= count($accounts) ?></div>
                <div class="admin-stat-label">Treasury Accounts</div>
                <div class="admin-stat-sub">Active semester pools</div>
            </button>

            <button type="button" class="admin-stat-card" data-admin-tab="venues">
                <div class="admin-stat-top">
                    <span class="admin-stat-icon tone-amber"><?= tarhub_icon('map-pin', 'icon icon-sm') ?></span>
                    <span class="admin-stat-arrow" aria-hidden="true">→</span>
                </div>
                <div class="admin-stat-num mono"><?= $activeVenueCount ?></div>
                <div class="admin-stat-label">Campus Venues</div>
                <div class="admin-stat-sub"><?= count($venues) ?> total registered</div>
            </button>

            <button type="button" class="admin-stat-card" data-admin-tab="categories">
                <div class="admin-stat-top">
                    <span class="admin-stat-icon tone-violet"><?= tarhub_icon('check', 'icon icon-sm') ?></span>
                    <span class="admin-stat-arrow" aria-hidden="true">→</span>
                </div>
                <div class="admin-stat-num mono"><?= count($categories) ?></div>
                <div class="admin-stat-label">Global Categories</div>
                <div class="admin-stat-sub">Discover &amp; interests</div>
            </button>
        </section>

        <div class="admin-section-grid">
            <?= $view->renderPartial('_component/admin_proposals', [
                'societies'               => $societies,
                'presetSocietyCategories' => $presetSocietyCategories,
            ]) ?>
            <?= $view->renderPartial('_component/admin_users', [
                'users'           => $users,
                'activeUserCount' => $activeUserCount,
            ]) ?>
            <?= $view->renderPartial('_component/admin_pools', [
                'accounts' => $accounts,
            ]) ?>
            <?= $view->renderPartial('_component/admin_categories', [
                'categories' => $categories,
            ]) ?>
            <?= $view->renderPartial('_component/admin_venues', [
                'venues'           => $venues,
                'activeVenueCount' => $activeVenueCount,
            ]) ?>
        </div>
    </section>
</div>
