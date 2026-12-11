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
?>
<div class="page-header">
    <div>
        <h1>TAR UMT Admin Console</h1>
        <p class="muted">Manage User accounts, approve Society registration drafts, configure semester pool caps, venues & categories.</p>
    </div>
</div>

<div class="grid-2" style="margin-bottom:24px;">
    <div class="card">
        <h2>Society Registration Requests</h2>
        <div class="table-wrap">
            <table class="data-table">
                <thead><tr><th>Society & Creator</th><th>Status</th><th>Review</th></tr></thead>
                <tbody>
                <?php foreach ($societies as $s):
                    $st = $s->getStatus();
                    $badge = match ($st) {
                        'approved' => 'badge-success',
                        'rejected', 'deactivated' => 'badge-danger',
                        default => 'badge-warning',
                    };
                ?>
                    <tr>
                        <td>
                            <strong><?= $e($s->getName()) ?></strong><br>
                            <span class="muted" style="font-size:0.78rem;">by <?= $e($s->getOwner()->getName()) ?> · <?= $e($s->getLocation()) ?></span>
                            <details>
                                <summary>View proposal</summary>
                                <p><?= $e($s->getCategory()) ?></p>
                                <p><?= $e($s->getDescription()) ?></p>
                            </details>
                        </td>
                        <td><span class="badge <?= $badge ?>"><?= $e(str_replace('_', ' ', ucfirst($st))) ?></span></td>
                        <td>
                            <form action="/admin/societies/<?= $e($s->getId()) ?>/review" method="POST" style="display:flex;gap:4px;flex-wrap:wrap;">
                                <input type="hidden" name="_csrf" value="<?= $e($csrf()) ?>">
                                <?php if ($st === 'pending_approval'): ?>
                                    <label for="rejection-comment-<?= $e($s->getId()) ?>">Comment for revision or rejection (optional)</label>
                                    <textarea id="rejection-comment-<?= $e($s->getId()) ?>" name="remarks" class="form-control" rows="2" maxlength="1000"></textarea>
                                    <button name="decision" value="approved" class="btn btn-teal btn-sm">Approve</button>
                                    <button name="decision" value="revision_requested" class="btn btn-outline btn-sm">Request Revision</button>
                                    <button name="decision" value="rejected" class="btn btn-outline btn-sm">Reject</button>
                                <?php elseif ($st === 'approved'): ?>
                                    <button name="decision" value="deactivated" class="btn btn-danger btn-sm">Deactivate</button>
                                <?php elseif ($st === 'deactivated'): ?>
                                    <button name="decision" value="approved" class="btn btn-outline btn-sm">Reactivate</button>
                                <?php endif; ?>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>

    <div class="card">
        <h2>User Account Management</h2>
        <div class="table-wrap">
            <table class="data-table">
                <thead><tr><th>User</th><th>Account</th><th>Action</th></tr></thead>
                <tbody>
                <?php foreach ($users as $u): ?>
                    <?php if ($u->isAdmin()) { continue; } ?>
                    <tr>
                        <td><strong><?= $e($u->getName()) ?></strong><br><span class="muted mono" style="font-size:0.78rem;"><?= $e($u->getEmail()) ?></span></td>
                        <td><span class="badge"><?= $e($u->getAccountRole()) ?></span></td>
                        <td>
                            <form action="/admin/users/<?= $e($u->getId()) ?>/status" method="POST">
                                <input type="hidden" name="_csrf" value="<?= $e($csrf()) ?>">
                                <button name="status" value="<?= $u->getStatus() === 'active' ? 'suspended' : 'active' ?>" class="btn btn-outline btn-sm">
                                    <?= $u->getStatus() === 'active' ? 'Suspend' : 'Reactivate' ?>
                                </button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<div class="grid-2" style="margin-bottom:24px;">
    <div class="card">
        <h2>Society Semester Pool Caps & Audit Sign-Off</h2>
        <table class="data-table">
            <thead><tr><th>Society (Term)</th><th>Pool Cap (RM)</th><th>Treasury</th></tr></thead>
            <tbody>
            <?php foreach ($accounts as $acc): ?>
                <tr>
                    <td><strong><?= $e($acc->getSociety()->getName()) ?></strong> <span class="mono muted">(<?= $e($acc->getAcademicTerm()) ?>)</span></td>
                    <td>
                        <form action="/admin/accounts/<?= $e($acc->getId()) ?>/pool" method="POST" style="display:flex;gap:4px;">
                            <input type="hidden" name="_csrf" value="<?= $e($csrf()) ?>">
                            <input name="semester_pool_cap" type="number" step="0.01" class="form-control mono" style="width:110px;padding:4px 8px;" value="<?= $e($acc->getSemesterPoolCap()) ?>">
                            <button class="btn btn-teal btn-sm">Set</button>
                        </form>
                    </td>
                    <td><a href="/manage/<?= $e($acc->getSociety()->getId()) ?>/treasury" class="btn btn-outline btn-sm">Audit / Sign-Off</a></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>

    <div class="card">
        <h2>Global Categories & Campus Venues</h2>
        <div style="display:flex;flex-wrap:wrap;gap:6px;margin-bottom:10px;">
            <?php foreach ($categories as $c): ?><span class="badge badge-teal"><?= $e($c->getName()) ?></span><?php endforeach; ?>
        </div>
        <form action="/admin/categories" method="POST" style="display:flex;gap:6px;margin-bottom:16px;">
            <input type="hidden" name="_csrf" value="<?= $e($csrf()) ?>">
            <input name="name" class="form-control" placeholder="New category" required>
            <button class="btn btn-teal btn-sm">Add</button>
        </form>
        <form action="/admin/venues" method="POST" class="grid-3" style="gap:6px;">
            <input type="hidden" name="_csrf" value="<?= $e($csrf()) ?>">
            <label>Venue name<input name="name" class="form-control" maxlength="120" required></label>
            <label>Building<input name="building" class="form-control" maxlength="120" required></label>
            <label>Capacity<input name="capacity" type="number" class="form-control mono" min="1" value="120" required></label>
            <label style="grid-column:span 3;">Campus location<input name="location" class="form-control" value="<?= $e(\App\Entity\Auth\Society::DEFAULT_LOCATION) ?>" maxlength="140" required></label>
            <button class="btn btn-outline btn-sm" style="grid-column:span 3;">Add Campus Venue</button>
        </form>
        <div class="table-wrap">
            <table class="data-table">
                <thead><tr><th>Venue</th><th>Capacity</th><th>Status</th><th>Action</th></tr></thead>
                <tbody>
                <?php foreach ($venues as $venue): ?>
                    <tr>
                        <td><?= $e($venue->getName()) ?><br><small><?= $e($venue->getBuilding()) ?> · <?= $e($venue->getLocation()) ?></small></td>
                        <td><?= $e($venue->getCapacity()) ?></td>
                        <td><?= $venue->isActive() ? 'Active' : 'Inactive' ?></td>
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
    </div>
</div>
