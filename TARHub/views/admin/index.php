<?php
/** Author: TARHub Team (Module 1 & 3 — Impeccable Admin Console) */
/** @var callable(mixed): string $e */
/** @var callable(): string $csrf */
/** @var list<\App\Entity\Auth\User> $users */
/** @var list<\App\Entity\Auth\Society> $societies */
/** @var list<\App\Entity\Treasury\SocietyAccount> $accounts */
/** @var list<\App\Entity\Discovery\Category> $categories */
/** @var list<\App\Entity\Proposal\Venue> $venues */
/** @var list<\App\Entity\Proposal\Event> $events */
require_once dirname(__DIR__) . '/_component/icons.php';
require_once dirname(__DIR__) . '/_component/illustrations.php';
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
        <div class="portal-soc-card">
            <div class="portal-soc-top">
                <span class="portal-soc-campus">TAR UMT · DSA Governance</span>
                <span class="portal-soc-shield" title="Administrator Access">
                    <?= tarhub_icon('shield', 'icon icon-sm') ?>
                </span>
            </div>
            <div class="portal-soc-name">Admin Console</div>
            <div class="portal-soc-term">Platform Oversight &amp; Approvals</div>
            <div class="portal-soc-bal">
                <span>Pending<br>Proposals</span>
                <strong><?= $pendingProposalCount ?></strong>
            </div>
        </div>

        <nav class="portal-nav-group" aria-label="Admin console sections">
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
                <div class="admin-stat-num mono"><?= $activeVenueCount ?><span class="admin-stat-slash">/</span><?= count($categories) ?></div>
                <div class="admin-stat-label">Venues &amp; Categories</div>
                <div class="admin-stat-sub">Active venues · categories</div>
            </button>
        </section>

        <div class="admin-section-grid">
            <!-- 1. Society Registration Requests -->
            <section class="card admin-section" id="admin-society-requests" data-admin-section="society-requests">
                <div class="admin-section-heading">
                    <div>
                        <h2>Society Registration Requests</h2>
                        <p class="muted">Private drafts stay hidden until submitted by creators.</p>
                    </div>
                    <div class="admin-filter-group" role="group" aria-label="Filter society proposals">
                        <button type="button" class="admin-filter-button" data-proposal-filter="pending" aria-pressed="true">Pending Only</button>
                        <button type="button" class="admin-filter-button" data-proposal-filter="all" aria-pressed="false">All Societies</button>
                    </div>
                </div>
                <div class="admin-table-wrap">
                    <table class="data-table admin-table admin-proposal-table">
                        <thead><tr><th>Society &amp; Creator</th><th>Status</th><th>Decision</th></tr></thead>
                        <tbody>
                        <?php foreach ($societies as $s):
                            $st = $s->getStatus();
                            $isPendingProposal = in_array($st, ['pending', 'pending_approval'], true);
                            $isCustomCategory = !in_array(mb_strtolower(trim($s->getCategory()), 'UTF-8'), $presetSocietyCategories, true);
                            $pillCls = match ($st) {
                                'approved' => 'green',
                                'rejected', 'deactivated' => 'red',
                                default => 'amber',
                            };
                        ?>
                            <tr data-proposal-row data-proposal-status="<?= $e($st) ?>"<?= $isPendingProposal ? '' : ' hidden style="display: none;"' ?>>
                                <td>
                                    <div style="display:flex;align-items:flex-start;gap:10px;">
                                        <span class="admin-row-avatar"><?= $e(strtoupper(substr($s->getName(), 0, 1))) ?></span>
                                        <div>
                                            <strong style="font-size:0.94rem;"><?= $e($s->getName()) ?></strong>
                                            <div class="muted" style="font-size:0.78rem;">by <?= $e($s->getOwner()->getName()) ?> · <?= $e($s->getLocation()) ?></div>
                                            <div class="admin-proposal-meta">
                                                <span class="kpi-pill blue"><?= $e($s->getCategory()) ?></span>
                                                <?php if ($isCustomCategory): ?><span class="badge" style="font-size:0.68rem;">Custom</span><?php endif; ?>
                                            </div>
                                            <details class="admin-proposal-details">
                                                <summary>View description</summary>
                                                <p><?= $e($s->getDescription()) ?></p>
                                            </details>
                                        </div>
                                    </div>
                                </td>
                                <td><span class="kpi-pill <?= $pillCls ?>"><?= $e(str_replace('_', ' ', ucfirst($st))) ?></span></td>
                                <td>
                                    <form action="/admin/societies/<?= (int) $s->getId() ?>/review" method="POST" class="review-form">
                                        <input type="hidden" name="_csrf" value="<?= $e($csrf()) ?>">
                                        <?php if ($st === 'pending_approval'): ?>
                                            <textarea id="rejection-comment-<?= (int) $s->getId() ?>" name="remarks" class="textarea" rows="2" maxlength="1000" placeholder="Optional feedback for revision or rejection..."></textarea>
                                            <div class="review-actions">
                                                <button name="decision" value="approved" class="btn btn-primary btn-sm btn-pill">Approve</button>
                                                <button name="decision" value="revision_requested" class="btn btn-outline btn-sm btn-pill">Request Revision</button>
                                                <button name="decision" value="rejected" class="btn btn-outline btn-sm btn-pill" style="color:var(--brand-primary);">Reject</button>
                                            </div>
                                        <?php elseif ($st === 'approved'): ?>
                                            <button name="decision" value="deactivated" class="btn btn-outline btn-sm btn-pill" style="color:var(--brand-primary);">Deactivate</button>
                                        <?php elseif ($st === 'deactivated'): ?>
                                            <button name="decision" value="approved" class="btn btn-dark btn-sm btn-pill">Reactivate</button>
                                        <?php endif; ?>
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                            <tr class="admin-empty-row" data-proposal-empty hidden style="display: none;"><td colspan="3">No proposals match this filter.</td></tr>
                        </tbody>
                    </table>
                </div>
            </section>

            <!-- 2. User Account Management -->
            <section class="card admin-section" id="admin-users" data-admin-section="users">
                <div class="admin-section-heading">
                    <div>
                        <h2>User Account Management</h2>
                        <p class="muted"><?= count($users) ?> registered · <?= $activeUserCount ?> active</p>
                    </div>
                    <input type="search" class="input" data-admin-user-search placeholder="Search user name, email, or ID..." style="width:240px;padding:7px 12px;font-size:0.83rem;">
                </div>
                <div class="admin-table-wrap">
                    <table class="data-table admin-table">
                        <thead><tr><th>User</th><th>Role &amp; Status</th><th style="text-align:right;">Action</th></tr></thead>
                        <tbody>
                        <?php foreach ($users as $u):
                            $displayRole = $u->getAccountRole() === 'admin' ? 'Admin' : 'Student';
                            $displayStatus = ucfirst($u->getStatus());
                        ?>
                            <tr data-admin-user-row="<?= $e(strtolower($u->getName() . ' ' . $u->getEmail() . ' ' . $u->getStudentId())) ?>">
                                <td>
                                    <div style="display:flex;align-items:center;gap:10px;">
                                        <span class="admin-row-avatar"><?= $e(strtoupper(substr($u->getName(), 0, 1))) ?></span>
                                        <div>
                                            <strong><?= $e($u->getName()) ?></strong>
                                            <div class="muted mono" style="font-size:0.76rem;"><?= $e($u->getStudentId()) ?> · <?= $e($u->getEmail()) ?></div>
                                        </div>
                                    </div>
                                </td>
                                <td>
                                    <span class="kpi-pill <?= $u->getStatus() === 'active' ? 'green' : 'red' ?>"><?= $e($displayRole) ?> · <?= $e($displayStatus) ?></span>
                                </td>
                                <td style="text-align:right;">
                                    <?php if ($u->getAccountRole() === 'admin'): ?>
                                        <span class="muted" style="font-size:0.78rem;">Protected</span>
                                    <?php else: ?>
                                        <form action="/admin/users/<?= (int) $u->getId() ?>/status" method="POST" style="display:inline;">
                                            <input type="hidden" name="_csrf" value="<?= $e($csrf()) ?>">
                                            <button name="status" value="<?= $u->getStatus() === 'active' ? 'suspended' : 'active' ?>" class="btn btn-outline btn-sm btn-pill">
                                                <?= $u->getStatus() === 'active' ? 'Suspend' : 'Reactivate' ?>
                                            </button>
                                        </form>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </section>

            <!-- 3. Society Semester Pool Caps & Audit Sign-Off -->
            <section class="card admin-section" id="admin-treasury-pools" data-admin-section="treasury-pools">
                <div class="admin-section-heading">
                    <div>
                        <h2>Society Semester Pool Caps &amp; Audit Sign-Off</h2>
                        <p class="muted"><?= count($accounts) ?> active society treasury accounts</p>
                    </div>
                </div>
                <div class="admin-table-wrap">
                    <table class="data-table admin-table">
                        <thead><tr><th>Society &amp; Term</th><th>Semester Pool Cap (RM)</th><th style="text-align:right;">Reconciliation</th></tr></thead>
                        <tbody>
                        <?php foreach ($accounts as $acc): ?>
                            <tr>
                                <td>
                                    <strong><?= $e($acc->getSociety()->getName()) ?></strong>
                                    <div class="mono muted" style="font-size:0.76rem;"><?= $e($acc->getAcademicTerm()) ?></div>
                                </td>
                                <td>
                                    <form action="/admin/accounts/<?= (int) $acc->getId() ?>/pool" method="POST" class="admin-pool-form">
                                        <input type="hidden" name="_csrf" value="<?= $e($csrf()) ?>">
                                        <input name="semester_pool_cap" type="number" step="0.01" class="input mono" value="<?= $e($acc->getSemesterPoolCap()) ?>" aria-label="Pool cap for <?= $e($acc->getSociety()->getName()) ?>" style="width:135px;padding:7px 10px;">
                                        <button class="btn btn-dark btn-sm btn-pill">Set Cap</button>
                                    </form>
                                </td>
                                <td style="text-align:right;">
                                    <a href="/manage/<?= (int) $acc->getSociety()->getId() ?>/treasury?tab=reconciliation" class="btn btn-outline btn-sm btn-pill">Audit / Sign-Off →</a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </section>

            <!-- 4. Global Event Categories -->
            <section class="card admin-section" id="admin-categories" data-admin-section="categories">
                <div class="admin-section-heading">
                    <div>
                        <h2>Global Event Categories</h2>
                        <p class="muted"><?= count($categories) ?> categories · Click any category's icon to replace it (PNG, JPG, or WEBP ≤ 2 MB)</p>
                    </div>
                </div>
                <form action="/admin/categories" method="POST" enctype="multipart/form-data" class="admin-cat-add-form">
                    <input type="hidden" name="_csrf" value="<?= $e($csrf()) ?>">
                    <label class="admin-cat-field" style="flex:1;min-width:200px;">
                        <span>Category Name</span>
                        <input name="name" class="input" placeholder="e.g. Robotics & AI" required>
                    </label>
                    <label class="admin-cat-field" style="min-width:220px;">
                        <span>Category Icon (Optional)</span>
                        <input name="icon" type="file" accept="image/png,image/jpeg,image/webp" class="input" style="padding:6px 10px;font-size:0.8rem;">
                    </label>
                    <button class="btn btn-primary btn-sm btn-pill" style="height:40px;align-self:flex-end;">+ Add Category</button>
                </form>
                <div class="admin-cat-grid" aria-label="Existing global categories">
                    <?php foreach ($categories as $c): ?>
                        <div class="admin-cat-card">
                            <form action="/admin/categories/<?= (int) $c->getId() ?>/icon" method="POST" enctype="multipart/form-data" style="display:contents;">
                                <input type="hidden" name="_csrf" value="<?= $e($csrf()) ?>">
                                <label class="admin-cat-icon-trigger" title="Click to upload a new icon for <?= $e($c->getName()) ?>">
                                    <img src="<?= $e(tarhub_category_icon($c->getName())) ?>" alt="" width="40" height="40" class="admin-cat-thumb" loading="lazy">
                                    <span class="admin-cat-icon-overlay" aria-hidden="true">✎</span>
                                    <input type="file" name="icon" accept="image/png,image/jpeg,image/webp" onchange="this.form.requestSubmit()" hidden>
                                </label>
                            </form>
                            <div style="min-width:0;flex:1;">
                                <strong class="admin-cat-name"><?= $e($c->getName()) ?></strong>
                                <span class="admin-cat-hint">Click icon to change</span>
                            </div>
                            <form action="/admin/categories/<?= (int) $c->getId() ?>/delete" method="POST" data-confirm="Delete category '<?= $e($c->getName()) ?>'?">
                                <input type="hidden" name="_csrf" value="<?= $e($csrf()) ?>">
                                <button type="submit" class="admin-cat-del" title="Delete <?= $e($c->getName()) ?>" aria-label="Delete <?= $e($c->getName()) ?>">×</button>
                            </form>
                        </div>
                    <?php endforeach; ?>
                </div>
            </section>

            <!-- 5. Campus Venues -->
            <section class="card admin-section" id="admin-venues" data-admin-section="venues">
                <div class="admin-section-heading">
                    <div>
                        <h2>Campus Venues</h2>
                        <p class="muted"><?= $activeVenueCount ?> active of <?= count($venues) ?> registered venues</p>
                    </div>
                </div>
                <form action="/admin/venues" method="POST" class="admin-venue-form">
                    <input type="hidden" name="_csrf" value="<?= $e($csrf()) ?>">
                    <label>Venue Name<input name="name" class="input" maxlength="120" required placeholder="e.g. Dewan Tunku Abdul Rahman"></label>
                    <label>Building<input name="building" class="input" maxlength="120" required placeholder="e.g. Block K"></label>
                    <label>Capacity<input name="capacity" type="number" class="input mono" min="1" value="120" required></label>
                    <label class="admin-venue-location">Campus Location
                        <select name="location" class="select" required>
                            <option value="<?= $e(\App\Entity\Auth\Society::DEFAULT_LOCATION) ?>" selected>TARUMT, Setapak, Kuala Lumpur (Default campus)</option>
                            <option value="Penang">TARUMT Penang Branch</option>
                            <option value="Perak">TARUMT Perak Branch</option>
                            <option value="Johor">TARUMT Johor Branch</option>
                            <option value="Pahang">TARUMT Pahang Branch</option>
                            <option value="Sabah">TARUMT Sabah Branch</option>
                            <option value="Online Events">Online / Virtual</option>
                        </select>
                    </label>
                    <div class="admin-venue-submit">
                        <button class="btn btn-dark btn-sm btn-pill">+ Add Campus Venue</button>
                    </div>
                </form>
                <div class="admin-table-wrap">
                    <table class="data-table admin-table">
                        <thead><tr><th>Venue &amp; Building</th><th>Capacity</th><th>Status</th><th style="text-align:right;">Action</th></tr></thead>
                        <tbody>
                        <?php foreach ($venues as $venue): ?>
                            <tr>
                                <td>
                                    <strong><?= $e($venue->getName()) ?></strong>
                                    <div class="muted" style="font-size:0.78rem;"><?= $e($venue->getBuilding()) ?> · <?= $e($venue->getLocation()) ?></div>
                                </td>
                                <td class="mono"><?= $venue->getCapacity() ?></td>
                                <td><span class="kpi-pill <?= $venue->isActive() ? 'green' : 'red' ?>"><?= $venue->isActive() ? 'Active' : 'Inactive' ?></span></td>
                                <td style="text-align:right;">
                                    <form action="/admin/venues/<?= (int) $venue->getId() ?>/status" method="POST" style="display:inline;">
                                        <input type="hidden" name="_csrf" value="<?= $e($csrf()) ?>">
                                        <button name="status" value="<?= $venue->isActive() ? 'inactive' : 'active' ?>" class="btn btn-outline btn-sm btn-pill">
                                            <?= $venue->isActive() ? 'Deactivate' : 'Reactivate' ?>
                                        </button>
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </section>
        </div>
    </section>
</div>
