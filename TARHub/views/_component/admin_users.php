<?php
/**
 * Admin Console Section 2: User Account Management.
 * @var callable(mixed): string $e
 * @var callable(): string $csrf
 * @var list<\App\Entity\Auth\User> $users
 * @var int $activeUserCount
 */
?>
<section class="card admin-section" id="admin-users" data-admin-section="users">
    <div class="admin-section-heading">
        <div>
            <h2>User Account Management</h2>
            <p class="muted"><?= count($users) ?> registered · <?= $activeUserCount ?> active accounts</p>
        </div>
        <input type="search" class="input" data-admin-user-search placeholder="Search name, email, or Student ID..." style="width:250px;padding:8px 12px;font-size:0.83rem;">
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
                        <div style="display:flex;align-items:center;gap:11px;">
                            <span class="admin-row-avatar"><?= $e(strtoupper(substr($u->getName(), 0, 1))) ?></span>
                            <div>
                                <strong><?= $e($u->getName()) ?></strong>
                                <div class="muted mono" style="font-size:0.75rem;"><?= $e($u->getStudentId()) ?> · <?= $e($u->getEmail()) ?></div>
                            </div>
                        </div>
                    </td>
                    <td>
                        <span class="kpi-pill <?= $u->getStatus() === 'active' ? 'green' : 'red' ?>"><?= $e($displayRole) ?> · <?= $e($displayStatus) ?></span>
                    </td>
                    <td style="text-align:right;">
                        <?php if ($u->getAccountRole() === 'admin'): ?>
                            <span class="kpi-pill blue">Protected</span>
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
