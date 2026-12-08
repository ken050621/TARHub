<div class="container py-4">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <div>
            <h3 class="fw-bold mb-0">Committee Role Management — <?= $e($society->getSocietyName()) ?></h3>
            <span class="text-muted small">Society Status: <?= $e($society->getStatus()) ?></span>
        </div>
        <a href="/TARHub/TARHub/public/module1/dashboard" class="btn btn-outline-secondary btn-sm">Dashboard</a>
    </div>

    <?php if (!empty($flashSuccess)): ?><div class="alert alert-success"><?= $e($flashSuccess) ?></div><?php endif; ?>
    <?php if (!empty($flashError)): ?><div class="alert alert-danger"><?= $e($flashError) ?></div><?php endif; ?>

    <div class="card shadow-sm border-0 mb-4">
        <div class="card-header bg-white fw-bold">Assign / Revoke Hierarchical Roles</div>
        <div class="card-body">
            <table class="table align-middle mb-0">
                <thead><tr><th>Student ID</th><th>Name</th><th>Current Role</th><th>Update Role</th></tr></thead>
                <tbody>
                    <?php foreach ($members as $m): ?>
                        <tr>
                            <td><?= $e($m->getUser()?->getStudentStaffId()) ?></td>
                            <td><?= $e($m->getUser()?->getFullName()) ?></td>
                            <td><span class="badge bg-primary"><?= $e($m->getCommitteeRole()) ?></span></td>
                            <td>
                                <form method="POST" action="/TARHub/TARHub/public/module1/committee/assign" class="d-flex gap-2">
                                    <?= $csrfField ?>
                                    <input type="hidden" name="society_id" value="<?= (int) $society->getId() ?>">
                                    <input type="hidden" name="member_id" value="<?= (int) $m->getId() ?>">
                                    <select name="committee_role" class="form-select form-select-sm" style="max-width: 200px;">
                                        <?php foreach (array_keys($permissionMatrix) as $roleKey): ?>
                                            <option value="<?= $e($roleKey) ?>" <?= $m->getCommitteeRole() === $roleKey ? 'selected' : '' ?>><?= $e($roleKey) ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                    <button type="submit" class="btn btn-sm btn-dark">Save</button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>

    <div class="card shadow-sm border-0">
        <div class="card-header bg-white fw-bold">Dynamic Role Permission Profiles</div>
        <div class="card-body">
            <div class="row g-3">
                <?php foreach ($permissionMatrix as $role => $perms): ?>
                    <div class="col-md-4">
                        <div class="border rounded p-3 h-100">
                            <h6 class="fw-bold text-uppercase"><?= $e($role) ?></h6>
                            <ul class="small mb-0">
                                <?php foreach ($perms as $p): ?><li><?= $e($p) ?></li><?php endforeach; ?>
                            </ul>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>
</div>