<?php
/** Author: TARHub Team (Module 1 & 3) */
/** @var callable(mixed): string $e */
/** @var callable(): string $csrf */
/** @var list<\App\Entity\Auth\User> $users */
/** @var list<\App\Entity\Auth\Society> $societies */
/** @var list<\App\Entity\Treasury\SocietyAccount> $accounts */
/** @var list<\App\Entity\Discovery\Category> $categories */
/** @var list<\App\Entity\Proposal\Venue> $venues */
/** @var list<\App\Entity\Proposal\Event> $events */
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
<style>
    .admin-console {
        display: grid;
        gap: 24px;
    }

    .admin-heading {
        align-items: center;
        margin-bottom: 0;
    }

    .admin-heading h1 {
        margin-bottom: 6px;
    }

    .admin-heading p {
        max-width: 70ch;
        margin: 0;
    }

    .admin-kpis {
        display: grid;
        grid-template-columns: repeat(4, minmax(0, 1fr));
        gap: 14px;
    }

    .admin-kpi {
        min-width: 0;
        padding: 18px 20px;
        border: 1px solid var(--border-rule);
        border-radius: var(--radius-lg);
        background: var(--bg-card);
    }

    .admin-kpi--pending {
        border-color: oklch(66% 0.16 75 / 0.35);
        background: var(--sem-warning-soft);
    }

    .admin-kpi-label {
        display: block;
        margin-bottom: 10px;
        color: var(--ink-muted);
        font-size: 0.82rem;
        font-weight: 600;
        line-height: 1.35;
    }

    .admin-kpi-value {
        color: var(--ink);
        font-size: clamp(1.55rem, 2.4vw, 2rem);
        font-weight: 750;
        line-height: 1;
        font-variant-numeric: tabular-nums;
    }

    .admin-kpi-detail {
        display: block;
        margin-top: 9px;
        color: var(--ink-muted);
        font-size: 0.78rem;
        line-height: 1.4;
    }

    .admin-tabs-wrap {
        overflow-x: auto;
        padding: 2px 0 5px;
    }

    .admin-tabs {
        display: flex;
        width: max-content;
        min-width: 100%;
        gap: 8px;
    }

    .admin-tab {
        min-height: 40px;
        padding: 8px 15px;
        border: 1px solid var(--border-rule);
        border-radius: var(--radius-pill);
        background: var(--bg-card);
        color: var(--ink-secondary);
        font: inherit;
        font-size: 0.84rem;
        font-weight: 650;
        white-space: nowrap;
        cursor: pointer;
        transition: background 0.16s ease, border-color 0.16s ease, color 0.16s ease;
    }

    .admin-tab:hover {
        border-color: var(--border-strong);
        background: var(--bg-subtle);
        color: var(--ink);
    }

    .admin-tab[aria-pressed="true"] {
        border-color: var(--ink);
        background: var(--ink);
        color: #fff;
    }

    .admin-tab:focus-visible,
    .admin-filter-button:focus-visible {
        outline: 3px solid oklch(48% 0.10 200 / 0.35);
        outline-offset: 2px;
    }

    .admin-section-grid {
        display: grid;
        grid-template-columns: 1fr;
        align-items: start;
        gap: 1.5rem;
    }

    .admin-section {
        min-width: 0;
        padding: 24px;
    }

    .admin-section[hidden] {
        display: none !important;
    }

    .admin-section--wide {
        grid-column: 1 / -1;
    }

    .admin-section-heading {
        display: flex;
        align-items: flex-start;
        justify-content: space-between;
        gap: 16px;
        margin-bottom: 18px;
    }

    .admin-section-heading h2 {
        margin: 0;
        font-size: 1.18rem;
        line-height: 1.35;
    }

    .admin-section-heading p {
        margin: 6px 0 0;
        font-size: 0.86rem;
    }

    .admin-filter-group {
        display: inline-flex;
        flex: 0 0 auto;
        gap: 4px;
        padding: 4px;
        border: 1px solid var(--border-rule);
        border-radius: var(--radius-pill);
        background: var(--bg-subtle);
    }

    .admin-filter-button {
        min-height: 34px;
        padding: 6px 12px;
        border: 0;
        border-radius: var(--radius-pill);
        background: transparent;
        color: var(--ink-secondary);
        font: inherit;
        font-size: 0.78rem;
        font-weight: 650;
        white-space: nowrap;
        cursor: pointer;
    }

    .admin-filter-button[aria-pressed="true"] {
        background: var(--bg-card);
        color: var(--ink);
        box-shadow: 0 1px 3px oklch(18% 0.01 250 / 0.12);
    }

    .admin-table-wrap {
        overflow-x: auto;
        border: 1px solid var(--border-rule);
        border-radius: 10px;
    }

    .admin-table {
        min-width: 680px;
    }

    .admin-pool-table {
        width: 100%;
        min-width: 0;
        table-layout: fixed;
    }

    .admin-pool-table th,
    .admin-pool-table td {
        overflow-wrap: anywhere;
    }

    .admin-pool-table td:first-child {
        min-width: 0;
    }

    .admin-pool-table .btn {
        max-width: 100%;
        padding: 6px 10px;
        text-align: center;
        white-space: normal;
    }

    .admin-pool-table-wrap {
        overflow-x: hidden;
    }

    .admin-table th,
    .admin-table td {
        padding: 15px 16px;
        vertical-align: top;
    }

    .admin-table td:first-child {
        min-width: 190px;
    }

    .admin-user-table {
        width: 100%;
        min-width: 0;
        table-layout: fixed;
    }

    .admin-user-table-wrap {
        overflow-x: hidden;
    }

    .admin-user-table th,
    .admin-user-table td {
        padding: 11px 9px;
        overflow-wrap: anywhere;
    }

    .admin-user-table td:first-child {
        min-width: 0;
    }

    .admin-user-email {
        overflow-wrap: anywhere;
        word-break: break-word;
    }

    .admin-user-role-badge {
        white-space: nowrap;
    }

    .admin-proposal-table td:last-child {
        width: 52%;
    }

    .admin-proposal-meta {
        display: flex;
        align-items: center;
        gap: 7px;
        flex-wrap: wrap;
        margin-top: 8px;
    }

    .admin-proposal-details {
        margin-top: 10px;
        color: var(--ink-muted);
        font-size: 0.82rem;
    }

    .admin-proposal-details summary {
        width: fit-content;
        color: var(--brand-teal);
        font-weight: 650;
        cursor: pointer;
    }

    .admin-proposal-details p {
        max-width: 66ch;
        margin: 8px 0 0;
        line-height: 1.55;
    }

    .review-form {
        display: block;
        min-width: 320px;
    }

    .review-comment {
        display: grid;
        gap: 6px;
        color: var(--ink-muted);
        font-size: 0.76rem;
        font-weight: 600;
    }

    .review-comment textarea {
        width: 100%;
        box-sizing: border-box;
        min-height: 76px;
        resize: vertical;
    }

    .review-actions {
        display: flex;
        align-items: center;
        gap: 0.5rem;
        flex-wrap: wrap;
        justify-content: flex-start;
        margin-top: 0.6rem;
    }

    .review-actions .btn {
        flex: 0 0 auto;
        width: auto;
        min-width: 112px;
        min-height: 38px;
        padding: 0.55rem 1rem;
        border-radius: var(--radius-pill);
        white-space: nowrap;
    }

    .admin-empty-row td {
        padding: 28px 16px;
        color: var(--ink-muted);
        text-align: center;
    }

    .admin-form-stack {
        display: grid;
        gap: 10px;
        margin: 16px 0 22px;
    }

    .admin-form-inline {
        display: flex;
        width: 100%;
        align-items: end;
        gap: 9px;
    }

    .admin-form-inline .form-control {
        flex: 1;
        min-width: 0;
    }

    .admin-form-inline .form-control,
    .admin-venue-form .form-control,
    .admin-pool-form .form-control {
        min-height: 42px;
        box-sizing: border-box;
    }

    .admin-category-list {
        display: flex;
        flex-wrap: wrap;
        gap: 7px;
        padding: 0 0 17px;
        border-bottom: 1px solid var(--border-rule);
    }

    .admin-venue-form {
        display: grid;
        grid-template-columns: repeat(3, minmax(0, 1fr));
        align-items: end;
        gap: 12px;
        margin-bottom: 22px;
    }

    .admin-venue-form label {
        display: grid;
        gap: 6px;
        color: var(--ink-secondary);
        font-size: 0.82rem;
        font-weight: 600;
    }

    .admin-venue-location,
    .admin-venue-submit {
        grid-column: 1 / -1;
    }

    .admin-pool-form {
        display: flex;
        align-items: center;
        gap: 8px;
        min-width: 180px;
    }

    .admin-pool-table .admin-pool-form {
        min-width: 0;
        flex-wrap: wrap;
    }

    .admin-pool-form .form-control {
        width: 145px;
        padding: 8px 10px;
    }

    .admin-pool-table .admin-pool-form .form-control {
        width: 100%;
        max-width: 145px;
    }

    .admin-venue-table td {
        vertical-align: middle;
    }

    @media (max-width: 1024px) {
        .admin-section-grid {
            grid-template-columns: 1fr;
        }

        .admin-section--wide {
            grid-column: auto;
        }

        .admin-kpis {
            grid-template-columns: repeat(2, minmax(0, 1fr));
        }
    }

    @media (max-width: 680px) {
        .admin-console {
            gap: 18px;
        }

        .admin-kpis {
            grid-template-columns: 1fr;
            gap: 10px;
        }

        .admin-kpi {
            padding: 15px 17px;
        }

        .admin-kpi-label {
            margin-bottom: 7px;
        }

        .admin-section {
            padding: 18px;
        }

        .admin-section-heading {
            flex-direction: column;
            align-items: stretch;
        }

        .admin-filter-group {
            align-self: flex-start;
        }

        .review-form {
            min-width: 0;
            width: 100%;
        }

        .admin-form-inline {
            flex-wrap: wrap;
        }

        .admin-user-table th,
        .admin-user-table td,
        .admin-pool-table th,
        .admin-pool-table td {
            padding: 11px 8px;
        }

        .admin-venue-form {
            grid-template-columns: 1fr;
        }

        .admin-venue-location,
        .admin-venue-submit {
            grid-column: auto;
        }
    }
</style>

<div class="admin-console" data-admin-console>
    <header class="page-header admin-heading">
        <div>
            <h1>TAR UMT Admin Console</h1>
            <p class="muted">Manage User accounts, approve Society registration drafts, configure semester pool caps, venues &amp; categories.</p>
        </div>
    </header>

    <section class="admin-kpis" aria-label="Admin overview">
        <article class="admin-kpi admin-kpi--pending">
            <span class="admin-kpi-label">Pending Society Proposals</span>
            <strong class="admin-kpi-value"><?= $e($pendingProposalCount) ?></strong>
            <span class="admin-kpi-detail">Awaiting admin review</span>
        </article>
        <article class="admin-kpi">
            <span class="admin-kpi-label">Registered Users</span>
            <strong class="admin-kpi-value"><?= $e(count($users)) ?></strong>
            <span class="admin-kpi-detail"><?= $e($activeUserCount) ?> active accounts</span>
        </article>
        <article class="admin-kpi">
            <span class="admin-kpi-label">Society Treasury Accounts</span>
            <strong class="admin-kpi-value"><?= $e(count($accounts)) ?></strong>
            <span class="admin-kpi-detail">Semester accounts available for oversight</span>
        </article>
        <article class="admin-kpi">
            <span class="admin-kpi-label">Campus Venues &amp; Global Categories</span>
            <strong class="admin-kpi-value"><?= $e($activeVenueCount) ?> <span aria-hidden="true">/</span> <?= $e(count($categories)) ?></strong>
            <span class="admin-kpi-detail">Active venues / global categories</span>
        </article>
    </section>

    <div class="admin-tabs-wrap">
        <nav class="admin-tabs" aria-label="Admin console sections">
            <button type="button" class="admin-tab" data-admin-tab="all" aria-pressed="true">All Sections</button>
            <button type="button" class="admin-tab" data-admin-tab="society-requests" aria-pressed="false">Society Requests</button>
            <button type="button" class="admin-tab" data-admin-tab="users" aria-pressed="false">Users</button>
            <button type="button" class="admin-tab" data-admin-tab="treasury-pools" aria-pressed="false">Treasury &amp; Pools</button>
            <button type="button" class="admin-tab" data-admin-tab="categories" aria-pressed="false">Categories</button>
            <button type="button" class="admin-tab" data-admin-tab="venues" aria-pressed="false">Campus Venues</button>
        </nav>
    </div>

    <div class="admin-section-grid">
        <section class="card admin-section admin-section--wide" id="admin-society-requests" data-admin-section="society-requests">
            <div class="admin-section-heading">
                <div>
                    <h2>Society Registration Requests</h2>
                    <p class="muted">Review proposals and return decisions with clear feedback.</p>
                </div>
                <div class="admin-filter-group" role="group" aria-label="Filter society proposals">
                    <button type="button" class="admin-filter-button" data-proposal-filter="pending" aria-pressed="true">Pending Only</button>
                    <button type="button" class="admin-filter-button" data-proposal-filter="all" aria-pressed="false">All Proposals</button>
                </div>
            </div>
            <div class="admin-table-wrap">
                <table class="data-table admin-table admin-proposal-table">
                    <thead><tr><th>Society &amp; Creator</th><th>Status</th><th>Review</th></tr></thead>
                    <tbody>
                    <?php foreach ($societies as $s):
                        $st = $s->getStatus();
                        $isPendingProposal = in_array($st, ['pending', 'pending_approval'], true);
                        $isCustomCategory = !in_array(mb_strtolower(trim($s->getCategory()), 'UTF-8'), $presetSocietyCategories, true);
                        $badge = match ($st) {
                            'approved' => 'badge-success',
                            'rejected', 'deactivated' => 'badge-danger',
                            default => 'badge-warning',
                        };
                    ?>
                        <tr data-proposal-row data-proposal-status="<?= $e($st) ?>"<?= $isPendingProposal ? '' : ' hidden style="display: none;"' ?>>
                            <td>
                                <strong><?= $e($s->getName()) ?></strong><br>
                                <span class="muted" style="font-size:0.78rem;">by <?= $e($s->getOwner()->getName()) ?> · <?= $e($s->getLocation()) ?></span>
                                <div class="admin-proposal-meta">
                                    <span class="badge badge-teal"><?= $e($s->getCategory()) ?></span>
                                    <?php if ($isCustomCategory): ?><span class="badge" style="font-size:0.68rem;opacity:0.72;">Custom category</span><?php endif; ?>
                                </div>
                                <details class="admin-proposal-details">
                                    <summary>View description</summary>
                                    <p><?= $e($s->getDescription()) ?></p>
                                </details>
                            </td>
                            <td><span class="badge <?= $badge ?>"><?= $e(str_replace('_', ' ', ucfirst($st))) ?></span></td>
                            <td>
                                <form action="/admin/societies/<?= $e($s->getId()) ?>/review" method="POST" class="review-form">
                                    <input type="hidden" name="_csrf" value="<?= $e($csrf()) ?>">
                                    <?php if ($st === 'pending_approval'): ?>
                                        <label class="review-comment" for="rejection-comment-<?= $e($s->getId()) ?>">
                                            Comment for revision or rejection (optional)
                                            <textarea id="rejection-comment-<?= $e($s->getId()) ?>" name="remarks" class="form-control" rows="3" maxlength="1000"></textarea>
                                        </label>
                                        <div class="review-actions">
                                            <button name="decision" value="approved" class="btn btn-teal btn-sm">Approve</button>
                                            <button name="decision" value="revision_requested" class="btn btn-outline btn-sm">Request Revision</button>
                                            <button name="decision" value="rejected" class="btn btn-outline btn-sm">Reject</button>
                                        </div>
                                    <?php elseif ($st === 'approved'): ?>
                                        <div class="review-actions"><button name="decision" value="deactivated" class="btn btn-danger btn-sm">Deactivate</button></div>
                                    <?php elseif ($st === 'deactivated'): ?>
                                        <div class="review-actions"><button name="decision" value="approved" class="btn btn-outline btn-sm">Reactivate</button></div>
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

        <section class="card admin-section" id="admin-users" data-admin-section="users">
            <div class="admin-section-heading">
                <div>
                    <h2>User Account Management</h2>
                    <p class="muted"><?= $e(count($users)) ?> registered · <?= $e($activeUserCount) ?> active</p>
                </div>
            </div>
            <div class="admin-table-wrap admin-user-table-wrap">
                <table class="data-table admin-table admin-user-table">
                    <colgroup><col style="width:48%;"><col style="width:28%;"><col style="width:24%;"></colgroup>
                    <thead><tr><th>User</th><th>Account</th><th>Action</th></tr></thead>
                    <tbody>
                    <?php foreach ($users as $u):
                        $displayRole = $u->getAccountRole() === 'admin' ? 'Admin' : 'Student';
                        $displayStatus = ucfirst($u->getStatus());
                    ?>
                        <tr>
                            <td><strong><?= $e($u->getName()) ?></strong><br><span class="muted mono admin-user-email" style="font-size:0.78rem;"><?= $e($u->getEmail()) ?></span></td>
                            <td><span class="badge admin-user-role-badge <?= $u->getStatus() === 'active' ? 'badge-success' : 'badge-danger' ?>"><?= $e($displayRole) ?> · <?= $e($displayStatus) ?></span></td>
                            <td>
                                <?php if ($u->getAccountRole() === 'admin'): ?>
                                    <span class="muted" style="font-size:0.78rem;">Protected</span>
                                <?php else: ?>
                                    <form action="/admin/users/<?= $e($u->getId()) ?>/status" method="POST">
                                        <input type="hidden" name="_csrf" value="<?= $e($csrf()) ?>">
                                        <button name="status" value="<?= $u->getStatus() === 'active' ? 'suspended' : 'active' ?>" class="btn btn-outline btn-sm">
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

        <section class="card admin-section" id="admin-treasury-pools" data-admin-section="treasury-pools">
            <div class="admin-section-heading">
                <div>
                    <h2>Society Semester Pool Caps &amp; Audit Sign-Off</h2>
                    <p class="muted"><?= $e(count($accounts)) ?> treasury accounts</p>
                </div>
            </div>
            <div class="admin-table-wrap admin-pool-table-wrap">
                <table class="data-table admin-table admin-pool-table">
                    <colgroup><col style="width:42%;"><col style="width:34%;"><col style="width:24%;"></colgroup>
                    <thead><tr><th>Society (Term)</th><th>Pool Cap (RM)</th><th>Treasury</th></tr></thead>
                    <tbody>
                    <?php foreach ($accounts as $acc): ?>
                        <tr>
                            <td><strong><?= $e($acc->getSociety()->getName()) ?></strong><br><span class="mono muted" style="font-size:0.78rem;"><?= $e($acc->getAcademicTerm()) ?></span></td>
                            <td>
                                <form action="/admin/accounts/<?= $e($acc->getId()) ?>/pool" method="POST" class="admin-pool-form">
                                    <input type="hidden" name="_csrf" value="<?= $e($csrf()) ?>">
                                    <input name="semester_pool_cap" type="number" step="0.01" class="form-control mono" value="<?= $e($acc->getSemesterPoolCap()) ?>" aria-label="Pool cap for <?= $e($acc->getSociety()->getName()) ?>">
                                    <button class="btn btn-teal btn-sm">Set</button>
                                </form>
                            </td>
                            <td><a href="/manage/<?= $e($acc->getSociety()->getId()) ?>/treasury" class="btn btn-outline btn-sm">Audit / Sign-Off</a></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </section>

        <section class="card admin-section" id="admin-categories" data-admin-section="categories">
            <div class="admin-section-heading">
                <div>
                    <h2>Global Event Categories</h2>
                    <p class="muted"><?= $e(count($categories)) ?> categories</p>
                </div>
            </div>
            <div class="admin-category-list" aria-label="Existing global categories">
                <?php foreach ($categories as $c): ?><span class="badge badge-teal"><?= $e($c->getName()) ?></span><?php endforeach; ?>
            </div>
            <div class="admin-form-stack">
                <form action="/admin/categories" method="POST" class="admin-form-inline">
                    <input type="hidden" name="_csrf" value="<?= $e($csrf()) ?>">
                    <input name="name" class="form-control" placeholder="New category" aria-label="New category name" required>
                    <button class="btn btn-teal btn-sm">Add</button>
                </form>
            </div>
        </section>

        <section class="card admin-section admin-section--wide" id="admin-venues" data-admin-section="venues">
            <div class="admin-section-heading">
                <div>
                    <h2>Campus Venues</h2>
                    <p class="muted"><?= $e($activeVenueCount) ?> active of <?= $e(count($venues)) ?> venues</p>
                </div>
            </div>
            <form action="/admin/venues" method="POST" class="admin-venue-form">
                <input type="hidden" name="_csrf" value="<?= $e($csrf()) ?>">
                <label>Venue name<input name="name" class="form-control" maxlength="120" required></label>
                <label>Building<input name="building" class="form-control" maxlength="120" required></label>
                <label>Capacity<input name="capacity" type="number" class="form-control mono" min="1" value="120" required></label>
                <label class="admin-venue-location">Campus location
                    <select name="location" class="form-control" required>
                        <option value="<?= $e(\App\Entity\Auth\Society::DEFAULT_LOCATION) ?>" selected>TARUMT, Setapak, Kuala Lumpur (Default campus)</option>
                        <option value="Penang">TARUMT Penang Branch</option>
                        <option value="Perak">TARUMT Perak Branch</option>
                        <option value="Johor">TARUMT Johor Branch</option>
                        <option value="Pahang">TARUMT Pahang Branch</option>
                        <option value="Sabah">TARUMT Sabah Branch</option>
                        <option value="Online Events">Online / Virtual</option>
                    </select>
                </label>
                <button class="btn btn-outline btn-sm admin-venue-submit">Add Campus Venue</button>
            </form>
            <div class="admin-table-wrap">
                <table class="data-table admin-table admin-venue-table">
                    <thead><tr><th>Venue</th><th>Capacity</th><th>Status</th><th>Action</th></tr></thead>
                    <tbody>
                    <?php foreach ($venues as $venue): ?>
                        <tr>
                            <td><?= $e($venue->getName()) ?><br><small><?= $e($venue->getBuilding()) ?> · <?= $e($venue->getLocation()) ?></small></td>
                            <td><?= $e($venue->getCapacity()) ?></td>
                            <td><span class="badge <?= $venue->isActive() ? 'badge-success' : 'badge-danger' ?>"><?= $venue->isActive() ? 'Active' : 'Inactive' ?></span></td>
                            <td>
                                <form action="/admin/venues/<?= $e($venue->getId()) ?>/status" method="POST">
                                    <input type="hidden" name="_csrf" value="<?= $e($csrf()) ?>">
                                    <button name="status" value="<?= $venue->isActive() ? 'inactive' : 'active' ?>" class="btn btn-outline btn-sm">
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
</div>
